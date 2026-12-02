<?php
/**
 * Admin Header Template
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

// Pastikan user adalah admin
require_admin();

$admin_user = current_user();
$page_title = isset($page_title) ? $page_title . ' - Admin Panel' : 'Admin Panel - ' . get_setting('nama_rental');

// Hitung data notifikasi pending dan pembatalan untuk sidebar & topbar
try {
    cek_migrasi_kolom_pembatalan();

    $stmtPendingOrder = $pdo->query("SELECT COUNT(*) FROM pemesanan WHERE status = 'menunggu_konfirmasi'");
    $countPendingOrder = (int)$stmtPendingOrder->fetchColumn();

    $stmtPendingPayment = $pdo->query("SELECT COUNT(*) FROM pembayaran WHERE status = 'menunggu_verifikasi'");
    $countPendingPayment = (int)$stmtPendingPayment->fetchColumn();

    // Notifikasi pembatalan pesanan yang belum ditinjau admin (notif_batal_admin = 1)
    $stmtCanceledOrder = $pdo->query("SELECT COUNT(*) FROM pemesanan WHERE status = 'dibatalkan' AND notif_batal_admin = 1");
    $countCanceledOrder = (int)$stmtCanceledOrder->fetchColumn();

    // Daftar pesanan dibatalkan terbaru untuk dropdown notifikasi di navbar
    $stmtListCanceled = $pdo->query("
        SELECT p.id, p.kode_booking, p.alasan_pembatalan, p.denda_pembatalan, p.tgl_pembatalan, p.notif_batal_admin,
               u.nama_lengkap, m.nama_mobil 
        FROM pemesanan p
        JOIN users u ON p.id_user = u.id
        JOIN mobil m ON p.id_mobil = m.id
        WHERE p.status = 'dibatalkan'
        ORDER BY p.notif_batal_admin DESC, p.tgl_pembatalan DESC, p.id DESC
        LIMIT 5
    ");
    $listCanceledOrders = $stmtListCanceled->fetchAll();
} catch (Exception $e) {
    $countPendingOrder = 0;
    $countPendingPayment = 0;
    $countCanceledOrder = 0;
    $listCanceledOrders = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?></title>
    
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/images/logo.svg">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    <!-- Admin CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="admin-body">

<div class="admin-sidebar-overlay"></div>

<?php include __DIR__ . '/admin_sidebar.php'; ?>

<div class="admin-main-wrapper">
    <?php include __DIR__ . '/admin_navbar.php'; ?>

    <main class="admin-content">
        <?= render_flash() ?>
