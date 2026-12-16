<?php
$pageTitle = "Submateri";

require_once "config/database.php";
require_once "includes/auth.php";

requireLogin();

// ==========================================
// VALIDASI ID SUBMATERI
// ==========================================

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: materi.php");
    exit;
}

$id = (int) $_GET["id"];

// ==========================================
// AMBIL DATA SUBMATERI
// ==========================================

$stmt = mysqli_prepare(
    $conn,
    "SELECT s.*,
            m.judul AS materi_judul,
            m.kelas,
            m.id AS materi_id
     FROM submateri s
     JOIN materi m ON s.materi_id = m.id
     WHERE s.id = ?
     AND s.status_publikasi = 'publik'"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$submateri = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

if (!$submateri) {
    header("Location: materi.php");
    exit;
}

$materiId = (int) $submateri["materi_id"];
$judul = trim($submateri["judul"]);

$pageTitle = $judul;

// ==========================================
// NAVIGASI SUBMATERI SEBELUMNYA
// ==========================================

$stmtPrev = mysqli_prepare(
    $conn,
    "SELECT id, judul FROM submateri
     WHERE materi_id = ?
     AND status_publikasi = 'publik'
     AND urutan < ?
     ORDER BY urutan DESC
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmtPrev,
    "ii",
    $materiId,
    $submateri["urutan"]
);

mysqli_stmt_execute($stmtPrev);

$prevSub = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmtPrev)
);

mysqli_stmt_close($stmtPrev);

// ==========================================
// NAVIGASI SUBMATERI BERIKUTNYA
// ==========================================

$stmtNext = mysqli_prepare(
    $conn,
    "SELECT id, judul FROM submateri
     WHERE materi_id = ?
     AND status_publikasi = 'publik'
     AND urutan > ?
     ORDER BY urutan ASC
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmtNext,
    "ii",
    $materiId,
    $submateri["urutan"]
);

mysqli_stmt_execute($stmtNext);

$nextSub = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmtNext)
);

mysqli_stmt_close($stmtNext);

// ==========================================
// PERTANYAAN PEMANTIK
// HANYA AWAL BAGIAN A, B, DAN C
// ==========================================


$pertanyaanPemantikMap = [

    11 => "Pernahkah kamu melihat sebuah benda yang bergerak dari satu tempat ke tempat lain? Bagaimana cara kita menyatakan besar dan arah perpindahan benda tersebut menggunakan konsep vektor?",

    14 => "Jika sebuah gaya bekerja pada suatu benda dengan arah miring, apakah seluruh gaya tersebut bekerja pada arah horizontal dan vertikal secara bersamaan? Bagaimana cara menguraikannya?",

    16 => "Jika dua orang menarik sebuah benda menggunakan tali dari arah yang berbeda, bagaimana cara menentukan arah dan besar gaya gabungan yang bekerja pada benda tersebut?"

];

$pertanyaanPemantik = $pertanyaanPemantikMap[$id] ?? "";

$isRotasi = ($submateri["materi_judul"] === "Dinamika Rotasi");

// PBL hanya ditampilkan pada submateri setelah pengantar
$tampilkanPBL = $isRotasi && $id !== 5;

// ==========================================
// SIMPAN JAWABAN AWAL TAHAP 1
// ==========================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    $isRotasi &&
    isset($_POST["simpan_jawaban_awal"])
) {
    $siswaId = (int) $_SESSION["siswa_id"];
    $jawabanAwal = trim($_POST["jawaban_awal"] ?? "");

    if ($jawabanAwal === "") {
        $_SESSION["flash"]["error"] = "Jawaban awal harus diisi.";
    } else {
        $stmtAwal = mysqli_prepare(
            $conn,
            "INSERT INTO jawaban_awal_rotasi
             (siswa_id, submateri_id, jawaban_awal)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE
             jawaban_awal = VALUES(jawaban_awal)"
        );

        mysqli_stmt_bind_param(
            $stmtAwal,
            "iis",
            $siswaId,
            $id,
            $jawabanAwal
        );

        if (mysqli_stmt_execute($stmtAwal)) {
            $_SESSION["flash"]["success"] = "Jawaban awal berhasil disimpan.";
        } else {
            $_SESSION["flash"]["error"] = "Jawaban awal gagal disimpan.";
        }

        mysqli_stmt_close($stmtAwal);
    }

    header("Location: submateri-detail.php?id=" . $id);
    exit;
}

// ==========================================
// SIMPAN HASIL PENYELIDIKAN PBL
// ==========================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    $isRotasi &&
    isset($_POST["simpan_evaluasi"])
) {
    $siswaId = (int) $_SESSION["siswa_id"];

    $evaluasiSolusi = trim($_POST["evaluasi_solusi"] ?? "");
    $evaluasiKonsep = trim($_POST["evaluasi_konsep"] ?? "");
    $kendala = trim($_POST["kendala"] ?? "");
    $refleksi = trim($_POST["refleksi"] ?? "");

    if (
        $evaluasiSolusi === "" ||
        $evaluasiKonsep === "" ||
        $kendala === "" ||
        $refleksi === ""
    ) {
        $_SESSION["flash"]["error"] = "Semua pertanyaan evaluasi harus diisi.";
    } else {
        $stmtEvaluasi = mysqli_prepare(
            $conn,
            "INSERT INTO evaluasi_pbl_rotasi
             (siswa_id, submateri_id, evaluasi_solusi, evaluasi_konsep, kendala, refleksi)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                evaluasi_solusi = VALUES(evaluasi_solusi),
                evaluasi_konsep = VALUES(evaluasi_konsep),
                kendala = VALUES(kendala),
                refleksi = VALUES(refleksi)"
        );

        mysqli_stmt_bind_param(
            $stmtEvaluasi,
            "iissss",
            $siswaId,
            $id,
            $evaluasiSolusi,
            $evaluasiKonsep,
            $kendala,
            $refleksi
        );

        if (mysqli_stmt_execute($stmtEvaluasi)) {
            $_SESSION["flash"]["success"] = "Evaluasi berhasil disimpan.";
        } else {
            $_SESSION["flash"]["error"] = "Evaluasi gagal disimpan.";
        }

        mysqli_stmt_close($stmtEvaluasi);
    }

    header("Location: submateri-detail.php?id=" . $id);
    exit;
}

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    $isRotasi &&
    isset($_POST["simpan_presentasi"])
) {
    $siswaId = (int) $_SESSION["siswa_id"];
    $judulHasil = trim($_POST["judul_hasil"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");

    // Ambil nama kelompok dan nomor misi dari LKPD Tahap 3
    $stmtLKPD = mysqli_prepare(
        $conn,
        "SELECT nama_kelompok, nomor_misi
         FROM hasil_penyelidikan_rotasi
         WHERE siswa_id = ? AND submateri_id = ?"
    );

    mysqli_stmt_bind_param($stmtLKPD, "ii", $siswaId, $id);
    mysqli_stmt_execute($stmtLKPD);
    $hasilLKPD = mysqli_stmt_get_result($stmtLKPD);
    $dataLKPD = mysqli_fetch_assoc($hasilLKPD);
    mysqli_stmt_close($stmtLKPD);

    if (!$dataLKPD) {
        $_SESSION["flash"]["error"] = "Selesaikan dan simpan LKPD Tahap 3 terlebih dahulu.";
    } elseif ($judulHasil === "") {
        $_SESSION["flash"]["error"] = "Judul hasil karya harus diisi.";
    } elseif (
        !isset($_FILES["file_hasil"]) ||
        $_FILES["file_hasil"]["error"] !== UPLOAD_ERR_OK
    ) {
        $_SESSION["flash"]["error"] = "File hasil karya gagal diunggah.";
    } elseif ($_FILES["file_hasil"]["size"] > 5 * 1024 * 1024) {
        $_SESSION["flash"]["error"] = "Ukuran file maksimal 5 MB.";
    } else {
        $file = $_FILES["file_hasil"];
        $ekstensi = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

        $tipeDiizinkan = [
            "pdf" => "application/pdf",
            "jpg" => "image/jpeg",
            "jpeg" => "image/jpeg",
            "png" => "image/png"
        ];

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file["tmp_name"]);
        finfo_close($finfo);

        if (
            !isset($tipeDiizinkan[$ekstensi]) ||
            $mime !== $tipeDiizinkan[$ekstensi]
        ) {
            $_SESSION["flash"]["error"] = "Format file harus PDF, JPG, JPEG, atau PNG.";
        } else {
            $folderUpload = __DIR__ . "/uploads/hasil-presentasi-rotasi/";

            if (!is_dir($folderUpload) || !is_writable($folderUpload)) {
                $_SESSION["flash"]["error"] = "Folder penyimpanan file tidak tersedia.";
            } else {
                $namaFile = bin2hex(random_bytes(16)) . "." . $ekstensi;
                $tujuanFile = $folderUpload . $namaFile;
                $pathDatabase = "uploads/hasil-presentasi-rotasi/" . $namaFile;

                if (move_uploaded_file($file["tmp_name"], $tujuanFile)) {
                    $namaKelompok = $dataLKPD["nama_kelompok"];
                    $nomorMisi = (int) $dataLKPD["nomor_misi"];

                    $stmtSimpan = mysqli_prepare(
                        $conn,
                        "INSERT INTO hasil_presentasi_rotasi
                        (siswa_id, submateri_id, nama_kelompok, nomor_misi,
                         judul_hasil, deskripsi, file_hasil)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                        nama_kelompok = VALUES(nama_kelompok),
                        nomor_misi = VALUES(nomor_misi),
                        judul_hasil = VALUES(judul_hasil),
                        deskripsi = VALUES(deskripsi),
                        file_hasil = VALUES(file_hasil)"
                    );

                    mysqli_stmt_bind_param(
                        $stmtSimpan,
                        "iisisss",
                        $siswaId,
                        $id,
                        $namaKelompok,
                        $nomorMisi,
                        $judulHasil,
                        $deskripsi,
                        $pathDatabase
                    );

                    if (mysqli_stmt_execute($stmtSimpan)) {
                        $_SESSION["flash"]["success"] = "Hasil karya berhasil diunggah.";
                    } else {
                        unlink($tujuanFile);
                        $_SESSION["flash"]["error"] = "Hasil karya gagal disimpan.";
                    }

                    mysqli_stmt_close($stmtSimpan);
                } else {
                    $_SESSION["flash"]["error"] = "File gagal dipindahkan ke folder penyimpanan.";
                }
            }
        }
    }

    header("Location: submateri-detail.php?id=" . $id);
    exit;
}

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    $isRotasi &&
    !isset($_POST["simpan_presentasi"])
) {

    $siswaId = (int) $_SESSION["siswa_id"];

    $namaKelompok = trim($_POST["nama_kelompok"] ?? "");
    $nomorMisi = (int) ($_POST["nomor_misi"] ?? 0);

    $identifikasi = trim($_POST["jawaban_identifikasi"] ?? "");
    $konsep = trim($_POST["jawaban_konsep"] ?? "");
    $analisis = trim($_POST["jawaban_analisis"] ?? "");
    $kesimpulan = trim($_POST["jawaban_kesimpulan"] ?? "");

    if (
        $namaKelompok === "" ||
        $nomorMisi < 1 ||
        $nomorMisi > 6 ||
        $identifikasi === "" ||
        $konsep === "" ||
        $analisis === "" ||
        $kesimpulan === ""
    ) {
        $_SESSION["flash"]["error"] = "Semua bagian LKPD harus diisi.";
    } else {

        $stmtSimpan = mysqli_prepare(
            $conn,
            "INSERT INTO hasil_penyelidikan_rotasi
            (siswa_id, submateri_id, nama_kelompok, nomor_misi,
             jawaban_identifikasi, jawaban_konsep,
             jawaban_analisis, jawaban_kesimpulan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                nama_kelompok = VALUES(nama_kelompok),
                nomor_misi = VALUES(nomor_misi),
                jawaban_identifikasi = VALUES(jawaban_identifikasi),
                jawaban_konsep = VALUES(jawaban_konsep),
                jawaban_analisis = VALUES(jawaban_analisis),
                jawaban_kesimpulan = VALUES(jawaban_kesimpulan)"
        );

        mysqli_stmt_bind_param(
            $stmtSimpan,
            "iisissss",
            $siswaId,
            $id,
            $namaKelompok,
            $nomorMisi,
            $identifikasi,
            $konsep,
            $analisis,
            $kesimpulan
        );

        if (mysqli_stmt_execute($stmtSimpan)) {
            $_SESSION["flash"]["success"] = "Hasil penyelidikan berhasil disimpan.";
        } else {
            $_SESSION["flash"]["error"] = "Hasil penyelidikan gagal disimpan.";
        }

        mysqli_stmt_close($stmtSimpan);
    }

    header("Location: submateri-detail.php?id=" . $id);
    exit;
}

$pemantikRotasiMap = [

    5 => [
        "judul" => "Mengapa Benda Dapat Berputar?",
        "cerita" => "Coba bayangkan saat kamu membuka pintu. Jika kamu mendorong bagian pintu yang dekat dengan engsel, pintu terasa lebih sulit dibuka. Sebaliknya, mendorong bagian ujung pintu terasa jauh lebih ringan.",
        "pertanyaan" => "Mengapa posisi tangan saat mendorong pintu memengaruhi mudah atau tidaknya pintu berputar?"
    ],

    6 => [
        "judul" => "Bagaimana Gaya Memengaruhi Putaran?",
        "cerita" => "Dua orang mendorong pintu dengan besar gaya yang sama. Orang pertama mendorong dekat engsel, sedangkan orang kedua mendorong bagian ujung pintu.",
        "pertanyaan" => "Orang mana yang lebih mudah membuat pintu berputar? Mengapa jarak titik gaya dari poros memengaruhi hasilnya?"
    ],

    7 => [
        "judul" => "Mengapa Ada Benda yang Sulit Diputar?",
        "cerita" => "Perhatikan dua roda dengan massa yang sama, tetapi susunan massanya berbeda. Salah satu roda memiliki massa yang lebih banyak terkumpul di bagian tepinya.",
        "pertanyaan" => "Roda manakah yang lebih sulit dipercepat putarannya? Apa pengaruh penyebaran massa terhadap gerak rotasi?"
    ],

    8 => [
        "judul" => "Mengapa Putaran Penari Dapat Berubah?",
        "cerita" => "Seorang penari berputar dengan kedua tangan direntangkan. Saat kedua tangannya dirapatkan ke tubuh, putarannya menjadi lebih cepat.",
        "pertanyaan" => "Mengapa kecepatan putaran penari berubah ketika posisi tangannya berubah?"
    ],

    9 => [
        "judul" => "Bagaimana Energi Menghasilkan Gerak Rotasi?",
        "cerita" => "Sebuah roda yang awalnya diam kemudian diberi gaya hingga berputar. Semakin lama, kecepatan putar roda tersebut semakin besar.",
        "pertanyaan" => "Dari mana energi gerak rotasi roda berasal? Bagaimana usaha yang diberikan memengaruhi energi rotasinya?"
    ],

    10 => [
        "judul" => "Apa yang Membuat Gerak Rotasi Berubah?",
        "cerita" => "Sebuah roda berputar pada porosnya. Ketika diberikan gaya yang menghasilkan momen gaya, kecepatan putar roda dapat berubah.",
        "pertanyaan" => "Bagaimana hubungan antara resultan momen gaya, momen inersia, dan percepatan sudut roda?"
    ]

];

$pemantikRotasi = $pemantikRotasiMap[$id] ?? null;

// ==========================================
// RINGKASAN SUARA DINAMIKA ROTASI
// Hanya dibacakan oleh fitur Dengarkan.
// Vektor tetap memakai isi materi penuh.
// ==========================================

$ringkasanSuaraMap = [

    5 => "Jadi Intinya adalah, Dinamika rotasi mempelajari penyebab gerak berputar. Pada gerak rotasi, benda berputar mengelilingi sumbu tertentu. Kamu akan mempelajari momen gaya, momen inersia, momentum sudut, usaha dan energi rotasi, serta hukum Newton pada gerak rotasi.",

    6 => "Jadi Intinya adalah, Momen gaya adalah ukuran kemampuan gaya untuk memutar benda. Besarnya sama dengan gaya dikali lengan gaya dikali sinus sudut. Momen kopel dihasilkan oleh dua gaya sama besar yang berlawanan arah dan bekerja pada garis berbeda.",

    7 => "Jadi Intinya adalah, Momen inersia adalah ukuran kelembaman benda terhadap perubahan gerak rotasi. Nilainya bergantung pada massa, distribusi massa, dan posisi sumbu rotasi. Massa yang jauh dari sumbu memberi kontribusi lebih besar.",

    8 => "Jadi Intinya adalah, Momentum sudut adalah hasil kali momen inersia dan kecepatan sudut. Jika tidak ada torsi luar, momentum sudut kekal. Perubahan momen inersia akan diikuti perubahan kecepatan sudut agar momentum sudut tetap.",

    9 => "Jadi Intinya adalah, Usaha rotasi sama dengan momen gaya dikali perpindahan sudut. Energi kinetik rotasi sama dengan setengah momen inersia dikali kuadrat kecepatan sudut. Daya rotasi sama dengan momen gaya dikali kecepatan sudut.",

    10 => "Jadi Intinya adalah, Hukum kedua Newton pada gerak rotasi menyatakan resultan momen gaya sama dengan momen inersia dikali percepatan sudut. Jika momen inersia tetap, momen gaya lebih besar menghasilkan percepatan sudut lebih besar."

];

$ringkasanSuara = $ringkasanSuaraMap[$id] ?? "";

// ==========================================
// CONTOH SOAL DINAMIKA ROTASI
// ==========================================

$contohSoalRotasiMap = [

    6 => [
        "judul" => "Menghitung Momen Gaya",
        "soal" => "Sebuah pintu didorong dengan gaya sebesar 20 N secara tegak lurus pada jarak 0,5 m dari engsel. Berapakah momen gaya yang dihasilkan?",
        "diketahui" => [
            'Gaya: \(F = 20\,\text{N}\)',
            'Jarak dari poros: \(r = 0{,}5\,\text{m}\)'
        ],
        "ditanya" => 'Momen gaya \((\tau)\)',
        "rumus" => '\[\tau = F \times r\]',
        "penyelesaian" => [
            '\[\tau = 20 \times 0{,}5\]',
            '\[\tau = 10\,\text{N}\cdot\text{m}\]'
        ],
        "jawaban" => 'Momen gaya yang dihasilkan adalah \(10\,\text{N}\cdot\text{m}\).'
    ],

    7 => [
        "judul" => "Menghitung Momen Inersia",
        "soal" => "Sebuah benda bermassa 2 kg berada pada jarak 0,5 m dari sumbu putar. Jika benda dianggap sebagai massa titik, berapakah momen inersianya?",
        "diketahui" => [
            'Massa: \(m = 2\,\text{kg}\)',
            'Jarak dari sumbu putar: \(r = 0{,}5\,\text{m}\)'
        ],
        "ditanya" => 'Momen inersia \((I)\)',
        "rumus" => '\[I = m \times r^2\]',
        "penyelesaian" => [
            '\[I = 2 \times (0{,}5)^2\]',
            '\[I = 2 \times 0{,}25\]',
            '\[I = 0{,}5\,\text{kg}\cdot\text{m}^2\]'
        ],
        "jawaban" => 'Momen inersia benda adalah \(0{,}5\,\text{kg}\cdot\text{m}^2\).'
    ],

    8 => [
        "judul" => "Menghitung Momentum Sudut",
        "soal" => "Sebuah benda memiliki momen inersia 2 kg·m² dan berputar dengan kecepatan sudut 3 rad/s. Berapakah momentum sudut benda tersebut?",
        "diketahui" => [
            'Momen inersia: \(I = 2\,\text{kg}\cdot\text{m}^2\)',
            'Kecepatan sudut: \(\omega = 3\,\text{rad/s}\)'
        ],
        "ditanya" => 'Momentum sudut \((L)\)',
        "rumus" => '\[L = I \times \omega\]',
        "penyelesaian" => [
            '\[L = 2 \times 3\]',
            '\[L = 6\,\text{kg}\cdot\text{m}^2/\text{s}\]'
        ],
        "jawaban" => 'Momentum sudut benda adalah \(6\,\text{kg}\cdot\text{m}^2/\text{s}\).'
    ],

    9 => [
        "judul" => "Menghitung Usaha pada Gerak Rotasi",
        "soal" => "Sebuah roda mendapat momen gaya sebesar 4 N·m dan berputar sejauh 5 rad. Berapakah usaha yang dilakukan pada roda?",
        "diketahui" => [
            'Momen gaya: \(\tau = 4\,\text{N}\cdot\text{m}\)',
            'Perpindahan sudut: \(\theta = 5\,\text{rad}\)'
        ],
        "ditanya" => 'Usaha \((W)\)',
        "rumus" => '\[W = \tau \times \theta\]',
        "penyelesaian" => [
            '\[W = 4 \times 5\]',
            '\[W = 20\,\text{J}\]'
        ],
        "jawaban" => 'Usaha yang dilakukan pada roda adalah \(20\,\text{J}\).'
    ],

    10 => [
        "judul" => "Menghitung Percepatan Sudut",
        "soal" => "Sebuah roda memiliki momen inersia 2 kg·m². Jika roda mendapat resultan momen gaya sebesar 6 N·m, berapakah percepatan sudutnya?",
        "diketahui" => [
            'Resultan momen gaya: \(\Sigma\tau = 6\,\text{N}\cdot\text{m}\)',
            'Momen inersia: \(I = 2\,\text{kg}\cdot\text{m}^2\)'
        ],
        "ditanya" => 'Percepatan sudut \((\alpha)\)',
        "rumus" => '\[\Sigma\tau = I \times \alpha\]',
        "penyelesaian" => [
            '\[\alpha = \frac{\Sigma\tau}{I}\]',
            '\[\alpha = \frac{6}{2}\]',
            '\[\alpha = 3\,\text{rad/s}^2\]'
        ],
        "jawaban" => 'Percepatan sudut roda adalah \(3\,\text{rad/s}^2\).'
    ]

];

$contohSoalRotasi = $contohSoalRotasiMap[$id] ?? null;

$dataLKPD = null;

if ($isRotasi) {
    $siswaId = (int) $_SESSION["siswa_id"];

    $stmtLKPD = mysqli_prepare(
        $conn,
        "SELECT * FROM hasil_penyelidikan_rotasi
         WHERE siswa_id = ? AND submateri_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmtLKPD, "ii", $siswaId, $id);
    mysqli_stmt_execute($stmtLKPD);

    $dataLKPD = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmtLKPD)
    );

    mysqli_stmt_close($stmtLKPD);
}

