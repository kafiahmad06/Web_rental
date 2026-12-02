<?php
/**
 * Dashboard Utama Admin
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

require_admin();

// Query Statistik Real-Time dari Database
try {
    // 1. Kendaraan
    $total_mobil     = (int)$pdo->query("SELECT COUNT(*) FROM mobil")->fetchColumn();
    $mobil_tersedia  = (int)$pdo->query("SELECT COUNT(*) FROM mobil WHERE status = 'tersedia'")->fetchColumn();
    $mobil_disewa    = (int)$pdo->query("SELECT COUNT(*) FROM mobil WHERE status = 'disewa'")->fetchColumn();

    // 2. Pelanggan
    $total_pelanggan = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'pelanggan'")->fetchColumn();

    // 3. Pemesanan
    $total_pemesanan = (int)$pdo->query("SELECT COUNT(*) FROM pemesanan")->fetchColumn();
    $pesanan_pending = (int)$pdo->query("SELECT COUNT(*) FROM pemesanan WHERE status = 'menunggu_konfirmasi'")->fetchColumn();
    $pesanan_selesai = (int)$pdo->query("SELECT COUNT(*) FROM pemesanan WHERE status = 'selesai'")->fetchColumn();

    // 4. Total Pendapatan dari Pembayaran yang Diverifikasi
    $stmtRev = $pdo->query("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran WHERE status = 'diverifikasi'");
    $total_pendapatan = (float)$stmtRev->fetchColumn();

    // 5. Data Chart Bulanan (6 Bulan Terakhir)
    $stmtChartRev = $pdo->query("
        SELECT DATE_FORMAT(tgl_bayar, '%M %Y') AS bulan, SUM(jumlah_bayar) AS total
        FROM pembayaran
        WHERE status = 'diverifikasi' AND tgl_bayar IS NOT NULL
        GROUP BY DATE_FORMAT(tgl_bayar, '%Y-%m'), bulan
        ORDER BY DATE_FORMAT(tgl_bayar, '%Y-%m') ASC
        LIMIT 6
    ");
    $chartRevRows = $stmtChartRev->fetchAll();
    $revMonths = [];
    $revValues = [];
    foreach ($chartRevRows as $r) {
        $revMonths[] = $r['bulan'];
        $revValues[] = (float)$r['total'];
    }
    // Fallback jika data baru sedikit
    if (empty($revMonths)) {
        $revMonths = [date('M Y')];
        $revValues = [$total_pendapatan];
    }

    // Chart Jumlah Pemesanan per Bulan
    $stmtChartBook = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%M %Y') AS bulan, COUNT(*) AS jml
        FROM pemesanan
        GROUP BY DATE_FORMAT(created_at, '%Y-%m'), bulan
        ORDER BY DATE_FORMAT(created_at, '%Y-%m') ASC
        LIMIT 6
    ");
    $chartBookRows = $stmtChartBook->fetchAll();
    $bookMonths = [];
    $bookCounts = [];
    foreach ($chartBookRows as $b) {
        $bookMonths[] = $b['bulan'];
        $bookCounts[] = (int)$b['jml'];
    }
    if (empty($bookMonths)) {
        $bookMonths = [date('M Y')];
        $bookCounts = [$total_pemesanan];
    }

    // Chart Top Mobil Paling Sering Disewa
    $stmtTopCar = $pdo->query("
        SELECT m.nama_mobil, COUNT(p.id) AS sewa_count
        FROM mobil m
        LEFT JOIN pemesanan p ON p.id_mobil = m.id
        GROUP BY m.id, m.nama_mobil
        ORDER BY sewa_count DESC
        LIMIT 5
    ");
    $topCars = $stmtTopCar->fetchAll();
    $carNames = [];
    $carRentCounts = [];
    foreach ($topCars as $tc) {
        $carNames[] = $tc['nama_mobil'];
        $carRentCounts[] = (int)$tc['sewa_count'];
    }

    // Chart Distribusi Status Transaksi
    $stmtStatus = $pdo->query("
        SELECT status, COUNT(*) AS jml FROM pemesanan GROUP BY status
    ");
    $statusRows = $stmtStatus->fetchAll();
    $statusLabels = [];
    $statusCounts = [];
    foreach ($statusRows as $sr) {
        $statusLabels[] = ucfirst(str_replace('_', ' ', $sr['status']));
        $statusCounts[] = (int)$sr['jml'];
    }

    // 6. Transaksi Pemesanan Terbaru (Limit 6)
    $stmtRecentOrders = $pdo->query("
        SELECT p.*, m.nama_mobil, m.plat_nomor, u.nama_lengkap, u.no_telp,
               pb.status AS status_bayar
        FROM pemesanan p
        JOIN mobil m ON p.id_mobil = m.id
        JOIN users u ON p.id_user = u.id
        LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
        ORDER BY p.created_at DESC
        LIMIT 6
    ");
    $recentOrders = $stmtRecentOrders->fetchAll();

} catch (PDOException $e) {
    die('Dashboard Query Error: ' . $e->getMessage());
}

$page_title = 'Dashboard Admin';
include __DIR__ . '/../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-extrabold text-dark mb-1">Ikhtisar Dashboard Operasional</h3>
        <p class="text-secondary small mb-0">Statistik real-time armada, transaksi rental, dan pendapatan bisnis Anda.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/admin/mobil/tambah.php" class="btn btn-primary btn-sm fw-bold">
            <i class="bi bi-plus-lg me-1"></i> Tambah Mobil
        </a>
        <a href="<?= BASE_URL ?>/admin/laporan/index.php" class="btn btn-outline-secondary btn-sm  d-inline-flex align-items-center justify-content-center text-center">
            <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan
        </a>
    </div>
</div>

<?php if (!empty($countCanceledOrder) && $countCanceledOrder > 0): ?>
    <!-- Banner Notifikasi Pembatalan Pesanan oleh Pelanggan -->
    <div class="alert alert-danger border-0 shadow-sm rounded-4 p-3 mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                <i class="bi bi-x-circle-fill fs-5"></i>
            </div>
            <div>
                <h6 class="fw-bold mb-1 text-danger">Pemberitahuan: Ada <?= $countCanceledOrder ?> Pemesanan Dibatalkan oleh Pelanggan</h6>
                <p class="small mb-0 text-secondary">
                    Pelanggan telah membatalkan pemesanan. Pembayaran otomatis ditolak (tidak disetujui) dan armada mobil telah otomatis kembali ke status <strong>Tersedia</strong>.
                </p>
            </div>
        </div>
        <div class="flex-shrink-0">
            <a href="<?= BASE_URL ?>/admin/pemesanan/index.php?status=dibatalkan" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold">
                Tinjau Pembatalan <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
<?php endif; ?>

<!-- ==========================================
     METRIC STAT CARDS
     ========================================== -->
<div class="row g-3 mb-4">
    <!-- Total Pendapatan -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Total Pendapatan</span>
                    <div class="stat-value text-primary fs-5 mt-1"><?= format_rupiah($total_pendapatan) ?></div>
                </div>
                <div class="stat-icon blue">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Pemesanan -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Total Pemesanan</span>
                    <div class="stat-value text-dark"><?= $total_pemesanan ?></div>
                </div>
                <div class="stat-icon green">
                    <i class="bi bi-calendar2-check"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Menunggu Konfirmasi -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Menunggu Konfirmasi</span>
                    <div class="stat-value text-warning"><?= $pesanan_pending ?></div>
                </div>
                <div class="stat-icon amber">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaksi Selesai -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Transaksi Selesai</span>
                    <div class="stat-value text-success"><?= $pesanan_selesai ?></div>
                </div>
                <div class="stat-icon green">
                    <i class="bi bi-check2-all"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Kendaraan -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Total Armada Mobil</span>
                    <div class="stat-value text-dark"><?= $total_mobil ?></div>
                </div>
                <div class="stat-icon purple">
                    <i class="bi bi-car-front-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Kendaraan Tersedia -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Armada Tersedia</span>
                    <div class="stat-value text-success"><?= $mobil_tersedia ?></div>
                </div>
                <div class="stat-icon green">
                    <i class="bi bi-check-circle"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Kendaraan Sedang Disewa -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Sedang di Sewa</span>
                    <div class="stat-value text-warning"><?= $mobil_disewa ?></div>
                </div>
                <div class="stat-icon amber">
                    <i class="bi bi-speedometer"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Total Pelanggan -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="stat-label">Total Pelanggan</span>
                    <div class="stat-value text-dark"><?= $total_pelanggan ?></div>
                </div>
                <div class="stat-icon rose">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================
     GRAFIK CHART.JS (4 GRAFIK UTAMA)
     ========================================== -->
<div class="row g-4 mb-4">
    <!-- 1. Grafik Pendapatan Bulanan -->
    <div class="col-lg-6">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h6 class="admin-card-title"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Tren Pendapatan Bulanan</h6>
            </div>
            <div class="p-4" style="height: 280px;">
                <canvas id="chartRevenue"></canvas>
            </div>
        </div>
    </div>

    <!-- 2. Grafik Jumlah Pemesanan -->
    <div class="col-lg-6">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h6 class="admin-card-title"><i class="bi bi-graph-up text-success me-2"></i>Jumlah Pemesanan Bulanan</h6>
            </div>
            <div class="p-4" style="height: 280px;">
                <canvas id="chartBookings"></canvas>
            </div>
        </div>
    </div>

    <!-- 3. Kendaraan Paling Sering Disewa -->
    <div class="col-lg-6">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h6 class="admin-card-title"><i class="bi bi-pie-chart-fill text-info me-2"></i>Armada Paling Sering Disewa</h6>
            </div>
            <div class="p-4" style="height: 280px;">
                <canvas id="chartTopCars"></canvas>
            </div>
        </div>
    </div>

    <!-- 4. Distribusi Status Transaksi -->
    <div class="col-lg-6">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h6 class="admin-card-title"><i class="bi bi-diagram-3-fill text-warning me-2"></i>Distribusi Status Pemesanan</h6>
            </div>
            <div class="p-4" style="height: 280px;">
                <canvas id="chartStatus"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================
     TABEL PEMESANAN TERBARU
     ========================================== -->
<div class="admin-card">
    <div class="admin-card-header">
        <h6 class="admin-card-title"><i class="bi bi-table text-primary me-2"></i>Pemesanan Terbaru Masuk</h6>
        <a href="<?= BASE_URL ?>/admin/pemesanan/index.php" class="btn btn-outline-primary btn-sm fw-semibold">
            Kelola Seluruh Pemesanan <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead>
                <tr>
                    <th>KODE BOOKING</th>
                    <th>PELANGGAN</th>
                    <th>KENDARAAN</th>
                    <th>JADWAL SEWA</th>
                    <th>TOTAL BIAYA</th>
                    <th>STATUS PESANAN</th>
                    <th>STATUS BAYAR</th>
                    <th class="text-end">TINDAKAN</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($recentOrders)): ?>
                    <?php foreach ($recentOrders as $ro): ?>
                        <tr>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $ro['id'] ?>" class="fw-bold text-primary text-decoration-none">
                                    <?= e($ro['kode_booking']) ?>
                                </a>
                                <small class="d-block text-muted"><?= format_tanggal($ro['created_at']) ?></small>
                            </td>
                            <td>
                                <strong class="text-dark d-block"><?= e($ro['nama_lengkap']) ?></strong>
                                <small class="text-muted"><i class="bi bi-whatsapp text-success me-1"></i><?= e($ro['no_telp']) ?></small>
                            </td>
                            <td>
                                <strong class="text-dark d-block"><?= e($ro['nama_mobil']) ?></strong>
                                <small class="text-muted"><?= e($ro['plat_nomor']) ?></small>
                            </td>
                            <td>
                                <span class="d-block text-dark"><?= date('d/m/Y', strtotime($ro['tgl_mulai'])) ?> - <?= date('d/m/Y', strtotime($ro['tgl_selesai'])) ?></span>
                                <small class="text-muted"><?= $ro['durasi_hari'] ?> Hari</small>
                            </td>
                            <td>
                                <strong class="text-primary"><?= format_rupiah($ro['total_biaya']) ?></strong>
                            </td>
                            <td>
                                <?= badge_status_pemesanan($ro['status']) ?>
                            </td>
                            <td>
                                <?php if ($ro['status'] === 'dibatalkan'): ?>
                                    <span class="badge bg-danger rounded-pill px-2 py-1 fs-8">Tidak Disetujui</span>
                                <?php elseif (!empty($ro['status_bayar'])): ?>
                                    <?= badge_status_pembayaran($ro['status_bayar']) ?>
                                <?php else: ?>
                                    <span class="badge bg-danger rounded-pill px-2 py-1 fs-8">Belum Bayar</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>/admin/pemesanan/detail.php?id=<?= $ro['id'] ?>" class="btn btn-outline-primary btn-sm px-2 py-1" title="Lihat & Kelola">
                                    <i class="bi bi-sliders"></i> Kelola
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Belum ada transaksi pemesanan dalam sistem.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Injection Data ke JavaScript untuk Chart.js -->
<script>
window.dashboardChartData = {
    revenueMonths: <?= json_encode($revMonths) ?>,
    revenueValues: <?= json_encode($revValues) ?>,
    bookingMonths: <?= json_encode($bookMonths) ?>,
    bookingCounts: <?= json_encode($bookCounts) ?>,
    carNames: <?= json_encode($carNames) ?>,
    carRentCounts: <?= json_encode($carRentCounts) ?>,
    statusLabels: <?= json_encode($statusLabels) ?>,
    statusCounts: <?= json_encode($statusCounts) ?>
};
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>

