<?php
/**
 * Asisten Virtual Chatbot Pelanggan - Karakter Figur Pendamping
 */
if (is_admin()) {
    return;
}

$currentUser = is_logged_in() ? current_user() : null;
$customerName = $currentUser ? $currentUser['nama_lengkap'] : 'Sobat Rental';
$namaRental = get_setting('nama_rental') ?: 'Autoria Rental Car';

$rawWa = get_setting('no_wa') ?: '081234567890';
$waNumber = preg_replace('/[^0-9]/', '', $rawWa);
if (str_starts_with($waNumber, '0')) {
    $waNumber = '62' . substr($waNumber, 1);
}

$noTelp = get_setting('no_telp') ?: '0813-4567-8910';
$emailRental = get_setting('email') ?: 'cs@rental.com';
$alamatRental = get_setting('alamat') ?: 'Jl. Raya Telang, Kamal, Bangkalan, Madura';
$rekeningBank = get_setting('rekening_bank') ?: 'BCA 8830192831 a/n PT Autoria Rental';
$infoEwallet = get_setting('info_ewallet') ?: 'GoPay / OVO / Dana: 081234567890';

$waUrl = "https://wa.me/{$waNumber}?text=" . urlencode("Halo Admin {$namaRental}, saya {$customerName} ingin bertanya dan meminta bantuan sewa mobil.");
?>

<!-- =======================================================
     CHAT BOT WIDGET - KARAKTER FIGUR ASISTEN PELANGGAN
     ======================================================= -->
<style>
/* CSS Khusus Figur & Chatbot Asisten */
.chatbot-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 1060;
    font-family: inherit;
}

/* Animasi Mengapung Figur Karakter */
@keyframes figurFloat {
    0%, 100% {
        transform: translateY(0px) rotate(0deg);
    }
    50% {
        transform: translateY(-8px) rotate(1deg);
    }
}

@keyframes figurWave {
    0%, 100% { transform: rotate(0deg); }
    25% { transform: rotate(-8deg); }
    75% { transform: rotate(8deg); }
}

@keyframes bubblePulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.03); }
}

/* Gelembung Ajakan Figur (Speech Bubble) */
.figur-speech-bubble {
    position: absolute;
    bottom: 85px;
    right: 0;
    width: 250px;
    background: #FFFFFF;
    border: 1px solid rgba(2, 132, 199, 0.2);
    border-radius: 18px;
    padding: 12px 14px;
    box-shadow: 0 10px 25px -5px rgba(2, 132, 199, 0.25), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    cursor: pointer;
    animation: bubblePulse 3s ease-in-out infinite;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    transform-origin: bottom right;
}

.figur-speech-bubble:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 28px -4px rgba(2, 132, 199, 0.35);
}

.figur-speech-bubble::after {
    content: '';
    position: absolute;
    bottom: -8px;
    right: 32px;
    width: 16px;
    height: 16px;
    background: #FFFFFF;
    border-right: 1px solid rgba(2, 132, 199, 0.2);
    border-bottom: 1px solid rgba(2, 132, 199, 0.2);
    transform: rotate(45deg);
}

.figur-speech-bubble .bubble-close {
    position: absolute;
    top: 6px;
    right: 8px;
    background: none;
    border: none;
    color: #94A3B8;
    font-size: 14px;
    line-height: 1;
    padding: 2px 4px;
    cursor: pointer;
    border-radius: 50%;
}
.figur-speech-bubble .bubble-close:hover {
    color: #EF4444;
}

/* Tombol Karakter Figur (Launcher) */
.figur-launcher-btn {
    position: relative;
    width: 76px;
    height: 76px;
    background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%);
    border: 3px solid #FFFFFF;
    border-radius: 50%;
    box-shadow: 0 12px 30px -4px rgba(2, 132, 199, 0.45), 0 4px 12px rgba(0, 0, 0, 0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    animation: figurFloat 3.5s ease-in-out infinite;
    transition: transform 0.25s ease, box-shadow 0.25s ease;
    user-select: none;
}

