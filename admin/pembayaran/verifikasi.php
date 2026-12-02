<?php
/**
 * Admin - Aksi Verifikasi / Tolak Pembayaran
 */
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/functions.php';

require_admin();

$id_pembayaran = (int)($_GET['id'] ?? 0);
$action        = $_GET['action'] ?? '';
$token         = $_GET['token'] ?? '';

if ($id_pembayaran <= 0 || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    set_flash('danger', 'Token CSRF tidak sah atau ID pembayaran tidak valid.');
    header('Location: ' . BASE_URL . '/admin/pembayaran/index.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE id = ? LIMIT 1");
    $stmt->execute([$id_pembayaran]);
    $pay = $stmt->fetch();

    if (!$pay) {
        set_flash('danger', 'Data pembayaran tidak ditemukan.');
        header('Location: ' . BASE_URL . '/admin/pembayaran/index.php');
        exit;
    }

    // Cek data dan status pemesanan
    $stmtOrder = $pdo->prepare("SELECT id, id_mobil, kode_booking, status, catatan_admin FROM pemesanan WHERE id = ?");
    $stmtOrder->execute([$pay['id_pemesanan']]);
    $order = $stmtOrder->fetch();

    if ($order && $order['status'] === 'dibatalkan') {
        $pdo->rollBack();
        set_flash('danger', 'Tidak dapat memproses pembayaran karena pesanan <strong>#' . e($order['kode_booking']) . '</strong> telah dibatalkan pelanggan.');
        header('Location: ' . BASE_URL . '/admin/pembayaran/index.php');
        exit;
    }

    if ($action === 'setujui') {
        // 1. Setujui Pembayaran (Lunas/Diverifikasi)
        $pdo->prepare("UPDATE pembayaran SET status = 'diverifikasi' WHERE id = ?")->execute([$id_pembayaran]);

        if ($order) {
            // 3. Update status pemesanan otomatis menjadi 'sedang_disewa'
            $catatanTambahan = 'Pembayaran telah diverifikasi Lunas oleh Admin. Status armada otomatis Sedang Disewa.';
            $catatanBaru = !empty($order['catatan_admin']) ? ($order['catatan_admin'] . ' | ' . $catatanTambahan) : $catatanTambahan;

            $pdo->prepare("
                UPDATE pemesanan 
                SET status = 'sedang_disewa', 
                    catatan_admin = ?
                WHERE id = ?
            ")->execute([$catatanBaru, $order['id']]);

            // 4. Ubah status fisik armada mobil dari 'tersedia' menjadi 'disewa' (Sedang Disewa)
            $pdo->prepare("UPDATE mobil SET status = 'disewa' WHERE id = ?")->execute([$order['id_mobil']]);
        }

        set_flash('success', 'Pembayaran booking <strong>' . e($order['kode_booking'] ?? '') . '</strong> berhasil diverifikasi (Lunas)! Status pesanan dan status armada mobil otomatis langsung berubah menjadi <strong>Sedang Disewa</strong>.');
    } elseif ($action === 'tolak') {
        // Tolak Pembayaran
        $pdo->prepare("UPDATE pembayaran SET status = 'ditolak' WHERE id = ?")->execute([$id_pembayaran]);
        set_flash('warning', 'Pembayaran telah ditolak. Pelanggan dapat mengunggah bukti transfer baru.');
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    set_flash('danger', 'Terjadi kesalahan sistem: ' . $e->getMessage());
}

// Redirect cerdas
$redirect = trim($_GET['redirect'] ?? '');
if (!empty($redirect) && str_starts_with($redirect, BASE_URL)) {
    header('Location: ' . $redirect);
} elseif (isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER'])) {
    header('Location: ' . $_SERVER['HTTP_REFERER']);
} else {
    header('Location: ' . BASE_URL . '/admin/pembayaran/index.php');
}
exit;

