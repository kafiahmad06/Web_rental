<?php
/**
 * Halaman Registrasi Pelanggan Baru
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

if (is_logged_in()) {
    header('Location: ' . (is_admin() ? BASE_URL . '/admin/dashboard.php' : BASE_URL . '/index.php'));
    exit;
}

$errors = [];
$nama_lengkap = '';
$email        = '';
$username     = '';
$no_telp      = '';
$no_ktp       = '';
$alamat       = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $username     = strtolower(trim($_POST['username'] ?? ''));
    $no_telp      = trim($_POST['no_telp'] ?? '');
    $no_ktp       = trim($_POST['no_ktp'] ?? '');
    $alamat       = trim($_POST['alamat'] ?? '');
    $password     = $_POST['password'] ?? '';
    $pass_confirm = $_POST['password_confirm'] ?? '';

    // Validasi Formulir
    if (empty($nama_lengkap)) $errors[] = 'Nama lengkap wajib diisi.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Alamat email tidak valid.';
    if (empty($username) || !preg_match('/^[a-z0-9_]{3,20}$/', $username)) $errors[] = 'Username harus 3-20 karakter alfanumerik (huruf kecil, angka, garis bawah).';
    if (empty($no_telp)) $errors[] = 'Nomor WhatsApp / telepon wajib diisi.';
    if (empty($no_ktp) || strlen($no_ktp) < 16) $errors[] = 'Nomor KTP (NIK) wajib 16 digit.';
    if (strlen($password) < 6) $errors[] = 'Kata sandi minimal 6 karakter.';
    if ($password !== $pass_confirm) $errors[] = 'Konfirmasi kata sandi tidak cocok.';

    // Cek keunikan email & username
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'Email tersebut sudah terdaftar. Silakan gunakan email lain atau login.';
            }

            $stmt2 = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            $stmt2->execute([$username]);
            if ($stmt2->fetch()) {
                $errors[] = 'Username tersebut sudah digunakan. Silakan pilih username lain.';
            }

            if (empty($errors)) {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                $insertStmt = $pdo->prepare("
                    INSERT INTO users (nama_lengkap, email, username, password, no_telp, no_ktp, alamat, role, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pelanggan', 'aktif')
                ");
                $insertStmt->execute([
                    $nama_lengkap, $email, $username, $hashedPassword, $no_telp, $no_ktp, $alamat
                ]);

                set_flash('success', 'Pendaftaran akun berhasil! Silakan masuk dengan username dan kata sandi Anda.');
                header('Location: ' . BASE_URL . '/auth/login.php');
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}

$page_title = 'Daftar Akun Baru';
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper py-5">
    <div class="auth-card" style="max-width: 640px;">
        <div class="auth-header">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary rounded-circle text-white mb-3 shadow" style="width: 80px; height: 80px; padding: 0;">
              <i class="bi bi-person-plus-fill" style="font-size: 30px;"></i>
            </span>
            <h4 class="fw-bold mb-1">Registrasi Pelanggan</h4>
            <p class="text-light opacity-75 small mb-0">Lengkapi formulir untuk mulai menyewa mobil impian Anda</p>
        </div>

        <div class="p-4 p-md-5">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Mohon perbaiki data berikut:</div>
                    <ul class="mb-0 ps-3 small">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/auth/register.php" method="POST">
                <?= csrf_input() ?>

                <div class="row g-3">
                    <div class="col-md-12">
                        <label for="nama_lengkap" class="form-label fw-semibold small text-secondary">Nama Lengkap (Sesuai KTP) *</label>
                        <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($nama_lengkap) ?>" required placeholder="Masukkan Nama">
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label fw-semibold small text-secondary">Alamat Email *</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required placeholder="Masukkan Email">
                    </div>

                    <div class="col-md-6">
                        <label for="username" class="form-label fw-semibold small text-secondary">Username *</label>
                        <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" required placeholder="Masukkan Username">
                    </div>

                    <div class="col-md-6">
                        <label for="no_telp" class="form-label fw-semibold small text-secondary">No. WhatsApp / HP *</label>
                        <input type="tel" class="form-control" id="no_telp" name="no_telp" value="<?= e($no_telp) ?>" required placeholder="Masukkan Nomer Telpon">
                    </div>

                    <div class="col-md-6">
                        <label for="no_ktp" class="form-label fw-semibold small text-secondary">No. KTP (NIK 16 Digit) *</label>
                        <input type="text" class="form-control" id="no_ktp" name="no_ktp" maxlength="16" value="<?= e($no_ktp) ?>" required placeholder="Masukkan Nomer KTP">
                    </div>

                    <div class="col-md-12">
                        <label for="alamat" class="form-label fw-semibold small text-secondary">Alamat Domisili</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="2" placeholder="Masukkan Alamat..."><?= e($alamat) ?></textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label fw-semibold small text-secondary">Kata Sandi (Min. 6 Karakter) *</label>
                        <div class="input-group">
                            <input type="password" class="form-control border-end-0" id="password" name="password" required placeholder="Masukkan Sandi" autocomplete="new-password">
                            <button class="btn btn-light border border-start-0 text-muted" type="button" onclick="togglePasswordVisibility('password', 'icon_pwd')" title="Lihat / Sembunyikan" tabindex="-1">
                                <i class="bi bi-eye" id="icon_pwd"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirm" class="form-label fw-semibold small text-secondary">Ulangi Kata Sandi *</label>
                        <div class="input-group">
                            <input type="password" class="form-control border-end-0" id="password_confirm" name="password_confirm" required placeholder="Masukkan Sandi" autocomplete="new-password">
                            <button class="btn btn-light border border-start-0 text-muted" type="button" onclick="togglePasswordVisibility('password_confirm', 'icon_pwd_confirm')" title="Lihat / Sembunyikan" tabindex="-1">
                                <i class="bi bi-eye" id="icon_pwd_confirm"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="form-check mt-3 mb-4">
                    <input class="form-check-input" type="checkbox" id="terms" required checked>
                    <label class="form-check-label small text-muted" for="terms">
                        Saya menyetujui <a href="<?= BASE_URL ?>/pages/tentang.php#syarat" target="_blank" class="text-primary text-decoration-none">Syarat & Ketentuan Sewa</a> yang berlaku di <?= e(get_setting('nama_rental')) ?>.
                    </label>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary py-2 fw-bold">
                        <i class="bi bi-person-check-fill me-2"></i> Buat Akun Sekarang
                    </button>
                </div>
            </form>

            <div class="text-center mt-4 pt-2 border-top">
                <p class="small text-muted mb-0">Sudah memiliki akun? <a href="<?= BASE_URL ?>/auth/login.php" class="fw-bold text-primary text-decoration-none">Masuk di sini</a></p>
            </div>
        </div>
    </div>
</div>

<script>
function togglePasswordVisibility(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (!input || !icon) return;

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
    input.focus();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
