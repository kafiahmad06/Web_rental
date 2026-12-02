<?php
/**
 * Admin - Edit Data Mobil
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$id_mobil = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
if ($id_mobil <= 0) {
    set_flash('danger', 'ID Mobil tidak valid.');
    header('Location: ' . BASE_URL . '/admin/mobil/index.php');
    exit;
}

// Ambil data mobil saat ini dari database
$stmtCar = $pdo->prepare("SELECT * FROM mobil WHERE id = ? LIMIT 1");
$stmtCar->execute([$id_mobil]);
$car = $stmtCar->fetch();

if (!$car) {
    set_flash('danger', 'Data mobil tidak ditemukan.');
    header('Location: ' . BASE_URL . '/admin/mobil/index.php');
    exit;
}

$kategori_list = $pdo->query("SELECT * FROM kategori_mobil ORDER BY nama_kategori ASC")->fetchAll();
$errors = [];

// Variabel penampung nilai form (default ke database, jika POST gagal gunakan POST)
$val_nama_mobil   = $car['nama_mobil'];
$val_id_kategori  = $car['id_kategori'];
$val_merek        = $car['merek'];
$val_model        = $car['model'];
$val_tahun        = $car['tahun'];
$val_plat_nomor   = $car['plat_nomor'];
$val_warna        = $car['warna'];
$val_kapasitas    = $car['kapasitas'];
$val_transmisi    = $car['transmisi'];
$val_bahan_bakar  = $car['bahan_bakar'];
$val_harga_sewa   = (int)$car['harga_sewa'];
$val_biaya_sopir  = (int)$car['biaya_sopir'];
$val_fasilitas    = $car['fasilitas'];
$val_deskripsi    = $car['deskripsi'];
$val_status       = $car['status'];

$is_current_url   = preg_match('/^https?:\/\//i', (string)$car['gambar']);
$val_gambar_url   = $is_current_url ? $car['gambar'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id_kategori  = (int)($_POST['id_kategori'] ?? 0);
    $nama_mobil   = trim($_POST['nama_mobil'] ?? '');
    $merek        = trim($_POST['merek'] ?? '');
    $model        = trim($_POST['model'] ?? '');
    $tahun        = (int)($_POST['tahun'] ?? 0);
    $plat_nomor   = strtoupper(trim($_POST['plat_nomor'] ?? ''));
    $kapasitas    = (int)($_POST['kapasitas'] ?? 0);
    $transmisi    = $_POST['transmisi'] ?? 'Otomatis';
    $bahan_bakar  = $_POST['bahan_bakar'] ?? 'Bensin';
    $warna        = trim($_POST['warna'] ?? '');
    $harga_sewa   = (float)($_POST['harga_sewa'] ?? 0);
    $biaya_sopir  = (float)($_POST['biaya_sopir'] ?? 0);
    $fasilitas    = trim($_POST['fasilitas'] ?? '');
    $deskripsi    = trim($_POST['deskripsi'] ?? '');
    $status       = $_POST['status'] ?? 'tersedia';

    // Update variabel form jika terjadi kegagalan validasi
    $val_nama_mobil   = $nama_mobil;
    $val_id_kategori  = $id_kategori;
    $val_merek        = $merek;
    $val_model        = $model;
    $val_tahun        = $tahun;
    $val_plat_nomor   = $plat_nomor;
    $val_warna        = $warna;
    $val_kapasitas    = $kapasitas;
    $val_transmisi    = $transmisi;
    $val_bahan_bakar  = $bahan_bakar;
    $val_harga_sewa   = (int)$harga_sewa;
    $val_biaya_sopir  = (int)$biaya_sopir;
    $val_fasilitas    = $fasilitas;
    $val_deskripsi    = $deskripsi;
    $val_status       = $status;

    // Validasi
    if ($id_kategori <= 0) $errors[] = 'Pilih kategori mobil.';
    if (empty($nama_mobil)) $errors[] = 'Nama mobil wajib diisi.';
    if (empty($merek)) $errors[] = 'Merek kendaraan wajib diisi.';
    if ($tahun < 2000 || $tahun > (date('Y') + 1)) $errors[] = 'Tahun kendaraan tidak valid.';
    if (empty($plat_nomor)) $errors[] = 'Plat nomor kendaraan wajib diisi.';
    if ($kapasitas <= 0) $errors[] = 'Kapasitas penumpang harus lebih dari 0.';
    if ($harga_sewa <= 0) $errors[] = 'Harga sewa per hari harus lebih dari 0.';

    // Cek plat nomor duplikat pada mobil lain
    if (empty($errors) && $plat_nomor !== $car['plat_nomor']) {
        $stmtCek = $pdo->prepare("SELECT id FROM mobil WHERE plat_nomor = ? AND id != ? LIMIT 1");
        $stmtCek->execute([$plat_nomor, $id_mobil]);
        if ($stmtCek->fetch()) {
            $errors[] = 'Plat nomor ' . $plat_nomor . ' sudah terdaftar pada mobil lain.';
        }
    }

    // Penanganan Foto Mobil (URL atau File Upload)
    $metode_foto = $_POST['metode_foto'] ?? 'upload';
    $gambar_url  = trim($_POST['gambar_url'] ?? '');
    $val_gambar_url = $gambar_url;
    $gambar_filename = $car['gambar']; // Default tetap foto lama

    if (!empty($gambar_url) && empty($_FILES['gambar']['name'])) {
        // Jika kolom URL diisi dan tidak mengunggah file baru
        if (!preg_match('/^https?:\/\//i', $gambar_url)) {
            $gambar_url = 'https://' . $gambar_url;
        }
        $gambar_filename = $gambar_url;
    } elseif (!empty($_FILES['gambar']['name'])) {
        // Jika mengunggah berkas foto baru dari komputer
        $upload = upload_file($_FILES['gambar'], 'cars', ['image/jpeg', 'image/png', 'image/webp'], 2097152);
        if ($upload['success']) {
            $gambar_filename = $upload['filename'];
        } else {
            $errors[] = $upload['error'];
        }
    }

    // Jika tidak ada error, eksekusi UPDATE ke MySQL
    if (empty($errors)) {
        try {
            $stmtUp = $pdo->prepare("
                UPDATE mobil SET
                    id_kategori = ?,
                    nama_mobil = ?,
                    merek = ?,
                    model = ?,
                    tahun = ?,
                    plat_nomor = ?,
                    kapasitas = ?,
                    transmisi = ?,
                    bahan_bakar = ?,
                    warna = ?,
                    harga_sewa = ?,
                    biaya_sopir = ?,
                    fasilitas = ?,
                    deskripsi = ?,
                    gambar = ?,
                    status = ?
                WHERE id = ?
            ");
            $stmtUp->execute([
                $id_kategori,
                $nama_mobil,
                $merek,
                $model,
                $tahun,
                $plat_nomor,
                $kapasitas,
                $transmisi,
                $bahan_bakar,
                $warna,
                $harga_sewa,
                $biaya_sopir,
                $fasilitas,
                $deskripsi,
                $gambar_filename,
                $status,
                $id_mobil
            ]);

            set_flash('success', 'Perubahan armada <strong>' . e($nama_mobil) . '</strong> berhasil disimpan!');
            header('Location: ' . BASE_URL . '/admin/mobil/index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Gagal menyimpan perubahan ke database: ' . $e->getMessage();
        }
    }
}

$page_title = 'Edit Mobil - ' . $car['nama_mobil'];
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Edit Armada Mobil</h3>
        <p class="text-secondary small mb-0">Ubah spesifikasi, tarif, status ketersediaan, atau perbarui foto kendaraan</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/mobil/index.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Mobil
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger shadow-sm mb-4" role="alert">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Perbaiki kesalahan berikut:</div>
        <ul class="mb-0 ps-3 small">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="<?= BASE_URL ?>/admin/mobil/edit.php?id=<?= $car['id'] ?>" method="POST" enctype="multipart/form-data">
    <?= csrf_input() ?>
    <input type="hidden" name="id" value="<?= $car['id'] ?>">

    <div class="row g-4">
        <!-- Kolom Kiri: Spesifikasi Mobil -->
        <div class="col-lg-8">
            <div class="admin-card p-4 mb-4">
                <h5 class="fw-bold text-dark mb-4 border-bottom pb-2">Informasi Kendaraan</h5>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="nama_mobil" class="form-label small fw-semibold text-secondary">Nama Mobil Lengkap *</label>
                        <input type="text" class="form-control" id="nama_mobil" name="nama_mobil" value="<?= e($val_nama_mobil) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="id_kategori" class="form-label small fw-semibold text-secondary">Kategori Mobil *</label>
                        <select class="form-select" id="id_kategori" name="id_kategori" required>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?= $kat['id'] ?>" <?= ($val_id_kategori == $kat['id']) ? 'selected' : '' ?>><?= e($kat['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="merek" class="form-label small fw-semibold text-secondary">Merek Mobil *</label>
                        <input type="text" class="form-control" id="merek" name="merek" value="<?= e($val_merek) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="model" class="form-label small fw-semibold text-secondary">Tipe / Model *</label>
                        <input type="text" class="form-control" id="model" name="model" value="<?= e($val_model) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="tahun" class="form-label small fw-semibold text-secondary">Tahun Pembuatan *</label>
                        <input type="number" class="form-control" id="tahun" name="tahun" value="<?= e($val_tahun) ?>" min="2000" max="<?= date('Y') + 1 ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="plat_nomor" class="form-label small fw-semibold text-secondary">Nomor Polisi (Plat) *</label>
                        <input type="text" class="form-control" id="plat_nomor" name="plat_nomor" value="<?= e($val_plat_nomor) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="warna" class="form-label small fw-semibold text-secondary">Warna Kendaraan *</label>
                        <input type="text" class="form-control" id="warna" name="warna" value="<?= e($val_warna) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="kapasitas" class="form-label small fw-semibold text-secondary">Kapasitas Kursi *</label>
                        <input type="number" class="form-control" id="kapasitas" name="kapasitas" value="<?= e($val_kapasitas) ?>" min="2" max="20" required>
                    </div>

                    <div class="col-md-6">
                        <label for="transmisi" class="form-label small fw-semibold text-secondary">Transmisi *</label>
                        <select class="form-select" id="transmisi" name="transmisi" required>
                            <option value="Otomatis" <?= ($val_transmisi === 'Otomatis') ? 'selected' : '' ?>>Otomatis (Matic)</option>
                            <option value="Manual" <?= ($val_transmisi === 'Manual') ? 'selected' : '' ?>>Manual</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="bahan_bakar" class="form-label small fw-semibold text-secondary">Jenis Bahan Bakar *</label>
                        <select class="form-select" id="bahan_bakar" name="bahan_bakar" required>
                            <option value="Bensin" <?= ($val_bahan_bakar === 'Bensin') ? 'selected' : '' ?>>Bensin</option>
                            <option value="Diesel" <?= ($val_bahan_bakar === 'Diesel') ? 'selected' : '' ?>>Diesel</option>
                            <option value="Hybrid" <?= ($val_bahan_bakar === 'Hybrid') ? 'selected' : '' ?>>Hybrid</option>
                            <option value="Listrik" <?= ($val_bahan_bakar === 'Listrik') ? 'selected' : '' ?>>Listrik (EV)</option>
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label for="fasilitas" class="form-label small fw-semibold text-secondary">Fasilitas Kendaraan</label>
                        <textarea class="form-control" id="fasilitas" name="fasilitas" rows="2"><?= e($val_fasilitas) ?></textarea>
                    </div>

                    <div class="col-md-12">
                        <label for="deskripsi" class="form-label small fw-semibold text-secondary">Deskripsi Kendaraan</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"><?= e($val_deskripsi) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Tarif, Status & Foto -->
        <div class="col-lg-4">
            <div class="admin-card p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">Tarif & Status Operasional</h5>

                <div class="mb-3">
                    <label for="harga_sewa" class="form-label small fw-semibold text-secondary">Harga Sewa / Hari (Rp) *</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light">Rp</span>
                        <input type="number" class="form-control" id="harga_sewa" name="harga_sewa" value="<?= e($val_harga_sewa) ?>" min="50000" step="any" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="biaya_sopir" class="form-label small fw-semibold text-secondary">Biaya Sopir / Hari (Rp)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light">Rp</span>
                        <input type="number" class="form-control" id="biaya_sopir" name="biaya_sopir" value="<?= e($val_biaya_sopir) ?>" min="0" step="any">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label small fw-semibold text-secondary">Status Operasional *</label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="tersedia" <?= ($val_status === 'tersedia') ? 'selected' : '' ?>>Tersedia (Ready Sewa)</option>
                        <option value="disewa" <?= ($val_status === 'disewa') ? 'selected' : '' ?>>Sedang Disewa</option>
                        <option value="perbaikan" <?= ($val_status === 'perbaikan') ? 'selected' : '' ?>>Dalam Perbaikan / Servis</option>
                    </select>
                </div>
            </div>

            <!-- Pilihan Foto Kendaraan (Upload File atau URL) -->
            <div class="admin-card p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">Foto Kendaraan</h5>
                <div class="text-center mb-3">
                    <img id="car_img_preview" referrerpolicy="no-referrer" src="<?= get_car_image($car['gambar']) ?>" alt="Preview" class="img-fluid rounded border bg-light p-2" style="max-height: 160px; width: 100%; object-fit: contain;">
                    <div id="url_status" class="mt-2 small text-start"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary d-block">Metode Input Foto:</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="metode_foto" id="metode_upload" value="upload" <?= empty($val_gambar_url) ? 'checked' : '' ?> onchange="toggleMetodeFoto('upload')">
                        <label class="btn btn-outline-primary btn-sm" for="metode_upload">
                            <i class="bi bi-upload me-1"></i> Upload Berkas
                        </label>

                        <input type="radio" class="btn-check" name="metode_foto" id="metode_url" value="url" <?= !empty($val_gambar_url) ? 'checked' : '' ?> onchange="toggleMetodeFoto('url')">
                        <label class="btn btn-outline-primary btn-sm" for="metode_url">
                            <i class="bi bi-link-45deg me-1"></i> Masukkan URL
                        </label>
                    </div>
                </div>

                <!-- Input Upload Berkas -->
                <div id="section_upload" style="<?= !empty($val_gambar_url) ? 'display: none;' : '' ?>">
                    <label for="gambar" class="form-label small fw-semibold text-secondary">Ganti Berkas Foto (Kosongkan jika tidak diubah)</label>
                    <input type="file" class="form-control form-control-sm input-file-preview" id="gambar" name="gambar" data-preview-target="car_img_preview" accept="image/*">
                </div>

                <!-- Input URL Gambar -->
                <div id="section_url" style="<?= empty($val_gambar_url) ? 'display: none;' : '' ?>">
                    <label for="gambar_url" class="form-label small fw-semibold text-secondary">Tautan URL Gambar</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" id="gambar_url" name="gambar_url" value="<?= e($val_gambar_url) ?>" placeholder="https://images.unsplash.com/..." oninput="previewUrl(this.value)" onpaste="handlePaste(event)">
                        <button class="btn btn-primary" type="button" onclick="previewUrl(document.getElementById('gambar_url').value)">
                            <i class="bi bi-eye"></i> Cek
                        </button>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <small class="text-muted fs-8">Klik kanan gambar di browser &gt; <em>Salin alamat gambar</em>.</small>
                    </div>
                    <div class="mt-2 pt-2 border-top">
                        <small class="fw-semibold text-secondary d-block mb-1 fs-8">Coba URL Contoh:</small>
                        <div class="d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-outline-secondary btn-sm fs-8 py-0 px-2" onclick="setDemoUrl('https://images.unsplash.com/photo-1549399542-7e3f8b79c341?w=800')">Mobil 1</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm fs-8 py-0 px-2" onclick="setDemoUrl('https://images.unsplash.com/photo-1533473359331-0135ef1b58bf?w=800')">Mobil 2</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm fs-8 py-0 px-2" onclick="setDemoUrl('https://images.unsplash.com/photo-1503376780353-7e6692767b70?w=800')">Mobil 3</button>
                        </div>
                    </div>
                </div>
            </div>

            <script>
            function toggleMetodeFoto(metode) {
                const secUpload = document.getElementById('section_upload');
                const secUrl = document.getElementById('section_url');
                const statusEl = document.getElementById('url_status');
                if (metode === 'url') {
                    secUpload.style.display = 'none';
                    secUrl.style.display = 'block';
                    const urlVal = document.getElementById('gambar_url').value;
                    if (urlVal) previewUrl(urlVal);
                } else {
                    secUpload.style.display = 'block';
                    secUrl.style.display = 'none';
                    if (statusEl) statusEl.innerHTML = '';
                    document.getElementById('car_img_preview').src = '<?= get_car_image($car['gambar']) ?>';
                }
            }

            function handlePaste(e) {
                setTimeout(() => {
                    const input = document.getElementById('gambar_url');
                    previewUrl(input.value);
                }, 50);
            }

            function setDemoUrl(url) {
                const input = document.getElementById('gambar_url');
                input.value = url;
                previewUrl(url);
            }

            function previewUrl(rawUrl) {
                let url = (rawUrl || '').trim();
                const previewEl = document.getElementById('car_img_preview');
                const statusEl = document.getElementById('url_status');

                if (!url) {
                    previewEl.src = '<?= BASE_URL ?>/assets/images/default-car.svg';
                    if (statusEl) statusEl.innerHTML = '';
                    return;
                }

                if (!url.startsWith('http://') && !url.startsWith('https://')) {
                    url = 'https://' + url;
                    document.getElementById('gambar_url').value = url;
                }

                if (statusEl) {
                    statusEl.innerHTML = '<span class="text-primary small"><span class="spinner-border spinner-border-sm me-1"></span> Mengunduh pratinjau gambar...</span>';
                }

                const testImg = new Image();
                testImg.referrerPolicy = 'no-referrer';
                testImg.onload = function() {
                    previewEl.src = url;
                    if (statusEl) {
                        statusEl.innerHTML = '<span class="text-success small fw-bold"><i class="bi bi-check-circle-fill me-1"></i> Gambar berhasil dimuat dan siap digunakan!</span>';
                    }
                };
                testImg.onerror = function() {
                    if (statusEl) {
                        statusEl.innerHTML = '<div class="alert alert-warning py-1 px-2 mb-0 fs-8"><i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> <strong>Gambar tidak dapat dibuka!</strong><br>Pastikan link mengarah langsung ke gambar (.jpg, .png, .webp). Jika dari Google Images, klik kanan pada gambar lalu pilih <strong>"Salin alamat gambar" (Copy image address)</strong>, bukan menyalin link halaman pencarian.</div>';
                    }
                };
                testImg.src = url;
            }
            </script>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary py-2 fw-bold">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan Mobil
                </button>
                <a href="<?= BASE_URL ?>/admin/mobil/index.php" class="btn btn-outline-secondary">
                    Batal
                </a>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
