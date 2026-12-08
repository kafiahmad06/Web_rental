<?php
/**
 * Halaman Login Pelanggan & Admin
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

// Jika sudah login, langsung arahkan ke beranda atau dashboard admin
if (is_logged_in()) {
    if (is_admin()) {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . '/index.php');
    }
    exit;
}

$redirect = $_GET['redirect'] ?? '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';
    $redirect   = $_POST['redirect'] ?? '';

    if (empty($identifier) || empty($password)) {
        $error = 'Silakan isi username/email dan kata sandi Anda.';
    } else {
        try {
            // Cari berdasarkan username ATAU email
            $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = :id1 OR email = :id2) LIMIT 1");
            $stmt->execute([':id1' => $identifier, ':id2' => $identifier]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] !== 'aktif') {
                    $error = 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin rental.';
                } else {
                    // Login Berhasil - Set Session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_nama'] = $user['nama_lengkap'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['last_activity'] = time();

                    // Cek apakah ini login awal (pertama kali) atau sudah pernah login
                    cek_migrasi_kolom_users();
                    $loginCount = (int)($user['login_count'] ?? 0);
                    $hasLoggedInBefore = !empty($user['last_login']) || $loginCount > 0;

                    // Jika baru pertama kali di DB, cek apakah user sudah pernah bertransaksi
                    if (!$hasLoggedInBefore) {
                        $stmtCekPesan = $pdo->prepare("SELECT COUNT(*) FROM pemesanan WHERE id_user = ?");
                        $stmtCekPesan->execute([$user['id']]);
                        if ((int)$stmtCekPesan->fetchColumn() > 0) {
                            $hasLoggedInBefore = true;
                        }
                    }

                    if ($hasLoggedInBefore) {
                        $pesanAlert = 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!';
                    } else {
                        $pesanAlert = 'Selamat datang, ' . $user['nama_lengkap'] . '!';
                    }

                    // Perbarui data last_login dan login_count di tabel users
                    try {
                        $pdo->prepare("UPDATE users SET last_login = NOW(), login_count = login_count + 1 WHERE id = ?")->execute([$user['id']]);
                    } catch (Exception $e) {}

                    // Simpan pesan alert login di session agar muncul saat halaman tujuan selesai dirender
                    $_SESSION['login_alert'] = $pesanAlert;

                    // Redirect sesuai peran (Role)
                    if ($user['role'] === 'admin') {
                        header('Location: ' . BASE_URL . '/admin/dashboard.php');
                    } else {
                        $redirectUrl = BASE_URL . '/index.php';
                        if (!empty($redirect) && strpos($redirect, 'http') === false) {
                            $redirectUrl = BASE_URL . '/' . ltrim($redirect, '/');
                        }
                        header('Location: ' . $redirectUrl);
                    }
                    exit;
                }
            } else {
                $error = 'Username/email atau kata sandi yang Anda masukkan salah.';
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}

$page_title = 'Masuk ke Akun';
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary rounded-circle text-white mb-3 shadow" style="width: 80px; height: 80px; padding: 0;">
                <i class="bi bi-person-fill-lock fs-3"></i>
            </span>
            <h4 class="fw-bold mb-1">Masuk ke Akun</h4>
            <p class="text-light opacity-75 small mb-0">Kelola pemesanan mobil dan nikmati kemudahan rental</p>
        </div>

        <div class="p-4 p-md-5">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/auth/login.php" method="POST">
                <?= csrf_input() ?>
                <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

                <div class="mb-3">
                    <label for="identifier" class="form-label fw-semibold small text-secondary">Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control border-start-0" id="identifier" name="identifier" placeholder="Masukkan Email" required autofocus value="<?= isset($_POST['identifier']) ? e($_POST['identifier']) : '' ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="password" class="form-label fw-semibold small text-secondary">Kata Sandi</label>
                        <a href="<?= BASE_URL ?>/auth/lupa_password.php" class="text-decoration-none small text-primary">Lupa Sandi?</a>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-key"></i></span>
                        <input type="password" class="form-control border-start-0 border-end-0" id="password" name="password" placeholder="Masukkan Sandi" required autocomplete="current-password">
                        <button class="btn btn-light border border-start-0 text-muted" type="button" id="togglePasswordBtn" title="Lihat / Sembunyikan Kata Sandi" tabindex="-1">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-primary py-2 fw-bold">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Masuk Sekarang
                    </button>
                </div>
            </form>

            <!-- Card Bantuan Testing Cepat -->
            <!-- <div class="mt-4 p-3 bg-light rounded-3 border">
                <div class="d-flex align-items-center gap-1 mb-2">
                    <i class="bi bi-lightning-charge-fill text-warning"></i>
                    <small class="fw-bold text-dark">Akun Demo Pengujian Cepat:</small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-dark btn-sm fs-8" onclick="fillLogin('admin', 'admin123')">
                        <i class="bi bi-shield-check me-1"></i> Admin (admin / admin123)
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm fs-8" onclick="fillLogin('budi', 'user123')">
                        <i class="bi bi-person me-1"></i> Pelanggan (budi / user123)
                    </button>
                </div>
            </div> -->

            <div class="text-center mt-4 pt-2 border-top">
                <p class="small text-muted mb-0">Belum memiliki akun? <a href="<?= BASE_URL ?>/auth/register.php" class="fw-bold text-primary text-decoration-none">Daftar Akun Baru</a></p>
            </div>
        </div>
    </div>
</div>

<script>
function fillLogin(user, pass) {
    document.getElementById('identifier').value = user;
    document.getElementById('password').value = pass;
}

// Toggle Visibility Kata Sandi
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('togglePasswordIcon');

    if (toggleBtn && passwordInput && toggleIcon) {
        toggleBtn.addEventListener('click', function() {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
                toggleBtn.setAttribute('title', 'Sembunyikan Kata Sandi');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
                toggleBtn.setAttribute('title', 'Lihat Kata Sandi');
            }
            passwordInput.focus();
        });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
