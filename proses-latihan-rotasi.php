
<?php
$pageTitle = "Hasil Latihan Dinamika Rotasi";

require_once "config/database.php";
require_once "includes/auth.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

// ==========================================
// FUNGSI BANTU
// ==========================================
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function berhenti($pesan) {
    echo "<div style='font-family:Arial;padding:30px;text-align:center'>";
    echo "<h2>Terjadi Kesalahan</h2>";
    echo "<p>" . e($pesan) . "</p>";
    echo "<a href='materi-detail.php?id=2'>Kembali ke Materi</a>";
    echo "</div>";
    exit;
}

// ==========================================
// VALIDASI REQUEST DAN CSRF
// ==========================================
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: materi-detail.php?id=2");
    exit;
}

$token = $_POST["csrf_token"] ?? "";
$tokenSession = $_SESSION["csrf_latihan_rotasi"] ?? "";

if (
    empty($token) ||
    empty($tokenSession) ||
    !hash_equals($tokenSession, $token)
) {
    berhenti("Sesi latihan tidak valid. Silakan ulangi latihan.");
}

$materiId = filter_input(INPUT_POST, "materi_id", FILTER_VALIDATE_INT);
$bagian = strtoupper(trim($_POST["bagian"] ?? ""));
$jawaban = $_POST["jawaban"] ?? [];

if ($materiId != 2) {
    berhenti("Materi tidak valid.");
}

$bagianValid = ["A", "B", "C", "D", "E", "ESAI"];

if (!in_array($bagian, $bagianValid, true)) {
    berhenti("Bagian latihan tidak valid.");
}

if (!is_array($jawaban)) {
    berhenti("Format jawaban tidak valid.");
}

$siswaId = $_SESSION["siswa_id"] ?? 0;

if (!$siswaId) {
    berhenti("Data siswa tidak ditemukan. Silakan login kembali.");
}

$siswaId = (int) $siswaId;

// ==========================================
// VALIDASI MATERI
// ==========================================
$stmtMateri = mysqli_prepare(
    $conn,
    "SELECT id, judul FROM materi
     WHERE id = ?
       AND judul = 'Dinamika Rotasi'
       AND status_publikasi = 'publik'
     LIMIT 1"
);

if (!$stmtMateri) {
    berhenti("Gagal memeriksa data materi.");
}

mysqli_stmt_bind_param($stmtMateri, "i", $materiId);
mysqli_stmt_execute($stmtMateri);

$resultMateri = mysqli_stmt_get_result($stmtMateri);
$materi = mysqli_fetch_assoc($resultMateri);

mysqli_stmt_close($stmtMateri);

if (!$materi) {
    berhenti("Materi Dinamika Rotasi tidak ditemukan.");
}

// ==========================================
// AMBIL SOAL DINAMIKA ROTASI
// ==========================================
if ($bagian === "ESAI") {
    $sqlSoal = "SELECT *
                FROM soal_dinamika_rotasi
                WHERE jenis_soal = 'esai'
                ORDER BY id ASC";

    $stmtSoal = mysqli_prepare($conn, $sqlSoal);

} else {
    $sqlSoal = "SELECT *
                FROM soal_dinamika_rotasi
                WHERE subbab = ?
                  AND jenis_soal = 'pilihan_ganda'
                ORDER BY id ASC";

    $stmtSoal = mysqli_prepare($conn, $sqlSoal);

    if ($stmtSoal) {
        mysqli_stmt_bind_param($stmtSoal, "s", $bagian);
    }
}

if (!$stmtSoal) {
    berhenti("Gagal mengambil soal dari database.");
}

mysqli_stmt_execute($stmtSoal);
$resultSoal = mysqli_stmt_get_result($stmtSoal);

$daftarSoal = [];

while ($row = mysqli_fetch_assoc($resultSoal)) {
    $daftarSoal[] = $row;
}

mysqli_stmt_close($stmtSoal);

if (count($daftarSoal) === 0) {
    berhenti("Soal untuk bagian ini belum tersedia.");
}

// ==========================================
// HITUNG NILAI DAN SIAPKAN JAWABAN
// ==========================================
$totalSoal = count($daftarSoal);
$jumlahBenar = 0;
$jumlahSalah = 0;
$jumlahTerjawab = 0;
$hasilJawaban = [];

