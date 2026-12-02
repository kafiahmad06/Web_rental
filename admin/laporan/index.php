<?php
/**
 * Admin - Manajemen Laporan Lengkap
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

// Parameter Filter Periode & Jenis Laporan
$jenis_laporan = $_GET['jenis'] ?? 'pendapatan';
$tgl_dari      = $_GET['dari'] ?? date('Y-m-01'); // Awal bulan ini
$tgl_sampai    = $_GET['sampai'] ?? date('Y-m-d'); // Hari ini

// Query Sesuai Jenis Laporan
try {
    if ($jenis_laporan === 'pendapatan') {
        // Laporan Pendapatan Berdasarkan Pembayaran Lunas
        $stmt = $pdo->prepare("
            SELECT pb.*, p.kode_booking, p.tgl_mulai, p.tgl_selesai,
                   u.nama_lengkap, m.nama_mobil, m.plat_nomor
            FROM pembayaran pb
            JOIN pemesanan p ON pb.id_pemesanan = p.id
            JOIN users u ON p.id_user = u.id
            JOIN mobil m ON p.id_mobil = m.id
            WHERE pb.status = 'diverifikasi'
            AND DATE(pb.tgl_bayar) BETWEEN :dari AND :sampai
            ORDER BY pb.tgl_bayar DESC
        ");
        $stmt->execute([':dari' => $tgl_dari, ':sampai' => $tgl_sampai]);
        $laporan_data = $stmt->fetchAll();

        $total_nominal = array_sum(array_column($laporan_data, 'jumlah_bayar'));

    } elseif ($jenis_laporan === 'pemesanan') {
        // Laporan Seluruh Pemesanan
        $stmt = $pdo->prepare("
            SELECT p.*, u.nama_lengkap, u.no_telp, m.nama_mobil, m.plat_nomor, pb.status AS status_bayar
            FROM pemesanan p
            JOIN users u ON p.id_user = u.id
            JOIN mobil m ON p.id_mobil = m.id
            LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
            WHERE DATE(p.created_at) BETWEEN :dari AND :sampai
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([':dari' => $tgl_dari, ':sampai' => $tgl_sampai]);
        $laporan_data = $stmt->fetchAll();

        $total_nominal = array_sum(array_column($laporan_data, 'total_biaya'));

    } elseif ($jenis_laporan === 'mobil') {
        // Laporan Penyewaan Mobil & Jam Terbang Armada
        $stmt = $pdo->prepare("
            SELECT m.id, m.nama_mobil, m.merek, m.plat_nomor, m.status,
                   COUNT(p.id) AS total_transaksi,
                   COALESCE(SUM(p.durasi_hari), 0) AS total_hari_sewa,
                   COALESCE(SUM(p.total_biaya), 0) AS total_kontribusi_pendapatan
            FROM mobil m
            LEFT JOIN pemesanan p ON p.id_mobil = m.id 
                 AND p.status NOT IN ('dibatalkan', 'ditolak')
                 AND DATE(p.created_at) BETWEEN :dari AND :sampai
            GROUP BY m.id
            ORDER BY total_transaksi DESC, total_kontribusi_pendapatan DESC
        ");
        $stmt->execute([':dari' => $tgl_dari, ':sampai' => $tgl_sampai]);
        $laporan_data = $stmt->fetchAll();

        $total_nominal = array_sum(array_column($laporan_data, 'total_kontribusi_pendapatan'));

    } elseif ($jenis_laporan === 'pelanggan') {
        // Laporan Aktivitas Pelanggan
        $stmt = $pdo->prepare("
            SELECT u.id, u.nama_lengkap, u.email, u.no_telp, u.no_ktp, u.created_at,
                   COUNT(p.id) AS frekuensi_sewa,
                   COALESCE(SUM(CASE WHEN p.status = 'selesai' THEN p.total_biaya ELSE 0 END), 0) AS total_belanja
            FROM users u
            LEFT JOIN pemesanan p ON p.id_user = u.id AND DATE(p.created_at) BETWEEN :dari AND :sampai
            WHERE u.role = 'pelanggan'
            GROUP BY u.id
            ORDER BY frekuensi_sewa DESC, total_belanja DESC
        ");
        $stmt->execute([':dari' => $tgl_dari, ':sampai' => $tgl_sampai]);
        $laporan_data = $stmt->fetchAll();

        $total_nominal = array_sum(array_column($laporan_data, 'total_belanja'));
    }
} catch (PDOException $e) {
    die('Report Query Error: ' . $e->getMessage());
}

$page_title = 'Laporan Bisnis & Keuangan';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Pusat Laporan & Analitik Rental</h3>
        <p class="text-secondary small mb-0">Filter laporan pendapatan, transaksi pemesanan, utilitas armada, dan rekapitulasi pelanggan.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/admin/laporan/cetak.php?jenis=<?= $jenis_laporan ?>&dari=<?= $tgl_dari ?>&sampai=<?= $tgl_sampai ?>" target="_blank" class="btn btn-outline-dark btn-sm fw-bold">
            <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF
        </a>
        <a href="<?= BASE_URL ?>/admin/laporan/export_excel.php?jenis=<?= $jenis_laporan ?>&dari=<?= $tgl_dari ?>&sampai=<?= $tgl_sampai ?>" class="btn btn-success btn-sm fw-bold">
            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor Excel (CSV)
        </a>
    </div>
</div>

<!-- Filter Periode Laporan -->
<div class="admin-card p-3 mb-4">
    <form action="<?= BASE_URL ?>/admin/laporan/index.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-secondary mb-1">Pilih Jenis Laporan:</label>
            <select class="form-select form-select-sm" name="jenis" onchange="this.form.submit()">
                <option value="pendapatan" <?= ($jenis_laporan === 'pendapatan') ? 'selected' : '' ?>>Laporan Pendapatan Keuangan</option>
                <option value="pemesanan" <?= ($jenis_laporan === 'pemesanan') ? 'selected' : '' ?>>Laporan Seluruh Pemesanan</option>
                <option value="mobil" <?= ($jenis_laporan === 'mobil') ? 'selected' : '' ?>>Laporan Kendaraan Paling Populer</option>
                <option value="pelanggan" <?= ($jenis_laporan === 'pelanggan') ? 'selected' : '' ?>>Laporan Aktivitas Pelanggan</option>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold text-secondary mb-1">Dari Tanggal:</label>
            <input type="date" class="form-control form-control-sm" name="dari" value="<?= e($tgl_dari) ?>">
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold text-secondary mb-1">Sampai Tanggal:</label>
            <input type="date" class="form-control form-control-sm" name="sampai" value="<?= e($tgl_sampai) ?>">
        </div>

        <div class="col-md-2 d-flex align-items-end pt-4">
            <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">
                <i class="bi bi-funnel-fill me-1"></i> Terapkan
            </button>
        </div>
    </form>
</div>

<!-- Ringkasan Periode -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-4">
        <div class="stat-card">
            <span class="stat-label">Total Data Pada Periode Ini</span>
            <div class="stat-value text-dark"><?= count($laporan_data) ?> Catatan</div>
            <small class="text-muted"><?= format_tanggal($tgl_dari) ?> s/d <?= format_tanggal($tgl_sampai) ?></small>
        </div>
    </div>
    <div class="col-md-6 col-lg-8">
        <div class="stat-card">
            <span class="stat-label">Total Akumulasi Nominal Keuangan</span>
            <div class="stat-value text-primary fs-4"><?= format_rupiah($total_nominal) ?></div>
            <small class="text-muted">Total penerimaan kas bersih / nilai transaksi pada periode yang dipilih.</small>
        </div>
    </div>
</div>

<!-- Tabel Laporan Sesuai Jenis -->
<div class="admin-card">
    <div class="admin-card-header">
        <h6 class="admin-card-title text-capitalize">
            <i class="bi bi-table text-primary me-2"></i>Tabel Laporan <?= e($jenis_laporan) ?>
        </h6>
    </div>

    <div class="table-responsive">
        <?php if ($jenis_laporan === 'pendapatan'): ?>
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>TANGGAL BAYAR</th>
                        <th>KODE BOOKING</th>
                        <th>PELANGGAN</th>
                        <th>KENDARAAN</th>
                        <th>METODE</th>
                        <th>BANK TUJUAN</th>
                        <th class="text-end">NOMINAL LUNAS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($laporan_data)): ?>
                        <?php foreach ($laporan_data as $row): ?>
                            <tr>
                                <td><?= format_tanggal($row['tgl_bayar'], true) ?></td>
                                <td><strong><?= e($row['kode_booking']) ?></strong></td>
                                <td><?= e($row['nama_lengkap']) ?></td>
                                <td><?= e($row['nama_mobil']) ?> (<?= e($row['plat_nomor']) ?>)</td>
                                <td><?= ucfirst(str_replace('_', ' ', $row['metode_pembayaran'])) ?></td>
                                <td><?= e($row['bank_tujuan'] ?? '-') ?></td>
                                <td class="text-end fw-bold text-success"><?= format_rupiah($row['jumlah_bayar']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada data pendapatan pada periode ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php elseif ($jenis_laporan === 'pemesanan'): ?>
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>TGL PESAN</th>
                        <th>KODE</th>
                        <th>PELANGGAN</th>
                        <th>ARMADA</th>
                        <th>PERIODE SEWA</th>
                        <th>STATUS PESANAN</th>
                        <th class="text-end">TOTAL BIAYA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($laporan_data)): ?>
                        <?php foreach ($laporan_data as $row): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                <td><strong><?= e($row['kode_booking']) ?></strong></td>
                                <td><?= e($row['nama_lengkap']) ?> (<?= e($row['no_telp']) ?>)</td>
                                <td><?= e($row['nama_mobil']) ?></td>
                                <td><?= date('d/m/Y', strtotime($row['tgl_mulai'])) ?> - <?= date('d/m/Y', strtotime($row['tgl_selesai'])) ?> (<?= $row['durasi_hari'] ?> hari)</td>
                                <td><?= badge_status_pemesanan($row['status']) ?></td>
                                <td class="text-end fw-bold text-primary"><?= format_rupiah($row['total_biaya']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada data pemesanan pada periode ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php elseif ($jenis_laporan === 'mobil'): ?>
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>NAMA ARMADA</th>
                        <th>MEREK & PLAT</th>
                        <th>STATUS FISIK</th>
                        <th class="text-center">TOTAL TRANSAKSI</th>
                        <th class="text-center">TOTAL HARI SEWA</th>
                        <th class="text-end">KONTRIBUSI PENDAPATAN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($laporan_data)): ?>
                        <?php foreach ($laporan_data as $row): ?>
                            <tr>
                                <td><strong><?= e($row['nama_mobil']) ?></strong></td>
                                <td><?= e($row['merek']) ?> • <?= e($row['plat_nomor']) ?></td>
                                <td><?= badge_status_mobil($row['status']) ?></td>
                                <td class="text-center"><?= $row['total_transaksi'] ?> Kali</td>
                                <td class="text-center"><?= $row['total_hari_sewa'] ?> Hari</td>
                                <td class="text-end fw-bold text-success"><?= format_rupiah($row['total_kontribusi_pendapatan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data penyewaan armada pada periode ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php elseif ($jenis_laporan === 'pelanggan'): ?>
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>NAMA PELANGGAN</th>
                        <th>EMAIL</th>
                        <th>NO. WHATSAPP</th>
                        <th>NO. KTP</th>
                        <th class="text-center">FREKUENSI SEWA</th>
                        <th class="text-end">TOTAL BELANJA SELESAI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($laporan_data)): ?>
                        <?php foreach ($laporan_data as $row): ?>
                            <tr>
                                <td><strong><?= e($row['nama_lengkap']) ?></strong></td>
                                <td><?= e($row['email']) ?></td>
                                <td><?= e($row['no_telp']) ?></td>
                                <td><?= e($row['no_ktp'] ?? '-') ?></td>
                                <td class="text-center"><?= $row['frekuensi_sewa'] ?> Kali</td>
                                <td class="text-end fw-bold text-primary"><?= format_rupiah($row['total_belanja']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data pelanggan pada periode ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

