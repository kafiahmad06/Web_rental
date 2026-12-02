<?php
/**
 * API Chatbot AI Asisten Rental - Karakter Figur "Renti"
 * Menghubungkan pertanyaan pelanggan dengan Google Gemini AI atau Contextual NLP Engine
 * Menggunakan data real-time database (mobil, harga, status pesanan, dan kontak admin).
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

// Jika dipanggil via HTTP Request
if (!defined('CHATBOT_LIB_ONLY')) {
    // Pastikan hanya request POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Metode request tidak diizinkan. Gunakan POST.']);
        exit;
    }

    // Baca JSON input
    $rawInput = file_get_contents('php://input');
    $requestData = json_decode($rawInput, true);

    if (!$requestData || empty(trim($requestData['message'] ?? ''))) {
        echo json_encode(['status' => 'error', 'message' => 'Pesan tidak boleh kosong.']);
        exit;
    }

    $userMessage = trim($requestData['message']);
    $conversationHistory = is_array($requestData['history'] ?? null) ? $requestData['history'] : [];

    // 1. Ambil data pengaturan rental real-time
    $settings = get_setting();
    $namaRental = $settings['nama_rental'] ?: 'Autoria Rental Car';
    $rawWa = $settings['no_wa'] ?: '081234567890';
    $cleanWa = preg_replace('/[^0-9]/', '', $rawWa);
    if (str_starts_with($cleanWa, '0')) {
        $cleanWa = '62' . substr($cleanWa, 1);
    }
    $noTelp = $settings['no_telp'] ?: '0813-4567-8910';
    $email = $settings['email'] ?: 'cs@rental.com';
    $alamat = $settings['alamat'] ?: 'Jl. Raya Telang, Kamal, Bangkalan, Madura';
    $rekeningBank = $settings['rekening_bank'] ?: 'Bank BCA: 8830192831 a/n PT Autoria Rental';
    $infoEwallet = $settings['info_ewallet'] ?: 'GoPay / OVO: 081234567890';
    $biayaSopir = (float)($settings['biaya_sopir_default'] ?? 150000);
    $syaratKetentuan = $settings['syarat_ketentuan'] ?: 'KTP & SIM A untuk lepas kunci. Minimal DP atau lunas saat booking.';
    $apiKeyAi = trim($settings['api_key_ai'] ?? '');

    // 2. Ambil data pelanggan aktif jika login
    $currentUser = is_logged_in() ? current_user() : null;
    $customerName = $currentUser ? $currentUser['nama_lengkap'] : 'Sobat Rental';

    $userBookings = [];
    if ($currentUser) {
        try {
            $stmtB = $pdo->prepare("
                SELECT p.id, p.kode_pemesanan, p.tgl_mulai, p.tgl_selesai, p.total_biaya, p.status as status_pemesanan,
                       p.layanan, m.nama_mobil, pb.status as status_bayar
                FROM pemesanan p
                JOIN mobil m ON p.id_mobil = m.id
                LEFT JOIN pembayaran pb ON pb.id_pemesanan = p.id
                WHERE p.id_user = ?
                ORDER BY p.id DESC
                LIMIT 3
            ");
            $stmtB->execute([$currentUser['id']]);
            $userBookings = $stmtB->fetchAll();
        } catch (Throwable $t) {
            $userBookings = [];
        }
    }

    // 3. Ambil data armada mobil real-time dari database
    $carsData = [];
    try {
        sinkronkan_status_mobil_rental();

        $stmtCars = $pdo->query("
            SELECT id, nama_mobil, merek, model, kapasitas, transmisi, harga_sewa, biaya_sopir, status
            FROM mobil
            WHERE status != 'perbaikan'
            ORDER BY (status = 'tersedia') DESC, harga_sewa ASC
            LIMIT 25
        ");
        $carsData = $stmtCars->fetchAll();
    } catch (Throwable $t) {
        $carsData = [];
    }

    // Siapkan link WhatsApp Admin
    $waUrl = "https://wa.me/{$cleanWa}?text=" . urlencode("Halo Admin {$namaRental}, saya {$customerName} ingin bantuan seputar: {$userMessage}");

    // 4. Proses Respon: Prioritas 1 - Google Gemini AI jika API Key tersedia
    $aiReply = null;
    $aiSource = 'nlp_engine';

    if (!empty($apiKeyAi)) {
        $aiReply = callGeminiAI($apiKeyAi, $userMessage, $conversationHistory, [
            'nama_rental'     => $namaRental,
            'customer_name'   => $customerName,
            'is_logged_in'    => $currentUser !== null,
            'no_wa'           => $cleanWa,
            'no_telp'         => $noTelp,
            'email'           => $email,
            'alamat'          => $alamat,
            'rekening'        => $rekeningBank,
            'ewallet'         => $infoEwallet,
            'biaya_sopir'     => $biayaSopir,
            'syarat'          => $syaratKetentuan,
            'cars'            => $carsData,
            'bookings'        => $userBookings,
            'base_url'        => BASE_URL
        ]);

        if (!empty($aiReply)) {
            $aiSource = 'gemini_ai';
        }
    }

    // 5. Prioritas 2 - Fallback ke Contextual Dynamic Engine jika tanpa API key atau cURL gagal
    if (empty($aiReply)) {
        $aiReply = generateContextualReply($userMessage, $conversationHistory, [
            'nama_rental'     => $namaRental,
            'customer_name'   => $customerName,
            'current_user'    => $currentUser,
            'no_wa'           => $cleanWa,
            'no_telp'         => $noTelp,
            'email'           => $email,
            'alamat'          => $alamat,
            'rekening'        => $rekeningBank,
            'ewallet'         => $infoEwallet,
            'biaya_sopir'     => $biayaSopir,
            'syarat'          => $syaratKetentuan,
            'cars'            => $carsData,
            'bookings'        => $userBookings,
            'wa_url'          => $waUrl,
            'base_url'        => BASE_URL
        ]);
    }

    // Kirim response JSON ke widget chatbot
    echo json_encode([
        'status'   => 'success',
        'reply'    => $aiReply,
        'source'   => $aiSource,
        'wa_url'   => $waUrl
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Panggil Google Gemini API 1.5 Flash
 */
