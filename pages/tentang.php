<?php
/**
 * Halaman Tentang Kami (About Us)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

$page_title = 'Tentang Kami - ' . get_setting('nama_rental');
include __DIR__ . '/../includes/header.php';
?>

<div class="bg-primary text-white py-5 mb-5">
    <div class="container text-center py-3">
        <span class="badge bg-info text-dark px-3 py-2 rounded-pill fw-bold mb-3">TENTANG PERUSAHAAN</span>
        <h1 class="display-5 fw-extrabold mb-3">Mengenal <?= e(get_setting('nama_rental')) ?></h1>
        <p class="lead opacity-75 mx-auto" style="max-width: 650px;">
            <?= e(get_setting('slogan')) ?>. Melayani kebutuhan sewa kendaraan pribadi, keluarga, dan instansi bisnis dengan dedikasi tinggi.
        </p>
    </div>
</div>

<div class="container mb-5">
    <!-- Cerita & Visi Misi -->
    <div class="row align-items-center g-5 mb-5">
        <div class="col-lg-6">
            <span class="text-primary fw-bold text-uppercase fs-7">Profil Bisnis</span>
            <h2 class="fw-extrabold text-dark mt-1 mb-4">Pengalaman Sewa Mobil yang Andal, Transparan, & Menyenangkan</h2>
            <p class="text-secondary leading-relaxed mb-3">
                <?= nl2br(e(get_setting('deskripsi'))) ?>
            </p>
            <p class="text-secondary leading-relaxed mb-4">
                Didukung oleh tim mekanik berpengalaman dan armada mobil generasi terbaru, kami senantiasa memastikan kondisi mesin, kebersihan kabin, dan sistem pendingin AC berada dalam standar operasional tertinggi sebelum kendaraan diserahkan ke tangan Anda.
            </p>
            <div class="row g-3">
                <div class="col-sm-6">
                    <div class="p-3 bg-light rounded-3 border d-flex align-items-center gap-3">
                        <i class="bi bi-shield-check text-primary fs-2"></i>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">100% Berasuransi</h6>
                            <small class="text-muted">Perlindungan berkendara</small>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 bg-light rounded-3 border d-flex align-items-center gap-3">
                        <i class="bi bi-clock-history text-primary fs-2"></i>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">Layanan 24/7</h6>
                            <small class="text-muted">Bantuan cepat tanggap</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 text-center">
            <div class="p-4 bg-light rounded-4 border shadow-sm">
                <img src="<?= BASE_URL ?>/assets/images/hero-car.svg" alt="Tentang Rental" class="img-fluid" style="max-height: 320px;">
                <div class="mt-4 p-3 bg-white rounded-3 border text-start">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-dark">Armada Siap Pakai</span>
                        <span class="badge bg-success">100% Lolos Inspeksi</span>
                    </div>
                    <small class="text-secondary">Pengecekan meliputi rem, tekanan ban, oli mesin, AC, dan sanitasi menyeluruh sebelum serah terima.</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Syarat & Ketentuan Sewa -->
    <div id="syarat" class="card border shadow-sm rounded-4 p-4 p-md-5 bg-white">
        <div class="d-flex align-items-center gap-3 mb-4 pb-2 border-bottom">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary rounded-3 text-white p-2 fs-4">
                <i class="bi bi-journal-text"></i>
            </span>
            <div>
                <h4 class="fw-bold mb-0 text-dark">Syarat & Ketentuan Sewa Kendaraan</h4>
                <small class="text-muted">Harap dipahami sebelum melakukan pemesanan</small>
            </div>
        </div>

        <div class="text-secondary leading-relaxed">
            <?= nl2br(e(get_setting('syarat_ketentuan'))) ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

