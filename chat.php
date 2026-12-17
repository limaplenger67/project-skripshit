<?php
$pageTitle = "PhyBot - Asisten Belajar AI";

require_once "config/database.php";
require_once "includes/auth.php";

requireLogin();

// ==========================================
// TENTUKAN MATERI / KONTEKS
// ==========================================

$materiId = isset($_GET["materi_id"]) && is_numeric($_GET["materi_id"])
    ? (int) $_GET["materi_id"]
    : 0;

$materiJudul = "Fisika Umum";
$materiKelas = "SMA";

if ($materiId > 0) {
    $stmtMateri = mysqli_prepare(
        $conn,
        "SELECT judul, kelas
         FROM materi
         WHERE id = ? AND status_publikasi = 'publik'
         LIMIT 1"
    );

    if ($stmtMateri) {
        mysqli_stmt_bind_param($stmtMateri, "i", $materiId);
        mysqli_stmt_execute($stmtMateri);
        $dataMateri = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMateri));
        mysqli_stmt_close($stmtMateri);

        if ($dataMateri) {
            $materiJudul = trim($dataMateri["judul"]);
            $materiKelas = trim((string) $dataMateri["kelas"]);
        } else {
            $materiId = 0;
        }
    }
}

$sessionHistoryKey = "riwayat_phybot_materi_" .
    ($materiId > 0 ? $materiId : "umum");

// ==========================================
// HANDLE RESET RIWAYAT
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["reset_riwayat"])) {
    unset($_SESSION[$sessionHistoryKey]);
    $redirect = "chat.php" . ($materiId > 0 ? "?materi_id=" . $materiId : "");
    header("Location: " . $redirect);
    exit;
}

// ==========================================
// AMBIL RIWAYAT DARI SESSION
// ==========================================

$riwayatSession = $_SESSION[$sessionHistoryKey] ?? [];
$riwayatTampil = [];

if (is_array($riwayatSession)) {
    foreach ($riwayatSession as $item) {
        $role = $item["role"] ?? "";
        $teks = $item["parts"][0]["text"] ?? "";

        if (($role === "user" || $role === "model") && trim((string) $teks) !== "") {
            $riwayatTampil[] = [
                "pengirim" => ($role === "user") ? "user" : "bot",
                "teks" => (string) $teks,
            ];
        }
    }
}

// Nama siswa untuk sapaan
$namaSiswa = $siswaNama ?? ($_SESSION["nama"] ?? $_SESSION["username"] ?? "Siswa");

// Contoh pertanyaan sesuai materi
if (stripos($materiJudul, "rotasi") !== false) {
    $contohPertanyaan = [
        "Apa itu momen gaya?",
        "Bagaimana cara menghitung momen inersia?",
        "Jelaskan hukum kekekalan momentum sudut"
    ];
} elseif (stripos($materiJudul, "vektor") !== false) {
    $contohPertanyaan = [
        "Apa itu vektor?",
        "Bagaimana mencari komponen vektor?",
        "Jelaskan penjumlahan vektor"
    ];
} else {
    $contohPertanyaan = [
        "Apa itu momen gaya?",
        "Bagaimana cara menguraikan vektor?",
        "Jelaskan hubungan usaha dan energi kinetik"
    ];
}

require_once "includes/head.php";
?>

<body class="min-h-screen bg-warmwhite font-body text-darktext">

<?php require_once "includes/navbar.php"; ?>

