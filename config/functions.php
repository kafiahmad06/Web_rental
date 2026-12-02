<?php
/**
 * Kumpulan Fungsi Pembantu (Helper Functions)
 */

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/database.php';

/**
 * Mengambil data pengaturan website dari database
 */
function get_setting($field = null) {
    global $pdo;
    static $settings = null;
    if ($settings === null) {
        try {
            cek_migrasi_kolom_ai();
            $stmt = $pdo->query("SELECT * FROM pengaturan WHERE id = 1 LIMIT 1");
            $settings = $stmt->fetch();
            if (!$settings) {
                $settings = [
                    'nama_rental' => 'Autoria Rental Car',
                    'slogan' => 'Solusi Sewa Mobil Aman & Nyaman',
                    'deskripsi' => 'Layanan sewa mobil profesional dengan harga bersahabat.',
                    'alamat' => 'Jl. Sudirman No. 88, Jakarta Selatan',
                    'no_telp' => '021-5558899',
                    'no_wa' => '081234567890',
                    'email' => 'info@autoriarental.com',
                    'biaya_sopir_default' => 150000,
                    'rekening_bank' => 'Bank BCA: 8830192831 a/n PT Autoria Rental',
                    'info_ewallet' => 'GoPay / OVO: 081234567890'
                ];
            }
        } catch (Exception $e) {
            $settings = [];
        }
    }

    if ($field !== null) {
        return $settings[$field] ?? '';
    }
    return $settings;
}

/**
 * Mencegah XSS (Cross Site Scripting)
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka ke format mata uang Rupiah
 */
function format_rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/**
 * Format tanggal Indonesia (Contoh: 5 November 2026)
 */
function format_tanggal($tanggal, $dengan_waktu = false) {
    if (empty($tanggal) || $tanggal === '0000-00-00' || $tanggal === '0000-00-00 00:00:00') {
        return '-';
    }

    $bulan_indo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $timestamp = strtotime($tanggal);
    $hari = date('d', $timestamp);
    $bulan = $bulan_indo[(int)date('m', $timestamp)];
    $tahun = date('Y', $timestamp);

    $hasil = "{$hari} {$bulan} {$tahun}";
    if ($dengan_waktu) {
        $hasil .= ' ' . date('H:i', $timestamp) . ' WIB';
    }
    return $hasil;
}

/**
 * Menghitung selisih hari antara dua tanggal (Minimal 1 hari)
 */
function hitung_hari($tgl_mulai, $tgl_selesai) {
    $mulai = new DateTime($tgl_mulai);
    $selesai = new DateTime($tgl_selesai);
    $diff = $mulai->diff($selesai);
    $hari = (int)$diff->format("%r%a");
    // Jika tanggal sama, dihitung 1 hari sewa
    return max(1, $hari);
}

/**
 * Auto-migration: Pastikan kolom pembatalan dan denda ada di tabel pemesanan
 */
function cek_migrasi_kolom_pembatalan() {
    global $pdo;
    static $sudah_cek = false;
    if ($sudah_cek) return;
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM pemesanan LIKE 'alasan_pembatalan'");
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE pemesanan ADD COLUMN alasan_pembatalan TEXT NULL AFTER catatan_admin");
            $pdo->exec("ALTER TABLE pemesanan ADD COLUMN denda_pembatalan DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER alasan_pembatalan");
            $pdo->exec("ALTER TABLE pemesanan ADD COLUMN tgl_pembatalan DATETIME NULL AFTER denda_pembatalan");
        }
        $stmtNotif = $pdo->query("SHOW COLUMNS FROM pemesanan LIKE 'notif_batal_admin'");
        if (!$stmtNotif->fetch()) {
            $pdo->exec("ALTER TABLE pemesanan ADD COLUMN notif_batal_admin TINYINT(1) NOT NULL DEFAULT 0 AFTER tgl_pembatalan");
        }

        // Sinkronisasi otomatis: jika pesanan dibatalkan, pembayaran otomatis diset menjadi 'ditolak' (tidak disetujui)
        $pdo->exec("
            UPDATE pembayaran pb
            JOIN pemesanan p ON pb.id_pemesanan = p.id
            SET pb.status = 'ditolak'
            WHERE p.status = 'dibatalkan' AND pb.status != 'ditolak'
        ");
    } catch (Throwable $t) {
        // Abaikan jika database belum siap
    }
    $sudah_cek = true;
}

