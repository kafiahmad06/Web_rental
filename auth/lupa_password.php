<?php
/**
 * Halaman Lupa Password
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

$message = '';
$error = '';
$step = 1;
$user_id_reset = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'verify_account') {
        $identifier = trim($_POST['identifier'] ?? '');
        $no_telp    = trim($_POST['no_telp'] ?? '');

        if (empty($identifier) || empty($no_telp)) {
            $error = 'Silakan masukkan username/email dan nomor WhatsApp Anda.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = :id1 OR email = :id2) AND no_telp = :telp LIMIT 1");
            $stmt->execute([':id1' => $identifier, ':id2' => $identifier, ':telp' => $no_telp]);
            $user = $stmt->fetch();

            if ($user) {
                $step = 2;
                $user_id_reset = $user['id'];
                $message = 'Akun terverifikasi! Silakan masukkan kata sandi baru Anda.';
            } else {
                $error = 'Data akun tidak cocok dengan nomor WhatsApp yang terdaftar.';
            }
        }
    } elseif ($action === 'reset_password') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $new_pass = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';

        if (strlen($new_pass) < 6) {
            $step = 2;
            $user_id_reset = $uid;
            $error = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($new_pass !== $confirm_pass) {
            $step = 2;
            $user_id_reset = $uid;
            $error = 'Konfirmasi kata sandi tidak cocok.';
        } else {
            $newHashed = password_hash($new_pass, PASSWORD_BCRYPT);
            $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updateStmt->execute([$newHashed, $uid]);

            set_flash('success', 'Kata sandi berhasil diperbarui! Silakan masuk dengan sandi baru Anda.');
            header('Location: ' . BASE_URL . '/auth/login.php');
            exit;
        }
    }
}

$page_title = 'Atur Ulang Kata Sandi';
include __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary rounded-circle text-white mb-3 shadow" style="width: 80px; height: 80px; padding: 0;">
                <i class="bi bi-shield-lock fs-3"></i>
            </span>
            <h4 class="fw-bold mb-1">Lupa Kata Sandi</h4>
            <p class="text-light opacity-75 small mb-0">Verifikasi identitas akun untuk mengatur ulang kata sandi</p>
        </div>

        <div class="p-4 p-md-5">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($message)): ?>
                <div class="alert alert-success d-flex align-items-center mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                    <div><?= e($message) ?></div>
                </div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
                <form action="<?= BASE_URL ?>/auth/lupa_password.php" method="POST">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="verify_account">

                    <div class="mb-3">
                        <label for="identifier" class="form-label fw-semibold small text-secondary">Username atau Email Terdaftar</label>
                        <input type="text" class="form-control" id="identifier" name="identifier" required placeholder="Masukkan Email">
                    </div>

                    <div class="mb-4">
                        <label for="no_telp" class="form-label fw-semibold small text-secondary">Nomor WhatsApp Terdaftar</label>
                        <input type="tel" class="form-control" id="no_telp" name="no_telp" required placeholder="Masukkan Nomor">
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary py-2 fw-bold">
                            <i class="bi bi-search me-2"></i> Verifikasi Akun Saya
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <form action="<?= BASE_URL ?>/auth/lupa_password.php" method="POST">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" value="<?= e($user_id_reset) ?>">

                    <div class="mb-3">
                        <label for="new_password" class="form-label fw-semibold small text-secondary">Kata Sandi Baru</label>
                        <div class="input-group">
                            <input type="password" class="form-control border-end-0" id="new_password" name="new_password" required placeholder="Minimal 6 karakter" autocomplete="new-password">
                            <button class="btn btn-light border border-start-0 text-muted" type="button" onclick="togglePasswordVisibility('new_password', 'icon_new_pwd')" title="Lihat / Sembunyikan" tabindex="-1">
                                <i class="bi bi-eye" id="icon_new_pwd"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label fw-semibold small text-secondary">Ulangi Kata Sandi Baru</label>
                        <div class="input-group">
                            <input type="password" class="form-control border-end-0" id="confirm_password" name="confirm_password" required placeholder="Ulangi sandi baru" autocomplete="new-password">
                            <button class="btn btn-light border border-start-0 text-muted" type="button" onclick="togglePasswordVisibility('confirm_password', 'icon_confirm_pwd')" title="Lihat / Sembunyikan" tabindex="-1">
                                <i class="bi bi-eye" id="icon_confirm_pwd"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-success py-2 fw-bold">
                            <i class="bi bi-check-lg me-2"></i> Simpan Kata Sandi Baru
                        </button>
                    </div>
                </form>
            <?php endif; ?>

            <div class="text-center mt-4 pt-2 border-top">
                <a href="<?= BASE_URL ?>/auth/login.php" class="small text-primary text-decoration-none fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Halaman Masuk
                </a>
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
