/**
 * Pilihan babak unduhan (F17-28, K353; `hasil/_pilih_babak_unduh.php`).
 *
 * Kotak `[data-pilih-babak-unduh="<id sasaran>"]` memasang `?babak=<id>`
 * (atau menghapusnya untuk "Semua babak") ke setiap tautan unduhan PDF dan
 * Excel di dalam `#<id sasaran>`. Parameter lain (misalnya `?kertas=`) tetap. Tanpa skrip,
 * tautan mengunduh semua babak.
 */
(function () {
    'use strict';

    function pasang(kotak) {
        var sasaran = document.getElementById(kotak.getAttribute('data-pilih-babak-unduh'));

        if (!sasaran) {
            return;
        }

        Array.prototype.forEach.call(sasaran.querySelectorAll('a[href]'), function (tautan) {
            try {
                var alamat = new URL(tautan.getAttribute('href'), window.location.href);

                // Hanya unduhan PDF dan Excel; flyer JPG tetap.
                if (!/\/(pdf|excel)$/.test(alamat.pathname)) {
                    return;
                }

                if (kotak.value) {
                    alamat.searchParams.set('babak', kotak.value);
                } else {
                    alamat.searchParams.delete('babak');
                }

                tautan.setAttribute('href', alamat.href);
            } catch (e) {
                // Alamat tidak terbaca: biarkan.
            }
        });
    }

    Array.prototype.forEach.call(document.querySelectorAll('[data-pilih-babak-unduh]'), function (kotak) {
        kotak.addEventListener('change', function () {
            pasang(kotak);
        });
        pasang(kotak);
    });
})();
