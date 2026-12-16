
<?php
$pageTitle = "Latihan Soal Dinamika Rotasi";

require_once "config/database.php";
require_once "includes/auth.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$bagian = strtoupper(trim($_GET["bagian"] ?? ""));

$daftarBagian = [
    "A", "B", "C", "D", "E", "ESAI"
];

if (!in_array($bagian, $daftarBagian, true)) {
    header("Location: materi.php");
    exit;
}

$namaBagian = [
    "A" => "Momen Gaya dan Momen Kopel",
    "B" => "Momen Inersia",
    "C" => "Momentum Sudut",
    "D" => "Usaha, Energi, dan Daya pada Gerak Rotasi",
    "E" => "Hukum Newton pada Gerak Rotasi",
    "ESAI" => "Evaluasi Esai"
];

// Ambil materi Dinamika Rotasi
$stmtMateri = mysqli_prepare(
    $conn,
    "SELECT id, judul, kelas
     FROM materi
     WHERE judul = 'Dinamika Rotasi'
     AND status_publikasi = 'publik'
     LIMIT 1"
);

mysqli_stmt_execute($stmtMateri);
$resultMateri = mysqli_stmt_get_result($stmtMateri);
$materi = mysqli_fetch_assoc($resultMateri);
mysqli_stmt_close($stmtMateri);

if (!$materi) {
    exit("Materi Dinamika Rotasi tidak ditemukan.");
}

$materiId = (int) $materi["id"];

// Cek status kunci bagian
$bagianSelesaiRotasi = [];
$siswaId = (int) $_SESSION["siswa_id"];

$stmtHasil = mysqli_prepare(
    $conn,
    "SELECT DISTINCT bagian
     FROM hasil_latihan_rotasi
     WHERE siswa_id = ?
       AND materi_id = ?"
);

mysqli_stmt_bind_param($stmtHasil, "ii", $siswaId, $materiId);
mysqli_stmt_execute($stmtHasil);

$resultHasil = mysqli_stmt_get_result($stmtHasil);

while ($row = mysqli_fetch_assoc($resultHasil)) {
    $bagianSelesaiRotasi[] = $row["bagian"];
}

mysqli_stmt_close($stmtHasil);

$bagianTerbuka = [
    "A" => true,
    "B" => in_array("A", $bagianSelesaiRotasi, true),
    "C" => in_array("B", $bagianSelesaiRotasi, true),
    "D" => in_array("C", $bagianSelesaiRotasi, true),
    "E" => in_array("D", $bagianSelesaiRotasi, true),
    "ESAI" => in_array("E", $bagianSelesaiRotasi, true)
];

if (!$bagianTerbuka[$bagian]) {
    header("Location: materi-detail.php?id=" . $materiId);
    exit;
}

// Tolak akses kalau bagian masih terkunci
if (!$bagianTerbuka[$bagian]) {
    header("Location: materi-detail.php?id=" . $materiId);
    exit;
}
$daftarSoal = [];

// Ambil soal dari tabel khusus Dinamika Rotasi
if ($bagian === "ESAI") {

    $stmtSoal = mysqli_prepare(
        $conn,
        "SELECT
            id,
            subbab,
            tingkat_kognitif,
            jenis_soal,
            pertanyaan
         FROM soal_dinamika_rotasi
         WHERE jenis_soal = 'esai'
         ORDER BY subbab ASC, id ASC"
    );

    mysqli_stmt_execute($stmtSoal);
    $resultSoal = mysqli_stmt_get_result($stmtSoal);

    while ($row = mysqli_fetch_assoc($resultSoal)) {
        $daftarSoal[] = $row;
    }

    mysqli_stmt_close($stmtSoal);

} else {

    $stmtSoal = mysqli_prepare(
        $conn,
        "SELECT
            id,
            subbab,
            tingkat_kognitif,
            jenis_soal,
            pertanyaan,
            opsi_a,
            opsi_b,
            opsi_c,
            opsi_d,
            kunci_jawaban
         FROM soal_dinamika_rotasi
         WHERE subbab = ?
         AND jenis_soal = 'pilihan_ganda'
         ORDER BY id ASC"
    );

    mysqli_stmt_bind_param($stmtSoal, "s", $bagian);
    mysqli_stmt_execute($stmtSoal);

    $resultSoal = mysqli_stmt_get_result($stmtSoal);

    while ($row = mysqli_fetch_assoc($resultSoal)) {
        $daftarSoal[] = $row;
    }

    mysqli_stmt_close($stmtSoal);
}

