
<?php
$pageTitle = "Detail Materi";

require_once "config/database.php";
require_once "includes/auth.php";

requireLogin();

// Fungsi pengaman output
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Validasi ID materi
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: materi.php");
    exit;
}

$id = (int) $_GET["id"];

// Ambil data materi
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM materi
     WHERE id = ? AND status_publikasi = 'publik'"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$materi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$materi) {
    header("Location: materi.php");
    exit;
}

// Ambil submateri yang sudah dipublikasikan
$stmtSub = mysqli_prepare(
    $conn,
    "SELECT * FROM submateri
     WHERE materi_id = ?
       AND status_publikasi = 'publik'
     ORDER BY urutan ASC"
);

mysqli_stmt_bind_param($stmtSub, "i", $id);
mysqli_stmt_execute($stmtSub);

$resultSub = mysqli_stmt_get_result($stmtSub);
$submateriRows = [];

while ($row = mysqli_fetch_assoc($resultSub)) {
    $submateriRows[] = $row;
}

mysqli_stmt_close($stmtSub);

// Identifikasi materi
$isVektor = ($materi["judul"] === "Vektor");
$isRotasi = ($materi["judul"] === "Dinamika Rotasi");

// Inisialisasi progres latihan Dinamika Rotasi
$bagianSelesaiRotasi = [];

if ($isRotasi) {
    $siswaIdRotasi = (int) $_SESSION["siswa_id"];

    $stmtHasilRotasi = mysqli_prepare(
        $conn,
        "SELECT DISTINCT bagian
         FROM hasil_latihan_rotasi
         WHERE siswa_id = ?
           AND materi_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmtHasilRotasi,
        "ii",
        $siswaIdRotasi,
        $id
    );

    mysqli_stmt_execute($stmtHasilRotasi);

    $resultHasilRotasi = mysqli_stmt_get_result($stmtHasilRotasi);

    while ($hasil = mysqli_fetch_assoc($resultHasilRotasi)) {
        $bagianSelesaiRotasi[] = $hasil["bagian"];
    }

    mysqli_stmt_close($stmtHasilRotasi);
}

// Aturan akses latihan Dinamika Rotasi secara berurutan
$aksesBagianRotasi = [
    "A" => true,
    "B" => in_array("A", $bagianSelesaiRotasi, true),
    "C" => in_array("B", $bagianSelesaiRotasi, true),
    "D" => in_array("C", $bagianSelesaiRotasi, true),
    "E" => in_array("D", $bagianSelesaiRotasi, true),
    "ESAI" => in_array("E", $bagianSelesaiRotasi, true)
];

// Jumlah soal
$jumlahSoal = 0;

$jumlahBagian = [
    "A" => 0,
    "B" => 0,
    "C" => 0,
    "D" => 0,
    "E" => 0,
    "ESAI" => 0
];

// Hitung jumlah soal sesuai tabel masing-masing materi
if ($isRotasi) {
    // Khusus Dinamika Rotasi
    $stmtSoal = mysqli_prepare(
        $conn,
        "SELECT subbab AS bagian, jenis_soal, COUNT(*) AS jumlah
         FROM soal_dinamika_rotasi
         GROUP BY subbab, jenis_soal"
    );
} else {
    // Vektor tetap menggunakan tabel soal
    $stmtSoal = mysqli_prepare(
        $conn,
        "SELECT bagian, jenis_soal, COUNT(*) AS jumlah
         FROM soal
         WHERE materi_id = ?
         GROUP BY bagian, jenis_soal"
    );

    mysqli_stmt_bind_param($stmtSoal, "i", $id);
}

mysqli_stmt_execute($stmtSoal);
$resultSoal = mysqli_stmt_get_result($stmtSoal);

