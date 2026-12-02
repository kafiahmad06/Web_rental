-- ==============================================================
-- DATABASE APLIKASI RENTAL MOBIL FULL STACK
-- Nama Database: rental_mobilbaru
-- Kompatibel: MySQL 5.7+ / MariaDB 10.3+ / XAMPP phpMyAdmin
-- Dibuat secara profesional dengan relasi referensial lengkap
-- ==============================================================

CREATE DATABASE IF NOT EXISTS `rental_mobilbaru` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `rental_mobilbaru`;

SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- 1. Tabel: `pengaturan` (Informasi Website & Rental)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `pengaturan`;
CREATE TABLE `pengaturan` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nama_rental` VARCHAR(100) NOT NULL DEFAULT 'Autoria Car Rental',
  `slogan` VARCHAR(255) NOT NULL DEFAULT 'Solusi Sewa Mobil Aman, Nyaman, dan Terpercaya',
  `deskripsi` TEXT NULL,
  `alamat` TEXT NULL,
  `no_telp` VARCHAR(30) NULL,
  `no_wa` VARCHAR(30) NULL,
  `email` VARCHAR(100) NULL,
  `rekening_bank` TEXT NULL COMMENT 'JSON atau rincian rekening',
  `info_ewallet` TEXT NULL COMMENT 'JSON atau rincian e-wallet',
  `biaya_sopir_default` DECIMAL(12,2) NOT NULL DEFAULT 150000.00,
  `logo` VARCHAR(255) NULL,
  `syarat_ketentuan` TEXT NULL,
  `api_key_ai` VARCHAR(255) NULL COMMENT 'Google Gemini API Key Opsional',
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Tabel: `users` (Admin dan Pelanggan)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `no_telp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NULL,
  `no_ktp` VARCHAR(30) NULL,
  `foto_ktp` VARCHAR(255) NULL,
  `foto_profil` VARCHAR(255) NULL,
  `role` ENUM('admin', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
  `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  `last_login` DATETIME NULL,
  `login_count` INT(11) NOT NULL DEFAULT 0,
  `tgl_ubah_username` DATETIME NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_email` (`email`),
  INDEX `idx_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Tabel: `kategori_mobil` (Kategori Kendaraan)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `kategori_mobil`;
CREATE TABLE `kategori_mobil` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(50) NOT NULL,
  `slug` VARCHAR(50) NOT NULL UNIQUE,
  `deskripsi` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Tabel: `mobil` (Daftar Kendaraan)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `mobil`;
CREATE TABLE `mobil` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_kategori` INT(11) NOT NULL,
  `nama_mobil` VARCHAR(100) NOT NULL,
  `merek` VARCHAR(50) NOT NULL,
  `model` VARCHAR(50) NOT NULL,
  `tahun` INT(4) NOT NULL,
  `plat_nomor` VARCHAR(20) NOT NULL UNIQUE,
  `kapasitas` INT(3) NOT NULL COMMENT 'Jumlah kursi penumpang',
  `transmisi` ENUM('Manual', 'Otomatis') NOT NULL DEFAULT 'Otomatis',
  `bahan_bakar` ENUM('Bensin', 'Diesel', 'Hybrid', 'Listrik') NOT NULL DEFAULT 'Bensin',
  `warna` VARCHAR(30) NOT NULL,
  `harga_sewa` DECIMAL(12,2) NOT NULL COMMENT 'Harga sewa per hari',
  `biaya_sopir` DECIMAL(12,2) NOT NULL DEFAULT 150000.00,
  `fasilitas` TEXT NULL COMMENT 'AC, Audio, Bluetooth, Airbag, Camera 360, dll',
  `deskripsi` TEXT NULL,
  `gambar` TEXT NOT NULL COMMENT 'Nama file berkas lokal atau tautan URL eksternal',
  `status` ENUM('tersedia', 'disewa', 'perbaikan') NOT NULL DEFAULT 'tersedia',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_mobil_kategori` (`id_kategori`),
  INDEX `idx_mobil_status` (`status`),
  INDEX `idx_mobil_merek` (`merek`),
  INDEX `idx_mobil_harga` (`harga_sewa`),
  CONSTRAINT `fk_mobil_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_mobil` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Tabel: `pemesanan` (Transaksi Rental)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `pemesanan`;
CREATE TABLE `pemesanan` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `kode_booking` VARCHAR(30) NOT NULL UNIQUE,
  `id_user` INT(11) NOT NULL,
  `id_mobil` INT(11) NOT NULL,
  `tgl_mulai` DATE NOT NULL,
  `tgl_selesai` DATE NOT NULL,
  `durasi_hari` INT(4) NOT NULL,
  `jenis_layanan` ENUM('lepas_kunci', 'dengan_sopir') NOT NULL DEFAULT 'lepas_kunci',
  `total_sewa_mobil` DECIMAL(12,2) NOT NULL,
  `total_biaya_sopir` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_biaya` DECIMAL(12,2) NOT NULL,
  `alamat_penjemputan` TEXT NOT NULL,
  `catatan` TEXT NULL,
  `status` ENUM('menunggu_konfirmasi', 'dikonfirmasi', 'sedang_disewa', 'selesai', 'dibatalkan', 'ditolak') NOT NULL DEFAULT 'menunggu_konfirmasi',
  `catatan_admin` TEXT NULL,
  `alasan_pembatalan` TEXT NULL,
  `denda_pembatalan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tgl_pembatalan` DATETIME NULL,
  `notif_batal_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_pemesanan_user` (`id_user`),
  INDEX `idx_pemesanan_mobil` (`id_mobil`),
  INDEX `idx_pemesanan_status` (`status`),
  INDEX `idx_pemesanan_tgl` (`tgl_mulai`, `tgl_selesai`),
  CONSTRAINT `fk_pemesanan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pemesanan_mobil` FOREIGN KEY (`id_mobil`) REFERENCES `mobil` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Tabel: `pembayaran` (Pembayaran Transaksi)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `pembayaran`;
CREATE TABLE `pembayaran` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_pemesanan` INT(11) NOT NULL,
  `metode_pembayaran` ENUM('transfer_bank', 'ewallet', 'tunai') NOT NULL,
  `bank_tujuan` VARCHAR(50) NULL,
  `nama_pengirim` VARCHAR(100) NULL,
  `nomor_rekening_pengirim` VARCHAR(50) NULL,
  `jumlah_bayar` DECIMAL(12,2) NOT NULL,
  `bukti_pembayaran` VARCHAR(255) NULL,
  `tgl_bayar` DATETIME NULL,
  `status` ENUM('menunggu_verifikasi', 'diverifikasi', 'ditolak') NOT NULL DEFAULT 'menunggu_verifikasi',
  `catatan` TEXT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_pembayaran_pemesanan` (`id_pemesanan`),
  INDEX `idx_pembayaran_status` (`status`),
  CONSTRAINT `fk_pembayaran_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Tabel: `detail_pemesanan` (Rincian Item Pemesanan)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `detail_pemesanan`;
CREATE TABLE `detail_pemesanan` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_pemesanan` INT(11) NOT NULL,
  `id_mobil` INT(11) NOT NULL,
  `harga_per_hari` DECIMAL(12,2) NOT NULL,
  `durasi` INT(4) NOT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_detail_pemesanan` (`id_pemesanan`),
  CONSTRAINT `fk_detail_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_detail_mobil` FOREIGN KEY (`id_mobil`) REFERENCES `mobil` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Tabel: `ulasan` (Testimoni & Review Pelanggan)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `ulasan`;
CREATE TABLE `ulasan` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_pemesanan` INT(11) NOT NULL,
  `id_user` INT(11) NOT NULL,
  `id_mobil` INT(11) NOT NULL,
  `rating` INT(1) NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
  `komentar` TEXT NOT NULL,
  `status` ENUM('tampil', 'sembunyi') NOT NULL DEFAULT 'tampil',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_ulasan_mobil` (`id_mobil`),
  INDEX `idx_ulasan_user` (`id_user`),
  CONSTRAINT `fk_ulasan_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ulasan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ulasan_mobil` FOREIGN KEY (`id_mobil`) REFERENCES `mobil` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ==============================================================
-- DATA AWAL / SEED DATA
-- ==============================================================

-- 1. Pengaturan Rental
INSERT INTO `pengaturan` (`id`, `nama_rental`, `slogan`, `deskripsi`, `alamat`, `no_telp`, `no_wa`, `email`, `rekening_bank`, `info_ewallet`, `biaya_sopir_default`, `logo`, `syarat_ketentuan`, `api_key_ai`) VALUES
(1, 'Autoria Rental Car', 'Solusi Sewa Mobil Terlengkap, Nyaman, dan Terpercaya', 
'Autoria Car Rental menyediakan layanan sewa mobil lepas kunci maupun dengan sopir berpengalaman di seluruh area Jabodetabek dan sekitarnya. Armada kami selalu dalam kondisi prima, bersih, ber-AC dingin, dan diasuransikan demi kenyamanan perjalanan Anda.', 
'Jl. Sudirman No. 88, Kav. 5, Jakarta Selatan 12190', 
'021-5558899', '081234567890', 'info@autoriarental.com', 
'Bank BCA: 8830192831 a/n PT Autoria Rental Indonesia\nBank Mandiri: 137009823101 a/n PT Autoria Rental Indonesia\nBank BRI: 034101000123301 a/n PT Autoria Rental Indonesia',
'GoPay: 081234567890 (Autoria Official)\nOVO: 081234567890 (Autoria Official)\nDana: 081234567890 (Autoria Official)',
150000.00, 'logo.png',
'1. Penyewa wajib menyerahkan foto identitas asli (KTP & SIM A).\n2. Pembayaran uang muka minimal 50% atau lunas saat pemesanan dikonfirmasi.\n3. Biaya keterlambatan pengembalian mobil dikenakan denda Rp 50.000/jam.\n4. Mobil dilarang digunakan untuk tindak kriminal atau balapan liar.\n5. Layanan Lepas Kunci wajib melalui verifikasi data dan survei singkat.',
NULL);

-- 2. Data Pengguna (Admin & Pelanggan)
-- Password Admin: admin123 -> $2y$10$D0KUmThsF/dkuPDOfgWovOksRYyuTS60fJw27eAW57sHNV9Wzpjp.
-- Password User: user123  -> $2y$10$Sg5GrX3vyeR57LFJeTIVz.OzcPWxfSUn2S2V6bhI25WekxAxVXtLi
INSERT INTO `users` (`id`, `nama_lengkap`, `email`, `username`, `password`, `no_telp`, `alamat`, `no_ktp`, `foto_ktp`, `foto_profil`, `role`, `status`) VALUES
(1, 'Administrator Autoria', 'admin@rental.com', 'admin', '$2y$10$D0KUmThsF/dkuPDOfgWovOksRYyuTS60fJw27eAW57sHNV9Wzpjp.', '081234567890', 'Kantor Pusat Autoria, Jakarta', '3171012304900001', NULL, NULL, 'admin', 'aktif'),
(2, 'Budi Santoso', 'budi@gmail.com', 'budi', '$2y$10$Sg5GrX3vyeR57LFJeTIVz.OzcPWxfSUn2S2V6bhI25WekxAxVXtLi', '081399887766', 'Jl. Tebet Barat Dalam No. 15, Jakarta Selatan', '3174091208920002', NULL, NULL, 'pelanggan', 'aktif'),
(3, 'Siti Nurhaliza', 'siti@gmail.com', 'siti', '$2y$10$Sg5GrX3vyeR57LFJeTIVz.OzcPWxfSUn2S2V6bhI25WekxAxVXtLi', '081288776655', 'Jl. Menteng Atas Selatan No. 4, Jakarta Pusat', '3171052811950003', NULL, NULL, 'pelanggan', 'aktif');

-- 3. Kategori Mobil
INSERT INTO `kategori_mobil` (`id`, `nama_kategori`, `slug`, `deskripsi`) VALUES
(1, 'MPV (Multi-Purpose Vehicle)', 'mpv', 'Mobil keluarga lapang berkapasitas 7 penumpang, ideal untuk perjalanan keluarga dan liburan.'),
(2, 'SUV (Sport Utility Vehicle)', 'suv', 'Mobil tangguh berkarakter gagah yang nyaman di berbagai medan jalan dan perjalanan luar kota.'),
(3, 'Sedan Mewah & Elegan', 'sedan', 'Mobil bergaya premium dan nyaman untuk eksekutif, pertemuan bisnis, atau acara formal.'),
(4, 'City Car', 'city-car', 'Mobil kompak, lincah, irit bahan bakar, sangat pas untuk mobilitas perkotaan yang padat.'),
(5, 'Luxury & VIP', 'luxury', 'Armada prestisius untuk tamu VVIP, pernikahan mewah, dan kenyamanan kelas atas.');

-- 4. Data Mobil Lengkap
INSERT INTO `mobil` (`id`, `id_kategori`, `nama_mobil`, `merek`, `model`, `tahun`, `plat_nomor`, `kapasitas`, `transmisi`, `bahan_bakar`, `warna`, `harga_sewa`, `biaya_sopir`, `fasilitas`, `deskripsi`, `gambar`, `status`) VALUES
(1, 1, 'Toyota All New Avanza 1.5 G', 'Toyota', 'Avanza 1.5 G CVT', 2023, 'B 1428 KZF', 7, 'Otomatis', 'Bensin', 'Putih Mutiara', 450000.00, 150000.00, 
'AC Double Blower, Head Unit Touchscreen 9 Inch, Android Auto / Apple CarPlay, Dual SRS Airbags, Sensor Parkir & Kamera Mundur, USB Port di setiap baris', 
'Mobil keluarga terfavorit di Indonesia dengan suspensi nyaman, kabin luas dan hemat bahan bakar. Pilihan terbaik untuk liburan keluarga maupun operasional kerja sehari-hari.', 
'avanza.png', 'tersedia'),

(2, 1, 'Mitsubishi New Xpander Ultimate', 'Mitsubishi', 'Xpander Ultimate CVT', 2023, 'B 2911 PJA', 7, 'Otomatis', 'Bensin', 'Abu-abu Metalik', 500000.00, 150000.00, 
'Cruise Control, Wireless Charger, Keyless Entry & Push Start Button, AC Digital, Audio Steering Switch, Electric Parking Brake dengan Brake Assist', 
'Desain eksterior sporty dan modern dengan kenyamanan kabin layaknya ruang keluarga. Kedap suara sangat baik dan bagasi fleksibel.', 
'xpander.png', 'tersedia'),

(3, 1, 'Toyota Kijang Innova Zenix Hybrid', 'Toyota', 'Innova Zenix V Hybrid', 2024, 'B 1980 RTO', 7, 'Otomatis', 'Hybrid', 'Hitam Metalik', 850000.00, 175000.00, 
'Panoramic Retractable Sunroof, Captain Seat, Dual 10-Inch Rear Entertainment Screen, Toyota Safety Sense (TSS) 3.0, Mesin Hybrid Super Irit & Bertenaga', 
'Generasi terbaru Kijang Innova dengan platform TNGA dan mesin hybrid canggih. Memberikan kemewahan, kesenyapan, dan kenyamanan berkendara kelas premium.', 
'innova-zenix.png', 'tersedia'),

(4, 2, 'Honda All New HR-V RS Turbo', 'Honda', 'HR-V RS 1.5 VTEC Turbo', 2023, 'B 1024 BVC', 5, 'Otomatis', 'Bensin', 'Merah Ignite', 700000.00, 150000.00, 
'Honda SENSING, Panoramic Glass Roof, Hands-Free Power Tailgate, Leather Seats, 8 Airbags, Drive Mode (Sport/Normal/ECON)', 
'Compact SUV premium bertenaga turbo yang gesit dan stylish. Tampil percaya diri saat menyusuri jalanan kota maupun jalur luar kota.', 
'hrv.png', 'tersedia'),

(5, 2, 'Toyota Fortuner 2.8 VRZ GR Sport', 'Toyota', 'Fortuner 2.8 VRZ 4x2', 2023, 'B 2345 DFX', 7, 'Otomatis', 'Diesel', 'Hitam Metalik', 1100000.00, 200000.00, 
'Mesin 1GD-FTV 2.8L Diesel Turbo Bertenaga, Power Backdoor dengan Kick Sensor, Wireless Charger, Blind Spot Monitor, Leather Interior', 
'SUV tangguh legendaris berotot kekar. Sangat nyaman untuk perjalanan jauh, medan menanjak, dan memberikan rasa aman maksimal bagi penumpang.', 
'fortuner.png', 'tersedia'),

(6, 4, 'Honda Brio RS Urbanite', 'Honda', 'Brio RS 1.2 CVT', 2023, 'B 1672 TRK', 5, 'Otomatis', 'Bensin', 'Kuning Carnival', 350000.00, 125000.00, 
'Bodykit Sporty RS, Audio Touchscreen, Fog Lamp LED, Tweeter Speaker, Suspensi Lincah, Konsumsi BBM Sangat Irit (1:20 km/l)', 
'City car terlaris yang super lincah, mudah diparkir, dan sangat irit. Pilihan tepat untuk aktivitas harian di padatnya kota metropolitan.', 
'brio.png', 'tersedia'),

(7, 5, 'Toyota Alphard 2.5 G New Generation', 'Toyota', 'Alphard 2.5 G AT', 2023, 'B 1 VIP', 7, 'Otomatis', 'Bensin', 'Hitam Mewah', 2400000.00, 250000.00, 
'Executive Lounge Ottoman Captain Seat, Full Massage Seats, Double Moonroof, Ambient Lighting 64 Colors, JBL Premium Sound System 17 Speakers', 
'Standar kemewahan tertinggi kendaraan VIP. Memberikan privasi, kenyamanan tanpa kompromi, dan wibawa elegan untuk tamu penting dan momen istimewa Anda.', 
'alphard.png', 'tersedia'),

(8, 3, 'Hyundai Ioniq 5 Signature Long Range', 'Hyundai', 'Ioniq 5 Signature EV', 2024, 'B 2024 ELE', 5, 'Otomatis', 'Listrik', 'Gravity Gold Matte', 1200000.00, 175000.00, 
'100% Full Listrik (Jarak Tempuh 451 km), V2L (Vehicle-to-Load) Pengisi Daya Alat Elektronik, Vision Roof, Hyundai SmartSense Level 2 Autonomous, Zero Emission', 
'Mobil listrik futuristik dengan desain retro-modern berkelas dunia. Nikmati sensasi berkendara senyap, akselerasi instan, dan ramah lingkungan.', 
'ioniq5.png', 'tersedia');

-- 5. Data Transaksi Pemesanan Contoh
INSERT INTO `pemesanan` (`id`, `kode_booking`, `id_user`, `id_mobil`, `tgl_mulai`, `tgl_selesai`, `durasi_hari`, `jenis_layanan`, `total_sewa_mobil`, `total_biaya_sopir`, `total_biaya`, `alamat_penjemputan`, `catatan`, `status`, `catatan_admin`, `created_at`) VALUES
(1, 'TRX-20261101-0001', 2, 1, '2026-11-01', '2026-11-03', 2, 'lepas_kunci', 900000.00, 0.00, 900000.00, 'Jl. Tebet Barat Dalam No. 15, Jakarta Selatan', 'Tolong mobil diantar sebelum jam 8 pagi.', 'selesai', 'Transaksi selesai dengan baik. Mobil dikembalikan tepat waktu.', '2026-10-30 09:15:00'),
(2, 'TRX-20261104-0002', 3, 3, '2026-11-04', '2026-11-07', 3, 'dengan_sopir', 2550000.00, 525000.00, 3075000.00, 'Hotel Mulia Senayan, Jakarta Pusat', 'Perjalanan dinas ke Bandung & Bogor.', 'sedang_disewa', 'Driver: Pak Joko (0812-9988-1122). Mobil dalam perjalanan.', '2026-11-02 14:20:00'),
(3, 'TRX-20261105-0003', 2, 4, '2026-11-08', '2026-11-10', 2, 'lepas_kunci', 1400000.00, 0.00, 1400000.00, 'Bandara Soekarno-Hatta Terminal 3', 'Penjemputan di area parkir T3.', 'dikonfirmasi', 'Pembayaran telah diverifikasi. Jadwal siap.', '2026-11-04 11:00:00'),
(4, 'TRX-20261105-0004', 3, 7, '2026-11-12', '2026-11-13', 1, 'dengan_sopir', 2400000.00, 250000.00, 2650000.00, 'Kuningan City Mall Lobby Barat', 'Untuk acara VIP Wedding.', 'menunggu_konfirmasi', NULL, '2026-11-04 22:30:00');

-- 6. Data Pembayaran
INSERT INTO `pembayaran` (`id`, `id_pemesanan`, `metode_pembayaran`, `bank_tujuan`, `nama_pengirim`, `nomor_rekening_pengirim`, `jumlah_bayar`, `bukti_pembayaran`, `tgl_bayar`, `status`, `catatan`) VALUES
(1, 1, 'transfer_bank', 'Bank BCA', 'Budi Santoso', '8820129381', 900000.00, 'bukti_trx1.jpg', '2026-10-30 10:00:00', 'diverifikasi', 'Dana diterima via BCA mutasi.'),
(2, 2, 'transfer_bank', 'Bank Mandiri', 'Siti Nurhaliza', '137001928312', 3075000.00, 'bukti_trx2.jpg', '2026-11-02 15:00:00', 'diverifikasi', 'Pembayaran lunas via Mandiri.'),
(3, 3, 'ewallet', 'GoPay', 'Budi Santoso', '081399887766', 1400000.00, 'bukti_trx3.jpg', '2026-11-04 11:30:00', 'diverifikasi', 'Pembayaran via QRIS GoPay terverifikasi.'),
(4, 4, 'transfer_bank', 'Bank BCA', 'Siti Nurhaliza', '8820198821', 2650000.00, 'bukti_trx4.jpg', '2026-11-04 23:00:00', 'menunggu_verifikasi', 'Menunggu pengecekan mutasi bank.');

-- 7. Detail Pemesanan
INSERT INTO `detail_pemesanan` (`id`, `id_pemesanan`, `id_mobil`, `harga_per_hari`, `durasi`, `subtotal`, `created_at`) VALUES
(1, 1, 1, 450000.00, 2, 900000.00, '2026-10-30 09:15:00'),
(2, 2, 3, 850000.00, 3, 2550000.00, '2026-11-02 14:20:00'),
(3, 3, 4, 700000.00, 2, 1400000.00, '2026-11-04 11:00:00'),
(4, 4, 7, 2400000.00, 1, 2400000.00, '2026-11-04 22:30:00');

-- 8. Ulasan Pelanggan
INSERT INTO `ulasan` (`id`, `id_pemesanan`, `id_user`, `id_mobil`, `rating`, `komentar`, `status`, `created_at`) VALUES
(1, 1, 2, 1, 5, 'Pelayanan sangat memuaskan! Mobil All New Avanza masih sangat baru, harum, dan AC dingin sekali. Proses lepas kunci cepat tanpa ribet.', 'tampil', '2026-11-03 17:30:00'),
(2, 2, 3, 3, 5, 'Innova Zenix Hybrid sangat nyaman untuk perjalanan luar kota. Driver Pak Joko ramah, sopan, dan mengemudi dengan sangat hati-hati. Top markotop!', 'tampil', '2026-11-04 18:00:00'),
(3, 3, 2, 4, 5, 'Honda HR-V Turbo mantap banget untuk keliling Jakarta dan Bogor. Suspensi empuk, tarikan responsif, dan interior bersih tanpa bau asap rokok.', 'tampil', '2026-11-04 19:15:00'),
(4, NULL, 3, 7, 5, 'Sewa Alphard untuk acara pernikahan keluarga. Kondisi mobil luar biasa mewah, captain seat ottoman bekerja sempurna, tamu VIP kami sangat terkesan.', 'tampil', '2026-11-05 08:30:00'),
(5, NULL, 2, 5, 5, 'Fortuner GR Sport gagah dan bertenaga. Sangat recommended untuk sewa jangka panjang maupun perjalanan dinas penting. CS sangat komunikatif 24 jam.', 'tampil', '2026-11-05 09:00:00');
