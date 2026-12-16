<?php
$pageTitle = "Belajar Fisika Jadi Lebih Mudah";
require_once "config/database.php";
require_once "includes/auth.php";

require_once "includes/head.php";
?>

<body class="min-h-screen scroll-smooth bg-[#F7F9FD] font-body text-[#243247]">
<?php require_once "includes/navbar.php"; ?>

<main>

<!-- HERO PHYZONE -->
<section id="beranda" class="relative flex min-h-[calc(100vh-5rem)] items-center overflow-hidden bg-gradient-to-br from-[#F8FBFF] via-[#EDF4FF] to-[#DCEAFF]">

    <!-- Dekorasi Latar -->
    <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-blue-300/20 blur-3xl"></div>
    <div class="absolute -bottom-28 left-1/3 h-72 w-72 rounded-full bg-sky-300/20 blur-3xl"></div>

    <div class="relative mx-auto grid w-full max-w-7xl items-center gap-10 px-6 py-10 sm:py-12 lg:grid-cols-2 lg:gap-12">

        <!-- Teks Utama -->
        <div class="relative z-10">

            <h1 class="mt-7 max-w-xl font-heading text-4xl font-extrabold leading-[1.12] tracking-tight text-[#173A70] sm:text-5xl lg:text-6xl">
                Jelajahi Dunia Fisika Bersama
                <span class="text-[#3984D8]">PhyZone</span>
            </h1>

            <p class="mt-6 max-w-lg text-sm leading-7 text-[#536783] sm:text-base">
                Pelajari konsep fisika melalui materi terstruktur, visualisasi menarik,
                dan bantuan PhyBot. Temukan pengalaman belajar fisika yang lebih
                interaktif dan menyenangkan.
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-4">
                <a href="materi.php"
                   class="inline-flex items-center gap-3 rounded-full bg-[#173A70] px-7 py-3.5 text-sm font-bold text-white shadow-lg shadow-blue-900/20 transition duration-300 hover:-translate-y-1 hover:bg-[#28599A]">
                    Mulai Belajar
                </a>

            </div>
        </div>

        <!-- Ilustrasi -->
        <div class="relative flex items-center justify-center lg:justify-end">

            <div class="absolute h-72 w-72 rounded-full bg-[#8BBDF5]/30 blur-3xl sm:h-96 sm:w-96"></div>

            <div class="relative w-full max-w-xl overflow-hidden rounded-[32px] border border-white/80 bg-white/60 p-4 shadow-[0_24px_60px_rgba(23,58,112,0.12)] backdrop-blur-sm sm:p-6">

                <img
                    src="assets/images/phyzone-hero-decoration.png"
                    alt="Ilustrasi pembelajaran fisika PhyZone"
                    class="relative z-10 w-full object-contain"
                >

                <div class="relative z-10 mt-2 flex items-center justify-between gap-3 border-t border-blue-100 pt-4">
                    <div>
                        <p class="text-sm font-bold text-[#173A70]">Belajar Fisika</p>
                        <p class="mt-1 text-xs text-[#71839D]">Materi dan latihan dalam satu tempat.</p>
                    </div>
                    
                </div>
            </div>
        </div>

    </div>
</section>