<main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:py-10">

    <!-- HEADER PHYBOT -->
    <section class="overflow-hidden rounded-3xl border border-darktext/10 bg-white shadow-sm">

        <div class="border-b border-darktext/10 bg-navy px-6 py-6 sm:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-white/20 bg-white/15 text-2xl backdrop-blur-sm">
                        🤖
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="font-heading text-xl font-bold text-white sm:text-2xl">
                                PhyBot
                            </h1>

                            <span class="inline-flex items-center gap-1.5 rounded-full border border-green-400/30 bg-green-400/15 px-2.5 py-0.5 text-xs font-semibold text-green-200">
                                <span class="h-1.5 w-1.5 rounded-full bg-green-400"></span>
                                Online
                            </span>
                        </div>

                        <p class="mt-1 text-sm text-white/75">
                            Asisten Belajar Fisika PhyZone · Konteks:
                            <strong class="font-semibold text-softyellow">
                                <?= htmlspecialchars($materiJudul, ENT_QUOTES, "UTF-8") ?>
                            </strong>
                        </p>
                    </div>
                </div>

                <?php if (!empty($riwayatTampil)): ?>
                    <form method="POST" class="shrink-0">
                        <button
                            type="submit"
                            name="reset_riwayat"
                            value="1"
                            onclick="return confirm('Mulai percakapan baru? Riwayat chat pada materi ini akan dihapus.')"
                            class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-xs font-semibold text-white transition hover:bg-white/20"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                <path d="M3 3v5h5"/>
                            </svg>
                            Mulai Baru
                        </button>
                    </form>
                <?php endif; ?>

            </div>
        </div>

        <!-- RUANG CHAT -->
        <div
            id="chat-box"
            class="h-[440px] space-y-5 overflow-y-auto bg-warmwhite/40 p-4 sm:p-6 md:h-[520px]"
        >

            <!-- PESAN PEMBUKA -->
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-lavender text-base shadow-sm">
                    🤖
                </div>

                <div class="max-w-[85%]">
                    <p class="mb-1 text-xs font-semibold text-darktext/45">
                        PhyBot
                    </p>

                    <div class="chat-pesan rounded-2xl rounded-tl-sm border border-blue-100/80 bg-lightblue/60 px-4 py-3 text-sm text-darktext">
                        Halo, <strong><?= htmlspecialchars($namaSiswa, ENT_QUOTES, "UTF-8") ?></strong>! 👋
                        <br><br>
                        Aku PhyBot, teman belajarmu di PhyZone. Tanyakan konsep, rumus, atau langkah penyelesaian soal Fisika.
                        <?php if ($materiId > 0): ?>
                            <br><br>
                            Saat ini kita fokus membahas <strong><?= htmlspecialchars($materiJudul, ENT_QUOTES, "UTF-8") ?></strong>.
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- RIWAYAT DARI SESSION (diisi via JS) -->
            <div id="riwayat-container" class="space-y-5"></div>

        </div>

        <!-- INDIKATOR MENGETIK -->
        <div id="typing-indicator" class="hidden border-t border-darktext/5 bg-white px-5 py-3">
            <div class="flex items-center gap-3">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-lavender text-sm">
                    🤖
                </div>
                <div class="flex items-center gap-1.5 rounded-full bg-lightblue/60 px-4 py-2 text-xs font-medium text-navy">
                    <span>PhyBot sedang berpikir</span>
                    <span class="inline-flex gap-0.5">
                        <span class="h-1 w-1 animate-bounce rounded-full bg-navy [animation-delay:-0.3s]"></span>
                        <span class="h-1 w-1 animate-bounce rounded-full bg-navy [animation-delay:-0.15s]"></span>
                        <span class="h-1 w-1 animate-bounce rounded-full bg-navy"></span>
                    </span>
                </div>
            </div>
        </div>

        <!-- CONTOH PERTANYAAN -->
        <div class="border-t border-darktext/10 bg-white px-4 pb-3 pt-4 sm:px-6">
            <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-darktext/45">
                Contoh Pertanyaan
            </p>

            <div class="flex gap-2 overflow-x-auto pb-1">
                <?php foreach ($contohPertanyaan as $contoh): ?>
                    <button
                        type="button"
                        class="contoh-pertanyaan shrink-0 rounded-full border border-darktext/15 bg-warmwhite px-3.5 py-1.5 text-xs font-medium text-navy transition hover:border-navy hover:bg-lightblue/50"
                    >
                        <?= htmlspecialchars($contoh, ENT_QUOTES, "UTF-8") ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- FORM PESAN -->
        <div class="border-t border-darktext/10 bg-white p-4 sm:p-5">

            <form id="form-chat" class="flex items-end gap-2 sm:gap-3">

                <input type="hidden" name="materi_id" id="materi-id" value="<?= (int) $materiId ?>">

                <textarea
                    id="pesan"
                    name="pesan"
                    rows="1"
                    maxlength="1500"
                    placeholder="Tulis pertanyaanmu tentang <?= htmlspecialchars($materiJudul, ENT_QUOTES, "UTF-8") ?>..."
                    class="min-h-[48px] max-h-32 flex-1 resize-none rounded-xl border border-darktext/15 bg-warmwhite px-4 py-3 text-sm leading-relaxed text-darktext focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/10"
                    required
                ></textarea>

                <button
                    type="submit"
                    id="btn-kirim"
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-navy text-warmwhite transition hover:bg-blue disabled:opacity-50"
                    title="Kirim pesan"
                >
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
                        <path d="m22 2-7 20-4-9-9-4Z"/>
                        <path d="M22 2 11 13"/>
                    </svg>
                </button>

            </form>

            <p class="mt-3 text-center text-xs text-darktext/45">
                PhyBot dapat melakukan kesalahan. Periksa kembali informasi penting.
            </p>

        </div>

    </section>

</main>

<style>
    .chat-pesan mjx-container svg {
    display: inline !important;
    vertical-align: middle !important;
}

#chat-box {
    scroll-behavior: smooth;
}

#pesan {
    line-height: 1.5;
}

