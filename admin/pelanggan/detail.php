<?php
/**
 * Admin - Detail Pelanggan & Riwayat Sewa Lengkap
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$id_user = (int)($_GET['id'] ?? 0);
if ($id_user <= 0) {
    set_flash('danger', 'ID Pelanggan tidak valid.');
    header('Location: ' . BASE_URL . '/admin/pelanggan/index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'pelanggan' LIMIT 1");
    $stmt->execute([$id_user]);
    $plg = $stmt->fetch();

    if (!$plg) {
        set_flash('danger', 'Data pelanggan tidak ditemukan.');
        header('Location: ' . BASE_URL . '/admin/pelanggan/index.php');
        exit;
    }

    // Ambil riwayat pemesanan pelanggan ini
    $stmtOrders = $pdo->prepare("
        SELECT p.*, m.nama_mobil, m.plat_nomor, pb.status AS status_bayar
        FROM pemesanan p
        JOIN mobil m ON p.id_mobil = m.id
        LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
        WHERE p.id_user = ?
        ORDER BY p.created_at DESC
    ");
    $stmtOrders->execute([$id_user]);
    $riwayat_orders = $stmtOrders->fetchAll();

    // Hitung total belanja sukses
    $total_belanja = 0;
    foreach ($riwayat_orders as $ro) {
        if ($ro['status'] === 'selesai') {
            $total_belanja += $ro['total_biaya'];
        }
    }
} catch (PDOException $e) {
    die('Error: ' . $e->getMessage());
}

$page_title = 'Detail Pelanggan - ' . $plg['nama_lengkap'];
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Detail Akun & Riwayat Pelanggan</h3>
        <p class="text-secondary small mb-0"><?= e($plg['nama_lengkap']) ?> (ID: #<?= $plg['id'] ?>)</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/admin/pelanggan/edit.php?id=<?= $plg['id'] ?>" class="btn btn-primary btn-sm fw-bold">
            <i class="bi bi-pencil-square me-1"></i> Edit Data
        </a>
        <a href="<?= BASE_URL ?>/admin/pelanggan/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Profil Pelanggan -->
    <div class="col-lg-4">
        <div class="admin-card p-4 text-center">
            <img src="<?= get_user_avatar($plg['foto_profil'] ?? null) ?>" alt="Avatar" class="rounded-circle border border-3 border-light shadow-sm mb-3" width="90" height="90" style="object-fit: cover;">
            <h5 class="fw-bold text-dark mb-1"><?= e($plg['nama_lengkap']) ?></h5>
            <p class="text-muted small mb-3">@<?= e($plg['username']) ?> • <span class="badge <?= $plg['status'] === 'aktif' ? 'bg-success' : 'bg-danger' ?>"><?= ucfirst($plg['status']) ?></span></p>

            <div class="p-3 bg-light rounded-3 text-start small vstack gap-2">
                <div>
                    <span class="text-muted d-block">Email:</span>
                    <strong class="text-dark"><?= e($plg['email']) ?></strong>
                </div>
                <div>
                    <span class="text-muted d-block">No. WhatsApp / HP:</span>
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $plg['no_telp']) ?>" target="_blank" class="fw-bold text-success text-decoration-none">
                        <i class="bi bi-whatsapp me-1"></i><?= e($plg['no_telp']) ?>
                    </a>
                </div>
                <div>
                    <span class="text-muted d-block">Nomor KTP (NIK):</span>
                    <strong class="text-dark"><?= e($plg['no_ktp'] ?? '-') ?></strong>
                </div>
                <div>
                    <span class="text-muted d-block">Alamat Domisili:</span>
                    <p class="text-dark mb-0"><?= nl2br(e($plg['alamat'] ?? '-')) ?></p>
                </div>
                <hr class="my-1">
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Total Transaksi:</span>
                    <strong class="text-dark"><?= count($riwayat_orders) ?> Kali</strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Total Pembayaran Selesai:</span>
                    <strong class="text-primary"><?= format_rupiah($total_belanja) ?></strong>
                </div>
            </div>
        </div>

        <!-- Foto KTP Terlampir -->
        <?php if (!empty($plg['foto_ktp'])): ?>
            <div class="admin-card p-4 text-center">
                <h6 class="fw-bold text-dark mb-3 text-start"><i class="bi bi-card-image text-primary me-2"></i>Foto Identitas KTP</h6>
                <a href="<?= BASE_URL ?>/assets/uploads/documents/<?= e($plg['foto_ktp']) ?>" target="_blank">
                    <img src="<?= BASE_URL ?>/assets/uploads/documents/<?= e($plg['foto_ktp']) ?>" alt="KTP" class="img-fluid rounded border shadow-xs" style="max-height: 180px;">
                </a>
                <small class="text-muted d-block mt-2">Klik untuk memperbesar</small>
            </div>
        <?php endif; ?>
    </div>

    <!-- Riwayat Transaksi -->
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <h6 class="admin-card-title">Riwayat Pemesanan Pelanggan Ini (<?= count($riwayat_orders) ?> Transaksi)</h6>
            </div>

            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>KODE BOOKING</th>
                            <th>KENDARAAN</th>
                            <th>JADWAL SEWA</th>
                            <th>TOTAL BIAYA</th>
                            <th>STATUS PESANAN</th>
                            <th>STATUS BAYAR</th>
                            <th class="text-end">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($riwayat_orders)): ?>
                            <?php foreach ($riwayat_orders as $ro): ?>
                                <tr>
                                    <td>
                                        <a href="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $ro['id'] ?>" class="fw-bold text-primary text-decoration-none">
                                            <?= e($ro['kode_booking']) ?>
                                        </a>
                                        <small class="d-block text-muted"><?= format_tanggal($ro['created_at']) ?></small>
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block"><?= e($ro['nama_mobil']) ?></strong>
                                        <small class="text-muted"><?= e($ro['plat_nomor']) ?></small>
                                    </td>
                                    <td>
                                        <span class="d-block text-dark small"><?= date('d/m/Y', strtotime($ro['tgl_mulai'])) ?> - <?= date('d/m/Y', strtotime($ro['tgl_selesai'])) ?></span>
                                        <small class="text-muted"><?= $ro['durasi_hari'] ?> Hari</small>
                                    </td>
                                    <td>
                                        <strong class="text-primary"><?= format_rupiah($ro['total_biaya']) ?></strong>
                                    </td>
                                    <td>
                                        <?= badge_status_pemesanan($ro['status']) ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($ro['status_bayar'])): ?>
                                            <?= badge_status_pembayaran($ro['status_bayar']) ?>
                                        <?php else: ?>
                                            <span class="badge bg-danger rounded-pill px-2 py-1 fs-8">Belum Bayar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $ro['id'] ?>" class="btn btn-outline-primary btn-sm px-2 py-1">
                                            <i class="bi bi-eye"></i> Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted small">Pelanggan ini belum memiliki riwayat transaksi pemesanan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

