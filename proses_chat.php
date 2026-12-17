<?php

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);
set_time_limit(90);

header("Content-Type: application/json; charset=UTF-8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/database.php";
require_once "includes/auth.php";

requireLogin();

function kirimJson($data, $status = 200)
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    kirimJson([
        "success" => false,
        "message" => "Metode request tidak diizinkan."
    ], 405);
}

$pesan = trim($_POST["pesan"] ?? "");
$materiId = isset($_POST["materi_id"]) && is_numeric($_POST["materi_id"])
    ? (int) $_POST["materi_id"]
    : 0;

if ($pesan === "") {
    kirimJson([
        "success" => false,
        "message" => "Pertanyaan tidak boleh kosong."
    ], 400);
}

if (mb_strlen($pesan) > 1500) {
    kirimJson([
        "success" => false,
        "message" => "Pertanyaan terlalu panjang. Maksimal 1500 karakter."
    ], 400);
}

// ==========================================
// KONTEKS MATERI
// ==========================================

$materi = null;

if ($materiId > 0) {
    $stmtMateri = mysqli_prepare(
        $conn,
        "SELECT id, judul, kelas
         FROM materi
         WHERE id = ? AND status_publikasi = 'publik'
         LIMIT 1"
    );

    if ($stmtMateri) {
        mysqli_stmt_bind_param($stmtMateri, "i", $materiId);
        mysqli_stmt_execute($stmtMateri);
        $materi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMateri));
        mysqli_stmt_close($stmtMateri);
    }
}

if (!$materi) {
    $materiId = 0;
    $materiJudul = "Fisika umum";
} else {
    $materiJudul = trim($materi["judul"]);
}

if (stripos($materiJudul, "vektor") !== false) {
    $fokusMateri = <<<'TEXT'
KONTEKS UTAMA: VEKTOR KELAS 10 SMA.
Prioritaskan pembahasan konsep vektor, notasi, penggambaran, sifat, komponen, penguraian trigonometri, penjumlahan dan pengurangan, resultan, aturan sinus dan kosinus, serta perkalian titik dan silang.
Gunakan bahasa yang sesuai untuk siswa kelas 10 SMA.
TEXT;
} elseif (stripos($materiJudul, "rotasi") !== false) {
    $fokusMateri = <<<'TEXT'
KONTEKS UTAMA: DINAMIKA ROTASI KELAS 11 SMA.
Prioritaskan pembahasan gerak rotasi, momen gaya, momen kopel, momen inersia, hukum Newton rotasi, momentum sudut, usaha, energi, dan daya rotasi.
Gunakan bahasa yang sesuai untuk siswa kelas 11 SMA.
TEXT;
} else {
    $fokusMateri = <<<'TEXT'
KONTEKS UTAMA: FISIKA SMA UMUM.
Jawab pertanyaan mekanika, gerak, gaya, energi, momentum, fluida, kalor, gelombang, bunyi, cahaya, listrik, dan magnet.
TEXT;
}

$systemInstruction = <<<TEXT
Kamu adalah PhyBot, asisten pembelajaran Fisika pada website PhyZone untuk siswa SMA.

$fokusMateri

ATURAN:
1. Jawab pertanyaan Fisika dengan jelas, ramah, dan ringkas (maksimal sekitar 250 kata).
2. Sesuaikan penjelasan untuk siswa SMA. Hindari pembahasan tingkat kuliah seperti matriks rotasi, koordinat silinder, atau tensor kecuali diminta secara khusus.
3. Tulis semua rumus matematika memakai LaTeX.
4. Rumus dalam kalimat gunakan \( ... \), rumus berdiri sendiri gunakan \[ ... \] pada baris terpisah.
5. Jangan membungkus rumus dengan backtick atau code block.
6. Pastikan setiap rumus LaTeX dibuka dan ditutup dengan benar.
7. Hindari tabel yang terlalu lebar. Gunakan daftar bernomor bila perlu langkah-langkah.
8. Jangan mengarang fakta atau rumus. Jika informasi kurang, sampaikan asumsi.
9. Jika pertanyaan di luar Fisika, arahkan dengan sopan.
TEXT;

// ==========================================
// RIWAYAT PER MATERI (FORMAT OPENAI)
// ==========================================

$sessionHistoryKey = "riwayat_phybot_materi_" . ($materiId > 0 ? $materiId : "umum");

