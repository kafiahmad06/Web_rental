<?php
/**
 * Frontend Footer Template
 */
$wa_number = preg_replace('/[^0-9]/', '', get_setting('no_wa'));
if (strpos($wa_number, '0') === 0) {
    $wa_number = '62' . substr($wa_number, 1);
}
?>
<footer class="footer-custom mt-auto">
    <div class="container">
        <div class="row g-4">
            <!-- Kolom 1: Profil Rental -->
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center bg-primary rounded-3 text-white px-2 py-1 fs-5">
                        <i class="bi bi-car-front-fill"></i>
                    </span>
                    <h5 class="mb-0 text-white"><?= e(get_setting('nama_rental')) ?></h5>
                </div>
                <p class="text-secondary small mb-4">
                    <?= e(get_setting('slogan')) ?>. Kami berkomitmen menyediakan armada terbaik, aman, bersih, dan pelayanan profesional untuk menunjang segala kebutuhan mobilitas Anda.
                </p>
                <div class="d-flex gap-2">
                    <a href="https://wa.me/<?= $wa_number ?>?text=Halo%20Autoria%20Rental,%20saya%20ingin%20tanya%20sewa%20mobil" target="_blank" class="btn btn-success btn-sm d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill">
                        <i class="bi bi-whatsapp"></i> Chat WhatsApp
                    </a>
                </div>
            </div>

            <!-- Kolom 2: Navigasi Cepat -->
            <div class="col-lg-2 col-md-6 col-6">
                <h5>Navigasi</h5>
                <ul class="list-unstyled footer-links small">
                    <li><a href="<?= BASE_URL ?>/index.php"><i class="bi bi-chevron-right me-1"></i> Beranda</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/mobil.php"><i class="bi bi-chevron-right me-1"></i> Daftar Mobil</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/tentang.php"><i class="bi bi-chevron-right me-1"></i> Tentang Kami</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/kontak.php"><i class="bi bi-chevron-right me-1"></i> Hubungi Kami</a></li>
                    <li><a href="<?= BASE_URL ?>/auth/login.php"><i class="bi bi-chevron-right me-1"></i> Masuk / Daftar</a></li>
                </ul>
            </div>

            <!-- Kolom 3: Layanan & Jam Operasional -->
            <div class="col-lg-3 col-md-6 col-6">
                <h5>Layanan Kami</h5>
                <ul class="list-unstyled footer-links small">
                    <li><span class="text-secondary"><i class="bi bi-check2 text-primary me-1"></i> Sewa Lepas Kunci 24 Jam</span></li>
                    <li><span class="text-secondary"><i class="bi bi-check2 text-primary me-1"></i> Sewa Mobil dengan Sopir</span></li>
                    <li><span class="text-secondary"><i class="bi bi-check2 text-primary me-1"></i> Antar Jemput Bandara (Drop Off)</span></li>
                    <li><span class="text-secondary"><i class="bi bi-check2 text-primary me-1"></i> Sewa Harian, Mingguan, Bulanan</span></li>
                    <li><span class="text-secondary"><i class="bi bi-check2 text-primary me-1"></i> Rental Wedding & VIP Car</span></li>
                </ul>
            </div>

            <!-- Kolom 4: Kontak & Alamat -->
            <div class="col-lg-3 col-md-6">
                <h5>Kantor Rental</h5>
                <ul class="list-unstyled text-secondary small mb-3">
                    <li class="d-flex gap-2 mb-2">
                        <i class="bi bi-geo-alt-fill text-danger flex-shrink-0 mt-1"></i>
                        <span>Jl. Raya Telang, Kamal, Bangkalan, Madura</span>
                    </li>
                    <li class="d-flex gap-2 mb-2">
                        <i class="bi bi-telephone-fill text-primary flex-shrink-0 mt-1"></i>
                        <span>0813-4567-8910</span>
                    </li>
                    <li class="d-flex gap-2 mb-2">
                        <i class="bi bi-envelope-fill text-warning flex-shrink-0 mt-1"></i>
                        <span>Boy@gmail.com</span>
                    </li>
                </ul>
            </div>
        </div>

        <hr class="border-secondary my-4 opacity-25">

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small text-secondary">
            <p class="mb-2 mb-md-0">&copy; <?= date('Y') ?> <strong><?= e(get_setting('nama_rental')) ?></strong>. Seluruh Hak Cipta Dilindungi.</p>
            <!-- <div class="d-flex gap-3">
                <span class="badge bg-dark border border-secondary text-light px-2 py-1">PHP Native PDO</span>
                <span class="badge bg-dark border border-secondary text-light px-2 py-1">MySQL</span>
                <span class="badge bg-dark border border-secondary text-light px-2 py-1">Bootstrap 5</span>
            </div> -->
        </div>
    </div>
</footer>

<!-- Chatbot Figur Asisten Pelanggan -->
<?php include __DIR__ . '/chatbot.php'; ?>

<!-- Bootstrap 5.3.3 Bundle with Popper JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>

<?php if (!empty($_SESSION['login_alert'])): ?>
<script>
    (function() {
        function tampilkanLoginAlert() {
            setTimeout(function() {
                alert(<?= json_encode($_SESSION['login_alert']) ?>);
            }, 120);
        }
        if (document.readyState === 'complete') {
            tampilkanLoginAlert();
        } else {
            window.addEventListener('load', tampilkanLoginAlert);
        }
    })();
</script>
<?php unset($_SESSION['login_alert']); ?>
<?php endif; ?>
</body>
</html>