$totalSoal = count($daftarSoal);

$_SESSION["csrf_latihan_rotasi"] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION["csrf_latihan_rotasi"];

require_once "includes/head.php";
?>

<style>
    .pilihan {
        align-items: center !important;
    }

    .pilihan .dot {
        position: relative !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 20px !important;
        height: 20px !important;
        margin-top: 0 !important;
        padding: 0 !important;
        border: 2px solid #cbd5e1 !important;
        border-radius: 9999px !important;
        box-sizing: border-box !important;
        background: transparent !important;
        flex-shrink: 0 !important;
    }

    .pilihan .dot::after {
        content: "" !important;
        display: block !important;
        position: static !important;
        inset: auto !important;
        margin: 0 !important;
        width: 10px !important;
        height: 10px !important;
        border-radius: 9999px !important;
        background: #173A70 !important;
        transform-origin: center center !important;
        /* Geser 0.6px ke kanan & bawah biar pas di tengah visual */
        transform: translate(0.6px, 0.6px) scale(0) !important;
        transition: transform 0.2s ease !important;
    }

    .pilihan-input:checked + .pilihan .dot {
        border-color: rgba(255, 255, 255, 0.9) !important;
    }

    .pilihan-input:checked + .pilihan .dot::after {
        background: #F8C95B !important;
        transform: translate(0.6px, 0.6px) scale(1) !important;
    }
</style>

<body class="bg-warmwhite text-darktext">

<?php require_once "includes/navbar.php"; ?>