foreach ($daftarSoal as $soal) {
    $soalId = (int) $soal["id"];

    $jawabanSiswa = $jawaban[$soalId] ?? "";

    if (!is_scalar($jawabanSiswa)) {
        $jawabanSiswa = "";
    }

    $jawabanSiswa = trim((string) $jawabanSiswa);

    $kunci = strtolower(trim((string) ($soal["kunci_jawaban"] ?? "")));
    $jenis = strtolower(trim((string) ($soal["jenis_soal"] ?? "pilihan_ganda")));

    $statusBenar = null;

    if ($jenis === "esai" || $bagian === "ESAI") {

        // Esai belum dinilai otomatis.
        if ($jawabanSiswa !== "") {
            $jumlahTerjawab++;
        }

        $statusBenar = null;

    } else {

        if ($jawabanSiswa !== "") {
            $jumlahTerjawab++;
        }

        if (
            $jawabanSiswa !== "" &&
            strtolower($jawabanSiswa) === $kunci
        ) {
            $jumlahBenar++;
            $statusBenar = 1;
        } else {
            $jumlahSalah++;
            $statusBenar = 0;
        }
    }

    $hasilJawaban[] = [
        "soal" => $soal,
        "jawaban" => $jawabanSiswa,
        "status" => $statusBenar
    ];
}

// ==========================================
// HITUNG NILAI AKHIR
// ==========================================
if ($bagian === "ESAI") {
    $nilai = 0;
} else {
    $nilai = round(($jumlahBenar / $totalSoal) * 100, 2);
}

// ==========================================
// SIMPAN HASIL DAN JAWABAN
// ==========================================
mysqli_begin_transaction($conn);

