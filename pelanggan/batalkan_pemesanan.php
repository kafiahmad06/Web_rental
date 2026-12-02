<?php
/**
 * Pelanggan - Proses Pembatalan Pemesanan Mobil & Perhitungan Denda
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

require_login();

// Admin tidak dapat membatalkan lewat alur pelanggan
if (is_admin()) {
    header('Location: ' . BASE_URL . '/admin/pemesanan/index.php');
    exit;
}

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/pelanggan/riwayat.php');
    exit;
}

verify_csrf();

$id_pemesanan    = (int)($_POST['id_pemesanan'] ?? 0);
$kategori_alasan = trim($_POST['kategori_alasan'] ?? '');
$alasan_detail   = trim($_POST['alasan_detail'] ?? '');
$setuju_denda    = isset($_POST['setuju_denda']) ? 1 : 0;
$redirect_to     = trim($_POST['redirect_to'] ?? BASE_URL . '/pelanggan/riwayat.php');

if ($id_pemesanan <= 0) {
    set_flash('danger', 'ID Pemesanan tidak valid.');
    header('Location: ' . $redirect_to);
    exit;
}

try {
    // Ambil data pemesanan
    $stmt = $pdo->prepare("
        SELECT p.*, m.nama_mobil 
        FROM pemesanan p
        JOIN mobil m ON p.id_mobil = m.id
        WHERE p.id = ? AND p.id_user = ? 
        LIMIT 1
    ");
    $stmt->execute([$id_pemesanan, $user['id']]);
    $p = $stmt->fetch();

    if (!$p) {
        set_flash('danger', 'Pesanan tidak ditemukan atau Anda tidak memiliki akses ke pesanan tersebut.');
        header('Location: ' . $redirect_to);
        exit;
    }

    // Validasi status yang boleh dibatalkan
    if (!in_array($p['status'], ['menunggu_konfirmasi', 'dikonfirmasi'])) {
        set_flash('warning', 'Pesanan ini tidak dapat dibatalkan karena statusnya sudah <strong>' . ucfirst(str_replace('_', ' ', $p['status'])) . '</strong>.');
        header('Location: ' . $redirect_to);
        exit;
    }

    // Validasi alasan pembatalan
    if (empty($kategori_alasan)) {
        set_flash('danger', 'Silakan pilih kategori alasan pembatalan.');
        header('Location: ' . $redirect_to);
        exit;
    }

    if (empty($alasan_detail)) {
        set_flash('danger', 'Mohon isi penjelasan alasan pembatalan Anda.');
        header('Location: ' . $redirect_to);
        exit;
    }

    if (!$setuju_denda) {
        set_flash('danger', 'Anda wajib mencentang persetujuan pemotongan denda/fee pembatalan sebelum membatalkan pesanan.');
        header('Location: ' . $redirect_to);
        exit;
    }

    // Hitung besaran denda pembatalan
    $denda = hitung_denda_pembatalan($p['status'], $p['total_biaya']);

    // Format teks alasan lengkap
    $kategori_label = ucwords(str_replace('_', ' ', $kategori_alasan));
    $alasan_lengkap = '[' . $kategori_label . '] ' . $alasan_detail;
    $denda_format   = format_rupiah($denda);

    // Jalankan transaksi database
    $pdo->beginTransaction();

    // Pastikan kolom pembatalan siap
    cek_migrasi_kolom_pembatalan();

    // 1. Update status pemesanan menjadi dibatalkan & aktifkan notifikasi untuk admin
    $stmtUp = $pdo->prepare("
        UPDATE pemesanan 
        SET status = 'dibatalkan',
            alasan_pembatalan = :alasan,
            denda_pembatalan = :denda,
            tgl_pembatalan = NOW(),
            notif_batal_admin = 1,
            catatan_admin = CONCAT(
                COALESCE(catatan_admin, ''), 
                IF(catatan_admin IS NULL OR catatan_admin = '', '', ' | '), 
                'Dibatalkan Pelanggan: ', :alasan_singkat, 
                ' (Denda: ', :denda_rp, ')'
            )
        WHERE id = :id AND id_user = :uid
    ");
    $stmtUp->execute([
        ':alasan'         => $alasan_lengkap,
        ':denda'          => $denda,
        ':alasan_singkat' => $kategori_label,
        ':denda_rp'       => $denda_format,
        ':id'             => $p['id'],
        ':uid'            => $user['id']
    ]);

    // 2. Otomatis tolak / batalkan pembayaran (otomatis pembayaran tidak disetujui)
    $stmtCekPay = $pdo->prepare("SELECT id FROM pembayaran WHERE id_pemesanan = ? LIMIT 1");
    $stmtCekPay->execute([$p['id']]);
    $existingPay = $stmtCekPay->fetch();

    if ($existingPay) {
        $stmtBatalPay = $pdo->prepare("
            UPDATE pembayaran 
            SET status = 'ditolak', 
                catatan = CONCAT(
                    COALESCE(catatan, ''), 
                    IF(catatan IS NULL OR catatan = '', '', ' | '), 
                    'Pembayaran otomatis tidak disetujui/ditolak karena pemesanan dibatalkan pelanggan (Denda: ', :denda_rp, ')'
                )
            WHERE id_pemesanan = :id_pemesanan
        ");
        $stmtBatalPay->execute([
            ':denda_rp'     => $denda_format,
            ':id_pemesanan' => $p['id']
        ]);
    } else {
        $stmtInsPay = $pdo->prepare("
            INSERT INTO pembayaran (id_pemesanan, metode_pembayaran, jumlah_bayar, status, catatan)
            VALUES (:id_pemesanan, 'transfer_bank', :jumlah_bayar, 'ditolak', :catatan)
        ");
        $stmtInsPay->execute([
            ':id_pemesanan' => $p['id'],
            ':jumlah_bayar' => $p['total_biaya'],
            ':catatan'      => 'Pembayaran otomatis tidak disetujui karena pemesanan telah dibatalkan pelanggan (Denda: ' . $denda_format . ')'
        ]);
    }

    // 3. Kembalikan status armada mobil agar siap disewa pelanggan lain
    $pdo->prepare("UPDATE mobil SET status = 'tersedia' WHERE id = ?")->execute([$p['id_mobil']]);
    sinkronkan_status_mobil_rental($p['id_mobil']);

    $pdo->commit();

    set_flash('warning', 'Pesanan <strong>#' . e($p['kode_booking']) . '</strong> berhasil dibatalkan. Sesuai kebijakan sewa, Anda dikenakan <strong>denda pembatalan sebesar ' . $denda_format . '</strong>.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Gagal memproses pembatalan: ' . $e->getMessage());
}

header('Location: ' . BASE_URL . '/pelanggan/riwayat.php?status=dibatalkan');
exit;

