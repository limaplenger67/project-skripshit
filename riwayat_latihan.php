<?php
$pageTitle = "Riwayat Latihan";

require_once "config/database.php";
require_once "includes/auth.php";

requireLogin();

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function namaBagian($sumber, $bagian) {
    $bagian = strtoupper(trim((string) $bagian));

    if ($bagian === "ESAI") {
        return "Evaluasi Esai";
    }

    if ($sumber === "rotasi") {
        $map = [
            "A" => "Momen Gaya dan Momen Kopel",
            "B" => "Momen Inersia",
            "C" => "Momentum Sudut",
            "D" => "Usaha, Energi, dan Daya pada Gerak Rotasi",
            "E" => "Hukum Newton pada Gerak Rotasi",
        ];
    } else {
        $map = [
            "A" => "Konsep Vektor",
            "B" => "Representasi Vektor",
            "C" => "Operasi Vektor",
        ];
    }

    return "Bagian " . $bagian . " · " . ($map[$bagian] ?? "Latihan");
}

$siswaId = (int) $_SESSION["siswa_id"];

// Filter materi: semua | vektor | rotasi
$filterMateri = strtolower(trim($_GET["materi"] ?? "semua"));
if (!in_array($filterMateri, ["semua", "vektor", "rotasi"], true)) {
    $filterMateri = "semua";
}

$semuaRiwayat = [];

// 1. Ambil riwayat latihan Vektor
$queryVektor = "
    SELECT
        h.id,
        h.materi_id,
        h.bagian,
        h.jumlah_benar,
        h.jumlah_salah,
        h.nilai,
        h.created_at,
        m.judul,
        (
            SELECT COUNT(*)
            FROM jawaban_siswa js
            WHERE js.hasil_id = h.id
        ) AS total_soal
    FROM hasil_latihan h
    INNER JOIN materi m ON h.materi_id = m.id
    WHERE h.siswa_id = ?
      AND m.judul = 'Vektor'
    ORDER BY h.created_at DESC, h.id DESC
";

$stmtVektor = mysqli_prepare($conn, $queryVektor);
mysqli_stmt_bind_param($stmtVektor, "i", $siswaId);
mysqli_stmt_execute($stmtVektor);
$resVektor = mysqli_stmt_get_result($stmtVektor);

while ($row = mysqli_fetch_assoc($resVektor)) {
    $row["_sumber"] = "vektor";
    $semuaRiwayat[] = $row;
}
mysqli_stmt_close($stmtVektor);

// 2. Ambil riwayat latihan Dinamika Rotasi
$queryRotasi = "
    SELECT
        h.id,
        h.materi_id,
        h.bagian,
        h.jumlah_benar,
        h.jumlah_salah,
        h.nilai,
        h.created_at,
        m.judul,
        (
            SELECT COUNT(*)
            FROM jawaban_siswa_rotasi jsr
            WHERE jsr.hasil_id = h.id
        ) AS total_soal
    FROM hasil_latihan_rotasi h
    INNER JOIN materi m ON h.materi_id = m.id
    WHERE h.siswa_id = ?
      AND m.judul = 'Dinamika Rotasi'
    ORDER BY h.created_at DESC, h.id DESC
";

$stmtRotasi = mysqli_prepare($conn, $queryRotasi);
mysqli_stmt_bind_param($stmtRotasi, "i", $siswaId);
mysqli_stmt_execute($stmtRotasi);
$resRotasi = mysqli_stmt_get_result($stmtRotasi);

while ($row = mysqli_fetch_assoc($resRotasi)) {
    $row["_sumber"] = "rotasi";
    $semuaRiwayat[] = $row;
}
mysqli_stmt_close($stmtRotasi);

// Urutkan gabungan berdasarkan waktu terbaru
usort($semuaRiwayat, function ($a, $b) {
    $waktuA = strtotime($a["created_at"] ?? "") ?: 0;
    $waktuB = strtotime($b["created_at"] ?? "") ?: 0;
    if ($waktuA === $waktuB) {
        return ((int) ($b["id"] ?? 0)) <=> ((int) ($a["id"] ?? 0));
    }
    return $waktuB <=> $waktuA;
});

