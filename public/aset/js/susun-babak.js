/*
 * Susun babak berikut (F12-02, K196): admin/seri/babak/<id>/susun.
 *
 * - "Centang teratas" mencentang N baris pertama daftar (urut peringkat isian
 *   juri) dan mengosongkan sisanya; "Kosongkan centang" mengosongkan semua.
 * - Hitungan yang dicentang diperbarui setiap kali kotak berubah.
 * - Tanpa skrip, alat centang tersembunyi dan kotak tetap bisa dicentang satu
 *   per satu.
 */
(function () {
    'use strict';

    var formulir = document.querySelector('form[data-susun-babak]');
    if (!formulir) {
        return;
    }

    var kotak = Array.prototype.slice.call(formulir.querySelectorAll('input[name="lolos[]"]'));
    var jumlah = formulir.querySelector('[data-jumlah-centang]');
    var alat = formulir.querySelector('[data-alat-centang]');

    function hitung() {
        if (jumlah) {
            jumlah.textContent = kotak.filter(function (k) { return k.checked; }).length + ' dicentang';
        }
    }

    if (alat && kotak.length > 0) {
        alat.classList.remove('hidden');
        alat.classList.add('flex');
    }

    var teratas = formulir.querySelector('[data-tombol-teratas]');
    if (teratas) {
        teratas.addEventListener('click', function () {
            var n = parseInt(formulir.querySelector('#centang-teratas').value, 10) || 0;
            kotak.forEach(function (k, i) {
                k.checked = i < n;
            });
            hitung();
        });
    }

    var kosongkan = formulir.querySelector('[data-tombol-kosongkan]');
    if (kosongkan) {
        kosongkan.addEventListener('click', function () {
            kotak.forEach(function (k) {
                k.checked = false;
            });
            hitung();
        });
    }

    formulir.addEventListener('change', function (peristiwa) {
        if (peristiwa.target.name === 'lolos[]') {
            hitung();
        }
    });
}());