$dataPresentasi = null;

if ($isRotasi) {
    $stmtPresentasi = mysqli_prepare(
        $conn,
        "SELECT * FROM hasil_presentasi_rotasi
         WHERE siswa_id = ? AND submateri_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmtPresentasi, "ii", $siswaId, $id);
    mysqli_stmt_execute($stmtPresentasi);

    $dataPresentasi = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmtPresentasi)
    );

    mysqli_stmt_close($stmtPresentasi);
}

$dataEvaluasi = null;

if ($isRotasi) {
    $stmtEvaluasi = mysqli_prepare(
        $conn,
        "SELECT * FROM evaluasi_pbl_rotasi
         WHERE siswa_id = ? AND submateri_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmtEvaluasi, "ii", $siswaId, $id);
    mysqli_stmt_execute($stmtEvaluasi);

    $dataEvaluasi = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmtEvaluasi)
    );

    mysqli_stmt_close($stmtEvaluasi);
}

$dataJawabanAwal = null;

if ($isRotasi) {
    $stmtAwal = mysqli_prepare(
        $conn,
        "SELECT jawaban_awal FROM jawaban_awal_rotasi
         WHERE siswa_id = ? AND submateri_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmtAwal, "ii", $siswaId, $id);
    mysqli_stmt_execute($stmtAwal);

    $dataJawabanAwal = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmtAwal)
    );

    mysqli_stmt_close($stmtAwal);
}

$adaPemantik = !empty($pertanyaanPemantik) ||
    ($tampilkanPBL && $pemantikRotasi !== null);

$tahapPBL = [
    "Orientasi Masalah",
    "Mengorganisasi Peserta Didik",
    "Membimbing Penyelidikan",
    "Mengembangkan dan Menyajikan Hasil",
    "Menganalisis dan Mengevaluasi"
];

require_once "includes/head.php";
?>

<body class="min-h-screen bg-warmwhite font-body text-darktext">

<?php require_once "includes/navbar.php"; ?>
<?php if ($pesanSukses = getFlash("success")): ?>
    <div class="mx-auto mt-4 max-w-3xl rounded-xl border border-green-200 bg-green-50 px-5 py-4 text-sm font-semibold text-green-700">
        <?php echo htmlspecialchars($pesanSukses); ?>
    </div>
<?php endif; ?>

<?php if ($pesanError = getFlash("error")): ?>
    <div class="mx-auto mt-4 max-w-3xl rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-700">
        <?php echo htmlspecialchars($pesanError); ?>
    </div>
<?php endif; ?>

<?php if ($isRotasi): ?>

<?php
// Jumlah submateri yang dipublikasikan untuk indikator progres
$stmtTotalSub = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total FROM submateri
     WHERE materi_id = ? AND status_publikasi = 'publik'"
);
mysqli_stmt_bind_param($stmtTotalSub, "i", $materiId);
mysqli_stmt_execute($stmtTotalSub);
$totalSubmateri = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmtTotalSub))["total"] ?? 0);
mysqli_stmt_close($stmtTotalSub);
$nomorUrut = (int) $submateri["urutan"];

$taglineHero = $id === 5
    ? "Kenali prinsip gerak rotasi melalui contoh yang dapat kamu temukan dalam kehidupan sehari-hari."
    : "Pahami konsep ini lewat situasi nyata, diskusi kelompok, dan penyelidikan bersama.";

$tahapWarna = ["#3F7FD9", "#8B5CF6", "#10B981", "#F59E0B", "#EC4899"];
$tahapSingkat = ["Amati Masalah", "Bentuk Kelompok", "Selidiki Bersama", "Sajikan Karya", "Evaluasi Proses"];

$warnaMisi = ["#3F7FD9", "#10B981", "#F59E0B", "#EC4899", "#8B5CF6", "#EF4444"];
?>

<main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:py-14">

    <!-- BREADCRUMB -->
    <nav class="text-sm text-darktext/60" aria-label="Breadcrumb">
        <a href="materi.php" class="hover:text-navy">Materi</a>
        <span class="mx-1">/</span>
        <a href="materi-detail.php?id=<?php echo $materiId; ?>" class="hover:text-navy">
            <?php echo htmlspecialchars($submateri["materi_judul"]); ?>
        </a>
    </nav>

    <!-- HERO SUBMATERI -->
    <section class="relative isolate mt-5 overflow-hidden rounded-3xl bg-navy shadow-xl">
        <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-blue-400/20 blur-3xl"></div>
        <div class="absolute -bottom-24 left-1/4 h-64 w-64 rounded-full bg-sky-300/10 blur-3xl"></div>

        <div class="relative z-10 flex flex-col gap-8 px-6 py-10 sm:px-10 sm:py-12 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <span class="inline-flex rounded-full border border-white/20 bg-white/15 px-4 py-1.5 text-xs font-semibold uppercase tracking-wider text-white">
                    Dinamika Rotasi · Kelas <?php echo htmlspecialchars($submateri["kelas"]); ?>
                </span>

                <h1 class="mt-4 font-heading text-3xl font-extrabold leading-tight text-white sm:text-4xl">
                    <?php echo htmlspecialchars($judul); ?>
                </h1>

                <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                    <?php echo htmlspecialchars($taglineHero); ?>
                </p>
            </div>

            <div class="w-full shrink-0 rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur-sm lg:w-64">
                <p class="text-xs font-semibold uppercase tracking-wider text-white/70">
                    Progres Submateri
                </p>
                <p class="mt-1 font-heading text-3xl font-bold text-white">
                    <?php echo $nomorUrut; ?>
                    <span class="text-base font-semibold text-white/60">dari <?php echo max($totalSubmateri, 1); ?></span>
                </p>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-white/20">
                    <div class="h-full rounded-full bg-softyellow transition-all"
                         style="width: <?php echo $totalSubmateri > 0 ? ($nomorUrut / $totalSubmateri) * 100 : 0; ?>%"></div>
                </div>
            </div>
        </div>
    </section>

