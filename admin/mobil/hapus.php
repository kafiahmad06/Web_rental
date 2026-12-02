<?php
/**
 * Admin - Hapus Mobil
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$id_mobil = (int)($_GET['id'] ?? 0);
$token    = $_GET['token'] ?? '';

if ($id_mobil <= 0 || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    set_flash('danger', 'Permintaan penghapusan tidak valid atau token kedaluwarsa.');
    header('Location: ' . BASE_URL . '/admin/mobil/index.php');
    exit;
}

try {
    // Cek apakah mobil sedang memiliki transaksi aktif
    $stmtCek = $pdo->prepare("
        SELECT COUNT(*) FROM pemesanan 
        WHERE id_mobil = ? AND status IN ('menunggu_konfirmasi', 'dikonfirmasi', 'sedang_disewa')
    ");
    $stmtCek->execute([$id_mobil]);
    $activeCount = (int)$stmtCek->fetchColumn();

    if ($activeCount > 0) {
        set_flash('danger', 'Gagal menghapus! Mobil ini masih memiliki transaksi sewa yang sedang aktif atau menunggu konfirmasi.');
        header('Location: ' . BASE_URL . '/admin/mobil/index.php');
        exit;
    }

    // Ambil info nama mobil
    $stmtGet = $pdo->prepare("SELECT nama_mobil, gambar FROM mobil WHERE id = ?");
    $stmtGet->execute([$id_mobil]);
    $mobil = $stmtGet->fetch();

    if ($mobil) {
        $stmtDel = $pdo->prepare("DELETE FROM mobil WHERE id = ?");
        $stmtDel->execute([$id_mobil]);

        set_flash('success', 'Armada mobil <strong>' . e($mobil['nama_mobil']) . '</strong> berhasil dihapus dari sistem.');
    } else {
        set_flash('warning', 'Data mobil tidak ditemukan.');
    }
} catch (PDOException $e) {
    set_flash('danger', 'Gagal menghapus armada karena terhubung dengan data riwayat transaksi historis. Anda dapat mengubah statusnya menjadi "Dalam Perbaikan" atau nonaktif.');
}

header('Location: ' . BASE_URL . '/admin/mobil/index.php');
exit;

