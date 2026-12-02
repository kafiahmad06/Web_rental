# APLIKASI WEB RENTAL MOBIL FULL STACK (AUTORIA RENTAL CAR)

Aplikasi website **Rental Mobil Full Stack** modern, profesional, dan responsif yang dibangun menggunakan **PHP Native (PDO)**, **MySQL**, **Bootstrap 5.3**, **Bootstrap Icons**, dan **Chart.js**. Aplikasi dirancang dengan pemisahan peran yang jelas antara **Frontend Pelanggan** dan **Dashboard Admin**.

---

## 1. Teknologi & Arsitektur

- **Backend:** PHP Native 8.x (Modular, Object-Oriented PDO Database Driver).
- **Database:** MySQL / MariaDB (Database: `rental_mobilbaru`).
- **Frontend:** HTML5, CSS3 kustom (Tema Biru Tua & Aksen Biru Muda), JavaScript Modern (ES6+).
- **Framework CSS:** Bootstrap 5.3.3.
- **Icon Pack:** Bootstrap Icons 1.11.3.
- **Grafik & Visualisasi:** Chart.js 4.4.2 (Tren Pendapatan, Jumlah Pemesanan, Armada Terpopuler, Distribusi Status).
- **Web Server:** Apache (XAMPP).

---

## 2. Kredensial Akun Pengujian (Demo Login)

Aplikasi telah dilengkapi tombol **1-Klik Isi Form Login** di halaman masuk (`auth/login.php`). Anda juga dapat mengetikkan akun berikut secara manual:

| Peran (Role) | Username | Email | Kata Sandi (Password) | Hak Akses |
|---|---|---|---|---|
| **Administrator** | `admin` | `admin@rental.com` | `admin123` | Akses penuh Panel Admin (`/admin/dashboard.php`) |
| **Pelanggan 1** | `budi` | `budi@gmail.com` | `user123` | Pemesanan, Upload Bukti, Riwayat, Ulasan |
| **Pelanggan 2** | `siti` | `siti@gmail.com` | `user123` | Pemesanan, Upload Bukti, Riwayat, Ulasan |

*Catatan: Seluruh kata sandi dienkripsi dengan standar keamanan industri `password_hash()` menggunakan algoritma BCRYPT.*

---

## 3. Panduan Instalasi Menggunakan XAMPP

### Langkah 1: Tempatkan Folder Proyek di XAMPP
Pastikan folder proyek ini berada di dalam direktori `htdocs` XAMPP Anda.
Contoh jalur:
`C:\xampp\htdocs\web Rental` atau `C:\xampp\htdocs\rental_mobil`

### Langkah 2: Jalankan Layanan Apache & MySQL
1. Buka aplikasi **XAMPP Control Panel**.
2. Klik tombol **Start** pada modul **Apache**.
3. Klik tombol **Start** pada modul **MySQL**.
4. Pastikan kedua modul berubah warna menjadi **hijau (Running)**.

