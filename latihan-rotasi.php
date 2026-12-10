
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
$daftarSoal = [];

// Ambil soal dari tabel khusus Dinamika Rotasi
// Tabel saat ini berisi soal pilihan ganda.
if ($bagian !== "ESAI") {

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
                class="text-xs font-semibold text-blue transition hover:text-navy"
            >
                ← Kembali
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
                    Pilih satu jawaban yang paling tepat pada setiap soal.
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

                                <div class="pt-1 font-semibold leading-relaxed text-darktext">
                                    <?= nl2br(e($soal["pertanyaan"])) ?>
                                </div>
                            </div>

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

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="mt-8 border-t border-darktext/10 pt-6">

                    <div class="mb-5 rounded-xl border border-yellow-200 bg-yellow-50 p-4">
                        <p class="text-sm text-yellow-800">
                            Pastikan seluruh soal sudah dijawab sebelum mengirimkan hasil latihan.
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
