<?php
/**
 * Admin - Edit Data Pelanggan
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$id_user = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
if ($id_user <= 0) {
    set_flash('danger', 'ID Pelanggan tidak valid.');
    header('Location: ' . BASE_URL . '/admin/pelanggan/index.php');
    exit;
}

$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'pelanggan' LIMIT 1");
$stmtUser->execute([$id_user]);
$plg = $stmtUser->fetch();

if (!$plg) {
    set_flash('danger', 'Data pelanggan tidak ditemukan.');
    header('Location: ' . BASE_URL . '/admin/pelanggan/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $nama   = trim($_POST['nama_lengkap'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $telp   = trim($_POST['no_telp'] ?? '');
    $ktp    = trim($_POST['no_ktp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $status = $_POST['status'] ?? 'aktif';
    $new_pass = $_POST['new_password'] ?? '';

    if (empty($nama)) $errors[] = 'Nama lengkap wajib diisi.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Alamat email tidak valid.';
    if (empty($telp)) $errors[] = 'Nomor WhatsApp / telepon wajib diisi.';

    // Cek duplikasi email
    if (empty($errors) && $email !== $plg['email']) {
        $stmtCek = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmtCek->execute([$email, $id_user]);
        if ($stmtCek->fetch()) {
            $errors[] = 'Email tersebut sudah digunakan oleh akun lain.';
        }
    }

    if (empty($errors)) {
        try {
            if (!empty($new_pass)) {
                if (strlen($new_pass) < 6) {
                    $errors[] = 'Kata sandi baru minimal 6 karakter.';
                } else {
                    $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
                    $stmtUp = $pdo->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_telp = ?, no_ktp = ?, alamat = ?, status = ?, password = ? WHERE id = ?");
                    $stmtUp->execute([$nama, $email, $telp, $ktp, $alamat, $status, $hashed, $id_user]);
                }
            } else {
                $stmtUp = $pdo->prepare("UPDATE users SET nama_lengkap = ?, email = ?, no_telp = ?, no_ktp = ?, alamat = ?, status = ? WHERE id = ?");
                $stmtUp->execute([$nama, $email, $telp, $ktp, $alamat, $status, $id_user]);
            }

            if (empty($errors)) {
                set_flash('success', 'Data pelanggan <strong>' . e($nama) . '</strong> berhasil diperbarui!');
                header('Location: ' . BASE_URL . '/admin/pelanggan/index.php');
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'Gagal menyimpan perubahan: ' . $e->getMessage();
        }
    }
}

$page_title = 'Edit Pelanggan - ' . $plg['nama_lengkap'];
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Edit Informasi Pelanggan</h3>
        <p class="text-secondary small mb-0"><?= e($plg['nama_lengkap']) ?> (Username: @<?= e($plg['username']) ?>)</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/pelanggan/index.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger shadow-sm mb-4" role="alert">
        <ul class="mb-0 ps-3 small">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="admin-card p-4 p-md-5">
            <form action="<?= BASE_URL ?>/admin/pelanggan/edit.php" method="POST">
                <?= csrf_input() ?>
                <input type="hidden" name="id" value="<?= $plg['id'] ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nama_lengkap" class="form-label small fw-semibold text-secondary">Nama Lengkap *</label>
                        <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($plg['nama_lengkap']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="username" class="form-label small fw-semibold text-secondary">Username (Tidak Dapat Diubah)</label>
                        <input type="text" class="form-control bg-light" id="username" value="<?= e($plg['username']) ?>" readonly>
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label small fw-semibold text-secondary">Alamat Email *</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= e($plg['email']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="no_telp" class="form-label small fw-semibold text-secondary">No. WhatsApp / HP *</label>
                        <input type="tel" class="form-control" id="no_telp" name="no_telp" value="<?= e($plg['no_telp']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="no_ktp" class="form-label small fw-semibold text-secondary">Nomor KTP (NIK)</label>
                        <input type="text" class="form-control" id="no_ktp" name="no_ktp" value="<?= e($plg['no_ktp'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="status" class="form-label small fw-semibold text-secondary">Status Akun *</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="aktif" <?= ($plg['status'] === 'aktif') ? 'selected' : '' ?>>Aktif (Bisa Login & Sewa)</option>
                            <option value="nonaktif" <?= ($plg['status'] === 'nonaktif') ? 'selected' : '' ?>>Nonaktif (Blokir Akun)</option>
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label for="alamat" class="form-label small fw-semibold text-secondary">Alamat Domisili</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="3"><?= e($plg['alamat'] ?? '') ?></textarea>
                    </div>

                    <div class="col-md-12">
                        <hr class="my-3">
                        <label for="new_password" class="form-label small fw-semibold text-secondary">Reset Kata Sandi Baru (Kosongkan bila tidak diubah)</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Masukkan kata sandi baru jika ingin mereset">
                    </div>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-primary py-2 fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan Data Pelanggan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