while ($soal = mysqli_fetch_assoc($resultSoal)) {
    $jumlah = (int) $soal["jumlah"];
    $jumlahSoal += $jumlah;

    if ($soal["jenis_soal"] === "esai") {
        $jumlahBagian["ESAI"] += $jumlah;
    } elseif (
        $soal["jenis_soal"] === "pilihan_ganda" &&
        isset($jumlahBagian[$soal["bagian"]])
    ) {
        $jumlahBagian[$soal["bagian"]] += $jumlah;
    }
}

mysqli_stmt_close($stmtSoal);

// Inisialisasi progres latihan
$bagianSelesai = [];

if ($isVektor) {
    $siswaId = (int) $_SESSION["siswa_id"];

    $stmtHasil = mysqli_prepare(
        $conn,
        "SELECT DISTINCT bagian
         FROM hasil_latihan
         WHERE siswa_id = ?
           AND materi_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmtHasil,
        "ii",
        $siswaId,
        $id
    );

    mysqli_stmt_execute($stmtHasil);

    $resultHasil = mysqli_stmt_get_result($stmtHasil);

    while ($hasil = mysqli_fetch_assoc($resultHasil)) {
        $bagianSelesai[] = $hasil["bagian"];
    }

    mysqli_stmt_close($stmtHasil);
}

// Aturan akses latihan Vektor secara berurutan
$aksesBagian = [
    "A" => true,
    "B" => in_array("A", $bagianSelesai, true),
    "C" => in_array("B", $bagianSelesai, true),
    "ESAI" => in_array("C", $bagianSelesai, true)
];

// Data kartu latihan Vektor
$daftarLatihan = [
    "A" => [
        "judul" => "Konsep Vektor",
        "jenis" => "soal pilihan ganda",
        "target" => 15,
        "ikon" => "A",
        "label" => "Bagian A"
    ],
    "B" => [
        "judul" => "Representasi Vektor",
        "jenis" => "soal pilihan ganda",
        "target" => 15,
        "ikon" => "B",
        "label" => "Bagian B"
    ],
    "C" => [
        "judul" => "Operasi Vektor",
        "jenis" => "soal pilihan ganda",
        "target" => 15,
        "ikon" => "C",
        "label" => "Bagian C"
    ],
    "ESAI" => [
        "judul" => "Latihan Esai",
        "jenis" => "soal esai",
        "target" => 5,
        "ikon" => "E",
        "label" => "Evaluasi"
    ]
];

// Data kartu latihan Dinamika Rotasi
$daftarLatihanRotasi = [
    "A" => [
        "judul" => "Momen Gaya dan Momen Kopel",
        "jenis" => "soal pilihan ganda",
        "label" => "Bagian A"
    ],
    "B" => [
        "judul" => "Momen Inersia",
        "jenis" => "soal pilihan ganda",
        "label" => "Bagian B"
    ],
    "C" => [
        "judul" => "Momentum Sudut",
        "jenis" => "soal pilihan ganda",
        "label" => "Bagian C"
    ],
    "D" => [
        "judul" => "Usaha, Energi, dan Daya pada Gerak Rotasi",
        "jenis" => "soal pilihan ganda",
        "label" => "Bagian D"
    ],
    "E" => [
        "judul" => "Hukum Newton pada Gerak Rotasi",
        "jenis" => "soal pilihan ganda",
        "label" => "Bagian E"
    ],
    "ESAI" => [
        "judul" => "Evaluasi Esai",
        "jenis" => "soal esai",
        "label" => "Evaluasi"
    ]
];

// Warna kartu latihan Dinamika Rotasi
$warnaBagian = [
    "A"    => "#3F7FD9",
    "B"    => "#10B981",
    "C"    => "#F59E0B",
    "D"    => "#EC4899",
    "E"    => "#EF4444",
    "ESAI" => "#8B5CF6"
];

// Informasi bab Vektor
$namaBab = [
    "A" => "Konsep Vektor",
    "B" => "Representasi Vektor",
    "C" => "Operasi Vektor"
];

