/*
 * Peringatan sebelum unduh di menu Buku Lomba (admin/buku-lomba, F18-01;
 * K390 butir 3).
 *
 * Baris `[data-peringatan-unduh="<tanggal>"]` hanya tampil bila centang hari
 * itu (`input[name="hari[]"][value="<tanggal>"]`) masih dicentang. Tanpa
 * skrip semua baris tampil; unduhan tetap boleh.
 */
(function () {
    'use strict';

    var form = document.getElementById('pilih-buku-lomba');
    if (!form) {
        return;
    }

    function tulis() {
        Array.prototype.forEach.call(form.querySelectorAll('[data-peringatan-unduh]'), function (baris) {
            var tanggal = baris.getAttribute('data-peringatan-unduh');
            var centang = null;
            Array.prototype.forEach.call(form.querySelectorAll('input[name="hari[]"]'), function (kotak) {
                if (kotak.value === tanggal) {
                    centang = kotak;
                }
            });
            baris.hidden = !(centang && centang.checked);
        });
    }

    form.addEventListener('change', tulis);
    tulis();
}());
