/**
 * Pilihan babak unduhan (F17-28, K353; `hasil/_pilih_babak_unduh.php`).
 *
 * Kotak `[data-pilih-babak-unduh="<id sasaran>"]` memasang `?babak=<id>`
 * (atau menghapusnya untuk "Semua babak") ke setiap tautan unduhan PDF dan
 * Excel di dalam `#<id sasaran>`. Parameter lain (misalnya `?kertas=`) tetap. Tanpa skrip,
 * tautan mengunduh semua babak.
 *
 * Kotak lain memakai skrip yang sama (F17-31, K357): `data-pilih-param` nama
 * parameternya (bawaan `babak`, misalnya `isi` untuk Hanya hasil terbaik) dan
 * `data-pilih-akhir` akhiran alamat yang diubah (bawaan `pdf|excel`, misalnya `pdf`).
 * Sasaran boleh lebih dari satu id, dipisah spasi.
 *
 * Kotak centang juga bisa (F17-35, K361): nilainya dipasang bila dicentang,
 * misalnya `?lolos=tanpa`.
 */
(function () {
    'use strict';

    function pasang(kotak) {
        var param = kotak.getAttribute('data-pilih-param') || 'babak';
        var akhir = new RegExp('/(' + (kotak.getAttribute('data-pilih-akhir') || 'pdf|excel') + ')$');

        // Beberapa sasaran boleh dipisah spasi (F17-31).
        kotak.getAttribute('data-pilih-babak-unduh').split(' ').forEach(function (id) {
            var sasaran = id ? document.getElementById(id) : null;

            if (sasaran) {
                ubah(sasaran, kotak, param, akhir);
            }
        });
    }

    function ubah(sasaran, kotak, param, akhir) {
        Array.prototype.forEach.call(sasaran.querySelectorAll('a[href]'), function (tautan) {
            try {
                var alamat = new URL(tautan.getAttribute('href'), window.location.href);

                // Hanya unduhan PDF dan Excel; flyer JPG tetap.
                if (!akhir.test(alamat.pathname)) {
                    return;
                }

                var nilai = kotak.type === 'checkbox' ? (kotak.checked ? kotak.value : '') : kotak.value;

                if (nilai) {
                    alamat.searchParams.set(param, nilai);
                } else {
                    alamat.searchParams.delete(param);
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