.chat-pesan {
    white-space: normal;
    overflow-wrap: anywhere;
    line-height: 1.75;
    word-break: normal;
}

.chat-pesan h1,
.chat-pesan h2,
.chat-pesan h3 {
    color: #173A70;
    font-weight: 700;
    line-height: 1.4;
    margin-top: 1rem;
    margin-bottom: 0.5rem;
}

.chat-pesan h1 { font-size: 1.15rem; }
.chat-pesan h2 { font-size: 1.05rem; }
.chat-pesan h3 { font-size: 1rem; }

.chat-pesan p {
    margin-bottom: 0.65rem;
}

.chat-pesan p:last-child {
    margin-bottom: 0;
}

.chat-pesan strong {
    color: #173A70;
    font-weight: 700;
}

.chat-pesan ul,
.chat-pesan ol {
    margin: 0.5rem 0 0.8rem 1.4rem;
    padding-left: 0.5rem;
}

.chat-pesan ul { list-style-type: disc; }
.chat-pesan ol { list-style-type: decimal; }

.chat-pesan li {
    margin-bottom: 0.35rem;
    padding-left: 0.2rem;
}

.chat-pesan hr {
    border: 0;
    border-top: 1px solid #dbe3ef;
    margin: 1rem 0;
}

.chat-pesan .rumus-display {
    display: block;
    max-width: 100%;
    overflow-x: auto;
    margin: 0.8rem 0;
    padding: 0.3rem 0;
    text-align: center;
}

.chat-pesan .rumus-inline {
    display: inline;
}

.chat-pesan mjx-container {
    max-width: 100%;
}

.chat-pesan mjx-container[display="true"] {
    overflow-x: auto;
    overflow-y: hidden;
    padding: 0.3rem 0;
}

.chat-pesan pre {
    overflow-x: auto;
    padding: 0.8rem;
    margin: 0.6rem 0;
    border-radius: 0.6rem;
    background: #f1f5f9;
}

