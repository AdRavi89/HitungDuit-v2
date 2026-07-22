<?php
// delete.php
require_once 'config.php';

header('Content-Type: application/json');

// Ensure Request Method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. Use POST.']);
    exit;
}

// Get ID
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID transaksi tidak valid.']);
    exit;
}

try {
    // 1. Retrieve transaction details (to get the no_transaksi and clean up file backup)
    $stmt = $pdo->prepare("SELECT no_transaksi FROM transaksi_uang WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $transaction = $stmt->fetch();

    if (!$transaction) {
        echo json_encode(['success' => false, 'message' => 'Transaksi tidak ditemukan.']);
        exit;
    }

    $no_transaksi = $transaction['no_transaksi'];

    // 2. Delete server-side backup file if exists
    $file_path = 'backup/' . $no_transaksi . '.txt';
    if (file_exists($file_path)) {
        unlink($file_path);
    }

    // 3. Delete from Database
    $deleteStmt = $pdo->prepare("DELETE FROM transaksi_uang WHERE id = :id");
    $deleteStmt->execute(['id' => $id]);

    echo json_encode([
        'success' => true,
        'message' => 'Transaksi ' . $no_transaksi . ' berhasil dihapus.'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menghapus transaksi: ' . $e->getMessage()
    ]);
}
