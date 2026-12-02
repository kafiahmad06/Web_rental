<?php
/**
 * Admin - Manajemen Pemesanan (List, Search, Filter)
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

// Sinkronkan status armada mobil
sinkronkan_status_mobil_rental();

// Fitur Aksi Cepat: Pengembalian Mobil Selesai
if (isset($_GET['action']) && $_GET['action'] === 'kembalikan' && isset($_GET['id'])) {
    $id_pesan = (int)$_GET['id'];
    try {
        $stmtCek = $pdo->prepare("SELECT id_mobil, kode_booking FROM pemesanan WHERE id = ?");
        $stmtCek->execute([$id_pesan]);
        $orderInfo = $stmtCek->fetch();

        if ($orderInfo) {
            $pdo->beginTransaction();

            // 1. Update status pemesanan menjadi selesai
            $stmtUp = $pdo->prepare("
                UPDATE pemesanan 
                SET status = 'selesai', catatan_admin = 'Mobil telah dikembalikan oleh penyewa. Transaksi selesai dan armada kembali Tersedia.'
                WHERE id = ?
            ");
            $stmtUp->execute([$id_pesan]);

            // 2. Update status mobil langsung menjadi 'tersedia'
            $pdo->prepare("UPDATE mobil SET status = 'tersedia' WHERE id = ?")->execute([$orderInfo['id_mobil']]);
            sinkronkan_status_mobil_rental($orderInfo['id_mobil']);

            $pdo->commit();
            set_flash('success', 'Mobil untuk pesanan <strong>' . e($orderInfo['kode_booking']) . '</strong> berhasil dikembalikan! Status diubah menjadi <strong>Selesai</strong> dan armada mobil kini langsung <strong>Tersedia</strong> untuk disewa pelanggan lain.');
        } else {
            set_flash('danger', 'Pesanan tidak ditemukan.');
        }
        header('Location: ' . BASE_URL . '/admin/pemesanan/index.php');
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', 'Gagal memproses pengembalian: ' . $e->getMessage());
    }
}

$search_q     = trim($_GET['q'] ?? '');
$filter_stat  = trim($_GET['status'] ?? '');
$tgl_dari     = trim($_GET['dari'] ?? '');
$tgl_sampai   = trim($_GET['sampai'] ?? '');

$sql = "
    SELECT p.*, m.nama_mobil, m.plat_nomor, u.nama_lengkap, u.no_telp, u.email,
           pb.status AS status_bayar, pb.bukti_pembayaran
    FROM pemesanan p
    JOIN mobil m ON p.id_mobil = m.id
    JOIN users u ON p.id_user = u.id
    LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
    WHERE 1=1
";
$params = [];

if (!empty($search_q)) {
    $sql .= " AND (p.kode_booking LIKE :q OR u.nama_lengkap LIKE :q OR m.nama_mobil LIKE :q OR m.plat_nomor LIKE :q)";
    $params[':q'] = '%' . $search_q . '%';
}
if (!empty($filter_stat)) {
    $sql .= " AND p.status = :stat";
    $params[':stat'] = $filter_stat;
}
if (!empty($tgl_dari)) {
    $sql .= " AND p.tgl_mulai >= :dari";
    $params[':dari'] = $tgl_dari;
}
if (!empty($tgl_sampai)) {
    $sql .= " AND p.tgl_selesai <= :sampai";
    $params[':sampai'] = $tgl_sampai;
}

$sql .= " ORDER BY p.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $daftar_pesanan = $stmt->fetchAll();
} catch (PDOException $e) {
    $daftar_pesanan = [];
}

$page_title = 'Manajemen Pemesanan';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Manajemen Pemesanan Rental</h3>
        <p class="text-secondary small mb-0">Kelola status konfirmasi booking, pembayaran, serah terima armada, dan penyelesaian sewa.</p>
    </div>
</div>

<!-- Quick Filter Tabs (Scrollable on mobile) -->
<div class="d-flex flex-wrap gap-2 mb-3 filter-tabs-scroll">
    <a href="<?= BASE_URL ?>/admin/pemesanan/index.php" class="btn btn-sm <?= empty($filter_stat) ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3">
        Semua Pemesanan
    </a>
    <a href="<?= BASE_URL ?>/admin/pemesanan/index.php?status=menunggu_konfirmasi" class="btn btn-sm <?= ($filter_stat === 'menunggu_konfirmasi') ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary' ?> rounded-pill px-3">
        Menunggu Konfirmasi
        <?php if (!empty($countPendingOrder) && $countPendingOrder > 0): ?>
            <span class="badge bg-warning text-dark border ms-1"><?= $countPendingOrder ?></span>
        <?php endif; ?>
    </a>
    <a href="<?= BASE_URL ?>/admin/pemesanan/index.php?status=dikonfirmasi" class="btn btn-sm <?= ($filter_stat === 'dikonfirmasi') ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3">
        Dikonfirmasi
    </a>
    <a href="<?= BASE_URL ?>/admin/pemesanan/index.php?status=sedang_disewa" class="btn btn-sm <?= ($filter_stat === 'sedang_disewa') ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3">
        Sedang Disewa
    </a>
    <a href="<?= BASE_URL ?>/admin/pemesanan/index.php?status=selesai" class="btn btn-sm <?= ($filter_stat === 'selesai') ? 'btn-success' : 'btn-outline-secondary' ?> rounded-pill px-3">
        Selesai
    </a>
    <a href="<?= BASE_URL ?>/admin/pemesanan/index.php?status=dibatalkan" class="btn btn-sm <?= ($filter_stat === 'dibatalkan') ? 'btn-danger fw-bold' : 'btn-outline-danger' ?> rounded-pill px-3">
        <i class="bi bi-x-circle me-1"></i> Dibatalkan
        <?php if (!empty($countCanceledOrder) && $countCanceledOrder > 0): ?>
            <span class="badge bg-danger text-white ms-1"><?= $countCanceledOrder ?> Baru</span>
        <?php endif; ?>
    </a>
</div>

<!-- Filter Box -->
<div class="admin-card p-3 mb-4 filter-container">
    <form action="<?= BASE_URL ?>/admin/pemesanan/index.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-3">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" name="q" value="<?= e($search_q) ?>" placeholder="Kode booking...">
            </div>
        </div>
        <div class="col-md-3">
            <select class="form-select form-select-sm" name="status">
                <option value="">Semua Status Transaksi</option>
                <option value="menunggu_konfirmasi" <?= ($filter_stat === 'menunggu_konfirmasi') ? 'selected' : '' ?>>Menunggu Konfirmasi</option>
                <option value="dikonfirmasi" <?= ($filter_stat === 'dikonfirmasi') ? 'selected' : '' ?>>Dikonfirmasi</option>
                <option value="sedang_disewa" <?= ($filter_stat === 'sedang_disewa') ? 'selected' : '' ?>>Sedang Disewa</option>
                <option value="selesai" <?= ($filter_stat === 'selesai') ? 'selected' : '' ?>>Selesai</option>
                <option value="dibatalkan" <?= ($filter_stat === 'dibatalkan') ? 'selected' : '' ?>>Dibatalkan</option>
                <option value="ditolak" <?= ($filter_stat === 'ditolak') ? 'selected' : '' ?>>Ditolak</option>
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" class="form-control form-control-sm" name="dari" value="<?= e($tgl_dari) ?>" title="Tanggal Mulai Dari">
        </div>
        <div class="col-md-2">
            <input type="date" class="form-control form-control-sm" name="sampai" value="<?= e($tgl_sampai) ?>" title="Tanggal Selesai Sampai">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-bold">Filter</button>
            <a href="<?= BASE_URL ?>/admin/pemesanan/index.php" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="bi bi-arrow-clockwise"></i></a>
        </div>
    </form>
</div>

<!-- Tabel Pemesanan -->
<div class="admin-card table-container">
    <div class="admin-card-header">
        <h6 class="admin-card-title">Daftar Seluruh Pemesanan (<?= count($daftar_pesanan) ?> Transaksi)</h6>
    </div>

    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead>
                <tr>
                    <th>KODE BOOKING</th>
                    <th>PELANGGAN</th>
                    <th>KENDARAAN</th>
                    <th>JADWAL SEWA</th>
                    <th>LAYANAN</th>
                    <th>TOTAL BIAYA</th>
                    <th>STATUS PESANAN</th>
                    <th>STATUS BAYAR</th>
                    <th class="text-end">TINDAKAN</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($daftar_pesanan)): ?>
                    <?php foreach ($daftar_pesanan as $p): ?>
                        <tr>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $p['id'] ?>" class="fw-bold text-primary text-decoration-none">
                                    <?= e($p['kode_booking']) ?>
                                </a>
                                <small class="d-block text-muted"><?= format_tanggal($p['created_at']) ?></small>
                            </td>
                            <td>
                                <strong class="text-dark d-block"><?= e($p['nama_lengkap']) ?></strong>
                                <small class="text-muted"><i class="bi bi-whatsapp text-success me-1"></i><?= e($p['no_telp']) ?></small>
                            </td>
                            <td>
                                <strong class="text-dark d-block"><?= e($p['nama_mobil']) ?></strong>
                                <small class="text-muted"><?= e($p['plat_nomor']) ?></small>
                            </td>
                            <td>
                                <span class="d-block text-dark"><?= date('d/m/Y', strtotime($p['tgl_mulai'])) ?> - <?= date('d/m/Y', strtotime($p['tgl_selesai'])) ?></span>
                                <small class="text-muted"><?= $p['durasi_hari'] ?> Hari Sewa</small>
                            </td>
                            <td>
                                <span class="badge <?= $p['jenis_layanan'] === 'dengan_sopir' ? 'bg-primary' : 'bg-light text-dark border' ?>">
                                    <?= $p['jenis_layanan'] === 'dengan_sopir' ? 'Dengan Sopir' : 'Lepas Kunci' ?>
                                </span>
                            </td>
                            <td>
                                <strong class="text-primary"><?= format_rupiah($p['total_biaya']) ?></strong>
                            </td>
                            <td>
                                <?= badge_status_pemesanan($p['status']) ?>
                                <?php if ($p['status'] === 'dibatalkan'): ?>
                                    <?php if (!empty($p['notif_batal_admin'])): ?>
                                        <span class="badge bg-danger text-white rounded-pill fs-8 ms-1">Baru</span>
                                    <?php endif; ?>
                                    <?php if (!empty($p['denda_pembatalan']) && $p['denda_pembatalan'] > 0): ?>
                                        <small class="d-block text-danger fw-semibold mt-1" title="<?= e($p['alasan_pembatalan'] ?? '') ?>">
                                            Denda: <?= format_rupiah($p['denda_pembatalan']) ?>
                                        </small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['status'] === 'dibatalkan'): ?>
                                    <span class="badge bg-danger rounded-pill px-2 py-1 fs-8">Tidak Disetujui</span>
                                <?php elseif (!empty($p['status_bayar'])): ?>
                                    <?= badge_status_pembayaran($p['status_bayar']) ?>
                                <?php else: ?>
                                    <span class="badge bg-danger rounded-pill px-2 py-1 fs-8">Belum Bayar</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end align-items-center gap-1">
                                    <?php if (in_array($p['status'], ['sedang_disewa', 'dikonfirmasi'])): ?>
                                        <a href="<?= BASE_URL ?>/admin/pemesanan/index.php?action=kembalikan&id=<?= $p['id'] ?>" 
                                           class="btn btn-success btn-sm btn-confirm" 
                                           data-confirm-message="Konfirmasi Mobil telah KEMBALI? Status sewa akan ditandai Selesai dan mobil langsung TERSEDIA untuk disewa pelanggan lain." 
                                           title="Mobil Kembali (Selesaikan Sewa)">
                                            <i class="bi bi-arrow-return-left me-1"></i> Mobil Kembali
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $p['id'] ?>" class="btn btn-outline-primary btn-sm" title="Kelola Pemesanan">
                                        <i class="bi bi-sliders"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/pemesanan/invoice.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-outline-dark btn-sm" title="Cetak Invoice">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">Tidak ditemukan transaksi pemesanan yang sesuai dengan filter.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