function callGeminiAI($apiKey, $message, $history, $ctx) {
    // Bangun daftar mobil terformat ringkas untuk konteks AI
    $carsListText = "";
    foreach ($ctx['cars'] as $c) {
        $statusStr = $c['status'] === 'tersedia' ? 'Tersedia' : 'Sedang Disewa';
        $carsListText .= "- {$c['nama_mobil']} ({$c['kapasitas']} Penumpang, Transmisi {$c['transmisi']}) = Rp " . number_format($c['harga_sewa'], 0, ',', '.') . "/hari [Status: {$statusStr}]\n";
    }

    // Bangun info pesanan user aktif jika ada
    $userBookingsText = "Tidak ada pesanan aktif.";
    if (!empty($ctx['bookings'])) {
        $userBookingsText = "";
        foreach ($ctx['bookings'] as $b) {
            $userBookingsText .= "- Kode: {$b['kode_pemesanan']}, Mobil: {$b['nama_mobil']}, Tanggal: {$b['tgl_mulai']} s.d {$b['tgl_selesai']}, Status Pesanan: {$b['status_pemesanan']}, Status Bayar: " . ($b['status_bayar'] ?: 'Belum Bayar') . "\n";
        }
    }

    $systemInstruction = "Kamu adalah \"Renti\", karakter maskot dan figur asisten virtual resmi di {$ctx['nama_rental']}.
Kamu ramah, sopan, antusias, sangat membantu, cerdas, dan selalu memberikan jawaban yang benar-benar nyambung dengan pertanyaan pelanggan dalam bahasa Indonesia yang luwes (gunakan sapaan 'Kak {$ctx['customer_name']}' atau 'Sobat Rental').

DATA RESMI RENTAL (Gunakan data ini untuk menjawab dengan akurat):
• Nama Rental: {$ctx['nama_rental']}
• Alamat Kantor: {$ctx['alamat']}
• WhatsApp Admin: +{$ctx['no_wa']}
• Telepon Kantor: {$ctx['no_telp']}
• Email: {$ctx['email']}
• Rekening Bank: {$ctx['rekening']}
• E-Wallet: {$ctx['ewallet']}
• Biaya Sopir Standar: Rp " . number_format($ctx['biaya_sopir'], 0, ',', '.') . " / hari
• Syarat Sewa:
  - Lepas Kunci: Wajib KTP asli & SIM A aktif. Unggah foto KTP di menu Profil Akun.
  - Dengan Sopir: Cukup KTP dan rincian alamat jemput, tanpa survei rumit.
• Kebijakan Pembatalan & Denda:
  - Status 'Menunggu Konfirmasi': Fee administrasi Rp 50.000,-
  - Status 'Dikonfirmasi': Denda 25% dari total sewa (min. Rp 100.000,-).
  - Saat dibatalkan, status pembayaran otomatis menjadi 'Tidak Disetujui (Ditolak)' dan armada mobil langsung siap disewa lagi.

DAFTAR MOBIL TERSEDIA DI DATABASE SAAT INI:
{$carsListText}

DATA PESANAN PELANGGAN YANG SEDANG CHAT:
{$userBookingsText}

PANDUAN MENJAWAB:
1. Jawab pertanyaan pelanggan dengan relevan, to the point, dan nyambung dengan pertanyaan.
2. Jika pelanggan minta rekomendasi mobil (misal kapasitas 7 orang, mobil hemat, transmisi matic/otomatis, atau sewa bersama sopir), rekomendasikan unit spesifik dari DAFTAR MOBIL di atas beserta estimasi harganya.
3. Jika pelanggan menanyakan status pesanannya, gunakan DATA PESANAN PELANGGAN di atas untuk memberi update jelas.
4. Jika pelanggan ingin menghubungi admin atau butuh negosiasi/bantuan langsung, cantumkan opsi WhatsApp Admin (+{$ctx['no_wa']}).
5. Format teks menggunakan paragraf rapi dan bullet points. Jangan gunakan heading markdown besar (# atau ##). Gunakan emoji seperlunya agar ramah.";

    // Format chat history untuk Gemini
    $contents = [];
    if (!empty($history) && is_array($history)) {
        // Ambil maksimal 6 turn percakapan terakhir agar konteks tetap nyambung & hemat token
        $recentHistory = array_slice($history, -6);
        foreach ($recentHistory as $turn) {
            $role = ($turn['role'] ?? 'user') === 'user' ? 'user' : 'model';
            $text = trim($turn['text'] ?? ($turn['parts'] ?? ''));
            if (!empty($text)) {
                $contents[] = [
                    'role'  => $role,
                    'parts' => [['text' => $text]]
                ];
            }
        }
    }

    // Tambahkan pertanyaan pengguna saat ini
    $contents[] = [
        'role'  => 'user',
        'parts' => [['text' => $message]]
    ];

    $payload = [
        'systemInstruction' => [
            'parts' => [['text' => $systemInstruction]]
        ],
        'contents' => $contents,
        'generationConfig' => [
            'temperature'     => 0.7,
            'maxOutputTokens' => 600,
        ]
    ];

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . urlencode($apiKey);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 8, // Batas waktu 8 detik
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && !empty($response)) {
        $result = json_decode($response, true);
        $candidates = $result['candidates'] ?? [];
        if (!empty($candidates[0]['content']['parts'][0]['text'])) {
            return trim($candidates[0]['content']['parts'][0]['text']);
        }
    }

    return null;
}

