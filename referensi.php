<?php
$pageTitle = "Referensi";

require_once "config/database.php";
require_once "includes/auth.php";
require_once "includes/head.php";
?>

<body class="min-h-screen bg-warmwhite font-body text-darktext">

<?php require_once "includes/navbar.php"; ?>

<main class="min-h-screen bg-gray-50">

    <section class="bg-[#173A70] text-white py-16">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <p class="text-sm font-semibold text-blue-200 mb-3">
                PHYZONE
            </p>

            <h1 class="text-3xl md:text-4xl font-bold mb-4">
                Referensi Pembelajaran
            </h1>

            <p class="text-blue-100 max-w-2xl leading-relaxed">
                Kumpulan sumber yang digunakan sebagai acuan dalam penyusunan
                materi pembelajaran Dinamika Rotasi.
            </p>
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-12">

        <div class="bg-white rounded-2xl border border-gray-200 p-6 md:p-8">

            <div class="flex items-center gap-3 mb-5">
                <div class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center">
                    <span class="text-xl">📚</span>
                </div>

                <div>
                    <h2 class="text-xl font-bold text-[#173A70]">
                        Sumber Pembelajaran
                    </h2>
                    <p class="text-sm text-gray-500">
                        Referensi yang digunakan dalam pengembangan materi.
                    </p>
                </div>
            </div>

            <div class="border-t border-gray-100 pt-5">
                <p class="text-gray-600 leading-relaxed">
                    Referensi buku, jurnal, dan sumber lainnya akan dicantumkan
                    sesuai dengan sumber yang digunakan dalam penyusunan
                    materi Dinamika Rotasi.
                </p>
            </div>

        </div>

    </section>

</main>

<?php require_once "includes/footer.php"; ?>

</body>
</html>