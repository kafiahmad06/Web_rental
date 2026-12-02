<?php
/**
 * Admin: Manajemen Ulasan & Komentar Pelanggan
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$filter_status = $_GET['status'] ?? 'semua';
$filter_rating = (int)($_GET['rating'] ?? 0);

// Aksi Toggle Tampil / Sembunyi
if (isset($_GET['action']) && in_array($_GET['action'], ['tampil', 'sembunyi']) && isset($_GET['id'])) {
    $id_review = (int)$_GET['id'];
    $new_status = $_GET['action'];
    try {
        $stmt = $pdo->prepare("UPDATE ulasan SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $id_review]);
        set_flash('success', 'Status ulasan berhasil diperbarui menjadi: ' . ucfirst($new_status));
        header('Location: ' . BASE_URL . '/admin/ulasan/index.php');
        exit;
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal memperbarui status: ' . $e->getMessage());
    }
}

// Aksi Hapus Ulasan
if (isset($_GET['action']) && $_GET['action'] === 'hapus' && isset($_GET['id'])) {
    $id_review = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM ulasan WHERE id = ?");
        $stmt->execute([$id_review]);
        set_flash('success', 'Ulasan berhasil dihapus secara permanen.');
        header('Location: ' . BASE_URL . '/admin/ulasan/index.php');
        exit;
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal menghapus ulasan: ' . $e->getMessage());
    }
}

// Query Ulasan
$sql = "
    SELECT u.*, us.nama_lengkap, us.email, us.foto_profil, m.nama_mobil, m.merek, m.gambar, p.kode_booking
    FROM ulasan u
    JOIN users us ON u.id_user = us.id
    JOIN mobil m ON u.id_mobil = m.id
    LEFT JOIN pemesanan p ON u.id_pemesanan = p.id
    WHERE 1=1
";
$params = [];

if ($filter_status === 'tampil') {
    $sql .= " AND u.status = 'tampil'";
} elseif ($filter_status === 'sembunyi') {
    $sql .= " AND u.status = 'sembunyi'";
}

if ($filter_rating >= 1 && $filter_rating <= 5) {
    $sql .= " AND u.rating = ?";
    $params[] = $filter_rating;
}

$sql .= " ORDER BY u.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $ulasan_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $ulasan_list = [];
}

// Total Statistik
try {
    $total_all = $pdo->query("SELECT COUNT(*) FROM ulasan")->fetchColumn();
    $total_tampil = $pdo->query("SELECT COUNT(*) FROM ulasan WHERE status = 'tampil'")->fetchColumn();
    $total_sembunyi = $pdo->query("SELECT COUNT(*) FROM ulasan WHERE status = 'sembunyi'")->fetchColumn();
    $avg_all = $pdo->query("SELECT ROUND(AVG(rating), 1) FROM ulasan WHERE status = 'tampil'")->fetchColumn() ?: 0;
} catch (Exception $e) {
    $total_all = $total_tampil = $total_sembunyi = $avg_all = 0;
}

$page_title = 'Manajemen Ulasan & Komentar Pelanggan';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-extrabold mb-1">Manajemen Ulasan Pelanggan</h3>
        <p class="text-secondary small mb-0">Kelola ulasan, komentar, dan testimoni bintang yang diberikan oleh penyewa.</p>
    </div>
</div>

<!-- STATS SUMMARY CARDS -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Total Ulasan</span>
                    <div class="stat-value text-primary"><?= $total_all ?></div>
                </div>
                <div class="stat-icon blue">
                    <i class="bi bi-chat-heart"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Ulasan Ditampilkan</span>
                    <div class="stat-value text-success"><?= $total_tampil ?></div>
                </div>
                <div class="stat-icon green">
                    <i class="bi bi-eye"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Disembunyikan</span>
                    <div class="stat-value text-danger"><?= $total_sembunyi ?></div>
                </div>
                <div class="stat-icon red">
                    <i class="bi bi-eye-slash"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Rata-rata Rating</span>
                    <div class="stat-value text-warning">⭐ <?= $avg_all ?></div>
                </div>
                <div class="stat-icon amber">
                    <i class="bi bi-star-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- FILTER BAR -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
        <form action="<?= BASE_URL ?>/admin/ulasan/index.php" method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light text-muted">Status:</span>
                    <select class="form-select" name="status" onchange="this.form.submit()">
                        <option value="semua" <?= $filter_status === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="tampil" <?= $filter_status === 'tampil' ? 'selected' : '' ?>>Tampil di Website</option>
                        <option value="sembunyi" <?= $filter_status === 'sembunyi' ? 'selected' : '' ?>>Disembunyikan</option>
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light text-muted">Rating:</span>
                    <select class="form-select" name="rating" onchange="this.form.submit()">
                        <option value="0" <?= $filter_rating === 0 ? 'selected' : '' ?>>Semua Bintang</option>
                        <option value="5" <?= $filter_rating === 5 ? 'selected' : '' ?>>⭐⭐⭐⭐⭐ (5 Bintang)</option>
                        <option value="4" <?= $filter_rating === 4 ? 'selected' : '' ?>>⭐⭐⭐⭐ (4 Bintang)</option>
                        <option value="3" <?= $filter_rating === 3 ? 'selected' : '' ?>>⭐⭐⭐ (3 Bintang)</option>
                        <option value="2" <?= $filter_rating === 2 ? 'selected' : '' ?>>⭐⭐ (2 Bintang)</option>
                        <option value="1" <?= $filter_rating === 1 ? 'selected' : '' ?>>⭐ (1 Bintang)</option>
                    </select>
                </div>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="<?= BASE_URL ?>/admin/ulasan/index.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter
                </a>
            </div>
        </form>
    </div>
</div>

<!-- TABEL ULASAN -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-body p-0">
        <?php if (!empty($ulasan_list)): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Pelanggan</th>
                            <th>Mobil yang Diulas</th>
                            <th>Rating</th>
                            <th style="min-width: 280px;">Komentar</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ulasan_list as $row): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= get_user_avatar($row['foto_profil']) ?>" alt="User" class="rounded-circle border" width="36" height="36" style="object-fit: cover;">
                                        <div>
                                            <strong class="d-block text-dark small"><?= e($row['nama_lengkap']) ?></strong>
                                            <span class="text-muted fs-8"><?= e($row['email']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= get_car_image($row['gambar']) ?>" alt="Mobil" class="rounded bg-light p-1" width="40" height="40" style="object-fit: contain;">
                                        <div>
                                            <strong class="d-block text-dark small"><?= e($row['nama_mobil']) ?></strong>
                                            <?php if (!empty($row['kode_booking'])): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-8 rounded-pill">
                                                    <i class="bi bi-patch-check-fill me-1"></i> <?= e($row['kode_booking']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-light text-secondary border fs-8 rounded-pill">
                                                    Ulasan Pengunjung
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="star-rating small">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <i class="bi bi-star<?= $s <= $row['rating'] ? '-fill text-warning' : ' text-muted' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="fw-bold small text-dark"><?= $row['rating'] ?>.0</span>
                                </td>
                                <td>
                                    <p class="mb-0 text-dark small" style="line-height: 1.5;">
                                        "<?= e($row['komentar']) ?>"
                                    </p>
                                </td>
                                <td>
                                    <small class="text-secondary"><?= format_tanggal($row['created_at']) ?></small>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'tampil'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 fs-8">
                                            <i class="bi bi-check-circle me-1"></i> Ditampilkan
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2 py-1 fs-8">
                                            <i class="bi bi-eye-slash me-1"></i> Disembunyikan
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($row['status'] === 'tampil'): ?>
                                            <a href="<?= BASE_URL ?>/admin/ulasan/index.php?action=sembunyi&id=<?= $row['id'] ?>" class="btn btn-outline-warning" title="Sembunyikan dari Website">
                                                <i class="bi bi-eye-slash"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= BASE_URL ?>/admin/ulasan/index.php?action=tampil&id=<?= $row['id'] ?>" class="btn btn-outline-success" title="Tampilkan di Website">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?= BASE_URL ?>/admin/ulasan/index.php?action=hapus&id=<?= $row['id'] ?>" class="btn btn-outline-danger btn-confirm" data-confirm-message="Hapus ulasan ini secara permanen?" title="Hapus Ulasan">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-chat-square-text text-muted fs-1 mb-2 d-block"></i>
                <h6 class="fw-bold text-dark">Belum Ada Ulasan</h6>
                <p class="text-secondary small mb-0">Ulasan yang dikirimkan oleh pelanggan akan tampil di sini.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