// Fungsi hitung ringkasan per kumpulan data
function hitungRingkasan(array $data): array {
    $total = count($data);
    $pg = 0;
    $esai = 0;
    $sumNilai = 0;
    $countNilai = 0;

    foreach ($data as $item) {
        if (strtoupper((string) $item["bagian"]) === "ESAI") {
            $esai++;
        } else {
            $pg++;
            $sumNilai += (float) $item["nilai"];
            $countNilai++;
        }
    }

    return [
        "total" => $total,
        "pg" => $pg,
        "esai" => $esai,
        "rata" => $countNilai > 0 ? $sumNilai / $countNilai : 0,
    ];
}

// Pisahkan data per materi untuk statistik
$dataVektor = array_values(array_filter($semuaRiwayat, fn($r) => ($r["_sumber"] ?? "") === "vektor"));
$dataRotasi = array_values(array_filter($semuaRiwayat, fn($r) => ($r["_sumber"] ?? "") === "rotasi"));

$statVektor = hitungRingkasan($dataVektor);
$statRotasi = hitungRingkasan($dataRotasi);

// Data yang ditampilkan sesuai filter
if ($filterMateri === "vektor") {
    $riwayat = $dataVektor;
} elseif ($filterMateri === "rotasi") {
    $riwayat = $dataRotasi;
} else {
    $riwayat = $semuaRiwayat;
}

$statTampil = hitungRingkasan($riwayat);
$totalLatihan = $statTampil["total"];
$totalPG = $statTampil["pg"];
$totalEsai = $statTampil["esai"];

require_once "includes/head.php";
?>

<body class="min-h-screen bg-warmwhite font-body text-darktext">

<?php require_once "includes/navbar.php"; ?>

<main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:py-14">

    <!-- HEADER -->
    <div class="mb-7">
        <a href="materi.php"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-darktext/60 transition hover:text-navy">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6"/>
            </svg>
            Kembali ke Materi
        </a>

        <div class="mt-5">
            <span class="inline-flex rounded-full bg-lightblue px-3 py-1 text-xs font-semibold text-navy">
                Aktivitas Belajar
            </span>

            <h1 class="mt-3 font-heading text-3xl font-extrabold text-navy sm:text-4xl">
                Riwayat Latihan
            </h1>

            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-darktext/70 sm:text-base">
                Lihat perkembangan dan hasil latihan materi Vektor serta Dinamika Rotasi yang telah kamu kerjakan.
            </p>
        </div>
    </div>

    <!-- FILTER MATERI -->
