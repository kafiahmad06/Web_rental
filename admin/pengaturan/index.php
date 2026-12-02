<?php
/**
 * Admin - Pengaturan Rental & Akun Administrator
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$admin = current_user();
$settings = get_setting();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_rental') {
        $nama_rental  = trim($_POST['nama_rental'] ?? '');
        $slogan       = trim($_POST['slogan'] ?? '');
        $deskripsi    = trim($_POST['deskripsi'] ?? '');
        $alamat       = trim($_POST['alamat'] ?? '');
        $no_telp      = trim($_POST['no_telp'] ?? '');
        $no_wa        = trim($_POST['no_wa'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $rekening     = trim($_POST['rekening_bank'] ?? '');
        $ewallet      = trim($_POST['info_ewallet'] ?? '');
        $biaya_sopir  = (float)($_POST['biaya_sopir_default'] ?? 150000);
        $syarat       = trim($_POST['syarat_ketentuan'] ?? '');
        $api_key_ai   = trim($_POST['api_key_ai'] ?? '');

        if (empty($nama_rental)) $errors[] = 'Nama rental mobil wajib diisi.';
        if (empty($no_wa)) $errors[] = 'Nomor WhatsApp resmi wajib diisi.';

        if (empty($errors)) {
            try {
                cek_migrasi_kolom_ai();
                $stmtUp = $pdo->prepare("
                    UPDATE pengaturan SET
                        nama_rental = ?,
                        slogan = ?,
                        deskripsi = ?,
                        alamat = ?,
                        no_telp = ?,
                        no_wa = ?,
                        email = ?,
                        rekening_bank = ?,
                        info_ewallet = ?,
                        biaya_sopir_default = ?,
                        syarat_ketentuan = ?,
                        api_key_ai = ?
                    WHERE id = 1
                ");
                $stmtUp->execute([
                    $nama_rental, $slogan, $deskripsi, $alamat, $no_telp,
                    $no_wa, $email, $rekening, $ewallet, $biaya_sopir, $syarat, $api_key_ai
                ]);

                set_flash('success', 'Pengaturan informasi rental berhasil disimpan!');
                header('Location: ' . BASE_URL . '/admin/pengaturan/index.php');
                exit;
            } catch (PDOException $e) {
                $errors[] = 'Gagal menyimpan pengaturan: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'update_admin_account') {
        $nama_admin = trim($_POST['nama_lengkap'] ?? '');
        $username   = trim($_POST['username'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $telp       = trim($_POST['no_telp'] ?? '');
        $old_pass   = $_POST['old_password'] ?? '';
        $new_pass   = $_POST['new_password'] ?? '';
        $conf_pass  = $_POST['confirm_password'] ?? '';

        if (empty($nama_admin)) $errors[] = 'Nama administrator wajib diisi.';
        if (empty($username)) $errors[] = 'Username admin wajib diisi.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email admin tidak valid.';

        // Cek jika username/email baru tabrakan dengan user lain
        $stmtCek = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmtCek->execute([$username, $email, $admin['id']]);
        if ($stmtCek->fetch()) {
            $errors[] = 'Username atau email tersebut sudah digunakan akun lain.';
        }

        // Cek ganti password
        $updatePassword = false;
        if (!empty($new_pass)) {
            if (!password_verify($old_pass, $admin['password'])) {
                $errors[] = 'Kata sandi lama salah.';
            } elseif (strlen($new_pass) < 6) {
                $errors[] = 'Kata sandi baru minimal 6 karakter.';
            } elseif ($new_pass !== $conf_pass) {
                $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
            } else {
                $updatePassword = true;
            }
        }

        if (empty($errors)) {
            try {
                if ($updatePassword) {
                    $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
                    $stmtAdmin = $pdo->prepare("UPDATE users SET nama_lengkap = ?, username = ?, email = ?, no_telp = ?, password = ? WHERE id = ?");
                    $stmtAdmin->execute([$nama_admin, $username, $email, $telp, $hashed, $admin['id']]);
                } else {
                    $stmtAdmin = $pdo->prepare("UPDATE users SET nama_lengkap = ?, username = ?, email = ?, no_telp = ? WHERE id = ?");
                    $stmtAdmin->execute([$nama_admin, $username, $email, $telp, $admin['id']]);
                }

                $_SESSION['user_nama'] = $nama_admin;
                $_SESSION['user_email'] = $email;

                set_flash('success', 'Akun administrator berhasil diperbarui!');
                header('Location: ' . BASE_URL . '/admin/pengaturan/index.php');
                exit;
            } catch (PDOException $e) {
                $errors[] = 'Gagal memperbarui akun: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Pengaturan Website & Akun Admin';
include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Pengaturan Sistem & Rental</h3>
        <p class="text-secondary small mb-0">Kelola informasi kontak bisnis, nomor rekening pembayaran, dan akun kredensial administrator.</p>
    </div>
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

<div class="row g-4">
    <!-- FORM INFORMASI RENTAL BISNIS -->
    <div class="col-lg-7">
        <div class="admin-card p-4 mb-4">
            <h5 class="fw-bold text-dark mb-4 border-bottom pb-2"><i class="bi bi-building text-primary me-2"></i>Informasi Usaha Rental</h5>

            <form action="<?= BASE_URL ?>/admin/pengaturan/index.php" method="POST">
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="update_rental">

                <div class="row g-3">
                    <div class="col-md-7">
                        <label for="nama_rental" class="form-label small fw-semibold text-secondary">Nama Rental Mobil *</label>
                        <input type="text" class="form-control" id="nama_rental" name="nama_rental" value="<?= e($settings['nama_rental']) ?>" required>
                    </div>

                    <div class="col-md-5">
                        <label for="biaya_sopir_default" class="form-label small fw-semibold text-secondary">Biaya Sopir Standar / Hari (Rp)</label>
                        <input type="number" class="form-control" id="biaya_sopir_default" name="biaya_sopir_default" value="<?= e($settings['biaya_sopir_default']) ?>" min="0" step="5000">
                    </div>

                    <div class="col-md-12">
                        <label for="slogan" class="form-label small fw-semibold text-secondary">Slogan Perusahaan</label>
                        <input type="text" class="form-control" id="slogan" name="slogan" value="<?= e($settings['slogan']) ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="no_wa" class="form-label small fw-semibold text-secondary">Nomor WhatsApp Resmi *</label>
                        <input type="tel" class="form-control" id="no_wa" name="no_wa" value="<?= e($settings['no_wa']) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="no_telp" class="form-label small fw-semibold text-secondary">Telepon Kantor</label>
                        <input type="tel" class="form-control" id="no_telp" name="no_telp" value="<?= e($settings['no_telp']) ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="email" class="form-label small fw-semibold text-secondary">Email Resmi</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= e($settings['email']) ?>">
                    </div>

                    <div class="col-md-12">
                        <label for="alamat" class="form-label small fw-semibold text-secondary">Alamat Lengkap Kantor Rental</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="2"><?= e($settings['alamat']) ?></textarea>
                    </div>

                    <div class="col-md-12">
                        <label for="rekening_bank" class="form-label small fw-semibold text-secondary">Daftar Rekening Bank Pembayaran (Satu per baris)</label>
                        <textarea class="form-control font-monospace small" id="rekening_bank" name="rekening_bank" rows="3"><?= e($settings['rekening_bank']) ?></textarea>
                    </div>

                    <div class="col-md-12">
                        <label for="info_ewallet" class="form-label small fw-semibold text-secondary">Informasi Akun E-Wallet (GoPay, OVO, Dana)</label>
                        <textarea class="form-control font-monospace small" id="info_ewallet" name="info_ewallet" rows="2"><?= e($settings['info_ewallet']) ?></textarea>
                    </div>

                    <div class="col-md-12">
                        <label for="deskripsi" class="form-label small fw-semibold text-secondary">Deskripsi Singkat Tentang Kami</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"><?= e($settings['deskripsi']) ?></textarea>
                    </div>

                    <div class="col-md-12">
                        <label for="syarat_ketentuan" class="form-label small fw-semibold text-secondary">Syarat & Ketentuan Sewa</label>
                        <textarea class="form-control small" id="syarat_ketentuan" name="syarat_ketentuan" rows="4"><?= e($settings['syarat_ketentuan']) ?></textarea>
                    </div>

                    <div class="col-md-12">
                        <label for="api_key_ai" class="form-label small fw-semibold text-secondary">
                            <i class="bi bi-robot text-primary me-1"></i> Google Gemini API Key untuk Chatbot AI (Opsional)
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="bi bi-key-fill"></i></span>
                            <input type="password" class="form-control font-monospace small" id="api_key_ai" name="api_key_ai" value="<?= e($settings['api_key_ai'] ?? '') ?>" placeholder="AIzaSy...">
                            <button class="btn btn-outline-secondary" type="button" onclick="toggleApiKeyVisibility()" title="Lihat/Sembunyikan API Key">
                                <i class="bi bi-eye" id="toggleApiKeyIcon"></i>
                            </button>
                        </div>
                        <div class="form-text fs-9 text-muted mt-1">
                            Masukkan API Key dari <a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-decoration-none">Google AI Studio</a> jika ingin chatbot menggunakan model Gemini 1.5 Flash. Jika dikosongkan, chatbot tetap aktif otomatis menggunakan engine cerdas internal rental.
                        </div>
                    </div>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-primary py-2 fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan Informasi Rental
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- FORM AKUN ADMINISTRATOR -->
    <div class="col-lg-5">
        <div class="admin-card p-4">
            <h5 class="fw-bold text-dark mb-4 border-bottom pb-2"><i class="bi bi-person-lock text-primary me-2"></i>Kredensial Admin</h5>

            <form action="<?= BASE_URL ?>/admin/pengaturan/index.php" method="POST">
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="update_admin_account">

                <div class="mb-3">
                    <label for="nama_lengkap" class="form-label small fw-semibold text-secondary">Nama Lengkap Admin *</label>
                    <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($admin['nama_lengkap']) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label small fw-semibold text-secondary">Username Login *</label>
                    <input type="text" class="form-control" id="username" name="username" value="<?= e($admin['username']) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="email_admin" class="form-label small fw-semibold text-secondary">Alamat Email *</label>
                    <input type="email" class="form-control" id="email_admin" name="email" value="<?= e($admin['email']) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="no_telp_admin" class="form-label small fw-semibold text-secondary">Nomor WhatsApp Admin *</label>
                    <input type="tel" class="form-control" id="no_telp_admin" name="no_telp" value="<?= e($admin['no_telp']) ?>" required>
                </div>

                <hr class="my-4">
                <h6 class="fw-bold text-dark small mb-3">Ganti Kata Sandi Admin (Opsional)</h6>

                <div class="mb-3">
                    <label for="old_password" class="form-label small fw-semibold text-secondary">Kata Sandi Saat Ini</label>
                    <input type="password" class="form-control" id="old_password" name="old_password" placeholder="Wajib jika ganti sandi">
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label small fw-semibold text-secondary">Kata Sandi Baru</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Min. 6 karakter">
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label small fw-semibold text-secondary">Ulangi Sandi Baru</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Ulangi sandi baru">
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-warning text-dark py-2 fw-bold">
                        <i class="bi bi-shield-check me-1"></i> Perbarui Kredensial Admin
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleApiKeyVisibility() {
    const input = document.getElementById('api_key_ai');
    const icon = document.getElementById('toggleApiKeyIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>

