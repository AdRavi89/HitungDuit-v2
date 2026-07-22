<?php
// save.php
require_once 'config.php';

header('Content-Type: application/json');

// Ensure Request Method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. Use POST.']);
    exit;
}

// Get POST parameters
$nama_pengguna = isset($_POST['nama_pengguna']) ? trim($_POST['nama_pengguna']) : '';
$total_kertas = isset($_POST['total_kertas']) ? intval($_POST['total_kertas']) : 0;
$total_koin = isset($_POST['total_koin']) ? intval($_POST['total_koin']) : 0;
$total_item = isset($_POST['total_item']) ? intval($_POST['total_item']) : 0;
$grand_total = isset($_POST['grand_total']) ? intval($_POST['grand_total']) : 0;
$detail_json = isset($_POST['detail']) ? $_POST['detail'] : '{}';

// Validate inputs
if (empty($nama_pengguna)) {
    echo json_encode(['success' => false, 'message' => 'Nama pengguna tidak boleh kosong.']);
    exit;
}
if ($grand_total <= 0) {
    echo json_encode(['success' => false, 'message' => 'Total uang harus lebih besar dari 0.']);
    exit;
}

// Helper: Indonesian Date Formatter
function formatTanggalIndo($date_str) {
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $parts = explode('-', $date_str);
    $day = intval($parts[2]);
    $month = $months[intval($parts[1])];
    $year = $parts[0];
    return "$day $month $year";
}

try {
    $tanggal_sekarang = date('Y-m-d');
    $date_suffix = date('Ymd'); // e.g. 20260721

    // Generate Transaction Number (no_transaksi)
    // Format: MC202607210001
    // Query last transaction on the same date
    $stmt = $pdo->prepare("SELECT no_transaksi FROM transaksi_uang WHERE tanggal = :tanggal ORDER BY no_transaksi DESC LIMIT 1");
    $stmt->execute(['tanggal' => $tanggal_sekarang]);
    $last_record = $stmt->fetch();

    $seq = 1;
    if ($last_record) {
        $last_no = $last_record['no_transaksi'];
        $last_seq_str = substr($last_no, -4);
        $seq = intval($last_seq_str) + 1;
    }

    $no_transaksi = 'MC' . $date_suffix . str_pad($seq, 4, '0', STR_PAD_LEFT);

    // Save to Database
    $insertStmt = $pdo->prepare("
        INSERT INTO transaksi_uang (no_transaksi, nama_pengguna, tanggal, total_kertas, total_koin, total_item, grand_total, detail)
        VALUES (:no_transaksi, :nama_pengguna, :tanggal, :total_kertas, :total_koin, :total_item, :grand_total, :detail)
    ");
    $insertStmt->execute([
        'no_transaksi' => $no_transaksi,
        'nama_pengguna' => $nama_pengguna,
        'tanggal' => $tanggal_sekarang,
        'total_kertas' => $total_kertas,
        'total_koin' => $total_koin,
        'total_item' => $total_item,
        'grand_total' => $grand_total,
        'detail' => $detail_json
    ]);

    // Format Indonesian Date for display/print
    $tanggal_indo = formatTanggalIndo($tanggal_sekarang);

    // Parse details JSON for text compilation
    $detail_data = json_decode($detail_json, true);
    
    // Sort nominals descending with type support
    uksort($detail_data, function($a, $b) {
        $a_nominal = intval(explode('_', $a)[0]);
        $b_nominal = intval(explode('_', $b)[0]);
        if ($a_nominal == $b_nominal) {
            $a_type = explode('_', $a)[1] ?? '';
            $b_type = explode('_', $b)[1] ?? '';
            return ($a_type === 'kertas') ? -1 : 1;
        }
        return ($b_nominal - $a_nominal);
    });

    // Compile Backup TXT content
    $txt_lines = [];
    $txt_lines[] = "Money Counter";
    $txt_lines[] = "";
    $txt_lines[] = "No";
    $txt_lines[] = $no_transaksi;
    $txt_lines[] = "";
    $txt_lines[] = "Nama";
    $txt_lines[] = $nama_pengguna;
    $txt_lines[] = "";
    $txt_lines[] = "Tanggal";
    $txt_lines[] = $tanggal_indo;
    $txt_lines[] = "";

    // List individual denominations
    foreach ($detail_data as $key => $qty) {
        $parts = explode('_', $key);
        $nominal = intval($parts[0]);
        $type = isset($parts[1]) ? $parts[1] : '';
        
        $formatted_nominal = number_format($nominal, 0, ',', '.');
        if ($nominal == 1000) {
            $type_label = ($type === 'kertas') ? ' Kertas' : (($type === 'koin') ? ' Koin' : '');
            $txt_lines[] = "{$formatted_nominal}{$type_label} x {$qty}";
        } else {
            $txt_lines[] = "{$formatted_nominal} x {$qty}";
        }
    }

    $txt_lines[] = "";
    $txt_lines[] = "TOTAL";
    $txt_lines[] = "Rp" . number_format($grand_total, 0, ',', '.');
    
    $txt_content = implode("\r\n", $txt_lines);

    // Ensure backup directory exists
    if (!is_dir('backup')) {
        mkdir('backup', 0777, true);
    }

    // Write server-side backup TXT file
    $file_path = 'backup/' . $no_transaksi . '.txt';
    file_put_contents($file_path, $txt_content);

    // Output Success JSON response
    echo json_encode([
        'success' => true,
        'no_transaksi' => $no_transaksi,
        'nama_pengguna' => $nama_pengguna,
        'tanggal' => $tanggal_indo,
        'txt_filename' => $no_transaksi . '.txt',
        'txt_content' => $txt_content
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyimpan transaksi: ' . $e->getMessage()
    ]);
}