.figur-launcher-btn:hover {
    transform: scale(1.08) translateY(-4px);
    box-shadow: 0 16px 36px -4px rgba(2, 132, 199, 0.55), 0 6px 16px rgba(0, 0, 0, 0.2);
}

.figur-launcher-btn img {
    width: 66px;
    height: 66px;
    object-fit: contain;
    transition: transform 0.3s ease;
}

.figur-launcher-btn:hover img {
    animation: figurWave 0.8s ease-in-out infinite;
}

/* Badge Online Hijau */
.figur-online-badge {
    position: absolute;
    bottom: 2px;
    right: 2px;
    width: 18px;
    height: 18px;
    background: #10B981;
    border: 3px solid #FFFFFF;
    border-radius: 50%;
    box-shadow: 0 0 10px rgba(16, 185, 129, 0.8);
}

/* Label Mini Bantuan */
.figur-label-pill {
    position: absolute;
    bottom: -6px;
    left: 50%;
    transform: translateX(-50%);
    background: #0F172A;
    color: #FFFFFF;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 12px;
    white-space: nowrap;
    border: 1px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
    pointer-events: none;
}

/* =========================================
   Jendela Kotak Chatbot
   ========================================= */
.chatbot-window {
    display: none;
    position: fixed;
    bottom: 24px;
    right: 24px;
    width: 380px;
    max-width: calc(100vw - 32px);
    height: 560px;
    max-height: calc(100vh - 48px);
    background: #FFFFFF;
    border-radius: 24px;
    box-shadow: 0 25px 60px -15px rgba(2, 132, 199, 0.35), 0 15px 30px -10px rgba(0, 0, 0, 0.15);
    border: 1px solid rgba(226, 232, 240, 0.8);
    overflow: hidden;
    flex-direction: column;
    z-index: 1065;
    animation: windowPop 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes windowPop {
    from {
        opacity: 0;
        transform: scale(0.85) translateY(40px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

/* Header Chatbot */
.chatbot-header {
    background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%);
    padding: 16px 18px;
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2);
}

.chatbot-header-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.chatbot-header-avatar {
    width: 44px;
    height: 44px;
    background: #FFFFFF;
    border-radius: 50%;
    padding: 2px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    position: relative;
    flex-shrink: 0;
}

.chatbot-header-avatar img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.chatbot-header-avatar .avatar-online {
    position: absolute;
    bottom: -1px;
    right: -1px;
    width: 12px;
    height: 12px;
    background: #10B981;
    border: 2px solid #FFFFFF;
    border-radius: 50%;
}

.chatbot-header-actions button {
    background: rgba(255, 255, 255, 0.15);
    border: none;
    color: #FFFFFF;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
    font-size: 14px;
}
.chatbot-header-actions button:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: scale(1.08);
}

/* Area Chat Messages */
.chatbot-body {
    flex: 1;
    overflow-y: auto;
    padding: 18px 16px;
    background: #F8FAFC;
    display: flex;
    flex-direction: column;
    gap: 12px;
    scroll-behavior: smooth;
}

/* Pesan Bot & Pengguna */
.chat-msg {
    display: flex;
    gap: 8px;
    max-width: 86%;
    animation: fadeInMsg 0.25s ease-out;
}

@keyframes fadeInMsg {
    from { opacity: 0; transform: translateY(6px); }
    to { opacity: 1; transform: translateY(0); }
}

.chat-msg.bot {
    align-self: flex-start;
}

.chat-msg.user {
    align-self: flex-end;
    flex-direction: row-reverse;
}

.chat-msg-avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #E0F2FE;
    overflow: hidden;
}

.chat-msg-avatar img {
    width: 26px;
    height: 26px;
    object-fit: contain;
}

.chat-msg.user .chat-msg-avatar {
    background: #0284C7;
    color: #FFFFFF;
    font-size: 12px;
    font-weight: 700;
}

.chat-msg-bubble {
    padding: 10px 14px;
    border-radius: 16px;
    font-size: 13.5px;
    line-height: 1.45;
    word-break: break-word;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.chat-msg.bot .chat-msg-bubble {
    background: #FFFFFF;
    color: #1E293B;
    border-top-left-radius: 4px;
    border: 1px solid #E2E8F0;
}

.chat-msg.user .chat-msg-bubble {
    background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%);
    color: #FFFFFF;
    border-top-right-radius: 4px;
}

