<?php
$footerLinks = [
    ["label" => "Beranda", "href" => "#beranda"],
    ["label" => "Materi", "href" => "#materi"],
    ["label" => "Chat AI", "href" => "#chat-ai"],
    ["label" => "Tentang Kami", "href" => "#tentang"]
];
?>
    <footer class="bg-navy py-12">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4 lg:gap-8">
                <div class="text-center md:text-left lg:col-span-2">
                    <a href="#beranda" class="inline-flex items-center gap-2">
                        <img
                        src="assets/images/phyzone-icon.png"
                        alt="Logo PhyZone"
                        class="h-11 w-11 rounded-xl object-contain"
                        >
                        <span class="font-heading text-xl font-semibold text-warmwhite">PhyZone</span>
                    </a>
                    <p class="mt-3 max-w-sm text-sm leading-relaxed text-warmwhite/70">
                        Platform pembelajaran fisika untuk siswa SMA dengan materi terstruktur, visualisasi, latihan soal, dan chatbot AI.
                    </p>
                </div>

                <nav aria-label="Navigasi footer">
                    <ul class="mt-4 flex flex-col items-start gap-3">
                        <?php foreach ($footerLinks as $link): ?>
                            <li>
                                <a href="<?php echo $link['href']; ?>" class="text-sm font-medium text-warmwhite/80 transition-colors hover:text-warmwhite">
                                    <?php echo $link['label']; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <h3 class="font-heading text-sm font-bold uppercase tracking-wider text-warmwhite">
                        Navigasi
                    </h3>
                    </ul>
                </nav>
                <div>
                    <h3 class="font-heading text-sm font-bold uppercase tracking-wider text-warmwhite">
                        Materi
                    </h3>
                    <ul class="mt-4 flex flex-col gap-3">
                        <li>
                            <a href="#materi" class="text-sm text-warmwhite/70 transition hover:text-white">
                                Vektor
                            </a>
                        </li>
                        <li>
                            <a href="#materi" class="text-sm text-warmwhite/70 transition hover:text-white">
                                Dinamika Rotasi
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h3 class="font-heading text-sm font-bold uppercase tracking-wider text-warmwhite">
                        Pengembang
                    </h3>
                    <ul class="mt-4 flex flex-col gap-3">
                        <li class="text-sm text-warmwhite/70">
                            Melinda Amru Claudia
                        </li>
                        <li class="text-sm text-warmwhite/70">
                            Putri Suci Ramadani
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 border-t border-warmwhite/15 pt-6 text-center lg:mt-10">
                <p class="text-xs text-warmwhite/60">
                    &copy; <?php echo date("Y"); ?> PhyZone. Media Pembelajaran Fisika.
                </p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>