<?php
/**
 * Halaman Cetak Invoice Pemesanan
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

require_login();
$user = current_user();

$id_pemesanan = (int)($_GET['id'] ?? 0);
if ($id_pemesanan <= 0) {
    die('ID Pemesanan tidak valid.');
}

// Cek hak akses: hanya pemilik pesanan atau admin yang boleh melihat invoice ini
$sql = "
    SELECT p.*, m.nama_mobil, m.merek, m.tahun, m.plat_nomor, m.harga_sewa, m.biaya_sopir,
           u.nama_lengkap, u.email, u.no_telp, u.alamat AS alamat_user, u.no_ktp,
           pb.metode_pembayaran, pb.bank_tujuan, pb.status AS status_bayar, pb.tgl_bayar
    FROM pemesanan p
    JOIN mobil m ON p.id_mobil = m.id
    JOIN users u ON p.id_user = u.id
    LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
    WHERE p.id = ?
";
$params = [$id_pemesanan];

if (!is_admin()) {
    $sql .= " AND p.id_user = ?";
    $params[] = $user['id'];
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$inv = $stmt->fetch();

if (!$inv) {
    die('Faktur / Invoice tidak ditemukan atau akses ditolak.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= e($inv['kode_booking']) ?> - <?= e(get_setting('nama_rental')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #F8FAFC;
            font-family: Arial, sans-serif;
            color: #1E293B;
        }
        .invoice-box {
            max-width: 800px;
            margin: 30px auto;
            padding: 40px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }
        .invoice-title {
            color: #0284C7;
            font-weight: 800;
        }
        @media print {
            body { background: #FFFFFF; }
            .invoice-box { border: none; box-shadow: none; padding: 0; margin: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="container my-4 no-print text-center">
    <button onclick="window.print()" class="btn btn-primary px-4 py-2 fw-bold shadow-sm me-2">
        <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF
    </button>
    <a href="javascript:window.close()" class="btn btn-outline-secondary px-3 py-2">
        Tutup Jendela
    </a>
</div>

<div class="invoice-box">
    <!-- Header Invoice -->
    <div class="row align-items-center pb-4 mb-4 border-bottom">
        <div class="col-6">
            <h3 class="invoice-title mb-1"><?= e(get_setting('nama_rental')) ?></h3>
            <p class="text-muted small mb-0"><?= nl2br(e(get_setting('alamat'))) ?></p>
            <p class="text-muted small mb-0">Telp: <?= e(get_setting('no_telp')) ?> | WA: <?= e(get_setting('no_wa')) ?></p>
        </div>
        <div class="col-6 text-end">
            <h4 class="fw-bold text-dark mb-1">INVOICE SEWA</h4>
            <span class="badge bg-primary fs-6 px-3 py-1"><?= e($inv['kode_booking']) ?></span>
            <p class="text-muted small mt-2 mb-0">Tanggal: <?= format_tanggal($inv['created_at'], true) ?></p>
        </div>
    </div>

    <!-- Informasi Penyewa & Layanan -->
    <div class="row mb-4">
        <div class="col-6">
            <h6 class="text-muted small text-uppercase fw-bold">DITAGIHKAN KEPADA:</h6>
            <h5 class="fw-bold text-dark mb-1"><?= e($inv['nama_lengkap']) ?></h5>
            <p class="text-secondary small mb-1">No. KTP / NIK: <?= e($inv['no_ktp']) ?></p>
            <p class="text-secondary small mb-1">Telepon / WA: <?= e($inv['no_telp']) ?></p>
            <p class="text-secondary small mb-0">Email: <?= e($inv['email']) ?></p>
        </div>
        <div class="col-6 text-end">
            <h6 class="text-muted small text-uppercase fw-bold">DETAIL JADWAL:</h6>
            <p class="text-secondary small mb-1">Mulai: <strong><?= format_tanggal($inv['tgl_mulai']) ?></strong></p>
            <p class="text-secondary small mb-1">Pengembalian: <strong><?= format_tanggal($inv['tgl_selesai']) ?></strong></p>
            <p class="text-secondary small mb-1">Durasi: <strong><?= $inv['durasi_hari'] ?> Hari</strong></p>
            <p class="text-secondary small mb-0">Layanan: <strong><?= $inv['jenis_layanan'] === 'dengan_sopir' ? 'Dengan Sopir' : 'Lepas Kunci' ?></strong></p>
        </div>
    </div>

    <!-- Tabel Rincian -->
    <div class="table-responsive mb-4">
        <table class="table table-bordered align-middle">
            <thead class="table-light small text-uppercase">
                <tr>
                    <th>Deskripsi Layanan / Kendaraan</th>
                    <th class="text-center">Tarif / Hari</th>
                    <th class="text-center">Durasi</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong class="text-dark d-block"><?= e($inv['nama_mobil']) ?></strong>
                        <small class="text-muted"><?= e($inv['merek']) ?> • Tahun <?= e($inv['tahun']) ?> • Plat: <?= e($inv['plat_nomor']) ?></small>
                    </td>
                    <td class="text-center"><?= format_rupiah($inv['harga_sewa']) ?></td>
                    <td class="text-center"><?= $inv['durasi_hari'] ?> Hari</td>
                    <td class="text-end fw-bold"><?= format_rupiah($inv['total_sewa_mobil']) ?></td>
                </tr>
                <?php if ($inv['total_biaya_sopir'] > 0): ?>
                    <tr>
                        <td>
                            <strong class="text-dark d-block">Jasa Pengemudi (Driver) Profesional</strong>
                            <small class="text-muted">Pendampingan perjalanan aman dan ramah</small>
                        </td>
                        <td class="text-center"><?= format_rupiah($inv['biaya_sopir']) ?></td>
                        <td class="text-center"><?= $inv['durasi_hari'] ?> Hari</td>
                        <td class="text-end fw-bold"><?= format_rupiah($inv['total_biaya_sopir']) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="table-light">
                    <th colspan="3" class="text-end fs-6">TOTAL BIAYA SEWA:</th>
                    <th class="text-end fs-5 text-primary"><?= format_rupiah($inv['total_biaya']) ?></th>
                </tr>
                <?php if ($inv['status'] === 'dibatalkan' && !empty($inv['denda_pembatalan']) && $inv['denda_pembatalan'] > 0): ?>
                    <tr class="table-danger border-danger">
                        <th colspan="3" class="text-end text-danger fs-6">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> DENDA / BIAYA PEMBATALAN:
                        </th>
                        <th class="text-end fs-6 text-danger fw-bold"><?= format_rupiah($inv['denda_pembatalan']) ?></th>
                    </tr>
                <?php endif; ?>
            </tfoot>
        </table>
    </div>

    <!-- Status Pembayaran & Cap Resmi -->
    <div class="row align-items-center pt-3 border-top">
        <div class="col-7">
            <h6 class="text-muted small text-uppercase fw-bold mb-1">STATUS TRANSAKSI:</h6>
            <div class="d-flex align-items-center gap-2 mb-2">
                <?= badge_status_pemesanan($inv['status']) ?>
                <?php if ($inv['status'] === 'dibatalkan'): ?>
                    <span class="badge bg-danger rounded-pill px-3 py-2 fw-semibold">
                        <i class="bi bi-x-octagon-fill me-1"></i>Pembayaran Tidak Disetujui (Dibatalkan)
                    </span>
                <?php elseif (!empty($inv['status_bayar'])): ?>
                    <?= badge_status_pembayaran($inv['status_bayar']) ?>
                <?php else: ?>
                    <span class="badge bg-danger rounded-pill px-3 py-2 fw-semibold">Belum Lunas</span>
                <?php endif; ?>
            </div>
            <p class="text-muted small mb-0">Lokasi Penjemputan: <?= e($inv['alamat_penjemputan']) ?></p>
        </div>
        <div class="col-5 text-end">
            <div style="margin-top: 10px;">
                <p class="text-muted small mb-1">Hormat Kami,</p>
                <div class="fw-bold text-dark" style="margin-top: 45px; text-decoration: underline;"><?= e(get_setting('nama_rental')) ?></div>
                <small class="text-muted">Authorized Signature</small>
            </div>
        </div>
    </div>
</div>

</body>
</html>