.chat-msg-time {
    font-size: 10px;
    color: #94A3B8;
    margin-top: 4px;
    display: block;
}

.chat-msg.user .chat-msg-time {
    color: rgba(255, 255, 255, 0.7);
    text-align: right;
}

/* Card Kontak Admin Khusus */
.admin-contact-card {
    background: linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
    border: 1px solid #A7F3D0;
    border-radius: 14px;
    padding: 12px;
    margin-top: 6px;
}

.admin-contact-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: #10B981;
    color: #FFFFFF !important;
    text-decoration: none;
    font-weight: 700;
    font-size: 12.5px;
    padding: 8px 12px;
    border-radius: 10px;
    box-shadow: 0 2px 6px rgba(16, 185, 129, 0.35);
    transition: all 0.2s;
    margin-top: 6px;
}
.admin-contact-btn:hover {
    background: #059669;
    transform: translateY(-1px);
}

/* Tombol Opsi Cepat (Pill Chips) */
.quick-chips-wrapper {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 4px;
}

.chip-btn {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    color: #0369A1;
    padding: 5px 10px;
    border-radius: 14px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    text-align: left;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.chip-btn:hover {
    background: #E0F2FE;
    border-color: #0284C7;
    color: #0284C7;
    transform: translateY(-1px);
}

/* Indikator Mengetik */
.typing-indicator {
    display: none;
    align-items: center;
    gap: 4px;
    padding: 8px 12px;
    background: #FFFFFF;
    border-radius: 14px;
    width: fit-content;
    border: 1px solid #E2E8F0;
    margin-bottom: 6px;
}

.typing-dot {
    width: 6px;
    height: 6px;
    background: #94A3B8;
    border-radius: 50%;
    animation: typingBounce 1.4s infinite ease-in-out both;
}

.typing-dot:nth-child(1) { animation-delay: -0.32s; }
.typing-dot:nth-child(2) { animation-delay: -0.16s; }

@keyframes typingBounce {
    0%, 80%, 100% { transform: scale(0); }
    40% { transform: scale(1); }
}

/* Footer Input Chatbot */
.chatbot-footer {
    padding: 12px 14px;
    background: #FFFFFF;
    border-top: 1px solid #E2E8F0;
}

.chatbot-input-group {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #F1F5F9;
    border-radius: 20px;
    padding: 4px 6px 4px 14px;
    border: 1px solid transparent;
    transition: all 0.2s;
}

.chatbot-input-group:focus-within {
    border-color: #0284C7;
    background: #FFFFFF;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
}

.chatbot-input {
    border: none;
    background: transparent;
    flex: 1;
    font-size: 13px;
    outline: none;
    color: #0F172A;
}

.chatbot-send-btn {
    width: 34px;
    height: 34px;
    background: #0284C7;
    color: #FFFFFF;
    border: none;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
    flex-shrink: 0;
}
.chatbot-send-btn:hover {
    background: #0369A1;
    transform: scale(1.05);
}

/* Responsive Mobile */
@media (max-width: 576px) {
    .chatbot-container {
        bottom: 16px;
        right: 16px;
    }
    .figur-launcher-btn {
        width: 68px;
        height: 68px;
    }
    .figur-launcher-btn img {
        width: 58px;
        height: 58px;
    }
    .figur-speech-bubble {
        bottom: 78px;
        width: 220px;
    }
    .chatbot-window {
        bottom: 12px;
        right: 12px;
        width: calc(100vw - 24px);
        height: calc(100vh - 80px);
        max-height: 540px;
        border-radius: 20px;
    }
}
</style>

<div class="chatbot-container" id="chatbotRoot">
    <!-- Gelembung Sambutan Figur (Speech Bubble) -->
    <div class="figur-speech-bubble" id="figurSpeechBubble" onclick="toggleChatbotWindow(true)">
        <button type="button" class="bubble-close" onclick="closeSpeechBubble(event)" title="Tutup pesan">&times;</button>
        <div class="d-flex align-items-center gap-2">
            <span class="fs-5">👋</span>
            <div class="lh-sm">
                <span class="d-block fw-bold text-dark fs-8">Halo <?= e($customerName) ?>!</span>
                <span class="text-secondary small fs-9">Butuh bantuan sewa mobil atau ingin chat Admin? Klik saya ya!</span>
            </div>
        </div>
    </div>

    <!-- Tombol Launcher Berkarakter Figur -->
    <div class="figur-launcher-btn" id="figurLauncherBtn" onclick="toggleChatbotWindow(true)" title="Buka Asisten Chatbot Rental">
        <img src="<?= BASE_URL ?>/assets/images/bot-figur.svg" alt="Asisten Figur Rental">
        <span class="figur-online-badge"></span>
        <span class="figur-label-pill"><i class="bi bi-chat-dots-fill me-1 text-info"></i>Bantuan</span>
    </div>

    <!-- Jendela Chatbot Lengkap -->
    <div class="chatbot-window" id="chatbotWindow">
        <!-- Header Chat -->
        <div class="chatbot-header">
            <div class="chatbot-header-info">
                <div class="chatbot-header-avatar">
                    <img src="<?= BASE_URL ?>/assets/images/bot-figur.svg" alt="Renti">
                    <span class="avatar-online"></span>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold fs-7 d-flex align-items-center gap-1">
                        Renti <span class="badge bg-white bg-opacity-25 text-white fs-9 px-1 rounded"><i class="bi bi-stars text-warning me-1"></i>AI Figur</span>
                    </h6>
                    <small class="text-white-50 fs-9 d-block">Asisten Cerdas & Hubungi Admin</small>
                </div>
            </div>
            <div class="chatbot-header-actions d-flex align-items-center gap-1">
                <a href="<?= $waUrl ?>" target="_blank" class="btn btn-sm btn-outline-light rounded-circle p-1" style="width: 30px; height: 30px;" title="Langsung Chat WhatsApp Admin">
                    <i class="bi bi-whatsapp"></i>
                </a>
                <button type="button" onclick="toggleChatbotWindow(false)" title="Tutup Chat">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        <!-- Body / Stream Percakapan -->
        <div class="chatbot-body" id="chatStream">
            <!-- Pesan Sambutan Bot -->
            <div class="chat-msg bot">
                <div class="chat-msg-avatar">
                    <img src="<?= BASE_URL ?>/assets/images/bot-figur.svg" alt="Renti">
                </div>
                <div>
                    <div class="chat-msg-bubble">
                        Hai <strong><?= e($customerName) ?></strong>! 👋 Saya <strong>Renti</strong>,asisten virtual resmi di <strong><?= e($namaRental) ?></strong>.
                        <br><br>
                        Ada yang bisa saya bantu hari ini? Anda dapat memilih pertanyaan cepat di bawah atau langsung menghubungi <strong>Admin Rental</strong> kami.
                        
                        <!-- Card Hubungi Admin Langsung -->
                        <div class="admin-contact-card">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="bi bi-person-badge-fill text-success fs-5"></i>
                                <strong class="fs-8 text-dark">Kontak Langsung Admin</strong>
                            </div>
                            <p class="fs-9 text-secondary mb-2">Admin kami siap melayani pemesanan, ketersediaan armada, dan konsultasi rute.</p>
                            <a href="<?= $waUrl ?>" target="_blank" class="admin-contact-btn">
                                <i class="bi bi-whatsapp"></i> Chat WhatsApp Admin
                            </a>
                        </div>
                    </div>
                    <span class="chat-msg-time"><?= date('H:i') ?></span>

                    <!-- Opsi Topik Bantuan Cepat -->
                    <div class="quick-chips-wrapper">
                        <button type="button" class="chip-btn" onclick="sendQuickQuery('hubungi_admin')">
                            <i class="bi bi-headset text-success"></i> Hubungi Admin
                        </button>
                        <button type="button" class="chip-btn" onclick="sendQuickQuery('cara_sewa')">
                            <i class="bi bi-car-front text-primary"></i> Syarat & Cara Sewa
                        </button>
                        <button type="button" class="chip-btn" onclick="sendQuickQuery('cara_bayar')">
                            <i class="bi bi-credit-card text-warning"></i> Info Pembayaran
                        </button>
                        <button type="button" class="chip-btn" onclick="sendQuickQuery('pembatalan')">
                            <i class="bi bi-x-circle text-danger"></i> Kebijakan Batal & Denda
                        </button>
                        <button type="button" class="chip-btn" onclick="sendQuickQuery('lokasi_kantor')">
                            <i class="bi bi-geo-alt text-info"></i> Lokasi & Jam Buka
                        </button>
                    </div>
                </div>
            </div>

            <!-- Typing indicator -->
            <div class="typing-indicator" id="typingIndicator">
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
            </div>
        </div>

        <!-- Footer Input Pesan -->
        <div class="chatbot-footer">
            <form id="chatbotForm" onsubmit="handleChatSubmit(event)">
                <div class="chatbot-input-group">
                    <input type="text" id="chatInput" class="chatbot-input" placeholder="Tanya sesuatu atau minta kontak admin..." autocomplete="off">
                    <button type="submit" class="chatbot-send-btn" title="Kirim">
                        <i class="bi bi-send-fill" style="font-size: 13px;"></i>
                    </button>
                </div>
            </form>
            <div class="text-center mt-2">
                <small class="text-muted fs-9">
                    <i class="bi bi-shield-check text-success me-1"></i>Didukung Layanan Resmi <?= e($namaRental) ?>
                </small>
            </div>
        </div>
    </div>
</div>

<script>
// Data Dinamis dari Sistem Rental
const BOT_DATA = {
    customerName: <?= json_encode($customerName) ?>,
    namaRental: <?= json_encode($namaRental) ?>,
    waUrl: <?= json_encode($waUrl) ?>,
    noWa: <?= json_encode($waNumber) ?>,
    noTelp: <?= json_encode($noTelp) ?>,
    email: <?= json_encode($emailRental) ?>,
    alamat: <?= json_encode($alamatRental) ?>,
    rekening: <?= json_encode($rekeningBank) ?>,
    ewallet: <?= json_encode($infoEwallet) ?>,
    baseUrl: <?= json_encode(BASE_URL) ?>
};

// Buka / Tutup Jendela Chatbot
function toggleChatbotWindow(show) {
    const windowEl = document.getElementById('chatbotWindow');
    const bubbleEl = document.getElementById('figurSpeechBubble');
    const launcherEl = document.getElementById('figurLauncherBtn');

    if (show) {
        windowEl.style.display = 'flex';
        bubbleEl.style.display = 'none';
        launcherEl.style.display = 'none';
        scrollChatToBottom();
        setTimeout(() => document.getElementById('chatInput').focus(), 150);
    } else {
        windowEl.style.display = 'none';
        launcherEl.style.display = 'flex';
    }
}

// Tutup Speech Bubble
function closeSpeechBubble(e) {
    e.stopPropagation();
    document.getElementById('figurSpeechBubble').style.display = 'none';
}

// Auto Scroll ke Bawah
function scrollChatToBottom() {
    const stream = document.getElementById('chatStream');
    if (stream) {
        stream.scrollTop = stream.scrollHeight;
    }
}

// Format Jam Sekarang
function getCurrentTime() {
    const now = new Date();
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    return hours + ':' + minutes;
}

// Riwayat percakapan untuk konteks multi-turn AI
let chatConversationHistory = [];

// Format Balasan Bot (Mendukung Markdown & HTML)
function formatBotMessage(text) {
    if (!text) return '';

    // Jika sudah berisi elemen tag HTML terstruktur
    if (text.includes('<div') || text.includes('<ul') || text.includes('<p>') || text.includes('<br>') || text.includes('<span')) {
        return text;
    }

    let formatted = text;

    // Convert markdown bold **text** -> <strong>text</strong>
    formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');

    // Convert markdown italic *text* -> <em>text</em>
    formatted = formatted.replace(/\*(.*?)\*/g, '<em>$1</em>');

    // Convert bullet points
    formatted = formatted.replace(/^\s*[-•]\s+(.*)$/gm, '• $1');

    // Convert newlines to <br>
    formatted = formatted.replace(/\n\n+/g, '<br><br>');
    formatted = formatted.replace(/\n/g, '<br>');

    return formatted;
}

// Render Pesan User di Chat
function renderUserMessage(text) {
    const stream = document.getElementById('chatStream');
    const time = getCurrentTime();

    const userInitial = BOT_DATA.customerName.charAt(0).toUpperCase();

    const msgHtml = `
        <div class="chat-msg user">
            <div class="chat-msg-avatar">${userInitial}</div>
            <div>
                <div class="chat-msg-bubble">${escapeHtml(text)}</div>
                <span class="chat-msg-time">${time}</span>
            </div>
        </div>
    `;

    const typingInd = document.getElementById('typingIndicator');
    typingInd.insertAdjacentHTML('beforebegin', msgHtml);
    scrollChatToBottom();
}

// Render Pesan Bot di Chat
function renderBotMessage(replyHtml) {
    const stream = document.getElementById('chatStream');
    const time = getCurrentTime();

    const botHtml = `
        <div class="chat-msg bot">
            <div class="chat-msg-avatar">
                <img src="${BOT_DATA.baseUrl}/assets/images/bot-figur.svg" alt="Renti">
            </div>
            <div>
                <div class="chat-msg-bubble">${replyHtml}</div>
                <span class="chat-msg-time">${time}</span>
            </div>
        </div>
    `;

    const typingInd = document.getElementById('typingIndicator');
    typingInd.insertAdjacentHTML('beforebegin', botHtml);
    scrollChatToBottom();
}

// Kontrol Indikator Mengetik
function showTypingIndicator() {
    const typingInd = document.getElementById('typingIndicator');
    if (typingInd) {
        typingInd.style.display = 'flex';
        scrollChatToBottom();
    }
}

function hideTypingIndicator() {
    const typingInd = document.getElementById('typingIndicator');
    if (typingInd) {
        typingInd.style.display = 'none';
    }
}

// Kirim Pesan ke Backend AI (Google Gemini / Contextual Engine)
async function sendToAiBackend(userText) {
    showTypingIndicator();

    chatConversationHistory.push({
        role: 'user',
        text: userText
    });

    try {
        const response = await fetch(BOT_DATA.baseUrl + '/api/chatbot_ai.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                message: userText,
                history: chatConversationHistory
            })
        });

        const data = await response.json();
        hideTypingIndicator();

        let botReply = '';
        if (data && data.status === 'success' && data.reply) {
            botReply = formatBotMessage(data.reply);
            if (data.wa_url) {
                BOT_DATA.waUrl = data.wa_url;
            }
        } else {
            botReply = generateSmartReply(userText);
        }

        chatConversationHistory.push({
            role: 'model',
            text: botReply
        });

        renderBotMessage(botReply);

    } catch (error) {
        console.warn('AI chatbot API fallback:', error);
        hideTypingIndicator();

        const fallbackReply = generateSmartReply(userText);
        chatConversationHistory.push({
            role: 'model',
            text: fallbackReply
        });

        renderBotMessage(fallbackReply);
    }
}