### Langkah 3: Import Database melalui phpMyAdmin
1. Buka browser web (Google Chrome / Edge / Firefox) dan akses:
   [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
2. Klik menu **Databases** (atau **Basis Data**) pada navigasi atas.
3. Pada kolom *Create database*, masukkan nama:
   `rental_mobilbaru`
   lalu klik **Create**.
4. Klik database `rental_mobilbaru` yang baru dibuat di panel sebelah kiri.
5. Klik tab **Import** pada menu atas.
6. Klik tombol **Choose File** (Pilih Berkas), lalu pilih file:
   `rental_mobilbaru.sql`
   yang berada di dalam folder root proyek ini.
7. Gulir ke bawah dan klik tombol **Import** (atau **Kirim**).
8. Tunggu hingga muncul notifikasi hijau tanda seluruh tabel dan data sampel berhasil di-import.

### Langkah 4: Akses Aplikasi di Browser
Buka peramban dan akses alamat lokal sesuai nama folder:
- **Halaman Utama (Frontend Pelanggan):**
  `http://localhost/web%20Rental/`
- **Halaman Masuk (Login):**
  `http://localhost/web%20Rental/auth/login.php`
- **Halaman Dashboard Admin:**
  `http://localhost/web%20Rental/admin/dashboard.php`

---

## 4. Struktur Folder & Organisasi Kode

```text
web Rental/
├── index.php                          # Entry point: memuat halaman beranda
├── rental_mobilbaru.sql               # File skema database & data sampel
├── README.md                          # Panduan instalasi dan dokumentasi sistem
│
├── config/
│   ├── app.php                        # Inisialisasi session aman & auto-detect BASE_URL
│   ├── database.php                   # Koneksi PDO MySQL & penanganan error koneksi
│   └── functions.php                  # Helper: CSRF, format rupiah/tanggal, proteksi XSS,
│                                      # cek ketersediaan mobil (cegah double booking), upload
│
├── assets/
│   ├── css/
│   │   ├── style.css                  # Desain tema navy blue, hero, kartu mobil, print invoice
│   │   └── admin.css                  # Desain dashboard admin, sidebar responsif, statistik
│   ├── js/
│   │   ├── main.js                    # Kalkulator biaya realtime, tanggal sewa, preview upload
│   │   └── admin.js                   # Integrasi 4 grafik Chart.js & toggle sidebar mobile
│   ├── images/                        # Logo SVG, ilustrasi hero, default car & avatar
│   └── uploads/
│       ├── cars/                      # Foto kendaraan rental
│       ├── payments/                  # Berkas bukti transfer pembayaran
│       ├── profiles/                  # Foto profil pelanggan & admin
│       └── documents/                 # Berkas identitas KTP
│
├── includes/
│   ├── header.php                     # Header frontend pelanggan & flash alert
│   ├── navbar.php                     # Navigasi atas dengan status login dinamis
│   ├── footer.php                     # Footer dengan profil, kontak WhatsApp, & link
│   ├── admin_header.php               # Header backend admin & proteksi hak akses
│   ├── admin_sidebar.php              # Sidebar admin dengan counter pesanan pending
│   ├── admin_navbar.php               # Navigasi atas admin & notifikasi cepat
│   └── admin_footer.php               # Skrip inisialisasi & footer admin
│
├── auth/
│   ├── login.php                      # Login pelanggan & admin (1-klik demo test)
│   ├── register.php                   # Pendaftaran akun pelanggan baru
│   ├── logout.php                     # Pembersihan session yang aman
│   └── lupa_password.php              # Verifikasi akun & pengaturan ulang kata sandi
│
├── pages/
│   ├── home.php                       # Beranda (Hero, cari mobil, armada populer, testimoni)
│   ├── mobil.php                      # Katalog mobil lengkap dengan multi-filter & pencarian
│   ├── detail_mobil.php               # Spesifikasi mobil, estimasi biaya sewa, ulasan pelanggan
│   ├── pemesanan.php                  # Form booking checkout (validasi double booking)
│   ├── tentang.php                    # Profil rental, keunggulan, syarat & ketentuan
│   └── kontak.php                     # Informasi kantor, jam operasional, form pesan
│
├── pelanggan/
│   ├── dashboard.php                  # Ikhtisar akun pelanggan & pesanan aktif
│   ├── riwayat.php                    # Riwayat transaksi sewa & filter status
│   ├── detail_pemesanan.php           # Rincian pesanan, armada, lokasi antar, bukti bayar
│   ├── pembayaran.php                 # Unggah bukti transfer bank / e-wallet
│   ├── invoice.php                    # Cetak faktur / invoice resmi siap print/PDF
│   ├── profil.php                     # Edit biodata, unggah KTP, ubah kata sandi
│   └── ulasan.php                     # Form beri ulasan bintang (1-5) untuk sewa selesai
│
└── admin/
    ├── dashboard.php                  # Statistik real-time & 4 grafik interaktif Chart.js
    ├── mobil/
    │   ├── index.php                  # Tabel CRUD armada, filter kategori & status
    │   ├── tambah.php                 # Form tambah kendaraan & unggah foto
    │   ├── edit.php                   # Form edit kendaraan & perbarui tarif/status
    │   ├── hapus.php                  # Hapus kendaraan (proteksi pesanan aktif)
    │   └── detail.php                 # Spesifikasi lengkap & riwayat sewa unit mobil
    ├── pemesanan/
    │   ├── index.php                  # Manajemen pemesanan & filter tanggal/status
    │   ├── detail.php                 # Kelola status (Konfirmasi, Disewa, Selesai, Ditolak)
    │   └── invoice.php                # Cetak invoice transaksi sisi admin
    ├── pembayaran/
    │   ├── index.php                  # Tabel pembayaran & tinjauan bukti transfer
    │   └── verifikasi.php             # Aksi setujui lunas / tolak pembayaran
    ├── pelanggan/
    │   ├── index.php                  # Data pelanggan & statistik belanja
    │   ├── detail.php                 # Detail akun, verifikasi KTP, riwayat transaksi
    │   ├── edit.php                   # Edit informasi pelanggan & reset password
    │   └── hapus.php                  # Hapus akun pelanggan
    ├── laporan/
    │   ├── index.php                  # Filter laporan periode & jenis analitik
    │   ├── cetak.php                  # Format cetak resmi (Kop surat, tabel, ttd)
    │   └── export_excel.php           # Ekspor data ke file Excel (.xls / .csv)
    └── pengaturan/
        └── index.php                  # Atur info rental, kontak WA, rekening, kredensial admin
```

---

## 5. Alur Pengujian Fitur Utama (End-to-End Walkthrough)

1. **Pencarian & Pemilihan Mobil:**
   - Masuk ke Beranda atau halaman `pages/mobil.php`.
   - Gunakan filter nama mobil, kategori, transmisi, kapasitas kursi, rentang harga, atau tanggal sewa.
   - Klik **Detail** untuk melihat galeri foto dan fitur mobil.
2. **Kalkulator Biaya Sewa Interaktif:**
   - Di halaman detail atau checkout, ubah tanggal mulai dan selesai sewa.
   - Ubah jenis layanan (*Lepas Kunci* atau *Dengan Sopir*). Total biaya dan durasi sewa terhitung otomatis seketika tanpa reload halaman.
3. **Pemesanan Mobil & Pencegahan Double Booking:**
   - Lakukan pemesanan pada rentang tanggal tertentu.
   - Sistem secara otomatis memeriksa ke database apakah armada tersebut telah memiliki pemesanan aktif pada rentang tanggal yang sama. Jika ada, sistem akan menolak pemesanan ganda.
4. **Pembayaran & Upload Bukti Transfer:**
   - Masuk ke menu **Pembayaran**, pilih metode pembayaran (Transfer Bank / E-Wallet / Tunai).
   - Unggah bukti transfer struk pembayaran. Status pembayaran berubah menjadi `menunggu_verifikasi`.
5. **Verifikasi oleh Admin:**
   - Login sebagai **Admin** (`admin` / `admin123`).
   - Buka menu **Pembayaran**, klik gambar bukti transfer untuk memeriksa, lalu klik **Setujui**.
   - Status pemesanan otomatis terupdate menjadi `dikonfirmasi` (Lunas).
6. **Perjalanan & Pengembalian Armada:**
   - Admin mengubah status menjadi `sedang_disewa` saat mobil diserahkan (status fisik mobil otomatis menjadi `disewa`).
   - Saat mobil kembali, admin mengubah status menjadi `selesai` (status fisik mobil otomatis kembali menjadi `tersedia`).
7. **Pemberian Ulasan & Cetak Invoice:**
   - Pelanggan dapat membuka menu **Riwayat Pemesanan** untuk mencetak **Invoice Resmi**.
   - Pelanggan dapat memberikan rating bintang (1-5) dan testimoni pengalaman rental.
8. **Laporan & Ekspor:**
   - Buka menu **Laporan Transaksi** di admin panel, tentukan rentang tanggal, lalu klik **Ekspor Excel** atau **Cetak PDF**.

