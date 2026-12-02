<?php
/**
 * Halaman Beranda (Homepage)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

// Sinkronkan status armada mobil
sinkronkan_status_mobil_rental();

// Ambil Kategori Mobil
try {
    $stmtKat = $pdo->query("SELECT * FROM kategori_mobil ORDER BY nama_kategori ASC");
    $kategori_list = $stmtKat->fetchAll();
} catch (Exception $e) {
    $kategori_list = [];
}

// Ambil Mobil Populer / Rekomendasi (Limit 6)
try {
    $stmtMobil = $pdo->query("
        SELECT m.*, k.nama_kategori 
        FROM mobil m
        LEFT JOIN kategori_mobil k ON m.id_kategori = k.id
        WHERE m.status != 'perbaikan'
        ORDER BY m.id ASC
        LIMIT 6
    ");
    $mobil_populer = $stmtMobil->fetchAll();
} catch (Exception $e) {
    $mobil_populer = [];
}

// Ambil Testimoni Pelanggan
try {
    $stmtUlasan = $pdo->query("
        SELECT u.*, us.nama_lengkap, us.foto_profil, m.nama_mobil
        FROM ulasan u
        JOIN users us ON u.id_user = us.id
        JOIN mobil m ON u.id_mobil = m.id
        WHERE u.status = 'tampil'
        ORDER BY u.created_at DESC
        LIMIT 12
    ");
    $testimoni_list = $stmtUlasan->fetchAll();
} catch (Exception $e) {
    $testimoni_list = [];
}

// Ambil Nomor WhatsApp Resmi
$raw_wa = get_setting('no_wa') ?: '081234567890';
$wa_number = preg_replace('/[^0-9]/', '', $raw_wa);
if (str_starts_with($wa_number, '0')) {
    $wa_number = '62' . substr($wa_number, 1);
}

// Data Armada untuk Animasi Hero Showcase (Diambil Langsung Dari Katalog Mobil)
$hero_cars = !empty($mobil_populer) ? array_slice($mobil_populer, 0, 5) : [];
$default_hero_car = !empty($hero_cars) ? $hero_cars[0] : [
    'id' => 1,
    'nama_mobil' => 'Toyota All New Avanza 1.5 G',
    'merek' => 'Toyota',
    'model' => 'Avanza 1.5 G',
    'nama_kategori' => 'MPV Keluarga',
    'harga_sewa' => 450000,
    'gambar' => 'avanza.png'
];

$page_title = 'Sewa Mobil Nyaman, Aman, dan Terpercaya';
include __DIR__ . '/../includes/header.php';
?>

<!-- ==========================================
     HERO SECTION DENGAN ANIMASI INTERAKTIF
     ========================================== -->
<section class="hero-section">
    <!-- Ambient Background Light Orbs & Grid -->
    <div class="hero-bg-orb orb-1"></div>
    <div class="hero-bg-orb orb-2"></div>
    <div class="hero-bg-grid"></div>

    <div class="container position-relative" style="z-index: 2;">
        <div class="row align-items-center g-5">
            <!-- Kolom Kiri: Copywriting & CTA -->
            <div class="col-lg-6">
                <div class="d-inline-flex align-items-center gap-2 bg-primary bg-opacity-25 text-info border border-info border-opacity-30 px-3 py-2 rounded-pill fw-semibold mb-3 shadow-sm hero-pill-badge">
                    <span class="pulse-dot bg-info"></span>
                    <span>Armada Terbaru 2026 &bull; Terawat 100%</span>
                </div>
                <h1 class="display-4 fw-extrabold text-white mb-3 lh-sm">
                    Jelajahi Setiap Perjalanan dengan <span class="text-gradient-cyan">Kenyamanan Terbaik</span>
                </h1>
                <p class="lead text-light opacity-75 mb-4" style="max-width: 580px;">
                    <?= e(get_setting('slogan')) ?>. Nikmati sewa mobil lepas kunci atau dengan sopir profesional berstandar bintang 5 di seluruh Jabodetabek.
                </p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="<?= BASE_URL ?>/pages/mobil.php" class="btn btn-primary btn-lg px-4 py-3 fw-bold shadow-lg hero-cta-btn">
                        <i class="bi bi-car-front-fill me-2"></i> Pilih Mobil Sekarang
                    </a>
                    <a href="#cara-pesan" class="btn btn-outline-light btn-lg px-4 py-3 fw-semibold">
                        <i class="bi bi-play-circle me-2"></i> Cara Pemesanan
                    </a>
                </div>

                <!-- Trust Badges di Bawah CTA -->
                <div class="d-flex flex-wrap align-items-center gap-4 pt-3 border-top border-white border-opacity-10 text-light opacity-75 small">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check text-info fs-5"></i>
                        <span>Asuransi All-Risk</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-clock-history text-info fs-5"></i>
                        <span>Layanan Siaga 24/7</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill text-info fs-5"></i>
                        <span>Tanpa Biaya Tersembunyi</span>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Panggung Mobil Interaktif & Beranimasi -->
            <div class="col-lg-6">
                <div class="hero-car-stage">
                    <!-- Glow Ambient Backlight -->
                    <div class="hero-car-glow"></div>

                    <!-- Floating Badge 1: Rating (Kiri Atas) -->
                    <!-- <div class="hero-floating-badge badge-top-left">
                        <div class="d-flex align-items-center gap-2">
                            <div class="badge-star-circle">
                                <i class="bi bi-star-fill text-warning"></i>
                            </div>
                            <div>
                                <div class="fw-bold fs-7 text-white">4.9 / 5.0 Rating</div>
                                <div class="text-info fs-8">1.250+ Pelanggan Puas</div>
                            </div>
                        </div>
                    </div> -->

                    <!-- Floating Badge 2: Jaminan Steril (Kanan Bawah) -->
                    <!-- <div class="hero-floating-badge badge-bottom-right">
                        <div class="d-flex align-items-center gap-2">
                            <div class="badge-icon-circle bg-success bg-opacity-25 text-success">
                                <i class="bi bi-patch-check-fill"></i>
                            </div>
                            <div>
                                <div class="fw-bold fs-7 text-white">Unit Steril & Prima</div>
                                <div class="text-light opacity-75 fs-8">Disinfeksi Sebelum Jalan</div>
                            </div>
                        </div>
                    </div> -->

                    <!-- Gambar Mobil Utama Beranimasi Floating & Synchronized Shadow (Sesuai Katalog) -->
                    <!-- <div class="hero-car-wrapper">
                        <img id="heroMainCarImg" 
                             src="<?= get_car_image($default_hero_car['gambar']) ?>" 
                             alt="<?= e($default_hero_car['nama_mobil']) ?>" 
                             class="hero-car-img" 
                             referrerpolicy="no-referrer">
                        <div class="hero-car-shadow"></div>
                    </div> -->

                    <!-- Box Info Mobil Aktif Sesuai Katalog -->
                    <!-- <div class="hero-active-car-info">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <span class="badge bg-info text-dark fw-bold rounded-pill px-2 py-0 fs-8" id="heroCarCategory">
                                    <?= e($default_hero_car['nama_kategori'] ?? 'Armada Unggulan') ?>
                                </span>
                                <h5 class="fw-bold text-white mb-0 mt-1" id="heroCarTitle">
                                    <?= e($default_hero_car['nama_mobil']) ?>
                                </h5>
                            </div>
                            <div class="text-end">
                                <small class="text-light opacity-75 d-block fs-8">Mulai Dari</small>
                                <span class="fw-extrabold text-info fs-5" id="heroCarPrice">
                                    <?= format_rupiah($default_hero_car['harga_sewa']) ?><span class="fs-8 text-light opacity-75 fw-normal">/hari</span>
                                </span>
                            </div>
                        </div> -->
                        <!-- <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top border-white border-opacity-10">
                            <a id="heroCarDetailLink" href="<?= BASE_URL ?>/pages/detail_mobil.php?id=<?= $default_hero_car['id'] ?>" class="text-info small text-decoration-none fw-semibold">
                                <i class="bi bi-info-circle me-1"></i> Detail Spesifikasi
                            </a>
                            <a id="heroCarBookingLink" href="<?= BASE_URL ?>/pages/pemesanan.php?mobil_id=<?= $default_hero_car['id'] ?>" class="btn btn-primary btn-sm px-3 fw-bold rounded-pill">
                                <i class="bi bi-calendar-check me-1"></i> Pesan Sekarang
                            </a>
                        </div>
                    </div> -->

                    <!-- Tombol Switcher Ganti Mobil Interaktif Dari Katalog Mobil -->
                    <!-- <?php if (!empty($hero_cars)): ?>
                    <div class="hero-car-switcher mt-3">
                        <?php foreach ($hero_cars as $idx => $c): ?>
                            <button type="button" class="hero-switch-btn <?= $idx === 0 ? 'active' : '' ?>" 
                                    data-car-name="<?= e($c['nama_mobil']) ?>" 
                                    data-car-cat="<?= e($c['nama_kategori'] ?? 'Armada Unggulan') ?>" 
                                    data-car-price="<?= format_rupiah($c['harga_sewa']) ?>" 
                                    data-car-img="<?= get_car_image($c['gambar']) ?>"
                                    data-car-id="<?= $c['id'] ?>">
                                <i class="bi bi-car-front-fill me-1 text-info"></i> <?= e($c['merek'] . ' ' . ($c['model'] ?: $c['nama_mobil'])) ?>
                            </button>
                        <?php endforeach; ?>
                    </div> -->
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================
     FORM PENCARIAN CEPAT
     ========================================== -->
<div class="container">
    <div class="hero-search-box p-4 p-md-5">
        <h5 class="fw-bold mb-4 text-dark d-flex align-items-center gap-2">
            <i class="bi bi-search text-primary"></i> Temukan Kendaraan Sesuai Kebutuhan Anda
        </h5>
        <form action="<?= BASE_URL ?>/pages/mobil.php" method="GET">
            <div class="row g-3">
                <div class="col-lg-3 col-md-6">
                    <label for="tgl_mulai_search" class="form-label fw-semibold small text-secondary">Tanggal Mulai Sewa</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-calendar-event"></i></span>
                        <input type="date" class="form-control" id="tgl_mulai_search" name="tgl_mulai" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label for="tgl_selesai_search" class="form-label fw-semibold small text-secondary">Tanggal Pengembalian</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-calendar-check"></i></span>
                        <input type="date" class="form-control" id="tgl_selesai_search" name="tgl_selesai" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label for="kategori_search" class="form-label fw-semibold small text-secondary">Kategori Kendaraan</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-tags"></i></span>
                        <select class="form-select" id="kategori_search" name="kategori">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?= $kat['id'] ?>"><?= e($kat['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 py-2 d-flex align-items-center justify-content-center gap-2 fw-bold" style="height: 42px;">
                        <i class="bi bi-search"></i> Cari Mobil Tersedia
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================
     ANIMATED STATS COUNTER BANNER (PENCAPAIAN)
     ========================================== -->
<div class="container mt-4 mb-2">
    <div class="stats-counter-banner p-4 rounded-4 shadow-sm">
        <div class="row g-4 text-center">
            <div class="col-6 col-lg-3">
                <div class="stat-box">
                    <div class="stat-icon-wrap text-primary">
                        <i class="bi bi-car-front-fill"></i>
                    </div>
                    <div class="stat-number-wrap">
                        <span class="counter" data-target="50">0</span><span class="stat-plus">+</span>
                    </div>
                    <p class="stat-label mb-0">Armada Mobil Prima</p>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-box">
                    <div class="stat-icon-wrap text-info">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <div class="stat-number-wrap">
                        <span class="counter" data-target="15000">0</span><span class="stat-plus">+</span>
                    </div>
                    <p class="stat-label mb-0">Perjalanan Sukses</p>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-box">
                    <div class="stat-icon-wrap text-warning">
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <div class="stat-number-wrap">
                        <span class="counter" data-target="99.8" data-decimal="1">0</span><span class="stat-plus">%</span>
                    </div>
                    <p class="stat-label mb-0">Kepuasan Pelanggan</p>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-box">
                    <div class="stat-icon-wrap text-success">
                        <i class="bi bi-headset"></i>
                    </div>
                    <div class="stat-number-wrap">
                        <span>24/7</span>
                    </div>
                    <p class="stat-label mb-0">Layanan Siaga Penuh</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================
     REKOMENDASI MOBIL POPULER
     ========================================== -->
<section class="py-5 mt-4">
    <div class="container py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
            <div>
                <span class="text-primary fw-bold text-uppercase fs-7 letter-spacing-1">Pilihan Terbaik</span>
                <h2 class="fw-extrabold text-dark mt-1">Armada Mobil Populer</h2>
                <p class="text-secondary mb-0">Kendaraan favorit yang paling sering disewa oleh pelanggan setia kami.</p>
            </div>
            <a href="<?= BASE_URL ?>/pages/mobil.php" class="btn btn-outline-primary btn-sm mt-3 mt-md-0 fw-semibold">
                Lihat Seluruh Mobil <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php if (!empty($mobil_populer)): ?>
                <?php foreach ($mobil_populer as $mobil): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="car-card">
                            <div class="car-card-img-wrapper">
                                <span class="car-status-badge">
                                    <?= badge_status_mobil($mobil['status']) ?>
                                </span>
                                <span class="car-category-badge">
                                    <?= e($mobil['nama_kategori'] ?? 'Mobil') ?>
                                </span>
                                <img src="<?= get_car_image($mobil['gambar']) ?>" alt="<?= e($mobil['nama_mobil']) ?>" loading="lazy" referrerpolicy="no-referrer">
                            </div>

                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="mb-2">
                                    <span class="text-muted small fw-semibold text-uppercase"><?= e($mobil['merek']) ?> • <?= e($mobil['tahun']) ?></span>
                                    <h5 class="fw-bold text-dark mb-1 text-truncate"><?= e($mobil['nama_mobil']) ?></h5>
                                </div>

                                <div class="car-specs-grid">
                                    <div class="spec-item">
                                        <i class="bi bi-people-fill"></i>
                                        <span><?= $mobil['kapasitas'] ?> Kursi</span>
                                    </div>
                                    <div class="spec-item">
                                        <i class="bi bi-gear-fill"></i>
                                        <span><?= e($mobil['transmisi']) ?></span>
                                    </div>
                                    <div class="spec-item">
                                        <i class="bi bi-fuel-pump-fill"></i>
                                        <span><?= e($mobil['bahan_bakar']) ?></span>
                                    </div>
                                    <div class="spec-item">
                                        <i class="bi bi-palette-fill"></i>
                                        <span><?= e($mobil['warna']) ?></span>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between mt-auto pt-3">
                                    <div>
                                        <span class="text-muted small d-block">Harga Sewa / Hari</span>
                                        <span class="fs-5 fw-extrabold text-primary"><?= format_rupiah($mobil['harga_sewa']) ?></span>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="<?= BASE_URL ?>/pages/detail_mobil.php?id=<?= $mobil['id'] ?>" class="btn btn-outline-secondary btn-sm px-3" title="Lihat Detail Spesifikasi">
                                            Detail
                                        </a>
                                        <?php if ($mobil['status'] === 'tersedia'): ?>
                                            <?php if (is_admin()): ?>
                                                <a href="<?= BASE_URL ?>/admin/mobil/edit.php?id=<?= $mobil['id'] ?>" class="btn btn-outline-primary btn-sm px-3" title="Kelola Armada Mobil di Panel Admin">
                                                    Kelola
                                                </a>
                                            <?php else: ?>
                                                <a href="<?= BASE_URL ?>/pages/pemesanan.php?mobil_id=<?= $mobil['id'] ?>" class="btn btn-primary btn-sm px-3">
                                                    Pesan
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <button class="btn btn-secondary btn-sm px-3" disabled>
                                                Penuh
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <p class="text-muted">Belum ada armada mobil yang ditampilkan.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ==========================================
     KEUNGGULAN LAYANAN KAMI
     ========================================== -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="text-primary fw-bold text-uppercase fs-7">Mengapa Memilih Autoria?</span>
            <h2 class="fw-extrabold text-dark mt-1">Standar Layanan Rental Terbaik</h2>
            <p class="text-secondary mx-auto" style="max-width: 600px;">Kami memberikan jaminan kepuasan, keamanan, dan kenyamanan tanpa kompromi untuk setiap perjalanan Anda.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="perk-card text-center">
                    <div class="perk-icon mx-auto">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Mobil Terawat & Higienis</h5>
                    <p class="text-secondary small mb-0">Setiap armada diservis rutin di bengkel resmi, dicuci bersih, dan disterilkan sebelum serah terima.</p>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="perk-card text-center">
                    <div class="perk-icon mx-auto">
                        <i class="bi bi-key-fill"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Lepas Kunci / Sopir</h5>
                    <p class="text-secondary small mb-0">Nikmati privasi berkendara mandiri atau kenyamanan bersama sopir ramah dan berpengalaman.</p>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="perk-card text-center">
                    <div class="perk-icon mx-auto">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Harga Jujur & Transparan</h5>
                    <p class="text-secondary small mb-0">Tarif sewa jelas tanpa biaya siluman tersembunyi. Termasuk asuransi perlindungan standar.</p>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="perk-card text-center">
                    <div class="perk-icon mx-auto">
                        <i class="bi bi-headset"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Dukungan Darurat 24/7</h5>
                    <p class="text-secondary small mb-0">Customer care kami siap melayani Anda 24 jam penuh untuk bantuan kendala atau pertanyaan rute.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================
     CARA PEMESANAN (HOW TO ORDER)
     ========================================== -->
<section id="cara-pesan" class="py-5">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="text-primary fw-bold text-uppercase fs-7">Proses Cepat & Praktis</span>
            <h2 class="fw-extrabold text-dark mt-1">4 Langkah Mudah Menyewa Mobil</h2>
            <p class="text-secondary mx-auto" style="max-width: 600px;">Hanya butuh beberapa menit dari memilih armada hingga kunci mobil di tangan Anda.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-3 col-md-6 text-center">
                <div class="step-number">1</div>
                <h5 class="fw-bold mb-2">Pilih Mobil</h5>
                <p class="text-secondary small">Telusuri katalog kami dan pilih kendaraan yang paling sesuai dengan kebutuhan kapasitas dan anggaran Anda.</p>
            </div>

            <div class="col-lg-3 col-md-6 text-center">
                <div class="step-number">2</div>
                <h5 class="fw-bold mb-2">Tentukan Jadwal</h5>
                <p class="text-secondary small">Pilih tanggal mulai, tanggal kembali, opsi lepas kunci atau dengan sopir, serta alamat penjemputan.</p>
            </div>

            <div class="col-lg-3 col-md-6 text-center">
                <div class="step-number">3</div>
                <h5 class="fw-bold mb-2">Bayar & Verifikasi</h5>
                <p class="text-secondary small">Lakukan pembayaran via Transfer Bank atau E-Wallet, lalu unggah bukti transfer untuk diverifikasi admin.</p>
            </div>

            <div class="col-lg-3 col-md-6 text-center">
                <div class="step-number">4</div>
                <h5 class="fw-bold mb-2">Mobil Siap Meluncur</h5>
                <p class="text-secondary small">Mobil diantar ke alamat Anda tepat waktu atau siap diambil di kantor kami dengan kondisi prima.</p>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================
     TESTIMONI PELANGGAN (SCROLL KESAMPING & BERANIMASI)
     ========================================== -->
<?php if (!empty($testimoni_list)): ?>
<section class="py-5 bg-light border-top border-bottom overflow-hidden">
    <div class="container py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4">
            <div>
                <span class="text-primary fw-bold text-uppercase fs-7 letter-spacing-1">Testimoni Nyata</span>
                <h2 class="fw-extrabold text-dark mt-1">Kata Mereka Tentang Kami</h2>
                <p class="text-secondary mb-0">Pengalaman asli dan penilaian langsung dari pelanggan setia kami.</p>
            </div>
            <!-- Tombol Navigasi Scroll Kesamping -->
            <div class="d-flex align-items-center gap-2 mt-3 mt-md-0">
                <button type="button" class="review-carousel-btn btn-scroll-prev" title="Geser ke Kiri" aria-label="Geser Kiri">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <button type="button" class="review-carousel-btn btn-scroll-next" title="Geser ke Kanan" aria-label="Geser Kanan">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>

        <!-- Horizontal Scroll Container -->
        <div class="reviews-carousel-wrapper">
            <div class="reviews-scroll-container" data-horizontal-scroll>
                <?php foreach ($testimoni_list as $testi): ?>
                    <div class="review-slide-card">
                        <!-- Floating Animated Quote Badge -->
                        <div class="quote-icon-badge">
                            <i class="bi bi-quote"></i>
                        </div>

                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-3 pe-4">
                                <div class="star-rating">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <i class="bi bi-star<?= $s <= $testi['rating'] ? '-fill text-warning' : ' text-muted' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <span class="badge bg-primary bg-opacity-10 text-primary small px-2 py-1 rounded-pill mb-3 d-inline-flex align-items-center">
                                <i class="bi bi-car-front-fill me-1"></i> <?= e($testi['nama_mobil']) ?>
                            </span>

                            <p class="text-dark fst-italic mb-4" style="line-height: 1.6; font-size: 0.92rem;">
                                "<?= e($testi['komentar']) ?>"
                            </p>
                        </div>

                        <div class="d-flex align-items-center gap-3 pt-3 border-top border-light-subtle">
                            <img src="<?= get_user_avatar($testi['foto_profil'] ?? null) ?>" alt="User" class="rounded-circle border" width="46" height="46" style="object-fit: cover;">
                            <div>
                                <h6 class="mb-0 fw-bold text-dark fs-7"><?= e($testi['nama_lengkap']) ?></h6>
                                <small class="text-muted fs-8"><?= format_tanggal($testi['created_at']) ?></small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ==========================================
     CALL TO ACTION BANNER
     ========================================== -->
<section class="py-5 text-white text-center cta-section-banner">
    <div class="container py-4">
        <h2 class="display-6 fw-extrabold mb-3">Siap Memulai Perjalanan Impian Anda?</h2>
        <p class="lead opacity-75 mb-4 mx-auto" style="max-width: 650px;">
            Booking sekarang dan nikmati penawaran harga sewa spesial hari ini. Armada bersih, aman, dan siap jalan menanti Anda.
        </p>
        <div class="d-flex justify-content-center gap-3">
            <a href="<?= BASE_URL ?>/pages/mobil.php" class="btn btn-light btn-lg px-4 py-3 fw-bold text-primary">
                <i class="bi bi-car-front-fill me-2"></i> Jelajahi Seluruh Mobil
            </a>
            <a href="https://wa.me/<?= $wa_number ?>?text=Halo%20Autoria%20Rental,%20saya%20ingin%20konsultasi%20sewa%20mobil" target="_blank" class="btn btn-outline-light btn-lg px-4 py-3 fw-bold">
                <i class="bi bi-whatsapp me-2"></i> Konsultasi WhatsApp
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