try {

    // SIMPAN HASIL LATIHAN
    $stmtHasil = mysqli_prepare(
        $conn,
        "INSERT INTO hasil_latihan_rotasi
        (
            siswa_id,
            materi_id,
            bagian,
            jumlah_benar,
            jumlah_salah,
            nilai
        )
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    if (!$stmtHasil) {
        throw new Exception(
            "Gagal menyiapkan hasil: " . mysqli_error($conn)
        );
    }

    // i = integer
    // s = string
    // d = double
    mysqli_stmt_bind_param(
        $stmtHasil,
        "iisiid",
        $siswaId,
        $materiId,
        $bagian,
        $jumlahBenar,
        $jumlahSalah,
        $nilai
    );

    if (!mysqli_stmt_execute($stmtHasil)) {
        throw new Exception(
            "Gagal menyimpan hasil: " . mysqli_stmt_error($stmtHasil)
        );
    }

    $hasilId = mysqli_insert_id($conn);

    mysqli_stmt_close($stmtHasil);

    if (!$hasilId) {
        throw new Exception("ID hasil latihan tidak berhasil dibuat.");
    }

    // SIMPAN JAWABAN SISWA
    $stmtJawaban = mysqli_prepare(
        $conn,
        "INSERT INTO 
        jawaban_siswa_rotasi
        (hasil_id, soal_rotasi_id, jawaban, status_benar)

        VALUES (?, ?, ?, ?)"
    );

    if (!$stmtJawaban) {
        throw new Exception(
            "Gagal menyiapkan jawaban: " . mysqli_error($conn)
        );
    }

    foreach ($hasilJawaban as $item) {

        $soalId = (int) $item["soal"]["id"];
        $jawabanSiswa = $item["jawaban"];
        $statusBenar = $item["status"];

        mysqli_stmt_bind_param(
            $stmtJawaban,
            "iisi",
            $hasilId,
            $soalId,
            $jawabanSiswa,
            $statusBenar
        );

        if (!mysqli_stmt_execute($stmtJawaban)) {
            throw new Exception(
                "Gagal menyimpan jawaban soal ID "
                . $soalId
                . ": "
                . mysqli_stmt_error($stmtJawaban)
            );
        }
    }

    mysqli_stmt_close($stmtJawaban);

    // SEMUA BERHASIL, SIMPAN PERMANEN
    mysqli_commit($conn);

} catch (Throwable $error) {
    mysqli_rollback($conn);

    die(
        "<h3>ERROR LATIHAN ROTASI</h3>" .
        "<pre>" . htmlspecialchars($error->getMessage(), ENT_QUOTES, "UTF-8") . "</pre>"
    );
}

// ==========================================
// TAMPILAN HASIL LATIHAN
// ==========================================
unset($_SESSION["csrf_latihan_rotasi"]);

$namaBagian = [
    "A" => "Momen Gaya dan Momen Kopel",
    "B" => "Momen Inersia",
    "C" => "Momentum Sudut",
    "D" => "Usaha, Energi, dan Daya pada Gerak Rotasi",
    "E" => "Hukum Newton pada Gerak Rotasi",
    "ESAI" => "Latihan Esai"
];

?>
<?php require_once "includes/head.php"; ?>

<body class="min-h-screen bg-warmwhite font-body text-darktext">

<?php require_once "includes/navbar.php"; ?>

<main class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:py-14">

    <!-- HEADER HASIL -->
    <section class="relative isolate overflow-hidden rounded-3xl bg-navy shadow-xl">
        <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-blue-400/20 blur-3xl"></div>
        <div class="absolute -bottom-24 left-1/4 h-64 w-64 rounded-full bg-sky-300/10 blur-3xl"></div>

        <div class="relative z-10 px-6 py-10 text-center sm:px-10 sm:py-12">
            <div class="mx-auto max-w-2xl">
                <span class="inline-flex rounded-full border border-white/20 bg-white/15 px-4 py-1.5 text-xs font-semibold uppercase tracking-wider text-white">
                    Latihan Selesai
                </span>

                <h1 class="mt-4 font-heading text-2xl font-bold text-white sm:text-3xl">
                    <?= e($namaBagian[$bagian]) ?>
                </h1>

                <?php if ($bagian !== "ESAI"): ?>
                    <div class="mt-6">
                        <p class="text-xs font-semibold uppercase tracking-wider text-white/70">
                            Nilai Latihan Kamu
                        </p>
                        <p class="mt-1 font-heading text-5xl font-extrabold text-softyellow sm:text-6xl">
                            <?= number_format($nilai, 2, ",", ".") ?>
                        </p>
                        <p class="mt-2 text-sm text-white/80">
                            <?= $jumlahBenar ?> benar dari <?= $totalSoal ?> soal
                        </p>
                    </div>
                <?php else: ?>
                    <p class="mt-4 text-sm leading-relaxed text-white/80">
                        Jawaban esai kamu sudah tersimpan. Cocokkan jawabanmu dengan pedoman jawaban di bawah.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php if ($bagian !== "ESAI"): ?>
        <!-- RINGKASAN NILAI -->
        <section class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="rounded-2xl border border-green-200 bg-green-50 p-5 text-center shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-green-700/80">
                    Jawaban Benar
                </p>
                <p class="mt-1 font-heading text-3xl font-bold text-green-700">
                    <?= $jumlahBenar ?>
                </p>
            </div>

            <div class="rounded-2xl border border-red-200 bg-red-50 p-5 text-center shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-red-700/80">
                    Jawaban Salah
                </p>
                <p class="mt-1 font-heading text-3xl font-bold text-red-700">
                    <?= $jumlahSalah ?>
                </p>
            </div>
        </section>
    <?php else: ?>
        <!-- INFO ESAI -->
        <section class="mt-6 rounded-2xl border border-softyellow/60 bg-softyellow/20 p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-heading text-sm font-bold text-navy">
                        Jawaban Esai Tersimpan
                    </p>
                    <p class="mt-1 text-sm leading-relaxed text-darktext/70">
                        Jawaban esai belum dinilai secara otomatis. Gunakan pedoman jawaban untuk mencocokkan.
                    </p>
                </div>
                <span class="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-navy">
                    <?= $jumlahTerjawab ?> / <?= $totalSoal ?> terjawab
                </span>
            </div>
        </section>
    <?php endif; ?>

    <!-- PEMBAHASAN -->
    <section class="mt-8">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                    Review Jawaban
                </p>
                <h2 class="mt-1 font-heading text-xl font-bold text-navy sm:text-2xl">
                    Pembahasan dan Evaluasi
                </h2>
            </div>
            <span class="rounded-full bg-lavender px-3 py-1 text-xs font-semibold text-navy">
                <?= $totalSoal ?> Soal
            </span>
        </div>

        <div class="space-y-4">
            <?php foreach ($hasilJawaban as $index => $item): ?>
                <?php
                $soal = $item["soal"];
                $jawabanSiswa = $item["jawaban"];
                $status = $item["status"];

                $jenis = strtolower($soal["jenis_soal"] ?? "pilihan_ganda");
                $kunci = strtolower($soal["kunci_jawaban"] ?? "");

                $opsi = [
                    "a" => $soal["opsi_a"] ?? "",
                    "b" => $soal["opsi_b"] ?? "",
                    "c" => $soal["opsi_c"] ?? "",
                    "d" => $soal["opsi_d"] ?? ""
                ];
                ?>

                <article class="overflow-hidden rounded-2xl border border-darktext/10 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-darktext/10 bg-warmwhite/70 px-5 py-3.5 sm:px-6">
                        <span class="font-heading text-sm font-bold text-navy">
                            Soal <?= $index + 1 ?>
                        </span>

                        <?php if ($jenis === "esai" || $bagian === "ESAI"): ?>
                            <span class="rounded-full bg-softyellow/60 px-3 py-1 text-xs font-semibold text-navy">
                                Esai
                            </span>
                        <?php elseif ($status === 1): ?>
                            <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                Benar
                            </span>
                        <?php else: ?>
                            <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                Salah
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="p-5 sm:p-6">
                        <p class="font-semibold leading-relaxed text-darktext">
                            <?= nl2br(e($soal["pertanyaan"])) ?>
                        </p>

                        <?php if ($jenis === "esai" || $bagian === "ESAI"): ?>
                            <div class="mt-4 space-y-3">
                                <div class="rounded-xl border border-darktext/10 bg-warmwhite p-4">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                                        Jawaban Kamu
                                    </p>
                                    <p class="mt-2 text-sm leading-relaxed text-darktext/90 whitespace-pre-line">
                                        <?= $jawabanSiswa !== "" ? e($jawabanSiswa) : "Tidak dijawab." ?>
                                    </p>
                                </div>

                                <div class="rounded-xl border border-blue-100 bg-lightblue/40 p-4">
                                    <p class="text-xs font-semibold uppercase tracking-wider text-navy/70">
                                        Pedoman Jawaban
                                    </p>
                                    <p class="mt-2 text-sm leading-relaxed text-darktext/90 whitespace-pre-line">
                                        <?= nl2br(e($soal["kunci_esai"] ?? "Pedoman jawaban belum tersedia.")) ?>
                                    </p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="mt-4 space-y-2.5">
                                <?php foreach ($opsi as $huruf => $isi): ?>
                                    <?php
                                    $kelasOpsi = "border-darktext/10 bg-warmwhite text-darktext/80";

                                    if ($huruf === $kunci) {
                                        $kelasOpsi = "border-green-200 bg-green-50 text-green-900";
                                    } elseif ($huruf === strtolower($jawabanSiswa) && $status === 0) {
                                        $kelasOpsi = "border-red-200 bg-red-50 text-red-900";
                                    }
                                    ?>

                                    <div class="flex items-start gap-3 rounded-xl border p-3.5 text-sm leading-relaxed <?= $kelasOpsi ?>">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/80 font-heading text-xs font-bold uppercase text-navy shadow-sm">
                                            <?= e($huruf) ?>
                                        </span>

                                        <div class="flex-1">
                                            <?= e($isi) ?>

                                            <?php if ($huruf === $kunci): ?>
                                                <span class="ml-1.5 inline-flex rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-green-800">
                                                    Kunci Jawaban
                                                </span>
                                            <?php endif; ?>

                                            <?php if ($huruf === strtolower($jawabanSiswa) && $status === 0): ?>
                                                <span class="ml-1.5 inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-red-800">
                                                    Jawabanmu
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="mt-4 rounded-xl border border-blue-100 bg-lightblue/40 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wider text-navy/70">
                                    Pembahasan
                                </p>
                                <p class="mt-2 text-sm leading-relaxed text-darktext/90 whitespace-pre-line">
                                    <?= nl2br(e($soal["pembahasan"] ?? "Pembahasan belum tersedia.")) ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- NAVIGASI BAWAH -->
    <div class="mt-10 flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
        <a
            href="materi-detail.php?id=<?= (int) $materiId ?>"
            class="inline-flex items-center justify-center gap-2 rounded-full border-2 border-darktext/15 bg-white px-6 py-3 text-sm font-semibold text-darktext transition hover:border-navy hover:text-navy"
        >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6"/>
            </svg>
            Kembali ke Materi
        </a>

        <a
            href="latihan-rotasi.php?bagian=<?= urlencode($bagian) ?>"
            class="inline-flex items-center justify-center rounded-full bg-navy px-6 py-3 text-sm font-semibold text-warmwhite transition hover:bg-blue"
        >
            Ulangi Latihan
        </a>
    </div>

</main>

<?php require_once "includes/footer.php"; ?>

</body>
</html>