// Submit Form Chat Pengguna
function handleChatSubmit(e) {
    e.preventDefault();
    const input = document.getElementById('chatInput');
    const text = input.value.trim();
    if (!text) return;

    input.value = '';
    renderUserMessage(text);
    sendToAiBackend(text);
}

// Kirim Query Cepat dari Tombol
function sendQuickQuery(topic) {
    let userText = '';

    if (topic === 'hubungi_admin') {
        userText = 'Bagaimana cara menghubungi Admin rental via WhatsApp atau telepon?';
    } else if (topic === 'cara_sewa') {
        userText = 'Apa saja syarat dan ketentuan sewa lepas kunci serta dengan sopir?';
    } else if (topic === 'cara_bayar') {
        userText = 'Berapa nomor rekening pembayaran dan bagaimana cara upload bukti transfer?';
    } else if (topic === 'pembatalan') {
        userText = 'Bagaimana kebijakan denda pembatalan pemesanan sewa mobil?';
    } else if (topic === 'lokasi_kantor') {
        userText = 'Di mana alamat lengkap kantor rental dan bagaimana jam operasionalnya?';
    }

    if (!userText) return;
    renderUserMessage(userText);
    sendToAiBackend(userText);
}

// Algoritma Respon Cerdas Bot
function generateSmartReply(input) {
    const q = input.toLowerCase();

    // 1. Hubungi Admin / WhatsApp / Telepon / CS
    if (q.includes('admin') || q.includes('wa') || q.includes('whatsapp') || q.includes('telepon') || q.includes('kontak') || q.includes('hubungi') || q.includes('cs') || q.includes('call') || q.includes('person')) {
        return `Tentu! Anda bisa langsung berbicara dengan <strong>Admin ${BOT_DATA.namaRental}</strong> melalui jalur berikut:
        <div class="admin-contact-card">
            <div><i class="bi bi-whatsapp text-success me-1"></i><strong>WhatsApp:</strong> +${BOT_DATA.noWa}</div>
            <div class="mt-1"><i class="bi bi-telephone-fill text-primary me-1"></i><strong>Telepon:</strong> ${BOT_DATA.noTelp}</div>
            <a href="${BOT_DATA.waUrl}" target="_blank" class="admin-contact-btn mt-2">
                <i class="bi bi-whatsapp"></i> Chat WhatsApp Sekarang
            </a>
        </div>
        Silakan klik tombol di atas untuk membuka obrolan langsung di WhatsApp.`;
    }

    // 2. Pembayaran / Rekening / Transfer
    if (q.includes('bayar') || q.includes('transfer') || q.includes('rekening') || q.includes('bank') || q.includes('bca') || q.includes('mandiri') || q.includes('bri') || q.includes('lunas') || q.includes('ewallet') || q.includes('gopay') || q.includes('ovo') || q.includes('dana') || q.includes('struk') || q.includes('bukti')) {
        return `Untuk pembayaran sewa mobil di <strong>${BOT_DATA.namaRental}</strong>, kami menyediakan metode:
        <br><br>
        💳 <strong>Transfer Bank:</strong> ${BOT_DATA.rekening}
        <br>📱 <strong>E-Wallet:</strong> ${BOT_DATA.ewallet}
        <br>💵 <strong>Tunai:</strong> Di kantor rental kami.
        <br><br>
        Setelah transfer, silakan konfirmasi melalui menu <a href="${BOT_DATA.baseUrl}/pelanggan/riwayat.php" class="fw-bold text-primary">Riwayat Pesanan</a> dengan mengunggah foto struk/resi transfer serta mengisi nomor rekening/HP pengirim Anda.`;
    }

    // 3. Pembatalan / Cancel / Denda
    if (q.includes('batal') || q.includes('cancel') || q.includes('denda') || q.includes('fee')) {
        return `Fitur pembatalan dapat Anda lakukan langsung dari halaman <a href="${BOT_DATA.baseUrl}/pelanggan/riwayat.php" class="fw-bold text-primary">Riwayat Pesanan</a>:
        <br><br>
        • Klik tombol <strong>Batalkan</strong> pada pesanan yang ingin dibatalkan.
        <br>• Pilih kategori alasan dan sertakan penjelasan pembatalan.
        <br>• Sesuai kebijakan rental, pembatalan pesanan yang belum diverifikasi dikenakan fee admin Rp 50.000,-, sedangkan yang sudah disetujui dikenakan denda 25%.
        <br>• Pembayaran akan otomatis tidak disetujui (ditolak) dan mobil kembali tersedia.`;
    }

    // 4. Syarat / KTP / Lepas Kunci / Sopir
    if (q.includes('syarat') || q.includes('ktp') || q.includes('sim') || q.includes('lepas kunci') || q.includes('sopir') || q.includes('driver')) {
        return `Syarat sewa mobil di <strong>${BOT_DATA.namaRental}</strong>:
        <br><br>
        • <strong>Lepas Kunci:</strong> KTP asli, SIM A aktif, dan kelengkapan dokumen pendukung. Foto KTP dapat diunggah melalui menu Profil Akun.
        <br>• <strong>Dengan Sopir:</strong> Sangat fleksibel! Cukup sertakan KTP dan lokasi penjemputan, tanpa perlu jaminan dokumen tambahan.
        <br><br>
        Apakah Anda ingin melihat daftar armada yang siap dipesan? Buka <a href="${BOT_DATA.baseUrl}/pages/mobil.php" class="fw-bold text-primary">Daftar Mobil</a>.`;
    }

    // 5. Mobil / Harga / Sewa / Katalog / Armada
    if (q.includes('mobil') || q.includes('harga') || q.includes('sewa') || q.includes('katalog') || q.includes('armada') || q.includes('avanza') || q.includes('innova') || q.includes('brio') || q.includes('pajero') || q.includes('fortuner') || q.includes('alphard') || q.includes('hiace')) {
        return `Kami memiliki beragam armada mobil yang selalu prima, bersih, dan bergaransi:
        <br><br>
        • City Car (Honda Brio, Toyota Agya)
        <br>• MPV Keluarga (Avanza, Xpander, Innova Zenix)
        <br>• SUV Tangguh (Pajero Sport, Fortuner)
        <br>• Luxury & Group (Alphard, HiAce Commuter)
        <br><br>
        Lihat detail harga harian dan spesifikasi lengkapnya di <a href="${BOT_DATA.baseUrl}/pages/mobil.php" class="fw-bold text-primary">Katalog Mobil Rental</a>.`;
    }

    // 6. Alamat / Lokasi / Kantor / Jam Operasional
    if (q.includes('lokasi') || q.includes('alamat') || q.includes('kantor') || q.includes('buka') || q.includes('jam') || q.includes('dimana')) {
        return `📍 <strong>Alamat Kantor Kami:</strong><br>${BOT_DATA.alamat}
        <br><br>
        ⏰ <strong>Jam Pelayanan:</strong><br>
        Sistem pemesanan online kami beroperasi <strong>24 Jam</strong>. Jika ingin berkunjung langsung ke kantor atau serah terima unit malam hari, mohon konfirmasi terlebih dahulu via WhatsApp ke Admin:
        <a href="${BOT_DATA.waUrl}" target="_blank" class="admin-contact-btn mt-2">
            <i class="bi bi-whatsapp"></i> Chat WhatsApp Admin
        </a>`;
    }

    // 7. Salam / Sapaan
    if (q.includes('halo') || q.includes('hai') || q.includes('pagi') || q.includes('siang') || q.includes('sore') || q.includes('malam') || q.includes('assalamualaikum')) {
        return `Halo <strong>${BOT_DATA.customerName}</strong>! 😊 Senang bisa menyapa Anda. Ada hal yang bisa Renti bantu terkait penyewaan mobil hari ini? Anda juga bisa langsung chat Admin via tombol WhatsApp di atas.`;
    }

    // 8. Terima Kasih
    if (q.includes('makasih') || q.includes('terima kasih') || q.includes('thanks') || q.includes('oke') || q.includes('baik')) {
        return `Sama-sama <strong>${BOT_DATA.customerName}</strong>! 🙏 Senang bisa membantu Anda. Jika butuh bantuan lebih lanjut atau ingin konfirmasi armada khusus, langsung hubungi Admin via WhatsApp kami ya! Selamat beraktivitas! 🚗✨`;
    }

    // 9. Respon Default / Bantuan Umum
    return `Terima kasih atas pesan Anda. Untuk mendapatkan informasi lebih lanjut atau bantuan khusus mengenai pertanyaan Anda, Anda dapat langsung terhubung dengan <strong>Admin ${BOT_DATA.namaRental}</strong>:
    <div class="admin-contact-card">
        <div><i class="bi bi-whatsapp text-success me-1"></i><strong>WhatsApp Admin:</strong> +${BOT_DATA.noWa}</div>
        <div class="mt-1"><i class="bi bi-telephone-fill text-primary me-1"></i><strong>Telepon:</strong> ${BOT_DATA.noTelp}</div>
        <a href="${BOT_DATA.waUrl}" target="_blank" class="admin-contact-btn mt-2">
            <i class="bi bi-whatsapp"></i> Hubungi Admin Langsung
        </a>
    </div>`;
}

// Utility Escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

