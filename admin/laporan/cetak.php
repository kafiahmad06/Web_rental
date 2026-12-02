<?php
/**
 * Admin - Cetak Laporan Formal (PDF / Print View)
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$jenis_laporan = $_GET['jenis'] ?? 'pendapatan';
$tgl_dari      = $_GET['dari'] ?? date('Y-m-01');
$tgl_sampai    = $_GET['sampai'] ?? date('Y-m-d');

// Load Data
try {
    if ($jenis_laporan === 'pendapatan') {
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
    } elseif ($jenis_laporan === 'pelanggan') {
        $stmt = $pdo->prepare("
            SELECT u.id, u.nama_lengkap, u.email, u.no_telp, u.no_ktp,
                   COUNT(p.id) AS frekuensi_sewa,
                   COALESCE(SUM(CASE WHEN p.status = 'selesai' THEN p.total_biaya ELSE 0 END), 0) AS total_belanja
            FROM users u
            LEFT JOIN pemesanan p ON p.id_user = u.id AND DATE(p.created_at) BETWEEN :dari AND :sampai
            WHERE u.role = 'pelanggan'
            GROUP BY u.id
            ORDER BY frekuensi_sewa DESC, total_belanja DESC
        ");
    }
    $stmt->execute([':dari' => $tgl_dari, ':sampai' => $tgl_sampai]);
    $data = $stmt->fetchAll();
} catch (PDOException $e) {
    die('Error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan <?= ucfirst($jenis_laporan) ?> - <?= e(get_setting('nama_rental')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { font-family: Arial, sans-serif; color: #000; background: #fff; }
        .kop-surat { border-bottom: 3px double #000; padding-bottom: 12px; margin-bottom: 25px; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body class="p-4">

<div class="no-print mb-4 text-center">
    <button onclick="window.print()" class="btn btn-primary px-4 py-2 fw-bold shadow-sm me-2">
        <i class="bi bi-printer me-1"></i> Cetak Dokumen / Simpan PDF
    </button>
    <button onclick="window.close()" class="btn btn-outline-secondary px-3 py-2">
        Tutup
    </button>
</div>

<!-- Kop Surat Resmi -->
<div class="kop-surat text-center">
    <h3 class="fw-bold mb-1 text-uppercase"><?= e(get_setting('nama_rental')) ?></h3>
    <p class="mb-1 small"><?= nl2br(e(get_setting('alamat'))) ?></p>
    <p class="mb-0 small">Telp: <?= e(get_setting('no_telp')) ?> | Email: <?= e(get_setting('email')) ?> | WA: <?= e(get_setting('no_wa')) ?></p>
</div>

<div class="text-center mb-4">
    <h5 class="fw-bold text-uppercase mb-1">LAPORAN <?= e(strtoupper($jenis_laporan)) ?></h5>
    <p class="small text-muted mb-0">Periode: <?= format_tanggal($tgl_dari) ?> s/d <?= format_tanggal($tgl_sampai) ?></p>
</div>

<table class="table table-bordered table-sm align-middle small">
    <thead class="table-light text-center">
        <?php if ($jenis_laporan === 'pendapatan'): ?>
            <tr>
                <th>No</th>
                <th>Tanggal Bayar</th>
                <th>Kode Booking</th>
                <th>Pelanggan</th>
                <th>Mobil</th>
                <th>Metode & Bank</th>
                <th>Nominal Lunas</th>
            </tr>
        <?php elseif ($jenis_laporan === 'pemesanan'): ?>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Kode</th>
                <th>Pelanggan</th>
                <th>Armada Mobil</th>
                <th>Durasi</th>
                <th>Status</th>
                <th>Total Biaya</th>
            </tr>
        <?php elseif ($jenis_laporan === 'mobil'): ?>
            <tr>
                <th>No</th>
                <th>Nama Armada</th>
                <th>Plat Nomor</th>
                <th>Status</th>
                <th>Total Disewa</th>
                <th>Total Hari</th>
                <th>Kontribusi Kas</th>
            </tr>
        <?php elseif ($jenis_laporan === 'pelanggan'): ?>
            <tr>
                <th>No</th>
                <th>Nama Pelanggan</th>
                <th>Email</th>
                <th>No. Telp</th>
                <th>No. KTP</th>
                <th>Total Sewa</th>
                <th>Total Belanja Selesai</th>
            </tr>
        <?php endif; ?>
    </thead>
    <tbody>
        <?php 
        $no = 1;
        $grand_total = 0;
        foreach ($data as $d): 
        ?>
            <tr>
                <td class="text-center"><?= $no++ ?></td>
                <?php if ($jenis_laporan === 'pendapatan'): 
                    $grand_total += $d['jumlah_bayar'];
                ?>
                    <td><?= date('d/m/Y H:i', strtotime($d['tgl_bayar'])) ?></td>
                    <td><?= e($d['kode_booking']) ?></td>
                    <td><?= e($d['nama_lengkap']) ?></td>
                    <td><?= e($d['nama_mobil']) ?> (<?= e($d['plat_nomor']) ?>)</td>
                    <td><?= ucfirst(str_replace('_', ' ', $d['metode_pembayaran'])) ?> (<?= e($d['bank_tujuan'] ?? '-') ?>)</td>
                    <td class="text-end fw-bold"><?= format_rupiah($d['jumlah_bayar']) ?></td>

                <?php elseif ($jenis_laporan === 'pemesanan'): 
                    $grand_total += $d['total_biaya'];
                ?>
                    <td><?= date('d/m/Y', strtotime($d['created_at'])) ?></td>
                    <td><?= e($d['kode_booking']) ?></td>
                    <td><?= e($d['nama_lengkap']) ?></td>
                    <td><?= e($d['nama_mobil']) ?></td>
                    <td class="text-center"><?= $d['durasi_hari'] ?> Hari</td>
                    <td class="text-center"><?= ucfirst(str_replace('_', ' ', $d['status'])) ?></td>
                    <td class="text-end fw-bold"><?= format_rupiah($d['total_biaya']) ?></td>

                <?php elseif ($jenis_laporan === 'mobil'): 
                    $grand_total += $d['total_kontribusi_pendapatan'];
                ?>
                    <td><?= e($d['nama_mobil']) ?></td>
                    <td><?= e($d['plat_nomor']) ?></td>
                    <td class="text-center"><?= ucfirst($d['status']) ?></td>
                    <td class="text-center"><?= $d['total_transaksi'] ?> Kali</td>
                    <td class="text-center"><?= $d['total_hari_sewa'] ?> Hari</td>
                    <td class="text-end fw-bold"><?= format_rupiah($d['total_kontribusi_pendapatan']) ?></td>

                <?php elseif ($jenis_laporan === 'pelanggan'): 
                    $grand_total += $d['total_belanja'];
                ?>
                    <td><?= e($d['nama_lengkap']) ?></td>
                    <td><?= e($d['email']) ?></td>
                    <td><?= e($d['no_telp']) ?></td>
                    <td><?= e($d['no_ktp'] ?? '-') ?></td>
                    <td class="text-center"><?= $d['frekuensi_sewa'] ?> Kali</td>
                    <td class="text-end fw-bold"><?= format_rupiah($d['total_belanja']) ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr class="table-light fw-bold">
            <td colspan="<?= ($jenis_laporan === 'mobil' || $jenis_laporan === 'pelanggan') ? '6' : '6' ?>" class="text-end">TOTAL AKUMULASI:</td>
            <td class="text-end"><?= format_rupiah($grand_total) ?></td>
        </tr>
    </tfoot>
</table>

<div class="row mt-5 pt-3">
    <div class="col-8"></div>
    <div class="col-4 text-center">
        <p class="mb-1 small">Jakarta, <?= date('d F Y') ?></p>
        <p class="small text-muted mb-5">Pimpinan / Manajer Operasional</p>
        <div class="fw-bold" style="text-decoration: underline;"><?= e(current_user()['nama_lengkap'] ?? 'Admin Rental') ?></div>
        <small class="text-muted">NIP. <?= date('Ymd') ?>01</small>
    </div>
</div>

</body>
</html>