.chat-pesan code {
    overflow-wrap: anywhere;
    border-radius: 0.25rem;
    background: #f1f5f9;
    padding: 0.1rem 0.25rem;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.2.6/dist/purify.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const form = document.getElementById("form-chat");
    const input = document.getElementById("pesan");
    const chatBox = document.getElementById("chat-box");
    const riwayatContainer = document.getElementById("riwayat-container");
    const btnKirim = document.getElementById("btn-kirim");
    const typing = document.getElementById("typing-indicator");
    const materiIdInput = document.getElementById("materi-id");

    let sedangMengirim = false;

    // Riwayat awal dari PHP
    const riwayatAwal = <?= json_encode($riwayatTampil, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    // Menunggu MathJax siap
    async function tungguMathJax() {
        let percobaan = 0;

        while ((!window.MathJax || !window.MathJax.typesetPromise) && percobaan < 50) {
            await new Promise(resolve => setTimeout(resolve, 100));
            percobaan++;
        }

        if (window.MathJax && window.MathJax.startup) {
            try {
                await window.MathJax.startup.promise;
            } catch (error) {
                console.error("MathJax gagal dimuat:", error);
            }
        }
    }

    function escapeHTML(teks) {
        return String(teks).replace(/[&<>"']/g, function (karakter) {
            const daftarKarakter = {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            };
            return daftarKarakter[karakter];
        });
    }

    async function isiJawabanBot(bubble, teks) {
        const daftarRumus = [];

        const teksTanpaRumus = String(teks).replace(
            /\\\[([\s\S]*?)\\\]|\\\(([\s\S]*?)\\\)/g,
            function (cocok, rumusBlok, rumusInline) {
                const indeks = daftarRumus.length;
                daftarRumus.push({
                    blok: rumusBlok !== undefined,
                    isi: rumusBlok !== undefined ? rumusBlok.trim() : rumusInline.trim()
                });
                return "PHYZONEFORMULA" + indeks + "END";
            }
        );

        let html;

        if (window.marked) {
            html = window.marked.parse(teksTanpaRumus, {
                gfm: true,
                breaks: true
            });
        } else {
            html = escapeHTML(teksTanpaRumus).replace(/\n/g, "<br>");
        }

        daftarRumus.forEach(function (rumus, indeks) {
            const kelas = rumus.blok ? "rumus-display" : "rumus-inline";
            const delimiter = rumus.blok
                ? "\\[" + escapeHTML(rumus.isi) + "\\]"
                : "\\(" + escapeHTML(rumus.isi) + "\\)";

            const pengganti =
                '<span class="' + kelas + '">' + delimiter + '</span>';

            html = html.replace("PHYZONEFORMULA" + indeks + "END", pengganti);
        });

        if (window.DOMPurify) {
            html = window.DOMPurify.sanitize(html, {
                USE_PROFILES: { html: true }
            });
        }

        bubble.innerHTML = html;

        await tungguMathJax();

        if (window.MathJax && window.MathJax.typesetPromise) {
            try {
                await window.MathJax.typesetPromise([bubble]);
            } catch (error) {
                console.error("Gagal merender rumus:", error);
            }
        }
    }

    function tambahPesan(teks, pengirim) {
        const wrapper = document.createElement("div");
        wrapper.className = "flex items-start gap-3";

        if (pengirim === "user") {
            wrapper.classList.add("justify-end");
        }

        const avatar = document.createElement("div");
        avatar.className =
            "flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-base shadow-sm " +
            (pengirim === "user" ? "bg-softyellow/80" : "bg-lavender");
        avatar.textContent = (pengirim === "user" ? "👤" : "🤖");

        const kolom = document.createElement("div");
        kolom.className = "max-w-[85%] min-w-0";

        const nama = document.createElement("p");
        nama.className = "mb-1 text-xs font-semibold text-darktext/45";
        nama.textContent = (pengirim === "user" ? "Kamu" : "PhyBot");

        const bubble = document.createElement("div");
        bubble.className =
            "chat-pesan rounded-2xl px-4 py-3 text-sm " +
            (pengirim === "user"
                ? "bg-navy text-warmwhite rounded-tr-sm"
                : "border border-blue-100/80 bg-lightblue/60 text-darktext rounded-tl-sm");

        if (pengirim === "user") {
            bubble.textContent = teks;
        } else {
            isiJawabanBot(bubble, teks);
        }

        kolom.appendChild(nama);
        kolom.appendChild(bubble);

        if (pengirim === "user") {
            wrapper.appendChild(kolom);
            wrapper.appendChild(avatar);
        } else {
            wrapper.appendChild(avatar);
            wrapper.appendChild(kolom);
        }

        if (riwayatContainer && pengirim !== "pembuka") {
            riwayatContainer.appendChild(wrapper);
        } else {
            chatBox.appendChild(wrapper);
        }

        chatBox.scrollTop = chatBox.scrollHeight;
    }

    async function kirimPesan(teks) {
        if (sedangMengirim || !teks.trim()) {
            return;
        }

        sedangMengirim = true;

        tambahPesan(teks, "user");

        input.value = "";
        input.style.height = "48px";

        btnKirim.disabled = true;
        typing.classList.remove("hidden");
        chatBox.scrollTop = chatBox.scrollHeight;

        const formData = new FormData();
        formData.append("pesan", teks);
        formData.append("materi_id", materiIdInput ? materiIdInput.value : "0");

        try {
            const response = await fetch("proses_chat.php", {
                method: "POST",
                body: formData
            });

            const rawText = await response.text();
            let data;

            try {
                data = JSON.parse(rawText);
            } catch (parseError) {
                console.error("Respons mentah proses_chat.php:", rawText);
                throw new Error(
                    "Server mengembalikan respons tidak valid (bukan JSON). " +
                    "Buka Console (F12) untuk melihat detail error dari PHP."
                );
            }

            if (!response.ok || !data.success) {
                throw new Error(data.message || "Terjadi kesalahan saat mengirim pesan.");
            }

            tambahPesan(data.jawaban, "bot");

        } catch (error) {
            tambahPesan(
                "Maaf, terjadi kendala saat menghubungi PhyBot.\n\n" +
                error.message +
                "\n\nSilakan coba lagi.",
                "bot"
            );
        } finally {
            sedangMengirim = false;
            btnKirim.disabled = false;
            typing.classList.add("hidden");
            input.focus();
        }
    }

    // Muat riwayat awal jika ada
    if (Array.isArray(riwayatAwal) && riwayatAwal.length > 0) {
        riwayatAwal.forEach(function (item) {
            if (item && typeof item.teks === "string" && item.teks.trim() !== "") {
                tambahPesan(item.teks, item.pengirim === "user" ? "user" : "bot");
            }
        });
        setTimeout(function () {
            chatBox.scrollTop = chatBox.scrollHeight;
        }, 300);
    }

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        const teks = input.value.trim();
        if (teks) {
            kirimPesan(teks);
        }
    });

    input.addEventListener("keydown", function (event) {
        if (event.key === "Enter" && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    input.addEventListener("input", function () {
        input.style.height = "48px";
        input.style.height = Math.min(input.scrollHeight, 128) + "px";
    });

    document.querySelectorAll(".contoh-pertanyaan").forEach(function (tombol) {
        tombol.addEventListener("click", function () {
            if (sedangMengirim) return;
            input.value = tombol.textContent.trim();
            kirimPesan(input.value);
        });
    });

});
</script>

<?php require_once "includes/footer.php"; ?>

</body>
</html>