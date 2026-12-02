<?php
/**
 * Admin - Detail Mobil & Riwayat Penggunaan
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$id_mobil = (int)($_GET['id'] ?? 0);
if ($id_mobil <= 0) {
    set_flash('danger', 'ID Mobil tidak valid.');
    header('Location: ' . BASE_URL . '/admin/mobil/index.php');
    exit;
}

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
        header('Location: ' . BASE_URL . '/admin/mobil/index.php');
        exit;
    }

    // Ambil riwayat pemesanan mobil ini
    $stmtRiwayat = $pdo->prepare("
        SELECT p.*, u.nama_lengkap, u.no_telp, pb.status AS status_bayar
        FROM pemesanan p
        JOIN users u ON p.id_user = u.id
        LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
        WHERE p.id_mobil = ?
        ORDER BY p.created_at DESC
    ");
    $stmtRiwayat->execute([$id_mobil]);
    $riwayat = $stmtRiwayat->fetchAll();
} catch (PDOException $e) {
    die('Error: ' . $e->getMessage());
}

$page_title = 'Detail Mobil - ' . $mobil['nama_mobil'];
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Detail Spesifikasi & Riwayat Armada</h3>
        <p class="text-secondary small mb-0"><?= e($mobil['nama_mobil']) ?> (<?= e($mobil['plat_nomor']) ?>)</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/admin/mobil/edit.php?id=<?= $mobil['id'] ?>" class="btn btn-primary btn-sm fw-bold">
            <i class="bi bi-pencil-square me-1"></i> Edit Data
        </a>
        <a href="<?= BASE_URL ?>/admin/mobil/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="admin-card p-4 text-center">
            <div class="mb-3">
                <img src="<?= get_car_image($mobil['gambar']) ?>" alt="Mobil" class="img-fluid rounded border bg-light p-3" style="max-height: 220px;" referrerpolicy="no-referrer">
            </div>
            <h4 class="fw-bold text-dark mb-1"><?= e($mobil['nama_mobil']) ?></h4>
            <div class="d-flex justify-content-center gap-2 mb-3">
                <span class="badge bg-dark fs-7 px-3 py-1"><?= e($mobil['plat_nomor']) ?></span>
                <?= badge_status_mobil($mobil['status']) ?>
            </div>
            <div class="p-3 bg-light rounded-3 text-start small">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-secondary">Kategori:</span>
                    <strong><?= e($mobil['nama_kategori'] ?? '-') ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-secondary">Merek & Model:</span>
                    <strong><?= e($mobil['merek']) ?> <?= e($mobil['model']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-secondary">Tahun Pembuatan:</span>
                    <strong><?= e($mobil['tahun']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-secondary">Kapasitas Kursi:</span>
                    <strong><?= $mobil['kapasitas'] ?> Penumpang</strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-secondary">Transmisi:</span>
                    <strong><?= e($mobil['transmisi']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-secondary">Bahan Bakar:</span>
                    <strong><?= e($mobil['bahan_bakar']) ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-secondary">Warna:</span>
                    <strong><?= e($mobil['warna']) ?></strong>
                </div>
                <hr class="my-2">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-secondary">Tarif Sewa:</span>
                    <strong class="text-primary fs-6"><?= format_rupiah($mobil['harga_sewa']) ?> / hari</strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-secondary">Biaya Driver:</span>
                    <strong class="text-dark"><?= format_rupiah($mobil['biaya_sopir']) ?> / hari</strong>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="admin-card p-4 mb-4">
            <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">Fasilitas & Deskripsi</h5>
            <div class="mb-3">
                <strong class="small text-secondary d-block mb-1">Fasilitas yang Tersedia:</strong>
                <p class="text-dark small mb-0"><?= e($mobil['fasilitas'] ?? 'Tidak ada fasilitas khusus.') ?></p>
            </div>
            <div>
                <strong class="small text-secondary d-block mb-1">Deskripsi Tambahan:</strong>
                <p class="text-secondary small mb-0"><?= nl2br(e($mobil['deskripsi'] ?? 'Belum ada deskripsi.')) ?></p>
            </div>
        </div>

        <!-- Tabel Riwayat Pemesanan Khusus Mobil Ini -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h6 class="admin-card-title">Riwayat Penyewaan Mobil Ini (<?= count($riwayat) ?> Transaksi)</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>KODE</th>
                            <th>PELANGGAN</th>
                            <th>PERIODE SEWA</th>
                            <th>TOTAL</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($riwayat)): ?>
                            <?php foreach ($riwayat as $r): ?>
                                <tr>
                                    <td>
                                        <a href="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $r['id'] ?>" class="fw-bold text-primary text-decoration-none">
                                            <?= e($r['kode_booking']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="d-block text-dark fw-semibold"><?= e($r['nama_lengkap']) ?></span>
                                        <small class="text-muted"><?= e($r['no_telp']) ?></small>
                                    </td>
                                    <td>
                                        <small class="d-block text-dark"><?= date('d/m/y', strtotime($r['tgl_mulai'])) ?> - <?= date('d/m/y', strtotime($r['tgl_selesai'])) ?></small>
                                        <small class="text-muted"><?= $r['durasi_hari'] ?> Hari</small>
                                    </td>
                                    <td>
                                        <strong class="text-primary"><?= format_rupiah($r['total_biaya']) ?></strong>
                                    </td>
                                    <td>
                                        <?= badge_status_pemesanan($r['status']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted small">Mobil ini belum pernah disewa.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

