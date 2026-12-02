<?php
/**
 * Konfigurasi Database MySQL menggunakan PDO
 * Database Name: rental_mobilbaru
 * Server: XAMPP / Localhost
 */

$db_host = 'localhost';
$db_port = '3306';
$db_name = 'rental_mobilbaru';
$db_user = 'root';
$db_pass = '';

try {
    $dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ];
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);

    // Auto-upgrade kolom agar mendukung URL panjang (TEXT) & ulasan fleksibel (id_pemesanan boleh NULL)
    try {
        $pdo->exec("ALTER TABLE `mobil` MODIFY COLUMN `gambar` TEXT NOT NULL");
    } catch (Throwable $t) {
        // Abaikan jika tabel mobil belum di-import
    }
    try {
        $pdo->exec("ALTER TABLE `ulasan` MODIFY COLUMN `id_pemesanan` INT(11) NULL");
    } catch (Throwable $t) {
        // Abaikan jika tabel ulasan belum di-import
    }
    try {
        $countReviews = $pdo->query("SELECT COUNT(*) FROM `ulasan`")->fetchColumn();
        if ($countReviews < 3) {
            $pdo->exec("
                INSERT INTO `ulasan` (`id_pemesanan`, `id_user`, `id_mobil`, `rating`, `komentar`, `status`) VALUES
                (NULL, 2, 4, 5, 'Honda HR-V Turbo mantap banget untuk keliling Jakarta dan luar kota. Suspensi empuk, tarikan responsif, dan interior bersih tanpa bau asap rokok.', 'tampil'),
                (NULL, 3, 7, 5, 'Sewa Alphard VIP untuk acara keluarga. Kondisi mobil luar biasa mewah, captain seat ottoman bekerja sempurna, tamu VIP kami sangat terkesan.', 'tampil'),
                (NULL, 2, 5, 5, 'Fortuner GR Sport gagah dan bertenaga. Sangat recommended untuk sewa jangka panjang maupun dinas. CS sangat komunikatif 24 jam.', 'tampil')
            ");
        }
    } catch (Throwable $t) {
        // Abaikan jika tabel belum ada
    }
} catch (PDOException $e) {
    // Tampilan pesan ramah saat database belum dibuat / belum di-import
    die('
    <div style="font-family: Arial, sans-serif; max-width: 650px; margin: 60px auto; padding: 25px; border-left: 5px solid #dc3545; background: #fff5f5; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.08);">
        <h2 style="color: #dc3545; margin-top: 0;">Gagal Terhubung ke Database MySQL!</h2>
        <p><strong>Pesan Kesalahan:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>
        <hr style="border: none; border-top: 1px solid #f5c6cb; margin: 15px 0;">
        <h4 style="margin-bottom: 8px; color: #333;">Langkah Pemecahan Masalah (XAMPP):</h4>
        <ol style="color: #555; line-height: 1.6; padding-left: 20px;">
            <li>Buka <strong>XAMPP Control Panel</strong> dan pastikan modul <strong>Apache</strong> dan <strong>MySQL</strong> berstatus <strong>Running</strong> (hijau).</li>
            <li>Buka browser dan akses <a href="http://localhost/phpmyadmin" target="_blank" style="color: #0d6efd;">http://localhost/phpmyadmin</a>.</li>
            <li>Buat database baru dengan nama: <code style="background: #e9ecef; padding: 2px 6px; border-radius: 4px;">rental_mobilbaru</code></li>
            <li>Import file <code style="background: #e9ecef; padding: 2px 6px; border-radius: 4px;">rental_mobilbaru.sql</code> yang ada di folder root proyek ini.</li>
            <li>Refresh halaman ini setelah database berhasil di-import.</li>
        </ol>
    </div>
    ');
}
