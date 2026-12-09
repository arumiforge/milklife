/**
 * Buka semua / Tutup semua babak di Admin > Hasil lomba > nomor (F17-28,
 * K353): tombol `[data-babak-semua="buka|tutup"]` membuka atau menutup
 * semua `details[data-isi-babak]`. Tanpa skrip, tiap babak tetap bisa
 * dibuka-tutup sendiri.
 */
(function () {
    'use strict';

    Array.prototype.forEach.call(document.querySelectorAll('[data-babak-semua]'), function (tombol) {
        tombol.addEventListener('click', function () {
            var buka = tombol.getAttribute('data-babak-semua') === 'buka';

            Array.prototype.forEach.call(document.querySelectorAll('details[data-isi-babak]'), function (d) {
                d.open = buka;
            });
        });
    });
})();
