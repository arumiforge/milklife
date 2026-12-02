/**
 * Konten > Notifikasi (F12-05, K201), tanpa skrip sebaris (K127).
 *
 * - Pratinjau `[data-pratinjau="judul|isi|tautan"]` mengikuti kotak
 *   `[data-isian-notifikasi]` saat diketik; kotak kosong memakai teks contoh.
 * - Sisa huruf tampil di `[data-hitung="judul|isi"]` (batasnya `maxlength`).
 */
(function () {
    'use strict';

    var formulir = document.querySelector('[data-formulir-notifikasi]');

    if (!formulir) {
        return;
    }

    var contoh = { judul: 'Judul notifikasi', isi: 'Isi notifikasi tampil di sini.' };
    var dasar = formulir.getAttribute('data-alamat-situs') || (window.location.origin + '/');

    function perbarui(kotak) {
        var nama = kotak.getAttribute('data-isian-notifikasi');
        var nilai = kotak.value.replace(/\s+/g, ' ').trim();
        var pratinjau = document.querySelector('[data-pratinjau="' + nama + '"]');

        if (pratinjau) {
            if (nama === 'tautan') {
                pratinjau.textContent = nilai === '' ? dasar : (nilai.charAt(0) === '/' && nilai.charAt(1) !== '/' ? window.location.origin + nilai : nilai);
            } else {
                pratinjau.textContent = nilai === '' ? contoh[nama] : nilai;
            }
        }

        var hitung = document.querySelector('[data-hitung="' + nama + '"]');
        var batas = parseInt(kotak.getAttribute('maxlength'), 10);

        if (hitung && batas > 0) {
            var sisa = batas - Array.from(nilai).length;
            hitung.textContent = 'Sisa ' + Math.max(0, sisa) + ' huruf.';
        }
    }

    Array.prototype.forEach.call(formulir.querySelectorAll('[data-isian-notifikasi]'), function (kotak) {
        kotak.addEventListener('input', function () {
            perbarui(kotak);
        });
        perbarui(kotak);
    });
})();
