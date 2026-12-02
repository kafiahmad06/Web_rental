<?php
/**
 * Admin - Tambah Mobil Baru
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$kategori_list = $pdo->query("SELECT * FROM kategori_mobil ORDER BY nama_kategori ASC")->fetchAll();

$errors = [];
$formData = [
    'id_kategori' => '',
    'nama_mobil' => '',
    'merek' => '',
    'model' => '',
    'tahun' => date('Y'),
    'plat_nomor' => '',
    'kapasitas' => 7,
    'transmisi' => 'Otomatis',
    'bahan_bakar' => 'Bensin',
    'warna' => 'Putih',
    'harga_sewa' => '',
    'biaya_sopir' => 150000,
    'fasilitas' => 'AC Double Blower, Audio Touchscreen, Bluetooth, Dual Airbag, Sensor Parkir',
    'deskripsi' => '',
    'status' => 'tersedia'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $formData = [
        'id_kategori' => (int)($_POST['id_kategori'] ?? 0),
        'nama_mobil'  => trim($_POST['nama_mobil'] ?? ''),
        'merek'       => trim($_POST['merek'] ?? ''),
        'model'       => trim($_POST['model'] ?? ''),
        'tahun'       => (int)($_POST['tahun'] ?? 0),
        'plat_nomor'  => strtoupper(trim($_POST['plat_nomor'] ?? '')),
        'kapasitas'   => (int)($_POST['kapasitas'] ?? 0),
        'transmisi'   => $_POST['transmisi'] ?? 'Otomatis',
        'bahan_bakar' => $_POST['bahan_bakar'] ?? 'Bensin',
        'warna'       => trim($_POST['warna'] ?? ''),
        'harga_sewa'  => (float)($_POST['harga_sewa'] ?? 0),
        'biaya_sopir' => (float)($_POST['biaya_sopir'] ?? 0),
        'fasilitas'   => trim($_POST['fasilitas'] ?? ''),
        'deskripsi'   => trim($_POST['deskripsi'] ?? ''),
        'status'      => $_POST['status'] ?? 'tersedia'
    ];

    if ($formData['id_kategori'] <= 0) $errors[] = 'Pilih kategori mobil.';
    if (empty($formData['nama_mobil'])) $errors[] = 'Nama mobil wajib diisi.';
    if (empty($formData['merek'])) $errors[] = 'Merek kendaraan wajib diisi.';
    if ($formData['tahun'] < 2000 || $formData['tahun'] > (date('Y') + 1)) $errors[] = 'Tahun kendaraan tidak valid.';
    if (empty($formData['plat_nomor'])) $errors[] = 'Plat nomor kendaraan wajib diisi.';
    if ($formData['kapasitas'] <= 0) $errors[] = 'Kapasitas penumpang harus lebih dari 0.';
    if ($formData['harga_sewa'] <= 0) $errors[] = 'Harga sewa per hari harus lebih dari 0.';

    // Cek keunikan plat nomor
    if (empty($errors)) {
        $stmtCek = $pdo->prepare("SELECT id FROM mobil WHERE plat_nomor = ? LIMIT 1");
        $stmtCek->execute([$formData['plat_nomor']]);
        if ($stmtCek->fetch()) {
            $errors[] = 'Plat nomor ' . $formData['plat_nomor'] . ' sudah terdaftar pada mobil lain.';
        }
    }

    // Upload atau URL Gambar Mobil
    $metode_foto = $_POST['metode_foto'] ?? 'upload';
    $gambar_url  = trim($_POST['gambar_url'] ?? '');
    $gambar_filename = 'default-car.png';

    if ($metode_foto === 'url') {
        if (!empty($gambar_url)) {
            if (!preg_match('/^https?:\/\/.+/i', $gambar_url)) {
                $errors[] = 'Format tautan URL gambar tidak valid. Pastikan diawali dengan http:// atau https://';
            } else {
                $gambar_filename = $gambar_url;
            }
        }
    } else {
        if (!empty($_FILES['gambar']['name'])) {
            $upload = upload_file($_FILES['gambar'], 'cars', ['image/jpeg', 'image/png', 'image/webp'], 2097152);
            if ($upload['success']) {
                $gambar_filename = $upload['filename'];
            } else {
                $errors[] = $upload['error'];
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmtInsert = $pdo->prepare("
                INSERT INTO mobil (
                    id_kategori, nama_mobil, merek, model, tahun, plat_nomor, 
                    kapasitas, transmisi, bahan_bakar, warna, harga_sewa, 
                    biaya_sopir, fasilitas, deskripsi, gambar, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtInsert->execute([
                $formData['id_kategori'],
                $formData['nama_mobil'],
                $formData['merek'],
                $formData['model'],
                $formData['tahun'],
                $formData['plat_nomor'],
                $formData['kapasitas'],
                $formData['transmisi'],
                $formData['bahan_bakar'],
                $formData['warna'],
                $formData['harga_sewa'],
                $formData['biaya_sopir'],
                $formData['fasilitas'],
                $formData['deskripsi'],
                $gambar_filename,
                $formData['status']
            ]);

            set_flash('success', 'Armada mobil <strong>' . e($formData['nama_mobil']) . '</strong> berhasil ditambahkan!');
            header('Location: ' . BASE_URL . '/admin/mobil/index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Gagal menyimpan armada: ' . $e->getMessage();
        }
    }
}

$page_title = 'Tambah Mobil Baru';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Tambah Armada Mobil Baru</h3>
        <p class="text-secondary small mb-0">Lengkapi formulir spesifikasi dan tarif sewa kendaraan</p>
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

<form action="<?= BASE_URL ?>/admin/mobil/tambah.php" method="POST" enctype="multipart/form-data">
    <?= csrf_input() ?>

    <div class="row g-4">
        <!-- Kolom Kiri: Informasi Utama Mobil -->
        <div class="col-lg-8">
            <div class="admin-card p-4 mb-4">
                <h5 class="fw-bold text-dark mb-4 border-bottom pb-2">Informasi Kendaraan</h5>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="nama_mobil" class="form-label small fw-semibold text-secondary">Nama Mobil Lengkap *</label>
                        <input type="text" class="form-control" id="nama_mobil" name="nama_mobil" value="<?= e($formData['nama_mobil']) ?>" placeholder="Contoh: Toyota All New Avanza 1.5 G" required>
                    </div>

                    <div class="col-md-4">
                        <label for="id_kategori" class="form-label small fw-semibold text-secondary">Kategori Mobil *</label>
                        <select class="form-select" id="id_kategori" name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?= $kat['id'] ?>" <?= ($formData['id_kategori'] == $kat['id']) ? 'selected' : '' ?>><?= e($kat['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="merek" class="form-label small fw-semibold text-secondary">Merek Mobil *</label>
                        <input type="text" class="form-control" id="merek" name="merek" value="<?= e($formData['merek']) ?>" placeholder="Toyota, Honda, Mitsubishi..." required>
                    </div>

                    <div class="col-md-4">
                        <label for="model" class="form-label small fw-semibold text-secondary">Tipe / Varian Model *</label>
                        <input type="text" class="form-control" id="model" name="model" value="<?= e($formData['model']) ?>" placeholder="1.5 G CVT / RS Turbo" required>
                    </div>

                    <div class="col-md-4">
                        <label for="tahun" class="form-label small fw-semibold text-secondary">Tahun Pembuatan *</label>
                        <input type="number" class="form-control" id="tahun" name="tahun" value="<?= e($formData['tahun']) ?>" min="2000" max="<?= date('Y') + 1 ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="plat_nomor" class="form-label small fw-semibold text-secondary">Nomor Polisi (Plat) *</label>
                        <input type="text" class="form-control" id="plat_nomor" name="plat_nomor" value="<?= e($formData['plat_nomor']) ?>" placeholder="B 1234 XYZ" required>
                    </div>

                    <div class="col-md-4">
                        <label for="warna" class="form-label small fw-semibold text-secondary">Warna Kendaraan *</label>
                        <input type="text" class="form-control" id="warna" name="warna" value="<?= e($formData['warna']) ?>" placeholder="Putih Metalik / Hitam" required>
                    </div>

                    <div class="col-md-4">
                        <label for="kapasitas" class="form-label small fw-semibold text-secondary">Kapasitas Kursi (Penumpang) *</label>
                        <input type="number" class="form-control" id="kapasitas" name="kapasitas" value="<?= e($formData['kapasitas']) ?>" min="2" max="20" required>
                    </div>

                    <div class="col-md-6">
                        <label for="transmisi" class="form-label small fw-semibold text-secondary">Transmisi *</label>
                        <select class="form-select" id="transmisi" name="transmisi" required>
                            <option value="Otomatis" <?= ($formData['transmisi'] === 'Otomatis') ? 'selected' : '' ?>>Otomatis (Matic)</option>
                            <option value="Manual" <?= ($formData['transmisi'] === 'Manual') ? 'selected' : '' ?>>Manual</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="bahan_bakar" class="form-label small fw-semibold text-secondary">Jenis Bahan Bakar *</label>
                        <select class="form-select" id="bahan_bakar" name="bahan_bakar" required>
                            <option value="Bensin" <?= ($formData['bahan_bakar'] === 'Bensin') ? 'selected' : '' ?>>Bensin</option>
                            <option value="Diesel" <?= ($formData['bahan_bakar'] === 'Diesel') ? 'selected' : '' ?>>Diesel</option>
                            <option value="Hybrid" <?= ($formData['bahan_bakar'] === 'Hybrid') ? 'selected' : '' ?>>Hybrid</option>
                            <option value="Listrik" <?= ($formData['bahan_bakar'] === 'Listrik') ? 'selected' : '' ?>>Listrik (EV)</option>
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label for="fasilitas" class="form-label small fw-semibold text-secondary">Fasilitas Kendaraan (Pisahkan dengan koma)</label>
                        <textarea class="form-control" id="fasilitas" name="fasilitas" rows="2" placeholder="AC Double Blower, Audio Touchscreen, Bluetooth, Airbag..."><?= e($formData['fasilitas']) ?></textarea>
                    </div>

                    <div class="col-md-12">
                        <label for="deskripsi" class="form-label small fw-semibold text-secondary">Deskripsi / Catatan Kendaraan</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" placeholder="Informasi kenyamanan, kondisi interior, ketentuan armada..."><?= e($formData['deskripsi']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Tarif Sewa, Status & Foto -->
        <div class="col-lg-4">
            <!-- Tarif & Status -->
            <div class="admin-card p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">Tarif & Status Operasional</h5>

                <div class="mb-3">
                    <label for="harga_sewa" class="form-label small fw-semibold text-secondary">Harga Sewa Mobil / Hari (Rp) *</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light">Rp</span>
                        <input type="number" class="form-control" id="harga_sewa" name="harga_sewa" value="<?= e($formData['harga_sewa']) ?>" placeholder="450000" min="50000" step="any" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="biaya_sopir" class="form-label small fw-semibold text-secondary">Tambahan Biaya Sopir / Hari (Rp)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light">Rp</span>
                        <input type="number" class="form-control" id="biaya_sopir" name="biaya_sopir" value="<?= e($formData['biaya_sopir']) ?>" placeholder="150000" min="0" step="any">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label small fw-semibold text-secondary">Status Ketersediaan Fisik *</label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="tersedia" <?= ($formData['status'] === 'tersedia') ? 'selected' : '' ?>>Tersedia (Ready Sewa)</option>
                        <option value="disewa" <?= ($formData['status'] === 'disewa') ? 'selected' : '' ?>>Sedang Disewa</option>
                        <option value="perbaikan" <?= ($formData['status'] === 'perbaikan') ? 'selected' : '' ?>>Dalam Perbaikan / Servis</option>
                    </select>
                </div>
            </div>

            <!-- Pilihan Foto Kendaraan (Upload File atau URL) -->
            <div class="admin-card p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">Foto Kendaraan</h5>
                <div class="text-center mb-3">
                    <img id="car_img_preview" referrerpolicy="no-referrer" src="<?= BASE_URL ?>/assets/images/default-car.svg" alt="Preview" class="img-fluid rounded border bg-light p-2" style="max-height: 160px; width: 100%; object-fit: contain;">
                    <div id="url_status" class="mt-2 small text-start"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary d-block">Metode Input Foto:</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="metode_foto" id="metode_upload" value="upload" checked onchange="toggleMetodeFoto('upload')">
                        <label class="btn btn-outline-primary btn-sm" for="metode_upload">
                            <i class="bi bi-upload me-1"></i> Upload Berkas
                        </label>

                        <input type="radio" class="btn-check" name="metode_foto" id="metode_url" value="url" onchange="toggleMetodeFoto('url')">
                        <label class="btn btn-outline-primary btn-sm" for="metode_url">
                            <i class="bi bi-link-45deg me-1"></i> Masukkan URL
                        </label>
                    </div>
                </div>

                <!-- Input File Upload -->
                <div id="section_upload">
                    <label for="gambar" class="form-label small fw-semibold text-secondary">Pilih Berkas Foto (JPG, PNG, WEBP, Maks 2MB)</label>
                    <input type="file" class="form-control form-control-sm input-file-preview" id="gambar" name="gambar" data-preview-target="car_img_preview" accept="image/*">
                </div>

                <!-- Input URL Gambar -->
                <div id="section_url" style="display: none;">
                    <label for="gambar_url" class="form-label small fw-semibold text-secondary">Tautan URL Gambar</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" id="gambar_url" name="gambar_url" placeholder="https://images.unsplash.com/..." oninput="previewUrl(this.value)" onpaste="handlePaste(event)">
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
                    document.getElementById('car_img_preview').src = '<?= BASE_URL ?>/assets/images/default-car.svg';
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

                // Tambahkan protokol jika lupa
                if (!url.startsWith('http://') && !url.startsWith('https://')) {
                    url = 'https://' + url;
                    document.getElementById('gambar_url').value = url;
                }

                if (statusEl) {
                    statusEl.innerHTML = '<span class="text-primary small"><span class="spinner-border spinner-border-sm me-1"></span> Mengunduh pratinjau gambar...</span>';
                }

                // Uji muat gambar secara background
                const testImg = new Image();
                testImg.referrerPolicy = 'no-referrer';
                testImg.onload = function() {
                    previewEl.src = url;
                    if (statusEl) {
                        statusEl.innerHTML = '<span class="text-success small fw-bold"><i class="bi bi-check-circle-fill me-1"></i> Gambar berhasil dimuat dan siap digunakan!</span>';
                    }
                };
                testImg.onerror = function() {
                    previewEl.src = '<?= BASE_URL ?>/assets/images/default-car.svg';
                    if (statusEl) {
                        statusEl.innerHTML = '<div class="alert alert-warning py-1 px-2 mb-0 fs-8"><i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> <strong>Gambar tidak dapat dibuka!</strong><br>Pastikan link mengarah langsung ke gambar (.jpg, .png, .webp). Jika dari Google Images, klik kanan pada gambar lalu pilih <strong>"Salin alamat gambar" (Copy image address)</strong>, bukan menyalin link halaman pencarian.</div>';
                    }
                };
                testImg.src = url;
            }
            </script>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary py-2 fw-bold">
                    <i class="bi bi-save me-1"></i> Simpan Armada Mobil
                </button>
                <a href="<?= BASE_URL ?>/admin/mobil/index.php" class="btn btn-outline-secondary">
                    Batal
                </a>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