/**
 * Contextual NLP Engine Cerdas Internal
 * Menganalisis konteks pertanyaan secara semantik dan menggunakan live data database
 */
function generateContextualReply($message, $history, $ctx) {
    $q = mb_strtolower(trim($message), 'UTF-8');
    $customerName = $ctx['customer_name'];
    $namaRental = $ctx['nama_rental'];
    $baseUrl = $ctx['base_url'];
    $waUrl = $ctx['wa_url'];
    $cars = $ctx['cars'];
    $bookings = $ctx['bookings'];

    // 1. CEK STATUS PESANAN PELANGGAN
    if (
        preg_match('/\b(status|cek|lihat|lacak)\b.*\b(pesanan|booking|sewa|order)\b/i', $q) ||
        preg_match('/\b(pesanan|bookingan)\b.*\b(saya|aku|sudah|gimana|bagaimana)\b/i', $q) ||
        preg_match('/\b(sudah dikonfirmasi|disetujui|acc|lunas)\b/i', $q)
    ) {
        if (!$ctx['current_user']) {
            return "Halo Kak! Untuk memeriksa status pemesanan secara otomatis, silakan <a href=\"{$baseUrl}/auth/login.php\" class=\"fw-bold text-primary\">Masuk (Login)</a> ke akun Anda terlebih dahulu ya. Setelah login, Anda bisa melihat rincian pemesanan langsung di menu Riwayat Pesanan.";
        }

        if (empty($bookings)) {
            return "Halo <strong>{$customerName}</strong>! Saat ini Anda belum memiliki riwayat pemesanan aktif di <strong>{$namaRental}</strong>.<br><br>Mau bepergian ke mana Kak? Anda dapat memilih armada mobil kami di <a href=\"{$baseUrl}/pages/mobil.php\" class=\"fw-bold text-primary\">Katalog Mobil</a> dan melakukan pemesanan dengan mudah!";
        }

        $latest = $bookings[0];
        $statusLabels = [
            'menunggu_konfirmasi' => 'Menunggu Konfirmasi Admin',
            'dikonfirmasi'        => 'Dikonfirmasi (Siap Digunakan)',
            'sedang_disewa'       => 'Sedang Dalam Masa Sewa',
            'selesai'             => 'Selesai',
            'dibatalkan'          => 'Dibatalkan',
            'ditolak'             => 'Ditolak'
        ];
        $lblPesanan = $statusLabels[$latest['status_pemesanan']] ?? ucfirst($latest['status_pemesanan']);
        $lblBayar = $latest['status_bayar'] === 'diverifikasi' ? 'Terverifikasi (Lunas)' : ($latest['status_bayar'] === 'ditolak' ? 'Tidak Disetujui (Ditolak)' : 'Menunggu Verifikasi Bukti');

        $detailAction = "";
        if ($latest['status_pemesanan'] === 'menunggu_konfirmasi' && empty($latest['status_bayar'])) {
            $detailAction = "<br><br>💡 <em>Catatan:</em> Bukti pembayaran belum diunggah. Silakan buka menu <a href=\"{$baseUrl}/pelanggan/riwayat.php\" class=\"fw-bold text-primary\">Riwayat Pesanan</a> dan unggah bukti transfer/nomor rekening Anda.";
        } elseif ($latest['status_pemesanan'] === 'dikonfirmasi') {
            $detailAction = "<br><br>🎉 Pesanan Anda sudah disetujui! Unit mobil siap diserahkan sesuai jadwal.";
        }

        return "Halo <strong>{$customerName}</strong>, berikut update pesanan terakhir Anda:
        <br><br>
        📋 <strong>Kode Pesanan:</strong> #{$latest['kode_pemesanan']}<br>
        🚗 <strong>Unit Mobil:</strong> {$latest['nama_mobil']}<br>
        📅 <strong>Jadwal Sewa:</strong> " . date('d/m/Y', strtotime($latest['tgl_mulai'])) . " s.d " . date('d/m/Y', strtotime($latest['tgl_selesai'])) . "<br>
        💰 <strong>Total Biaya:</strong> Rp " . number_format($latest['total_biaya'], 0, ',', '.') . "<br>
        📌 <strong>Status Pesanan:</strong> <span class=\"badge bg-primary\">{$lblPesanan}</span><br>
        💳 <strong>Status Pembayaran:</strong> <span class=\"badge bg-info text-dark\">{$lblBayar}</span>
        {$detailAction}
        <br><br>
        Untuk melihat detail atau bukti pembayaran lengkap, kunjungi <a href=\"{$baseUrl}/pelanggan/riwayat.php\" class=\"fw-bold text-primary\">Halaman Riwayat Pesanan</a>.";
    }

    // 2. HUBUNGI ADMIN / WA / TELEPON
    if (
        preg_match('/\b(admin|wa|whatsapp|telepon|kontak|hubungi|cs|nomor wa|call|operator)\b/i', $q)
    ) {
        return "Anda dapat langsung menghubungi <strong>Admin {$namaRental}</strong> melalui kontak resmi berikut:
        <div class=\"admin-contact-card mt-2\">
            <div><i class=\"bi bi-whatsapp text-success me-1\"></i><strong>WhatsApp Resmi:</strong> +{$ctx['no_wa']}</div>
            <div class=\"mt-1\"><i class=\"bi bi-telephone-fill text-primary me-1\"></i><strong>Telepon Kantor:</strong> {$ctx['no_telp']}</div>
            <div class=\"mt-1\"><i class=\"bi bi-envelope-fill text-warning me-1\"></i><strong>Email:</strong> {$ctx['email']}</div>
            <a href=\"{$waUrl}\" target=\"_blank\" class=\"admin-contact-btn mt-2\">
                <i class=\"bi bi-whatsapp\"></i> Klik Untuk Chat WhatsApp Admin
            </a>
        </div>
        Admin kami standby untuk melayani konsultasi unit, ketersediaan jadwal khusus, dan bantuan transaksi.";
    }

    // 3. REKOMENDASI MOBIL KELUARGA / 7 ORANG / ROMBONGAN
    if (
        preg_match('/\b(7 orang|7 seat|tujuh orang|keluarga|rombongan|muat banyak|mpv|kapasitas besar)\b/i', $q)
    ) {
        $matched = array_filter($cars, fn($c) => (int)$c['kapasitas'] >= 7);
        if (!empty($matched)) {
            $listHtml = "<ul class=\"mb-2 ps-3\">";
            foreach (array_slice($matched, 0, 4) as $m) {
                $statusBadge = $m['status'] === 'tersedia' ? '<span class=\"text-success fw-bold\">(Tersedia)</span>' : '<span class=\"text-muted\">(Sedang Disewa)</span>';
                $listHtml .= "<li><strong>{$m['nama_mobil']}</strong> ({$m['kapasitas']} Kursi, {$m['transmisi']}) - Rp " . number_format($m['harga_sewa'], 0, ',', '.') . "/hari {$statusBadge}</li>";
            }
            $listHtml .= "</ul>";

            return "Untuk perjalanan bersama keluarga atau rombongan (7 orang atau lebih), berikut rekomendasi unit terbaik di <strong>{$namaRental}</strong>:
            <br><br>
            {$listHtml}
            Seluruh unit dilengkapi AC double blower dingin, kabin lega, dan bagasi fleksibel. Cek unit selengkapnya di <a href=\"{$baseUrl}/pages/mobil.php\" class=\"fw-bold text-primary\">Katalog Mobil</a>.";
        }
    }

    // 4. REKOMENDASI MOBIL HEMAT / MURAH / CITY CAR / 4-5 ORANG
    if (
        preg_match('/\b(murah|paling murah|termurah|budget|hemat|ekonomis|city car|kecil|5 orang|brio|agya)\b/i', $q)
    ) {
        $sortedCars = $cars;
        usort($sortedCars, fn($a, $b) => $a['harga_sewa'] <=> $b['harga_sewa']);
        $matched = array_slice($sortedCars, 0, 4);

        $listHtml = "<ul class=\"mb-2 ps-3\">";
        foreach ($matched as $m) {
            $statusBadge = $m['status'] === 'tersedia' ? '<span class=\"text-success fw-bold\">(Tersedia)</span>' : '<span class=\"text-muted\">(Sedang Disewa)</span>';
            $listHtml .= "<li><strong>{$m['nama_mobil']}</strong> ({$m['kapasitas']} Penumpang, {$m['transmisi']}) - <strong>Rp " . number_format($m['harga_sewa'], 0, ',', '.') . "/hari</strong> {$statusBadge}</li>";
        }
        $listHtml .= "</ul>";

        return "Berikut pilihan mobil paling hemat dan bersahabat di <strong>{$namaRental}</strong>:
        <br><br>
        {$listHtml}
        Sangat lincah untuk lalu lintas perkotaan dan irit konsumsi bensin. Silakan pesan melalui <a href=\"{$baseUrl}/pages/mobil.php\" class=\"fw-bold text-primary\">Katalog Mobil</a>.";
    }

    // 5. CEK MOBIL SPESIFIK (Avanza, Xpander, Innova, Brio, Pajero, Fortuner, Alphard, Hiace)
    $specificModels = ['avanza', 'xpander', 'innova', 'brio', 'pajero', 'fortuner', 'alphard', 'hiace', 'agya', 'yaris', 'veloz', 'rush'];
    foreach ($specificModels as $model) {
        if (str_contains($q, $model)) {
            $foundCars = array_filter($cars, fn($c) => stripos($c['nama_mobil'], $model) !== false);
            if (!empty($foundCars)) {
                $listHtml = "<ul class=\"mb-2 ps-3\">";
                foreach ($foundCars as $fc) {
                    $st = $fc['status'] === 'tersedia' ? '✅ <strong class=\"text-success\">Tersedia Siap Pakai</strong>' : '⏳ <span class=\"text-warning text-dark\">Sedang Disewa</span>';
                    $listHtml .= "<li><strong>{$fc['nama_mobil']}</strong> ({$fc['transmisi']}, {$fc['kapasitas']} kursi) — <strong>Rp " . number_format($fc['harga_sewa'], 0, ',', '.') . "/hari</strong><br>Status: {$st}</li>";
                }
                $listHtml .= "</ul>";

                return "Informasi unit <strong>" . ucfirst($model) . "</strong> di {$namaRental}:
                <br><br>
                {$listHtml}
                Tertarik menyewa unit ini Kak? Langsung klik <a href=\"{$baseUrl}/pages/mobil.php\" class=\"fw-bold text-primary\">Pesan Sekarang</a> di katalog atau diskusikan dengan <a href=\"{$waUrl}\" target=\"_blank\" class=\"fw-bold text-success\">Admin via WhatsApp</a>.";
            }
        }
    }

    // 6. TRANSMISI MATIC / MANUAL
    if (preg_match('/\b(matic|matict|otomatis|transmisi)\b/i', $q)) {
        $matched = array_filter($cars, fn($c) => stripos($c['transmisi'], 'otomatis') !== false || stripos($c['transmisi'], 'matic') !== false);
        $listHtml = "<ul class=\"mb-2 ps-3\">";
        foreach (array_slice($matched, 0, 4) as $m) {
            $listHtml .= "<li><strong>{$m['nama_mobil']}</strong> ({$m['kapasitas']} kursi) - Rp " . number_format($m['harga_sewa'], 0, ',', '.') . "/hari</li>";
        }
        $listHtml .= "</ul>";

        return "Kami menyediakan banyak pilihan mobil transmisi otomatis (Matic) yang sangat nyaman dan anti lelah saat berkendara:
        <br><br>
        {$listHtml}
        Selengkapnya bisa dicek di menu <a href=\"{$baseUrl}/pages/mobil.php\" class=\"fw-bold text-primary\">Katalog Mobil</a>.";
    }

    // 7. CARA PEMBAYARAN, REKENING, STRUK
    if (preg_match('/\b(bayar|pembayaran|transfer|rekening|bank|bca|mandiri|bri|ewallet|gopay|dana|ovo|struk|rekening tujuan)\b/i', $q)) {
        return "Untuk pembayaran sewa mobil di <strong>{$namaRental}</strong>, silakan transfer ke salah satu rekening resmi berikut:
        <br><br>
        💳 <strong>Transfer Rekening Bank:</strong><br>" . nl2br(htmlspecialchars($ctx['rekening'])) . "
        <br><br>
        📱 <strong>E-Wallet:</strong><br>" . nl2br(htmlspecialchars($ctx['ewallet'])) . "
        <br><br>
        ⚠️ <strong>Penting:</strong> Setelah transfer, silakan buka <a href=\"{$baseUrl}/pelanggan/riwayat.php\" class=\"fw-bold text-primary\">Riwayat Pesanan</a> dan klik tombol <strong>Unggah Bukti Pembayaran</strong>. Jangan lupa mengisi nomor rekening/no HP pengirim agar admin dapat memverifikasi lebih cepat!";
    }

    // 8. SYARAT & KETENTUAN / LEPAS KUNCI / DENGAN SOPIR
    if (preg_match('/\b(syarat|ketentuan|lepas kunci|sopir|driver|sim a|ktp|jaminan|berkas)\b/i', $q)) {
        return "Berikut syarat penyewaan mobil di <strong>{$namaRental}</strong>:
        <br><br>
        🔑 <strong>1. Layanan Lepas Kunci (Setir Sendiri):</strong><br>
        • Wajib memiliki e-KTP asli dan SIM A yang masih berlaku.<br>
        • Unggah foto e-KTP Anda di menu <a href=\"{$baseUrl}/pelanggan/profil.php\" class=\"fw-bold text-primary\">Profil Akun</a>.<br>
        • Verifikasi data identitas oleh tim admin rental.<br><br>
        👨‍✈️ <strong>2. Layanan Dengan Sopir:</strong><br>
        • Tanpa jaminan rumit, cukup sertakan e-KTP dan rincian lokasi jemput.<br>
        • Biaya sopir standar mulai <strong>Rp " . number_format($ctx['biaya_sopir'], 0, ',', '.') . " / hari</strong> (di luar tol & bbm).";
    }

    // 9. PEMBATALAN PESANAN & DENDA
    if (preg_match('/\b(batal|cancel|denda|kebijakan batal|kembalikan|refund)\b/i', $q)) {
        return "Kebijakan pembatalan sewa mobil di <strong>{$namaRental}</strong>:
        <br><br>
        • Pelanggan dapat membatalkan pesanan secara mandiri di menu <a href=\"{$baseUrl}/pelanggan/riwayat.php\" class=\"fw-bold text-primary\">Riwayat Pesanan</a> dengan menekan tombol <strong>Batalkan</strong>.<br>
        • <strong>Status Menunggu Konfirmasi:</strong> Dikenakan biaya administrasi pembatalan <strong>Rp 50.000,-</strong>.<br>
        • <strong>Status Dikonfirmasi:</strong> Dikenakan denda <strong>25%</strong> dari total nilai sewa (minimal Rp 100.000,-).<br>
        • Saat pesanan dibatalkan, status pembayaran otomatis diset menjadi <strong>Tidak Disetujui (Ditolak)</strong> dan unit mobil langsung terbuka kembali untuk pelanggan lain.";
    }

    // 10. ALAMAT & JAM BUKA KANTOR
    if (preg_match('/\b(lokasi|alamat|kantor|buka|tutup|jam operasional|dimana|posisi)\b/i', $q)) {
        return "📍 <strong>Alamat Kantor Kami:</strong><br>{$ctx['alamat']}
        <br><br>
        ⏰ <strong>Jam Operasional:</strong><br>
        • Sistem Booking Online: <strong>24 Jam Nonstop</strong><br>
        • Pelayanan CS & Pengambilan Unit: <strong>07.00 - 22.00 WIB</strong>
        <br><br>
        Jika Anda memerlukan jadwal pengambilan khusus di luar jam kerja, silakan konfirmasi lebih dulu ke <a href=\"{$waUrl}\" target=\"_blank\" class=\"fw-bold text-success\">WhatsApp Admin</a>.";
    }

    // 11. SALAM / SAPAAN / IDENTITAS BOT
    if (preg_match('/\b(halo|hai|pagi|siang|sore|malam|assalamualaikum|kamu siapa|renti)\b/i', $q)) {
        return "Halo Kak <strong>{$customerName}</strong>! Senang sekali bisa menyapa Anda. 😊 Saya <strong>Renti</strong>, figur asisten virtual resmi di <strong>{$namaRental}</strong>.
        <br><br>
        Ada yang bisa Renti bantu hari ini? Anda bisa menanyakan rekomendasi mobil, mengecek ketersediaan unit, info pembayaran, atau langsung menghubungi Admin kami.";
    }

    // 12. UCAPAN TERIMA KASIH
    if (preg_match('/\b(makasih|terima kasih|thanks|matur nuwun|ok|oke|siap|baik)\b/i', $q)) {
        return "Sama-sama Kak <strong>{$customerName}</strong>! 🙏 Senang bisa membantu Anda. Jika nanti butuh bantuan armada atau ingin konfirmasi booking, langsung kabari Renti atau chat Admin ya! Selamat beraktivitas! 🚗✨";
    }

    // 13. RESPON UMUM DENGAN AKSI KONTAK ADMIN
    return "Terima kasih atas pertanyaannya Kak <strong>{$customerName}</strong>. Untuk pertanyaan atau kebutuhan spesifik Anda, tim Admin kami siap memberikan solusi langsung:
    <div class=\"admin-contact-card mt-2\">
        <div><i class=\"bi bi-whatsapp text-success me-1\"></i><strong>WhatsApp Admin:</strong> +{$ctx['no_wa']}</div>
        <div class=\"mt-1\"><i class=\"bi bi-telephone-fill text-primary me-1\"></i><strong>Telepon:</strong> {$ctx['no_telp']}</div>
        <a href=\"{$waUrl}\" target=\"_blank\" class=\"admin-contact-btn mt-2\">
            <i class=\"bi bi-whatsapp\"></i> Hubungi Admin Langsung
        </a>
    </div>";
}