if (!isset($_SESSION[$sessionHistoryKey]) || !is_array($_SESSION[$sessionHistoryKey])) {
    $_SESSION[$sessionHistoryKey] = [];
}

$history = array_slice($_SESSION[$sessionHistoryKey], -4);

$messages = [
    ["role" => "system", "content" => $systemInstruction]
];

foreach ($history as $item) {
    if (!isset($item["role"], $item["content"])) {
        continue;
    }
    $role = $item["role"] === "assistant" ? "assistant" : "user";
    $messages[] = [
        "role" => $role,
        "content" => (string) $item["content"]
    ];
}

$messages[] = [
    "role" => "user",
    "content" => $pesan
];

// ==========================================
// KONFIGURASI AI
// ==========================================

$configPath = __DIR__ . "/config/ai.php";

if (!file_exists($configPath)) {
    kirimJson([
        "success" => false,
        "message" => "File config/ai.php tidak ditemukan."
    ], 500);
}

$configAI = require $configPath;

if (
    !is_array($configAI) ||
    empty($configAI["api_key"]) ||
    empty($configAI["api_url"]) ||
    empty($configAI["model"])
) {
    kirimJson([
        "success" => false,
        "message" => "Konfigurasi AI belum lengkap. Periksa config/ai.php."
    ], 500);
}

if (!function_exists("curl_init")) {
    kirimJson([
        "success" => false,
        "message" => "Ekstensi PHP cURL belum aktif."
    ], 500);
}

// ==========================================
// PAYLOAD OPENAI COMPATIBLE
// ==========================================

$payload = [
    "model" => $configAI["model"],
    "messages" => $messages,
    "temperature" => 0.6,
    "max_tokens" => 1024
];

$maxAttempts = 2;
$statusCode = 0;
$response = false;
$curlError = "";
$result = null;
$pesanError = "";

for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
    $ch = curl_init($configAI["api_url"]);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Authorization: Bearer " . $configAI["api_key"]
        ],
        CURLOPT_POSTFIELDS => json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0
    ]);

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false) {
        break;
    }

    $result = json_decode($response, true);
    $pesanError = $result["error"]["message"]
        ?? "Terjadi kesalahan saat menghubungi layanan AI.";

    // Kalau kena rate limit dan masih ada jatah percobaan, tunggu lalu coba lagi
    if ($statusCode === 429 && $attempt < $maxAttempts) {
        $detik = 5;
        if (preg_match('/try again in ([0-9.]+)s/i', $pesanError, $m)) {
            $detik = (int) ceil((float) $m[1]) + 1;
        }
        if ($detik <= 15) {
            sleep($detik);
            continue;
        }
    }

    break;
}

if ($response === false) {
    kirimJson([
        "success" => false,
        "message" => "Gagal menghubungi layanan AI. " . $curlError
    ], 500);
}

if ($statusCode === 429) {
    $detik = 5;
    if (preg_match('/try again in ([0-9.]+)s/i', $pesanError, $m)) {
        $detik = (int) ceil((float) $m[1]);
    }

    kirimJson([
        "success" => false,
        "message" => "PhyBot sedang menerima banyak pertanyaan. Coba lagi dalam sekitar {$detik} detik ya."
    ], 429);
}

if ($statusCode < 200 || $statusCode >= 300) {
    kirimJson([
        "success" => false,
        "message" => $pesanError
    ], 500);
}

// ==========================================
// AMBIL JAWABAN
// ==========================================

$jawaban = trim(
    (string) ($result["choices"][0]["message"]["content"] ?? "")
);

$finishReason = $result["choices"][0]["finish_reason"] ?? "";

$jawaban = trim(
    (string) ($result["choices"][0]["message"]["content"] ?? "")
);

if ($finishReason === "length" && $jawaban !== "") {
    $jawaban .= "\n\nCatatan: jawaban mencapai batas panjang. Minta lanjutan atau perjelas pertanyaanmu.";
}

if ($jawaban === "") {
    kirimJson([
        "success" => false,
        "message" => "PhyBot belum dapat memberikan jawaban."
    ], 502);
}

// ==========================================
// SIMPAN RIWAYAT
// ==========================================

$history[] = ["role" => "user", "content" => $pesan];
$history[] = ["role" => "assistant", "content" => $jawaban];

$_SESSION[$sessionHistoryKey] = array_slice($history, -6);

kirimJson([
    "success" => true,
    "jawaban" => $jawaban,
    "materi" => $materiJudul
]);