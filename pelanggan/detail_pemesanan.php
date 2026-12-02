<?php
/**
 * Halaman Detail Pemesanan Pelanggan
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

require_login();
if (is_admin()) {
    $targetId = (int)($_GET['id'] ?? 0);
    header('Location: ' . BASE_URL . '/admin/pemesanan/detail.php?id=' . $targetId);
    exit;
}
$user = current_user();

$id_pemesanan = (int)($_GET['id'] ?? 0);
if ($id_pemesanan <= 0) {
    set_flash('danger', 'ID Pemesanan tidak valid.');
    header('Location: ' . BASE_URL . '/pelanggan/riwayat.php');
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT p.*, m.nama_mobil, m.merek, m.model, m.tahun, m.plat_nomor, m.gambar, m.kapasitas, m.transmisi, m.bahan_bakar,
               pb.id AS payment_id, pb.metode_pembayaran, pb.bank_tujuan, pb.nama_pengirim, 
               pb.nomor_rekening_pengirim, pb.bukti_pembayaran, pb.status AS status_bayar, pb.tgl_bayar, pb.catatan AS catatan_bayar
        FROM pemesanan p
        JOIN mobil m ON p.id_mobil = m.id
        LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
        WHERE p.id = ? AND p.id_user = ? LIMIT 1
    ");
    $stmt->execute([$id_pemesanan, $user['id']]);
    $p = $stmt->fetch();

    if (!$p) {
        set_flash('danger', 'Data pemesanan tidak ditemukan.');
        header('Location: ' . BASE_URL . '/pelanggan/riwayat.php');
        exit;
    }
} catch (PDOException $e) {
    die('Error: ' . $e->getMessage());
}

$page_title = 'Detail Booking #' . $p['kode_booking'];
include __DIR__ . '/../includes/header.php';
?>

<div class="bg-primary text-white py-4 mb-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <h2 class="fw-extrabold mb-1">Detail Pemesanan</h2>
            <p class="text-light opacity-75 small mb-0">Kode Booking: <strong><?= e($p['kode_booking']) ?></strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/pelanggan/invoice.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-light btn-sm fw-bold">
                <i class="bi bi-printer me-1"></i> Cetak Invoice
            </a>
            <a href="<?= BASE_URL ?>/pelanggan/riwayat.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <!-- Kolom Kiri: Informasi Status, Jadwal & Armada -->
        <div class="col-lg-8">
            <!-- Status Card -->
            <div class="card border shadow-sm rounded-4 p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 border-bottom mb-3">
                    <div>
                        <span class="text-muted small d-block">Status Pemesanan</span>
                        <div class="mt-1"><?= badge_status_pemesanan($p['status']) ?></div>
                    </div>
                    <div>
                        <span class="text-muted small d-block">Status Pembayaran</span>
                        <div class="mt-1">
                            <?php if ($p['status'] === 'dibatalkan'): ?>
                                <span class="badge bg-danger rounded-pill px-3 py-2 fw-semibold">
                                    <i class="bi bi-x-octagon-fill me-1"></i>Tidak Disetujui (Dibatalkan)
                                </span>
                            <?php elseif (!empty($p['status_bayar'])): ?>
                                <?= badge_status_pembayaran($p['status_bayar']) ?>
                            <?php else: ?>
                                <span class="badge bg-danger rounded-pill px-3 py-2 fw-semibold">Belum Bayar</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($p['status'] === 'dibatalkan'): ?>
                    <div class="alert alert-danger mb-3 rounded-3" role="alert">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-x-octagon-fill fs-5"></i>
                            <strong class="fs-6">Pemesanan Ini Telah Dibatalkan</strong>
                        </div>
                        <?php if (!empty($p['alasan_pembatalan'])): ?>
                            <p class="small mb-1"><strong>Alasan Pembatalan:</strong> <?= nl2br(e($p['alasan_pembatalan'])) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($p['denda_pembatalan']) && $p['denda_pembatalan'] > 0): ?>
                            <p class="small mb-1"><strong>Denda / Fee Pembatalan:</strong> <span class="badge bg-danger fs-7"><?= format_rupiah($p['denda_pembatalan']) ?></span></p>
                        <?php endif; ?>
                        <?php if (!empty($p['tgl_pembatalan'])): ?>
                            <small class="text-muted d-block mt-1">Waktu pembatalan: <?= format_tanggal($p['tgl_pembatalan'], true) ?></small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($p['catatan_admin'])): ?>
                    <div class="alert alert-info small mb-0" role="alert">
                        <strong>Catatan Admin Rental:</strong> <?= nl2br(e($p['catatan_admin'])) ?>
                    </div>
                <?php endif; ?>

                <?php if (in_array($p['status'], ['menunggu_konfirmasi', 'dikonfirmasi'])): ?>
                    <div class="mt-3 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <small class="text-muted">Perlu mengubah rencana atau membatalkan sewa?</small>
                        <button type="button" class="btn btn-outline-danger btn-sm fw-semibold" 
                                onclick="bukaModalBatal(<?= $p['id'] ?>, '<?= e($p['kode_booking']) ?>', '<?= e($p['nama_mobil']) ?>', <?= (float)$p['total_biaya'] ?>, '<?= $p['status'] ?>')">
                            <i class="bi bi-x-circle me-1"></i> Batalkan Pemesanan Ini
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Detail Armada Mobil -->
            <div class="card border shadow-sm rounded-4 p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3"><i class="bi bi-car-front text-primary me-2"></i>Armada Mobil yang Disewa</h5>
                <div class="row align-items-center g-3">
                    <div class="col-md-4 text-center">
                        <img src="<?= get_car_image($p['gambar']) ?>" alt="Mobil" class="img-fluid rounded-3 bg-light p-2" style="max-height: 140px;">
                    </div>
                    <div class="col-md-8">
                        <h5 class="fw-bold text-dark mb-1"><?= e($p['nama_mobil']) ?></h5>
                        <p class="text-muted small mb-2"><?= e($p['merek']) ?> • Tahun <?= e($p['tahun']) ?> • Plat Nomor: <span class="badge bg-light text-dark border"><?= e($p['plat_nomor']) ?></span></p>
                        <div class="d-flex flex-wrap gap-2 small">
                            <span class="badge bg-light text-secondary border"><?= $p['kapasitas'] ?> Penumpang</span>
                            <span class="badge bg-light text-secondary border"><?= e($p['transmisi']) ?></span>
                            <span class="badge bg-light text-secondary border"><?= e($p['bahan_bakar']) ?></span>
                            <span class="badge bg-primary text-white"><?= $p['jenis_layanan'] === 'dengan_sopir' ? 'Dengan Sopir' : 'Lepas Kunci' ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detail Lokasi Penjemputan & Catatan -->
            <div class="card border shadow-sm rounded-4 p-4">
                <h5 class="fw-bold text-dark mb-3"><i class="bi bi-geo-alt text-primary me-2"></i>Lokasi Penjemputan & Jadwal</h5>
                <div class="row g-3 small text-secondary">
                    <div class="col-md-6">
                        <span class="text-muted d-block">Tanggal Mulai Sewa:</span>
                        <strong class="text-dark fs-6"><?= format_tanggal($p['tgl_mulai']) ?></strong>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted d-block">Tanggal Selesai Sewa:</span>
                        <strong class="text-dark fs-6"><?= format_tanggal($p['tgl_selesai']) ?></strong>
                    </div>
                    <div class="col-md-12">
                        <span class="text-muted d-block">Alamat Penjemputan / Antar:</span>
                        <p class="text-dark mb-0 fw-medium"><?= nl2br(e($p['alamat_penjemputan'])) ?></p>
                    </div>
                    <?php if (!empty($p['catatan'])): ?>
                        <div class="col-md-12">
                            <span class="text-muted d-block">Catatan Pemesan:</span>
                            <p class="text-dark mb-0"><?= nl2br(e($p['catatan'])) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Rincian Biaya & Bukti Bayar -->
        <div class="col-lg-4">
            <div class="card border shadow-sm rounded-4 p-4 mb-4">
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">Rincian Pembayaran</h5>
                <div class="vstack gap-2 small text-secondary mb-3">
                    <div class="d-flex justify-content-between">
                        <span>Durasi Sewa:</span>
                        <strong class="text-dark"><?= $p['durasi_hari'] ?> Hari</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Biaya Sewa Mobil:</span>
                        <strong class="text-dark"><?= format_rupiah($p['total_sewa_mobil']) ?></strong>
                    </div>
                    <?php if ($p['total_biaya_sopir'] > 0): ?>
                        <div class="d-flex justify-content-between">
                            <span>Biaya Jasa Sopir:</span>
                            <strong class="text-dark"><?= format_rupiah($p['total_biaya_sopir']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark">Total Biaya:</span>
                        <span class="fw-extrabold text-primary fs-5"><?= format_rupiah($p['total_biaya']) ?></span>
                    </div>
                </div>

                <?php if ((empty($p['status_bayar']) || $p['status_bayar'] === 'ditolak') && !in_array($p['status'], ['dibatalkan', 'ditolak', 'selesai'])): ?>
                    <div class="d-grid mt-3">
                        <a href="<?= BASE_URL ?>/pelanggan/pembayaran.php?id=<?= $p['id'] ?>" class="btn btn-warning text-dark fw-bold py-2">
                            <i class="bi bi-wallet2 me-2"></i> Unggah Bukti Pembayaran
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Bukti Pembayaran yang Terunggah -->
            <?php if (!empty($p['bukti_pembayaran'])): ?>
                <div class="card border shadow-sm rounded-4 p-4">
                    <h6 class="fw-bold text-dark mb-3"><i class="bi bi-file-earmark-image text-primary me-2"></i>Bukti Pembayaran Terunggah</h6>
                    <div class="text-center">
                        <a href="<?= get_payment_proof($p['bukti_pembayaran']) ?>" target="_blank">
                            <img src="<?= get_payment_proof($p['bukti_pembayaran']) ?>" alt="Bukti Pembayaran" class="img-fluid rounded border shadow-xs" style="max-height: 220px;">
                        </a>
                        <small class="text-muted d-block mt-2">Klik gambar untuk melihat resolusi penuh</small>
                    </div>
                    <div class="mt-3 small text-secondary">
                        <div>Metode: <strong><?= ucfirst(str_replace('_', ' ', $p['metode_pembayaran'] ?? 'Transfer')) ?></strong></div>
                        <div>Rekening Tujuan: <strong><?= e($p['bank_tujuan'] ?? '-') ?></strong></div>
                        <div>Pengirim: <strong><?= e($p['nama_pengirim'] ?? '-') ?></strong></div>
                        <div>No. Rek / HP Pengirim: <strong><?= e($p['nomor_rekening_pengirim'] ?? '-') ?></strong></div>
                        <div>Waktu: <strong><?= format_tanggal($p['tgl_bayar'], true) ?></strong></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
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