<div class="mb-5 flex flex-wrap items-center gap-2">
    <?php
    $tabs = [
        "semua" => "Semua Materi",
        "vektor" => "Vektor",
        "rotasi" => "Dinamika Rotasi",
    ];
    foreach ($tabs as $key => $label):
        $aktif = ($filterMateri === $key);
    ?>
        <a
            href="riwayat_latihan.php?materi=<?= $key ?>"
            class="rounded-full px-4 py-2 text-xs font-semibold transition <?= $aktif ? 'bg-navy text-warmwhite shadow-sm' : 'border border-darktext/15 bg-white text-darktext/70 hover:border-navy hover:text-navy' ?>"
        >
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- FILTER MATERI -->
<div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">

    <div class="rounded-2xl border border-darktext/10 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
            Total Latihan
        </p>
        <p class="mt-2 font-heading text-3xl font-bold text-navy">
            <?= $totalLatihan ?>
        </p>
        <p class="mt-1 text-xs text-darktext/50">
            <?= $filterMateri === "semua" ? "Vektor & Rotasi" : ($filterMateri === "vektor" ? "Materi Vektor" : "Dinamika Rotasi") ?>
        </p>
    </div>

    <div class="rounded-2xl border border-darktext/10 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
            Pilihan Ganda
        </p>
        <p class="mt-2 font-heading text-3xl font-bold text-blue">
            <?= $totalPG ?>
        </p>
        <p class="mt-1 text-xs text-darktext/50">
            Kali pengerjaan
        </p>
    </div>

    <div class="rounded-2xl border border-darktext/10 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
            Latihan Esai
        </p>
        <p class="mt-2 font-heading text-3xl font-bold text-navy">
            <?= $totalEsai ?>
        </p>
        <p class="mt-1 text-xs text-darktext/50">
            Evaluasi mandiri
        </p>
    </div>

    <div class="rounded-2xl border border-darktext/10 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
            Rata-rata Nilai
        </p>

        <?php if ($filterMateri === "semua"): ?>
            <div class="mt-2 space-y-1">
                <p class="flex items-center justify-between gap-2 text-sm">
                    <span class="text-darktext/65">Vektor</span>
                    <span class="font-heading font-bold text-emerald-600">
                        <?= number_format($statVektor["rata"], 1, ",", ".") ?>
                    </span>
                </p>
                <p class="flex items-center justify-between gap-2 text-sm">
                    <span class="text-darktext/65">Rotasi</span>
                    <span class="font-heading font-bold text-emerald-600">
                        <?= number_format($statRotasi["rata"], 1, ",", ".") ?>
                    </span>
                </p>
            </div>
        <?php else: ?>
            <p class="mt-2 font-heading text-3xl font-bold text-emerald-600">
                <?= number_format($statTampil["rata"], 1, ",", ".") ?>
            </p>
        <?php endif; ?>

        <p class="mt-1 text-xs text-darktext/50">
            Pilihan ganda
        </p>
    </div>

