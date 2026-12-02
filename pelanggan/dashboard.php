<?php
/**
 * Dashboard Pelanggan
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

require_login();
if (is_admin()) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$user = current_user();

// Hitung statistik pelanggan
try {
    // Total Pemesanan
    $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM pemesanan WHERE id_user = ?");
    $stmtTotal->execute([$user['id']]);
    $total_pesanan = (int)$stmtTotal->fetchColumn();

    // Pemesanan Aktif / Berjalan
    $stmtAktif = $pdo->prepare("SELECT COUNT(*) FROM pemesanan WHERE id_user = ? AND status IN ('menunggu_konfirmasi', 'dikonfirmasi', 'sedang_disewa')");
    $stmtAktif->execute([$user['id']]);
    $pesanan_aktif = (int)$stmtAktif->fetchColumn();

    // Pemesanan Selesai
    $stmtSelesai = $pdo->prepare("SELECT COUNT(*) FROM pemesanan WHERE id_user = ? AND status = 'selesai'");
    $stmtSelesai->execute([$user['id']]);
    $pesanan_selesai = (int)$stmtSelesai->fetchColumn();

    // Total Ulasan yang Dikirim
    $stmtUlasan = $pdo->prepare("SELECT COUNT(*) FROM ulasan WHERE id_user = ?");
    $stmtUlasan->execute([$user['id']]);
    $total_ulasan = (int)$stmtUlasan->fetchColumn();

    // Pesanan Terbaru (Limit 5)
    $stmtRecent = $pdo->prepare("
        SELECT p.*, m.nama_mobil, m.gambar, m.plat_nomor,
               pb.status AS status_bayar, pb.bukti_pembayaran, pb.metode_pembayaran
        FROM pemesanan p
        JOIN mobil m ON p.id_mobil = m.id
        LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
        WHERE p.id_user = ?
        ORDER BY p.created_at DESC
        LIMIT 5
    ");
    $stmtRecent->execute([$user['id']]);
    $pesanan_terbaru = $stmtRecent->fetchAll();
} catch (PDOException $e) {
    die('Error: ' . $e->getMessage());
}

$page_title = 'Dashboard Pelanggan';
include __DIR__ . '/../includes/header.php';
?>

<div class="bg-primary text-white py-4 mb-4">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="<?= get_user_avatar($user['foto_profil'] ?? null) ?>" alt="Avatar" class="rounded-circle border border-2 border-white shadow-sm" width="60" height="60" style="object-fit: cover;">
                <div>
                    <h3 class="fw-extrabold mb-1">Halo, <?= e($user['nama_lengkap']) ?>!</h3>
                    <p class="text-light opacity-75 small mb-0">Selamat datang di portal kendali penyewaan mobil Anda.</p>
                </div>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/pages/mobil.php" class="btn btn-info text-dark fw-bold btn-sm px-3 py-2 shadow-sm">
                    <i class="bi bi-plus-circle me-1"></i> Sewa Mobil Baru
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
    <!-- STATISTIK KARTU -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="stat-label">Total Pesanan</span>
                        <div class="stat-value text-primary"><?= $total_pesanan ?></div>
                    </div>
                    <div class="stat-icon blue">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="stat-label">Sewa Aktif</span>
                        <div class="stat-value text-warning"><?= $pesanan_aktif ?></div>
                    </div>
                    <div class="stat-icon amber">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <div class="stat-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="stat-label">Sewa Selesai</span>
                        <div class="stat-value text-success"><?= $pesanan_selesai ?></div>
                    </div>
                    <div class="stat-icon green">
                        <i class="bi bi-check-all"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3">
            <a href="<?= BASE_URL ?>/pelanggan/ulasan.php" class="text-decoration-none">
                <div class="stat-card hover-lift">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="stat-label">Ulasan Saya</span>
                            <div class="stat-value text-warning">⭐ <?= $total_ulasan ?></div>
                        </div>
                        <div class="stat-icon amber">
                            <i class="bi bi-chat-heart"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- PESANAN TERBARU -->
    <div class="card border shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="bi bi-clock-history text-primary me-2"></i>Aktivitas Pemesanan Terbaru
            </h5>
            <a href="<?= BASE_URL ?>/pelanggan/riwayat.php" class="btn btn-outline-primary btn-sm fw-semibold">
                Lihat Seluruh Riwayat <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="card-body p-0">
            <?php if (!empty($pesanan_terbaru)): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th class="ps-4">KODE BOOKING</th>
                                <th>KENDARAAN</th>
                                <th>JADWAL SEWA</th>
                                <th>TOTAL BIAYA</th>
                                <th>STATUS PESANAN</th>
                                <th>STATUS BAYAR</th>
                                <th class="text-end pe-4">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pesanan_terbaru as $p): ?>
                                <tr>
                                    <td class="ps-4">
                                        <a href="<?= BASE_URL ?>/pelanggan/detail_pemesanan.php?id=<?= $p['id'] ?>" class="fw-bold text-primary text-decoration-none">
                                            <?= e($p['kode_booking']) ?>
                                        </a>
                                        <small class="d-block text-muted"><?= format_tanggal($p['created_at']) ?></small>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= get_car_image($p['gambar']) ?>" alt="Mobil" width="45" height="30" class="rounded object-fit-cover bg-light p-1">
                                            <div>
                                                <span class="fw-semibold text-dark d-block"><?= e($p['nama_mobil']) ?></span>
                                                <small class="text-muted"><?= e($p['plat_nomor']) ?> • <?= $p['jenis_layanan'] === 'dengan_sopir' ? 'Dengan Sopir' : 'Lepas Kunci' ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <small class="d-block fw-semibold text-dark"><?= format_tanggal($p['tgl_mulai']) ?> - <?= format_tanggal($p['tgl_selesai']) ?></small>
                                        <small class="text-muted"><?= $p['durasi_hari'] ?> Hari</small>
                                    </td>
                                    <td>
                                        <strong class="text-primary"><?= format_rupiah($p['total_biaya']) ?></strong>
                                    </td>
                                    <td>
                                        <?= badge_status_pemesanan($p['status']) ?>
                                    </td>
                                    <td>
                                        <?php if ($p['status'] === 'dibatalkan'): ?>
                                            <span class="badge bg-danger rounded-pill px-3 py-2 fw-semibold">
                                                <i class="bi bi-x-octagon-fill me-1"></i>Tidak Disetujui
                                            </span>
                                        <?php elseif (!empty($p['status_bayar'])): ?>
                                            <?= badge_status_pembayaran($p['status_bayar']) ?>
                                        <?php else: ?>
                                            <span class="badge bg-danger rounded-pill px-3 py-2 fw-semibold">
                                                <i class="bi bi-x-circle me-1"></i>Belum Bayar
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?= BASE_URL ?>/pelanggan/detail_pemesanan.php?id=<?= $p['id'] ?>" class="btn btn-outline-secondary" title="Detail">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if (empty($p['status_bayar']) || $p['status_bayar'] === 'ditolak'): ?>
                                                <a href="<?= BASE_URL ?>/pelanggan/pembayaran.php?id=<?= $p['id'] ?>" class="btn btn-warning text-dark fw-bold" title="Bayar Sekarang">
                                                    <i class="bi bi-wallet2 me-1"></i> Bayar
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox text-muted fs-1 mb-2 d-block"></i>
                    <h6 class="fw-bold text-dark">Belum Ada Riwayat Pemesanan</h6>
                    <p class="text-secondary small mb-3">Anda belum pernah memesan kendaraan di rental kami.</p>
                    <a href="<?= BASE_URL ?>/pages/mobil.php" class="btn btn-primary btn-sm px-4">
                        Pilih Mobil Sekarang
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

