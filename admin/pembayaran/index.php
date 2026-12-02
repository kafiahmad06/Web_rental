<?php
/**
 * Admin - Manajemen Verifikasi Pembayaran
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$status_filter = trim($_GET['status'] ?? '');

$sql = "
    SELECT pb.*, p.kode_booking, p.id AS order_id, p.total_biaya, p.status AS order_status,
           u.nama_lengkap, u.no_telp, m.nama_mobil
    FROM pembayaran pb
    JOIN pemesanan p ON pb.id_pemesanan = p.id
    JOIN users u ON p.id_user = u.id
    JOIN mobil m ON p.id_mobil = m.id
    WHERE 1=1
";
$params = [];

if (!empty($status_filter)) {
    $sql .= " AND pb.status = :status";
    $params[':status'] = $status_filter;
}

$sql .= " ORDER BY pb.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $daftar_pembayaran = $stmt->fetchAll();
} catch (PDOException $e) {
    $daftar_pembayaran = [];
}

$page_title = 'Verifikasi Pembayaran';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Manajemen & Verifikasi Pembayaran</h3>
        <p class="text-secondary small mb-0">Periksa bukti transfer pelanggan dan verifikasi pelunasan sewa armada mobil.</p>
    </div>
</div>

<!-- Filter Tabs (Scrollable di HP) -->
<div class="d-flex flex-wrap gap-2 mb-4 filter-tabs-scroll">
    <a href="<?= BASE_URL ?>/admin/pembayaran/index.php" class="btn btn-sm <?= empty($status_filter) ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3 d-inline-flex align-items-center justify-content-center text-center">
        Semua Pembayaran
    </a>
    <a href="<?= BASE_URL ?>/admin/pembayaran/index.php?status=menunggu_verifikasi" class="btn btn-sm <?= ($status_filter === 'menunggu_verifikasi') ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3 d-inline-flex align-items-center justify-content-center text-center">
        Menunggu Verifikasi
    </a>
    <a href="<?= BASE_URL ?>/admin/pembayaran/index.php?status=diverifikasi" class="btn btn-sm <?= ($status_filter === 'diverifikasi') ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3 d-inline-flex align-items-center justify-content-center text-center">
        Diverifikasi (Lunas)
    </a>
    <a href="<?= BASE_URL ?>/admin/pembayaran/index.php?status=ditolak" class="btn btn-sm <?= ($status_filter === 'ditolak') ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3 d-inline-flex align-items-center justify-content-center text-center">
        Ditolak
    </a>
</div>

<div class="admin-card">
    <div class="admin-card-header">
        <h6 class="admin-card-title">Daftar Transaksi Pembayaran (<?= count($daftar_pembayaran) ?> Catatan)</h6>
    </div>

    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead>
                <tr>
                    <th>BUKTI</th>
                    <th>KODE BOOKING</th>
                    <th>PELANGGAN</th>
                    <th>KENDARAAN</th>
                    <th>METODE & TUJUAN</th>
                    <th>PENGIRIM</th>
                    <th>JUMLAH BAYAR</th>
                    <th>STATUS</th>
                    <th class="text-end">AKSI VERIFIKASI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($daftar_pembayaran)): ?>
                    <?php foreach ($daftar_pembayaran as $pb): ?>
                        <tr>
                            <td>
                                <?php if (!empty($pb['bukti_pembayaran'])): ?>
                                    <a href="<?= get_payment_proof($pb['bukti_pembayaran']) ?>" target="_blank" title="Klik untuk perbesar">
                                        <img src="<?= get_payment_proof($pb['bukti_pembayaran']) ?>" alt="Bukti" class="rounded border bg-light" width="55" height="55" style="object-fit: cover;">
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $pb['order_id'] ?>" class="fw-bold text-primary text-decoration-none">
                                    <?= e($pb['kode_booking']) ?>
                                </a>
                                <small class="d-block text-muted"><?= format_tanggal($pb['tgl_bayar'] ?? $pb['created_at'], true) ?></small>
                            </td>
                            <td>
                                <strong class="text-dark d-block"><?= e($pb['nama_lengkap']) ?></strong>
                                <small class="text-muted"><?= e($pb['no_telp']) ?></small>
                            </td>
                            <td>
                                <strong class="text-dark"><?= e($pb['nama_mobil']) ?></strong>
                            </td>
                            <td>
                                <span class="d-block text-dark fw-semibold"><?= ucfirst(str_replace('_', ' ', $pb['metode_pembayaran'])) ?></span>
                                <small class="text-muted"><?= e($pb['bank_tujuan'] ?? '-') ?></small>
                            </td>
                            <td>
                                <span class="d-block text-dark"><?= e($pb['nama_pengirim'] ?? '-') ?></span>
                                <small class="text-muted"><?= e($pb['nomor_rekening_pengirim'] ?? '-') ?></small>
                            </td>
                            <td>
                                <strong class="text-success fs-6"><?= format_rupiah($pb['jumlah_bayar']) ?></strong>
                            </td>
                            <td>
                                <?= badge_status_pembayaran($pb['status']) ?>
                                <?php if ($pb['order_status'] === 'dibatalkan'): ?>
                                    <small class="d-block text-danger fw-semibold mt-1">Otomatis Ditolak (Pesanan Dibatalkan)</small>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($pb['order_status'] === 'dibatalkan'): ?>
                                    <a href="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $pb['order_id'] ?>" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-x-circle me-1"></i> Dibatalkan
                                    </a>
                                <?php elseif ($pb['status'] === 'menunggu_verifikasi'): ?>
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= BASE_URL ?>/admin/pembayaran/verifikasi.php?id=<?= $pb['id'] ?>&action=setujui&token=<?= csrf_token() ?>" class="btn btn-success btn-confirm" data-confirm-message="Verifikasi pembayaran ini sebagai LUNAS? Status pesanan dan status armada mobil akan otomatis langsung menjadi SEDANG DISEWA." title="Setujui Lunas & Sedang Disewa">
                                            <i class="bi bi-check-lg"></i> Setujui (Lunas)
                                        </a>
                                        <a href="<?= BASE_URL ?>/admin/pembayaran/verifikasi.php?id=<?= $pb['id'] ?>&action=tolak&token=<?= csrf_token() ?>" class="btn btn-danger btn-confirm" data-confirm-message="Tolak bukti pembayaran ini?" title="Tolak">
                                            <i class="bi bi-x-lg"></i> Tolak
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <a href="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $pb['order_id'] ?>" class="btn btn-outline-secondary btn-sm">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">Belum ada transaksi pembayaran pada status ini.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

