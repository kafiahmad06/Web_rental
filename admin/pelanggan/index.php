<?php
/**
 * Admin - Manajemen Pelanggan (List, Search)
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$search_q = trim($_GET['q'] ?? '');

$sql = "
    SELECT u.*, 
           (SELECT COUNT(*) FROM pemesanan WHERE id_user = u.id) AS total_sewa,
           (SELECT COALESCE(SUM(total_biaya), 0) FROM pemesanan WHERE id_user = u.id AND status = 'selesai') AS total_spent
    FROM users u
    WHERE u.role = 'pelanggan'
";
$params = [];

if (!empty($search_q)) {
    $sql .= " AND (u.nama_lengkap LIKE :q OR u.email LIKE :q OR u.username LIKE :q OR u.no_telp LIKE :q OR u.no_ktp LIKE :q)";
    $params[':q'] = '%' . $search_q . '%';
}

$sql .= " ORDER BY u.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $daftar_pelanggan = $stmt->fetchAll();
} catch (PDOException $e) {
    $daftar_pelanggan = [];
}

$page_title = 'Data Pelanggan';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Manajemen Data Pelanggan</h3>
        <p class="text-secondary small mb-0">Kelola informasi akun pengguna, kontak, verifikasi KTP, dan statistik sewa pelanggan.</p>
    </div>
</div>

<!-- Search Bar -->
<div class="admin-card p-3 mb-4">
    <form action="<?= BASE_URL ?>/admin/pelanggan/index.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="q" value="<?= e($search_q) ?>" placeholder="Cari nama / email / no telp / NIK KTP...">
            </div>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">Cari Pelanggan</button>
        </div>
        <div class="col-md-2">
            <a href="<?= BASE_URL ?>/admin/pelanggan/index.php" class="btn btn-outline-secondary btn-sm w-100">Reset</a>
        </div>
    </form>
</div>

<div class="admin-card">
    <div class="admin-card-header">
        <h6 class="admin-card-title">Daftar Pelanggan Terdaftar (<?= count($daftar_pelanggan) ?> Pengguna)</h6>
    </div>

    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead>
                <tr>
                    <th>PROFIL</th>
                    <th>NAMA LENGKAP</th>
                    <th>EMAIL & USERNAME</th>
                    <th>KONTAK / WA</th>
                    <th>NO. KTP</th>
                    <th>TOTAL SEWA</th>
                    <th>TOTAL BELANJA</th>
                    <th>STATUS</th>
                    <th class="text-end">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($daftar_pelanggan)): ?>
                    <?php foreach ($daftar_pelanggan as $plg): ?>
                        <tr>
                            <td>
                                <img src="<?= get_user_avatar($plg['foto_profil'] ?? null) ?>" alt="Avatar" class="rounded-circle border" width="40" height="40" style="object-fit: cover;">
                            </td>
                            <td>
                                <strong class="text-dark d-block"><?= e($plg['nama_lengkap']) ?></strong>
                                <small class="text-muted">Terdaftar: <?= date('d/m/Y', strtotime($plg['created_at'])) ?></small>
                            </td>
                            <td>
                                <span class="d-block text-dark"><?= e($plg['email']) ?></span>
                                <small class="text-muted">@<?= e($plg['username']) ?></small>
                            </td>
                            <td>
                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $plg['no_telp']) ?>" target="_blank" class="text-success fw-semibold text-decoration-none">
                                    <i class="bi bi-whatsapp me-1"></i><?= e($plg['no_telp']) ?>
                                </a>
                            </td>
                            <td>
                                <span class="text-secondary small"><?= e($plg['no_ktp'] ?? '-') ?></span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1"><?= $plg['total_sewa'] ?> Kali</span>
                            </td>
                            <td>
                                <strong class="text-primary"><?= format_rupiah($plg['total_spent']) ?></strong>
                            </td>
                            <td>
                                <span class="badge <?= $plg['status'] === 'aktif' ? 'bg-success' : 'bg-danger' ?> rounded-pill px-2 py-1 fs-8">
                                    <?= ucfirst($plg['status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= BASE_URL ?>/admin/pelanggan/detail.php?id=<?= $plg['id'] ?>" class="btn btn-outline-info" title="Lihat Riwayat & Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/pelanggan/edit.php?id=<?= $plg['id'] ?>" class="btn btn-outline-primary" title="Edit Data">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/pelanggan/hapus.php?id=<?= $plg['id'] ?>&token=<?= csrf_token() ?>" class="btn btn-outline-danger btn-confirm" data-confirm-message="Hapus pelanggan <?= e($plg['nama_lengkap']) ?>? Data transaksi terkait juga akan dihapus!" title="Hapus Pelanggan">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">Belum ada data pelanggan yang sesuai dengan pencarian.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

