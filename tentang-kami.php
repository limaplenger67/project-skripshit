<?php
$pageTitle = "Tentang Kami";

require_once "config/database.php";
require_once "includes/auth.php";
require_once "includes/head.php";
?>

<body class="min-h-screen bg-warmwhite font-body text-darktext">

<?php require_once "includes/navbar.php"; ?>

<main class="min-h-screen bg-gray-50">

    <!-- Hero -->
    <section class="bg-[#173A70] text-white py-16">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">

            <p class="text-sm font-semibold text-blue-200 mb-3">
                MENGENAL PHYZONE
            </p>

            <h1 class="text-3xl md:text-4xl font-bold mb-4">
                Tentang Kami
            </h1>

            <p class="text-blue-100 max-w-2xl leading-relaxed">
                Mengenal lebih dekat PhyZone, platform pembelajaran fisika
                yang dirancang untuk mendukung kegiatan belajar siswa SMA.
            </p>

        </div>
    </section>

    <!-- Tentang PhyZone -->
    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-12">

        <div class="bg-white rounded-2xl border border-gray-200 p-6 md:p-8">

            <h2 class="text-xl font-bold text-[#173A70] mb-4">
                Apa Itu PhyZone?
            </h2>

            <p class="text-gray-600 leading-relaxed">
                PhyZone merupakan platform pembelajaran fisika berbasis
                website yang menyediakan materi pembelajaran, latihan soal,
                dan chatbot AI. Platform ini dikembangkan untuk membantu
                siswa mempelajari konsep fisika melalui penyajian materi
                yang terstruktur dan fitur pembelajaran interaktif.
            </p>

        </div>

        <!-- Fitur -->
        <div class="mt-8">

            <h2 class="text-xl font-bold text-[#173A70] mb-5">
                Fitur PhyZone
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

                <div class="bg-white rounded-2xl border border-gray-200 p-6">
                    <div class="text-3xl mb-4">📖</div>
                    <h3 class="font-bold text-[#173A70] mb-2">
                        Materi Pembelajaran
                    </h3>
                    <p class="text-sm text-gray-600 leading-relaxed">
                        Materi fisika disajikan secara terstruktur untuk
                        membantu siswa mempelajari setiap submateri.
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-gray-200 p-6">
                    <div class="text-3xl mb-4">✏️</div>
                    <h3 class="font-bold text-[#173A70] mb-2">
                        Latihan Soal
                    </h3>
                    <p class="text-sm text-gray-600 leading-relaxed">
                        Siswa dapat mengerjakan latihan soal dan melihat
                        hasil pengerjaan sebagai bagian dari kegiatan belajar.
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-gray-200 p-6">
                    <div class="text-3xl mb-4">🤖</div>
                    <h3 class="font-bold text-[#173A70] mb-2">
                        Chatbot AI
                    </h3>
                    <p class="text-sm text-gray-600 leading-relaxed">
                        Chatbot AI membantu siswa memperoleh penjelasan
                        dan berdiskusi mengenai materi fisika.
                    </p>
                </div>

            </div>

        </div>

    </section>

</main>

<?php require_once "includes/footer.php"; ?>

</body>
</html>