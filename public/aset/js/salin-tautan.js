/*
 * Tombol Salin tautan masuk (Pengaturan > Tautan masuk, K383).
 *
 * Tombol `[data-salin-tautan="<id isian>"]` tersembunyi sampai skrip ini
 * jalan, lalu menyalin isi kotak itu ke papan klip dan menulis "Tautan
 * tersalin." di `[data-salin-pesan]`. Bila papan klip tidak bisa dipakai,
 * isi kotak dipilih supaya bisa disalin manual. Tanpa JavaScript tautan
 * tetap bisa dipilih dan disalin dari kotaknya.
 */
(function () {
    'use strict';

    var pesan = document.querySelector('[data-salin-pesan]');

    function tulis(teks) {
        if (pesan) {
            pesan.textContent = teks;
        }
    }

    document.querySelectorAll('[data-salin-tautan]').forEach(function (tombol) {
        var kotak = document.getElementById(tombol.getAttribute('data-salin-tautan'));

        if (!kotak) {
            return;
        }

        tombol.hidden = false;
        tombol.addEventListener('click', function () {
            kotak.select();

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(kotak.value).then(function () {
                    tulis('Tautan tersalin.');
                }, function () {
                    tulis('Tautan belum tersalin. Tekan lama kotaknya, lalu pilih Salin.');
                });
            } else {
                tulis('Tautan sudah dipilih. Tekan Ctrl+C, atau tekan lama lalu pilih Salin.');
            }
        });
    });
}());