<?php if ($tampilkanPBL): ?>
    <!-- NAVIGASI TAHAP PBL -->
    <section class="mt-10 overflow-hidden rounded-3xl border border-darktext/10 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                    Alur Pembelajaran
                </p>
                <h2 class="mt-1 font-heading text-xl font-bold text-navy">
                    Problem Based Learning
                </h2>
            </div>
            <span class="rounded-full bg-lavender px-3 py-1 text-xs font-semibold text-navy">
                5 Tahap
            </span>
        </div>

        <div class="mt-7 grid grid-cols-5 gap-2 sm:gap-4">
            <?php foreach ($tahapPBL as $index => $tahap): ?>
                <div class="relative">
                    <div class="absolute inset-x-2 top-5 hidden h-0.5 sm:block" style="background-color:#E9E4FF;"></div>
                    <div class="relative z-10 mx-auto flex h-10 w-10 items-center justify-center rounded-full font-heading text-sm font-bold text-white shadow"
                         style="background-color:<?php echo $tahapWarna[$index]; ?>;">
                        <?php echo $index + 1; ?>
                    </div>
                    <p class="mt-2 text-center text-[11px] font-bold leading-tight text-navy sm:text-xs">
                        <?php echo $tahapSingkat[$index]; ?>
                    </p>
                    <p class="mt-0.5 hidden text-center text-[10px] leading-tight text-darktext/50 md:block">
                        <?php echo htmlspecialchars($tahap); ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="mt-6 rounded-2xl bg-warmwhite px-5 py-4 text-center text-sm leading-relaxed text-darktext/65">
            Selesaikan setiap tahap secara berurutan. Jawaban dan hasil karyamu akan tersimpan otomatis.
        </p>
    </section>

    <!-- TAHAP 1: ORIENTASI MASALAH -->
    <?php if ($pemantikRotasi): ?>
    <section class="mt-10 overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm">
        <div class="h-1.5 w-full" style="background-color:#3F7FD9;"></div>
        <div class="p-6 sm:p-8">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl font-heading text-lg font-bold text-white" style="background-color:#3F7FD9;">1</span>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                        Tahap 1 · Orientasi Masalah
                    </p>
                    <h2 class="mt-0.5 font-heading text-xl font-bold text-navy sm:text-2xl">
                        <?php echo htmlspecialchars($pemantikRotasi["judul"]); ?>
                    </h2>
                </div>
            </div>

            <p class="mt-4 text-sm leading-relaxed text-darktext/70">
                Amati permasalahan berikut dan pikirkan bagaimana konsep dinamika rotasi dapat membantu menjelaskannya.
            </p>

            <div class="mt-5 rounded-2xl bg-lightblue/40 p-5 sm:p-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-navy/70">
                    Situasi Permasalahan
                </p>
                <p class="mt-2 leading-relaxed text-darktext/90">
                    <?php echo htmlspecialchars($pemantikRotasi["cerita"]); ?>
                </p>
            </div>

            <div class="mt-4 rounded-2xl bg-lavender/50 p-5 sm:p-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-navy/70">
                    Pertanyaan Pemantik
                </p>
                <p class="mt-2 font-heading text-base font-semibold leading-relaxed text-navy">
                    <?php echo htmlspecialchars($pemantikRotasi["pertanyaan"]); ?>
                </p>
            </div>

            <div class="mt-6">
                <form method="POST" id="form-jawaban-awal">
                    <div id="area-jawab" class="<?php echo !empty($dataJawabanAwal) ? 'hidden' : ''; ?>">
                        <label for="jawaban-siswa" class="block text-sm font-semibold text-darktext/80">
                            Tuliskan pendapat awalmu:
                        </label>
                        <textarea
                            id="jawaban-siswa"
                            name="jawaban_awal"
                            rows="4"
                            required
                            placeholder="Tuliskan jawabanmu berdasarkan pengamatan dan pemahaman awal..."
                            class="mt-2 w-full rounded-xl border border-darktext/15 bg-warmwhite px-4 py-3 leading-relaxed text-darktext focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                        ><?php echo htmlspecialchars($dataJawabanAwal['jawaban_awal'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>

                        <p id="error-pemantik" class="mt-2 hidden text-sm font-semibold text-red-600">
                            Silakan isi jawabanmu terlebih dahulu.
                        </p>

                        <button
                            type="submit"
                            name="simpan_jawaban_awal"
                            value="1"
                            class="mt-4 inline-flex items-center gap-2 rounded-full bg-navy px-6 py-2.5 text-sm font-semibold text-warmwhite transition-colors hover:bg-blue"
                        >
                            <?php echo !empty($dataJawabanAwal) ? 'Perbarui Jawaban' : 'Simpan Jawaban Awal'; ?>
                        </button>

                        <p class="mt-3 text-xs text-darktext/55">
                            Setelah menyimpan jawaban, materi pembelajaran akan terbuka di bagian bawah.
                        </p>
                    </div>
                </form>
            </div>

            <div id="hasil-jawaban" class="mt-5 <?php echo !empty($dataJawabanAwal) ? '' : 'hidden'; ?> rounded-2xl border border-darktext/10 bg-lightblue/30 p-5">
                <p class="text-sm font-semibold text-navy">Jawaban awalmu:</p>
                <p id="isi-jawaban" class="mt-2 whitespace-pre-line leading-relaxed text-darktext/90"><?php echo htmlspecialchars($dataJawabanAwal['jawaban_awal'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="mt-3 text-xs italic text-darktext/60">
                    Simpan pemikiran awalmu dan bandingkan kembali setelah mempelajari materi.
                </p>
                <?php if (!empty($dataJawabanAwal)): ?>
                    <button type="button" id="btn-edit-jawaban-awal" class="mt-3 text-sm font-semibold text-navy underline">
                        Ubah Jawaban
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
<?php endif; ?>

    <!-- PEMBAHASAN MATERI -->
    <article
        id="pembahasan-materi"
        class="mt-10 overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm"
        <?php if ($adaPemantik && empty($dataJawabanAwal)): ?>
        style="display:none;"
        <?php endif; ?>
    >
        <div class="border-b border-darktext/10 bg-navy px-6 py-6 sm:px-8">
            <span class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white">
                Materi Pembelajaran
            </span>
            <h2 class="mt-3 font-heading text-2xl font-bold text-white">
                Mari Pelajari Konsepnya!
            </h2>
            <p class="mt-1 text-sm text-white/75">
                <?php echo $id === 5
                    ? "Pelajari pengantar dinamika rotasi dan kenali konsep-konsep dasar yang digunakan untuk menjelaskan berbagai peristiwa berputar dalam kehidupan sehari-hari."
                    : "Pelajari penjelasan berikut untuk memahami permasalahan yang telah kamu amati sebelumnya."; ?>
            </p>
        </div>

        <div class="p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-heading font-bold text-navy">
                        Isi Pembelajaran
                    </h3>
                    <p class="mt-1 text-xs text-darktext/60">
                        Kamu dapat mendengarkan materi melalui fitur suara.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        id="btn-baca"
                        data-teks="<?php echo htmlspecialchars($ringkasanSuara, ENT_QUOTES, 'UTF-8'); ?>"
                        class="rounded-full bg-navy px-5 py-2.5 text-sm font-semibold text-warmwhite transition-colors hover:bg-blue"
                    >
                        🔊 Dengarkan
                    </button>
                    <button
                        type="button"
                        id="btn-stop"
                        class="rounded-full border border-darktext/20 px-5 py-2.5 text-sm font-semibold text-darktext transition-colors hover:border-navy hover:text-navy"
                    >
                        ⏹ Stop
                    </button>
                    <script>
(function () {
    if (!window.speechSynthesis) return;
    if (window.__dengarkanBound) return;
    window.__dengarkanBound = true;

    var btn = document.getElementById("btn-baca");
    var stop = document.getElementById("btn-stop");

    function pilihSuara() {
        var semua = window.speechSynthesis.getVoices();
        var kandidat = semua.filter(function (v) {
            return v.lang && v.lang.toLowerCase().indexOf("id") === 0;
        });
        if (kandidat.length === 0) return null;
        var natural = kandidat.find(function (v) {
            return /google|natural|neural/i.test(v.name);
        });
        return natural || kandidat[0];
    }

    if (btn) {
        btn.addEventListener("click", function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            window.speechSynthesis.cancel();

            var teks = btn.getAttribute("data-teks") || "";
            if (!teks.trim()) {
                var wadah = document.getElementById("isi-materi-suara");
                if (wadah) teks = wadah.innerText;
            }
            teks = teks.replace(/\s+/g, " ").trim();
            if (!teks) return;

            var suara = pilihSuara();
            var u = new SpeechSynthesisUtterance(teks);
            if (suara) u.voice = suara;
            u.lang = "id-ID";
            u.rate = 1.08;
            u.pitch = 1.22;

            window.speechSynthesis.speak(u);
        }, true);
    }

    if (stop) {
        stop.addEventListener("click", function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            window.speechSynthesis.cancel();
        }, true);
    }
})();
</script>
                </div>
            </div>

            <div class="my-6 border-t border-darktext/10"></div>

            <div id="isi-materi-suara">
<?php if (!empty($submateri["isi"])): ?>

                <div class="space-y-5 text-[15px] leading-8 text-darktext/90">

                    <?php

                    $isiMateri = trim($submateri["isi"]);

                    $blokMateri = preg_split(
                        "/\n\s*\n/",
                        $isiMateri
                    );

                    $gerbangTerbuka = false;

                    foreach ($blokMateri as $blok):

                        $blok = trim($blok);

                        if ($blok === "") {
                            continue;
                        }

                        // Penanda tombol Ya/Tidak: paragraf setelahnya
                        // tersembunyi sampai salah satu tombol ditekan.
                        if ($blok === "[[YA_TIDAK]]") {

                            echo '<div id="gerbang-materi" class="flex flex-wrap justify-center gap-3">';

                            echo '<button type="button" data-gerbang="ya" class="rounded-full border-2 border-navy px-8 py-2.5 text-sm font-semibold text-navy transition hover:bg-navy hover:text-white">Ya</button>';

                            echo '<button type="button" data-gerbang="tidak" class="rounded-full border-2 border-navy px-8 py-2.5 text-sm font-semibold text-navy transition hover:bg-navy hover:text-white">Tidak</button>';

                            echo '</div>';

                            echo '<div id="lanjutan-materi" class="hidden space-y-5">';

                            $gerbangTerbuka = true;

                            continue;
                        }

                        if (
                            str_starts_with($blok, '\[') &&
                            str_ends_with($blok, '\]')
                        ) {

                            echo '<div class="my-6 overflow-x-auto rounded-2xl bg-navy p-5 text-center text-white shadow-md">';
                            
                            echo htmlspecialchars(
                                $blok,
                                ENT_QUOTES,
                                "UTF-8"
                            );

                            echo '</div>';

                        } else {

                            echo '<p class="leading-8">' .
                                nl2br(htmlspecialchars($blok, ENT_QUOTES, "UTF-8")) .
                                '</p>';

                        }

                    endforeach;

                    // Tutup pembungkus materi lanjutan jika penanda dipakai.
                    if ($gerbangTerbuka) {
                        echo '</div>';
                    }

                    ?>

                </div>

            <?php else: ?>

                <div class="rounded-xl bg-lavender/30 p-5 text-center">

                    <p class="font-semibold text-navy">
                        Materi belum tersedia
                    </p>

                    <p class="mt-2 text-sm text-darktext/70">
                        Materi pembelajaran untuk bagian ini akan segera ditambahkan.
                    </p>

                </div>

            <?php endif; ?>
            </div>
        </div>
    </article>

<?php if ($isRotasi && $contohSoalRotasi): ?>

    <!-- CONTOH SOAL -->
    <section class="mt-10 overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm">
        <div class="flex items-center gap-4 border-b border-softyellow/40 bg-softyellow/20 px-6 py-5 sm:px-8">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-softyellow font-heading text-xl font-bold text-navy">
                !
            </span>
            <div>
                <span class="inline-flex rounded-full bg-navy px-3 py-1 text-xs font-semibold text-white">
                    Contoh Soal
                </span>
                <h2 class="mt-2 font-heading text-xl font-bold text-navy sm:text-2xl">
                    <?php echo htmlspecialchars($contohSoalRotasi["judul"]); ?>
                </h2>
            </div>
        </div>

        <div class="space-y-6 p-6 sm:p-8">
            <!-- SOAL -->
            <div class="rounded-2xl border border-darktext/10 bg-warmwhite p-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                    Soal
                </p>
                <p class="mt-2 font-medium leading-8 text-darktext/90">
                    <?php echo htmlspecialchars($contohSoalRotasi["soal"], ENT_QUOTES, "UTF-8"); ?>
                </p>
            </div>

            <!-- DIKETAHUI & DITANYA -->
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl bg-lightblue/40 p-5">
                    <h3 class="font-heading font-bold text-navy">
                        Diketahui
                    </h3>
                    <ul class="mt-3 space-y-2 text-darktext/90">
                        <?php foreach ($contohSoalRotasi["diketahui"] as $item): ?>
                            <li class="flex gap-2 leading-7">
                                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-navy"></span>
                                <span><?php echo htmlspecialchars($item, ENT_QUOTES, "UTF-8"); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="rounded-2xl bg-lavender/40 p-5">
                    <h3 class="font-heading font-bold text-navy">
                        Ditanya
                    </h3>
                    <p class="mt-3 leading-7 text-darktext/90">
                        <?php echo htmlspecialchars($contohSoalRotasi["ditanya"], ENT_QUOTES, "UTF-8"); ?>
                    </p>
                </div>
            </div>

            <!-- RUMUS -->
            <div>
                <h3 class="font-heading font-bold text-navy">
                    Rumus
                </h3>
                <div class="mt-3 overflow-x-auto rounded-2xl bg-navy p-5 text-center text-lg font-semibold text-white shadow-md">
                    <?php echo htmlspecialchars($contohSoalRotasi["rumus"], ENT_QUOTES, "UTF-8"); ?>
                </div>
            </div>

            <!-- PENYELESAIAN -->
            <div>
                <h3 class="font-heading font-bold text-navy">
                    Penyelesaian
                </h3>
                <div class="mt-3 space-y-3">
                    <?php foreach ($contohSoalRotasi["penyelesaian"] as $i => $langkah): ?>
                        <div class="flex items-start gap-3">
                            <span class="mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-navy text-xs font-bold text-white">
                                <?php echo $i + 1; ?>
                            </span>
                            <div class="flex-1 overflow-x-auto rounded-xl bg-lightblue/30 px-4 py-3 text-navy">
                                <?php echo htmlspecialchars($langkah, ENT_QUOTES, "UTF-8"); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- JAWABAN -->
            <div class="flex items-start gap-3 rounded-2xl border border-green-200 bg-green-50 p-5">
                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-green-500 text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m5 12 4 4L19 6"/>
                    </svg>
                </span>
                <div>
                    <h3 class="font-heading font-bold text-green-800">
                        Jawaban
                    </h3>
                    <p class="mt-1 leading-8 text-green-900/90">
                        <?php echo htmlspecialchars($contohSoalRotasi["jawaban"], ENT_QUOTES, "UTF-8"); ?>
                    </p>
                </div>
            </div>
        </div>
    </section>

<?php endif; ?>

    <!-- SIMULASI -->
<?php if (!empty($submateri["simulasi"])): ?>

        <?php

        $simFile = "includes/simulasi-" .
            basename($submateri["simulasi"]) .
            ".php";

        if (file_exists($simFile)) {
            include $simFile;
        }

        ?>

    <?php endif; ?>

<!-- ==========================================
     VIDEO PEMBELAJARAN
========================================== -->
    <section class="mt-10 overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm p-6 sm:p-8">

        <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                Media Pembelajaran
            </span>

            <h2 class="mt-2 font-heading text-xl font-bold text-navy">
                Video Pembelajaran
            </h2>

            <p class="mt-2 text-sm leading-relaxed text-darktext/70">
    <?php echo $id === 5
        ? "Amati video berikut untuk mengenal contoh gerak rotasi yang sering dijumpai dalam kehidupan sehari-hari."
        : "Simak video berikut untuk membantu memahami konsep dinamika rotasi."; ?>