</div>

    <!-- DAFTAR RIWAYAT -->
    <div class="overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm">

        <div class="border-b border-darktext/10 px-6 py-5 sm:px-8">
            <h2 class="font-heading text-xl font-bold text-navy">
                Daftar Pengerjaan
            </h2>
            <p class="mt-1 text-sm text-darktext/60">
                Riwayat latihan ditampilkan dari pengerjaan terbaru.
            </p>
        </div>

        <?php if (empty($riwayat)): ?>

            <div class="px-6 py-16 text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-lightblue text-navy">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <path d="M14 2v6h6"/>
                        <path d="M8 13h8"/>
                        <path d="M8 17h5"/>
                    </svg>
                </div>

                <h3 class="mt-4 font-heading text-lg font-bold text-navy">
                    Belum Ada Riwayat Latihan
                </h3>

                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-darktext/65">
                    Kamu belum mengerjakan latihan apa pun. Yuk, mulai latihan pertamamu!
                </p>

                <a href="materi.php"
                   class="mt-6 inline-flex items-center justify-center rounded-full bg-navy px-6 py-2.5 text-sm font-semibold text-warmwhite transition hover:bg-blue">
                    Mulai Latihan
                </a>
            </div>

        <?php else: ?>

            <div class="divide-y divide-darktext/10">

                <?php foreach ($riwayat as $item): ?>
                <?php
                $sumber = $item["_sumber"] ?? "vektor";
                $bagian = strtoupper(trim((string) $item["bagian"]));
                $isEsai = ($bagian === "ESAI");

                $tanggal = date("d M Y, H:i", strtotime($item["created_at"]));
                $nilai = (float) $item["nilai"];

                $judulMateri = $item["judul"] ?? ($sumber === "rotasi" ? "Dinamika Rotasi" : "Vektor");
                $labelBagian = namaBagian($sumber, $bagian);

                $warnaBadgeMateri = ($sumber === "rotasi")
                    ? "bg-lavender text-navy"
                    : "bg-lightblue text-navy";

                // Warna sesuai bagian latihan (sama dengan kartu di materi-detail.php)
                $warnaBagianMap = [
                    "A" => "#3F7FD9",
                    "B" => "#10B981",
                    "C" => "#F59E0B",
                    "D" => "#EC4899",
                    "E" => "#EF4444",
                    "ESAI" => "#8B5CF6",
                ];

                $warnaBagianAktif = $warnaBagianMap[$bagian] ?? "#3F7FD9";
                ?>

                <div class="p-5 transition hover:bg-warmwhite/60 sm:p-6"
                    style="border-left: 4px solid <?= e($warnaBagianAktif) ?>;">

                    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">

                        <!-- Info kiri -->
                        <div class="flex items-start gap-3.5">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl font-heading text-sm font-bold text-white"
                                style="background: <?= e($warnaBagianAktif) ?>; box-shadow: 0 4px 12px -4px <?= e($warnaBagianAktif) ?>66;">
                                    <?= $isEsai ? '✎' : e($bagian) ?>
                            </div>

                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= $warnaBadgeMateri ?>">
                                        <?= e($judulMateri) ?>
                                    </span>

                                    <?php if ($isEsai): ?>
                                        <span class="rounded-full bg-softyellow/60 px-2.5 py-0.5 text-[11px] font-semibold text-navy">
                                            Esai
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <h3 class="mt-1.5 font-heading text-base font-bold text-navy">
                                    <?= e($labelBagian) ?>
                                </h3>

                                <p class="mt-1 text-xs text-darktext/55">
                                    <?= e($tanggal) ?>
                                    · <?= (int) ($item["total_soal"] ?? 0) ?> soal
                                </p>
                            </div>
                        </div>

                        <!-- Info kanan -->
                        <div class="flex flex-wrap items-center gap-2.5 md:justify-end">

                            <?php if ($isEsai): ?>
                                <span class="rounded-full px-3 py-1.5 text-xs font-semibold text-white"
                                    style="background: <?= e($warnaBagianAktif) ?>;">
                                    Evaluasi Mandiri
                                </span>
                            <?php else: ?>
                                <span class="rounded-full bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700">
                                    <?= (int) $item["jumlah_benar"] ?> benar
                                </span>

                                <span class="rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700">
                                    <?= (int) $item["jumlah_salah"] ?> salah
                                </span>

                                <div class="rounded-xl border bg-warmwhite px-4 py-1.5 text-center"
                                    style="border-color: <?= e($warnaBagianAktif) ?>55;">
                                    <span class="font-heading text-lg font-bold text-navy">
                                        <?= number_format($nilai, 0) ?>
                                    </span>
                                    <span class="block text-[10px] font-semibold uppercase tracking-wide text-darktext/50">
                                        Nilai
                                    </span>
                                </div>
                            <?php endif; ?>

                        </div>

                    </div>

                    <!-- Tombol aksi -->
                    <div class="mt-4 flex flex-wrap items-center justify-end gap-4 border-t border-darktext/5 pt-3">

                        <?php if ($sumber === "vektor"): ?>
                            <a href="detail_riwayat.php?id=<?= (int) $item["id"] ?>"
                            class="text-sm font-semibold hover:opacity-80"
                            style="color: <?= e($warnaBagianAktif) ?>;">
                                Lihat Hasil &rarr;
                            </a>

                            <a href="latihan.php?materi_id=<?= (int) $item["materi_id"] ?>&bagian=<?= e($bagian) ?>"
                            class="text-sm font-semibold text-darktext/60 hover:text-navy">
                                Kerjakan Lagi
                            </a>
                        <?php else: ?>
                            <a href="latihan-rotasi.php?bagian=<?= urlencode($bagian) ?>"
                            class="inline-flex items-center justify-center rounded-full px-4 py-2 text-xs font-semibold text-white transition hover:opacity-90"
                            style="background: <?= e($warnaBagianAktif) ?>;">
                                Kerjakan Lagi
                            </a>
                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

    <!-- KETERANGAN -->
    <div class="mt-5 rounded-2xl border border-blue-100 bg-lightblue/40 p-4">
        <p class="text-sm leading-relaxed text-darktext/80">
            <strong class="text-navy">Catatan:</strong>
            Nilai rata-rata dihitung dari seluruh pengerjaan pilihan ganda.
            Latihan esai tidak mendapatkan nilai otomatis karena penilaiannya
            dilakukan secara mandiri dengan membandingkan jawaban dan pedoman jawaban.
        </p>
    </div>

</main>

<?php require_once "includes/footer.php"; ?>

</body>
</html>