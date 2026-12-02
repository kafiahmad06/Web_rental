<?php
/**
 * Admin - Ekspor Laporan ke Format Excel (XLS / CSV)
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$jenis_laporan = $_GET['jenis'] ?? 'pendapatan';
$tgl_dari      = $_GET['dari'] ?? date('Y-m-01');
$tgl_sampai    = $_GET['sampai'] ?? date('Y-m-d');

$filename = "Laporan_" . ucfirst($jenis_laporan) . "_" . $tgl_dari . "_sd_" . $tgl_sampai . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=$filename");
header("Pragma: no-cache");
header("Expires: 0");

// Load Data
if ($jenis_laporan === 'pendapatan') {
    $stmt = $pdo->prepare("
        SELECT pb.*, p.kode_booking, u.nama_lengkap, m.nama_mobil, m.plat_nomor
        FROM pembayaran pb
        JOIN pemesanan p ON pb.id_pemesanan = p.id
        JOIN users u ON p.id_user = u.id
        JOIN mobil m ON p.id_mobil = m.id
        WHERE pb.status = 'diverifikasi'
        AND DATE(pb.tgl_bayar) BETWEEN :dari AND :sampai
        ORDER BY pb.tgl_bayar DESC
    ");
} elseif ($jenis_laporan === 'pemesanan') {
    $stmt = $pdo->prepare("
        SELECT p.*, u.nama_lengkap, u.no_telp, m.nama_mobil, m.plat_nomor, pb.status AS status_bayar
        FROM pemesanan p
        JOIN users u ON p.id_user = u.id
        JOIN mobil m ON p.id_mobil = m.id
        LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
        WHERE DATE(p.created_at) BETWEEN :dari AND :sampai
        ORDER BY p.created_at DESC
    ");
} elseif ($jenis_laporan === 'mobil') {
    $stmt = $pdo->prepare("
        SELECT m.nama_mobil, m.merek, m.plat_nomor, m.status,
               COUNT(p.id) AS total_transaksi,
               COALESCE(SUM(p.durasi_hari), 0) AS total_hari_sewa,
               COALESCE(SUM(p.total_biaya), 0) AS total_kontribusi_pendapatan
        FROM mobil m
        LEFT JOIN pemesanan p ON p.id_mobil = m.id 
             AND p.status NOT IN ('dibatalkan', 'ditolak')
             AND DATE(p.created_at) BETWEEN :dari AND :sampai
        GROUP BY m.id
        ORDER BY total_transaksi DESC
    ");
} elseif ($jenis_laporan === 'pelanggan') {
    $stmt = $pdo->prepare("
        SELECT u.nama_lengkap, u.email, u.no_telp, u.no_ktp,
               COUNT(p.id) AS frekuensi_sewa,
               COALESCE(SUM(CASE WHEN p.status = 'selesai' THEN p.total_biaya ELSE 0 END), 0) AS total_belanja
            FROM users u
            LEFT JOIN pemesanan p ON p.id_user = u.id AND DATE(p.created_at) BETWEEN :dari AND :sampai
            WHERE u.role = 'pelanggan'
            GROUP BY u.id
            ORDER BY frekuensi_sewa DESC
    ");
}

$stmt->execute([':dari' => $tgl_dari, ':sampai' => $tgl_sampai]);
$rows = $stmt->fetchAll();
?>
<table border="1">
    <tr>
        <th colspan="7" style="font-size: 16px; font-weight: bold; text-align: center; background-color: #0284c7; color: #ffffff;">
            <?= strtoupper(e(get_setting('nama_rental'))) ?> - LAPORAN <?= strtoupper($jenis_laporan) ?>
        </th>
    </tr>
    <tr>
        <th colspan="7" style="text-align: center;">Periode: <?= $tgl_dari ?> s/d <?= $tgl_sampai ?></th>
    </tr>
    <?php if ($jenis_laporan === 'pendapatan'): ?>
        <tr style="background-color: #e2e8f0; font-weight: bold;">
            <th>No</th>
            <th>Tanggal Bayar</th>
            <th>Kode Booking</th>
            <th>Nama Pelanggan</th>
            <th>Armada Mobil</th>
            <th>Metode & Tujuan</th>
            <th>Jumlah Lunas (Rp)</th>
        </tr>
        <?php $no = 1; $total = 0; foreach ($rows as $r): $total += $r['jumlah_bayar']; ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= $r['tgl_bayar'] ?></td>
            <td><?= $r['kode_booking'] ?></td>
            <td><?= $r['nama_lengkap'] ?></td>
            <td><?= $r['nama_mobil'] ?> (<?= $r['plat_nomor'] ?>)</td>
            <td><?= $r['metode_pembayaran'] ?> (<?= $r['bank_tujuan'] ?>)</td>
            <td><?= $r['jumlah_bayar'] ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="font-weight: bold; background-color: #f1f5f9;">
            <td colspan="6" style="text-align: right;">TOTAL:</td>
            <td><?= $total ?></td>
        </tr>

    <?php elseif ($jenis_laporan === 'pemesanan'): ?>
        <tr style="background-color: #e2e8f0; font-weight: bold;">
            <th>No</th>
            <th>Waktu Booking</th>
            <th>Kode Booking</th>
            <th>Pelanggan</th>
            <th>Kendaraan</th>
            <th>Durasi (Hari)</th>
            <th>Status</th>
            <th>Total Tagihan (Rp)</th>
        </tr>
        <?php $no = 1; $total = 0; foreach ($rows as $r): $total += $r['total_biaya']; ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= $r['created_at'] ?></td>
            <td><?= $r['kode_booking'] ?></td>
            <td><?= $r['nama_lengkap'] ?> (<?= $r['no_telp'] ?>)</td>
            <td><?= $r['nama_mobil'] ?></td>
            <td><?= $r['durasi_hari'] ?></td>
            <td><?= $r['status'] ?></td>
            <td><?= $r['total_biaya'] ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="font-weight: bold; background-color: #f1f5f9;">
            <td colspan="7" style="text-align: right;">TOTAL:</td>
            <td><?= $total ?></td>
        </tr>

    <?php elseif ($jenis_laporan === 'mobil'): ?>
        <tr style="background-color: #e2e8f0; font-weight: bold;">
            <th>No</th>
            <th>Nama Armada</th>
            <th>Merek</th>
            <th>Plat Nomor</th>
            <th>Status</th>
            <th>Total Transaksi</th>
            <th>Total Hari Sewa</th>
            <th>Total Pendapatan (Rp)</th>
        </tr>
        <?php $no = 1; $total = 0; foreach ($rows as $r): $total += $r['total_kontribusi_pendapatan']; ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= $r['nama_mobil'] ?></td>
            <td><?= $r['merek'] ?></td>
            <td><?= $r['plat_nomor'] ?></td>
            <td><?= $r['status'] ?></td>
            <td><?= $r['total_transaksi'] ?></td>
            <td><?= $r['total_hari_sewa'] ?></td>
            <td><?= $r['total_kontribusi_pendapatan'] ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="font-weight: bold; background-color: #f1f5f9;">
            <td colspan="7" style="text-align: right;">TOTAL:</td>
            <td><?= $total ?></td>
        </tr>

    <?php elseif ($jenis_laporan === 'pelanggan'): ?>
        <tr style="background-color: #e2e8f0; font-weight: bold;">
            <th>No</th>
            <th>Nama Pelanggan</th>
            <th>Email</th>
            <th>No. Telepon</th>
            <th>No. KTP</th>
            <th>Frekuensi Sewa</th>
            <th>Total Belanja Selesai (Rp)</th>
        </tr>
        <?php $no = 1; $total = 0; foreach ($rows as $r): $total += $r['total_belanja']; ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= $r['nama_lengkap'] ?></td>
            <td><?= $r['email'] ?></td>
            <td><?= $r['no_telp'] ?></td>
            <td>'<?= $r['no_ktp'] ?></td>
            <td><?= $r['frekuensi_sewa'] ?></td>
            <td><?= $r['total_belanja'] ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="font-weight: bold; background-color: #f1f5f9;">
            <td colspan="6" style="text-align: right;">TOTAL:</td>
            <td><?= $total ?></td>
        </tr>
    <?php endif; ?>
</table>