/**
 * Auto-migration: Pastikan kolom last_login dan login_count ada di tabel users
 */
function cek_migrasi_kolom_users() {
    global $pdo;
    static $sudah_cek_users = false;
    if ($sudah_cek_users) return;
    try {
        $stmtL = $pdo->query("SHOW COLUMNS FROM users LIKE 'last_login'");
        if (!$stmtL->fetch()) {
            $pdo->exec("ALTER TABLE users ADD COLUMN last_login DATETIME NULL AFTER status");
        }
        $stmtC = $pdo->query("SHOW COLUMNS FROM users LIKE 'login_count'");
        if (!$stmtC->fetch()) {
            $pdo->exec("ALTER TABLE users ADD COLUMN login_count INT(11) NOT NULL DEFAULT 0 AFTER last_login");
        }
        $stmtU = $pdo->query("SHOW COLUMNS FROM users LIKE 'tgl_ubah_username'");
        if (!$stmtU->fetch()) {
            $pdo->exec("ALTER TABLE users ADD COLUMN tgl_ubah_username DATETIME NULL AFTER login_count");
        }
    } catch (Throwable $t) {
        // Abaikan jika database belum siap
    }
    $sudah_cek_users = true;
}

/**
 * Auto-migration: Pastikan kolom api_key_ai ada di tabel pengaturan
 */
function cek_migrasi_kolom_ai() {
    global $pdo;
    static $sudah_cek_ai = false;
    if ($sudah_cek_ai) return;
    try {
        $stmtAI = $pdo->query("SHOW COLUMNS FROM pengaturan LIKE 'api_key_ai'");
        if (!$stmtAI->fetch()) {
            $pdo->exec("ALTER TABLE pengaturan ADD COLUMN api_key_ai VARCHAR(255) NULL AFTER syarat_ketentuan");
        }
    } catch (Throwable $t) {}
    $sudah_cek_ai = true;
}

/**
 * Hitung Estimasi Denda / Fee Pembatalan:
 * 1. Status 'menunggu_konfirmasi' (Belum Dikonfirmasi): Fee administrasi Rp 50.000,-
 * 2. Status 'dikonfirmasi' (Sudah Disetujui/Lunas): Denda 25% dari total biaya sewa (min. Rp 100.000,-)
 */
function hitung_denda_pembatalan($status_pesanan, $total_biaya) {
    if ($status_pesanan === 'menunggu_konfirmasi') {
        return 50000;
    } elseif ($status_pesanan === 'dikonfirmasi') {
        $denda = round((float)$total_biaya * 0.25);
        return max(100000, $denda);
    }
    return 0;
}

/**
 * Sinkronisasi Otomatis Status Mobil Rental:
 * Jika tidak ada pemesanan yang sedang berjalan ('sedang_disewa') untuk mobil tersebut,
 * kembalikan status mobil di database menjadi 'tersedia' agar langsung bisa disewa pelanggan lain.
 */