<!-- KEUNGGULAN PHYZONE -->
    <section id="keunggulan" class="relative flex min-h-screen flex-col justify-start bg-white pt-36 pb-20 sm:pt-40">
    <div class="mx-auto w-full max-w-7xl px-6">
            <div class="mx-auto max-w-xl text-center">
                <h2 class="font-heading text-3xl font-bold tracking-tight text-[#173A70] sm:text-4xl">
                Apa yang Ada di PhyZone?
                </h2>
                <p class="mx-auto mt-4 max-w-2xl text-sm leading-7 text-[#61738D] sm:text-base">
                PhyZone menyediakan berbagai fitur yang mendukung kegiatan belajar fisika, mulai dari materi hingga latihan soal dan bantuan PhyBot.
                </p>
            </div>

            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <?php
                $fitur = [
                    ["Materi Terstruktur", "Materi disusun secara bertahap agar kamu lebih mudah mengikuti pembelajaran.", "book-open"],
                    ["Visualisasi Fisika", "Konsep fisika diperkuat melalui ilustrasi dan visualisasi yang mudah dipahami.", "chart-no-axes-combined"],
                    ["Chatbot AI", "PhyBot siap membantu menjawab pertanyaan seputar materi yang sedang kamu pelajari.", "bot"],
                    ["Latihan Soal", "Uji pemahamanmu setelah mempelajari materi dengan soal latihan yang tersedia.", "clipboard-check"]
                ];
                $ikon = [
                    "book-open" => '<path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1 1h0a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1h3a5 5 0 0 1 5 5 5 5 0 0 1 5-5h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-4a3 3 0 0 0-6 0v4a1 1 0 0 1-1 1Z"/>',
                    "chart-no-axes-combined" => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-5 5"/>',
                    "bot" => '<rect x="4" y="8" width="16" height="12" rx="2"/><path d="M12 8V4H8"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M9 13v2"/><path d="M15 13v2"/>',
                    "clipboard-check" => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5h6"/><path d="m9 13 2 2 4-4"/>'
                ];
                foreach ($fitur as $item):
                ?>
                    <article class="group rounded-3xl border border-[#E2EAF5] bg-white p-6 text-center shadow-[0_4px_20px_rgba(23,58,112,0.04)] transition duration-300 hover:-translate-y-1 hover:border-[#C9DCF7] hover:shadow-[0_14px_30px_rgba(23,58,112,0.09)]">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EAF2FF] text-[#28599A] transition duration-300 group-hover:bg-[#DCEAFF]">
                            <svg xmlns="http://www.w3.org/2000/svg" width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <?php echo $ikon[$item[2]]; ?>
                            </svg>
                        </span>
                        <h3 class="mt-5 font-heading text-lg font-bold text-[#173A70]"><?php echo $item[0]; ?></h3>
                        <p class="mt-3 text-sm leading-7 text-[#61738D]"><?php echo $item[1]; ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="absolute bottom-5 left-1/2 -translate-x-1/2">
    <a href="#chat-ai"
       aria-label="Lanjut ke PhyBot"
       class="flex h-11 w-11 items-center justify-center rounded-full border border-[#C9DCF7] bg-white text-[#173A70] shadow-sm transition duration-300 hover:-translate-y-1 hover:bg-[#EAF2FF]">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="m6 9 6 6 6-6"/>
        </svg>
    </a>
</div>
    </section>

    <!-- CHATBOT AI -->
    <section id="chat-ai" class="relative flex min-h-[calc(100vh+5rem)] flex-col justify-center bg-[#F4F7FC] py-12 sm:py-16">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-6 lg:grid-cols-2">
            <div>
                <span class="inline-flex rounded-full border border-[#D7E5FF] bg-[#EAF2FF] px-4 py-2 text-xs font-semibold text-[#173A70]">
                    PhyBot, Asisten Belajarmu
                </span>
                <h2 class="mt-5 max-w-lg font-heading text-3xl font-bold tracking-tight text-[#173A70] sm:text-4xl">
                Pahami Fisika Bersama PhyBot
                </h2>
                <p class="mt-4 max-w-xl text-sm leading-7 text-[#61738D] sm:text-base">
                Temukan penjelasan tambahan dan tanyakan hal-hal yang belum kamu pahami melalui PhyBot. Dapatkan bantuan belajar fisika kapan pun kamu membutuhkannya.
                </p>
                <p class="mt-5 rounded-2xl border border-[#D7E5FF] bg-[#EAF2FF] p-4 text-sm leading-7 text-[#536783]">
                <strong class="text-[#173A70]">Tips:</strong> Gunakan PhyBot untuk bertanya tentang konsep, rumus, atau contoh soal yang belum kamu pahami.
                </p>
            </div>

            <div class="rounded-3xl border border-[#E2EAF5] bg-white p-6 shadow-[0_16px_40px_rgba(23,58,112,0.08)]">
                <div class="flex items-center gap-3 border-b border-[#E8EEF7] pb-4">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#173A70] text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="8" width="16" height="12" rx="2"/><path d="M12 8V4H8"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M9 13v2"/><path d="M15 13v2"/>
                        </svg>
                    </span>
                    <div>
                        <p class="font-heading text-sm font-semibold text-[#173A70]">PhyBot</p>
                        <p class="text-xs text-[#8190A5]">Pendamping belajarmu</p>
                    </div>
                </div>

                <div class="flex flex-col gap-5 py-6">
                    <div class="flex justify-end">
                        <div class="max-w-[82%] rounded-2xl rounded-br-md bg-[#173A70] px-5 py-3.5 text-sm leading-7 text-white shadow-sm">
                            Kenapa benda bisa mengalami torsi?
                        </div>
                    </div>
                    <div class="flex justify-start">
                        <div class="max-w-[88%] rounded-2xl rounded-bl-md bg-[#EAF2FF] px-5 py-3.5 text-sm leading-7 text-[#34445B]">
                            Torsi muncul ketika gaya bekerja pada suatu benda pada jarak tertentu dari sumbu rotasi. Besarnya dipengaruhi oleh besar gaya, jarak terhadap sumbu, dan sudut antara gaya dengan lengan gayanya.
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-full border border-[#DCE6F5] bg-[#F8FAFE] px-4 py-3">
                    <input type="text" placeholder="Tulis pertanyaanmu di sini..." disabled class="w-full bg-transparent text-sm text-[#34445B] outline-none placeholder:text-[#9AA8BA]">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#173A70] text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>
                        </svg>
                    </span>
                </div>
                <p class="mt-4 text-center text-xs text-[#9AA8BA]">Pratinjau tampilan percakapan PhyBot.</p>
            </div>

        <div class="absolute bottom-5 left-1/2 -translate-x-1/2">
            <a href="#cta"
               aria-label="Lanjut ke ajakan mulai belajar"
               class="flex h-11 w-11 items-center justify-center rounded-full border border-[#C9DCF7] bg-white text-[#173A70] shadow-sm transition duration-300 hover:-translate-y-1 hover:bg-[#EAF2FF]">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m6 9 6 6 6-6"/>
                </svg>
            </a>
        </div>
    </section>

    <!-- CTA MULAI BELAJAR -->
    <section id="cta" class="relative flex min-h-screen items-center justify-center overflow-hidden bg-gradient-to-br from-[#173A70] via-[#1F4E92] to-[#28599A]">
        <div class="absolute -left-24 top-1/4 h-80 w-80 rounded-full bg-blue-400/20 blur-3xl"></div>
        <div class="absolute -right-24 bottom-1/4 h-80 w-80 rounded-full bg-sky-300/20 blur-3xl"></div>

        <div class="relative z-10 mx-auto max-w-3xl px-6 py-24 text-center">
            <span class="inline-flex rounded-full border border-white/25 bg-white/10 px-4 py-2 text-xs font-semibold text-white backdrop-blur-sm">
                Mulai Sekarang, Gratis
            </span>
            <h2 class="mt-6 font-heading text-3xl font-bold tracking-tight text-white sm:text-5xl">
                Siap Memulai Petualangan Fisikamu?
            </h2>
            <p class="mx-auto mt-5 max-w-xl text-sm leading-7 text-[#D7E5FF] sm:text-base">
                Pelajari materi terstruktur, uji pemahamanmu dengan latihan soal, dan tanyakan apa pun yang belum kamu pahami kepada PhyBot — semua dalam satu platform.
            </p>
            <div class="mt-9 flex flex-wrap items-center justify-center gap-4">
                <a href="materi.php"
                   class="inline-flex items-center gap-3 rounded-full bg-white px-8 py-3.5 text-sm font-bold text-[#173A70] shadow-lg shadow-blue-950/30 transition duration-300 hover:-translate-y-1 hover:bg-[#EAF2FF]">
                    Mulai Belajar Sekarang
                </a>
                <a href="chat.php"
                   class="inline-flex items-center gap-3 rounded-full border border-white/40 px-8 py-3.5 text-sm font-bold text-white transition duration-300 hover:-translate-y-1 hover:bg-white/10">
                    Tanya PhyBot
                </a>
            </div>
        </div>
    </section>

    <!-- DOT NAVIGASI SECTION -->
    <nav id="section-dots" aria-label="Navigasi section"
         class="fixed right-5 top-1/2 z-40 hidden -translate-y-1/2 flex-col gap-3 md:flex">
        <a href="#beranda" data-target="beranda" aria-label="Ke beranda"
           class="section-dot h-3 w-3 rounded-full border border-[#8BBDF5] transition-all duration-300"
           style="background-color:#C9DCF7;"></a>
        <a href="#keunggulan" data-target="keunggulan" aria-label="Ke keunggulan"
           class="section-dot h-3 w-3 rounded-full border border-[#8BBDF5] transition-all duration-300"
           style="background-color:#C9DCF7;"></a>
        <a href="#chat-ai" data-target="chat-ai" aria-label="Ke PhyBot"
           class="section-dot h-3 w-3 rounded-full border border-[#8BBDF5] transition-all duration-300"
           style="background-color:#C9DCF7;"></a>
        <a href="#cta" data-target="cta" aria-label="Ke mulai belajar"
           class="section-dot h-3 w-3 rounded-full border border-[#8BBDF5] transition-all duration-300"
           style="background-color:#C9DCF7;"></a>
    </nav>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const dots = document.querySelectorAll('.section-dot');
        const sections = document.querySelectorAll('main section[id]');

        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                const id = entry.target.getAttribute('id');
                dots.forEach(function (dot) {
                    const active = dot.getAttribute('data-target') === id;
                    dot.style.backgroundColor = active ? '#3984D8' : '#C9DCF7';
                    dot.style.transform  = active ? 'scale(1.45)' : 'scale(1)';
                });
            });
        }, { rootMargin: '-45% 0px -45% 0px', threshold: 0 });

        sections.forEach(function (section) { observer.observe(section); });
    });
    </script>

</main>

<?php require_once "includes/footer.php"; ?>