</p>
        </div>

        <?php if (!empty($submateri["video_pembelajaran"])): ?>

            <?php
            $urlVideo = trim($submateri["video_pembelajaran"]);

            if (
                strpos($urlVideo, "youtube.com") !== false ||
                strpos($urlVideo, "youtu.be") !== false
            ) {
                $videoId = "";

                if (strpos($urlVideo, "youtu.be") !== false) {
                    $videoId = trim(parse_url($urlVideo, PHP_URL_PATH), "/");
                } else {
                    parse_str(
                        parse_url($urlVideo, PHP_URL_QUERY) ?? "",
                        $parameterVideo
                    );

                    $videoId = $parameterVideo["v"] ?? "";
                }

                if (empty($videoId)) {
                    $pathVideo = trim(parse_url($urlVideo, PHP_URL_PATH), "/");
                    $bagianUrl = explode("/", $pathVideo);
                    $videoId = end($bagianUrl);
                }
            }
            ?>

            <div class="mt-5 <?php echo $id === 5 ? 'mx-auto max-w-3xl' : ''; ?> aspect-video overflow-hidden rounded-xl bg-darktext/5">
                <?php if (!empty($videoId) && (
                    strpos($urlVideo, "youtube.com") !== false ||
                    strpos($urlVideo, "youtu.be") !== false
                )): ?>

                    <iframe
                        src="https://www.youtube.com/embed/<?php echo htmlspecialchars($videoId); ?>"
                        class="h-full w-full"
                        title="Video Pembelajaran"
                        allowfullscreen
                    ></iframe>

                <?php else: ?>

                    <video controls class="h-full w-full">
                        <source src="<?php echo htmlspecialchars($urlVideo); ?>" type="video/mp4">
                        Browser kamu tidak mendukung pemutar video.
                    </video>

                <?php endif; ?>
            </div>

        <?php else: ?>

            <div class="mt-5 mx-auto <?php echo $id === 5 ? 'max-w-3xl' : ''; ?> flex aspect-video flex-col items-center justify-center rounded-xl border-2 border-dashed border-darktext/15 bg-warmwhite p-6 text-center">

                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-lavender text-2xl">
                    ▶
                </div>

                <p class="mt-4 font-semibold text-navy">
                    Video pembelajaran akan segera tersedia
                </p>

                <p class="mt-2 text-sm text-darktext/60">
                    Video penjelasan untuk submateri ini sedang dipersiapkan.
                </p>

            </div>

        <?php endif; ?>

        </section>
