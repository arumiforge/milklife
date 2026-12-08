/*
 * Pemuat malas asisten Sobat MilkLife (F14-16, K255). Halaman publik hanya
 * memuat berkas kecil ini; `asisten.js` baru diunduh saat tombol
 * `[data-buka-asisten]` pertama kali diketuk, lalu panelnya langsung dibuka.
 *
 * Saat kaki halaman (`[data-kaki-publik]`) masuk layar, tombol diberi
 * `data-dekat-kaki` sehingga memudar (CSS blok F14-16) dan logo kaki tidak
 * tertutup (F15-31, K300 butir 2).
 */
(function () {
    'use strict';

    var skrip = document.currentScript;
    var alamat = skrip ? skrip.getAttribute('data-alamat-skrip') : '';
    var tombol = document.querySelector('[data-buka-asisten]');
    var dimuat = false;

    if (!tombol || !alamat) {
        return;
    }

    var kaki = document.querySelector('[data-kaki-publik]');

    if (kaki && 'IntersectionObserver' in window) {
        new IntersectionObserver(function (catatan) {
            tombol.toggleAttribute('data-dekat-kaki', catatan[catatan.length - 1].isIntersecting);
        }).observe(kaki);
    }

    tombol.addEventListener('click', function () {
        if (window.SobatMilkLife) {
            window.SobatMilkLife.buka();

            return;
        }

        if (dimuat) {
            return;
        }

        dimuat = true;
        tombol.setAttribute('aria-busy', 'true');

        var baru = document.createElement('script');
        baru.src = alamat;
        baru.async = true;
        baru.onload = function () {
            tombol.removeAttribute('aria-busy');

            if (window.SobatMilkLife) {
                window.SobatMilkLife.buka();
            }
        };
        baru.onerror = function () {
            dimuat = false;
            tombol.removeAttribute('aria-busy');
        };
        document.head.appendChild(baru);
    });
})();
