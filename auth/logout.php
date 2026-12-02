<?php
/**
 * Logout Handler
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

// Hapus seluruh session
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

// Mulai session baru hanya untuk pesan flash
session_start();
set_flash('info', 'Anda telah berhasil keluar (logout). Terima kasih!');
header('Location: ' . BASE_URL . '/auth/login.php');
exit;