<?php if ($tampilkanPBL): ?>

    <!-- TAHAP 2: MENGORGANISASI PESERTA DIDIK -->
    <section class="mt-10 overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm">
        <div class="h-1.5 w-full" style="background-color:#8B5CF6;"></div>
        <div class="p-6 sm:p-8">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl font-heading text-lg font-bold text-white" style="background-color:#8B5CF6;">2</span>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                        Tahap 2 · Mengorganisasi Peserta Didik
                    </p>
                    <h2 class="mt-0.5 font-heading text-xl font-bold text-navy sm:text-2xl">
                        Bentuk Kelompok dan Pilih Misi!
                    </h2>
                </div>
            </div>

            <p class="mt-4 text-sm leading-relaxed text-darktext/70">
                Sekarang saatnya bekerja sama untuk menyelesaikan permasalahan dinamika rotasi.
                Bentuk kelompok yang terdiri dari beberapa orang, lalu pilih satu kasus untuk dianalisis bersama.
            </p>

            <div class="mt-5 rounded-2xl bg-lavender/40 p-5">
                <h3 class="font-semibold text-navy">
                    Petunjuk Kegiatan
                </h3>
                <ol class="mt-3 flex flex-col gap-2 text-sm leading-relaxed text-darktext/80">
                    <li class="flex gap-2"><span class="font-bold text-navy">1.</span> Bentuk kelompok sesuai arahan guru.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">2.</span> Pilih satu kasus yang tersedia untuk kelompokmu.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">3.</span> Diskusikan pembagian tugas setiap anggota.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">4.</span> Catat informasi awal yang diperlukan untuk menyelesaikan kasus.</li>
                </ol>
            </div>

            <h3 class="mt-7 font-heading font-bold text-navy">
                Pilih Misi Kelompok
            </h3>
            <p class="mt-1 text-sm text-darktext/60">
                Setiap kelompok memilih satu kasus yang berbeda. Klik kartu untuk memilih.
            </p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <?php
                $daftarMisi = [
                    [
                        "nomor" => 1,
                        "judul" => "Rahasia Gagang Pintu",
                        "kasus" => "Mengapa gagang pintu dipasang jauh dari engsel?",
                        "konsep" => "Momen Gaya"
                    ],
                    [
                        "nomor" => 2,
                        "judul" => "Dua Roda Berbeda",
                        "kasus" => "Mengapa roda dengan distribusi massa berbeda memiliki karakter putaran yang berbeda?",
                        "konsep" => "Momen Inersia"
                    ],
                    [
                        "nomor" => 3,
                        "judul" => "Putaran Sang Penari",
                        "kasus" => "Mengapa penari berputar lebih cepat saat merapatkan kedua tangannya?",
                        "konsep" => "Momentum Sudut"
                    ],
                    [
                        "nomor" => 4,
                        "judul" => "Energi pada Roda",
                        "kasus" => "Bagaimana energi dapat digunakan untuk membuat roda berputar?",
                        "konsep" => "Usaha dan Energi Rotasi"
                    ],
                    [
                        "nomor" => 5,
                        "judul" => "Gaya dan Putaran Roda",
                        "kasus" => "Bagaimana gaya memengaruhi percepatan putaran roda?",
                        "konsep" => "Hukum Newton Rotasi"
                    ],
                    [
                        "nomor" => 6,
                        "judul" => "Strategi Pesepeda",
                        "kasus" => "Mengapa pesepeda dapat mengayuh dengan lebih mudah pada kondisi gigi tertentu?",
                        "konsep" => "Penerapan Dinamika Rotasi"
                    ]
                ];

                foreach ($daftarMisi as $idx => $misi):
                    $warna = $warnaMisi[$idx];
                ?>
                    <label class="block cursor-pointer">
                        <input
                            type="radio"
                            name="nomor_misi"
                            value="<?php echo $misi["nomor"]; ?>"
                            class="peer sr-only"
                            <?php echo ($dataLKPD && (int) $dataLKPD["nomor_misi"] === (int) $misi["nomor"]) ? "checked" : ""; ?>
                        >
                        <div class="h-full rounded-2xl border-2 border-darktext/10 bg-white p-5 transition-all duration-200 hover:-translate-y-1 hover:shadow-md peer-checked:border-navy peer-checked:bg-lightblue/20 peer-checked:shadow-md"
                             style="border-top: 4px solid <?php echo $warna; ?>;">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-full px-3 py-1 text-xs font-bold text-white" style="background-color:<?php echo $warna; ?>;">
                                    Misi <?php echo $misi["nomor"]; ?>
                                </span>
                                <span class="text-right text-[11px] font-medium text-darktext/50">
                                    <?php echo htmlspecialchars($misi["konsep"]); ?>
                                </span>
                            </div>
                            <h4 class="mt-3 font-heading font-bold text-navy">
                                <?php echo htmlspecialchars($misi["judul"]); ?>
                            </h4>
                            <p class="mt-2 text-sm leading-relaxed text-darktext/75">
                                <?php echo htmlspecialchars($misi["kasus"]); ?>
                            </p>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="mt-6 rounded-2xl border-2 border-dashed border-darktext/20 p-5">
                <h3 class="font-semibold text-navy">
                    Pembagian Tugas Kelompok
                </h3>
                <p class="mt-2 text-sm leading-relaxed text-darktext/70">
                    Diskusikan pembagian tugas agar setiap anggota berkontribusi dalam penyelesaian misi.
                </p>
                <ul class="mt-3 grid gap-2 text-sm text-darktext/80 sm:grid-cols-2">
                    <li class="flex gap-2"><span class="font-bold text-navy">•</span> Koordinator: mengatur jalannya diskusi.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">•</span> Pencari informasi: mengumpulkan informasi yang dibutuhkan.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">•</span> Analis: membantu menghubungkan kasus dengan konsep fisika.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">•</span> Penyaji: menyampaikan hasil diskusi kelompok.</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- TAHAP 3: MEMBIMBING PENYELIDIKAN -->
    <section class="mt-10 overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm">
        <div class="h-1.5 w-full" style="background-color:#10B981;"></div>
        <div class="p-6 sm:p-8">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl font-heading text-lg font-bold text-white" style="background-color:#10B981;">3</span>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                        Tahap 3 · Membimbing Penyelidikan
                    </p>
                    <h2 class="mt-0.5 font-heading text-xl font-bold text-navy sm:text-2xl">
                        Saatnya Menyelidiki!
                    </h2>
                </div>
            </div>

            <p class="mt-4 text-sm leading-relaxed text-darktext/70">
                Setelah memilih misi, lakukan penyelidikan bersama kelompokmu untuk menemukan
                jawaban dari permasalahan yang diberikan.
            </p>

            <div class="mt-5 rounded-2xl bg-lightblue/40 p-5">
                <h3 class="font-semibold text-navy">
                    Langkah Penyelidikan
                </h3>
                <ol class="mt-3 flex flex-col gap-2 text-sm leading-relaxed text-darktext/80">
                    <li class="flex gap-2"><span class="font-bold text-navy">1.</span> Pelajari kembali materi dan sumber bacaan yang tersedia.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">2.</span> Temukan informasi yang berkaitan dengan kasus kelompokmu.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">3.</span> Hubungkan informasi tersebut dengan konsep dinamika rotasi.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">4.</span> Lakukan analisis dan perhitungan jika diperlukan.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">5.</span> Susun kesimpulan berdasarkan hasil diskusi kelompok.</li>
                </ol>
            </div>

            <div class="mt-5 flex flex-col gap-4 rounded-2xl bg-navy p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-heading font-semibold text-white">
                        Gunakan PhyBot sebagai Teman Diskusi
                    </h3>
                    <p class="mt-1 text-sm text-white/75">
                        Bertanyalah jika kesulitan memahami konsep atau rumus. Gunakan jawabannya sebagai petunjuk diskusi, bukan untuk langsung menyalin.
                    </p>
                </div>
                <a href="chat.php"
                   class="inline-flex shrink-0 items-center justify-center rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-navy transition hover:bg-lightblue">
                    Tanya PhyBot
                </a>
            </div>

            <form id="form-lkpd" method="POST" class="mt-6 <?php echo $dataLKPD ? '' : 'hidden'; ?> rounded-2xl border border-darktext/10 bg-warmwhite p-5 sm:p-6">
                <input
                    type="hidden"
                    name="nomor_misi"
                    id="nomor-misi-terpilih"
                    value="<?php echo $dataLKPD['nomor_misi'] ?? ''; ?>"
                >

                <h3 class="font-heading text-lg font-bold text-navy">
                    LKPD Penyelidikan Kelompok
                </h3>
                <p class="mt-1 text-sm text-darktext/70">
                    Isi LKPD berikut bersama anggota kelompokmu.
                </p>

                <div class="mt-5">
                    <label class="block text-sm font-semibold text-navy">
                        Nama Kelompok
                    </label>
                    <input
                        type="text"
                        id="nama-kelompok"
                        name="nama_kelompok"
                        value="<?php echo htmlspecialchars($dataLKPD['nama_kelompok'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                        placeholder="Contoh: Kelompok 1"
                    >
                </div>

                <div class="mt-5">
                    <label class="block text-sm font-semibold text-navy">
                        1. Identifikasi Masalah
                    </label>
                    <textarea
                        id="jawaban-identifikasi"
                        name="jawaban_identifikasi"
                        rows="3"
                        class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                        placeholder="Apa masalah utama dalam kasus yang dipilih?"
                    ><?php echo htmlspecialchars($dataLKPD['jawaban_identifikasi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div class="mt-5">
                    <label class="block text-sm font-semibold text-navy">
                        2. Konsep Fisika
                    </label>
                    <textarea
                        id="jawaban-konsep"
                        name="jawaban_konsep"
                        rows="3"
                        class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                        placeholder="Konsep dinamika rotasi apa yang berkaitan dengan kasus ini?"
                    ><?php echo htmlspecialchars($dataLKPD['jawaban_konsep'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div class="mt-5">
                    <label class="block text-sm font-semibold text-navy">
                        3. Hasil Analisis
                    </label>
                    <textarea
                        id="jawaban-analisis"
                        name="jawaban_analisis"
                        rows="5"
                        class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                        placeholder="Tuliskan hasil diskusi, penjelasan, dan perhitungan jika diperlukan."
                    ><?php echo htmlspecialchars($dataLKPD['jawaban_analisis'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div class="mt-5">
                    <label class="block text-sm font-semibold text-navy">
                        4. Kesimpulan
                    </label>
                    <textarea
                        id="jawaban-kesimpulan"
                        name="jawaban_kesimpulan"
                        rows="3"
                        class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                        placeholder="Apa kesimpulan kelompokmu untuk menyelesaikan kasus tersebut?"
                    ><?php echo htmlspecialchars($dataLKPD['jawaban_kesimpulan'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <button
                    type="submit"
                    id="btn-simpan-lkpd"
                    class="mt-6 inline-flex items-center gap-2 rounded-full bg-navy px-6 py-3 text-sm font-semibold text-white transition hover:bg-blue"
                >
                    Simpan Hasil Penyelidikan
                </button>
            </form>
        </div>
    </section>

    <!-- TAHAP 4: MENGEMBANGKAN DAN MENYAJIKAN HASIL -->
    <section class="mt-10 overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm">
        <div class="h-1.5 w-full" style="background-color:#F59E0B;"></div>
        <div class="p-6 sm:p-8">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl font-heading text-lg font-bold text-white" style="background-color:#F59E0B;">4</span>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                        Tahap 4 · Mengembangkan dan Menyajikan Hasil
                    </p>
                    <h2 class="mt-0.5 font-heading text-xl font-bold text-navy sm:text-2xl">
                        Saatnya Menyajikan Hasil!
                    </h2>
                </div>
            </div>

            <p class="mt-4 text-sm leading-relaxed text-darktext/70">
                Setelah menyelesaikan penyelidikan, susun hasil diskusi kelompokmu
                menjadi poster atau infografis. Pastikan hasil karya memuat penjelasan
                masalah, konsep dinamika rotasi yang digunakan, serta kesimpulan kelompok.
            </p>

            <div class="mt-5 rounded-2xl bg-softyellow/15 p-5">
                <h3 class="font-semibold text-navy">Panduan Membuat Hasil Karya</h3>
                <ol class="mt-3 flex flex-col gap-2 text-sm leading-relaxed text-darktext/80">
                    <li class="flex gap-2"><span class="font-bold text-navy">1.</span> Gunakan hasil penyelidikan pada Tahap 3.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">2.</span> Jelaskan permasalahan yang dibahas kelompok.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">3.</span> Hubungkan permasalahan dengan konsep dinamika rotasi.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">4.</span> Sertakan rumus atau perhitungan jika diperlukan.</li>
                    <li class="flex gap-2"><span class="font-bold text-navy">5.</span> Tuliskan kesimpulan dengan bahasa yang jelas.</li>
                </ol>
            </div>

            <div class="mt-5 rounded-2xl border border-darktext/10 bg-warmwhite p-5 sm:p-6">
                <h3 class="font-heading font-bold text-navy">
                    Kumpulkan Hasil Karya Kelompok
                </h3>
                <p class="mt-1 text-sm leading-relaxed text-darktext/70">
                    Unggah poster atau infografis kelompok dalam format PDF, JPG, atau PNG.
                </p>

                <form id="form-presentasi" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                    <div>
                        <label class="text-sm font-semibold text-darktext">
                            Judul Hasil Karya
                        </label>
                        <input
                            type="text"
                            name="judul_hasil"
                            value="<?php echo htmlspecialchars($dataPresentasi['judul_hasil'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                            required
                            maxlength="150"
                            class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                            placeholder="Masukkan judul poster atau infografis"
                        >
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-darktext">
                            Deskripsi Hasil Karya
                        </label>
                        <textarea
                            name="deskripsi"
                            rows="3"
                            class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                            placeholder="Tuliskan ringkasan hasil penyelidikan kelompok"
                        ><?php echo htmlspecialchars($dataPresentasi['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div>
                        <label class="text-sm font-semibold text-darktext">
                            File Poster atau Infografis
                        </label>
                        <input
                            type="file"
                            name="file_hasil"
                            accept=".pdf,.jpg,.jpeg,.png"
                            required
                            class="mt-2 block w-full rounded-xl border border-darktext/15 bg-white p-3 text-sm focus:border-navy focus:outline-none"
                        >
                        <?php if (!empty($dataPresentasi["file_hasil"])): ?>
                            <p class="mt-2 text-sm">
                                File tersimpan:
                                <a
                                    href="<?php echo htmlspecialchars($dataPresentasi["file_hasil"], ENT_QUOTES, 'UTF-8'); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="font-semibold text-blue underline"
                                >
                                    Lihat hasil karya
                                </a>
                            </p>
                        <?php endif; ?>
                        <p class="mt-2 text-xs text-darktext/50">
                            Format PDF, JPG, atau PNG. Ukuran maksimal 5 MB.
                        </p>
                    </div>

                    <button
                        type="submit"
                        name="simpan_presentasi"
                        value="1"
                        class="inline-flex items-center gap-2 rounded-full bg-navy px-6 py-3 text-sm font-semibold text-white transition hover:bg-blue"
                    >
                        Unggah Hasil Karya
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- TAHAP 5: MENGANALISIS DAN MENGEVALUASI -->
    <section class="mt-10 overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm">
        <div class="h-1.5 w-full" style="background-color:#EC4899;"></div>
        <div class="p-6 sm:p-8">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl font-heading text-lg font-bold text-white" style="background-color:#EC4899;">5</span>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                        Tahap 5 · Menganalisis dan Mengevaluasi
                    </p>
                    <h2 class="mt-0.5 font-heading text-xl font-bold text-navy sm:text-2xl">
                        Refleksi Pemecahan Masalah
                    </h2>
                </div>
            </div>

            <p class="mt-4 text-sm leading-relaxed text-darktext/70">
                Setelah menyelesaikan penyelidikan dan menyajikan hasil,
                sekarang saatnya mengevaluasi proses pemecahan masalah
                yang telah dilakukan kelompokmu.
            </p>

            <form method="POST" class="mt-6 space-y-4">
                <div class="rounded-2xl border border-darktext/10 bg-warmwhite p-5">
                    <label class="font-semibold text-darktext">
                        1. Apakah solusi yang dibuat kelompokmu sudah menjawab
                        permasalahan pada misi? Jelaskan alasanmu.
                    </label>
                    <textarea
                        name="evaluasi_solusi"
                        rows="3"
                        required
                        class="mt-3 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                        placeholder="Tuliskan hasil evaluasi solusi kelompok..."
                    ><?php echo htmlspecialchars($dataEvaluasi['evaluasi_solusi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div class="rounded-2xl border border-darktext/10 bg-warmwhite p-5">
                    <label class="font-semibold text-darktext">
                        2. Apakah konsep dinamika rotasi yang digunakan sudah
                        tepat untuk menjelaskan permasalahan? Jelaskan.
                    </label>
                    <textarea
                        name="evaluasi_konsep"
                        rows="3"
                        required
                        class="mt-3 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                        placeholder="Tuliskan evaluasi konsep yang digunakan..."
                    ><?php echo htmlspecialchars($dataEvaluasi['evaluasi_konsep'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div class="rounded-2xl border border-darktext/10 bg-warmwhite p-5">
                    <label class="font-semibold text-darktext">
                        3. Apa kesulitan yang dialami kelompok selama proses
                        penyelidikan dan bagaimana cara mengatasinya?
                    </label>
                    <textarea
                        name="kendala"
                        rows="3"
                        required
                        class="mt-3 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                        placeholder="Tuliskan kesulitan dan cara mengatasinya..."
                    ><?php echo htmlspecialchars($dataEvaluasi['kendala'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div class="rounded-2xl border border-darktext/10 bg-warmwhite p-5">
                    <label class="font-semibold text-darktext">
                        4. Apa hal penting yang kamu pelajari dari kegiatan
                        pemecahan masalah ini?
                    </label>
                    <textarea
                        name="refleksi"
                        rows="3"
                        required
                        class="mt-3 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3 focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                        placeholder="Tuliskan refleksi pembelajaranmu..."
                    ><?php echo htmlspecialchars($dataEvaluasi['refleksi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <button
                    type="submit"
                    name="simpan_evaluasi"
                    value="1"
                    class="inline-flex items-center gap-2 rounded-full bg-navy px-6 py-3 text-sm font-semibold text-warmwhite transition hover:bg-blue"
                >
                    Simpan Evaluasi
                </button>
            </form>
        </div>
    </section>
<?php endif; ?>

<!-- ==========================================
     MATERI PDF
========================================== -->

    <section class="mt-10 overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm p-6 sm:p-8">

        <h2 class="font-heading text-xl font-bold text-navy">
            Materi PDF
        </h2>

        <p class="mt-2 text-sm leading-relaxed text-darktext/70">
    <?php echo $id === 5
        ? "Baca materi berikut untuk mengenal konsep dasar dinamika rotasi sebelum mempelajari setiap submateri."
        : "Gunakan bahan bacaan berikut untuk mempelajari materi lebih lanjut."; ?>
</p>

        <?php if (!empty($submateri["materi_pdf"])): ?>

            <div class="mt-5 mx-auto <?php echo $id === 5 ? 'max-w-3xl' : ''; ?> overflow-hidden rounded-xl border border-darktext/10">

                <iframe
                    src="<?php echo htmlspecialchars($submateri["materi_pdf"]); ?>"
                    class="h-[500px] w-full"
                    title="Materi PDF"
                ></iframe>

            </div>

            <a
                href="<?php echo htmlspecialchars($submateri["materi_pdf"]); ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-4 inline-flex rounded-full bg-navy px-5 py-2.5 text-sm font-semibold text-warmwhite hover:bg-blue"
            >
                Buka PDF
            </a>

        <?php else: ?>

            <div class="mt-5 flex items-center gap-4 rounded-xl border border-dashed border-darktext/15 bg-warmwhite p-5">

                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-lavender text-2xl">
                    📄
                </div>

                <div>
                    <p class="font-semibold text-navy">
                        Modul PDF belum tersedia
                    </p>

                    <p class="mt-1 text-sm text-darktext/60">
                        Bahan bacaan untuk submateri ini akan segera ditambahkan.
                    </p>
                </div>

            </div>

        <?php endif; ?>

    </section>
    

<!-- ==========================================
     MEDIA LAMA
     TETAP DIPERTAHANKAN UNTUK VEKTOR
========================================== -->

<?php if (!empty($submateri["media"])): ?>

    <section class="mt-10 overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm p-6 sm:p-8">

        <h2 class="font-heading text-lg font-bold text-navy">
            Materi Visual
        </h2>

        <?php

        $ekstensi = strtolower(
            pathinfo(
                $submateri["media"],
                PATHINFO_EXTENSION
            )
        );

        ?>

        <?php if ($ekstensi === "pdf"): ?>

            <iframe
                src="<?php echo htmlspecialchars($submateri["media"]); ?>"
                class="mt-4 h-[480px] w-full rounded-xl border border-darktext/15"
                title="Materi visual PDF"
            ></iframe>

        <?php elseif ($ekstensi === "mp4"): ?>

            <video
                controls
                class="mt-4 w-full rounded-xl border border-darktext/15"
            >
                <source
                    src="<?php echo htmlspecialchars($submateri["media"]); ?>"
                    type="video/mp4"
                >

                Browser kamu tidak mendukung pemutar video.
            </video>

        <?php else: ?>

            <img
                src="<?php echo htmlspecialchars($submateri["media"]); ?>"
                alt="Materi visual"
                class="mt-4 w-full rounded-xl border border-darktext/15"
            >

        <?php endif; ?>

    </section>

<?php endif; ?>

    <!-- NAVIGASI SUBMATERI -->
    <div class="mt-12 flex flex-col gap-3 sm:flex-row sm:justify-between">
        <?php if ($prevSub): ?>
            <a
                href="submateri-detail.php?id=<?php echo $prevSub["id"]; ?>"
                class="group flex items-center gap-2 rounded-full border-2 border-darktext/15 bg-white px-6 py-3 text-sm font-semibold text-darktext transition hover:border-navy hover:text-navy"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="15"
                    height="15"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="transition-transform group-hover:-translate-x-0.5"
                >
                    <path d="M19 12H5"/>
                    <path d="m12 19-7-7 7-7"/>
                </svg>
                <span class="max-w-[240px] truncate">
                    <?php echo htmlspecialchars($prevSub["judul"]); ?>
                </span>
            </a>
        <?php else: ?>
            <span class="hidden sm:block"></span>
        <?php endif; ?>

        <?php if ($nextSub): ?>
            <a
                href="submateri-detail.php?id=<?php echo $nextSub["id"]; ?>"
                class="group flex items-center justify-end gap-2 rounded-full bg-navy px-6 py-3 text-sm font-semibold text-warmwhite transition hover:bg-blue"
            >
                <span class="max-w-[240px] truncate">
                    <?php echo htmlspecialchars($nextSub["judul"]); ?>
                </span>
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="15"
                    height="15"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="transition-transform group-hover:translate-x-0.5"
                >
                    <path d="M5 12h14"/>
                    <path d="m12 5 7 7-7 7"/>
                </svg>
            </a>
        <?php endif; ?>
    </div>

</main>

<?php else: ?>

<main class="mx-auto <?php echo $id === 5 ? 'max-w-5xl' : 'max-w-3xl'; ?> px-4 py-10 sm:px-6 lg:py-14">

    <!-- BREADCRUMB -->

    <nav class="text-sm text-darktext/60" aria-label="Breadcrumb">

        <a href="materi.php" class="hover:text-navy">
            Materi
        </a>

        <span class="mx-1">/</span>

        <a
            href="materi-detail.php?id=<?php echo $materiId; ?>"
            class="hover:text-navy"
        >
            <?php echo htmlspecialchars($submateri["materi_judul"]); ?>
        </a>

    </nav>


    <!-- JUDUL SUBMATERI -->

    <?php if ($id === 5 && $isRotasi): ?>
    <section class="mt-6 overflow-hidden rounded-3xl bg-navy p-7 text-white shadow-lg sm:p-10">
        <span class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white">
            PENGANTAR MATERI · KELAS <?php echo htmlspecialchars($submateri["kelas"]); ?>
        </span>

        <h1 class="mt-5 max-w-3xl font-heading text-3xl font-bold leading-tight sm:text-4xl">
            <?php echo htmlspecialchars($judul); ?>
        </h1>

        <p class="mt-4 max-w-2xl text-sm leading-7 text-white/85 sm:text-base">
            Kenali prinsip gerak rotasi melalui berbagai contoh yang dapat kamu temukan dalam kehidupan sehari-hari.
        </p>

        <div class="mt-6 flex flex-wrap gap-2">
            <span class="rounded-full bg-white/15 px-3 py-1.5 text-xs font-medium">Momen Gaya</span>
            <span class="rounded-full bg-white/15 px-3 py-1.5 text-xs font-medium">Momen Inersia</span>
            <span class="rounded-full bg-white/15 px-3 py-1.5 text-xs font-medium">Momentum Sudut</span>
            <span class="rounded-full bg-white/15 px-3 py-1.5 text-xs font-medium">Energi Rotasi</span>
            <span class="rounded-full bg-white/15 px-3 py-1.5 text-xs font-medium">Hukum Newton Rotasi</span>
        </div>
    </section>
<?php else: ?>
    <div class="mt-5">
        <span class="inline-flex rounded-full bg-lavender px-3 py-1 text-xs font-semibold text-navy">
            Kelas <?php echo htmlspecialchars($submateri["kelas"]); ?>
            ·
            <?php echo htmlspecialchars($submateri["materi_judul"]); ?>
        </span>

        <h1 class="mt-3 font-heading text-2xl font-bold text-navy sm:text-3xl">
            <?php echo htmlspecialchars($judul); ?>
        </h1>
    </div>
<?php endif; ?>


<?php if ($tampilkanPBL): ?>

    <!-- NAVIGASI TAHAP PBL -->

    <section class="mt-8 rounded-2xl border border-darktext/10 bg-white p-5 sm:p-6">

        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                    Alur Pembelajaran
                </p>

                <h2 class="mt-1 font-heading text-lg font-bold text-navy">
                    Problem Based Learning
                </h2>
            </div>

            <span class="rounded-full bg-lavender px-3 py-1 text-xs font-semibold text-navy">
                5 Tahap
            </span>
        </div>

        <div class="mt-5 grid grid-cols-5 gap-2">

            <?php foreach ($tahapPBL as $index => $tahap): ?>

                <div class="text-center">

                    <div class="mx-auto flex h-9 w-9 items-center justify-center rounded-full bg-lavender text-sm font-bold text-navy">
                        <?php echo $index + 1; ?>
                    </div>

                    <p class="mt-2 text-[10px] font-semibold leading-tight text-darktext/70 sm:text-xs">
                        <?php echo htmlspecialchars($tahap); ?>
                    </p>

                </div>

            <?php endforeach; ?>

        </div>

    </section>

<?php endif; ?>

    <!-- PERTANYAAN PEMANTIK -->

    
<!-- ==========================================
     ORIENTASI MASALAH PBL DAN PEMANTIK VEKTOR
========================================== -->

<?php if ($tampilkanPBL && $pemantikRotasi): ?>

    <section class="mt-8 overflow-hidden rounded-2xl border border-darktext/10 bg-white">

        <div class="bg-navy p-6 text-warmwhite sm:p-8">

            <span class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">
                Tahap 1 · Orientasi Masalah
            </span>

            <h2 class="mt-4 font-heading text-2xl font-bold">
                <?php echo htmlspecialchars($pemantikRotasi["judul"]); ?>
            </h2>

            <p class="mt-3 text-sm leading-relaxed text-white/80">
                Amati permasalahan berikut dan pikirkan bagaimana konsep dinamika rotasi dapat membantu menjelaskannya.
            </p>

        </div>

        <div class="p-6 sm:p-8">

            <div class="rounded-xl bg-lavender/50 p-5">

                <p class="text-sm font-semibold text-navy">
                    Situasi Permasalahan
                </p>

                <p class="mt-3 leading-relaxed text-darktext/90">
                    <?php echo htmlspecialchars($pemantikRotasi["cerita"]); ?>
                </p>

            </div>

            <div class="mt-5">

                <h3 class="font-heading font-bold text-navy">
                    Pertanyaan Pemantik
                </h3>

                <p class="mt-2 leading-relaxed text-darktext/90">
                    <?php echo htmlspecialchars($pemantikRotasi["pertanyaan"]); ?>
                </p>

            </div>

            <div class="mt-6">
    <form method="POST" id="form-jawaban-awal">
        <div id="area-jawab" class="<?php echo !empty($dataJawabanAwal) ? 'hidden' : ''; ?>">
            <label for="jawaban-siswa" class="block text-sm font-semibold text-darktext/80">
                Tuliskan pendapat awalmu:
            </label>

            <textarea
                id="jawaban-siswa"
                name="jawaban_awal"
                rows="4"
                required
                placeholder="Tuliskan jawabanmu berdasarkan pengamatan dan pemahaman awal..."
                class="mt-2 w-full rounded-xl border border-darktext/15 bg-warmwhite px-4 py-3 leading-relaxed text-darktext focus:border-navy focus:outline-none"
            ><?php echo htmlspecialchars($dataJawabanAwal['jawaban_awal'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>

            <p id="error-pemantik" class="mt-2 hidden text-sm font-semibold text-red-600">
                Silakan isi jawabanmu terlebih dahulu.
            </p>

            <button
                type="submit"
                name="simpan_jawaban_awal"
                value="1"
                class="mt-4 rounded-full bg-navy px-6 py-2.5 text-sm font-semibold text-warmwhite transition-colors hover:bg-blue"
            >
                <?php echo !empty($dataJawabanAwal) ? 'Perbarui Jawaban' : 'Simpan Jawaban'; ?>
            </button>
        </div>
    </form>
</div>

<div id="hasil-jawaban" class="mt-5 <?php echo !empty($dataJawabanAwal) ? '' : 'hidden'; ?> rounded-xl border border-darktext/10 bg-lavender/40 p-4">
    <p class="text-sm font-semibold text-navy">Jawaban awalmu:</p>

    <p id="isi-jawaban" class="mt-2 whitespace-pre-line leading-relaxed text-darktext/90"><?php echo htmlspecialchars($dataJawabanAwal['jawaban_awal'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>

    <p class="mt-3 text-xs italic text-darktext/60">
        Simpan pemikiran awalmu dan bandingkan kembali setelah mempelajari materi.
    </p>

    <?php if (!empty($dataJawabanAwal)): ?>
        <button type="button" id="btn-edit-jawaban-awal" class="mt-3 text-sm font-semibold text-navy underline">
            Ubah Jawaban
        </button>
    <?php endif; ?>
</div>

        </div>

    </section>

<?php elseif (!$isRotasi && $adaPemantik): ?>

    <!-- PERTANYAAN PEMANTIK VEKTOR -->

    <section
        id="card-pemantik"
        class="mt-8 rounded-2xl border border-darktext/10 bg-white p-6 sm:p-8"
    >

        <h2 class="font-heading text-lg font-bold text-navy">
            Pertanyaan Pemantik
        </h2>

        <p class="mt-3 leading-relaxed text-darktext/90">
            <?php echo htmlspecialchars($pertanyaanPemantik); ?>
        </p>

        <div id="area-jawab">

            <label for="jawaban-siswa" class="mt-5 block text-sm font-semibold text-darktext/80">
                Tulis jawabanmu berdasarkan pemahaman awalmu:
            </label>

            <textarea
                id="jawaban-siswa"
                rows="5"
                placeholder="Tulis jawabanmu di sini..."
                class="mt-2 w-full rounded-xl border border-darktext/15 bg-warmwhite px-4 py-3 leading-relaxed text-darktext focus:border-navy focus:outline-none"
            ></textarea>

            <p id="error-pemantik" class="mt-2 hidden text-sm font-semibold text-red-600">
                Silakan isi jawabanmu terlebih dahulu sebelum mengirim.
            </p>

            <button
                type="button"
                id="btn-kirim-jawaban"
                class="mt-4 rounded-full bg-navy px-6 py-2.5 text-sm font-semibold text-warmwhite transition-colors hover:bg-blue"
            >
                Kirim Jawaban
            </button>

        </div>

        <div id="hasil-jawaban" class="mt-5 hidden rounded-xl border border-darktext/10 bg-lavender/40 p-4">

            <p class="text-sm font-semibold text-navy">
                Jawabanmu:
            </p>

            <p id="isi-jawaban" class="mt-2 whitespace-pre-line leading-relaxed text-darktext/90"></p>

            <p class="mt-3 text-xs italic text-darktext/60">
                Ini adalah pemahaman awalmu. Sekarang bandingkan dengan pembahasan materi di bawah ini!
            </p>

        </div>

    </section>

<?php endif; ?>

    
<!-- ==========================================
     PEMBAHASAN MATERI
========================================== -->

<article
    id="pembahasan-materi"
    class="mt-8 overflow-hidden rounded-2xl border border-darktext/10 bg-white"
    <?php if ($adaPemantik && empty($dataJawabanAwal)): ?>
    style="display:none;"
<?php endif; ?>
>

    <!-- HEADER MATERI -->

    <div class="border-b border-darktext/10 bg-lavender/40 p-6 sm:p-8">

        <?php if ($isRotasi): ?>

            <span class="inline-flex rounded-full bg-navy px-3 py-1 text-xs font-semibold text-white">
                Materi Pembelajaran
            </span>

            <h2 class="mt-4 font-heading text-2xl font-bold text-navy">
                Mari Pelajari Konsepnya!
            </h2>

            <p class="mt-2 text-sm leading-relaxed text-darktext/70">
    <?php echo $id === 5
        ? "Pelajari pengantar dinamika rotasi dan kenali konsep-konsep dasar yang digunakan untuk menjelaskan berbagai peristiwa berputar dalam kehidupan sehari-hari."
        : "Pelajari penjelasan berikut untuk memahami permasalahan yang telah kamu amati sebelumnya."; ?>
</p>

        <?php else: ?>

            <h2 class="font-heading text-xl font-bold text-navy">
                Pembahasan Materi
            </h2>

            <p class="mt-2 text-sm leading-relaxed text-darktext/70">
                Pelajari materi berikut dengan saksama.
            </p>

        <?php endif; ?>

    </div>


    <!-- KONTEN MATERI -->

    <div class="p-6 sm:p-8">

        <!-- FITUR SUARA -->

        <div class="flex flex-wrap items-center justify-between gap-3">

            <div>
                <h3 class="font-heading font-bold text-navy">
                    Isi Pembelajaran
                </h3>

                <p class="mt-1 text-xs text-darktext/60">
                    Kamu dapat mendengarkan materi melalui fitur suara.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">

                <button
                    type="button"
                    id="btn-baca"
                    class="rounded-full bg-navy px-5 py-2.5 text-sm font-semibold text-warmwhite transition-colors hover:bg-blue"
                >
                    🔊 Dengarkan
                </button>
                <button
                    type="button"
                    id="btn-stop"
                    class="rounded-full border border-darktext/20 px-5 py-2.5 text-sm font-semibold text-darktext transition-colors hover:border-navy hover:text-navy"
                >
                    ⏹ Stop
                </button>

            </div>

        </div>


        <!-- PEMBATAS -->

        <div class="my-6 border-t border-darktext/10"></div>


        <!-- ISI MATERI -->

        <div id="isi-materi-suara">

            <?php if (!empty($submateri["isi"])): ?>

                <div class="space-y-5 text-[15px] leading-8 text-darktext/90">

                    <?php

                    $isiMateri = trim($submateri["isi"]);

                    $blokMateri = preg_split(
                        "/\n\s*\n/",
                        $isiMateri
                    );

                    foreach ($blokMateri as $blok):

                        $blok = trim($blok);

                        if ($blok === "") {
                            continue;
                        }

                        if (
                            str_starts_with($blok, '\[') &&
                            str_ends_with($blok, '\]')
                        ) {

                            echo '<div class="my-5 overflow-x-auto rounded-xl bg-lavender/30 p-4 text-center">';
                            
                            echo htmlspecialchars(
                                $blok,
                                ENT_QUOTES,
                                "UTF-8"
                            );

                            echo '</div>';

                        } else {

                            echo '<p class="leading-8">' .
                                nl2br(htmlspecialchars($blok, ENT_QUOTES, "UTF-8")) .
                                '</p>';

                        }

                    endforeach;

                    ?>

                </div>

            <?php else: ?>

                <div class="rounded-xl bg-lavender/30 p-5 text-center">

                    <p class="font-semibold text-navy">
                        Materi belum tersedia
                    </p>

                    <p class="mt-2 text-sm text-darktext/70">
                        Materi pembelajaran untuk bagian ini akan segera ditambahkan.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</article>

<?php if ($isRotasi && $contohSoalRotasi): ?>

<section class="mt-8 overflow-hidden rounded-2xl border border-darktext/10 bg-white">

    <!-- HEADER CONTOH SOAL -->
    <div class="border-b border-darktext/10 bg-lavender/40 p-6 sm:p-8">

        <span class="inline-flex rounded-full bg-navy px-3 py-1 text-xs font-semibold text-white">
            Contoh Soal
        </span>

        <h2 class="mt-4 font-heading text-2xl font-bold text-navy">
            <?php echo htmlspecialchars($contohSoalRotasi["judul"]); ?>
        </h2>

        <p class="mt-2 text-sm text-darktext/70">
            Perhatikan contoh soal dan langkah penyelesaiannya berikut.
        </p>

    </div>

    <!-- ISI CONTOH SOAL -->
    <div class="space-y-6 p-6 sm:p-8">

        <!-- SOAL -->
        <div>
            <h3 class="font-heading font-bold text-navy">
                Soal
            </h3>

            <p class="mt-2 leading-8 text-darktext/90">
                <?php echo htmlspecialchars($contohSoalRotasi["soal"], ENT_QUOTES, "UTF-8"); ?>
            </p>
        </div>

        <div class="border-t border-darktext/10"></div>

        <!-- DIKETAHUI -->
        <div>
            <h3 class="font-heading font-bold text-navy">
                Diketahui
            </h3>

            <ul class="mt-3 space-y-2 text-darktext/90">
                <?php foreach ($contohSoalRotasi["diketahui"] as $item): ?>
                    <li class="leading-8">
                        <?php echo htmlspecialchars($item, ENT_QUOTES, "UTF-8"); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- DITANYA -->
        <div>
            <h3 class="font-heading font-bold text-navy">
                Ditanya
            </h3>

            <p class="mt-2 leading-8 text-darktext/90">
                <?php echo htmlspecialchars($contohSoalRotasi["ditanya"], ENT_QUOTES, "UTF-8"); ?>
            </p>
        </div>

        <!-- RUMUS -->
        <div>
            <h3 class="font-heading font-bold text-navy">
                Rumus
            </h3>

            <div class="mt-3 overflow-x-auto rounded-xl bg-lavender/30 p-5 text-center text-navy">
                <?php echo htmlspecialchars($contohSoalRotasi["rumus"], ENT_QUOTES, "UTF-8"); ?>
            </div>
        </div>

        <!-- PENYELESAIAN -->
        <div>
            <h3 class="font-heading font-bold text-navy">
                Penyelesaian
            </h3>

            <div class="mt-3 space-y-3">
                <?php foreach ($contohSoalRotasi["penyelesaian"] as $langkah): ?>
                    <div class="overflow-x-auto rounded-xl bg-lavender/30 p-4 text-center text-navy">
                        <?php echo htmlspecialchars($langkah, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- JAWABAN -->
        <div class="rounded-xl border border-navy/15 bg-lavender/20 p-5">
            <h3 class="font-heading font-bold text-navy">
                Jawaban
            </h3>

            <p class="mt-2 leading-8 text-darktext/90">
                <?php echo htmlspecialchars($contohSoalRotasi["jawaban"], ENT_QUOTES, "UTF-8"); ?>
            </p>
        </div>

    </div>

</section>

<?php endif; ?>

    <!-- SIMULASI -->

    <?php if (!empty($submateri["simulasi"])): ?>

        <?php

        $simFile = "includes/simulasi-" .
            basename($submateri["simulasi"]) .
            ".php";

        if (file_exists($simFile)) {
            include $simFile;
        }

        ?>

    <?php endif; ?>


    

<!-- ==========================================
     VIDEO PEMBELAJARAN
========================================== -->

<?php if ($isRotasi): ?>

    <section class="mt-8 rounded-2xl border border-darktext/10 bg-white p-6 sm:p-8">

        <div>
            <span class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                Media Pembelajaran
            </span>

            <h2 class="mt-2 font-heading text-xl font-bold text-navy">
                Video Pembelajaran
            </h2>

            <p class="mt-2 text-sm leading-relaxed text-darktext/70">
    <?php echo $id === 5
        ? "Amati video berikut untuk mengenal contoh gerak rotasi yang sering dijumpai dalam kehidupan sehari-hari."
        : "Simak video berikut untuk membantu memahami konsep dinamika rotasi."; ?>
</p>
        </div>

        <?php if (!empty($submateri["video_pembelajaran"])): ?>

            <?php
            $urlVideo = trim($submateri["video_pembelajaran"]);

            if (
                strpos($urlVideo, "youtube.com") !== false ||
                strpos($urlVideo, "youtu.be") !== false
            ) {
                $videoId = "";

                if (strpos($urlVideo, "youtu.be") !== false) {
                    $videoId = trim(parse_url($urlVideo, PHP_URL_PATH), "/");
                } else {
                    parse_str(
                        parse_url($urlVideo, PHP_URL_QUERY) ?? "",
                        $parameterVideo
                    );

                    $videoId = $parameterVideo["v"] ?? "";
                }

                if (empty($videoId)) {
                    $pathVideo = trim(parse_url($urlVideo, PHP_URL_PATH), "/");
                    $bagianUrl = explode("/", $pathVideo);
                    $videoId = end($bagianUrl);
                }
            }
            ?>

            <div class="mt-5 <?php echo $id === 5 ? 'mx-auto max-w-3xl' : ''; ?> aspect-video overflow-hidden rounded-xl bg-darktext/5">
                <?php if (!empty($videoId) && (
                    strpos($urlVideo, "youtube.com") !== false ||
                    strpos($urlVideo, "youtu.be") !== false
                )): ?>

                    <iframe
                        src="https://www.youtube.com/embed/<?php echo htmlspecialchars($videoId); ?>"
                        class="h-full w-full"
                        title="Video Pembelajaran"
                        allowfullscreen
                    ></iframe>

                <?php else: ?>

                    <video controls class="h-full w-full">
                        <source src="<?php echo htmlspecialchars($urlVideo); ?>" type="video/mp4">
                        Browser kamu tidak mendukung pemutar video.
                    </video>

                <?php endif; ?>
            </div>

        <?php else: ?>

            <div class="mt-5 mx-auto <?php echo $id === 5 ? 'max-w-3xl' : ''; ?> flex aspect-video flex-col items-center justify-center rounded-xl border-2 border-dashed border-darktext/15 bg-warmwhite p-6 text-center">

                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-lavender text-2xl">
                    ▶
                </div>

                <p class="mt-4 font-semibold text-navy">
                    Video pembelajaran akan segera tersedia
                </p>

                <p class="mt-2 text-sm text-darktext/60">
                    Video penjelasan untuk submateri ini sedang dipersiapkan.
                </p>

            </div>

        <?php endif; ?>

        </section>

<?php if ($tampilkanPBL): ?>

    <!-- TAHAP 2: MENGORGANISASI PESERTA DIDIK -->

    <section class="mt-8 rounded-2xl border border-darktext/10 bg-white p-6 sm:p-8">

        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-lavender font-bold text-navy">
                2
            </span>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                    Tahap 2 · Problem Based Learning
                </p>

                <h2 class="mt-1 font-heading text-xl font-bold text-navy">
                    Bentuk Kelompok dan Pilih Misi!
                </h2>
            </div>
        </div>

        <p class="mt-5 leading-relaxed text-darktext/80">
            Sekarang saatnya bekerja sama untuk menyelesaikan permasalahan dinamika rotasi.
            Bentuk kelompok yang terdiri dari beberapa orang, kemudian pilih satu kasus untuk dianalisis bersama.
        </p>

        <div class="mt-6 rounded-xl bg-lavender/40 p-5">
            <h3 class="font-semibold text-navy">
                Petunjuk Kegiatan
            </h3>

            <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-relaxed text-darktext/80">
                <li>Bentuk kelompok sesuai arahan guru.</li>
                <li>Pilih satu kasus yang tersedia untuk kelompokmu.</li>
                <li>Diskusikan pembagian tugas setiap anggota.</li>
                <li>Catat informasi awal yang diperlukan untuk menyelesaikan kasus.</li>
            </ol>
        </div>

        <h3 class="mt-7 font-heading font-bold text-navy">
            Pilih Misi Kelompok
        </h3>

        <p class="mt-2 text-sm text-darktext/60">
            Setiap kelompok memilih satu kasus yang berbeda.
        </p>

        <div class="mt-4 grid gap-3 sm:grid-cols-2">

            <?php
            $daftarMisi = [
                [
                    "nomor" => 1,
                    "judul" => "Rahasia Gagang Pintu",
                    "kasus" => "Mengapa gagang pintu dipasang jauh dari engsel?",
                    "konsep" => "Momen Gaya"
                ],
                [
                    "nomor" => 2,
                    "judul" => "Dua Roda Berbeda",
                    "kasus" => "Mengapa roda dengan distribusi massa berbeda memiliki karakter putaran yang berbeda?",
                    "konsep" => "Momen Inersia"
                ],
                [
                    "nomor" => 3,
                    "judul" => "Putaran Sang Penari",
                    "kasus" => "Mengapa penari berputar lebih cepat saat merapatkan kedua tangannya?",
                    "konsep" => "Momentum Sudut"
                ],
                [
                    "nomor" => 4,
                    "judul" => "Energi pada Roda",
                    "kasus" => "Bagaimana energi dapat digunakan untuk membuat roda berputar?",
                    "konsep" => "Usaha dan Energi Rotasi"
                ],
                [
                    "nomor" => 5,
                    "judul" => "Gaya dan Putaran Roda",
                    "kasus" => "Bagaimana gaya memengaruhi percepatan putaran roda?",
                    "konsep" => "Hukum Newton Rotasi"
                ],
                [
                    "nomor" => 6,
                    "judul" => "Strategi Pesepeda",
                    "kasus" => "Mengapa pesepeda dapat mengayuh dengan lebih mudah pada kondisi gigi tertentu?",
                    "konsep" => "Penerapan Dinamika Rotasi"
                ]
            ];

            foreach ($daftarMisi as $misi):
            ?>

                <label class="block cursor-pointer rounded-xl border border-darktext/10 p-4 transition-colors hover:border-navy/40 hover:bg-lavender/20">

    <input
    type="radio"
    name="nomor_misi"
    value="<?php echo $misi["nomor"]; ?>"
    class="mb-3 accent-navy"
    <?php echo ($dataLKPD && (int) $dataLKPD["nomor_misi"] === (int) $misi["nomor"]) ? "checked" : ""; ?>
>

                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-full bg-lavender px-3 py-1 text-xs font-bold text-navy">
                            Misi <?php echo $misi["nomor"]; ?>
                        </span>

                        <span class="text-xs text-darktext/50">
                            <?php echo htmlspecialchars($misi["konsep"]); ?>
                        </span>
                    </div>

                    <h4 class="mt-3 font-heading font-bold text-navy">
                        <?php echo htmlspecialchars($misi["judul"]); ?>
                    </h4>

                    <p class="mt-2 text-sm leading-relaxed text-darktext/75">
                        <?php echo htmlspecialchars($misi["kasus"]); ?>
                    </p>

                </label>

            <?php endforeach; ?>

        </div>

        <div class="mt-6 rounded-xl border border-dashed border-darktext/20 p-5">

            <h3 class="font-semibold text-navy">
                Pembagian Tugas Kelompok
            </h3>

            <p class="mt-2 text-sm leading-relaxed text-darktext/70">
                Diskusikan pembagian tugas agar setiap anggota berkontribusi dalam penyelesaian misi.
            </p>

            <ul class="mt-3 space-y-2 text-sm text-darktext/80">
                <li>• Koordinator: mengatur jalannya diskusi.</li>
                <li>• Pencari informasi: mengumpulkan informasi yang dibutuhkan.</li>
                <li>• Analis: membantu menghubungkan kasus dengan konsep fisika.</li>
                <li>• Penyaji: menyampaikan hasil diskusi kelompok.</li>
            </ul>

        </div>

    </section>

<?php endif; ?>

<?php if ($tampilkanPBL): ?>

    <!-- TAHAP 3: MEMBIMBING PENYELIDIKAN -->

    <section class="mt-8 rounded-2xl border border-darktext/10 bg-white p-6 sm:p-8">

        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-lavender font-bold text-navy">
                3
            </span>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                    Tahap 3 · Problem Based Learning
                </p>

                <h2 class="mt-1 font-heading text-xl font-bold text-navy">
                    Saatnya Menyelidiki!
                </h2>
            </div>
        </div>

        <p class="mt-5 leading-relaxed text-darktext/80">
            Setelah memilih misi, lakukan penyelidikan bersama kelompokmu untuk menemukan
            jawaban dari permasalahan yang diberikan.
        </p>

        <div class="mt-5 rounded-xl bg-lavender/40 p-5">
            <h3 class="font-semibold text-navy">
                Langkah Penyelidikan
            </h3>

            <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-relaxed text-darktext/80">
                <li>Pelajari kembali materi dan sumber bacaan yang tersedia.</li>
                <li>Temukan informasi yang berkaitan dengan kasus kelompokmu.</li>
                <li>Hubungkan informasi tersebut dengan konsep dinamika rotasi.</li>
                <li>Lakukan analisis dan perhitungan jika diperlukan.</li>
                <li>Susun kesimpulan berdasarkan hasil diskusi kelompok.</li>
            </ol>
        </div>

        <div class="mt-5 rounded-xl border border-navy/15 p-5">
            <h3 class="font-semibold text-navy">
                Gunakan PhyBot sebagai Teman Diskusi
            </h3>

            <p class="mt-2 text-sm leading-relaxed text-darktext/70">
                Kamu dapat bertanya kepada PhyBot jika mengalami kesulitan memahami
                konsep atau rumus. Gunakan jawabannya sebagai petunjuk untuk berdiskusi,
                bukan untuk langsung menyalin jawaban.
            </p>

            <a
                href="chat.php"
                class="mt-4 inline-flex rounded-full bg-navy px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue"
            >
                Tanya PhyBot
            </a>
        </div>

        <form id="form-lkpd" method="POST" class="mt-6 <?php echo $dataLKPD ? '' : 'hidden'; ?> rounded-xl border border-navy/20 bg-lavender/20 p-5">

    <input
    type="hidden"
    name="nomor_misi"
    id="nomor-misi-terpilih"
    value="<?php echo $dataLKPD['nomor_misi'] ?? ''; ?>"
>

    <h3 class="font-heading text-lg font-bold text-navy">
        LKPD Penyelidikan Kelompok
    </h3>

    <p class="mt-2 text-sm text-darktext/70">
        Isi LKPD berikut bersama anggota kelompokmu.
    </p>

    <div class="mt-5">
        <label class="block text-sm font-semibold text-navy">
            Nama Kelompok
        </label>
        <input
            type="text"
            id="nama-kelompok"
             name="nama_kelompok"
             value="<?php echo htmlspecialchars($dataLKPD['nama_kelompok'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
            class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3"
            placeholder="Contoh: Kelompok 1"
        >
    </div>

    <div class="mt-5">
        <label class="block text-sm font-semibold text-navy">
            1. Identifikasi Masalah
        </label>
        <textarea
    id="jawaban-identifikasi"
    name="jawaban_identifikasi"
    rows="3"
    class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3"
    placeholder="Apa masalah utama dalam kasus yang dipilih?"
><?php echo htmlspecialchars($dataLKPD['jawaban_identifikasi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="mt-5">
        <label class="block text-sm font-semibold text-navy">
            2. Konsep Fisika
        </label>
        <textarea id="jawaban-konsep" rows="3"
    name="jawaban_konsep"
    class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3"
    placeholder="Konsep dinamika rotasi apa yang berkaitan dengan kasus ini?"><?php echo htmlspecialchars($dataLKPD['jawaban_konsep'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="mt-5">
        <label class="block text-sm font-semibold text-navy">
            3. Hasil Analisis
        </label>
        <textarea id="jawaban-analisis" rows="5"
    name="jawaban_analisis"
    class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3"
    placeholder="Tuliskan hasil diskusi, penjelasan, dan perhitungan jika diperlukan."><?php echo htmlspecialchars($dataLKPD['jawaban_analisis'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <div class="mt-5">
        <label class="block text-sm font-semibold text-navy">
            4. Kesimpulan
        </label>
        <textarea id="jawaban-kesimpulan" rows="3"
    name="jawaban_kesimpulan"
    class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3"
    placeholder="Apa kesimpulan kelompokmu untuk menyelesaikan kasus tersebut?"><?php echo htmlspecialchars($dataLKPD['jawaban_kesimpulan'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
    </div>

    <button
        type="submit"
        id="btn-simpan-lkpd"
        class="mt-5 rounded-full bg-navy px-6 py-3 text-sm font-semibold text-white hover:bg-blue"
    >
        Simpan Hasil Penyelidikan
    </button>

</form>

    </section>

<?php endif; ?>

<?php if ($tampilkanPBL): ?>

    <!-- TAHAP 4: MENGEMBANGKAN DAN MENYAJIKAN HASIL -->

    <section class="mt-8 rounded-2xl border border-darktext/10 bg-white p-6 sm:p-8">

        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-lavender font-bold text-navy">
                4
            </span>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-darktext/50">
                    Tahap 4 · Problem Based Learning
                </p>

                <h2 class="mt-1 font-heading text-xl font-bold text-navy">
                    Saatnya Menyajikan Hasil!
                </h2>
            </div>
        </div>

        <p class="mt-5 leading-relaxed text-darktext/80">
            Setelah menyelesaikan penyelidikan, susun hasil diskusi kelompokmu
            menjadi poster atau infografis. Pastikan hasil karya memuat penjelasan
            masalah, konsep dinamika rotasi yang digunakan, serta kesimpulan kelompok.
        </p>

        <div class="mt-5 rounded-xl bg-lavender/40 p-5">
            <h3 class="font-semibold text-navy">Panduan Membuat Hasil Karya</h3>

            <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm leading-relaxed text-darktext/80">
                <li>Gunakan hasil penyelidikan pada Tahap 3.</li>
                <li>Jelaskan permasalahan yang dibahas kelompok.</li>
                <li>Hubungkan permasalahan dengan konsep dinamika rotasi.</li>
                <li>Sertakan rumus atau perhitungan jika diperlukan.</li>
                <li>Tuliskan kesimpulan dengan bahasa yang jelas.</li>
            </ol>
        </div>

        <div class="mt-5 rounded-xl border border-navy/15 p-5">
            <h3 class="font-semibold text-navy">Kumpulkan Hasil Karya Kelompok</h3>

            <p class="mt-2 text-sm leading-relaxed text-darktext/70">
                Unggah poster atau infografis kelompok dalam format PDF, JPG, atau PNG.
            </p>

            <form id="form-presentasi" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">

                <div>
                    <label class="text-sm font-semibold text-darktext">
                        Judul Hasil Karya
                    </label>
                    <input
                        type="text"
                        name="judul_hasil"
                        value="<?php echo htmlspecialchars($dataPresentasi['judul_hasil'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        required
                        maxlength="150"
                        class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3"
                        placeholder="Masukkan judul poster atau infografis"
                    >
                </div>

                <div>
                    <label class="text-sm font-semibold text-darktext">
                        Deskripsi Hasil Karya
                    </label>
                    <textarea
    name="deskripsi"
    rows="3"
    class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3"
    placeholder="Tuliskan ringkasan hasil penyelidikan kelompok"
><?php echo htmlspecialchars($dataPresentasi['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div>
                    <label class="text-sm font-semibold text-darktext">
                        File Poster atau Infografis
                    </label>
                    <input
                        type="file"
                        name="file_hasil"
                        accept=".pdf,.jpg,.jpeg,.png"
                        required
                        class="mt-2 block w-full rounded-xl border border-darktext/15 bg-white p-3 text-sm"
                    >
                    <?php if (!empty($dataPresentasi["file_hasil"])): ?>
    <p class="mt-2 text-sm">
        File tersimpan:
        <a
            href="<?php echo htmlspecialchars($dataPresentasi["file_hasil"], ENT_QUOTES, 'UTF-8'); ?>"
            target="_blank"
            rel="noopener noreferrer"
            class="text-blue underline"
        >
            Lihat hasil karya
        </a>
    </p>
<?php endif; ?>
                    <p class="mt-2 text-xs text-darktext/50">
                        Format PDF, JPG, atau PNG.
                    </p>
                </div>

                <button
                    type="submit"
                    name="simpan_presentasi"
                    value="1"
                    class="rounded-full bg-navy px-6 py-3 text-sm font-semibold text-white hover:bg-blue"
                >
                    Unggah Hasil Karya
                </button>

            </form>
        </div>

    </section>

<?php endif; ?>

<?php if ($tampilkanPBL): ?>
    <section class="mt-8 rounded-2xl border border-darktext/10 bg-white p-6">
        <div class="mb-5">
            <span class="text-sm font-semibold text-primary">
                TAHAP 5
            </span>
            <h2 class="mt-2 text-xl font-bold text-darktext">
                Menganalisis dan Mengevaluasi
            </h2>
            <p class="mt-2 text-darktext/70">
                Setelah menyelesaikan penyelidikan dan menyajikan hasil,
                sekarang saatnya mengevaluasi proses pemecahan masalah
                yang telah dilakukan kelompokmu.
            </p>
        </div>

        <form method="POST" class="space-y-5">
            <div>
                <label class="font-semibold text-darktext">
                    1. Apakah solusi yang dibuat kelompokmu sudah menjawab
                    permasalahan pada misi? Jelaskan alasanmu.
                </label>
                <textarea
                    name="evaluasi_solusi"
                    rows="3"
                    required
                    class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3"
                    placeholder="Tuliskan hasil evaluasi solusi kelompok..."
                ><?php echo htmlspecialchars($dataEvaluasi['evaluasi_solusi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <div>
                <label class="font-semibold text-darktext">
                    2. Apakah konsep dinamika rotasi yang digunakan sudah
                    tepat untuk menjelaskan permasalahan? Jelaskan.
                </label>
                <textarea
                    name="evaluasi_konsep"
                    rows="3"
                    required
                    class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3"
                    placeholder="Tuliskan evaluasi konsep yang digunakan..."
                ><?php echo htmlspecialchars($dataEvaluasi['evaluasi_konsep'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <div>
                <label class="font-semibold text-darktext">
                    3. Apa kesulitan yang dialami kelompok selama proses
                    penyelidikan dan bagaimana cara mengatasinya?
                </label>
                <textarea
                    name="kendala"
                    rows="3"
                    required
                    class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3"
                    placeholder="Tuliskan kesulitan dan cara mengatasinya..."
                ><?php echo htmlspecialchars($dataEvaluasi['kendala'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <div>
                <label class="font-semibold text-darktext">
                    4. Apa hal penting yang kamu pelajari dari kegiatan
                    pemecahan masalah ini?
                </label>
                <textarea
                    name="refleksi"
                    rows="3"
                    required
                    class="mt-2 w-full rounded-xl border border-darktext/15 bg-white px-4 py-3"
                    placeholder="Tuliskan refleksi pembelajaranmu..."
                ><?php echo htmlspecialchars($dataEvaluasi['refleksi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <button
                type="submit"
                name="simpan_evaluasi"
                value="1"
                class="rounded-full bg-navy px-6 py-3 text-sm font-semibold text-warmwhite hover:bg-blue"
            >
                Simpan Evaluasi
            </button>
        </form>
    </section>
<?php endif; ?>

    <!-- ==========================================
         MATERI PDF
    ========================================== -->

    <section class="mt-6 rounded-2xl border border-darktext/10 bg-white p-6 sm:p-8">

        <h2 class="font-heading text-xl font-bold text-navy">
            Materi PDF
        </h2>

        <p class="mt-2 text-sm leading-relaxed text-darktext/70">
    <?php echo $id === 5
        ? "Baca materi berikut untuk mengenal konsep dasar dinamika rotasi sebelum mempelajari setiap submateri."
        : "Gunakan bahan bacaan berikut untuk mempelajari materi lebih lanjut."; ?>
</p>

        <?php if (!empty($submateri["materi_pdf"])): ?>

            <div class="mt-5 mx-auto <?php echo $id === 5 ? 'max-w-3xl' : ''; ?> overflow-hidden rounded-xl border border-darktext/10">

                <iframe
                    src="<?php echo htmlspecialchars($submateri["materi_pdf"]); ?>"
                    class="h-[500px] w-full"
                    title="Materi PDF"
                ></iframe>

            </div>

            <a
                href="<?php echo htmlspecialchars($submateri["materi_pdf"]); ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-4 inline-flex rounded-full bg-navy px-5 py-2.5 text-sm font-semibold text-warmwhite hover:bg-blue"
            >
                Buka PDF
            </a>

        <?php else: ?>

            <div class="mt-5 flex items-center gap-4 rounded-xl border border-dashed border-darktext/15 bg-warmwhite p-5">

                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-lavender text-2xl">
                    📄
                </div>

                <div>
                    <p class="font-semibold text-navy">
                        Modul PDF belum tersedia
                    </p>

                    <p class="mt-1 text-sm text-darktext/60">
                        Bahan bacaan untuk submateri ini akan segera ditambahkan.
                    </p>
                </div>

            </div>

        <?php endif; ?>

    </section>

<?php else: ?>

    <!-- MEDIA LAMA UNTUK VEKTOR -->

    <?php if (!empty($submateri["video_pembelajaran"])): ?>

        <section class="mt-8 rounded-2xl border border-darktext/10 bg-white p-6 sm:p-8">
            <h2 class="font-heading text-lg font-bold text-navy">
                Video Pembelajaran
            </h2>

            <video controls class="mt-4 w-full rounded-xl">
                <source src="<?php echo htmlspecialchars($submateri["video_pembelajaran"]); ?>" type="video/mp4">
                Browser kamu tidak mendukung pemutar video.
            </video>
        </section>

    <?php endif; ?>

    <?php if (!empty($submateri["materi_pdf"])): ?>

        <section class="mt-8 rounded-2xl border border-darktext/10 bg-white p-6 sm:p-8">
            <h2 class="font-heading text-lg font-bold text-navy">
                Materi PDF
            </h2>

            <iframe
                src="<?php echo htmlspecialchars($submateri["materi_pdf"]); ?>"
                class="mt-4 h-[500px] w-full rounded-xl"
                title="Materi PDF"
            ></iframe>
        </section>

    <?php endif; ?>

<?php endif; ?>

<!-- ==========================================
     MEDIA LAMA
     TETAP DIPERTAHANKAN UNTUK VEKTOR
========================================== -->

<?php if (!empty($submateri["media"])): ?>

    <section class="mt-8 rounded-2xl border border-darktext/10 bg-white p-6 sm:p-8">

        <h2 class="font-heading text-lg font-bold text-navy">
            Materi Visual
        </h2>

        <?php

        $ekstensi = strtolower(
            pathinfo(
                $submateri["media"],
                PATHINFO_EXTENSION
            )
        );

        ?>

        <?php if ($ekstensi === "pdf"): ?>

            <iframe
                src="<?php echo htmlspecialchars($submateri["media"]); ?>"
                class="mt-4 h-[480px] w-full rounded-xl border border-darktext/15"
                title="Materi visual PDF"
            ></iframe>

        <?php elseif ($ekstensi === "mp4"): ?>

            <video
                controls
                class="mt-4 w-full rounded-xl border border-darktext/15"
            >
                <source
                    src="<?php echo htmlspecialchars($submateri["media"]); ?>"
                    type="video/mp4"
                >

                Browser kamu tidak mendukung pemutar video.
            </video>

        <?php else: ?>

            <img
                src="<?php echo htmlspecialchars($submateri["media"]); ?>"
                alt="Materi visual"
                class="mt-4 w-full rounded-xl border border-darktext/15"
            >

        <?php endif; ?>

    </section>

<?php endif; ?>

    <!-- NAVIGASI SUBMATERI -->

    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-between">

        <?php if ($prevSub): ?>

            <a
                href="submateri-detail.php?id=<?php echo $prevSub["id"]; ?>"
                class="group flex items-center gap-2 rounded-full border-2 border-darktext/15 px-5 py-2.5 text-sm font-semibold text-darktext transition-colors hover:border-navy hover:text-navy"
            >

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="15"
                    height="15"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="transition-transform group-hover:-translate-x-0.5"
                >
                    <path d="M19 12H5"/>
                    <path d="m12 19-7-7 7-7"/>
                </svg>

                <span class="max-w-[200px] truncate">
                    <?php echo htmlspecialchars($prevSub["judul"]); ?>
                </span>

            </a>

        <?php else: ?>

            <span class="invisible"></span>

        <?php endif; ?>


        <?php if ($nextSub): ?>

            <a
                href="submateri-detail.php?id=<?php echo $nextSub["id"]; ?>"
                class="group flex items-center justify-end gap-2 rounded-full bg-navy px-5 py-2.5 text-sm font-semibold text-warmwhite transition-colors hover:bg-blue"
            >

                <span class="max-w-[200px] truncate">
                    <?php echo htmlspecialchars($nextSub["judul"]); ?>
                </span>

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="15"
                    height="15"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="transition-transform group-hover:translate-x-0.5"
                >
                    <path d="M5 12h14"/>
                    <path d="m12 5 7 7-7 7"/>
                </svg>

            </a>

        <?php endif; ?>

    </div>

</main>

<?php endif; ?>



<?php require_once "includes/footer.php"; ?>


<!-- ==========================================
     JAVASCRIPT
========================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {

    // ======================================
    // PILIH MISI PBL
    // ======================================

    var pilihanMisi = document.querySelectorAll('input[name="nomor_misi"]');
    var formLKPD = document.getElementById("form-lkpd");

    pilihanMisi.forEach(function(radio) {

        radio.addEventListener("change", function() {

            var nomorMisiTerpilih = document.getElementById("nomor-misi-terpilih");
            
            if (formLKPD) {
                nomorMisiTerpilih.value = radio.value;
                formLKPD.classList.remove("hidden");

                formLKPD.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }

        });

    });

    // ======================================
    // PERTANYAAN PEMANTIK
    // ======================================

    var btn = document.getElementById("btn-kirim-jawaban");
    var textarea = document.getElementById("jawaban-siswa");
    var errorMsg = document.getElementById("error-pemantik");
    var hasil = document.getElementById("hasil-jawaban");
    var isiJawaban = document.getElementById("isi-jawaban");
    var areaJawab = document.getElementById("area-jawab");
    var pembahasan = document.getElementById("pembahasan-materi");


    function kirimJawaban() {

        if (!textarea) return;

        var jawaban = textarea.value.trim();

        if (jawaban === "") {

            errorMsg.classList.remove("hidden");
            textarea.focus();

            return;
        }

        errorMsg.classList.add("hidden");

        isiJawaban.textContent = jawaban;

        hasil.classList.remove("hidden");

        areaJawab.classList.add("hidden");

        pembahasan.style.display = "block";

        pembahasan.scrollIntoView({
            behavior: "smooth",
            block: "start"
        });

    }


    if (btn) {

        btn.addEventListener("click", kirimJawaban);

        textarea.addEventListener("keydown", function(event) {

            if (event.key === "Enter" && !event.shiftKey) {

                event.preventDefault();

                kirimJawaban();

            }

        });

    }

// ======================================
// UBAH JAWABAN AWAL DINAMIKA ROTASI
// ======================================

var btnEditJawabanAwal = document.getElementById("btn-edit-jawaban-awal");

if (btnEditJawabanAwal) {

    btnEditJawabanAwal.addEventListener("click", function() {

        areaJawab.classList.remove("hidden");
        hasil.classList.add("hidden");

        textarea.focus();

    });

}

    // ======================================
    // TOMBOL YA / TIDAK PADA PEMBUKA MATERI
    // ======================================

    var tombolGerbang = document.querySelectorAll("[data-gerbang]");
    var lanjutanMateri = document.getElementById("lanjutan-materi");

    tombolGerbang.forEach(function(tombol) {

        tombol.addEventListener("click", function() {

            if (!lanjutanMateri) return;

            lanjutanMateri.classList.remove("hidden");

            tombolGerbang.forEach(function(t) {
                t.disabled = true;
                t.classList.add("opacity-50", "cursor-default");
            });

            tombol.classList.remove("opacity-50");
            tombol.classList.add("bg-navy", "text-white");

        });

    });

    // ======================================
    // FITUR SUARA
    // MEMBACA PEMBAHASAN YANG TAMPIL
    // ======================================

    var btnBaca = document.getElementById("btn-baca");
    var btnStop = document.getElementById("btn-stop");
    var areaMateriSuara = document.getElementById("isi-materi-suara");

    var daftarUcapan = [];
    var indeksUcapan = 0;


    // Ambil teks langsung dari area pembahasan.
    function ambilTeksMateri() {

        if (!areaMateriSuara) return "";

        var salinan = areaMateriSuara.cloneNode(true);

        // Paragraf yang masih tersembunyi di balik tombol Ya/Tidak
        // tidak ikut dibacakan.
        var lanjutanTersembunyi = salinan.querySelector("#lanjutan-materi.hidden");

        if (lanjutanTersembunyi) {
            lanjutanTersembunyi.remove();
        }

        // Mengambil label rumus MathJax jika tersedia.
        salinan.querySelectorAll("mjx-container").forEach(function(rumus) {

            var labelRumus = rumus.getAttribute("aria-label");

            var teksRumus = labelRumus || rumus.textContent || "";

            rumus.replaceWith(
                document.createTextNode(
                    ". Rumus: " + teksRumus + ". "
                )
            );

        });

        // Hilangkan elemen yang tidak perlu dibacakan.
        salinan.querySelectorAll(
            "button, script, style, noscript, .mjx-assistive-mml"
        ).forEach(function(elemen) {

            elemen.remove();

        });

        return (salinan.textContent || "")
            .replace(/\s+/g, " ")
            .replace(/\s+([,.!?;:])/g, "$1")
            .trim();

    }


    // Membagi teks agar pembacaan tidak terlalu panjang.
    function bagiTeks(teks, batas) {

        var kalimat = teks.match(/[^.!?]+[.!?]+|[^.!?]+$/g) || [];

        var hasil = [];
        var sementara = "";

        kalimat.forEach(function(item) {

            item = item.trim();

            if (!item) return;

            if ((sementara + " " + item).trim().length > batas) {

                if (sementara.trim()) {
                    hasil.push(sementara.trim());
                }

                sementara = item;

            } else {

                sementara += (sementara ? " " : "") + item;

            }

        });

        if (sementara.trim()) {
            hasil.push(sementara.trim());
        }

        return hasil;

    }


    // Membaca teks secara berurutan.
    function bacaBagianBerikutnya() {

        if (indeksUcapan >= daftarUcapan.length) {

            btnBaca.textContent = "🔊 Dengarkan Materi";

            return;
        }

        var suara = new SpeechSynthesisUtterance(
            daftarUcapan[indeksUcapan]
        );

        suara.lang = "id-ID";
        suara.rate = 0.9;
        suara.pitch = 1;

        var suaraTersedia = window.speechSynthesis.getVoices();

        var suaraIndonesia = suaraTersedia.find(function(item) {

            return item.lang &&
                item.lang.toLowerCase().startsWith("id");

        });

        if (suaraIndonesia) {
            suara.voice = suaraIndonesia;
        }

        suara.onend = function() {

            indeksUcapan++;

            bacaBagianBerikutnya();

        };

        suara.onerror = function(event) {

            if (
                event.error !== "canceled" &&
                event.error !== "interrupted"
            ) {

                btnBaca.textContent = "🔊 Dengarkan Materi";

                console.error(
                    "Kesalahan fitur suara:",
                    event.error
                );

            }

        };

        window.speechSynthesis.speak(suara);

    }


    // Tombol mulai membaca.
    if (btnBaca) {

        btnBaca.addEventListener("click", function() {

            if (!("speechSynthesis" in window)) {

                alert("Browser kamu tidak mendukung fitur suara.");

                return;
            }

            var teksMateri = ambilTeksMateri();

            if (!teksMateri) {

                alert("Pembahasan materi belum tersedia untuk dibacakan.");

                return;
            }

            window.speechSynthesis.cancel();

            daftarUcapan = bagiTeks(teksMateri, 180);

            indeksUcapan = 0;

            btnBaca.textContent = "🔊 Sedang Membacakan...";

            bacaBagianBerikutnya();

        });

    }


    // Tombol menghentikan suara.
    if (btnStop) {

        btnStop.addEventListener("click", function() {

            if ("speechSynthesis" in window) {
                window.speechSynthesis.cancel();
            }

            daftarUcapan = [];
            indeksUcapan = 0;

            if (btnBaca) {
                btnBaca.textContent = "🔊 Dengarkan Materi";
            }

        });

    }

});

</script>


<noscript>

    <style>
        #pembahasan-materi {
            display: block !important;
        }
    </style>

</noscript>