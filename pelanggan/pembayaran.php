<?php
/**
 * Halaman Pembayaran & Unggah Bukti Transfer
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

require_login();
if (is_admin()) {
    header('Location: ' . BASE_URL . '/admin/pembayaran/index.php');
    exit;
}
$user = current_user();

$id_pemesanan = (int)($_GET['id'] ?? ($_POST['id_pemesanan'] ?? 0));
if ($id_pemesanan <= 0) {
    set_flash('danger', 'ID Pemesanan tidak valid.');
    header('Location: ' . BASE_URL . '/pelanggan/riwayat.php');
    exit;
}

// Ambil data pemesanan
try {
    $stmt = $pdo->prepare("
        SELECT p.*, m.nama_mobil, m.merek, m.gambar, m.plat_nomor,
               pb.id AS payment_id, pb.metode_pembayaran, pb.bank_tujuan, pb.nama_pengirim, 
               pb.nomor_rekening_pengirim, pb.bukti_pembayaran, pb.status AS status_bayar, pb.catatan AS catatan_bayar
        FROM pemesanan p
        JOIN mobil m ON p.id_mobil = m.id
        LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
        WHERE p.id = ? AND p.id_user = ? LIMIT 1
    ");
    $stmt->execute([$id_pemesanan, $user['id']]);
    $pesanan = $stmt->fetch();

    if (!$pesanan) {
        set_flash('danger', 'Pemesanan tidak ditemukan atau bukan milik Anda.');
        header('Location: ' . BASE_URL . '/pelanggan/riwayat.php');
        exit;
    }

    if (in_array($pesanan['status'], ['dibatalkan', 'ditolak'])) {
        set_flash('danger', 'Pesanan ini berstatus <strong>' . ucfirst($pesanan['status']) . '</strong> sehingga pembayaran otomatis tidak disetujui dan tidak dapat diproses.');
        header('Location: ' . BASE_URL . '/pelanggan/detail_pemesanan.php?id=' . $pesanan['id']);
        exit;
    }
} catch (PDOException $e) {
    die('Database Error: ' . $e->getMessage());
}

$errors = [];

// Proses Submit Pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $metode_bayar = $_POST['metode_pembayaran'] ?? 'transfer_bank';
    $bank_tujuan  = trim($_POST['bank_tujuan'] ?? '');
    $nama_pengirim = trim($_POST['nama_pengirim'] ?? '');
    $no_rekening  = trim($_POST['nomor_rekening_pengirim'] ?? '');
    $catatan      = trim($_POST['catatan'] ?? '');
    $jumlah_bayar = (float)$pesanan['total_biaya'];

    if ($metode_bayar !== 'tunai') {
        if (empty($nama_pengirim)) $errors[] = 'Nama pemilik rekening / pengirim wajib diisi.';
        if (empty($bank_tujuan)) $errors[] = 'Pilih rekening bank atau e-wallet tujuan.';
        if (empty($no_rekening)) $errors[] = 'Nomor rekening bank atau nomor HP (E-Wallet) pengirim wajib diisi.';
        if (empty($_FILES['bukti_pembayaran']['name']) && empty($pesanan['bukti_pembayaran'])) {
            $errors[] = 'Foto bukti pembayaran / struk transfer wajib diunggah.';
        }
    }

    $bukti_filename = $pesanan['bukti_pembayaran'] ?? null;

    if (empty($errors) && !empty($_FILES['bukti_pembayaran']['name'])) {
        $uploadResult = upload_file($_FILES['bukti_pembayaran'], 'payments', ['image/jpeg', 'image/png', 'image/webp'], 2097152);
        if (!$uploadResult['success']) {
            $errors[] = $uploadResult['error'];
        } else {
            $bukti_filename = $uploadResult['filename'];
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            if (!empty($pesanan['payment_id'])) {
                // Update pembayaran yang sudah ada
                $stmtPay = $pdo->prepare("
                    UPDATE pembayaran SET
                        metode_pembayaran = ?,
                        bank_tujuan = ?,
                        nama_pengirim = ?,
                        nomor_rekening_pengirim = ?,
                        jumlah_bayar = ?,
                        bukti_pembayaran = ?,
                        tgl_bayar = NOW(),
                        status = 'menunggu_verifikasi',
                        catatan = ?
                    WHERE id = ?
                ");
                $stmtPay->execute([
                    $metode_bayar,
                    $bank_tujuan,
                    $nama_pengirim,
                    $no_rekening,
                    $jumlah_bayar,
                    $bukti_filename,
                    $catatan,
                    $pesanan['payment_id']
                ]);
            } else {
                // Insert pembayaran baru
                $stmtPay = $pdo->prepare("
                    INSERT INTO pembayaran (
                        id_pemesanan, metode_pembayaran, bank_tujuan, 
                        nama_pengirim, nomor_rekening_pengirim, jumlah_bayar, 
                        bukti_pembayaran, tgl_bayar, status, catatan
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 'menunggu_verifikasi', ?)
                ");
                $stmtPay->execute([
                    $id_pemesanan,
                    $metode_bayar,
                    $bank_tujuan,
                    $nama_pengirim,
                    $no_rekening,
                    $jumlah_bayar,
                    $bukti_filename,
                    $catatan
                ]);
            }

            // Update status pemesanan jika sebelumnya menunggu konfirmasi atau ditolak
            if ($pesanan['status'] === 'menunggu_konfirmasi' || $pesanan['status'] === 'ditolak') {
                $stmtUpOrder = $pdo->prepare("UPDATE pemesanan SET status = 'menunggu_konfirmasi' WHERE id = ?");
                $stmtUpOrder->execute([$id_pemesanan]);
            }

            $pdo->commit();

            set_flash('success', 'Bukti pembayaran berhasil dikirim! Tim admin kami akan segera melakukan verifikasi.');
            header('Location: ' . BASE_URL . '/pelanggan/riwayat.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan pembayaran: ' . $e->getMessage();
        }
    }
}

$page_title = 'Pembayaran Pesanan #' . $pesanan['kode_booking'];
include __DIR__ . '/../includes/header.php';
?>

<div class="bg-primary text-white py-4 mb-4">
    <div class="container">
        <h2 class="fw-extrabold mb-1">Pembayaran Rental Mobil</h2>
        <p class="text-light opacity-75 small mb-0">Kode Booking: <span class="badge bg-info text-dark"><?= e($pesanan['kode_booking']) ?></span></p>
    </div>
</div>

<div class="container mb-5">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger shadow-sm mb-4" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Perhatian:</div>
            <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- KOLOM KIRI: RINCIAN TAGIHAN & REKENING RESMI -->
        <div class="col-lg-5">
            <!-- Rincian Pesanan -->
            <div class="card border shadow-sm rounded-4 p-4 mb-4">
                <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">Ringkasan Tagihan</h5>
                <div class="d-flex align-items-center gap-3 mb-3 p-2 bg-light rounded-3">
                    <img src="<?= get_car_image($pesanan['gambar']) ?>" alt="Mobil" class="img-fluid rounded" width="80">
                    <div>
                        <h6 class="fw-bold text-dark mb-0"><?= e($pesanan['nama_mobil']) ?></h6>
                        <small class="text-muted"><?= e($pesanan['plat_nomor']) ?> • <?= $pesanan['jenis_layanan'] === 'dengan_sopir' ? 'Dengan Sopir' : 'Lepas Kunci' ?></small>
                    </div>
                </div>

                <div class="vstack gap-2 small text-secondary mb-3">
                    <div class="d-flex justify-content-between">
                        <span>Tanggal Mulai:</span>
                        <strong class="text-dark"><?= format_tanggal($pesanan['tgl_mulai']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Tanggal Selesai:</span>
                        <strong class="text-dark"><?= format_tanggal($pesanan['tgl_selesai']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Durasi Sewa:</span>
                        <strong class="text-dark"><?= $pesanan['durasi_hari'] ?> Hari</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Biaya Sewa Mobil:</span>
                        <strong class="text-dark"><?= format_rupiah($pesanan['total_sewa_mobil']) ?></strong>
                    </div>
                    <?php if ($pesanan['total_biaya_sopir'] > 0): ?>
                        <div class="d-flex justify-content-between">
                            <span>Biaya Layanan Sopir:</span>
                            <strong class="text-dark"><?= format_rupiah($pesanan['total_biaya_sopir']) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="p-3 bg-light rounded-3 border text-center">
                    <span class="text-muted small d-block mb-1">TOTAL YANG HARUS DIBAYAR</span>
                    <h3 class="fw-extrabold text-primary mb-0"><?= format_rupiah($pesanan['total_biaya']) ?></h3>
                </div>
            </div>

            <!-- Rekening Tujuan Resmi Rental -->
            <div class="card border shadow-sm rounded-4 p-4">
                <h5 class="fw-bold text-dark mb-3"><i class="bi bi-bank text-primary me-2"></i>Rekening Resmi Rental</h5>

                <div class="mb-3">
                    <h6 class="fw-bold text-secondary small text-uppercase">Pilihan Transfer Bank:</h6>
                    <div class="p-3 bg-light rounded-3 border mb-2 small">
                        <?= nl2br(e(get_setting('rekening_bank'))) ?>
                    </div>
                </div>

                <div>
                    <h6 class="fw-bold text-secondary small text-uppercase">Pilihan E-Wallet:</h6>
                    <div class="p-3 bg-light rounded-3 border small">
                        <?= nl2br(e(get_setting('info_ewallet'))) ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: FORM UNGGAH BUKTI BAYAR -->
        <div class="col-lg-7">
            <div class="card border shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <h4 class="fw-bold text-dark mb-2">Formulir Konfirmasi Pembayaran</h4>
                <p class="text-secondary small mb-4">Pastikan Anda telah melakukan transfer sesuai nominal di samping sebelum mengisi formulir ini.</p>

                <?php if (!empty($pesanan['status_bayar'])): ?>
                    <div class="alert alert-info d-flex align-items-center mb-4" role="alert">
                        <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                        <div>
                            Status Pembayaran Saat Ini: <?= badge_status_pembayaran($pesanan['status_bayar']) ?>
                            <?php if ($pesanan['status_bayar'] === 'diverifikasi'): ?>
                                <p class="mb-0 small mt-1">Pembayaran Anda telah diverifikasi oleh admin. Anda tidak perlu mengunggah ulang bukti transfer.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form action="<?= BASE_URL ?>/pelanggan/pembayaran.php" method="POST" enctype="multipart/form-data">
                    <?= csrf_input() ?>
                    <input type="hidden" name="id_pemesanan" value="<?= $pesanan['id'] ?>">

                    <div class="row g-3">
                        <div class="col-md-12">
                            <label for="metode_pembayaran" class="form-label small fw-semibold text-secondary">Metode Pembayaran yang Digunakan</label>
                            <select class="form-select" id="metode_pembayaran" name="metode_pembayaran" onchange="checkMetode(this.value)" required>
                                <option value="transfer_bank" <?= (($pesanan['metode_pembayaran'] ?? '') === 'transfer_bank') ? 'selected' : '' ?>>Transfer Bank (BCA / Mandiri / BRI)</option>
                                <option value="ewallet" <?= (($pesanan['metode_pembayaran'] ?? '') === 'ewallet') ? 'selected' : '' ?>>E-Wallet (GoPay / OVO / Dana)</option>
                                <option value="tunai" <?= (($pesanan['metode_pembayaran'] ?? '') === 'tunai') ? 'selected' : '' ?>>Pembayaran Tunai (Cash di Tempat / Kantor)</option>
                            </select>
                        </div>

                        <div class="col-md-6 non-tunai">
                            <label for="bank_tujuan" class="form-label small fw-semibold text-secondary">Rekening / E-Wallet Tujuan</label>
                            <input type="text" class="form-control" id="bank_tujuan" name="bank_tujuan" placeholder="Contoh: BCA / Mandiri / GoPay" value="<?= e($pesanan['bank_tujuan'] ?? 'BCA') ?>" required>
                        </div>

                        <div class="col-md-6 non-tunai">
                            <label for="nama_pengirim" class="form-label small fw-semibold text-secondary">Nama Pengirim / Pemilik Rekening</label>
                            <input type="text" class="form-control" id="nama_pengirim" name="nama_pengirim" placeholder="Nama sesuai rekening bank" value="<?= e($pesanan['nama_pengirim'] ?? $user['nama_lengkap']) ?>" required>
                        </div>

                        <div class="col-md-12 non-tunai">
                            <label for="nomor_rekening_pengirim" class="form-label small fw-semibold text-secondary">Nomor Rekening / No. HP Pengirim *</label>
                            <input type="text" class="form-control" id="nomor_rekening_pengirim" name="nomor_rekening_pengirim" placeholder="Masukkan Nomer " value="<?= e($pesanan['nomor_rekening_pengirim'] ?? '') ?>" required>
                            <small class="text-muted">Wajib diisi: Masukkan nomor rekening bank pengirim atau no. HP akun E-Wallet yang Anda gunakan saat transfer.</small>
                        </div>

                        <div class="col-md-12 non-tunai">
                            <label for="bukti_pembayaran" class="form-label small fw-semibold text-secondary">Unggah Struk / Bukti Transfer (JPG, PNG, WEBP, Maks 2MB) *</label>
                            <input type="file" class="form-control input-file-preview" id="bukti_pembayaran" name="bukti_pembayaran" data-preview-target="preview_bukti" accept="image/*">
                            <small class="text-muted">Screenshot bukti m-Banking, struk ATM, atau resi mutasi.</small>
                            <div class="mt-2">
                                <img id="preview_bukti" src="<?= get_payment_proof($pesanan['bukti_pembayaran'] ?? null) ?>" alt="Bukti Transfer" class="img-fluid rounded border" style="max-height: 180px; <?= !empty($pesanan['bukti_pembayaran']) ? '' : 'display: none;' ?>">
                            </div>
                        </div>

                        <div class="col-md-12">
                            <label for="catatan" class="form-label small fw-semibold text-secondary">Catatan Pembayaran (Opsional)</label>
                            <textarea class="form-control" id="catatan" name="catatan" rows="2" placeholder="Catatan tambahan bila ada..."><?= e($pesanan['catatan_bayar'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary py-2 fw-bold">
                            <i class="bi bi-cloud-arrow-up-fill me-2"></i> Kirim Konfirmasi Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function checkMetode(val) {
    const nonTunaiEls = document.querySelectorAll('.non-tunai');
    const reqInputs = document.querySelectorAll('#bank_tujuan, #nama_pengirim, #nomor_rekening_pengirim');
    if (val === 'tunai') {
        nonTunaiEls.forEach(el => el.style.display = 'none');
        reqInputs.forEach(input => input.removeAttribute('required'));
    } else {
        nonTunaiEls.forEach(el => el.style.display = 'block');
        reqInputs.forEach(input => input.setAttribute('required', 'required'));
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const metodeEl = document.getElementById('metode_pembayaran');
    if (metodeEl) checkMetode(metodeEl.value);
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

