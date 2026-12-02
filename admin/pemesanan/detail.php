<?php
/**
 * Admin - Detail & Pembaruan Status Pemesanan
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$id_pemesanan = (int)($_GET['id'] ?? ($_POST['id_pemesanan'] ?? 0));
if ($id_pemesanan <= 0) {
    set_flash('danger', 'ID Pemesanan tidak valid.');
    header('Location: ' . BASE_URL . '/admin/pemesanan/index.php');
    exit;
}

// Proses Update Status Pemesanan oleh Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $new_status       = $_POST['status'] ?? '';
    $new_status_mobil = $_POST['status_mobil'] ?? '';
    $catatan_admin    = trim($_POST['catatan_admin'] ?? '');
    $valid_statuses   = ['menunggu_konfirmasi', 'dikonfirmasi', 'sedang_disewa', 'selesai', 'dibatalkan', 'ditolak'];
    $valid_car_stat   = ['tersedia', 'disewa', 'perbaikan'];

    if (in_array($new_status, $valid_statuses)) {
        try {
            $pdo->beginTransaction();

            // Ambil data mobil pemesanan ini
            $stmtOrder = $pdo->prepare("SELECT id_mobil FROM pemesanan WHERE id = ?");
            $stmtOrder->execute([$id_pemesanan]);
            $orderMobilId = $stmtOrder->fetchColumn();

            // Update Pemesanan
            $stmtUp = $pdo->prepare("
                UPDATE pemesanan 
                SET status = ?, catatan_admin = ? 
                WHERE id = ?
            ");
            $stmtUp->execute([$new_status, $catatan_admin, $id_pemesanan]);

            // Sinkronisasi status fisik mobil (otomatis atau sesuai pilihan admin)
            if ($orderMobilId) {
                if (in_array($new_status_mobil, $valid_car_stat)) {
                    // Jika admin secara spesifik memilih status fisik mobil
                    $pdo->prepare("UPDATE mobil SET status = ? WHERE id = ?")->execute([$new_status_mobil, $orderMobilId]);
                    if ($new_status_mobil === 'tersedia') {
                        sinkronkan_status_mobil_rental($orderMobilId);
                    }
                } else {
                    // Otomatisasi sinkronisasi berdasarkan status pesanan
                    if ($new_status === 'sedang_disewa') {
                        $pdo->prepare("UPDATE mobil SET status = 'disewa' WHERE id = ?")->execute([$orderMobilId]);
                    } elseif (in_array($new_status, ['selesai', 'dibatalkan', 'ditolak'])) {
                        $pdo->prepare("UPDATE mobil SET status = 'tersedia' WHERE id = ?")->execute([$orderMobilId]);
                        sinkronkan_status_mobil_rental($orderMobilId);
                    }
                }
            }

            $pdo->commit();

            if ($new_status === 'selesai') {
                set_flash('success', 'Mobil telah berhasil dikembalikan! Status pemesanan menjadi <strong>Selesai</strong> dan unit mobil kini langsung <strong>TERSEDIA</strong> untuk disewa pelanggan lain.');
            } else {
                set_flash('success', 'Status transaksi berhasil diperbarui. Status Pemesanan: <strong>' . ucfirst(str_replace('_', ' ', $new_status)) . '</strong>.');
            }
            header('Location: ' . BASE_URL . '/admin/pemesanan/detail.php?id=' . $id_pemesanan);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Gagal memperbarui status: ' . $e->getMessage());
        }
    } else {
        set_flash('danger', 'Status tidak valid.');
    }
}

// Ambil data pemesanan lengkap
try {
    $stmt = $pdo->prepare("
        SELECT p.*, m.nama_mobil, m.merek, m.model, m.tahun, m.plat_nomor, m.gambar, m.kapasitas, m.transmisi, m.status AS status_mobil,
               u.nama_lengkap, u.email, u.no_telp, u.no_ktp, u.alamat AS alamat_user, u.foto_ktp,
               pb.id AS payment_id, pb.metode_pembayaran, pb.bank_tujuan, pb.nama_pengirim, 
               pb.nomor_rekening_pengirim, pb.jumlah_bayar, pb.bukti_pembayaran, pb.status AS status_bayar, pb.tgl_bayar
        FROM pemesanan p
        JOIN mobil m ON p.id_mobil = m.id
        JOIN users u ON p.id_user = u.id
        LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
        WHERE p.id = ? LIMIT 1
    ");
    $stmt->execute([$id_pemesanan]);
    $p = $stmt->fetch();

    if (!$p) {
        set_flash('danger', 'Data pemesanan tidak ditemukan.');
        header('Location: ' . BASE_URL . '/admin/pemesanan/index.php');
        exit;
    }

    // Tandai notifikasi pembatalan sebagai sudah dibaca/ditinjau admin
    if ($p['status'] === 'dibatalkan' && !empty($p['notif_batal_admin'])) {
        try {
            $pdo->prepare("UPDATE pemesanan SET notif_batal_admin = 0 WHERE id = ?")->execute([$id_pemesanan]);
            $p['notif_batal_admin'] = 0;
        } catch (Exception $e) {}
    }
} catch (PDOException $e) {
    die('Error: ' . $e->getMessage());
}

$page_title = 'Kelola Booking #' . $p['kode_booking'];
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Kelola Transaksi Booking</h3>
        <p class="text-secondary small mb-0">Kode Transaksi: <span class="badge bg-primary fs-7"><?= e($p['kode_booking']) ?></span></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/admin/pemesanan/invoice.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-printer me-1"></i> Cetak Invoice
        </a>
        <a href="<?= BASE_URL ?>/admin/pemesanan/index.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Kolom Kiri: Detail Informasi Transaksi & Pelanggan -->
    <div class="col-lg-8">
        <?php if (in_array($p['status'], ['sedang_disewa', 'dikonfirmasi'])): ?>
            <!-- CARD CEPAT PENGEMBALIAN MOBIL -->
            <div class="alert alert-success border-success border-opacity-50 rounded-4 p-4 shadow-sm mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                            <i class="bi bi-arrow-return-left text-success fs-4"></i> Mobil Telah Kembali?
                        </h5>
                        <p class="text-secondary small mb-0">Klik tombol di samping jika penyewa telah mengembalikan mobil. Status akan diubah menjadi <strong>Selesai</strong> dan mobil otomatis langsung <strong>Tersedia</strong> untuk disewa pelanggan lain.</p>
                    </div>
                    <form action="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $p['id'] ?>" method="POST" class="flex-shrink-0">
                        <?= csrf_input() ?>
                        <input type="hidden" name="status" value="selesai">
                        <input type="hidden" name="catatan_admin" value="Mobil telah kembali dalam kondisi baik. Transaksi rental dinyatakan selesai dan armada kembali siap disewa.">
                        <button type="submit" class="btn btn-success px-4 py-2 fw-bold rounded-pill shadow-sm btn-confirm" data-confirm-message="Konfirmasi Mobil telah KEMBALI? Status pesanan akan ditandai Selesai dan armada langsung TERSEDIA untuk pelanggan lain.">
                            <i class="bi bi-check-circle-fill me-1"></i> Konfirmasi Mobil Kembali
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($p['status'] === 'dibatalkan'): ?>
            <!-- INFORMASI PEMBATALAN & DENDA -->
            <div class="alert alert-danger border-danger border-opacity-50 rounded-4 p-4 shadow-sm mb-4">
                <h5 class="fw-bold text-danger mb-2 d-flex align-items-center gap-2">
                    <i class="bi bi-x-octagon-fill"></i> Pesanan Ini Telah Dibatalkan
                </h5>
                <div class="row g-3 small text-dark mt-1">
                    <?php if (!empty($p['alasan_pembatalan'])): ?>
                        <div class="col-md-12">
                            <span class="text-muted d-block">Alasan Pembatalan:</span>
                            <strong class="fs-6 text-dark"><?= nl2br(e($p['alasan_pembatalan'])) ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($p['denda_pembatalan']) && $p['denda_pembatalan'] > 0): ?>
                        <div class="col-md-6">
                            <span class="text-muted d-block">Denda / Fee Pembatalan yang Dikenakan:</span>
                            <span class="badge bg-warning text-dark border border-warning fs-7 fw-bold"><?= format_rupiah($p['denda_pembatalan']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($p['tgl_pembatalan'])): ?>
                        <div class="col-md-6">
                            <span class="text-muted d-block">Waktu Pembatalan:</span>
                            <strong><?= format_tanggal($p['tgl_pembatalan'], true) ?></strong>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-12 pt-2 border-top border-danger border-opacity-25">
                        <div class="d-flex align-items-center gap-2 text-danger fw-semibold">
                            <i class="bi bi-shield-x fs-5"></i>
                            <span>Status Pembayaran: Otomatis Tidak Disetujui (Ditolak) &bull; Status Armada Mobil: Otomatis Tersedia</span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Status Card -->
        <div class="admin-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 border-bottom mb-3">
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
                <div>
                    <span class="text-muted small d-block">Status Armada Mobil</span>
                    <div class="mt-1">
                        <?= badge_status_mobil($p['status_mobil']) ?>
                    </div>
                </div>
            </div>

            <!-- Form Ubah Status Pemesanan & Status Mobil -->
            <!-- <form action="<?= BASE_URL ?>/admin/pemesanan/detail.php" method="POST">
                <?= csrf_input() ?>
                <input type="hidden" name="id_pemesanan" value="<?= $p['id'] ?>">

                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="status" class="form-label small fw-semibold text-secondary">Status Pemesanan</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="menunggu_konfirmasi" <?= ($p['status'] === 'menunggu_konfirmasi') ? 'selected' : '' ?>>Menunggu Konfirmasi</option>
                            <option value="dikonfirmasi" <?= ($p['status'] === 'dikonfirmasi') ? 'selected' : '' ?>>Dikonfirmasi (Siap Sewa)</option>
                            <option value="sedang_disewa" <?= ($p['status'] === 'sedang_disewa') ? 'selected' : '' ?>>Sedang Disewa (Armada Jalan)</option>
                            <option value="selesai" <?= ($p['status'] === 'selesai') ? 'selected' : '' ?>>Selesai (Mobil Kembali)</option>
                            <option value="dibatalkan" <?= ($p['status'] === 'dibatalkan') ? 'selected' : '' ?>>Dibatalkan</option>
                            <option value="ditolak" <?= ($p['status'] === 'ditolak') ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="status_mobil" class="form-label small fw-semibold text-secondary">Status Fisik Mobil</label>
                        <select class="form-select" id="status_mobil" name="status_mobil">
                            <option value="tersedia" <?= ($p['status_mobil'] === 'tersedia') ? 'selected' : '' ?>>Tersedia (Bisa Disewa)</option>
                            <option value="disewa" <?= ($p['status_mobil'] === 'disewa') ? 'selected' : '' ?>>Sedang Disewa</option>
                            <option value="perbaikan" <?= ($p['status_mobil'] === 'perbaikan') ? 'selected' : '' ?>>Dalam Perbaikan</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="catatan_admin" class="form-label small fw-semibold text-secondary">Catatan Admin</label>
                        <input type="text" class="form-control" id="catatan_admin" name="catatan_admin" value="<?= e($p['catatan_admin'] ?? '') ?>" placeholder="Driver, kondisi mobil, dll...">
                    </div>

                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100 fw-bold">
                            <i class="bi bi-save me-1"></i> Update
                        </button>
                    </div>
                </div>
            </form> -->
        </div>

        <!-- Detail Armada Mobil -->
        <div class="admin-card p-4 mb-4">
            <h5 class="fw-bold text-dark mb-3 border-bottom pb-2"><i class="bi bi-car-front text-primary me-2"></i>Kendaraan yang Dipesan</h5>
            <div class="row align-items-center g-3">
                <div class="col-md-3 text-center">
                    <img src="<?= get_car_image($p['gambar']) ?>" alt="Mobil" class="img-fluid rounded border bg-light p-2" style="max-height: 120px;">
                </div>
                <div class="col-md-9">
                    <h5 class="fw-bold text-dark mb-1"><?= e($p['nama_mobil']) ?></h5>
                    <p class="text-muted small mb-2"><?= e($p['merek']) ?> • Tahun <?= e($p['tahun']) ?> • Plat Nomor: <span class="badge bg-dark"><?= e($p['plat_nomor']) ?></span></p>
                    <div class="d-flex flex-wrap gap-2 small">
                        <span class="badge bg-light text-secondary border"><?= $p['kapasitas'] ?> Penumpang</span>
                        <span class="badge bg-light text-secondary border"><?= e($p['transmisi']) ?></span>
                        <span class="badge bg-primary text-white"><?= $p['jenis_layanan'] === 'dengan_sopir' ? 'Dengan Sopir' : 'Lepas Kunci' ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Penyewa & Alamat Penjemputan -->
        <div class="admin-card p-4">
            <h5 class="fw-bold text-dark mb-3 border-bottom pb-2"><i class="bi bi-person-lines-fill text-primary me-2"></i>Informasi Pelanggan & Penjemputan</h5>
            <div class="row g-3 small text-secondary">
                <div class="col-md-6">
                    <span class="text-muted d-block">Nama Lengkap:</span>
                    <strong class="text-dark fs-6"><?= e($p['nama_lengkap']) ?></strong>
                </div>
                <div class="col-md-6">
                    <span class="text-muted d-block">No. WhatsApp / HP:</span>
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $p['no_telp']) ?>" target="_blank" class="fw-bold text-success text-decoration-none">
                        <i class="bi bi-whatsapp me-1"></i><?= e($p['no_telp']) ?>
                    </a>
                </div>
                <div class="col-md-6">
                    <span class="text-muted d-block">Email:</span>
                    <strong class="text-dark"><?= e($p['email']) ?></strong>
                </div>
                <div class="col-md-6">
                    <span class="text-muted d-block">Nomor KTP:</span>
                    <strong class="text-dark"><?= e($p['no_ktp'] ?? '-') ?></strong>
                </div>
                <div class="col-md-12">
                    <span class="text-muted d-block">Alamat Penjemputan:</span>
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

    <!-- Kolom Kanan: Rincian Biaya & Bukti Transfer -->
    <div class="col-lg-4">
        <!-- Rincian Biaya -->
        <div class="admin-card p-4 mb-4">
            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">Rincian Keuangan</h5>
            <div class="vstack gap-2 small text-secondary mb-3">
                <div class="d-flex justify-content-between">
                    <span>Mulai Sewa:</span>
                    <strong class="text-dark"><?= format_tanggal($p['tgl_mulai']) ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Selesai Sewa:</span>
                    <strong class="text-dark"><?= format_tanggal($p['tgl_selesai']) ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Durasi:</span>
                    <strong class="text-dark"><?= $p['durasi_hari'] ?> Hari</strong>
                </div>
                <hr class="my-1">
                <div class="d-flex justify-content-between">
                    <span>Sewa Kendaraan:</span>
                    <strong class="text-dark"><?= format_rupiah($p['total_sewa_mobil']) ?></strong>
                </div>
                <?php if ($p['total_biaya_sopir'] > 0): ?>
                    <div class="d-flex justify-content-between">
                        <span>Jasa Pengemudi:</span>
                        <strong class="text-dark"><?= format_rupiah($p['total_biaya_sopir']) ?></strong>
                    </div>
                <?php endif; ?>
                <hr class="my-1">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark">Total Tagihan:</span>
                    <span class="fw-extrabold text-primary fs-5"><?= format_rupiah($p['total_biaya']) ?></span>
                </div>
            </div>
        </div>

        <!-- Bukti Pembayaran -->
        <div class="admin-card p-4">
            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">Bukti Pembayaran</h5>
            <?php if (!empty($p['bukti_pembayaran'])): ?>
                <div class="text-center mb-3">
                    <a href="<?= get_payment_proof($p['bukti_pembayaran']) ?>" target="_blank">
                        <img src="<?= get_payment_proof($p['bukti_pembayaran']) ?>" alt="Bukti Transfer" class="img-fluid rounded border p-1" style="max-height: 220px;">
                    </a>
                    <small class="text-muted d-block mt-2">Klik gambar untuk memperbesar</small>
                </div>
                <div class="small text-secondary mb-3">
                    <div>Metode: <strong><?= ucfirst(str_replace('_', ' ', $p['metode_pembayaran'] ?? 'Transfer')) ?></strong></div>
                    <div>Rekening Tujuan: <strong><?= e($p['bank_tujuan'] ?? '-') ?></strong></div>
                    <div>Nama Pengirim: <strong><?= e($p['nama_pengirim'] ?? '-') ?></strong></div>
                    <div>No. Rek / HP Pengirim: <strong><?= e($p['nomor_rekening_pengirim'] ?? '-') ?></strong></div>
                    <div>Waktu: <strong><?= format_tanggal($p['tgl_bayar'], true) ?></strong></div>
                </div>

                <div class="d-grid gap-2">
                    <a href="<?= BASE_URL ?>/admin/pembayaran/verifikasi.php?id=<?= $p['payment_id'] ?>&action=setujui&token=<?= csrf_token() ?>&redirect=<?= urlencode(BASE_URL . '/admin/pemesanan/detail.php?id=' . $p['id']) ?>" class="btn btn-success btn-sm fw-bold btn-confirm" data-confirm-message="Verifikasi pembayaran ini sebagai LUNAS? Status pesanan dan status armada mobil akan otomatis menjadi SEDANG DISEWA.">
                        <i class="bi bi-check-circle me-1"></i> Verifikasi Pembayaran (Lunas)
                    </a>
                    <a href="<?= BASE_URL ?>/admin/pembayaran/verifikasi.php?id=<?= $p['payment_id'] ?>&action=tolak&token=<?= csrf_token() ?>&redirect=<?= urlencode(BASE_URL . '/admin/pemesanan/detail.php?id=' . $p['id']) ?>" class="btn btn-outline-danger btn-sm btn-confirm" data-confirm-message="Tolak bukti pembayaran ini?">
                        <i class="bi bi-x-circle me-1"></i> Tolak Pembayaran
                    </a>
                </div>
            <?php else: ?>
                <div class="text-center py-4 text-muted small">
                    <i class="bi bi-hourglass fs-2 d-block mb-2"></i>
                    Pelanggan belum mengunggah bukti pembayaran.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

