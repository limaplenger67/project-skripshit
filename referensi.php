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
                materi pembelajaran Fisika.
            </p>
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-12">

        <div class="flex flex-col gap-6">

            <!-- ==========================================
                 BUKU FISIKA SMA/MA
            ========================================== -->

            <div class="bg-white rounded-2xl border border-gray-200 p-6 md:p-8">

                <div class="flex items-center gap-3 mb-5">
                    <div class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center">
                        <span class="text-xl">📘</span>
                    </div>

                    <div>
                        <h2 class="text-xl font-bold text-[#173A70]">
                            Buku Fisika SMA/MA
                        </h2>
                        <p class="text-sm text-gray-500">
                            Buku pelajaran fisika tingkat sekolah menengah di Indonesia.
                        </p>
                    </div>
                </div>

                <div class="border-t border-gray-100 pt-5">

                    <ol class="list-decimal space-y-3 pl-5 text-gray-700 leading-relaxed">
                        <li>
                            Kanginan, M. (2016).
                            <em>Fisika untuk SMA/MA Kelas XI</em>.
                            Erlangga.
                        </li>
                        <li>
                            Sunardi, Retno, P. (2014).
                            <em>Fisika untuk SMA/MA Kelas XI</em>.
                            Yrama Widya.
                        </li>
                        <li>
                            Kementerian Pendidikan dan Kebudayaan. (2017).
                            <em>Fisika untuk SMA/MA Kelas XI</em>.
                            Kemendikbud.
                        </li>
                    </ol>

                </div>

            </div>

            <!-- ==========================================
                 BUKU FISIKA UNIVERSITAS
            ========================================== -->

            <div class="bg-white rounded-2xl border border-gray-200 p-6 md:p-8">

                <div class="flex items-center gap-3 mb-5">
                    <div class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center">
                        <span class="text-xl">📚</span>
                    </div>

                    <div>
                        <h2 class="text-xl font-bold text-[#173A70]">
                            Buku Fisika Universitas
                        </h2>
                        <p class="text-sm text-gray-500">
                            Buku teks fisika yang lazim dipakai di jenjang perguruan tinggi.
                        </p>
                    </div>
                </div>

                <div class="border-t border-gray-100 pt-5">

                    <ol class="list-decimal space-y-3 pl-5 text-gray-700 leading-relaxed">
                        <li>
                            Halliday, D., Resnick, R., &amp; Walker, J. (2014).
                            <em>Fundamentals of Physics</em> (10th ed.).
                            Wiley.
                        </li>
                        <li>
                            Serway, R. A., &amp; Jewett, J. W. (2018).
                            <em>Physics for Scientists and Engineers</em> (10th ed.).
                            Cengage Learning.
                        </li>
                        <li>
                            Giancoli, D. C. (2016).
                            <em>Physics: Principles with Applications</em> (7th ed.).
                            Pearson.
                        </li>
                        <li>
                            Young, H. D., &amp; Freedman, R. A. (2020).
                            <em>University Physics with Modern Physics</em> (15th ed.).
                            Pearson.
                        </li>
                        <li>
                            Tipler, P. A., &amp; Mosca, G. (2008).
                            <em>Physics for Scientists and Engineers</em> (6th ed.).
                            W. H. Freeman.
                        </li>
                    </ol>

                </div>

            </div>

            <!-- ==========================================
                 SUMBER DIGITAL
            ========================================== -->

            <div class="bg-white rounded-2xl border border-gray-200 p-6 md:p-8">

                <div class="flex items-center gap-3 mb-5">
                    <div class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center">
                        <span class="text-xl">🌐</span>
                    </div>

                    <div>
                        <h2 class="text-xl font-bold text-[#173A70]">
                            Sumber Digital
                        </h2>
                        <p class="text-sm text-gray-500">
                            Sumber belajar daring yang dapat diakses secara gratis.
                        </p>
                    </div>
                </div>

                <div class="border-t border-gray-100 pt-5">

                    <ol class="list-decimal space-y-3 pl-5 text-gray-700 leading-relaxed">
                        <li>
                            PhET Interactive Simulations. (n.d.).
                            <em>Physics Simulations</em>.
                            University of Colorado Boulder.
                            Diakses dari
                            <a
                                href="https://phet.colorado.edu/en/simulations/filter?subjects=physics"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-blue-600 underline"
                            >
                                phet.colorado.edu
                            </a>
                        </li>
                        <li>
                            Khan Academy. (n.d.).
                            <em>Physics</em>.
                            Diakses dari
                            <a
                                href="https://www.khanacademy.org/science/physics"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-blue-600 underline"
                            >
                                khanacademy.org
                            </a>
                        </li>
                    </ol>

                </div>

            </div>

        </div>

    </section>

</main>

<?php require_once "includes/footer.php"; ?>

</body>
</html>