<?php
/**
 * Halaman Riwayat Pemesanan Pelanggan
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

require_login();
if (is_admin()) {
    header('Location: ' . BASE_URL . '/admin/pemesanan/index.php');
    exit;
}
$user = current_user();

// Sinkronkan status armada mobil
sinkronkan_status_mobil_rental();

$status_filter = trim($_GET['status'] ?? '');

$sql = "
    SELECT p.*, m.nama_mobil, m.merek, m.gambar, m.plat_nomor,
           pb.status AS status_bayar, pb.bukti_pembayaran, pb.metode_pembayaran,
           u.id AS ulasan_id
    FROM pemesanan p
    JOIN mobil m ON p.id_mobil = m.id
    LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
    LEFT JOIN ulasan u ON u.id_pemesanan = p.id
    WHERE p.id_user = :uid
";
$params = [':uid' => $user['id']];

if (!empty($status_filter)) {
    $sql .= " AND p.status = :status";
    $params[':status'] = $status_filter;
}

$sql .= " ORDER BY p.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $daftar_pesanan = $stmt->fetchAll();
} catch (PDOException $e) {
    $daftar_pesanan = [];
}

$page_title = 'Riwayat Transaksi Pemesanan';
include __DIR__ . '/../includes/header.php';
?>

<div class="bg-primary text-white py-4 mb-4">
    <div class="container">
        <h2 class="fw-extrabold mb-1">Riwayat Pemesanan Saya</h2>
        <p class="text-light opacity-75 small mb-0">Pantau status transaksi, bukti pembayaran, dan riwayat rental mobil Anda</p>
    </div>
</div>

<div class="container mb-5">
    <!-- Filter Status Tabs (Bisa Scroll Samping Halus di Layar HP) -->
    <div class="d-flex flex-wrap gap-2 mb-4 filter-tabs-scroll">
        <a href="<?= BASE_URL ?>/pelanggan/riwayat.php" class="btn btn-sm <?= empty($status_filter) ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3 d-inline-flex align-items-center justify-content-center text-center">
            Semua Pesanan
        </a>
        <a href="<?= BASE_URL ?>/pelanggan/riwayat.php?status=menunggu_konfirmasi" class="btn btn-sm <?= ($status_filter === 'menunggu_konfirmasi') ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3 d-inline-flex align-items-center justify-content-center text-center">
            Menunggu Konfirmasi
        </a>
        <a href="<?= BASE_URL ?>/pelanggan/riwayat.php?status=dikonfirmasi" class="btn btn-sm <?= ($status_filter === 'dikonfirmasi') ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3 d-inline-flex align-items-center justify-content-center text-center">
            Dikonfirmasi
        </a>
        <a href="<?= BASE_URL ?>/pelanggan/riwayat.php?status=sedang_disewa" class="btn btn-sm <?= ($status_filter === 'sedang_disewa') ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3 d-inline-flex align-items-center justify-content-center text-center">
            Sedang Disewa
        </a>
        <a href="<?= BASE_URL ?>/pelanggan/riwayat.php?status=selesai" class="btn btn-sm <?= ($status_filter === 'selesai') ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3 d-inline-flex align-items-center justify-content-center text-center">
            Selesai
        </a>
        <a href="<?= BASE_URL ?>/pelanggan/riwayat.php?status=dibatalkan" class="btn btn-sm <?= ($status_filter === 'dibatalkan') ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill px-3 d-inline-flex align-items-center justify-content-center text-center">
            Dibatalkan / Ditolak
        </a>
    </div>

    <?php if (!empty($daftar_pesanan)): ?>
        <div class="vstack gap-3">
            <?php foreach ($daftar_pesanan as $p): ?>
                <div class="card border shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
                        <div>
                            <span class="text-muted small me-2">Kode Booking:</span>
                            <span class="fw-bold text-dark fs-6"><?= e($p['kode_booking']) ?></span>
                            <span class="text-muted small ms-2">• Dipesan pada <?= format_tanggal($p['created_at'], true) ?></span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <?= badge_status_pemesanan($p['status']) ?>
                            <?php if ($p['status'] !== 'dibatalkan'): ?>
                                <?php if (!empty($p['status_bayar'])): ?>
                                    <?= badge_status_pembayaran($p['status_bayar']) ?>
                                <?php else: ?>
                                    <span class="badge bg-danger rounded-pill px-3 py-2 fw-semibold">Belum Bayar</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <div class="row align-items-center g-4">
                            <!-- Foto & Nama Mobil -->
                            <div class="col-md-5 d-flex align-items-center gap-3">
                                <img src="<?= get_car_image($p['gambar']) ?>" alt="Mobil" class="img-fluid rounded-3 bg-light p-2" style="width: 120px; max-height: 85px; object-fit: contain;">
                                <div>
                                    <h5 class="fw-bold text-dark mb-1"><?= e($p['nama_mobil']) ?></h5>
                                    <p class="text-muted small mb-1"><?= e($p['plat_nomor']) ?> • <?= $p['jenis_layanan'] === 'dengan_sopir' ? 'Dengan Sopir' : 'Lepas Kunci' ?></p>
                                    <span class="badge bg-light text-secondary border">
                                        <i class="bi bi-geo-alt-fill text-danger me-1"></i><?= e(substr($p['alamat_penjemputan'], 0, 35)) ?>...
                                    </span>
                                </div>
                            </div>

                            <!-- Periode Sewa -->
                            <div class="col-md-3">
                                <span class="text-muted small d-block">Jadwal Sewa (<?= $p['durasi_hari'] ?> Hari)</span>
                                <strong class="text-dark d-block"><?= format_tanggal($p['tgl_mulai']) ?></strong>
                                <small class="text-muted">sampai</small>
                                <strong class="text-dark d-block"><?= format_tanggal($p['tgl_selesai']) ?></strong>
                            </div>

                            <!-- Total Biaya & Tombol Aksi -->
                            <div class="col-md-4 text-md-end">
                                <span class="text-muted small d-block">Total Pembayaran</span>
                                <h4 class="fw-extrabold text-primary mb-3"><?= format_rupiah($p['total_biaya']) ?></h4>

                                <div class="d-flex flex-wrap justify-content-md-end gap-2">
                                    <a href="<?= BASE_URL ?>/pelanggan/detail_pemesanan.php?id=<?= $p['id'] ?>" class="btn btn-outline-secondary btn-sm px-3">
                                        <i class="bi bi-eye me-1"></i> Detail
                                    </a>

                                    <a href="<?= BASE_URL ?>/pelanggan/invoice.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-outline-dark btn-sm px-3">
                                        <i class="bi bi-printer me-1"></i> Cetak Invoice
                                    </a>

                                    <?php if ((empty($p['status_bayar']) || $p['status_bayar'] === 'ditolak') && !in_array($p['status'], ['dibatalkan', 'ditolak', 'selesai'])): ?>
                                        <a href="<?= BASE_URL ?>/pelanggan/pembayaran.php?id=<?= $p['id'] ?>" class="btn btn-warning text-dark fw-bold btn-sm px-3">
                                            <i class="bi bi-wallet2 me-1"></i> Bayar Sekarang
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($p['status'] === 'selesai' && empty($p['ulasan_id'])): ?>
                                        <a href="<?= BASE_URL ?>/pelanggan/ulasan.php?pemesanan_id=<?= $p['id'] ?>" class="btn btn-success btn-sm px-3">
                                            <i class="bi bi-star-fill me-1"></i> Beri Ulasan
                                        </a>
                                    <?php endif; ?>

                                    <?php if (in_array($p['status'], ['menunggu_konfirmasi', 'dikonfirmasi'])): ?>
                                        <button type="button" class="btn btn-outline-danger btn-sm px-3" 
                                                onclick="bukaModalBatal(<?= $p['id'] ?>, '<?= e($p['kode_booking']) ?>', '<?= e($p['nama_mobil']) ?>', <?= (float)$p['total_biaya'] ?>, '<?= $p['status'] ?>')" 
                                                title="Batalkan Pemesanan Ini">
                                            <i class="bi bi-x-circle me-1"></i> Batalkan
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($p['status'] === 'dibatalkan'): ?>
                            <div class="mt-3 p-3 bg-danger bg-opacity-10 border border-danger border-opacity-25 rounded-3 text-start">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <span class="badge bg-danger">
                                            <i class="bi bi-x-circle me-1"></i> Pemesanan Dibatalkan
                                        </span>
                                        <span class="badge bg-danger text-white">
                                            <i class="bi bi-shield-x me-1"></i> Pembayaran Tidak Disetujui
                                        </span>
                                    </div>
                                    <?php if (!empty($p['denda_pembatalan']) && $p['denda_pembatalan'] > 0): ?>
                                        <span class="badge bg-warning text-dark border border-warning fw-bold">
                                            <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> Dikenakan Denda: <?= format_rupiah($p['denda_pembatalan']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($p['alasan_pembatalan'])): ?>
                                    <p class="small text-secondary mb-1">
                                        <strong>Alasan Pembatalan:</strong> <?= nl2br(e($p['alasan_pembatalan'])) ?>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($p['tgl_pembatalan'])): ?>
                                    <small class="text-muted d-block">
                                        Waktu pembatalan: <?= format_tanggal($p['tgl_pembatalan'], true) ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card border-0 bg-light p-5 text-center rounded-4">
            <i class="bi bi-card-checklist fs-1 text-muted mb-2"></i>
            <h5 class="fw-bold text-dark">Tidak Ada Pemesanan</h5>
            <p class="text-secondary small mb-3">Tidak ditemukan data transaksi pemesanan pada kategori ini.</p>
            <div>
                <a href="<?= BASE_URL ?>/pages/mobil.php" class="btn btn-primary btn-sm px-4">
                    Sewa Mobil Sekarang
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Konfirmasi & Alasan Pembatalan Pesanan -->
<div class="modal fade" id="modalBatalPesanan" tabindex="-1" aria-labelledby="modalBatalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title fw-bold" id="modalBatalLabel">
                    <i class="bi bi-exclamation-octagon-fill me-2"></i>Batalkan Pemesanan Mobil
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="<?= BASE_URL ?>/pelanggan/batalkan_pemesanan.php" method="POST" id="formBatalkanPesanan">
                <?= csrf_input() ?>
                <input type="hidden" name="id_pemesanan" id="batal_id_pemesanan" value="">
                <input type="hidden" name="redirect_to" value="<?= e($_SERVER['REQUEST_URI']) ?>">

                <div class="modal-body p-4">
                    <!-- Ringkasan Pesanan -->
                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <div class="d-flex justify-content-between small text-secondary mb-1">
                            <span>Kode Booking:</span>
                            <strong class="text-dark" id="batal_kode_booking">-</strong>
                        </div>
                        <div class="d-flex justify-content-between small text-secondary mb-1">
                            <span>Armada Mobil:</span>
                            <strong class="text-dark" id="batal_nama_mobil">-</strong>
                        </div>
                        <div class="d-flex justify-content-between small text-secondary">
                            <span>Total Biaya Sewa:</span>
                            <strong class="text-primary" id="batal_total_biaya">-</strong>
                        </div>
                    </div>

                    <!-- Peringatan Ketentuan Denda Pembatalan -->
                    <div class="alert alert-warning border-warning border-opacity-50 small p-3 rounded-3 mb-3">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-exclamation-triangle-fill text-warning fs-5 flex-shrink-0 mt-1"></i>
                            <div>
                                <strong class="text-dark d-block mb-1">Ketentuan Denda/Fee Pembatalan:</strong>
                                <p class="mb-1 text-secondary" id="batal_info_denda">
                                    Pembatalan ini akan dikenakan denda/fee sebesar <strong class="text-danger" id="batal_nominal_denda">Rp 0</strong>.
                                </p>
                                <small class="text-muted d-block">
                                    *Apabila Anda telah melunasi pembayaran sebelumnya, dana yang dikembalikan (refund) akan otomatis dipotong denda pembatalan ini.
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- Kategori Alasan Pembatalan -->
                    <div class="mb-3">
                        <label for="kategori_alasan" class="form-label small fw-semibold text-secondary">Alasan Pembatalan *</label>
                        <select class="form-select" id="kategori_alasan" name="kategori_alasan" required>
                            <option value="" disabled selected>-- Pilih Alasan Utama --</option>
                            <option value="perubahan_jadwal">Perubahan Jadwal / Rencana Perjalanan</option>
                            <option value="keperluan_darurat">Keperluan Mendadak / Darurat</option>
                            <option value="salah_pilih_mobil">Salah Memilih Unit Mobil atau Tanggal</option>
                            <option value="kendala_keuangan">Kendala Finansial / Anggaran</option>
                            <option value="menemukan_opsi_lain">Menemukan Alternatif Transportasi Lain</option>
                            <option value="alasan_pribadi">Alasan Pribadi / Lainnya</option>
                        </select>
                    </div>

                    <!-- Keterangan Alasan Pembatalan -->
                    <div class="mb-3">
                        <label for="alasan_detail" class="form-label small fw-semibold text-secondary">Jelaskan Alasan Pembatalan Secara Rinci *</label>
                        <textarea class="form-control" id="alasan_detail" name="alasan_detail" rows="3" placeholder="Mohon tuliskan penjelasan alasan pembatalan Anda..." required></textarea>
                    </div>

                    <!-- Checkbox Persetujuan Denda -->
                    <div class="form-check p-3 bg-light rounded-3 border">
                        <input class="form-check-input" type="checkbox" id="setuju_denda" name="setuju_denda" required>
                        <label class="form-check-label small fw-semibold text-dark" for="setuju_denda">
                            Saya telah membaca, memahami, dan menyetujui pemotongan denda/fee pembatalan sesuai kebijakan rental mobil.
                        </label>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2 px-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4 fw-bold">
                        <i class="bi bi-x-octagon me-1"></i> Ya, Batalkan Pesanan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function bukaModalBatal(id, kode, mobil, total, status) {
    document.getElementById('batal_id_pemesanan').value = id;
    document.getElementById('batal_kode_booking').textContent = kode;
    document.getElementById('batal_nama_mobil').textContent = mobil;
    document.getElementById('batal_total_biaya').textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(total);

    let denda = 0;
    let info = '';
    if (status === 'menunggu_konfirmasi') {
        denda = 50000;
        info = 'Status pesanan saat ini <strong>Menunggu Konfirmasi</strong>. Dikenakan biaya administrasi pembatalan sebesar <strong class="text-danger">' + new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(denda) + '</strong>.';
    } else {
        denda = Math.max(100000, Math.round(total * 0.25));
        info = 'Status pesanan sudah <strong>Dikonfirmasi</strong>. Dikenakan denda pembatalan sebesar 25% dari total biaya sewa, yaitu <strong class="text-danger">' + new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(denda) + '</strong>.';
    }

    document.getElementById('batal_nominal_denda').textContent = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(denda);
    document.getElementById('batal_info_denda').innerHTML = info;

    document.getElementById('kategori_alasan').selectedIndex = 0;
    document.getElementById('alasan_detail').value = '';
    document.getElementById('setuju_denda').checked = false;

    const modal = new bootstrap.Modal(document.getElementById('modalBatalPesanan'));
    modal.show();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

