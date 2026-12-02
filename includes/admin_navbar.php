<?php
/**
 * Admin Top Navigation Bar
 */
?>
<header class="admin-topbar">
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggleBtn">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="d-none d-sm-block">
            <span class="text-secondary small fw-medium">Panel Kendali Rental Mobil</span>
            <h6 class="mb-0 fw-bold text-dark"><?= e($page_title ?? 'Dashboard') ?></h6>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">
        <!-- Notifikasi Pembatalan Pesanan oleh Pelanggan -->
        <?php if (!empty($countCanceledOrder) && $countCanceledOrder > 0): ?>
            <div class="dropdown">
                <button class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1 rounded-pill px-3 position-relative shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="<?= $countCanceledOrder ?> Pemesanan Dibatalkan Pelanggan">
                    <i class="bi bi-x-circle-fill text-danger"></i>
                    <span class="fw-bold d-none d-md-inline"><?= $countCanceledOrder ?> Dibatalkan</span>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-white">
                        <?= $countCanceledOrder ?>
                        <span class="visually-hidden">notifikasi pembatalan</span>
                    </span>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 p-2" style="min-width: 320px; max-width: 360px;">
                    <div class="d-flex align-items-center justify-content-between px-2 py-1 mb-1">
                        <span class="fw-bold text-danger fs-7"><i class="bi bi-exclamation-triangle-fill me-1"></i> Notifikasi Pembatalan</span>
                        <span class="badge bg-danger text-white rounded-pill fs-8"><?= $countCanceledOrder ?> Baru</span>
                    </div>
                    <p class="text-secondary fs-8 px-2 mb-2">Pelanggan membatalkan sewa mobil. Pembayaran otomatis ditolak.</p>
                    <hr class="dropdown-divider my-1">
                    <div class="overflow-auto" style="max-height: 280px;">
                        <?php if (!empty($listCanceledOrders)): ?>
                            <?php foreach ($listCanceledOrders as $cOrder): ?>
                                <a class="dropdown-item rounded-3 p-2 my-1 <?= !empty($cOrder['notif_batal_admin']) ? 'bg-danger-subtle border-start border-danger border-3' : '' ?>" href="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $cOrder['id'] ?>">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-dark fs-8">#<?= e($cOrder['kode_booking']) ?></span>
                                        <?php if (!empty($cOrder['notif_batal_admin'])): ?>
                                            <span class="badge bg-danger text-white fs-8">Baru</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary text-white fs-8">Dibatalkan</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-truncate fs-8 text-dark fw-medium mb-1">
                                        <?= e($cOrder['nama_lengkap']) ?> &bull; <span class="text-secondary"><?= e($cOrder['nama_mobil']) ?></span>
                                    </div>
                                    <?php if (!empty($cOrder['alasan_pembatalan'])): ?>
                                        <div class="text-truncate small text-danger fst-italic mb-1">
                                            <i class="bi bi-chat-left-quote me-1"></i><?= e($cOrder['alasan_pembatalan']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="d-flex justify-content-between text-muted fs-8 pt-1 border-top border-light">
                                        <span>Denda: <strong class="text-warning-emphasis"><?= format_rupiah($cOrder['denda_pembatalan'] ?? 0) ?></strong></span>
                                        <span><?= !empty($cOrder['tgl_pembatalan']) ? date('d/m H:i', strtotime($cOrder['tgl_pembatalan'])) : '-' ?></span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <hr class="dropdown-divider my-1">
                    <a class="dropdown-item text-center small text-primary fw-semibold py-1" href="<?= BASE_URL ?>/admin/pemesanan/index.php?status=dibatalkan">
                        Lihat Semua Pesanan Dibatalkan &rarr;
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Notifikasi Pesanan Baru -->
        <?php if (!empty($countPendingOrder) && $countPendingOrder > 0): ?>
            <a href="<?= BASE_URL ?>/admin/pemesanan/index.php?status=menunggu_konfirmasi" class="btn btn-outline-warning btn-sm d-flex align-items-center gap-1 rounded-pill px-3" title="<?= $countPendingOrder ?> Pesanan Baru Menunggu Konfirmasi">
                <i class="bi bi-bell-fill"></i>
                <span class="fw-bold"><?= $countPendingOrder ?> Pesanan Baru</span>
            </a>
        <?php endif; ?>

        <!-- Profil Admin Dropdown -->
        <div class="dropdown">
            <button class="btn btn-light d-flex align-items-center gap-2 border py-1 px-2 rounded-pill" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= get_user_avatar($admin_user['foto_profil'] ?? null) ?>" alt="Admin" class="rounded-circle" width="34" height="34" style="object-fit: cover;">
                <div class="text-start d-none d-md-block pe-1">
                    <span class="d-block fw-bold text-dark fs-7 lh-1"><?= e($admin_user['nama_lengkap'] ?? 'Admin') ?></span>
                    <span class="badge bg-primary text-white fs-8">Administrator</span>
                </div>
                <i class="bi bi-chevron-down text-muted fs-8"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                <li><h6 class="dropdown-header">Akun Administrator</h6></li>
                <li>
                    <a class="dropdown-item py-2" href="<?= BASE_URL ?>/admin/pengaturan/index.php">
                        <i class="bi bi-person-gear me-2 text-primary"></i> Profil & Sandi
                    </a>
                </li>
                <li>
                    <a class="dropdown-item py-2" href="<?= BASE_URL ?>/index.php" target="_blank">
                        <i class="bi bi-globe me-2 text-success"></i> Kunjungi Frontend
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item py-2 text-danger btn-confirm" href="<?= BASE_URL ?>/auth/logout.php" data-confirm-message="Logout sekarang?">
                        <i class="bi bi-box-arrow-right me-2"></i> Keluar
                    </a>
                </li>
            </ul>
        </div>
    </div>
</header>