$pageTitle = $materi["judul"];

require_once "includes/head.php";
?>

<body class="min-h-screen bg-warmwhite font-body text-darktext">

<?php require_once "includes/navbar.php"; ?>

<main>

    <!-- HEADER MATERI -->

    <?php if ($isRotasi): ?>
        <section class="relative isolate min-h-[440px] overflow-hidden bg-navy sm:min-h-[500px]">

            <!-- GAMBAR LATAR BANNER -->
            <img
                src="assets/images/rotasi-hero.jpg"
                alt=""
                aria-hidden="true"
                class="absolute inset-0 -z-20 h-full w-full object-cover object-[center_35%]"
            >

            <!-- LAPISAN AGAR TEKS TERBACA -->
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-navy/95 via-navy/75 to-navy/10"></div>

            <div class="mx-auto flex min-h-[440px] max-w-6xl items-center px-4 py-12 sm:min-h-[500px] sm:px-6">
                <div class="max-w-2xl">

                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-full border border-white/20 bg-white/15 px-4 py-2 text-xs font-semibold text-white">
                            Kelas <?php echo e($materi["kelas"]); ?>
                        </span>

                        <span class="rounded-full border border-white/20 bg-white/15 px-4 py-2 text-xs font-semibold text-white">
                            <?php echo count($submateriRows); ?> Submateri
                        </span>

                        <span class="rounded-full border border-white/20 bg-white/15 px-4 py-2 text-xs font-semibold text-white">
                            <?php echo $jumlahSoal; ?> Soal Latihan
                        </span>
                    </div>

                    <p class="mt-8 text-xs font-bold uppercase tracking-[0.25em] text-lightblue sm:text-sm">
                        Pembelajaran Fisika Kelas XI
                    </p>

                    <h1 class="mt-3 font-heading text-4xl font-extrabold leading-tight text-white sm:text-6xl">
                        Dinamika <span class="text-softyellow">Rotasi</span>
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-white/90 sm:text-lg">
                        Pelajari torsi, momen inersia, momentum sudut, dan penerapannya dalam kehidupan sehari-hari.
                    </p>

                </div>
            </div>
        </section>

    <?php else: ?>
        <section class="border-b border-darktext/10 bg-white">
            <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 sm:px-6 lg:grid-cols-2 lg:py-14">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-lavender px-3 py-1 text-xs font-semibold text-navy">
                            Kelas <?php echo e($materi["kelas"]); ?>
                        </span>

                        <span class="rounded-full bg-lightblue px-3 py-1 text-xs font-semibold text-navy">
                            <?php echo count($submateriRows); ?> Submateri
                        </span>

                        <span class="rounded-full bg-softyellow/40 px-3 py-1 text-xs font-semibold text-darktext">
                            <?php echo $jumlahSoal; ?> Soal Latihan
                        </span>
                    </div>

                    <h1 class="mt-4 font-heading text-3xl font-bold text-navy sm:text-4xl">
                        <?php echo e($materi["judul"]); ?>
                    </h1>

                    <p class="mt-3 max-w-lg text-sm leading-relaxed text-darktext/80 sm:text-base">
                        <?php echo e($materi["deskripsi"]); ?>
                    </p>

                    <p class="mt-4 text-sm text-darktext/60">
                        Pelajari submateri secara berurutan dari atas ke bawah supaya pemahamanmu berkembang secara bertahap.
                    </p>
                </div>

                <div class="flex justify-center lg:justify-end">
                    <img
                        src="assets/images/vektor-illustration.png"
                        alt="Ilustrasi materi Vektor"
                        class="h-52 w-full max-w-md rounded-2xl object-contain sm:h-64"
                    >
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($isRotasi): ?>

        <!-- CAPAIAN DAN TUJUAN PEMBELAJARAN -->
        <section class="bg-warmwhite py-8 sm:py-10">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">

                <div class="mb-6">
                    <span class="text-xs font-semibold uppercase tracking-wider text-blue">
                        Arah Pembelajaran
                    </span>

                    <h2 class="mt-2 font-heading text-2xl font-bold text-navy">
                        Capaian dan Tujuan Pembelajaran
                    </h2>

                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-darktext/65">
                        Kenali kompetensi yang akan dicapai sebelum mempelajari
                        materi Dinamika Rotasi.
                    </p>
                </div>

                <!-- CAPAIAN PEMBELAJARAN -->
                <div class="reveal rounded-2xl border border-darktext/10 bg-white p-6 shadow-sm sm:p-7">

                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-lavender text-navy">
                            <span class="font-heading text-lg font-bold">CP</span>
                        </div>

                        <div>
                            <h3 class="font-heading text-lg font-bold text-navy">
                                Capaian Pembelajaran
                            </h3>

                            <p class="text-xs text-darktext/55">
                                Fase F · Elemen Pemahaman Fisika
                            </p>
                        </div>
                    </div>

                    <p class="mt-5 text-sm leading-7 text-darktext/75">
                        Pada akhir Fase F, murid mampu
                        <strong class="text-navy">menganalisis hubungan gerak dan gaya</strong>
                        serta pemanfaatannya untuk menjelaskan fenomena alam, desain,
                        atau rekayasa struktur; membuat karya yang menunjukkan
                        penerapan hukum fluida dalam kehidupan sehari-hari;
                        menganalisis konsep kalor dan termodinamika serta
                        penerapannya untuk mengidentifikasi fenomena perubahan iklim;
                        menganalisis gejala gelombang dan penerapannya dalam
                        kehidupan sehari-hari; mengevaluasi rangkaian listrik;
                        menganalisis fenomena elektromagnetik; menganalisis teori
                        dasar fisika modern dan pengaruhnya terhadap perkembangan
                        teknologi; serta menerapkan teori dasar digital dalam
                        kehidupan sehari-hari.
                    </p>

                </div>

                <!-- TUJUAN PEMBELAJARAN -->
                <div class="reveal mt-5 rounded-2xl border border-darktext/10 bg-white p-6 shadow-sm sm:p-7">

                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-lightblue text-navy">
                            <span class="font-heading text-lg font-bold">TP</span>
                        </div>

                        <div>
                            <h3 class="font-heading text-lg font-bold text-navy">
                                Tujuan Pembelajaran
                            </h3>

                            <p class="text-xs text-darktext/55">
                                Kompetensi yang diharapkan dicapai peserta didik
                            </p>
                        </div>
                    </div>

                    <p class="mt-5 text-sm leading-relaxed text-darktext/70">
                        Setelah mengikuti pembelajaran, peserta didik diharapkan mampu:
                    </p>

                    <div class="mt-4 space-y-3">

                        <div class="flex gap-4 rounded-xl bg-warmwhite p-4">
                            <span class="font-heading font-bold text-navy">01</span>
                            <p class="text-sm leading-6 text-darktext/80">
                                Melalui pengamatan permasalahan dan kegiatan penyelidikan,
                                peserta didik kelas XI mampu menganalisis hubungan besar
                                gaya, panjang lengan gaya, dan sudut antara gaya dengan
                                lengan gaya terhadap besar momen gaya serta momen kopel
                                dengan tepat.
                            </p>
                        </div>

                        <div class="flex gap-4 rounded-xl bg-warmwhite p-4">
                            <span class="font-heading font-bold text-navy">02</span>
                            <p class="text-sm leading-6 text-darktext/80">
                                Melalui pengamatan permasalahan dan kegiatan penyelidikan,
                                peserta didik kelas XI mampu menganalisis pengaruh
                                distribusi massa dan jarak massa terhadap poros rotasi
                                terhadap besar momen inersia dengan tepat.
                            </p>
                        </div>

                        <div class="flex gap-4 rounded-xl bg-warmwhite p-4">
                            <span class="font-heading font-bold text-navy">03</span>
                            <p class="text-sm leading-6 text-darktext/80">
                                Melalui pengamatan fenomena gerak rotasi dan kegiatan
                                penyelidikan, peserta didik kelas XI mampu menganalisis
                                hubungan momentum sudut dengan kecepatan sudut dan
                                momen inersia serta penerapan hukum kekekalan momentum
                                sudut dengan tepat.
                            </p>
                        </div>

                        <div class="flex gap-4 rounded-xl bg-warmwhite p-4">
                            <span class="font-heading font-bold text-navy">04</span>
                            <p class="text-sm leading-6 text-darktext/80">
                                Melalui pengamatan permasalahan dan kegiatan penyelidikan,
                                peserta didik kelas XI mampu menganalisis hubungan usaha,
                                energi kinetik, dan daya pada gerak rotasi serta
                                menyelesaikan permasalahan terkait dengan tepat.
                            </p>
                        </div>

                        <div class="flex gap-4 rounded-xl bg-warmwhite p-4">
                            <span class="font-heading font-bold text-navy">05</span>
                            <p class="text-sm leading-6 text-darktext/80">
                                Melalui pengamatan permasalahan dan kegiatan penyelidikan,
                                peserta didik kelas XI mampu menganalisis hubungan momen
                                gaya, momen inersia, dan percepatan sudut berdasarkan
                                Hukum II Newton pada gerak rotasi serta menyelesaikan
                                permasalahan terkait dengan tepat.
                            </p>
                        </div>

                    </div>
                </div>

            </div>
        </section>

    <?php endif; ?>

    <!-- DAFTAR SUBMATERI -->
    <section class="py-9 sm:py-12">
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            <div class="mb-5">
                <h2 class="font-heading text-xl font-bold text-navy">
                    Daftar Submateri
                </h2>

                <p class="mt-1 text-sm text-darktext/60">
                    Pilih materi yang ingin kamu pelajari.
                </p>
            </div>

            <div class="flex flex-col gap-3">
                <?php if (count($submateriRows) > 0): ?>
                    <?php
                    $urutan = 1;
                    $babAktif = null;
                    ?>

                    <?php foreach ($submateriRows as $sub): ?>
                        <?php if (!empty($sub["bab"]) && $sub["bab"] !== $babAktif): ?>
                            <?php $babAktif = $sub["bab"]; ?>

                            <h3 class="mt-3 font-heading text-xs font-bold uppercase tracking-wide text-blue sm:text-sm">
                                Bagian <?php echo e($babAktif); ?>
                                ·
                                <?php echo e(
                                    $isRotasi
                                        ? ($daftarLatihanRotasi[$babAktif]["judul"] ?? "Bagian " . $babAktif)
                                        : ($namaBab[$babAktif] ?? "Bagian " . $babAktif)
                                ); ?>
                            </h3>
                        <?php endif; ?>

                        <a
                            href="submateri-detail.php?id=<?php echo (int) $sub["id"]; ?>"
                            class="group flex items-center gap-3 rounded-2xl border border-darktext/10 bg-white p-3.5 transition-all hover:border-blue/30 hover:shadow-md hover:shadow-navy/5 sm:gap-4 sm:p-4"
                        >
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lightblue font-heading text-sm font-bold text-navy sm:h-10 sm:w-10">
                                <?php echo $urutan++; ?>
                            </span>

                            <span class="flex-1 font-heading text-sm font-semibold text-darktext sm:text-base">
                                <?php echo e($sub["judul"]); ?>
                            </span>

                            <svg
                                class="shrink-0 text-darktext/40 transition-colors group-hover:text-navy"
                                xmlns="http://www.w3.org/2000/svg"
                                width="18"
                                height="18"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="m9 18 6-6-6-6"/>
                            </svg>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="rounded-2xl border border-darktext/10 bg-white p-8 text-center text-sm text-darktext/60">
                        Submateri untuk materi ini belum tersedia.
                    </div>
                <?php endif; ?>
            </div>

            <!-- FITUR LATIHAN -->
            <div class="mt-9">

                <?php if ($isVektor): ?>

                    <div class="mb-4">
                        <h2 class="font-heading text-xl font-bold text-navy">
                            Latihan Soal
                        </h2>

                        <p class="mt-1 text-sm leading-relaxed text-darktext/65">
                            Selesaikan latihan secara berurutan untuk membuka bagian berikutnya.
                        </p>
                    </div>

                    <!-- PROGRES LATIHAN VEKTOR -->
                    <div class="mb-4 rounded-2xl border border-blue-100 bg-lightblue/60 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-navy">
                                    Progres Latihan
                                </p>

                                <p class="mt-1 text-xs text-darktext/65">
                                    <?php echo count($bagianSelesai); ?> dari 4 bagian telah dikumpulkan
                                </p>
                            </div>

                            <span class="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-navy">
                                <?php echo count($bagianSelesai); ?>/4 selesai
                            </span>
                        </div>

                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-white">
                            <div
                                class="h-full rounded-full bg-blue transition-all"
                                style="width: <?php echo (count($bagianSelesai) / 4) * 100; ?>%"
                            ></div>
                        </div>
                    </div>

                    <!-- KARTU LATIHAN VEKTOR -->
                    <div class="grid gap-3 sm:grid-cols-2">
                        <?php foreach ($daftarLatihan as $kode => $latihan): ?>
                            <?php
                            $sudahSelesai = in_array(
                                $kode,
                                $bagianSelesai,
                                true
                            );

                            $terbuka = $aksesBagian[$kode];
                            $adaSoal = $jumlahBagian[$kode] > 0;

                            $kelasBorder = ($kode === "ESAI")
                                ? "border-purple-100"
                                : "border-blue-100";

                            $kelasLabel = ($kode === "ESAI")
                                ? "text-purple-600"
                                : "text-blue";

                            $kelasIkon = ($kode === "ESAI")
                                ? "bg-lavender"
                                : "bg-lightblue";

                            $urlLatihan = "latihan.php?materi_id="
                                . $id
                                . "&bagian="
                                . urlencode($kode);
                            ?>

                            <article class="rounded-2xl border <?php echo $kelasBorder; ?> bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <span class="text-xs font-semibold uppercase tracking-wide <?php echo $kelasLabel; ?>">
                                            <?php echo e($latihan["label"]); ?>
                                        </span>

                                        <h3 class="mt-1 font-heading font-bold text-navy">
                                            <?php echo e($latihan["judul"]); ?>
                                        </h3>
                                    </div>

                                    <span class="flex h-10 w-10 items-center justify-center rounded-xl <?php echo $kelasIkon; ?> font-heading font-bold text-navy">
                                        <?php if (!$terbuka): ?>
                                            <svg
                                                xmlns="http://www.w3.org/2000/svg"
                                                width="20"
                                                height="20"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            >
                                                <rect x="3" y="11" width="18" height="11" rx="2"/>
                                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                            </svg>
                                        <?php else: ?>
                                            <?php echo e($latihan["ikon"]); ?>
                                        <?php endif; ?>
                                    </span>
                                </div>

                                <p class="mt-2 text-sm text-darktext/65">
                                    <?php echo $jumlahBagian[$kode]; ?>
                                    dari <?php echo $latihan["target"]; ?>
                                    <?php echo e($latihan["jenis"]); ?>
                                </p>

                                <?php if (!$terbuka): ?>
                                    <div class="mt-4 rounded-xl bg-gray-100 px-3 py-3 text-center">
                                        <p class="text-xs font-semibold text-gray-600">
                                            <span class="inline-flex items-center gap-1">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <rect x="3" y="11" width="18" height="11" rx="2"/>
                                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                                </svg>
                                                Latihan Terkunci
                                            </span>
                                        </p>

                                        <p class="mt-1 text-xs text-gray-500">
                                            Selesaikan bagian sebelumnya untuk membuka latihan ini.
                                        </p>
                                    </div>

                                <?php elseif (!$adaSoal): ?>
                                    <span class="mt-4 inline-flex w-full justify-center rounded-full bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-500">
                                        Soal belum tersedia
                                    </span>

                                <?php else: ?>
                                    <a
                                        href="<?php echo e($urlLatihan); ?>"
                                        class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-full bg-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue"
                                    >
                                        <?php if ($sudahSelesai): ?>
                                            Kerjakan Lagi
                                        <?php else: ?>
                                            Mulai Latihan
                                        <?php endif; ?>
                                    </a>

                                    <?php if ($sudahSelesai): ?>
                                        <p class="mt-2 text-center text-xs font-medium text-green-700">
                                            <span class="inline-flex items-center gap-1">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="m5 12 4 4L19 6"/>
                                                </svg>
                                                Sudah dikumpulkan
                                            </span>
                                        </p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <p class="mt-3 text-xs leading-relaxed text-darktext/50">
                        Target latihan terdiri dari 45 soal pilihan ganda dan 5 soal esai. Setiap bagian harus dikumpulkan sebelum bagian berikutnya terbuka.
                    </p>

                <?php elseif ($isRotasi): ?>

                    <!-- LATIHAN SOAL DINAMIKA ROTASI -->
                    <div class="mb-4">
                        <h2 class="font-heading text-xl font-bold text-navy">
                            Latihan Soal
                        </h2>

                        <p class="mt-1 text-sm leading-relaxed text-darktext/65">
                            Kerjakan latihan soal pada setiap bagian untuk menguji pemahamanmu tentang Dinamika Rotasi.
                        </p>
                    </div>

                        <!-- PROGRES LATIHAN ROTASI -->
                        <div class="mb-4 rounded-2xl border border-blue-100 bg-lightblue/60 p-4">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-navy">
                                        Progres Latihan
                                    </p>

                                    <p class="mt-1 text-xs text-darktext/65">
                                        <?php echo count($bagianSelesaiRotasi); ?> dari 6 bagian telah dikumpulkan
                                    </p>
                                </div>

                                <span class="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-navy">
                                    <?php echo count($bagianSelesaiRotasi); ?>/6 selesai
                                </span>
                            </div>

                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-white">
                                <div
                                    class="h-full rounded-full bg-blue transition-all"
                                    style="width: <?php echo (count($bagianSelesaiRotasi) / 6) * 100; ?>%"
                                ></div>
                            </div>
                        </div>

                        <!-- KARTU LATIHAN DINAMIKA ROTASI -->
                        <div class="grid gap-3 sm:grid-cols-2 stagger">
                            <?php foreach ($daftarLatihanRotasi as $kode => $latihan): ?>
                                <?php
                                $adaSoal = $jumlahBagian[$kode] > 0;
                                $terbuka = $aksesBagianRotasi[$kode];
                                $sudahSelesai = in_array($kode, $bagianSelesaiRotasi, true);

                                $ikon = ($kode === "ESAI") ? "✎" : $kode;

                                $warna = $warnaBagian[$kode] ?? "#3F7FD9";

                                $urlLatihan = "latihan-rotasi.php?bagian="
                                    . urlencode($kode);
                                ?>

                                <article
                                    class="card-hover reveal rounded-2xl border border-darktext/10 bg-white p-5 shadow-sm"
                                    style="border-top: 3px solid <?php echo $warna; ?>;"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <span class="text-xs font-semibold uppercase tracking-wide" style="color: <?php echo $warna; ?>;">
                                                <?php echo e($latihan["label"]); ?>
                                            </span>

                                            <h3 class="mt-1 font-heading font-bold text-navy">
                                                <?php echo e($latihan["judul"]); ?>
                                            </h3>
                                        </div>

                                        <span
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl font-heading font-bold text-white"
                                            style="background: <?php echo $warna; ?>; box-shadow: 0 4px 12px -4px <?php echo $warna; ?>66;"
                                        >
                                            <?php if (!$terbuka): ?>
                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                    width="18" height="18"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <rect x="3" y="11" width="18" height="11" rx="2"/>
                                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                                </svg>
                                            <?php else: ?>
                                                <?php echo e($ikon); ?>
                                            <?php endif; ?>
                                        </span>
                                    </div>

                                    <p class="mt-2 text-sm text-darktext/65">
                                        <?php echo $jumlahBagian[$kode]; ?>
                                        <?php echo e($latihan["jenis"]); ?>
                                    </p>

                                    <?php if (!$terbuka): ?>

                                        <div class="mt-4 rounded-xl bg-gray-100 px-3 py-3 text-center">
                                            <p class="text-xs font-semibold text-gray-600">
                                                <span class="inline-flex items-center gap-1">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <rect x="3" y="11" width="18" height="11" rx="2"/>
                                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                                    </svg>
                                                    Latihan Terkunci
                                                </span>
                                            </p>

                                            <p class="mt-1 text-xs text-gray-500">
                                                Selesaikan bagian sebelumnya untuk membuka latihan ini.
                                            </p>
                                        </div>

                                    <?php elseif (!$adaSoal): ?>

                                        <span class="mt-4 inline-flex w-full justify-center rounded-full bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-500">
                                            Soal belum tersedia
                                        </span>

                                    <?php else: ?>

                                        <a
                                            href="<?php echo e($urlLatihan); ?>"
                                            class="btn-lift mt-4 inline-flex w-full items-center justify-center gap-2 rounded-full px-4 py-2.5 text-sm font-semibold text-white transition"
                                            style="background: <?php echo $warna; ?>;"
                                        >
                                            <?php echo $sudahSelesai ? "Kerjakan Lagi" : "Mulai Latihan"; ?>
                                        </a>

                                        <?php if ($sudahSelesai): ?>
                                            <p class="mt-2 text-center text-xs font-medium text-green-700">
                                                <span class="inline-flex items-center gap-1">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="m5 12 4 4L19 6"/>
                                                    </svg>
                                                    Sudah dikumpulkan
                                                </span>
                                            </p>
                                        <?php endif; ?>

                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>

                        <p class="mt-3 text-xs leading-relaxed text-darktext/50">
                            Selesaikan setiap bagian secara berurutan. Bagian berikutnya terbuka setelah bagian sebelumnya dikumpulkan.
                        </p>

                <?php else: ?>

                    <!-- MATERI SELAIN VEKTOR DAN DINAMIKA ROTASI -->
                    <div class="rounded-2xl border border-darktext/10 bg-lightblue p-5">
                        <h3 class="font-heading text-sm font-semibold text-navy">
                            Latihan Soal
                        </h3>

                        <p class="mt-1 text-sm text-darktext/70">
                            Latihan untuk materi ini belum tersedia.
                        </p>
                    </div>

                <?php endif; ?>

                <!-- CHATBOT -->
                <div class="mt-4 rounded-2xl border border-darktext/10 bg-lavender p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="font-heading text-sm font-semibold text-navy">
                                Butuh Bantuan Belajar?
                            </h3>

                            <p class="mt-1 text-sm text-darktext/70">
                                Tanyakan konsep yang belum kamu pahami kepada PhyBot.
                            </p>
                        </div>

                        <a
                            href="chat.php"
                            class="inline-flex shrink-0 items-center justify-center rounded-full bg-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue"
                        >
                            Tanya PhyBot
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>

</main>

<?php require_once "includes/footer.php"; ?>
