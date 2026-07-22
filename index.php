<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Money Counter</title>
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
            <span class="navbar-brand fs-3 m-0">
                <i class="bi bi-coin me-2"></i>Money Counter
            </span>
            <div class="d-flex align-items-center gap-2">
                <button id="btn-bluetooth-connect" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-2 shadow-sm transition">
                    <i class="bi bi-bluetooth me-1"></i> <span id="bluetooth-status-text">Hubungkan Printer</span>
                </button>
                <button type="button" id="btn-reset-form" class="btn btn-outline-danger btn-sm rounded-pill px-3 py-2 shadow-sm">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </button>
                <a href="history.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2 shadow-sm">
                    <i class="bi bi-clock-history me-1"></i> Riwayat
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container py-4 mb-5">
        <div class="row">
            <!-- Banknotes (Kertas) Section -->
            <div class="col-lg-6 mb-4">
                <div class="card money-card h-100">
                    <div class="card-header gradient-header py-3 px-4 d-flex justify-content-between align-items-center">
                        <h4 class="m-0 fs-5 fw-bold"><i class="bi bi-cash-stack me-2"></i>Uang Kertas</h4>
                        <span id="subtotal-kertas-badge" class="badge bg-white text-primary rounded-pill fs-6 px-3">Rp0</span>
                    </div>
                    <div class="card-body p-4" id="kertas-container">
                        <!-- Nominal Uang Kertas -->
                        <?php
                        $kertas = [100000, 50000, 20000, 10000, 5000, 2000, 1000];
                        foreach ($kertas as $val):
                        ?>
                        <div class="row denom-row align-items-center" data-nominal="<?= $val ?>" data-type="kertas">
                            <div class="col-4 col-sm-3">
                                <span class="badge bg-primary-subtle text-primary denom-badge py-2 px-3 rounded-3 text-amount">
                                    <?= number_format($val, 0, ',', '.') ?>
                                </span>
                            </div>
                            <div class="col-5 col-sm-5 d-flex align-items-center justify-content-center">
                                <button type="button" class="btn btn-outline-secondary btn-qty btn-minus" data-action="minus">-</button>
                                <input type="number" class="form-control form-control-sm input-qty mx-2 px-1 text-center" min="0" value="0" placeholder="0">
                                <button type="button" class="btn btn-outline-primary btn-qty btn-plus" data-action="plus">+</button>
                            </div>
                            <div class="col-3 col-sm-4 text-end">
                                <span class="subtotal-text text-amount fs-6">Rp0</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Coins (Koin) Section -->
            <div class="col-lg-6 mb-4">
                <div class="card money-card h-100">
                    <div class="card-header gradient-header bg-success py-3 px-4 d-flex justify-content-between align-items-center" style="background: var(--accent-gradient);">
                        <h4 class="m-0 fs-5 fw-bold"><i class="bi bi-coin me-2"></i>Uang Koin</h4>
                        <span id="subtotal-koin-badge" class="badge bg-white text-success rounded-pill fs-6 px-3">Rp0</span>
                    </div>
                    <div class="card-body p-4" id="koin-container">
                        <!-- Nominal Uang Koin -->
                        <?php
                        $koin = [1000, 500, 200, 100];
                        foreach ($koin as $val):
                        ?>
                        <div class="row denom-row align-items-center" data-nominal="<?= $val ?>" data-type="koin">
                            <div class="col-4 col-sm-3">
                                <span class="badge bg-success-subtle text-success denom-badge py-2 px-3 rounded-3 text-amount">
                                    <?= number_format($val, 0, ',', '.') ?>
                                </span>
                            </div>
                            <div class="col-5 col-sm-5 d-flex align-items-center justify-content-center">
                                <button type="button" class="btn btn-outline-secondary btn-qty btn-minus" data-action="minus">-</button>
                                <input type="number" class="form-control form-control-sm input-qty mx-2 px-1 text-center" min="0" value="0" placeholder="0">
                                <button type="button" class="btn btn-outline-success btn-qty btn-plus" data-action="plus">+</button>
                            </div>
                            <div class="col-3 col-sm-4 text-end">
                                <span class="subtotal-text text-amount fs-6">Rp0</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sticky Bottom Totals Bar -->
    <div class="sticky-totals">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <small class="text-muted d-block text-uppercase fw-bold fs-7">Grand Total</small>
                    <span id="summary-grand-total" class="text-amount fw-bold fs-3 text-dark">Rp0</span>
                </div>
                <div>
                    <button type="button" id="btn-cetak-simpan" class="btn btn-primary rounded-pill px-4 py-2.5 shadow-sm d-flex align-items-center gap-2">
                        <i class="bi bi-printer-fill"></i> Cetak & Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden elements required by JS calc engine -->
    <div class="d-none">
        <span id="summary-total-kertas"></span>
        <span id="summary-total-koin"></span>
        <span id="summary-total-item"></span>
    </div>

    <!-- Popup Modal: Siapa Nama Anda? -->
    <div class="modal fade" id="nameModal" tabindex="-1" aria-labelledby="nameModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-center w-100" id="nameModalLabel">Konfirmasi Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="form-name-confirm">
                        <div class="mb-4 text-center">
                            <label for="input-nama-pengguna" class="form-label fs-5 fw-semibold text-secondary">Siapa nama Anda?</label>
                            <input type="text" class="form-control form-control-lg text-center mt-2 border-primary border-2 rounded-3 shadow-sm" id="input-nama-pengguna" placeholder="Tulis nama operator..." required autocomplete="off">
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-light w-50 py-2.5 rounded-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary w-50 py-2.5 rounded-3 fw-semibold shadow-sm">Cetak & Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Toast Container for Alerts -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1060;">
        <div id="statusToast" class="toast align-items-center text-white border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center gap-2">
                    <i id="toast-icon" class="bi"></i>
                    <span id="toast-message">Pesan disini...</span>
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
    <script src="assets/js/app.js?v=2"></script>
</body>
</html>
