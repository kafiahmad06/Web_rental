<?php
/**
 * Konfigurasi Aplikasi & Session
 */

// Set Zona Waktu Indonesia Barat (WIB)
date_default_timezone_set('Asia/Jakarta');

// Inisialisasi Session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    // Parameter session aman
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Timeout session (2 jam tidak aktif)
$session_timeout = 7200;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $session_timeout)) {
    session_unset();
    session_destroy();
    session_start();
    $_SESSION['flash_error'] = 'Sesi Anda telah berakhir demi keamanan. Silakan login kembali.';
}
$_SESSION['last_activity'] = time();

// Auto-detect BASE_URL dinamis
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)));
    
    if (!empty($docRoot) && strpos($projectRoot, $docRoot) === 0) {
        $subDir = substr($projectRoot, strlen($docRoot));
        $subDir = '/' . trim($subDir, '/');
        $baseUrl = $protocol . $host . ($subDir !== '/' ? $subDir : '');
    } else {
        // Fallback otomatis mendeteksi dari SCRIPT_NAME
        $scriptDir = isset($_SERVER['SCRIPT_NAME']) ? dirname($_SERVER['SCRIPT_NAME']) : '';
        // Cari posisi folder root
        $baseUrl = $protocol . $host . str_replace('\\', '/', $scriptDir);
        // Rapikan jika script berada di subfolder seperti /admin atau /pages
        $baseUrl = preg_replace('/(\/(admin|pages|pelanggan|auth).*)$/i', '', $baseUrl);
    }
    
    define('BASE_URL', rtrim($baseUrl, '/'));
}

// Path direktori utama
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

// Nama Aplikasi Default
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Autoria Rental Car');
}
