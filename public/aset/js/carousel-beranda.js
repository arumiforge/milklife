/**
 * Kolase foto pembuka halaman depan (F15-40, K307 butir 1): tiap kotak
 * berganti fotonya sendiri, satu kotak tiap JEDA milidetik dengan pudar halus.
 *
 * Bentuk HTML (lihat `app/Views/beranda/_kepala.php`):
 *
 *     <div id="carousel-beranda" data-carousel-beranda data-urutan-ganti="1,3,0,2" role="region" …>
 *         <div data-kolase-kotak="0" tabindex="0"><figure data-foto-pembuka="0">…</figure></div>
 *         … (3 atau 4 kotak, atau 1)
 *         <template data-kolase-cadangan><figure data-foto-pembuka="4">…</figure>…</template>
 *     </div>
 *
 * - Urutan kotak yang berganti dari `data-urutan-ganti` (kotak 2, 4, 1, 3),
 *   jadi tidak semua kotak berganti bersamaan.
 * - Foto cadangan menunggu di `<template>`, jadi gambarnya baru diunduh saat
 *   dipakai. Foto yang keluar dari kotak kembali ke ujung antrean; foto yang
 *   sedang tampil tidak pernah dipakai kotak lain.
 * - Berhenti selama: kurangi gerak (`prefers-reduced-motion`, foto tidak
 *   berganti otomatis), tab tidak terlihat, kolase di luar layar, ditunjuk
 *   tetikus, difokus papan ketik, atau dijeda ketukan (K238,
 *   `ketuk-jeda.js`, dimuat lebih dulu oleh `tata_letak/publik_tw`).
 * - Keterangan foto: muncul saat kotak ditunjuk atau difokus (CSS); di layar
 *   sentuh muncul saat kotak disentuh (`data-keterangan-tampil`) lalu hilang
 *   setelah TAMPIL_KETERANGAN milidetik. Kotak tanpa skrip ini pun tetap
 *   menampilkan keterangan saat ditunjuk atau difokus.
 */
(function () {
    'use strict';

    var JEDA = 3000;
    var TAMPIL_KETERANGAN = 3500;

    // Keterangan saat disentuh, juga untuk kolase yang tidak berputar.
    function pasangSentuh(wadah) {
        wadah.querySelectorAll('[data-kolase-kotak]').forEach(function (kotak) {
            var pewaktu = null;
            kotak.addEventListener('touchend', function () {
                if (!kotak.querySelector('[data-keterangan-foto]')) {
                    return;
                }
                kotak.setAttribute('data-keterangan-tampil', '');
                window.clearTimeout(pewaktu);
                pewaktu = window.setTimeout(function () {
                    kotak.removeAttribute('data-keterangan-tampil');
                }, TAMPIL_KETERANGAN);
            }, { passive: true });
        });
    }

    function pasang(wadah) {
        var kotak = Array.prototype.slice.call(wadah.querySelectorAll('[data-kolase-kotak]'));
        var cadangan = wadah.querySelector('template[data-kolase-cadangan]');
        var antrean = cadangan ? Array.prototype.slice.call(cadangan.content.querySelectorAll('[data-foto-pembuka]')) : [];

        if (kotak.length === 0 || antrean.length === 0) {
            return;
        }

        var urutan = (wadah.getAttribute('data-urutan-ganti') || '')
            .split(',')
            .map(function (n) { return parseInt(n, 10); })
            .filter(function (n) { return n >= 0 && n < kotak.length; });
        if (urutan.length === 0) {
            urutan = kotak.map(function (_, i) { return i; });
        }

        var kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)');
        var giliran = 0;
        var terlihat = true;
        var jeda = null;
        var pewaktu = null;

        function ganti() {
            var sasaran = kotak[urutan[giliran % urutan.length]];
            giliran++;
            var lama = sasaran.querySelector('[data-foto-pembuka]');
            var baru = document.importNode(antrean.shift(), true);

            baru.setAttribute('data-pudar', '');
            sasaran.appendChild(baru);

            // Mulai memudar setelah gambar siap (atau gagal), supaya tidak muncul kotak kosong.
            var gambar = baru.querySelector('img');
            var mulai = function () {
                window.requestAnimationFrame(function () {
                    window.requestAnimationFrame(function () {
                        baru.removeAttribute('data-pudar');
                    });
                });
                window.setTimeout(function () {
                    if (lama && lama.parentNode) {
                        lama.parentNode.removeChild(lama);
                    }
                }, 800);
            };
            if (!gambar || gambar.complete) {
                mulai();
            } else {
                gambar.addEventListener('load', mulai, { once: true });
                gambar.addEventListener('error', mulai, { once: true });
            }

            if (lama) {
                antrean.push(lama.cloneNode(true));
            }
        }

        function berhenti() {
            window.clearTimeout(pewaktu);
            pewaktu = null;
        }

        function jalankan() {
            berhenti();
            if (!kurangiGerak.matches && terlihat && !(jeda && jeda.berhenti()) && !document.hidden) {
                pewaktu = window.setTimeout(function () {
                    ganti();
                    jalankan();
                }, JEDA);
            }
        }

        if (window.KetukJeda) {
            jeda = window.KetukJeda.pasang(wadah, { ubah: jalankan, letakTanda: 'right-3 top-3' });
        }

        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entri) {
                terlihat = entri[0].isIntersecting;
                jalankan();
            }).observe(wadah);
        }
        document.addEventListener('visibilitychange', jalankan);
        if (kurangiGerak.addEventListener) {
            kurangiGerak.addEventListener('change', jalankan);
        }

        jalankan();
    }

    function mulai() {
        document.querySelectorAll('.kolase-foto[data-kolase]').forEach(pasangSentuh);
        document.querySelectorAll('[data-carousel-beranda]').forEach(pasang);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulai);
    } else {
        mulai();
    }
})();
