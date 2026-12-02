<?php
/**
 * Halaman Form Pemesanan & Checkout Rental Mobil
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

// Wajib Login untuk melakukan checkout pemesanan
require_login();

// Proteksi Khusus: Akun Administrator tidak diizinkan melakukan sewa mobil
if (is_admin()) {
    set_flash('warning', '<i class="bi bi-shield-exclamation me-1"></i> Akun <strong>Administrator</strong> tidak dapat melakukan pemesanan sewa mobil. Fitur sewa hanya untuk akun Pelanggan. Silakan gunakan akun Pelanggan untuk menyewa kendaraan.');
    header('Location: ' . BASE_URL . '/pages/mobil.php');
    exit;
}

// Ambil data pelanggan saat ini
$user = current_user();

// Sinkronkan status ketersediaan mobil jika ada sewa yang sudah selesai
sinkronkan_status_mobil_rental();

$id_mobil_selected = (int)($_GET['mobil_id'] ?? ($_POST['id_mobil'] ?? 0));
$tgl_mulai_param   = $_GET['tgl_mulai'] ?? ($_POST['tgl_mulai'] ?? date('Y-m-d'));
$tgl_selesai_param = $_GET['tgl_selesai'] ?? ($_POST['tgl_selesai'] ?? date('Y-m-d', strtotime('+1 day')));
$jenis_layanan_param = $_GET['jenis_layanan'] ?? ($_POST['jenis_layanan'] ?? 'lepas_kunci');

// Ambil daftar seluruh mobil yang aktif
try {
    $stmtAllCars = $pdo->query("SELECT id, nama_mobil, merek, harga_sewa, biaya_sopir, gambar, kapasitas, transmisi, status FROM mobil WHERE status != 'perbaikan' ORDER BY nama_mobil ASC");
    $all_cars = $stmtAllCars->fetchAll();
} catch (Exception $e) {
    $all_cars = [];
}

// Ambil data mobil terpilih
$selected_car = null;
if ($id_mobil_selected > 0) {
    foreach ($all_cars as $c) {
        if ($c['id'] == $id_mobil_selected) {
            $selected_car = $c;
            break;
        }
    }
}
if (!$selected_car && !empty($all_cars)) {
    $selected_car = $all_cars[0];
    $id_mobil_selected = $selected_car['id'];
}

$errors = [];

// Proses Submit Pemesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id_mobil      = (int)($_POST['id_mobil'] ?? 0);
    $tgl_mulai     = trim($_POST['tgl_mulai'] ?? '');
    $tgl_selesai   = trim($_POST['tgl_selesai'] ?? '');
    $jenis_layanan = ($_POST['jenis_layanan'] ?? '') === 'dengan_sopir' ? 'dengan_sopir' : 'lepas_kunci';
    $alamat_jemput = trim($_POST['alamat_penjemputan'] ?? '');
    $catatan       = trim($_POST['catatan'] ?? '');
    $no_ktp        = trim($_POST['no_ktp'] ?? '');
    $no_telp       = trim($_POST['no_telp'] ?? '');

    // 1. Validasi Input Dasar
    if ($id_mobil <= 0) $errors[] = 'Silakan pilih mobil yang ingin disewa.';
    if (empty($tgl_mulai) || empty($tgl_selesai)) $errors[] = 'Tanggal mulai dan selesai sewa wajib diisi.';
    if ($tgl_mulai < date('Y-m-d')) $errors[] = 'Tanggal mulai sewa tidak boleh di masa lampau.';
    if ($tgl_selesai < $tgl_mulai) $errors[] = 'Tanggal pengembalian tidak boleh mendahului tanggal mulai sewa.';
    if (empty($alamat_jemput)) $errors[] = 'Alamat penjemputan / pengantaran kendaraan wajib diisi.';
    if (empty($no_ktp)) $errors[] = 'Nomor identitas KTP wajib diisi.';
    if (empty($no_telp)) $errors[] = 'Nomor kontak telepon / WhatsApp wajib diisi.';

    // 2. Cek Ketersediaan Mobil (Mencegah Double Booking)
    if (empty($errors)) {
        $tersedia = cek_ketersediaan_mobil($id_mobil, $tgl_mulai, $tgl_selesai);
        if (!$tersedia) {
            $errors[] = 'Maaf, mobil tersebut sudah dipesan oleh pelanggan lain pada rentang tanggal tersebut. Silakan pilih tanggal lain atau armada lain.';
        }
    }

    // 3. Simpan Pemesanan ke Database jika valid
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Ambil data harga mobil terbaru dari database
            $stmtM = $pdo->prepare("SELECT harga_sewa, biaya_sopir FROM mobil WHERE id = ?");
            $stmtM->execute([$id_mobil]);
            $carData = $stmtM->fetch();

            $durasi_hari = hitung_hari($tgl_mulai, $tgl_selesai);
            $total_sewa_mobil = $carData['harga_sewa'] * $durasi_hari;
            $total_biaya_sopir = ($jenis_layanan === 'dengan_sopir') ? ($carData['biaya_sopir'] * $durasi_hari) : 0;
            $total_biaya = $total_sewa_mobil + $total_biaya_sopir;

            $kode_booking = generate_kode_booking();

            // Update no_ktp dan no_telp user jika belum terisi di profil
            $stmtUserUpdate = $pdo->prepare("UPDATE users SET no_ktp = COALESCE(NULLIF(no_ktp, ''), ?), no_telp = ? WHERE id = ?");
            $stmtUserUpdate->execute([$no_ktp, $no_telp, $user['id']]);

            // Insert ke tabel pemesanan
            $stmtOrder = $pdo->prepare("
                INSERT INTO pemesanan (
                    kode_booking, id_user, id_mobil, tgl_mulai, tgl_selesai, 
                    durasi_hari, jenis_layanan, total_sewa_mobil, total_biaya_sopir, 
                    total_biaya, alamat_penjemputan, catatan, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu_konfirmasi')
            ");
            $stmtOrder->execute([
                $kode_booking,
                $user['id'],
                $id_mobil,
                $tgl_mulai,
                $tgl_selesai,
                $durasi_hari,
                $jenis_layanan,
                $total_sewa_mobil,
                $total_biaya_sopir,
                $total_biaya,
                $alamat_jemput,
                $catatan
            ]);
            $order_id = $pdo->lastInsertId();

            // Insert ke tabel detail_pemesanan
            $stmtDetail = $pdo->prepare("
                INSERT INTO detail_pemesanan (id_pemesanan, id_mobil, harga_per_hari, durasi, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtDetail->execute([
                $order_id,
                $id_mobil,
                $carData['harga_sewa'],
                $durasi_hari,
                $total_sewa_mobil
            ]);

            $pdo->commit();

            set_flash('success', 'Pemesanan berhasil dibuat dengan Kode Booking <strong>' . $kode_booking . '</strong>! Silakan selesaikan pembayaran Anda.');
            header('Location: ' . BASE_URL . '/pelanggan/pembayaran.php?id=' . $order_id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal memproses pemesanan: ' . $e->getMessage();
        }
    }
}

$page_title = 'Konfirmasi Pemesanan Mobil';
include __DIR__ . '/../includes/header.php';
?>

<div class="bg-primary text-white py-4 mb-4">
    <div class="container">
        <h2 class="fw-extrabold mb-1">Pemesanan Kendaraan</h2>
        <p class="text-light opacity-75 small mb-0">Isi formulir dan lakukan konfirmasi jadwal sewa mobil Anda</p>
    </div>
</div>

<div class="container mb-5">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger shadow-sm mb-4" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Mohon perbaiki hal berikut:</div>
            <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="<?= BASE_URL ?>/pages/pemesanan.php" method="POST" id="formPemesanan">
        <?= csrf_input() ?>
        <input type="hidden" id="harga_sewa_per_hari" value="<?= $selected_car ? $selected_car['harga_sewa'] : 0 ?>">
        <input type="hidden" id="biaya_sopir_per_hari" value="<?= $selected_car ? $selected_car['biaya_sopir'] : 150000 ?>">

        <div class="row g-4">
            <!-- KOLOM KIRI: FORM DATA PEMESAN & PENJEMPUTAN -->
            <div class="col-lg-8">
                <!-- 1. Pilihan Kendaraan -->
                <div class="card border shadow-sm rounded-3 p-4 mb-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-car-front text-primary me-2"></i>1. Armada yang Dipilih</h5>
                    <div class="row g-3 align-items-center">
                        <div class="col-md-4 text-center">
                            <img id="car_preview_img" src="<?= get_car_image($selected_car['gambar'] ?? null) ?>" alt="Car" class="img-fluid rounded-3 bg-light p-2" style="max-height: 140px;" referrerpolicy="no-referrer">
                        </div>
                        <div class="col-md-8">
                            <label for="select_mobil" class="form-label small fw-semibold text-secondary">Pilih atau Ganti Kendaraan</label>
                            <select class="form-select" id="select_mobil" name="id_mobil" onchange="gantiMobil(this)">
                                <?php foreach ($all_cars as $ac): ?>
                                    <option value="<?= $ac['id'] ?>" 
                                            data-harga="<?= $ac['harga_sewa'] ?>" 
                                            data-sopir="<?= $ac['biaya_sopir'] ?>" 
                                            data-img="<?= get_car_image($ac['gambar']) ?>"
                                            <?= ($ac['id'] == $id_mobil_selected) ? 'selected' : '' ?>>
                                        <?= e($ac['nama_mobil']) ?> - <?= format_rupiah($ac['harga_sewa']) ?>/hari (<?= $ac['transmisi'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="mt-2 text-muted small">
                                <span id="car_desc_badge" class="badge bg-light text-dark border">
                                    <?= $selected_car['kapasitas'] ?? 7 ?> Kursi • <?= $selected_car['transmisi'] ?? 'Otomatis' ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Tanggal & Layanan -->
                <div class="card border shadow-sm rounded-3 p-4 mb-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-calendar2-range text-primary me-2"></i>2. Jadwal & Opsi Layanan</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="tgl_mulai" class="form-label small fw-semibold text-secondary">Tanggal Mulai Sewa *</label>
                            <input type="date" class="form-control" id="tgl_mulai" name="tgl_mulai" value="<?= e($tgl_mulai_param) ?>" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="tgl_selesai" class="form-label small fw-semibold text-secondary">Tanggal Pengembalian *</label>
                            <input type="date" class="form-control" id="tgl_selesai" name="tgl_selesai" value="<?= e($tgl_selesai_param) ?>" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-12">
                            <label for="jenis_layanan" class="form-label small fw-semibold text-secondary">Jenis Layanan Rental *</label>
                            <select class="form-select" id="jenis_layanan" name="jenis_layanan">
                                <option value="lepas_kunci" <?= ($jenis_layanan_param === 'lepas_kunci') ? 'selected' : '' ?>>Lepas Kunci (Mengemudi Sendiri)</option>
                                <option value="dengan_sopir" <?= ($jenis_layanan_param === 'dengan_sopir') ? 'selected' : '' ?>>Dengan Sopir Berpengalaman (+<span id="label_biaya_sopir"><?= format_rupiah($selected_car['biaya_sopir'] ?? 150000) ?></span>/hari)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- 3. Informasi Penyewa & Lokasi Penjemputan -->
                <div class="card border shadow-sm rounded-3 p-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-person-lines-fill text-primary me-2"></i>3. Data Pemesan & Penjemputan</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Nama Lengkap</label>
                            <input type="text" class="form-control bg-light" value="<?= e($user['nama_lengkap'] ?? '') ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">Alamat Email</label>
                            <input type="email" class="form-control bg-light" value="<?= e($user['email'] ?? '') ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="no_telp" class="form-label small fw-semibold text-secondary">No. WhatsApp / HP Aktif *</label>
                            <input type="tel" class="form-control" id="no_telp" name="no_telp" value="<?= e($user['no_telp'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="no_ktp" class="form-label small fw-semibold text-secondary">Nomor NIK KTP (16 Digit) *</label>
                            <input type="text" class="form-control" id="no_ktp" name="no_ktp" maxlength="16" value="<?= e($user['no_ktp'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-12">
                            <label for="alamat_penjemputan" class="form-label small fw-semibold text-secondary">Alamat Lokasi Penjemputan / Pengantaran Mobil *</label>
                            <textarea class="form-control" id="alamat_penjemputan" name="alamat_penjemputan" rows="2" placeholder="Tuliskan alamat lengkap penjemputan, misal: Rumah / Hotel / Bandara Terminal 3..." required><?= e($user['alamat'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-12">
                            <label for="catatan" class="form-label small fw-semibold text-secondary">Catatan Tambahan (Opsional)</label>
                            <textarea class="form-control" id="catatan" name="catatan" rows="2" placeholder="Permintaan khusus, jam tiba, dll..."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN: RINGKASAN HARGA & SUBMIT -->
            <div class="col-lg-4">
                <div class="booking-summary-card">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">Ringkasan Biaya Sewa</h5>

                    <div class="vstack gap-2 mb-3 small">
                        <div class="d-flex justify-content-between text-secondary">
                            <span>Durasi Sewa:</span>
                            <strong class="text-dark" id="display_durasi">1 Hari</strong>
                        </div>
                        <div class="d-flex justify-content-between text-secondary">
                            <span>Sewa Kendaraan:</span>
                            <strong class="text-dark" id="display_sewa_mobil"><?= format_rupiah($selected_car['harga_sewa'] ?? 0) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between text-secondary" id="row_biaya_sopir" style="<?= ($jenis_layanan_param === 'dengan_sopir') ? '' : 'display: none;' ?>">
                            <span>Biaya Layanan Sopir:</span>
                            <strong class="text-dark" id="display_biaya_sopir">Rp 0</strong>
                        </div>
                        <div class="d-flex justify-content-between text-secondary">
                            <span>Biaya Layanan Sistem:</span>
                            <span class="text-success fw-bold">Gratis</span>
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-muted small d-block">Total Pembayaran</span>
                                <h4 class="fw-extrabold text-primary mb-0" id="display_total_biaya"><?= format_rupiah($selected_car['harga_sewa'] ?? 0) ?></h4>
                            </div>
                        </div>
                    </div>

                    <div class="form-check mb-3 small">
                        <input class="form-check-input" type="checkbox" id="agree" required checked>
                        <label class="form-check-label text-muted" for="agree">
                            Saya telah memeriksa data pesanan dan menyetujui ketentuan rental.
                        </label>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary py-2 fw-bold">
                            <i class="bi bi-check2-circle me-1"></i> Konfirmasi & Lanjut Bayar
                        </button>
                        <a href="<?= BASE_URL ?>/pages/mobil.php" class="btn btn-outline-secondary btn-sm">
                            Batal
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function gantiMobil(selectEl) {
    const opt = selectEl.options[selectEl.selectedIndex];
    const harga = opt.getAttribute('data-harga');
    const sopir = opt.getAttribute('data-sopir');
    const img = opt.getAttribute('data-img');

    document.getElementById('harga_sewa_per_hari').value = harga;
    document.getElementById('biaya_sopir_per_hari').value = sopir;
    if (img) {
        document.getElementById('car_preview_img').src = img;
    }
    document.getElementById('label_biaya_sopir').textContent = 'Rp ' + Number(sopir).toLocaleString('id-ID');

    // Trigger hitung ulang
    const inputMulai = document.getElementById('tgl_mulai');
    if (inputMulai) {
        inputMulai.dispatchEvent(new Event('change'));
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
