<?php
/**
 * Halaman Kontak & Lokasi Rental
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pesan = trim($_POST['pesan'] ?? '');

    if (!empty($nama) && !empty($email) && !empty($pesan)) {
        $sent = true;
        set_flash('success', 'Terima kasih, <strong>' . e($nama) . '</strong>! Pesan Anda telah kami terima. Tim kami akan segera menghubungi Anda.');
    }
}

$page_title = 'Hubungi Kami - ' . get_setting('nama_rental');
include __DIR__ . '/../includes/header.php';
?>

<div class="bg-primary text-white py-5 mb-5">
    <div class="container text-center py-3">
        <span class="badge bg-info text-dark px-3 py-2 rounded-pill fw-bold mb-3">LAYANAN PELANGGAN</span>
        <h1 class="display-5 fw-extrabold mb-3">Hubungi Tim Kami</h1>
        <p class="lead opacity-75 mx-auto" style="max-width: 600px;">
            Ada pertanyaan mengenai armada, tarif khusus, atau kustomisasi jadwal perjalanan? Kami siap membantu 24/7.
        </p>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-5">
        <!-- Informasi Kontak & Alamat -->
        <div class="col-lg-5">
            <h4 class="fw-bold text-dark mb-4">Informasi Kantor Rental</h4>

            <div class="card border shadow-sm rounded-3 p-4 mb-3">
                <div class="d-flex gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-3 p-3 fs-4">
                        <i class="bi bi-geo-alt-fill"></i>
                    </span>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Alamat Kantor Pusat</h6>
                        <p class="text-secondary small mb-0"><?= nl2br(e(get_setting('alamat'))) ?></p>
                    </div>
                </div>
            </div>

            <div class="card border shadow-sm rounded-3 p-4 mb-3">
                <div class="d-flex gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-3 p-3 fs-4">
                        <i class="bi bi-whatsapp"></i>
                    </span>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Layanan WhatsApp (Fast Response)</h6>
                        <p class="text-secondary small mb-2"><?= e(get_setting('no_wa')) ?> (24 Jam)</p>
                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', get_setting('no_wa')) ?>?text=Halo%20Autoria%20Rental" target="_blank" class="btn btn-outline-success btn-sm px-3 rounded-pill fw-semibold">
                            Chat Langsung Sekarang
                        </a>
                    </div>
                </div>
            </div>

            <div class="card border shadow-sm rounded-3 p-4 mb-3">
                <div class="d-flex gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center bg-warning bg-opacity-10 text-warning rounded-3 p-3 fs-4">
                        <i class="bi bi-telephone-fill"></i>
                    </span>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Telepon Kantor & Email</h6>
                        <p class="text-secondary small mb-1">Telp: <?= e(get_setting('no_telp')) ?></p>
                        <p class="text-secondary small mb-0">Email: <?= e(get_setting('email')) ?></p>
                    </div>
                </div>
            </div>

            <div class="card border shadow-sm rounded-3 p-4 bg-light">
                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-clock-fill text-primary me-2"></i>Jam Operasional</h6>
                <div class="d-flex justify-content-between small text-secondary mb-1">
                    <span>Senin - Minggu (Armada & Darurat):</span>
                    <strong class="text-success">24 Jam Penuh</strong>
                </div>
                <div class="d-flex justify-content-between small text-secondary">
                    <span>Administrasi Kantor:</span>
                    <span>07.00 - 22.00 WIB</span>
                </div>
            </div>
        </div>

        <!-- Form Kirim Pesan -->
        <div class="col-lg-7">
            <div class="card border shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <h4 class="fw-bold text-dark mb-2">Kirim Pesan Langsung</h4>
                <p class="text-secondary small mb-4">Silakan tinggalkan pesan Anda, tim customer service kami akan merespons dalam waktu singkat.</p>

                <form action="<?= BASE_URL ?>/pages/kontak.php" method="POST">
                    <?= csrf_input() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nama" class="form-label small fw-semibold text-secondary">Nama Lengkap *</label>
                            <input type="text" class="form-control" id="nama" name="nama" required placeholder="Nama Anda" value="<?= e(current_user()['nama_lengkap'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label small fw-semibold text-secondary">Alamat Email *</label>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="nama@email.com" value="<?= e(current_user()['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-12">
                            <label for="subjek" class="form-label small fw-semibold text-secondary">Subjek Pertanyaan</label>
                            <input type="text" class="form-control" id="subjek" name="subjek" placeholder="Contoh: Pertanyaan sewa bulanan / drop off bandara">
                        </div>
                        <div class="col-md-12">
                            <label for="pesan" class="form-label small fw-semibold text-secondary">Isi Pesan *</label>
                            <textarea class="form-control" id="pesan" name="pesan" rows="5" required placeholder="Tuliskan pesan atau pertanyaan Anda di sini..."></textarea>
                        </div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary py-2 fw-bold">
                            <i class="bi bi-send-fill me-2"></i> Kirim Pesan Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

