<?php
/**
 * Halaman Detail Spesifikasi Mobil
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

$id_mobil = (int)($_GET['id'] ?? 0);
if ($id_mobil <= 0) {
    header('Location: ' . BASE_URL . '/pages/mobil.php');
    exit;
}

// Sinkronkan status ketersediaan mobil jika ada sewa yang sudah selesai
sinkronkan_status_mobil_rental($id_mobil);

// Ambil data mobil
try {
    $stmt = $pdo->prepare("
        SELECT m.*, k.nama_kategori 
        FROM mobil m
        LEFT JOIN kategori_mobil k ON m.id_kategori = k.id
        WHERE m.id = ? LIMIT 1
    ");
    $stmt->execute([$id_mobil]);
    $mobil = $stmt->fetch();

    if (!$mobil) {
        set_flash('danger', 'Data mobil tidak ditemukan.');
        header('Location: ' . BASE_URL . '/pages/mobil.php');
        exit;
    }

    // Proses kirim ulasan & komentar dari halaman detail mobil
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'kirim_ulasan') {
        if (!is_logged_in()) {
            set_flash('danger', 'Silakan login terlebih dahulu untuk mengirimkan ulasan atau komentar.');
            header('Location: ' . BASE_URL . '/auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }

        verify_csrf();

        $currentUser = current_user();
        $rating   = (int)($_POST['rating'] ?? 5);
        $komentar = trim($_POST['komentar'] ?? '');

        if ($rating < 1 || $rating > 5) {
            $rating = 5;
        }

        if (empty($komentar)) {
            set_flash('danger', 'Komentar atau ulasan tidak boleh kosong.');
            header('Location: ' . BASE_URL . '/pages/detail_mobil.php?id=' . $id_mobil . '#ulasan-section');
            exit;
        }

        try {
            // Cek apakah user pernah punya sewa selesai untuk mobil ini
            $stmtCekPesan = $pdo->prepare("
                SELECT id FROM pemesanan 
                WHERE id_user = ? AND id_mobil = ? AND status = 'selesai'
                ORDER BY id DESC LIMIT 1
            ");
            $stmtCekPesan->execute([$currentUser['id'], $id_mobil]);
            $pesananUser = $stmtCekPesan->fetch();
            $idPemesanan = $pesananUser ? $pesananUser['id'] : null;

            $stmtInsert = $pdo->prepare("
                INSERT INTO ulasan (id_pemesanan, id_user, id_mobil, rating, komentar, status)
                VALUES (?, ?, ?, ?, ?, 'tampil')
            ");
            $stmtInsert->execute([
                $idPemesanan,
                $currentUser['id'],
                $id_mobil,
                $rating,
                $komentar
            ]);

            set_flash('success', 'Terima kasih! Ulasan dan komentar Anda berhasil dikirimkan.');
            header('Location: ' . BASE_URL . '/pages/detail_mobil.php?id=' . $id_mobil . '#ulasan-section');
            exit;
        } catch (PDOException $e) {
            set_flash('danger', 'Gagal menyimpan ulasan: ' . $e->getMessage());
            header('Location: ' . BASE_URL . '/pages/detail_mobil.php?id=' . $id_mobil . '#ulasan-section');
            exit;
        }
    }

    // Ambil ulasan khusus mobil ini
    $stmtUlasan = $pdo->prepare("
        SELECT u.*, us.nama_lengkap, us.foto_profil 
        FROM ulasan u
        JOIN users us ON u.id_user = us.id
        WHERE u.id_mobil = ? AND u.status = 'tampil'
        ORDER BY u.created_at DESC
    ");
    $stmtUlasan->execute([$id_mobil]);
    $daftar_ulasan = $stmtUlasan->fetchAll();

    // Hitung rata-rata rating
    $avgRating = 0;
    if (count($daftar_ulasan) > 0) {
        $totalRating = array_sum(array_column($daftar_ulasan, 'rating'));
        $avgRating = round($totalRating / count($daftar_ulasan), 1);
    }
} catch (PDOException $e) {
    die('Database Error: ' . $e->getMessage());
}

// Prefill date jika ada dari filter sebelumnya
$tgl_mulai_prefill = $_GET['tgl_mulai'] ?? date('Y-m-d');
$tgl_selesai_prefill = $_GET['tgl_selesai'] ?? date('Y-m-d', strtotime('+1 day'));

// Fasilitas mobil (diubah dari teks koma menjadi array)
$fasilitas_list = array_filter(array_map('trim', explode(',', $mobil['fasilitas'] ?? '')));

$page_title = $mobil['nama_mobil'] . ' - Detail & Sewa';
include __DIR__ . '/../includes/header.php';
?>

<div class="bg-light py-3 border-bottom mb-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-decoration-none text-muted">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/pages/mobil.php" class="text-decoration-none text-muted">Katalog Mobil</a></li>
                <li class="breadcrumb-item active text-dark fw-bold" aria-current="page"><?= e($mobil['nama_mobil']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <!-- KOLOM KIRI: FOTO & SPESIFIKASI -->
        <div class="col-lg-8">
            <!-- Galeri Utama Mobil -->
            <div class="car-gallery-main mb-4 position-relative">
                <span class="position-absolute top-0 start-0 m-3">
                    <?= badge_status_mobil($mobil['status']) ?>
                </span>
                <span class="position-absolute top-0 end-0 m-3 badge bg-dark text-white px-3 py-2 rounded-pill">
                    <?= e($mobil['nama_kategori'] ?? 'Armada') ?>
                </span>
                <img src="<?= get_car_image($mobil['gambar']) ?>" alt="<?= e($mobil['nama_mobil']) ?>" class="img-fluid" style="max-height: 380px;" referrerpolicy="no-referrer">
            </div>

            <!-- Header Info Mobil -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div>
                    <span class="text-primary fw-bold text-uppercase fs-7"><?= e($mobil['merek']) ?> • TAHUN <?= e($mobil['tahun']) ?></span>
                    <h2 class="fw-extrabold text-dark mb-1"><?= e($mobil['nama_mobil']) ?></h2>
                    <div class="d-flex align-items-center gap-2">
                        <div class="star-rating">
                            <i class="bi bi-star-fill text-warning"></i>
                            <span class="fw-bold text-dark"><?= $avgRating > 0 ? $avgRating : '5.0' ?></span>
                        </div>
                        <span class="text-muted small">(<?= count($daftar_ulasan) ?> Ulasan Pelanggan)</span>
                        <span class="text-muted small">• Plat: <span class="badge bg-light text-dark border"><?= e($mobil['plat_nomor']) ?></span></span>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <!-- Spesifikasi Grid -->
            <h5 class="fw-bold text-dark mb-3">Spesifikasi Kendaraan</h5>
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="p-3 bg-light rounded-3 text-center border">
                        <i class="bi bi-people-fill text-primary fs-3 mb-1 d-block"></i>
                        <span class="text-muted small d-block">Kapasitas</span>
                        <strong class="text-dark"><?= $mobil['kapasitas'] ?> Penumpang</strong>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 bg-light rounded-3 text-center border">
                        <i class="bi bi-gear-fill text-primary fs-3 mb-1 d-block"></i>
                        <span class="text-muted small d-block">Transmisi</span>
                        <strong class="text-dark"><?= e($mobil['transmisi']) ?></strong>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 bg-light rounded-3 text-center border">
                        <i class="bi bi-fuel-pump-fill text-primary fs-3 mb-1 d-block"></i>
                        <span class="text-muted small d-block">Bahan Bakar</span>
                        <strong class="text-dark"><?= e($mobil['bahan_bakar']) ?></strong>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 bg-light rounded-3 text-center border">
                        <i class="bi bi-palette-fill text-primary fs-3 mb-1 d-block"></i>
                        <span class="text-muted small d-block">Warna Mobil</span>
                        <strong class="text-dark"><?= e($mobil['warna']) ?></strong>
                    </div>
                </div>
            </div>

            <!-- Fasilitas Kendaraan -->
            <h5 class="fw-bold text-dark mb-3">Fasilitas & Fitur</h5>
            <div class="d-flex flex-wrap gap-2 mb-4">
                <?php if (!empty($fasilitas_list)): ?>
                    <?php foreach ($fasilitas_list as $fas): ?>
                        <span class="badge bg-white text-dark border p-2 px-3 fw-medium rounded-pill shadow-xs">
                            <i class="bi bi-check-circle-fill text-success me-1"></i> <?= e($fas) ?>
                        </span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="badge bg-white text-dark border p-2 px-3">AC Double Blower, Audio Bluetooth, Sensor Parkir</span>
                <?php endif; ?>
            </div>

            <!-- Deskripsi Kendaraan -->
            <h5 class="fw-bold text-dark mb-3">Deskripsi Kendaraan</h5>
            <div class="text-secondary mb-5 leading-relaxed">
                <?= nl2br(e($mobil['deskripsi'] ?? 'Kendaraan ini selalu dalam kondisi bersih, harum, mesin terawat secara berkala di bengkel resmi, dan siap menemani perjalanan dinas, wisata, maupun keluarga Anda.')) ?>
            </div>

            <!-- ==========================================
                 BAGIAN ULASAN & KOMENTAR PELANGGAN
                 ========================================== -->
            <div class="border-top pt-5 mt-4" id="ulasan-section">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                    <div>
                        <h4 class="fw-extrabold text-dark mb-1">
                            <i class="bi bi-chat-heart text-primary me-2"></i> Ulasan & Komentar Pelanggan
                        </h4>
                        <p class="text-secondary small mb-0">Pendapat nyata dan pengalaman dari penyewa armada <?= e($mobil['nama_mobil']) ?></p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 px-3 py-2 rounded-pill fs-7 fw-bold d-flex align-items-center gap-1">
                            <i class="bi bi-star-fill text-warning"></i>
                            <span><?= $avgRating ?> / 5.0</span>
                        </div>
                        <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill fs-7 fw-semibold">
                            <?= count($daftar_ulasan) ?> Ulasan
                        </span>
                    </div>
                </div>

                <!-- FORMULIR TULIS ULASAN / KOMENTAR BARU -->
                <div class="card border border-light-subtle shadow-sm rounded-4 mb-4 overflow-hidden">
                    <div class="card-header bg-primary bg-opacity-10 border-bottom border-light-subtle py-3 px-4">
                        <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <i class="bi bi-pencil-square text-primary"></i> Tulis Ulasan & Komentar Anda
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <?php if (is_logged_in()): ?>
                            <?php $cur = current_user(); ?>
                            <form action="<?= BASE_URL ?>/pages/detail_mobil.php?id=<?= $mobil['id'] ?>#ulasan-section" method="POST">
                                <?= csrf_input() ?>
                                <input type="hidden" name="action" value="kirim_ulasan">

                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <img src="<?= get_user_avatar($cur['foto_profil'] ?? null) ?>" alt="Avatar" class="rounded-circle border" width="42" height="42" style="object-fit: cover;">
                                    <div>
                                        <span class="small text-muted d-block">Mengirim sebagai:</span>
                                        <strong class="text-dark"><?= e($cur['nama_lengkap']) ?></strong>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-secondary d-block mb-2">Berapa bintang penilaian Anda untuk mobil ini?</label>
                                    <div class="d-flex flex-wrap gap-2" role="group" aria-label="Rating Kepuasan">
                                        <input type="radio" class="btn-check" name="rating" id="rate5" value="5" checked>
                                        <label class="btn btn-outline-warning btn-sm fw-bold px-3 py-2 rounded-pill text-dark" for="rate5">
                                            ⭐⭐⭐⭐⭐ (5 - Sangat Puas)
                                        </label>

                                        <input type="radio" class="btn-check" name="rating" id="rate4" value="4">
                                        <label class="btn btn-outline-warning btn-sm fw-bold px-3 py-2 rounded-pill text-dark" for="rate4">
                                            ⭐⭐⭐⭐ (4 - Puas)
                                        </label>

                                        <input type="radio" class="btn-check" name="rating" id="rate3" value="3">
                                        <label class="btn btn-outline-warning btn-sm fw-bold px-3 py-2 rounded-pill text-dark" for="rate3">
                                            ⭐⭐⭐ (3 - Cukup)
                                        </label>

                                        <input type="radio" class="btn-check" name="rating" id="rate2" value="2">
                                        <label class="btn btn-outline-warning btn-sm fw-bold px-3 py-2 rounded-pill text-dark" for="rate2">
                                            ⭐⭐ (2 - Kurang)
                                        </label>

                                        <input type="radio" class="btn-check" name="rating" id="rate1" value="1">
                                        <label class="btn btn-outline-warning btn-sm fw-bold px-3 py-2 rounded-pill text-dark" for="rate1">
                                            ⭐ (1 - Kecewa)
                                        </label>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="komentarInput" class="form-label small fw-semibold text-secondary">Komentar / Pengalaman Anda *</label>
                                    <textarea class="form-control" id="komentarInput" name="komentar" rows="3" placeholder="Tuliskan ulasan mengenai performa mesin, kebersihan mobil, kenyamanan AC, atau komentar umum Anda..." required></textarea>
                                </div>

                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary fw-bold px-4 py-2 rounded-pill shadow-sm">
                                        <i class="bi bi-send-fill me-1"></i> Kirim Ulasan & Komentar
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="bi bi-chat-right-quote text-primary fs-1 mb-2 d-block"></i>
                                <h6 class="fw-bold text-dark mb-1">Ingin Berbagi Pengalaman atau Komentar?</h6>
                                <p class="text-secondary small mb-3">Silakan masuk (login) ke akun Anda terlebih dahulu untuk mengirimkan ulasan dan penilaian bintang.</p>
                                <a href="<?= BASE_URL ?>/auth/login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI'] . '#ulasan-section') ?>" class="btn btn-outline-primary btn-sm px-4 py-2 fw-bold rounded-pill">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Login Sekarang untuk Menulis Ulasan
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- DAFTAR ULASAN DARI PELANGGAN DENGAN SCROLL KESAMPING & ANIMASI -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-chat-quote me-1 text-primary"></i> Daftar Komentar & Ulasan (<?= count($daftar_ulasan) ?>)
                    </h6>
                    <?php if (count($daftar_ulasan) > 1): ?>
                        <div class="d-flex gap-2">
                            <button type="button" class="review-carousel-btn btn-scroll-prev" style="width: 36px; height: 36px; font-size: 0.9rem;" title="Geser ke Kiri" aria-label="Geser Kiri">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <button type="button" class="review-carousel-btn btn-scroll-next" style="width: 36px; height: 36px; font-size: 0.9rem;" title="Geser ke Kanan" aria-label="Geser Kanan">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($daftar_ulasan)): ?>
                    <div class="reviews-carousel-wrapper">
                        <div class="reviews-scroll-container" data-horizontal-scroll>
                            <?php foreach ($daftar_ulasan as $rev): ?>
                                <div class="review-slide-card" style="flex: 0 0 340px;">
                                    <div class="quote-icon-badge">
                                        <i class="bi bi-quote"></i>
                                    </div>
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-2 pe-4">
                                            <div class="star-rating small">
                                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                                    <i class="bi bi-star<?= $s <= $rev['rating'] ? '-fill text-warning' : ' text-muted' ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>

                                        <?php if (!empty($rev['id_pemesanan'])): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-0 fs-8 rounded-pill mb-2 d-inline-flex align-items-center">
                                                <i class="bi bi-patch-check-fill me-1"></i> Penyewa Terverifikasi
                                            </span>
                                        <?php endif; ?>

                                        <p class="mb-3 text-secondary small fst-italic" style="line-height: 1.6;">
                                            "<?= e($rev['komentar']) ?>"
                                        </p>
                                    </div>

                                    <div class="d-flex align-items-center gap-3 pt-3 border-top border-light-subtle">
                                        <img src="<?= get_user_avatar($rev['foto_profil'] ?? null) ?>" alt="Avatar" class="rounded-circle border" width="40" height="40" style="object-fit: cover;">
                                        <div>
                                            <h6 class="mb-0 fw-bold text-dark fs-7"><?= e($rev['nama_lengkap']) ?></h6>
                                            <small class="text-muted fs-8"><?= format_tanggal($rev['created_at']) ?></small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="p-4 bg-light text-center rounded-3 text-muted small border">
                        <i class="bi bi-chat-square-quote fs-3 d-block mb-2 text-secondary"></i>
                        Belum ada ulasan untuk armada ini. Jadilah yang pertama memberikan ulasan dan komentar!
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- KOLOM KANAN: FORM ESTIMASI BIAYA & BOOKING -->
        <div class="col-lg-4">
            <div class="booking-summary-card">
                <div class="border-bottom pb-3 mb-3">
                    <span class="text-muted small d-block">Tarif Sewa Mobil</span>
                    <h3 class="fw-extrabold text-primary mb-0"><?= format_rupiah($mobil['harga_sewa']) ?> <small class="text-muted fs-6 fw-normal">/ hari</small></h3>
                    <small class="text-secondary d-block mt-1">Opsi Supir: +<?= format_rupiah($mobil['biaya_sopir']) ?> / hari</small>
                </div>

                <?php if ($mobil['status'] === 'tersedia'): ?>
                    <?php if (is_admin()): ?>
                        <div class="alert alert-info border-info border-opacity-25 rounded-4 p-4 text-center">
                            <div class="mb-3">
                                <span class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle" style="width: 56px; height: 56px;">
                                    <i class="bi bi-shield-lock fs-3"></i>
                                </span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">Mode Administrator</h6>
                            <p class="small text-muted mb-3">Akun Administrator tidak dapat melakukan pemesanan sewa mobil. Fitur pemesanan khusus untuk akun Pelanggan.</p>
                            <div class="d-grid gap-2">
                                <a href="<?= BASE_URL ?>/admin/mobil/edit.php?id=<?= $mobil['id'] ?>" class="btn btn-primary btn-sm fw-bold">
                                    <i class="bi bi-gear-fill me-1"></i> Kelola Mobil Ini di Admin
                                </a>
                                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-speedometer2 me-1"></i> Ke Dashboard Admin
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <form action="<?= BASE_URL ?>/pages/pemesanan.php" method="GET">
                            <input type="hidden" name="mobil_id" value="<?= $mobil['id'] ?>">
                            <input type="hidden" id="harga_sewa_per_hari" value="<?= $mobil['harga_sewa'] ?>">
                            <input type="hidden" id="biaya_sopir_per_hari" value="<?= $mobil['biaya_sopir'] ?>">

                            <div class="mb-3">
                                <label for="tgl_mulai" class="form-label small fw-semibold text-secondary">Tanggal Mulai Sewa</label>
                                <input type="date" class="form-control" id="tgl_mulai" name="tgl_mulai" value="<?= e($tgl_mulai_prefill) ?>" min="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="tgl_selesai" class="form-label small fw-semibold text-secondary">Tanggal Pengembalian</label>
                                <input type="date" class="form-control" id="tgl_selesai" name="tgl_selesai" value="<?= e($tgl_selesai_prefill) ?>" min="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="jenis_layanan" class="form-label small fw-semibold text-secondary">Pilihan Layanan</label>
                                <select class="form-select" id="jenis_layanan" name="jenis_layanan">
                                    <option value="lepas_kunci" selected>Lepas Kunci (Setir Sendiri)</option>
                                    <option value="dengan_sopir">Dengan Sopir (+<?= format_rupiah($mobil['biaya_sopir']) ?>/hari)</option>
                                </select>
                            </div>

                            <!-- Rincian Biaya Realtime -->
                            <div class="p-3 bg-light rounded-3 mb-3 border">
                                <div class="d-flex justify-content-between small text-secondary mb-2">
                                    <span>Durasi Sewa:</span>
                                    <strong class="text-dark" id="display_durasi">1 Hari</strong>
                                </div>
                                <div class="d-flex justify-content-between small text-secondary mb-2">
                                    <span>Sewa Mobil:</span>
                                    <strong class="text-dark" id="display_sewa_mobil"><?= format_rupiah($mobil['harga_sewa']) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between small text-secondary mb-2" id="row_biaya_sopir" style="display: none;">
                                    <span>Biaya Sopir:</span>
                                    <strong class="text-dark" id="display_biaya_sopir">Rp 0</strong>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-dark">Estimasi Total:</span>
                                    <span class="fw-extrabold text-primary fs-5" id="display_total_biaya"><?= format_rupiah($mobil['harga_sewa']) ?></span>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary py-2 fw-bold">
                                    <i class="bi bi-calendar-check me-2"></i> Lanjutkan Pemesanan
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-warning text-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill fs-4 d-block mb-1"></i>
                        <strong>Kendaraan Tidak Tersedia</strong>
                        <p class="small mb-0 mt-1">Mobil ini saat ini sedang disewa atau dalam perbaikan. Silakan pilih armada lainnya.</p>
                    </div>
                    <div class="d-grid">
                        <a href="<?= BASE_URL ?>/pages/mobil.php" class="btn btn-outline-primary py-2 fw-bold">
                            Cari Mobil Lain
                        </a>
                    </div>
                <?php endif; ?>

                <div class="mt-4 pt-3 border-top small text-muted">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><i class="bi bi-shield-check text-success me-2"></i>Asuransi standar terlindungi</li>
                        <li class="mb-2"><i class="bi bi-clock-history text-success me-2"></i>Konfirmasi pemesanan cepat</li>
                        <li><i class="bi bi-check-all text-success me-2"></i>Pembatalan fleksibel</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