<main class="max-w-5xl mx-auto px-4 py-10">

    <!-- PROGRESS BAR -->
    <div class="sticky top-24 z-40 mb-6 rounded-2xl border border-darktext/10 bg-white/90 p-4 shadow-sm backdrop-blur">
        <div class="flex items-center justify-between gap-3">
            <p class="text-sm font-semibold text-navy" id="progress-teks">
                0 soal terjawab
            </p>

            <a
                href="materi-detail.php?id=<?= $materiId ?>"
                class="inline-flex items-center gap-1 text-xs font-semibold text-blue transition hover:text-navy"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
                Kembali
            </a>
        </div>

        <div class="progress-track mt-2 h-2.5">
            <div
                id="progress-terjawab"
                class="progress-fill h-full"
                style="width: 0%"
            ></div>
        </div>
    </div>

    <div class="rounded-2xl border border-darktext/10 bg-white p-6 shadow-sm md:p-8">

        <div class="mb-8 reveal">
            <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-blue">
                Latihan Soal Dinamika Rotasi
            </p>

            <h1 class="font-heading text-2xl font-bold text-navy md:text-3xl">
                <?= e($namaBagian[$bagian]) ?>
            </h1>

            <p class="mt-2 text-darktext/60">
                Kerjakan soal berikut dengan teliti dan pilih jawaban yang paling tepat.
            </p>
        </div>

        <?php if ($totalSoal === 0): ?>

            <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-5">
                <h2 class="mb-2 font-bold text-yellow-800">
                    Soal Belum Tersedia
                </h2>

                <p class="text-sm text-yellow-800">
                    Belum ada soal yang tersedia untuk
                    <?= e($namaBagian[$bagian]) ?>.
                    Silakan kembali ke halaman materi.
                </p>
            </div>

        <?php else: ?>

            <div class="reveal mb-8 rounded-xl border border-blue-100 bg-lightblue/60 p-4">
                <p class="font-semibold text-navy">
                    Petunjuk Pengerjaan
                </p>

                <p class="mt-1 text-sm text-darktext/70">
                    <?php if ($bagian === "ESAI"): ?>
                        Jawablah setiap pertanyaan dengan uraian yang jelas dan lengkap.
                    <?php else: ?>
                        Pilih satu jawaban yang paling tepat pada setiap soal.
                    <?php endif; ?>
                </p>

                <p class="mt-3 text-sm font-semibold text-navy">
                    Jumlah soal: <?= $totalSoal ?>
                </p>
            </div>

            <form
                id="form-latihan"
                action="proses-latihan-rotasi.php"
                method="POST"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($csrfToken) ?>"
                >

                <input
                    type="hidden"
                    name="materi_id"
                    value="<?= $materiId ?>"
                >

                <input
                    type="hidden"
                    name="bagian"
                    value="<?= e($bagian) ?>"
                >

                <div class="space-y-6 stagger">

                    <?php foreach ($daftarSoal as $index => $soal): ?>

                        <div class="rounded-2xl border border-darktext/10 bg-white p-5 shadow-sm transition-shadow hover:shadow-md sm:p-6">

                            <div class="mb-5 flex items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-navy to-blue font-heading text-sm font-bold text-white shadow-md shadow-navy/30">
                                    <?= $index + 1 ?>
                                </span>

                                <div class="flex-1">
                                    <div class="pt-1 font-semibold leading-relaxed text-darktext">
                                        <?= nl2br(e($soal["pertanyaan"])) ?>
                                    </div>

                                    <?php if (!empty($soal["tingkat_kognitif"])): ?>
                                        <span class="mt-2 inline-flex rounded-full bg-lavender px-2.5 py-0.5 text-xs font-semibold text-navy">
                                            Level <?= e($soal["tingkat_kognitif"]) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($bagian === "ESAI"): ?>

                            <div class="mt-4 sm:ml-12">
                                <label class="mb-2 block text-sm font-semibold text-navy">
                                    Jawabanmu
                                </label>
                                <textarea
                                name="jawaban[<?= (int) $soal["id"] ?>]"
                                rows="5"
                                required
                                placeholder="Tuliskan jawabanmu di sini..."
                                class="w-full rounded-xl border border-darktext/15 bg-warmwhite px-4 py-3 text-sm leading-relaxed text-darktext focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                            ></textarea>
                            </div>

                        <?php else: ?>

                            <?php
                            $pilihan = [
                                "a" => $soal["opsi_a"],
                                "b" => $soal["opsi_b"],
                                "c" => $soal["opsi_c"],
                                "d" => $soal["opsi_d"]
                            ];
                            ?>

                            <div class="space-y-3 sm:ml-12">

                                <?php foreach ($pilihan as $huruf => $isi): ?>

                                    <input
                                        class="pilihan-input"
                                        type="radio"
                                        name="jawaban[<?= (int) $soal["id"] ?>]"
                                        id="soal<?= (int) $soal["id"] ?>_<?= e($huruf) ?>"
                                        value="<?= e($huruf) ?>"
                                        required
                                    >

                                    <label
                                        for="soal<?= (int) $soal["id"] ?>_<?= e($huruf) ?>"
                                        class="pilihan"
                                    >
                                        <span class="dot"></span>

                                        <span class="text-sm leading-relaxed text-gray-700">
                                            <strong class="mr-1 uppercase">
                                                <?= e($huruf) ?>.
                                            </strong>

                                            <?= e($isi) ?>
                                        </span>
                                    </label>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="mt-8 border-t border-darktext/10 pt-6">

                    <div class="mb-5 rounded-xl border border-yellow-200 bg-yellow-50 p-4">
                        <p class="text-sm text-yellow-800">
                            <?php if ($bagian === "ESAI"): ?>
                                Pastikan seluruh jawaban sudah terisi sebelum mengirimkan latihan.
                            <?php else: ?>
                                Pastikan seluruh soal sudah dijawab sebelum mengirimkan hasil latihan.
                            <?php endif; ?>
                        </p>
                    </div>

                    <button
                        type="submit"
                        onclick="return confirm('Apakah kamu yakin ingin mengirimkan jawaban latihan?')"
                        class="btn-lift w-full rounded-xl bg-navy px-5 py-3.5 font-heading font-semibold text-white transition hover:bg-blue"
                    >
                        Kirim Jawaban
                    </button>

                </div>

            </form>

        <?php endif; ?>

    </div>

</main>

<?php require_once "includes/footer.php"; ?>

</body>