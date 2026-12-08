/*
 * Pemuat malas asisten Sobat MilkLife (F14-16, K255). Halaman publik hanya
 * memuat berkas kecil ini; `asisten.js` baru diunduh saat tombol
 * `[data-buka-asisten]` pertama kali diketuk, lalu panelnya langsung dibuka.
 *
 * Saat kaki halaman (`[data-kaki-publik]`) masuk layar, tombol diberi
 * `data-dekat-kaki` sehingga memudar (CSS blok F14-16) dan logo kaki tidak
 * tertutup (F15-31, K300 butir 2).
 *
 * Butir "Sobat MilkLife" di kaki (`[data-kaki-sobat]`, F16-01) membuka panel
 * lewat tombol mengambang; saat panel ditutup fokus kembali ke butir itu dan
 * `aria-expanded`-nya mengikuti panel.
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

    // ---------- Butir Sobat di kaki (F16-01) ----------
    var panel = document.querySelector('[data-panel-asisten]');
    var asalKaki = null;

    Array.prototype.forEach.call(document.querySelectorAll('[data-kaki-sobat]'), function (butir) {
        butir.addEventListener('click', function () {
            asalKaki = butir;
            tombol.click();
        });
    });

    if (panel && 'MutationObserver' in window) {
        new MutationObserver(function () {
            if (!asalKaki) {
                return;
            }

            asalKaki.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');

            if (panel.hidden) {
                asalKaki.focus();
                asalKaki = null;
            }
        }).observe(panel, { attributes: true, attributeFilter: ['hidden'] });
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
