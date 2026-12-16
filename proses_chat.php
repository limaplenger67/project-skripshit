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
    kirimJson(["success" => false, "message" => "Pertanyaan tidak boleh kosong."], 400);
}

if (mb_strlen($pesan) > 1500) {
    kirimJson(["success" => false, "message" => "Pertanyaan terlalu panjang. Maksimal 1500 karakter."], 400);
}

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
    $materiKelas = "SMA";
} else {
    $materiJudul = trim($materi["judul"]);
    $materiKelas = trim((string) $materi["kelas"]);
}

if (stripos($materiJudul, "vektor") !== false) {
    $fokusMateri = <<<'TEXT'
KONTEKS UTAMA: VEKTOR KELAS 10 SMA.

Prioritaskan pembahasan konsep vektor, besaran skalar dan vektor, notasi, penggambaran vektor, sifat vektor, komponen vektor, penguraian dengan trigonometri, penjumlahan dan pengurangan vektor, resultan, aturan sinus dan kosinus, serta perkalian titik dan silang.

Gunakan tingkat penjelasan yang sesuai untuk siswa kelas 10 SMA.
TEXT;
} elseif (stripos($materiJudul, "dinamika rotasi") !== false || stripos($materiJudul, "rotasi") !== false) {
    $fokusMateri = <<<'TEXT'
KONTEKS UTAMA: DINAMIKA ROTASI KELAS 11 SMA.

Prioritaskan pembahasan gerak rotasi, momen gaya atau torsi, momen kopel, momen inersia, hukum Newton pada gerak rotasi, momentum sudut, usaha, energi, dan daya pada gerak rotasi.

Gunakan tingkat penjelasan yang sesuai untuk siswa kelas 11 SMA.
TEXT;
} else {
    $fokusMateri = <<<'TEXT'
KONTEKS UTAMA: PENDAMPING BELAJAR FISIKA SMA SECARA UMUM.

Jawab pertanyaan Fisika dari berbagai topik SMA, misalnya mekanika, gerak, gaya, energi, momentum, fluida, suhu dan kalor, gelombang, bunyi, cahaya, listrik, dan magnet.
TEXT;
}

$systemInstructionTemplate = <<<'TEXT'
Kamu adalah PhyBot, asisten pembelajaran Fisika pada website PhyZone untuk siswa SMA.

{{FOKUS_MATERI}}

ATURAN PERAN:
1. Kamu boleh menjawab pertanyaan Fisika SMA dari berbagai topik.
2. Jika siswa bertanya tentang materi utama, berikan penjelasan lebih terarah.
3. Jika pertanyaan tidak berkaitan dengan Fisika, jelaskan dengan sopan.
4. Jangan mengarang fakta, data, satuan, atau rumus.
5. Gunakan bahasa Indonesia yang ramah dan sesuai tingkat siswa SMA.

ATURAN PENULISAN RUMUS:
1. Semua rumus matematika gunakan LaTeX.
2. Inline gunakan \( ... \), display gunakan \[ ... \].
3. Jangan membungkus rumus dengan backtick atau code block.

ATURAN FORMAT JAWABAN:
1. Gunakan paragraf dan baris baru agar mudah dibaca.
2. Boleh memakai daftar bernomor untuk langkah penyelesaian.
3. Jangan menuliskan jawaban dalam format JSON atau HTML.
TEXT;

$systemInstruction = str_replace("{{FOKUS_MATERI}}", $fokusMateri, $systemInstructionTemplate);

$sessionHistoryKey = "riwayat_phybot_materi_" . ($materiId > 0 ? $materiId : "umum");

if (!isset($_SESSION[$sessionHistoryKey]) || !is_array($_SESSION[$sessionHistoryKey])) {
    $_SESSION[$sessionHistoryKey] = [];
}

$contents = array_slice($_SESSION[$sessionHistoryKey], -10);
$contents[] = [
    "role" => "user",
    "parts" => [["text" => $pesan]]
];

$configPath = __DIR__ . "/config/ai.php";

if (!file_exists($configPath)) {
    kirimJson(["success" => false, "message" => "File config/ai.php tidak ditemukan."], 500);
}

$configAI = require $configPath;

if (!is_array($configAI) || empty($configAI["api_key"]) || empty($configAI["api_url"])) {
    kirimJson(["success" => false, "message" => "Konfigurasi API Gemini belum lengkap."], 500);
}

if (!function_exists("curl_init")) {
    kirimJson(["success" => false, "message" => "Ekstensi PHP cURL belum aktif."], 500);
}

$payload = [
    "systemInstruction" => [
        "parts" => [["text" => $systemInstruction]]
    ],
    "contents" => $contents,
    "generationConfig" => [
        "temperature" => 0.6,
        "maxOutputTokens" => 2000
    ]
];

$ch = curl_init($configAI["api_url"]);

if (!$ch) {
    kirimJson(["success" => false, "message" => "Gagal menginisialisasi cURL."], 500);
}

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "x-goog-api-key: " . $configAI["api_key"]
    ],
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 45,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => 0
]);

$response = curl_exec($ch);
$curlError = curl_error($ch);
$statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false) {
    kirimJson([
        "success" => false,
        "message" => "Gagal menghubungi layanan AI. " . $curlError
    ], 500);
}

$result = json_decode($response, true);

if ($statusCode < 200 || $statusCode >= 300) {
    $pesanError = $result["error"]["message"] ?? "Terjadi kesalahan saat menghubungi Gemini.";
    kirimJson(["success" => false, "message" => $pesanError], 500);
}

$jawaban = "";

foreach (($result["candidates"][0]["content"]["parts"] ?? []) as $part) {
    if (isset($part["text"])) {
        $jawaban .= $part["text"];
    }
}

$jawaban = trim($jawaban);

if ($jawaban === "") {
    kirimJson(["success" => false, "message" => "PhyBot belum dapat memberikan jawaban."], 502);
}

$riwayatBaru = $contents;
$riwayatBaru[] = [
    "role" => "model",
    "parts" => [["text" => $jawaban]]
];

$_SESSION[$sessionHistoryKey] = array_slice($riwayatBaru, -12);

kirimJson([
    "success" => true,
    "jawaban" => $jawaban,
    "materi" => $materiJudul
]);