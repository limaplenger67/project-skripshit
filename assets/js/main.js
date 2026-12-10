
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

});
