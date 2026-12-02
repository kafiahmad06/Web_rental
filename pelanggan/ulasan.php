<?php
/**
 * Halaman Pusat Ulasan & Testimoni Pelanggan
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

require_login();
if (is_admin()) {
    header('Location: ' . BASE_URL . '/admin/ulasan/index.php');
    exit;
}
$user = current_user();

$id_pemesanan = (int)($_GET['pemesanan_id'] ?? ($_POST['id_pemesanan'] ?? 0));
$pesanan = null;

// Jika ada parameter pemesanan_id, pastikan milik user dan selesai
if ($id_pemesanan > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, m.nama_mobil, m.merek, m.gambar
            FROM pemesanan p
            JOIN mobil m ON p.id_mobil = m.id
            WHERE p.id = ? AND p.id_user = ? AND p.status = 'selesai'
            LIMIT 1
        ");
        $stmt->execute([$id_pemesanan, $user['id']]);
        $pesanan = $stmt->fetch();

        if (!$pesanan) {
            set_flash('danger', 'Pemesanan tidak ditemukan atau belum berstatus Selesai.');
            header('Location: ' . BASE_URL . '/pelanggan/ulasan.php');
            exit;
        }

        // Cek apakah sudah pernah diulas
        $stmtCheck = $pdo->prepare("SELECT id FROM ulasan WHERE id_pemesanan = ? LIMIT 1");
        $stmtCheck->execute([$id_pemesanan]);
        if ($stmtCheck->fetch()) {
            set_flash('info', 'Anda sudah memberikan ulasan untuk transaksi ini.');
            header('Location: ' . BASE_URL . '/pelanggan/ulasan.php');
            exit;
        }
    } catch (PDOException $e) {
        die('Database Error: ' . $e->getMessage());
    }
}

// Handle Form Submit Ulasan
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $rating = (int)($_POST['rating'] ?? 5);
    $komentar = trim($_POST['komentar'] ?? '');
    $selected_mobil = (int)($_POST['id_mobil'] ?? ($pesanan['id_mobil'] ?? 0));
    $post_pemesanan_id = !empty($_POST['id_pemesanan']) ? (int)$_POST['id_pemesanan'] : null;

    if ($selected_mobil <= 0) {
        $errors[] = 'Silakan pilih mobil yang ingin Anda ulas.';
    }
    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Rating kepuasan harus antara 1 sampai 5 bintang.';
    }
    if (empty($komentar)) {
        $errors[] = 'Tuliskan ulasan atau komentar pengalaman Anda.';
    }

    if (empty($errors)) {
        try {
            $stmtInsert = $pdo->prepare("
                INSERT INTO ulasan (id_pemesanan, id_user, id_mobil, rating, komentar, status)
                VALUES (?, ?, ?, ?, ?, 'tampil')
            ");
            $stmtInsert->execute([
                $post_pemesanan_id,
                $user['id'],
                $selected_mobil,
                $rating,
                $komentar
            ]);

            set_flash('success', 'Terima kasih atas ulasan dan rating yang Anda berikan! Masukan Anda sangat berharga bagi kami.');
            header('Location: ' . BASE_URL . '/pelanggan/ulasan.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Gagal menyimpan ulasan: ' . $e->getMessage();
        }
    }
}

// Ambil riwayat ulasan yang pernah dikirim oleh user ini
try {
    $stmtMyReviews = $pdo->prepare("
        SELECT u.*, m.nama_mobil, m.merek, m.gambar, p.kode_booking
        FROM ulasan u
        JOIN mobil m ON u.id_mobil = m.id
        LEFT JOIN pemesanan p ON u.id_pemesanan = p.id
        WHERE u.id_user = ?
        ORDER BY u.created_at DESC
    ");
    $stmtMyReviews->execute([$user['id']]);
    $my_reviews = $stmtMyReviews->fetchAll();
} catch (PDOException $e) {
    $my_reviews = [];
}

// Ambil daftar mobil yang pernah disewa selesai tapi belum diulas
try {
    $stmtUnreviewed = $pdo->prepare("
        SELECT p.*, m.nama_mobil, m.merek, m.gambar
        FROM pemesanan p
        JOIN mobil m ON p.id_mobil = m.id
        LEFT JOIN ulasan u ON u.id_pemesanan = p.id
        WHERE p.id_user = ? AND p.status = 'selesai' AND u.id IS NULL
        ORDER BY p.tgl_selesai DESC
    ");
    $stmtUnreviewed->execute([$user['id']]);
    $unreviewed_orders = $stmtUnreviewed->fetchAll();
} catch (PDOException $e) {
    $unreviewed_orders = [];
}

// Ambil semua daftar mobil untuk opsi dropdown
try {
    $stmtAllCars = $pdo->query("SELECT id, nama_mobil, merek, model FROM mobil WHERE status != 'perbaikan' ORDER BY nama_mobil ASC");
    $all_cars = $stmtAllCars->fetchAll();
} catch (PDOException $e) {
    $all_cars = [];
}

$page_title = 'Ulasan & Testimoni Pelanggan';
include __DIR__ . '/../includes/header.php';
?>

<div class="bg-primary text-white py-4 mb-4">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div>
                <h3 class="fw-extrabold mb-1">
                    <i class="bi bi-chat-heart text-warning me-2"></i> Ulasan & Testimoni Pelanggan
                </h3>
                <p class="text-light opacity-75 small mb-0">Bagikan kesan, penilaian bintang, dan masukan Anda selama menyewa armada kami.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/pelanggan/dashboard.php" class="btn btn-outline-light btn-sm px-3">
                    <i class="bi bi-arrow-left me-1"></i> Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger shadow-sm mb-4" role="alert">
            <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- JIKA ADA PEMESANAN SELESAI YANG BELUM DIULAS -->
    <?php if (!empty($unreviewed_orders) && empty($pesanan)): ?>
        <div class="alert alert-warning border-warning border-opacity-50 shadow-sm rounded-4 p-4 mb-4">
            <div class="d-flex align-items-start gap-3">
                <i class="bi bi-star-half text-warning fs-1"></i>
                <div class="flex-grow-1">
                    <h5 class="fw-bold text-dark mb-1">Anda Memiliki Penyewaan yang Belum Diulas!</h5>
                    <p class="text-secondary small mb-3">Bagikan pengalaman Anda agar penyewa lain mendapatkan referensi terpercaya.</p>
                    <div class="row g-3">
                        <?php foreach ($unreviewed_orders as $uo): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="bg-white p-3 rounded-3 border d-flex align-items-center justify-content-between gap-3 shadow-sm">
                                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                                        <img src="<?= get_car_image($uo['gambar']) ?>" alt="Mobil" class="rounded bg-light p-1" width="48" height="48" style="object-fit: contain;">
                                        <div class="text-truncate">
                                            <strong class="d-block text-dark small text-truncate"><?= e($uo['nama_mobil']) ?></strong>
                                            <span class="text-muted fs-8">Kode: <?= e($uo['kode_booking']) ?></span>
                                        </div>
                                    </div>
                                    <a href="<?= BASE_URL ?>/pelanggan/ulasan.php?pemesanan_id=<?= $uo['id'] ?>" class="btn btn-primary btn-sm px-3 flex-shrink-0 fw-bold">
                                        Beri Ulasan
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- FORM TULIS ULASAN -->
        <div class="col-lg-6">
            <div class="card border shadow-sm rounded-4 bg-white overflow-hidden h-100">
                <div class="card-header bg-primary bg-opacity-10 py-3 px-4 border-bottom">
                    <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-pencil-square text-primary"></i> 
                        <?= $pesanan ? 'Beri Ulasan untuk ' . e($pesanan['nama_mobil']) : 'Kirim Ulasan & Komentar Baru' ?>
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form action="<?= BASE_URL ?>/pelanggan/ulasan.php<?= $pesanan ? '?pemesanan_id=' . $pesanan['id'] : '' ?>" method="POST">
                        <?= csrf_input() ?>
                        <?php if ($pesanan): ?>
                            <input type="hidden" name="id_pemesanan" value="<?= $pesanan['id'] ?>">
                            <input type="hidden" name="id_mobil" value="<?= $pesanan['id_mobil'] ?>">
                            <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 border mb-4">
                                <img src="<?= get_car_image($pesanan['gambar']) ?>" alt="Mobil" class="bg-white rounded p-2" width="70" height="70" style="object-fit: contain;">
                                <div>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 fs-8 rounded-pill mb-1">
                                        <i class="bi bi-check-circle me-1"></i> Transaksi Selesai
                                    </span>
                                    <h6 class="fw-bold text-dark mb-0"><?= e($pesanan['nama_mobil']) ?></h6>
                                    <small class="text-muted">Kode Booking: <strong><?= e($pesanan['kode_booking']) ?></strong></small>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="mb-3">
                                <label for="selectMobil" class="form-label small fw-semibold text-secondary">Pilih Kendaraan yang Ingin Anda Ulas *</label>
                                <select class="form-select" id="selectMobil" name="id_mobil" required>
                                    <option value="">-- Pilih Armada Mobil --</option>
                                    <?php foreach ($all_cars as $car): ?>
                                        <option value="<?= $car['id'] ?>"><?= e($car['nama_mobil']) ?> (<?= e($car['merek']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary d-block mb-2">Penilaian Bintang Kepuasan *</label>
                            <div class="d-flex flex-wrap gap-2" role="group">
                                <input type="radio" class="btn-check" name="rating" id="star5" value="5" checked>
                                <label class="btn btn-outline-warning btn-sm fw-bold px-3 py-2 rounded-pill text-dark" for="star5">
                                    ⭐⭐⭐⭐⭐ (5 - Sangat Puas)
                                </label>

                                <input type="radio" class="btn-check" name="rating" id="star4" value="4">
                                <label class="btn btn-outline-warning btn-sm fw-bold px-3 py-2 rounded-pill text-dark" for="star4">
                                    ⭐⭐⭐⭐ (4 - Puas)
                                </label>

                                <input type="radio" class="btn-check" name="rating" id="star3" value="3">
                                <label class="btn btn-outline-warning btn-sm fw-bold px-3 py-2 rounded-pill text-dark" for="star3">
                                    ⭐⭐⭐ (3 - Cukup)
                                </label>

                                <input type="radio" class="btn-check" name="rating" id="star2" value="2">
                                <label class="btn btn-outline-warning btn-sm fw-bold px-3 py-2 rounded-pill text-dark" for="star2">
                                    ⭐⭐ (2 - Kurang)
                                </label>

                                <input type="radio" class="btn-check" name="rating" id="star1" value="1">
                                <label class="btn btn-outline-warning btn-sm fw-bold px-3 py-2 rounded-pill text-dark" for="star1">
                                    ⭐ (1 - Kecewa)
                                </label>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="komentarArea" class="form-label small fw-semibold text-secondary">Tuliskan Komentar & Pengalaman Anda *</label>
                            <textarea class="form-control" id="komentarArea" name="komentar" rows="4" placeholder="Ceritakan bagaimana kondisi mesin, kebersihan kabin, keramahan pelayanan, atau kepuasan perjalanan Anda..." required></textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary py-2 px-4 fw-bold shadow-sm rounded-pill">
                                <i class="bi bi-send-fill me-1"></i> Kirim Ulasan
                            </button>
                            <?php if ($pesanan): ?>
                                <a href="<?= BASE_URL ?>/pelanggan/ulasan.php" class="btn btn-outline-secondary py-2 px-3 rounded-pill">
                                    Batal
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- RIWAYAT ULASAN SAYA -->
        <div class="col-lg-6">
            <div class="card border shadow-sm rounded-4 bg-white overflow-hidden h-100">
                <div class="card-header bg-light py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-clock-history text-secondary"></i> Ulasan yang Pernah Anda Kirim
                    </h5>
                    <span class="badge bg-primary rounded-pill"><?= count($my_reviews) ?></span>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($my_reviews)): ?>
                        <div class="vstack gap-3" style="max-height: 520px; overflow-y: auto;">
                            <?php foreach ($my_reviews as $rev): ?>
                                <div class="p-3 bg-light rounded-3 border">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= get_car_image($rev['gambar']) ?>" alt="Mobil" class="rounded bg-white p-1" width="40" height="40" style="object-fit: contain;">
                                            <div>
                                                <h6 class="mb-0 fw-bold text-dark fs-7"><?= e($rev['nama_mobil']) ?></h6>
                                                <small class="text-muted fs-8">
                                                    <?= format_tanggal($rev['created_at']) ?>
                                                    <?php if (!empty($rev['kode_booking'])): ?>
                                                        &bull; Booking: <strong><?= e($rev['kode_booking']) ?></strong>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                        <div class="star-rating">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="bi bi-star<?= $s <= $rev['rating'] ? '-fill text-warning' : ' text-muted' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p class="mb-1 text-secondary small fst-italic">"<?= e($rev['komentar']) ?>"</p>
                                    <div class="d-flex justify-content-end">
                                        <a href="<?= BASE_URL ?>/pages/detail_mobil.php?id=<?= $rev['id_mobil'] ?>#ulasan-section" class="text-primary small text-decoration-none fw-semibold">
                                            Lihat di Halaman Mobil <i class="bi bi-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="bi bi-chat-dots text-muted fs-1 mb-2 d-block"></i>
                            <h6 class="fw-bold text-dark">Belum Ada Ulasan yang Dikirim</h6>
                            <p class="text-secondary small mb-0">Anda belum pernah mengirimkan ulasan atau komentar untuk armada kami.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
