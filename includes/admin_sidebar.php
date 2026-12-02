<?php
/**
 * Admin Sidebar Navigation
 */
$current_uri = $_SERVER['REQUEST_URI'];
?>
<aside class="admin-sidebar">
    <div class="admin-sidebar-header">
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="text-decoration-none d-flex align-items-center gap-2">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary rounded-3 text-white px-2 py-1 fs-5">
                <i class="bi bi-shield-lock-fill"></i>
            </span>
            <span class="text-white fw-bold fs-5">AUTORIA <span class="text-info">ADMIN</span></span>
        </a>
    </div>

    <div class="admin-sidebar-menu">
        <div class="sidebar-heading">Menu Utama</div>
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="admin-nav-item <?= (strpos($current_uri, '/admin/dashboard.php') !== false) ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>

        <div class="sidebar-heading">Operasional Rental</div>
        <a href="<?= BASE_URL ?>/admin/mobil/index.php" class="admin-nav-item <?= (strpos($current_uri, '/admin/mobil/') !== false) ? 'active' : '' ?>">
            <i class="bi bi-car-front"></i>
            <span>Manajemen Mobil</span>
        </a>

        <a href="<?= BASE_URL ?>/admin/pemesanan/index.php" class="admin-nav-item <?= (strpos($current_uri, '/admin/pemesanan/') !== false) ? 'active' : '' ?>">
            <i class="bi bi-calendar2-check"></i>
            <span class="flex-grow-1">Pemesanan</span>
            <div class="d-flex align-items-center gap-1">
                <?php if (!empty($countCanceledOrder) && $countCanceledOrder > 0): ?>
                    <span class="badge bg-danger text-white rounded-pill" title="<?= $countCanceledOrder ?> Pembatalan Pesanan Baru">
                        <i class="bi bi-x-circle me-1"></i><?= $countCanceledOrder ?>
                    </span>
                <?php endif; ?>
                <?php if (!empty($countPendingOrder) && $countPendingOrder > 0): ?>
                    <span class="badge bg-warning text-dark rounded-pill" title="<?= $countPendingOrder ?> Pesanan Baru Menunggu Konfirmasi"><?= $countPendingOrder ?></span>
                <?php endif; ?>
            </div>
        </a>

        <a href="<?= BASE_URL ?>/admin/pembayaran/index.php" class="admin-nav-item <?= (strpos($current_uri, '/admin/pembayaran/') !== false) ? 'active' : '' ?>">
            <i class="bi bi-wallet2"></i>
            <span class="flex-grow-1">Pembayaran</span>
            <?php if (!empty($countPendingPayment) && $countPendingPayment > 0): ?>
                <span class="badge bg-danger text-white rounded-pill"><?= $countPendingPayment ?></span>
            <?php endif; ?>
        </a>

        <a href="<?= BASE_URL ?>/admin/pelanggan/index.php" class="admin-nav-item <?= (strpos($current_uri, '/admin/pelanggan/') !== false) ? 'active' : '' ?>">
            <i class="bi bi-people"></i>
            <span>Data Pelanggan</span>
        </a>

        <a href="<?= BASE_URL ?>/admin/ulasan/index.php" class="admin-nav-item <?= (strpos($current_uri, '/admin/ulasan/') !== false) ? 'active' : '' ?>">
            <i class="bi bi-chat-heart"></i>
            <span>Ulasan Pelanggan</span>
        </a>

        <div class="sidebar-heading">Laporan & Pengaturan</div>
        <a href="<?= BASE_URL ?>/admin/laporan/index.php" class="admin-nav-item <?= (strpos($current_uri, '/admin/laporan/') !== false) ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span>Laporan Transaksi</span>
        </a>

        <a href="<?= BASE_URL ?>/admin/pengaturan/index.php" class="admin-nav-item <?= (strpos($current_uri, '/admin/pengaturan/') !== false) ? 'active' : '' ?>">
            <i class="bi bi-gear"></i>
            <span>Pengaturan Website</span>
        </a>

        <div class="sidebar-heading">Tautan Cepat</div>
        <a href="<?= BASE_URL ?>/index.php" target="_blank" class="admin-nav-item text-info">
            <i class="bi bi-box-arrow-up-right"></i>
            <span>Lihat Website Frontend</span>
        </a>

        <a href="<?= BASE_URL ?>/auth/logout.php" class="admin-nav-item text-danger mt-3 btn-confirm" data-confirm-message="Apakah Anda yakin ingin keluar dari Admin Panel?">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>
