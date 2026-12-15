/*
 * Pengaturan > Pengumuman (F12-06): tampilkan hanya isian untuk jenis media
 * yang dipilih (`[data-media-bagian="gambar berkas …"]`), dan sesuaikan jenis
 * serta batas ukuran kotak unggah (`accept`, `data-ukuran-maksimal` yang
 * diperiksa `konfirmasi.js`) dengan jenis media itu. Tanpa JavaScript semua
 * isian tampil dan server tetap memeriksa semuanya.
 */
(function () {
    'use strict';

    var formulir = document.querySelector('[data-formulir-pengumuman]');

    if (!formulir) {
        return;
    }

    var pilihan = formulir.querySelectorAll('[data-pilih-media]');
    var bagian = formulir.querySelectorAll('[data-media-bagian]');
    var kotak = formulir.querySelector('#berkas_media');

    function terpilih() {
        var nilai = 'tanpa';

        pilihan.forEach(function (radio) {
            if (radio.checked) {
                nilai = radio.value;
            }
        });

        return nilai;
    }

    function atur() {
        var media = terpilih();

        bagian.forEach(function (elemen) {
            elemen.hidden = elemen.getAttribute('data-media-bagian').split(/\s+/).indexOf(media) === -1;
        });

        if (kotak && kotak.hasAttribute('data-terima-' + media)) {
            kotak.setAttribute('accept', kotak.getAttribute('data-terima-' + media));
            kotak.setAttribute('data-ukuran-maksimal', kotak.getAttribute('data-batas-' + media));
        }
    }

    pilihan.forEach(function (radio) {
        radio.addEventListener('change', function () {
            // Berkas yang sudah dipilih untuk jenis lain dilepas.
            if (kotak) {
                kotak.value = '';

                if (window.PilihBerkas) {
                    window.PilihBerkas.segarkan(kotak);
                }
            }

            atur();
        });
    });

    atur();
}());
