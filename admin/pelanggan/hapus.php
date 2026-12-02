<?php
/**
 * Admin - Hapus Pelanggan
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$id_user = (int)($_GET['id'] ?? 0);
$token   = $_GET['token'] ?? '';

if ($id_user <= 0 || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    set_flash('danger', 'Token CSRF tidak sah atau parameter tidak valid.');
    header('Location: ' . BASE_URL . '/admin/pelanggan/index.php');
    exit;
}

try {
    // Cek apakah pelanggan memiliki transaksi aktif
    $stmtCek = $pdo->prepare("
        SELECT COUNT(*) FROM pemesanan 
        WHERE id_user = ? AND status IN ('menunggu_konfirmasi', 'dikonfirmasi', 'sedang_disewa')
    ");
    $stmtCek->execute([$id_user]);
    $activeOrders = (int)$stmtCek->fetchColumn();

    if ($activeOrders > 0) {
        set_flash('danger', 'Gagal menghapus! Pelanggan ini masih memiliki transaksi sewa yang sedang aktif atau menunggu konfirmasi.');
        header('Location: ' . BASE_URL . '/admin/pelanggan/index.php');
        exit;
    }

    $stmtGet = $pdo->prepare("SELECT nama_lengkap FROM users WHERE id = ? AND role = 'pelanggan'");
    $stmtGet->execute([$id_user]);
    $user = $stmtGet->fetch();

    if ($user) {
        $stmtDel = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmtDel->execute([$id_user]);

        set_flash('success', 'Akun pelanggan <strong>' . e($user['nama_lengkap']) . '</strong> berhasil dihapus.');
    } else {
        set_flash('warning', 'Data pelanggan tidak ditemukan.');
    }
} catch (PDOException $e) {
    set_flash('danger', 'Terjadi kesalahan sistem saat menghapus data: ' . $e->getMessage());
}

header('Location: ' . BASE_URL . '/admin/pelanggan/index.php');
exit;

