/*
 * Pemuat malas asisten Sobat MilkLife (F14-16, K255). Halaman publik hanya
 * memuat berkas kecil ini; `asisten.js` baru diunduh saat tombol
 * `[data-buka-asisten]` pertama kali diketuk, lalu panelnya langsung dibuka.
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
