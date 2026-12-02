<?php
/**
 * Frontend Navigation Bar
 */
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
            <span class="d-inline-flex align-items-center justify-content-center bg-primary rounded-3 text-white px-2 py-1 fs-5">
                <i class="bi bi-car-front-fill"></i>
            </span>
            <span><?= e(get_setting('nama_rental')) ?></span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-2">
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page === 'index.php' || $current_page === 'home.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">
                        <i class="bi bi-house-door me-1"></i> Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page === 'mobil.php' || $current_page === 'detail_mobil.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/mobil.php">
                        <i class="bi bi-grid me-1"></i> Daftar Mobil
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page === 'tentang.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/tentang.php">
                        <i class="bi bi-info-circle me-1"></i> Tentang Kami
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page === 'kontak.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/kontak.php">
                        <i class="bi bi-chat-dots me-1"></i> Kontak
                    </a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if (is_logged_in()): ?>
                    <?php if (is_admin()): ?>
                        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="btn btn-warning text-dark fw-bold btn-sm px-3 py-2">
                            <i class="bi bi-speedometer2 me-1"></i> Dashboard Admin
                        </a>
                        <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline-light btn-sm px-3 py-2 btn-confirm" data-confirm-message="Keluar dari sesi admin?">
                            <i class="bi bi-box-arrow-right"></i>
                        </a>
                    <?php else: ?>
                        <div class="dropdown">
                            <button class="btn btn-navy border border-secondary text-white dropdown-toggle d-flex align-items-center gap-2 py-2 px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <img src="<?= get_user_avatar(current_user()['foto_profil'] ?? null) ?>" alt="Avatar" class="rounded-circle" width="28" height="28" style="object-fit: cover;">
                                <span><?= e(current_user()['nama_lengkap'] ?? 'Akun Saya') ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                                <li>
                                    <div class="px-3 py-2 border-bottom">
                                        <p class="mb-0 fw-bold text-dark"><?= e(current_user()['nama_lengkap'] ?? '') ?></p>
                                        <small class="text-muted"><?= e(current_user()['email'] ?? '') ?></small>
                                    </div>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="<?= BASE_URL ?>/pelanggan/dashboard.php">
                                        <i class="bi bi-speedometer2 text-primary me-2"></i> Dashboard Saya
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="<?= BASE_URL ?>/pelanggan/riwayat.php">
                                        <i class="bi bi-clock-history text-success me-2"></i> Riwayat Pemesanan
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="<?= BASE_URL ?>/pelanggan/ulasan.php">
                                        <i class="bi bi-chat-heart text-warning me-2"></i> Ulasan & Testimoni
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2" href="<?= BASE_URL ?>/pelanggan/profil.php">
                                        <i class="bi bi-person-gear text-info me-2"></i> Profil & Akun
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item py-2 text-danger btn-confirm" href="<?= BASE_URL ?>/auth/logout.php" data-confirm-message="Apakah Anda yakin ingin keluar?">
                                        <i class="bi bi-box-arrow-right me-2"></i> Keluar (Logout)
                                    </a>
                                </li>
                            </ul>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline-light btn-sm px-3 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Login
                    </a>
                    <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm px-3 py-2">
                        <i class="bi bi-person-plus me-1"></i> Daftar
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
