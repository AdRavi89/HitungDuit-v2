<?php
// history.php
require_once 'config.php';

// Helper: Indonesian Date Formatter
function formatTanggalIndo($date_str) {
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $parts = explode('-', $date_str);
    if (count($parts) < 3) return $date_str;
    $day = intval($parts[2]);
    $month = $months[intval($parts[1])];
    $year = $parts[0];
    return "$day $month $year";
}

try {
    $stmt = $pdo->query("SELECT * FROM transaksi_uang ORDER BY tanggal DESC, no_transaksi DESC");
    $transactions = $stmt->fetchAll();
} catch (Exception $e) {
    die("Gagal memuat riwayat transaksi: " . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - Money Counter</title>
    <!-- Google Fonts: Inter & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom Style -->
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
    <!-- Navbar Header -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3">
        <div class="container">
            <a href="index.php" class="navbar-brand fs-3 m-0 text-decoration-none">
                <i class="bi bi-coin me-2"></i>Money Counter
            </a>
            <div class="d-flex align-items-center gap-2">
                <button id="btn-bluetooth-connect" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-2 shadow-sm">
                    <i class="bi bi-bluetooth me-1"></i> <span id="bluetooth-status-text">Hubungkan Printer</span>
                </button>
                <a href="index.php" class="btn btn-primary btn-sm rounded-pill px-3 py-2 shadow-sm">
                    <i class="bi bi-plus-circle me-1"></i> Hitung Baru
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container py-4 mb-5">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
            <div>
                <h2 class="fw-bold m-0"><i class="bi bi-clock-history me-2 text-primary"></i>Riwayat Transaksi</h2>
                <p class="text-muted m-0">Daftar perhitungan uang yang disimpan di database.</p>
            </div>
            <!-- Search bar -->
            <div class="input-group search-bar" style="max-width: 320px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" id="search-input" class="form-control border-start-0" placeholder="Cari nomor / nama operator...">
            </div>
        </div>

        <div class="card money-card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="history-table">
                        <thead class="table-light text-secondary text-uppercase fs-7 fw-bold">
                            <tr>
                                <th class="ps-4">No. Transaksi</th>
                                <th>Operator</th>
                                <th>Tanggal</th>
                                <th class="text-end">Kertas</th>
                                <th class="text-end">Koin</th>
                                <th class="text-center">Total Item</th>
                                <th class="text-end">Grand Total</th>
                                <th class="text-center pe-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-folder-x fs-1 d-block mb-3"></i>
                                    Belum ada transaksi disimpan.
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($transactions as $tx): ?>
                                <tr class="tx-row" data-id="<?= $tx['id'] ?>">
                                    <td class="ps-4 fw-bold text-dark"><?= htmlspecialchars($tx['no_transaksi']) ?></td>
                                    <td><?= htmlspecialchars($tx['nama_pengguna']) ?></td>
                                    <td><?= formatTanggalIndo($tx['tanggal']) ?></td>
                                    <td class="text-end text-amount">Rp<?= number_format($tx['total_kertas'], 0, ',', '.') ?></td>
                                    <td class="text-end text-amount">Rp<?= number_format($tx['total_koin'], 0, ',', '.') ?></td>
                                    <td class="text-center fw-semibold text-secondary"><?= $tx['total_item'] ?></td>
                                    <td class="text-end text-amount fw-bold text-primary">Rp<?= number_format($tx['grand_total'], 0, ',', '.') ?></td>
                                    <td class="text-center pe-4">
                                        <div class="btn-group gap-1">
                                            <button type="button" class="btn btn-outline-secondary btn-sm btn-detail" 
                                                    data-json="<?= htmlspecialchars(json_encode($tx), ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="bi bi-eye"></i> Detail
                                            </button>
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-reprint-row"
                                                    data-json="<?= htmlspecialchars(json_encode($tx), ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="bi bi-printer"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm btn-delete-row">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Popup Modal: Detail Transaksi -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-center w-100" id="detailModalLabel">Detail Perhitungan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-4 border-bottom pb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">No. Transaksi</span>
                            <span class="fw-bold" id="detail-no-tx"></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Operator</span>
                            <span class="fw-semibold" id="detail-nama"></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Tanggal</span>
                            <span id="detail-tanggal"></span>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3"><i class="bi bi-cash-stack me-1"></i>Rincian Denominasi:</h6>
                    <div id="detail-list" class="mb-4" style="max-height: 250px; overflow-y: auto;">
                        <!-- filled dynamically -->
                    </div>

                    <div class="border-top pt-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Total Kertas</span>
                            <span id="detail-total-kertas" class="text-amount"></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Total Koin</span>
                            <span id="detail-total-koin" class="text-amount"></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Total Item</span>
                            <span id="detail-total-item" class="fw-semibold text-secondary"></span>
                        </div>
                        <div class="d-flex justify-content-between mt-2 pt-2 border-top border-2">
                            <span class="fs-5 fw-bold">Grand Total</span>
                            <span class="fs-5 fw-bold text-primary text-amount" id="detail-grand-total"></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light w-50 py-2.5 rounded-3 fw-semibold" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" id="btn-detail-reprint" class="btn btn-primary w-50 py-2.5 rounded-3 fw-semibold shadow-sm">
                        <i class="bi bi-printer-fill me-1"></i> Print Ulang
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Toast Container -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1060;">
        <div id="statusToast" class="toast align-items-center text-white border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center gap-2">
                    <i id="toast-icon" class="bi"></i>
                    <span id="toast-message"></span>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- App JS Modules -->
    <script src="assets/js/api.js?v=2"></script>
    <script src="assets/js/bluetooth.js?v=2"></script>
    <script src="assets/js/popup.js?v=2"></script>
    
    <!-- Inline page script for history controller -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const historyTable = document.getElementById('history-table');
            const searchInput = document.getElementById('search-input');
            const detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
            
            // Detail modal text fields
            const txtNoTx = document.getElementById('detail-no-tx');
            const txtNama = document.getElementById('detail-nama');
            const txtTanggal = document.getElementById('detail-tanggal');
            const detailList = document.getElementById('detail-list');
            const txtTotalKertas = document.getElementById('detail-total-kertas');
            const txtTotalKoin = document.getElementById('detail-total-koin');
            const txtTotalItem = document.getElementById('detail-total-item');
            const txtGrandTotal = document.getElementById('detail-grand-total');
            const btnReprintModal = document.getElementById('btn-detail-reprint');

            let activeTransactionData = null;

            // Helper: Format Rupiah in Javascript
            function formatRupiah(value) {
                return 'Rp' + new Intl.NumberFormat('id-ID').format(value);
            }

            // Search Filter
            searchInput.addEventListener('input', () => {
                const query = searchInput.value.toLowerCase().trim();
                const rows = historyTable.querySelectorAll('.tx-row');
                
                rows.forEach(row => {
                    const noTx = row.cells[0].textContent.toLowerCase();
                    const name = row.cells[1].textContent.toLowerCase();
                    
                    if (noTx.includes(query) || name.includes(query)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });

            // Action: Detail Modal Open
            historyTable.addEventListener('click', (e) => {
                const btnDetail = e.target.closest('.btn-detail');
                if (!btnDetail) return;

                const tx = JSON.parse(btnDetail.getAttribute('data-json'));
                activeTransactionData = tx;

                // Populate fields
                txtNoTx.textContent = tx.no_transaksi;
                txtNama.textContent = tx.nama_pengguna;
                txtTanggal.textContent = e.target.closest('tr').cells[2].textContent; // Use converted date from row

                txtTotalKertas.textContent = formatRupiah(tx.total_kertas);
                txtTotalKoin.textContent = formatRupiah(tx.total_koin);
                txtTotalItem.textContent = `${tx.total_item} Lembar/Koin`;
                txtGrandTotal.textContent = formatRupiah(tx.grand_total);

                // Build detail breakdown list
                detailList.innerHTML = '';
                let details = {};
                try {
                    details = typeof tx.detail === 'string' ? JSON.parse(tx.detail) : tx.detail;
                } catch(err) {
                    details = {};
                }

                const sortedKeys = Object.keys(details).sort((a, b) => {
                    const a_parts = a.split('_');
                    const b_parts = b.split('_');
                    const a_nom = parseInt(a_parts[0], 10);
                    const b_nom = parseInt(b_parts[0], 10);
                    if (a_nom === b_nom) {
                        return a_parts[1] === 'kertas' ? -1 : 1;
                    }
                    return b_nom - a_nom;
                });
                
                if (sortedKeys.length === 0) {
                    detailList.innerHTML = '<div class="text-muted text-center py-2">Tidak ada rincian nominal.</div>';
                } else {
                    sortedKeys.forEach(key => {
                        const qty = details[key];
                        const parts = key.split('_');
                        const nominal = parseInt(parts[0], 10);
                        const type = parts[1] || '';
                        
                        let label = new Intl.NumberFormat('id-ID').format(nominal);
                        if (nominal === 1000) {
                            label += (type === 'kertas' ? ' Kertas' : (type === 'koin' ? ' Koin' : ''));
                        }

                        const row = document.createElement('div');
                        row.className = 'd-flex justify-content-between align-items-center py-1 border-bottom border-light';
                        row.innerHTML = `
                            <span class="fw-semibold text-secondary">${label} x ${qty}</span>
                            <span class="text-amount fw-bold">${formatRupiah(nominal * qty)}</span>
                        `;
                        detailList.appendChild(row);
                    });
                }

                detailModal.show();
            });

            // Action: Reprint Row button
            historyTable.addEventListener('click', async (e) => {
                const btnReprint = e.target.closest('.btn-reprint-row');
                if (!btnReprint) return;

                const tx = JSON.parse(btnReprint.getAttribute('data-json'));
                await triggerReprint(tx);
            });

            // Action: Reprint Modal button
            btnReprintModal.addEventListener('click', async () => {
                if (activeTransactionData) {
                    await triggerReprint(activeTransactionData);
                }
            });

            // Reprint Handler helper
            async function triggerReprint(tx) {
                if (!window.bluetoothPrinter || !window.bluetoothPrinter.isConnected()) {
                    window.showToast('Printer Bluetooth belum terhubung! Silakan hubungkan terlebih dahulu di tombol atas.', 'warning');
                    return;
                }

                // Add text date converted for print payload
                const printTx = { ...tx };
                printTx.tanggal = formatTanggalIndo(tx.tanggal); // ensure printed receipt uses Indonesian month

                window.showToast('Mengirim data cetak...', 'info');
                const success = await window.bluetoothPrinter.print(printTx);
                if (success) {
                    window.showToast('Cetak ulang berhasil!', 'success');
                }
            }

            // Action: Delete row
            historyTable.addEventListener('click', async (e) => {
                const btnDelete = e.target.closest('.btn-delete-row');
                if (!btnDelete) return;

                const row = btnDelete.closest('.tx-row');
                const id = row.getAttribute('data-id');
                const noTx = row.cells[0].textContent;

                if (confirm(`Apakah Anda yakin ingin menghapus transaksi ${noTx}? Tindakan ini akan menghapus data di database dan file backup.`)) {
                    try {
                        const result = await window.api.delete(id);
                        if (result.success) {
                            row.remove();
                            window.showToast(result.message, 'success');
                            
                            // If table is now empty, refresh page to show empty folder state
                            const remainingRows = historyTable.querySelectorAll('.tx-row');
                            if (remainingRows.length === 0) {
                                setTimeout(() => window.location.reload(), 1500);
                            }
                        }
                    } catch (error) {
                        window.showToast('Gagal menghapus: ' + error.message, 'danger');
                    }
                }
            });
        });
    </script>
</body>
</html>