function sinkronkan_status_mobil_rental($id_mobil = null) {
    global $pdo;
    try {
        cek_migrasi_kolom_pembatalan();
        if ($id_mobil) {
            $stmtCek = $pdo->prepare("
                SELECT COUNT(*) FROM pemesanan 
                WHERE id_mobil = ? AND status = 'sedang_disewa'
            ");
            $stmtCek->execute([$id_mobil]);
            $isRented = (int)$stmtCek->fetchColumn();

            if ($isRented === 0) {
                $pdo->prepare("
                    UPDATE mobil 
                    SET status = 'tersedia' 
                    WHERE id = ? AND status = 'disewa'
                ")->execute([$id_mobil]);
            }
        } else {
            // Sinkronkan seluruh mobil yang statusnya masih 'disewa' tapi sudah tidak ada order 'sedang_disewa'
            $pdo->exec("
                UPDATE mobil m
                SET m.status = 'tersedia'
                WHERE m.status = 'disewa'
                AND m.id NOT IN (
                    SELECT p.id_mobil FROM pemesanan p WHERE p.status = 'sedang_disewa'
                )
            ");
        }
    } catch (Throwable $t) {
        // Abaikan jika database belum siap
    }
}

/**
 * Cek apakah mobil tersedia pada rentang tanggal tertentu (Cegah Double Booking)
 * Mengembalikan true jika mobil TERSEDIA, false jika SUDAH DIPESAN
 */
function cek_ketersediaan_mobil($id_mobil, $tgl_mulai, $tgl_selesai, $exclude_pemesanan_id = null) {
    global $pdo;

    // Pastikan status mobil selalu tersinkronisasi
    sinkronkan_status_mobil_rental($id_mobil);
    
    // Cek juga status fisik mobil di tabel mobil
    $stmtMobil = $pdo->prepare("SELECT status FROM mobil WHERE id = ?");
    $stmtMobil->execute([$id_mobil]);
    $mobil = $stmtMobil->fetch();
    if (!$mobil || $mobil['status'] === 'perbaikan') {
        return false;
    }

    // Mobil yang sudah berstatus 'selesai', 'dibatalkan', atau 'ditolak' TIDAK memblokir pemesanan baru
    $sql = "SELECT COUNT(*) FROM pemesanan 
            WHERE id_mobil = :id_mobil 
            AND status NOT IN ('selesai', 'dibatalkan', 'ditolak')
            AND (:tgl_mulai <= tgl_selesai AND :tgl_selesai >= tgl_mulai)";
    
    $params = [
        ':id_mobil'    => $id_mobil,
        ':tgl_mulai'   => $tgl_mulai,
        ':tgl_selesai' => $tgl_selesai
    ];

    if ($exclude_pemesanan_id) {
        $sql .= " AND id != :exclude_id";
        $params[':exclude_id'] = $exclude_pemesanan_id;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookedCount = $stmt->fetchColumn();

    return ($bookedCount == 0);
}

/**
 * Membuat kode booking transaksi unik (contoh: TRX-20261105-9B2F)
 */
function generate_kode_booking() {
    $prefix = 'TRX-' . date('Ymd') . '-';
    $random = strtoupper(bin2hex(random_bytes(2)));
    return $prefix . $random;
}

/**
 * Cek status login
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Cek apakah user adalah admin
 */
function is_admin() {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Cek apakah user adalah pelanggan
 */
function is_customer() {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'pelanggan';
}

/**
 * Ambil data user yang sedang login saat ini
 */
function current_user() {
    global $pdo;
    if (!is_logged_in()) {
        return null;
    }
    static $currentUser = null;
    if ($currentUser === null) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $currentUser = $stmt->fetch();
    }
    return $currentUser;
}

/**
 * Proteksi akses halaman: Wajib login
 */
function require_login($redirect_to = null) {
    if (!is_logged_in()) {
        $target = $redirect_to ? urlencode($redirect_to) : urlencode($_SERVER['REQUEST_URI']);
        set_flash('danger', 'Silakan masuk (login) terlebih dahulu untuk melanjutkan.');
        header('Location: ' . BASE_URL . '/auth/login.php?redirect=' . $target);
        exit;
    }
}

/**
 * Proteksi halaman admin
 */
function require_admin() {
    require_login();
    if (!is_admin()) {
        set_flash('danger', 'Akses ditolak! Halaman ini hanya untuk Administrator.');
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

/**
 * Proteksi halaman khusus pelanggan
 */
function require_customer() {
    require_login();
    if (!is_customer()) {
        set_flash('danger', 'Akses dialihkan khusus pelanggan.');
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
        exit;
    }
}

/**
 * Sistem Notifikasi Flash
 */
function set_flash($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash_messages'])) {
        $messages = $_SESSION['flash_messages'];
        unset($_SESSION['flash_messages']);
        return $messages;
    }
    return [];
}

function render_flash() {
    $messages = get_flash();
    if (empty($messages)) {
        return '';
    }
    $html = '';
    foreach ($messages as $msg) {
        $type = e($msg['type']);
        $text = $msg['message']; // pesan bisa mengandung formatting aman
        $icon = 'bi-info-circle';
        if ($type === 'success') $icon = 'bi-check-circle-fill';
        if ($type === 'danger') $icon = 'bi-exclamation-triangle-fill';
        if ($type === 'warning') $icon = 'bi-exclamation-circle-fill';

        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show d-flex align-items-center shadow-sm mb-4" role="alert">
                    <i class="bi ' . $icon . ' me-2 fs-5"></i>
                    <div class="flex-grow-1">' . $text . '</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>';
    }
    return $html;
}

/**
 * Proteksi CSRF Token
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_input() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf($token = null) {
    $token = $token ?? $_POST['csrf_token'] ?? '';
    if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        die('Akses tidak sah: Token CSRF tidak valid atau telah kedaluwarsa. Silakan refresh halaman.');
    }
}

/**
 * Helper Upload File Aman
 */
function upload_file($file, $subfolder = 'cars', $allowed_types = ['image/jpeg', 'image/png', 'image/webp'], $max_size = 2097152) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Parameter berkas tidak valid.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Terjadi kesalahan saat mengunggah berkas (Kode: ' . $file['error'] . ').'];
    }

    if ($file['size'] > $max_size) {
        $maxMB = round($max_size / (1024 * 1024), 1);
        return ['success' => false, 'error' => "Ukuran berkas terlalu besar. Maksimum {$maxMB}MB."];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    if (!in_array($mime, $allowed_types)) {
        return ['success' => false, 'error' => 'Format berkas tidak diizinkan! Hanya JPG, PNG, atau WEBP yang diperbolehkan.'];
    }

    $ext_map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf'
    ];
    $ext = $ext_map[$mime] ?? 'jpg';

    $filename = bin2hex(random_bytes(10)) . '_' . time() . '.' . $ext;
    $targetDir = ROOT_PATH . '/assets/uploads/' . trim($subfolder, '/');

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $targetPath = $targetDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'error' => 'Gagal memindahkan berkas ke direktori unggahan.'];
    }

    return ['success' => true, 'filename' => $filename];
}

/**
 * Label & Badge Status Pemesanan
 */
function badge_status_pemesanan($status) {
    $map = [
        'menunggu_konfirmasi' => ['badge' => 'bg-warning text-dark', 'icon' => 'bi-clock-history', 'label' => 'Menunggu Konfirmasi'],
        'dikonfirmasi'        => ['badge' => 'bg-info text-dark',    'icon' => 'bi-check2-circle', 'label' => 'Dikonfirmasi'],
        'sedang_disewa'       => ['badge' => 'bg-primary text-white', 'icon' => 'bi-car-front-fill', 'label' => 'Sedang Disewa'],
        'selesai'             => ['badge' => 'bg-success text-white', 'icon' => 'bi-check-all',     'label' => 'Selesai'],
        'dibatalkan'          => ['badge' => 'bg-secondary text-white', 'icon' => 'bi-x-circle',    'label' => 'Dibatalkan'],
        'ditolak'             => ['badge' => 'bg-danger text-white',  'icon' => 'bi-slash-circle',  'label' => 'Ditolak']
    ];

    $info = $map[$status] ?? ['badge' => 'bg-secondary', 'icon' => 'bi-question-circle', 'label' => ucfirst($status)];
    return '<span class="badge ' . $info['badge'] . ' rounded-pill px-3 py-2 fw-semibold"><i class="bi ' . $info['icon'] . ' me-1"></i>' . $info['label'] . '</span>';
}

/**
 * Label & Badge Status Pembayaran
 */
function badge_status_pembayaran($status) {
    $map = [
        'menunggu_verifikasi' => ['badge' => 'bg-warning text-dark', 'icon' => 'bi-hourglass-split', 'label' => 'Menunggu Verifikasi'],
        'diverifikasi'        => ['badge' => 'bg-success text-white', 'icon' => 'bi-patch-check-fill', 'label' => 'Terverifikasi (Lunas)'],
        'ditolak'             => ['badge' => 'bg-danger text-white',  'icon' => 'bi-x-octagon-fill',   'label' => 'Tidak Disetujui (Ditolak)']
    ];

    $info = $map[$status] ?? ['badge' => 'bg-secondary', 'icon' => 'bi-question-circle', 'label' => ucfirst($status)];
    return '<span class="badge ' . $info['badge'] . ' rounded-pill px-3 py-2 fw-semibold"><i class="bi ' . $info['icon'] . ' me-1"></i>' . $info['label'] . '</span>';
}

/**
 * Label & Badge Status Mobil dengan Animasi Pulse Ketersediaan
 */
function badge_status_mobil($status) {
    $map = [
        'tersedia'  => ['badge' => 'bg-success text-white', 'label' => '<span class="pulse-dot"></span>Tersedia'],
        'disewa'    => ['badge' => 'bg-warning text-dark',  'label' => '<i class="bi bi-clock-history me-1"></i>Sedang Disewa'],
        'perbaikan' => ['badge' => 'bg-danger text-white',  'label' => '<i class="bi bi-tools me-1"></i>Dalam Perbaikan']
    ];

    $info = $map[$status] ?? ['badge' => 'bg-secondary text-white', 'label' => ucfirst($status)];
    return '<span class="badge ' . $info['badge'] . ' rounded-pill px-2 py-1 fs-7 fw-semibold d-inline-flex align-items-center">' . $info['label'] . '</span>';
}

/**
 * URL Foto Mobil dengan Fallback Otomatis (Mendukung File Lokal & URL Eksternal)
 */
function get_car_image($filename) {
    if (empty($filename)) {
        return BASE_URL . '/assets/images/default-car.svg';
    }
    // Jika foto berupa URL eksternal (http:// atau https://)
    if (preg_match('/^https?:\/\//i', (string)$filename)) {
        return $filename;
    }
    if (file_exists(ROOT_PATH . '/assets/uploads/cars/' . $filename)) {
        return BASE_URL . '/assets/uploads/cars/' . $filename;
    }
    $svgName = preg_replace('/\.(png|jpg|jpeg|webp)$/i', '.svg', (string)$filename);
    if (!empty($svgName) && file_exists(ROOT_PATH . '/assets/uploads/cars/' . $svgName)) {
        return BASE_URL . '/assets/uploads/cars/' . $svgName;
    }
    return BASE_URL . '/assets/images/default-car.svg';
}

/**
 * URL Foto Profil User dengan Fallback Avatar
 */
function get_user_avatar($filename) {
    if (!empty($filename) && file_exists(ROOT_PATH . '/assets/uploads/profiles/' . $filename)) {
        return BASE_URL . '/assets/uploads/profiles/' . $filename;
    }
    return BASE_URL . '/assets/images/default-avatar.svg';
}

/**
 * URL Bukti Pembayaran
 */
function get_payment_proof($filename) {
    if (!empty($filename) && file_exists(ROOT_PATH . '/assets/uploads/payments/' . $filename)) {
        return BASE_URL . '/assets/uploads/payments/' . $filename;
    }
    return null;
}

