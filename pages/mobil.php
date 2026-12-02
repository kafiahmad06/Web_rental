<?php
/**
 * Halaman Katalog Mobil & Filter Lengkap
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

// Sinkronkan status armada mobil
sinkronkan_status_mobil_rental();

// Ambil parameter filter dari GET
$search_q     = trim($_GET['q'] ?? '');
$filter_kat   = trim($_GET['kategori'] ?? '');
$filter_trans = trim($_GET['transmisi'] ?? '');
$filter_kursi = trim($_GET['kapasitas'] ?? '');
$filter_max_price = trim($_GET['max_harga'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$tgl_mulai   = trim($_GET['tgl_mulai'] ?? '');
$tgl_selesai = trim($_GET['tgl_selesai'] ?? '');

// Ambil Kategori untuk dropdown filter
try {
    $stmtKat = $pdo->query("SELECT * FROM kategori_mobil ORDER BY nama_kategori ASC");
    $kategori_list = $stmtKat->fetchAll();
} catch (Exception $e) {
    $kategori_list = [];
}

// Bangun query SQL dinamis
$sql = "
    SELECT m.*, k.nama_kategori 
    FROM mobil m
    LEFT JOIN kategori_mobil k ON m.id_kategori = k.id
    WHERE 1=1
";
$params = [];

// 1. Filter Pencarian Nama / Merek / Model
if (!empty($search_q)) {
    $sql .= " AND (m.nama_mobil LIKE :search OR m.merek LIKE :search OR m.model LIKE :search)";
    $params[':search'] = '%' . $search_q . '%';
}

// 2. Filter Kategori
if (!empty($filter_kat)) {
    $sql .= " AND m.id_kategori = :kat";
    $params[':kat'] = $filter_kat;
}

// 3. Filter Transmisi
if (!empty($filter_trans)) {
    $sql .= " AND m.transmisi = :trans";
    $params[':trans'] = $filter_trans;
}

// 4. Filter Kapasitas Kursi
if (!empty($filter_kursi)) {
    $sql .= " AND m.kapasitas >= :kursi";
    $params[':kursi'] = (int)$filter_kursi;
}

// 5. Filter Maksimal Harga
if (!empty($filter_max_price)) {
    $sql .= " AND m.harga_sewa <= :max_harga";
    $params[':max_harga'] = (float)$filter_max_price;
}

// 6. Filter Status Fisik
if (!empty($filter_status)) {
    $sql .= " AND m.status = :status";
    $params[':status'] = $filter_status;
} else {
    // Sembunyikan mobil dalam perbaikan secara default jika tidak dicari khusus
    $sql .= " AND m.status != 'perbaikan'";
}

// 7. Filter Ketersediaan Rentang Tanggal
if (!empty($tgl_mulai) && !empty($tgl_selesai)) {
    // Kecualikan mobil yang sudah dipesan pada rentang tanggal tersebut
    $sql .= " AND m.id NOT IN (
        SELECT id_mobil FROM pemesanan 
        WHERE status NOT IN ('dibatalkan', 'ditolak')
        AND (:filter_mulai <= tgl_selesai AND :filter_selesai >= tgl_mulai)
    )";
    $params[':filter_mulai'] = $tgl_mulai;
    $params[':filter_selesai'] = $tgl_selesai;
}

$sql .= " ORDER BY m.harga_sewa ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $daftar_mobil = $stmt->fetchAll();
} catch (PDOException $e) {
    $daftar_mobil = [];
}

$page_title = 'Daftar Armada Mobil Rental';
include __DIR__ . '/../includes/header.php';
?>

<div class="bg-primary text-white py-4 mb-4">
    <div class="container">
        <h2 class="fw-extrabold mb-1">Katalog Armada Mobil</h2>
        <p class="text-light opacity-75 small mb-0">Temukan kendaraan terbaik dengan performa prima, bersih, dan siap jalan</p>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        <!-- SIDEBAR FILTER -->
        <div class="col-lg-3">
            <!-- Tombol Toggle Filter untuk Tampilan Layar HP / Mobile -->
            <button class="btn btn-outline-primary d-lg-none w-100 mb-3 py-2 fw-semibold d-flex align-items-center justify-content-between shadow-xs rounded-3" type="button" data-bs-toggle="collapse" data-bs-target="#mobileFilterCollapse" aria-expanded="false" aria-controls="mobileFilterCollapse">
                <span><i class="bi bi-funnel-fill text-primary me-2"></i>Filter & Cari Mobil</span>
                <span class="badge bg-primary rounded-pill"><?= (!empty($search_q) || !empty($filter_kat) || !empty($filter_trans) || !empty($tgl_mulai)) ? 'Aktif' : 'Buka' ?></span>
            </button>

            <div class="collapse d-lg-block" id="mobileFilterCollapse">
                <div class="card border shadow-sm rounded-3 p-4 filter-sidebar-card">
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-funnel text-primary me-2"></i>Filter Mobil</h5>
                        <a href="<?= BASE_URL ?>/pages/mobil.php" class="small text-danger text-decoration-none">Reset</a>
                    </div>

                <form action="<?= BASE_URL ?>/pages/mobil.php" method="GET">
                    <!-- Kata Kunci -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Cari Kendaraan</label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" name="q" value="<?= e($search_q) ?>" placeholder="Avanza, Innova, HRV...">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
                        </div>
                    </div>

                    <!-- Rentang Tanggal Sewa -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Tanggal Mulai</label>
                        <input type="date" class="form-control form-control-sm" name="tgl_mulai" value="<?= e($tgl_mulai) ?>" min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Tanggal Kembali</label>
                        <input type="date" class="form-control form-control-sm" name="tgl_selesai" value="<?= e($tgl_selesai) ?>" min="<?= date('Y-m-d') ?>">
                    </div>

                    <!-- Kategori -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Kategori Mobil</label>
                        <select class="form-select form-select-sm" name="kategori">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($kategori_list as $kat): ?>
                                <option value="<?= $kat['id'] ?>" <?= ($filter_kat == $kat['id']) ? 'selected' : '' ?>>
                                    <?= e($kat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Transmisi -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Transmisi</label>
                        <select class="form-select form-select-sm" name="transmisi">
                            <option value="">Semua Transmisi</option>
                            <option value="Otomatis" <?= ($filter_trans === 'Otomatis') ? 'selected' : '' ?>>Otomatis (Matic)</option>
                            <option value="Manual" <?= ($filter_trans === 'Manual') ? 'selected' : '' ?>>Manual</option>
                        </select>
                    </div>

                    <!-- Kapasitas Penumpang -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Kapasitas Kursi</label>
                        <select class="form-select form-select-sm" name="kapasitas">
                            <option value="">Semua Kapasitas</option>
                            <option value="5" <?= ($filter_kursi === '5') ? 'selected' : '' ?>>Minimal 5 Kursi</option>
                            <option value="7" <?= ($filter_kursi === '7') ? 'selected' : '' ?>>Minimal 7 Kursi</option>
                        </select>
                    </div>

                    <!-- Maksimal Harga Sewa -->
                    <div class="mb-4">
                        <label class="form-label small fw-semibold text-secondary">Maks. Harga Sewa/Hari</label>
                        <select class="form-select form-select-sm" name="max_harga">
                            <option value="">Semua Harga</option>
                            <option value="500000" <?= ($filter_max_price === '500000') ? 'selected' : '' ?>><= Rp 500.000</option>
                            <option value="1000000" <?= ($filter_max_price === '1000000') ? 'selected' : '' ?>><= Rp 1.000.000</option>
                            <option value="2000000" <?= ($filter_max_price === '2000000') ? 'selected' : '' ?>><= Rp 2.000.000</option>
                        </select>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-sm fw-bold">
                            <i class="bi bi-funnel-fill me-1"></i> Terapkan Filter
                        </button>
                    </div>
                </form>
                </div>
            </div>
        </div>

        <!-- DAFTAR MOBIL HASIL FILTER -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="fw-bold mb-0 text-dark">
                        Ditemukan <span class="text-primary"><?= count($daftar_mobil) ?></span> Mobil
                    </h5>
                    <?php if (!empty($tgl_mulai) && !empty($tgl_selesai)): ?>
                        <small class="text-success"><i class="bi bi-calendar-check me-1"></i>Filter tanggal: <?= format_tanggal($tgl_mulai) ?> s/d <?= format_tanggal($tgl_selesai) ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($daftar_mobil)): ?>
                <div class="row g-4">
                    <?php foreach ($daftar_mobil as $mobil): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="car-card">
                                <div class="car-card-img-wrapper">
                                    <span class="car-status-badge">
                                        <?= badge_status_mobil($mobil['status']) ?>
                                    </span>
                                    <span class="car-category-badge">
                                        <?= e($mobil['nama_kategori'] ?? 'Rental') ?>
                                    </span>
                                    <img src="<?= get_car_image($mobil['gambar']) ?>" alt="<?= e($mobil['nama_mobil']) ?>" loading="lazy" referrerpolicy="no-referrer">
                                </div>

                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <div class="mb-2">
                                        <span class="text-muted small fw-semibold text-uppercase"><?= e($mobil['merek']) ?> • <?= e($mobil['tahun']) ?></span>
                                        <h6 class="fw-bold text-dark mb-1 text-truncate" title="<?= e($mobil['nama_mobil']) ?>">
                                            <?= e($mobil['nama_mobil']) ?>
                                        </h6>
                                    </div>

                                    <div class="car-specs-grid py-2 my-2">
                                        <div class="spec-item">
                                            <i class="bi bi-people-fill"></i>
                                            <span><?= $mobil['kapasitas'] ?> Kursi</span>
                                        </div>
                                        <div class="spec-item">
                                            <i class="bi bi-gear-fill"></i>
                                            <span><?= e($mobil['transmisi']) ?></span>
                                        </div>
                                        <div class="spec-item">
                                            <i class="bi bi-fuel-pump-fill"></i>
                                            <span><?= e($mobil['bahan_bakar']) ?></span>
                                        </div>
                                        <div class="spec-item">
                                            <i class="bi bi-palette-fill"></i>
                                            <span><?= e($mobil['warna']) ?></span>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center justify-content-between mt-auto pt-2">
                                        <div>
                                            <span class="text-muted fs-8 d-block">Harga / Hari</span>
                                            <span class="fs-6 fw-bold text-primary"><?= format_rupiah($mobil['harga_sewa']) ?></span>
                                        </div>
                                        <div class="d-flex gap-1">
                                            <a href="<?= BASE_URL ?>/pages/detail_mobil.php?id=<?= $mobil['id'] ?><?= !empty($tgl_mulai) ? '&tgl_mulai='.$tgl_mulai.'&tgl_selesai='.$tgl_selesai : '' ?>" class="btn btn-outline-secondary btn-sm px-2" title="Detail">
                                                Detail
                                            </a>
                                            <?php if ($mobil['status'] === 'tersedia'): ?>
                                                <?php if (is_admin()): ?>
                                                    <a href="<?= BASE_URL ?>/admin/mobil/edit.php?id=<?= $mobil['id'] ?>" class="btn btn-outline-primary btn-sm px-2" title="Kelola Armada Mobil di Panel Admin">
                                                        <i class="bi bi-gear-fill me-1"></i>Kelola
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?= BASE_URL ?>/pages/pemesanan.php?mobil_id=<?= $mobil['id'] ?><?= !empty($tgl_mulai) ? '&tgl_mulai='.$tgl_mulai.'&tgl_selesai='.$tgl_selesai : '' ?>" class="btn btn-primary btn-sm px-2">
                                                        Pesan
                                                    </a>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <button class="btn btn-secondary btn-sm px-2" disabled>
                                                    Penuh
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card border-0 bg-light p-5 text-center rounded-3">
                    <i class="bi bi-car-front fs-1 text-muted mb-3"></i>
                    <h5 class="fw-bold text-dark">Tidak Ada Mobil yang Cocok</h5>
                    <p class="text-secondary small mb-3">Coba ubah kata kunci pencarian, rentang tanggal, atau reset filter Anda.</p>
                    <div>
                        <a href="<?= BASE_URL ?>/pages/mobil.php" class="btn btn-primary btn-sm px-4">
                            Tampilkan Seluruh Mobil
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
