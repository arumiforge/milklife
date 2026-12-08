/*
 * Jendela pesan dan pesan singkat panel admin (F16-06, K322).
 *
 * Dimuat `tata_letak/_pesan_tw.php` tepat setelah pesan kilat, jadi jendela
 * sudah terbuka sebagai modal sebelum halaman tampil.
 *
 * - `<dialog data-jendela-pesan open>` (judul, isi, daftar yang berubah,
 *   tombol Tutup dalam `<form method="dialog">`) dibuka ulang dengan
 *   `showModal()`: fokus pindah ke tombol Tutup (`autofocus`), Esc menutup
 *   (bawaan peramban), ketuk latar menutup, dan setelah tertutup fokus pindah
 *   ke `<main id="isi">`. Tanpa JavaScript, atau di peramban tanpa
 *   `showModal`, dialog tetap terbuka biasa sebagai kotak di atas halaman.
 * - Pesan singkat `[data-hilang-sendiri]` hilang sendiri setelah sekitar 5
 *   detik. Hitungan berhenti selama pesan ditunjuk tetikus atau difokus, lalu
 *   mulai lagi. Dengan "kurangi gerak" pesan langsung hilang tanpa memudar.
 *   Peringatan dan galat tidak diberi penanda ini, jadi tidak hilang sendiri.
 */
(function () {
    'use strict';

    var LAMA_TAMPIL = 5000;
    var LAMA_PUDAR = 300;

    function isiHalaman() {
        var isi = document.getElementById('isi');

        if (isi && !isi.hasAttribute('tabindex')) {
            isi.setAttribute('tabindex', '-1');
        }

        return isi;
    }

    function bukaJendela(jendela) {
        if (typeof jendela.showModal !== 'function') {
            return;
        }

        jendela.close();
        jendela.showModal();

        // Ketuk di luar kotak (pada latar) menutup jendela.
        jendela.addEventListener('click', function (peristiwa) {
            if (peristiwa.target === jendela) {
                jendela.close();
            }
        });

        jendela.addEventListener('close', function () {
            var isi = isiHalaman();

            // Peristiwa `close` dari `close()` sebelum `showModal()` di atas diabaikan.
            if (jendela.open) {
                return;
            }

            if (isi) {
                isi.focus({ preventScroll: true });
            }
        });
    }

    function kurangiGerak() {
        return typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function hilangSendiri(pesan) {
        var waktu = null;

        function hapus() {
            if (kurangiGerak()) {
                pesan.remove();
                return;
            }

            pesan.setAttribute('data-hilang', '');
            window.setTimeout(function () {
                pesan.remove();
            }, LAMA_PUDAR);
        }

        function mulai() {
            berhenti();
            waktu = window.setTimeout(hapus, LAMA_TAMPIL);
        }

        function berhenti() {
            if (waktu !== null) {
                window.clearTimeout(waktu);
                waktu = null;
            }
        }

        function lanjut() {
            // Tetap tampil selama masih ditunjuk atau difokus.
            if (!pesan.matches(':hover') && !pesan.contains(document.activeElement)) {
                mulai();
            }
        }

        pesan.addEventListener('mouseenter', berhenti);
        pesan.addEventListener('focusin', berhenti);
        pesan.addEventListener('mouseleave', lanjut);
        pesan.addEventListener('focusout', function () {
            window.setTimeout(lanjut, 0);
        });

        mulai();
    }

    var jendela = document.querySelector('dialog[data-jendela-pesan][open]');

    if (jendela) {
        bukaJendela(jendela);
    }

    Array.prototype.forEach.call(document.querySelectorAll('[data-hilang-sendiri]:not([data-siap-hilang])'), function (pesan) {
        pesan.setAttribute('data-siap-hilang', '');
        hilangSendiri(pesan);
    });
}());
