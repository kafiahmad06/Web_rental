<?php
/**
 * Admin - Manajemen Mobil (List & Filter)
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

// Sinkronkan status ketersediaan mobil dari data pemesanan
sinkronkan_status_mobil_rental();

$search_q     = trim($_GET['q'] ?? '');
$filter_kat   = trim($_GET['kategori'] ?? '');
$filter_stat  = trim($_GET['status'] ?? '');

// Kategori untuk dropdown filter
$kategori_list = $pdo->query("SELECT * FROM kategori_mobil ORDER BY nama_kategori ASC")->fetchAll();

$sql = "
    SELECT m.*, k.nama_kategori
    FROM mobil m
    LEFT JOIN kategori_mobil k ON m.id_kategori = k.id
    WHERE 1=1
";
$params = [];

if (!empty($search_q)) {
    $sql .= " AND (m.nama_mobil LIKE :q OR m.plat_nomor LIKE :q OR m.merek LIKE :q)";
    $params[':q'] = '%' . $search_q . '%';
}
if (!empty($filter_kat)) {
    $sql .= " AND m.id_kategori = :kat";
    $params[':kat'] = $filter_kat;
}
if (!empty($filter_stat)) {
    $sql .= " AND m.status = :stat";
    $params[':stat'] = $filter_stat;
}

$sql .= " ORDER BY m.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftar_mobil = $stmt->fetchAll();

$page_title = 'Manajemen Mobil';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Manajemen Armada Kendaraan</h3>
        <p class="text-secondary small mb-0">Kelola informasi mobil, tarif sewa per hari, spesifikasi, dan status operasional.</p>
    </div>
    <div>
        <a href="<?= BASE_URL ?>/admin/mobil/tambah.php" class="btn btn-primary fw-bold px-3 py-2 shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> Tambah Mobil Baru
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="admin-card p-3 mb-4">
    <form action="<?= BASE_URL ?>/admin/mobil/index.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="q" value="<?= e($search_q) ?>" placeholder="Cari nama mobil / plat nomor...">
            </div>
        </div>
        <div class="col-md-3">
            <select class="form-select form-select-sm" name="kategori">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategori_list as $kat): ?>
                    <option value="<?= $kat['id'] ?>" <?= ($filter_kat == $kat['id']) ? 'selected' : '' ?>><?= e($kat['nama_kategori']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select form-select-sm" name="status">
                <option value="">Semua Status</option>
                <option value="tersedia" <?= ($filter_stat === 'tersedia') ? 'selected' : '' ?>>Tersedia</option>
                <option value="disewa" <?= ($filter_stat === 'disewa') ? 'selected' : '' ?>>Sedang Disewa</option>
                <option value="perbaikan" <?= ($filter_stat === 'perbaikan') ? 'selected' : '' ?>>Dalam Perbaikan</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-bold">Filter</button>
            <a href="<?= BASE_URL ?>/admin/mobil/index.php" class="btn btn-outline-secondary btn-sm" title="Reset Filter"><i class="bi bi-arrow-clockwise"></i></a>
        </div>
    </form>
</div>

<!-- Tabel Mobil -->
<div class="admin-card">
    <div class="admin-card-header">
        <h6 class="admin-card-title">Daftar Kendaraan (<?= count($daftar_mobil) ?> Unit)</h6>
    </div>

    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead>
                <tr>
                    <th style="width: 80px;">FOTO</th>
                    <th>NAMA MOBIL</th>
                    <th>KATEGORI</th>
                    <th>PLAT NOMOR</th>
                    <th>SPESIFIKASI</th>
                    <th>TARIF SEWA / HARI</th>
                    <th>STATUS</th>
                    <th class="text-end">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($daftar_mobil)): ?>
                    <?php foreach ($daftar_mobil as $m): ?>
                        <tr>
                            <td>
                                <img src="<?= get_car_image($m['gambar']) ?>" alt="Mobil" class="rounded bg-light border p-1" width="70" height="45" style="object-fit: contain;" referrerpolicy="no-referrer">
                            </td>
                            <td>
                                <strong class="text-dark d-block"><?= e($m['nama_mobil']) ?></strong>
                                <small class="text-muted"><?= e($m['merek']) ?> • Tahun <?= e($m['tahun']) ?></small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e($m['nama_kategori'] ?? 'Umum') ?></span>
                            </td>
                            <td>
                                <span class="badge bg-dark text-white px-2 py-1"><?= e($m['plat_nomor']) ?></span>
                            </td>
                            <td>
                                <small class="d-block text-secondary"><?= $m['kapasitas'] ?> Kursi • <?= e($m['transmisi']) ?></small>
                                <small class="text-muted"><?= e($m['bahan_bakar']) ?> • <?= e($m['warna']) ?></small>
                            </td>
                            <td>
                                <strong class="text-primary d-block"><?= format_rupiah($m['harga_sewa']) ?></strong>
                                <small class="text-muted">+Sopir: <?= format_rupiah($m['biaya_sopir']) ?></small>
                            </td>
                            <td>
                                <?= badge_status_mobil($m['status']) ?>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>/admin/mobil/detail.php?id=<?= $m['id'] ?>" class="btn btn-outline-info" title="Lihat Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/mobil/edit.php?id=<?= $m['id'] ?>" class="btn btn-outline-primary" title="Edit Mobil">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/mobil/hapus.php?id=<?= $m['id'] ?>&token=<?= csrf_token() ?>" class="btn btn-outline-danger btn-confirm" data-confirm-message="Hapus mobil <?= e($m['nama_mobil']) ?>? Tindakan ini tidak dapat dibatalkan!" title="Hapus Mobil">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Belum ada unit kendaraan yang sesuai dengan kriteria filter.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

