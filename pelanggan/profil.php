<?php
/**
 * Halaman Edit Profil & Ubah Sandi Pelanggan
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

require_login();
cek_migrasi_kolom_users();
$user = current_user();

// AJAX check ketersediaan username
if (isset($_GET['check_username'])) {
    header('Content-Type: application/json');
    $uname = trim($_GET['check_username']);
    if (empty($uname)) {
        echo json_encode(['status' => 'empty', 'message' => 'Username tidak boleh kosong.']);
        exit;
    }
    if (strcasecmp($uname, $user['username']) === 0) {
        echo json_encode(['status' => 'current', 'message' => 'Ini adalah username Anda saat ini.']);
        exit;
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $uname)) {
        echo json_encode(['status' => 'invalid', 'message' => 'Username hanya boleh 3-30 karakter (huruf, angka, _).']);
        exit;
    }
    $stmtC = $pdo->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(?) AND id != ? LIMIT 1");
    $stmtC->execute([$uname, $user['id']]);
    if ($stmtC->fetch()) {
        echo json_encode(['status' => 'taken', 'message' => 'Username telah dipakai']);
    } else {
        echo json_encode(['status' => 'available', 'message' => 'Username tersedia!']);
    }
    exit;
}

// Logika batasan ubah username: maksimal 1x seminggu (7 hari)
$bisaUbahUsername = true;
$sisaHari = 0;
$tglBisaUbah = null;

if (!empty($user['tgl_ubah_username'])) {
    $waktuTerakhir = strtotime($user['tgl_ubah_username']);
    $waktuBisaUbah = $waktuTerakhir + (7 * 24 * 3600); // 7 hari
    if (time() < $waktuBisaUbah) {
        $bisaUbahUsername = false;
        $detikTersisa = $waktuBisaUbah - time();
        $sisaHari = max(1, ceil($detikTersisa / 86400));
        $tglBisaUbah = date('d/m/Y H:i', $waktuBisaUbah);
    }
}

$errors = [];
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $nama     = trim($_POST['nama_lengkap'] ?? '');
        $username = trim($_POST['username'] ?? $user['username']);
        $email    = trim($_POST['email'] ?? '');
        $telp     = trim($_POST['no_telp'] ?? '');
        $ktp      = trim($_POST['no_ktp'] ?? '');
        $alamat   = trim($_POST['alamat'] ?? '');

        if (empty($nama)) $errors[] = 'Nama lengkap wajib diisi.';
        if (empty($username)) $errors[] = 'Username wajib diisi.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Alamat email tidak valid.';
        if (empty($telp)) $errors[] = 'Nomor telepon/WA wajib diisi.';

        // Validasi perubahan username pelanggan
        $ubahUsername = false;
        if (strcasecmp($username, $user['username']) !== 0) {
            // 1. Cek apakah sudah lewat 7 hari (seminggu sekali)
            if (!$bisaUbahUsername) {
                $errors[] = 'Username hanya dapat diubah 1 kali setiap seminggu. Anda baru dapat mengubah username kembali pada tanggal <strong>' . $tglBisaUbah . '</strong> (' . $sisaHari . ' hari lagi).';
            } else {
                // 2. Format username
                if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
                    $errors[] = 'Username hanya boleh 3 hingga 30 karakter tanpa spasi (hanya huruf, angka, dan underscore).';
                } else {
                    // 3. Cek kesamaan username (jika ada kesamaan, muncul username telah dipakai)
                    $stmtCekUser = $pdo->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(?) AND id != ? LIMIT 1");
                    $stmtCekUser->execute([$username, $user['id']]);
                    if ($stmtCekUser->fetch()) {
                        $errors[] = 'Username telah dipakai. Silakan gunakan username lain.';
                    } else {
                        $ubahUsername = true;
                    }
                }
            }
        }

        // Cek jika email diganti apakah sudah dipakai akun lain
        if (empty($errors) && $email !== $user['email']) {
            $stmtCek = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmtCek->execute([$email, $user['id']]);
            if ($stmtCek->fetch()) {
                $errors[] = 'Email tersebut sudah digunakan oleh akun lain.';
            }
        }

        $avatar_filename = $user['foto_profil'];
        if (empty($errors) && !empty($_FILES['foto_profil']['name'])) {
            $uploadAvatar = upload_file($_FILES['foto_profil'], 'profiles', ['image/jpeg', 'image/png', 'image/webp'], 2097152);
            if ($uploadAvatar['success']) {
                $avatar_filename = $uploadAvatar['filename'];
            } else {
                $errors[] = $uploadAvatar['error'];
            }
        }

        $ktp_filename = $user['foto_ktp'];
        if (empty($errors) && !empty($_FILES['foto_ktp']['name'])) {
            $uploadKtp = upload_file($_FILES['foto_ktp'], 'documents', ['image/jpeg', 'image/png', 'image/webp'], 2097152);
            if ($uploadKtp['success']) {
                $ktp_filename = $uploadKtp['filename'];
            } else {
                $errors[] = $uploadKtp['error'];
            }
        }

        if (empty($errors)) {
            if ($ubahUsername) {
                $stmtUp = $pdo->prepare("
                    UPDATE users SET
                        nama_lengkap = ?,
                        username = ?,
                        tgl_ubah_username = NOW(),
                        email = ?,
                        no_telp = ?,
                        no_ktp = ?,
                        alamat = ?,
                        foto_profil = ?,
                        foto_ktp = ?
                    WHERE id = ?
                ");
                $stmtUp->execute([$nama, $username, $email, $telp, $ktp, $alamat, $avatar_filename, $ktp_filename, $user['id']]);
                $_SESSION['user_username'] = $username;
            } else {
                $stmtUp = $pdo->prepare("
                    UPDATE users SET
                        nama_lengkap = ?,
                        email = ?,
                        no_telp = ?,
                        no_ktp = ?,
                        alamat = ?,
                        foto_profil = ?,
                        foto_ktp = ?
                    WHERE id = ?
                ");
                $stmtUp->execute([$nama, $email, $telp, $ktp, $alamat, $avatar_filename, $ktp_filename, $user['id']]);
            }

            $_SESSION['user_nama'] = $nama;
            $_SESSION['user_email'] = $email;

            set_flash('success', $ubahUsername ? 'Profil dan username Anda berhasil diperbarui! Anda dapat mengubah username kembali setelah 1 minggu.' : 'Profil Anda berhasil diperbarui!');
            header('Location: ' . BASE_URL . '/pelanggan/profil.php');
            exit;
        }
    } elseif ($action === 'change_password') {
        $old_pass = $_POST['old_password'] ?? '';
        $new_pass = $_POST['new_password'] ?? '';
        $confirm_pass = $_POST['confirm_password'] ?? '';

        if (!password_verify($old_pass, $user['password'])) {
            $errors[] = 'Kata sandi saat ini (lama) tidak sesuai.';
        } elseif (strlen($new_pass) < 6) {
            $errors[] = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($new_pass !== $confirm_pass) {
            $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
        } else {
            $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
            $stmtPass = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmtPass->execute([$hashed, $user['id']]);

            set_flash('success', 'Kata sandi berhasil diubah! Gunakan sandi baru saat login berikutnya.');
            header('Location: ' . BASE_URL . '/pelanggan/profil.php');
            exit;
        }
    }
}

$page_title = 'Pengaturan Profil Akun';
include __DIR__ . '/../includes/header.php';
?>

<div class="bg-primary text-white py-4 mb-4">
    <div class="container">
        <h2 class="fw-extrabold mb-1">Pengaturan Profil & Keamanan</h2>
        <p class="text-light opacity-75 small mb-0">Perbarui data diri, nomor kontak, foto identitas, dan kata sandi Anda</p>
    </div>
</div>

<div class="container mb-5">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger shadow-sm mb-4" role="alert">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Mohon perhatikan:</div>
            <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- FORM BIODATA & IDENTITAS -->
        <div class="col-lg-8">
            <div class="card border shadow-sm rounded-4 p-4 p-md-5 bg-white mb-4">
                <h4 class="fw-bold text-dark mb-4"><i class="bi bi-person-gear text-primary me-2"></i>Informasi Data Diri</h4>

                <form action="<?= BASE_URL ?>/pelanggan/profil.php" method="POST" enctype="multipart/form-data">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div class="row g-3">
                        <div class="col-md-12 text-center mb-3">
                            <img src="<?= get_user_avatar($user['foto_profil'] ?? null) ?>" id="avatar_preview" alt="Avatar" class="rounded-circle border border-3 border-light shadow-sm" width="100" height="100" style="object-fit: cover;">
                            <div class="mt-2">
                                <label for="foto_profil" class="btn btn-outline-primary btn-sm px-3">
                                    <i class="bi bi-camera me-1"></i> Ganti Foto Profil
                                </label>
                                <input type="file" id="foto_profil" name="foto_profil" class="d-none input-file-preview" data-preview-target="avatar_preview" accept="image/*">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="nama_lengkap" class="form-label small fw-semibold text-secondary">Nama Lengkap</label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($user['nama_lengkap']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="username" class="form-label small fw-semibold text-secondary mb-0">Username</label>
                                <?php if ($bisaUbahUsername): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill fs-8">
                                        <i class="bi bi-unlock-fill me-1"></i>Bisa Diubah
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill fs-8" title="Dapat diubah kembali pada <?= $tglBisaUbah ?>">
                                        <i class="bi bi-lock-fill me-1"></i>Terkunci (<?= $sisaHari ?> hari lagi)
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted">@</span>
                                <input type="text" 
                                       class="form-control <?= !$bisaUbahUsername ? 'bg-light text-muted' : '' ?>" 
                                       id="username" 
                                       name="username" 
                                       value="<?= e($user['username']) ?>" 
                                       <?= !$bisaUbahUsername ? 'readonly' : 'required' ?>
                                       pattern="[a-zA-Z0-9_]{3,30}"
                                       placeholder="username_baru"
                                       autocomplete="off">
                            </div>
                            <div id="username_feedback" class="small mt-1"></div>
                            <?php if ($bisaUbahUsername): ?>
                                <small class="text-muted d-block mt-1">
                                    <i class="bi bi-info-circle me-1"></i>Dapat diubah seminggu sekali (7 hari). Hanya huruf, angka, dan underscore (_).
                                </small>
                            <?php else: ?>
                                <small class="text-warning-emphasis d-block mt-1">
                                    <i class="bi bi-clock-history me-1"></i>Username baru saja diubah. Anda baru dapat mengubahnya kembali pada <strong><?= $tglBisaUbah ?></strong>.
                                </small>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label small fw-semibold text-secondary">Alamat Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($user['email']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="no_telp" class="form-label small fw-semibold text-secondary">No. WhatsApp / HP</label>
                            <input type="tel" class="form-control" id="no_telp" name="no_telp" value="<?= e($user['no_telp']) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="no_ktp" class="form-label small fw-semibold text-secondary">Nomor KTP (NIK)</label>
                            <input type="text" class="form-control" id="no_ktp" name="no_ktp" value="<?= e($user['no_ktp'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label for="foto_ktp" class="form-label small fw-semibold text-secondary">Foto KTP (Untuk Syarat Lepas Kunci)</label>
                            <input type="file" class="form-control" id="foto_ktp" name="foto_ktp" accept="image/*">
                        </div>

                        <div class="col-md-12">
                            <label for="alamat" class="form-label small fw-semibold text-secondary">Alamat Lengkap Domisili</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="3"><?= e($user['alamat'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary py-2 fw-bold">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- FORM UBAH KATA SANDI -->
        <div class="col-lg-4">
            <div class="card border shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold text-dark mb-3"><i class="bi bi-shield-lock text-primary me-2"></i>Ubah Kata Sandi</h5>

                <form action="<?= BASE_URL ?>/pelanggan/profil.php" method="POST">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="change_password">

                    <div class="mb-3">
                        <label for="old_password" class="form-label small fw-semibold text-secondary">Kata Sandi Saat Ini</label>
                        <div class="input-group">
                            <input type="password" class="form-control border-end-0" id="old_password" name="old_password" required placeholder="Masukkan Kata Sandi">
                            <button class="btn btn-light border border-start-0 text-muted" type="button" onclick="togglePasswordVisibility('old_password', 'icon_old_pwd')" title="Lihat / Sembunyikan" tabindex="-1">
                                <i class="bi bi-eye" id="icon_old_pwd"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label small fw-semibold text-secondary">Kata Sandi Baru</label>
                        <div class="input-group">
                            <input type="password" class="form-control border-end-0" id="new_password" name="new_password" required placeholder="Min. 6 karakter">
                            <button class="btn btn-light border border-start-0 text-muted" type="button" onclick="togglePasswordVisibility('new_password', 'icon_new_pwd')" title="Lihat / Sembunyikan" tabindex="-1">
                                <i class="bi bi-eye" id="icon_new_pwd"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label small fw-semibold text-secondary">Ulangi Sandi Baru</label>
                        <div class="input-group">
                            <input type="password" class="form-control border-end-0" id="confirm_password" name="confirm_password" required placeholder="Ulangi sandi baru">
                            <button class="btn btn-light border border-start-0 text-muted" type="button" onclick="togglePasswordVisibility('confirm_password', 'icon_confirm_pwd')" title="Lihat / Sembunyikan" tabindex="-1">
                                <i class="bi bi-eye" id="icon_confirm_pwd"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-warning text-dark py-2 fw-bold">
                            <i class="bi bi-key-fill me-1"></i> Perbarui Kata Sandi
                        </button>
                    </div>
                </form>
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

<?php if ($bisaUbahUsername): ?>
document.addEventListener('DOMContentLoaded', function() {
    const usernameInput = document.getElementById('username');
    const feedbackEl = document.getElementById('username_feedback');
    const currentUsername = <?= json_encode($user['username']) ?>;
    let timer = null;

    if (usernameInput && feedbackEl) {
        usernameInput.addEventListener('input', function() {
            clearTimeout(timer);
            const val = this.value.trim();

            if (!val) {
                feedbackEl.innerHTML = '';
                usernameInput.classList.remove('is-valid', 'is-invalid');
                return;
            }

            if (val.toLowerCase() === currentUsername.toLowerCase()) {
                feedbackEl.innerHTML = '<span class="text-muted"><i class="bi bi-info-circle me-1"></i>Ini adalah username Anda saat ini.</span>';
                usernameInput.classList.remove('is-valid', 'is-invalid');
                return;
            }

            if (!/^[a-zA-Z0-9_]{3,30}$/.test(val)) {
                feedbackEl.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>Username harus 3-30 karakter (huruf, angka, dan underscore).</span>';
                usernameInput.classList.add('is-invalid');
                usernameInput.classList.remove('is-valid');
                return;
            }

            feedbackEl.innerHTML = '<span class="text-secondary"><i class="bi bi-hourglass-split me-1"></i>Memeriksa...</span>';

            timer = setTimeout(function() {
                fetch('<?= BASE_URL ?>/pelanggan/profil.php?check_username=' + encodeURIComponent(val))
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'available') {
                            feedbackEl.innerHTML = '<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>' + data.message + '</span>';
                            usernameInput.classList.add('is-valid');
                            usernameInput.classList.remove('is-invalid');
                        } else if (data.status === 'taken') {
                            feedbackEl.innerHTML = '<span class="text-danger fw-semibold"><i class="bi bi-x-circle-fill me-1"></i>' + data.message + '</span>';
                            usernameInput.classList.add('is-invalid');
                            usernameInput.classList.remove('is-valid');
                        } else {
                            feedbackEl.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>' + data.message + '</span>';
                            usernameInput.classList.add('is-invalid');
                            usernameInput.classList.remove('is-valid');
                        }
                    })
                    .catch(() => {
                        feedbackEl.innerHTML = '';
                    });
            }, 300);
        });
    }
});
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

