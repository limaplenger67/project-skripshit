// ============================================================
// PhyZone — Interaksi umum
// ============================================================

document.addEventListener("DOMContentLoaded", function () {

    // ---------- Reveal on scroll ----------
    if ("IntersectionObserver" in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add("revealed");
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });

        document.querySelectorAll(".reveal, .stagger > *").forEach(function (el) {
            io.observe(el);
        });
    } else {
        document.querySelectorAll(".reveal, .stagger > *").forEach(function (el) {
            el.classList.add("revealed");
        });
    }

    // ---------- Bayangan navbar saat scroll ----------
    var nav = document.querySelector("nav");

    if (nav) {
        var onScroll = function () {
            nav.classList.toggle("nav-scrolled", window.scrollY > 10);
        };

        window.addEventListener("scroll", onScroll, { passive: true });
        onScroll();
    }

    // ---------- Progress jawaban latihan ----------
    var form = document.getElementById("form-latihan");
    var bar = document.getElementById("progress-terjawab");
    var teks = document.getElementById("progress-teks");

    if (form && bar) {
        var inputs = form.querySelectorAll('input[type="radio"]');
        var names = {};

        inputs.forEach(function (input) {
            names[input.name] = true;
        });

        var total = Object.keys(names).length;

        var updateProgress = function () {
            var answered = {};

            inputs.forEach(function (input) {
                if (input.checked) {
                    answered[input.name] = true;
                }
            });

            var jumlahTerjawab = Object.keys(answered).length;
            var persentase = total
                ? (jumlahTerjawab / total) * 100
                : 0;

            bar.style.width = persentase + "%";

            if (teks) {
                teks.textContent =
                    jumlahTerjawab + " dari " + total + " soal terjawab";
            }
        };

        inputs.forEach(function (input) {
            input.addEventListener("change", updateProgress);
        });

        updateProgress();
    }

    // ---------- Menu mobile ----------
    var menuBtn = document.getElementById("menu-btn");
    var mobileMenu = document.getElementById("mobile-menu");
    var iconMenu = document.getElementById("icon-menu");
    var iconClose = document.getElementById("icon-close");

    if (menuBtn && mobileMenu && !menuBtn.dataset.bound) {
        menuBtn.dataset.bound = "1";

        menuBtn.addEventListener("click", function () {
            var isHidden = mobileMenu.classList.toggle("hidden");

            if (iconMenu) {
                iconMenu.classList.toggle("hidden", !isHidden);
            }

            if (iconClose) {
                iconClose.classList.toggle("hidden", isHidden);
            }
        });

        document.querySelectorAll(".nav-link-mobile").forEach(function (link) {
            link.addEventListener("click", function () {
                mobileMenu.classList.add("hidden");

                if (iconMenu) {
                    iconMenu.classList.remove("hidden");
                }

                if (iconClose) {
                    iconClose.classList.add("hidden");
                }
            });
        });
    }

    // ---------- Fitur Dengarkan Materi ----------
    // Rotasi memakai inline script di submateri-detail.php (capture phase).
    // Blok ini menjadi handler untuk Vektor (fallback ke isi materi penuh).
    var btnBaca = document.getElementById("btn-baca");
    var btnStop = document.getElementById("btn-stop");

    if (btnBaca && window.speechSynthesis) {
        var suaraTerpilih = null;

        var pilihSuaraIndonesia = function () {
            var semua = window.speechSynthesis.getVoices();

            var kandidat = semua.filter(function (v) {
                return v.lang && v.lang.toLowerCase().indexOf("id") === 0;
            });

            if (kandidat.length === 0) return null;

            var natural = kandidat.find(function (v) {
                return /google|natural|neural/i.test(v.name);
            });

            return natural || kandidat[0];
        };

        var siapkanSuara = function () {
            suaraTerpilih = pilihSuaraIndonesia();
        };

        if (window.speechSynthesis.getVoices().length === 0) {
            window.speechSynthesis.onvoiceschanged = siapkanSuara;
        } else {
            siapkanSuara();
        }

        var ambilTeks = function () {
            var dataTeks = btnBaca.getAttribute("data-teks");

            if (dataTeks && dataTeks.trim() !== "") {
                return dataTeks.trim();
            }

            var wadah = document.getElementById("isi-materi-suara");
            return wadah ? wadah.innerText.replace(/\s+/g, " ").trim() : "";
        };

        btnBaca.addEventListener("click", function () {
            if (window.speechSynthesis.speaking) {
                window.speechSynthesis.cancel();
            }

            var teks = ambilTeks();
            if (!teks) return;

            var ucapan = new SpeechSynthesisUtterance(teks);

            if (suaraTerpilih) {
                ucapan.voice = suaraTerpilih;
            }

            ucapan.lang = "id-ID";
            ucapan.rate = 1.08;
            ucapan.pitch = 1.22;
            ucapan.volume = 1;

            window.speechSynthesis.speak(ucapan);
        });

        if (btnStop) {
            btnStop.addEventListener("click", function () {
                window.speechSynthesis.cancel();
            });
        }
    }

});