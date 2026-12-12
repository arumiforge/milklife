/*
 * Susun babak berikut (F12-02, K196): admin/seri/babak/<id>/susun.
 *
 * - "Centang teratas" mencentang N baris pertama daftar (urut peringkat isian
 *   juri) dan mengosongkan sisanya; "Kosongkan centang" mengosongkan semua.
 * - Aturan lolos (K406): kotak aturan dan tanda Q/q usulan mengikuti jenis
 *   babak tujuan yang dipilih (`data-jenis-tujuan`); "Centang menurut aturan"
 *   mencentang usulan (`data-kunci-usul`) dan mengosongkan sisanya.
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

    Array.prototype.forEach.call(formulir.querySelectorAll('[data-alat-usul]'), function (a) {
        a.classList.remove('hidden');
    });

    Array.prototype.forEach.call(formulir.querySelectorAll('[data-tombol-usul]'), function (tombol) {
        tombol.addEventListener('click', function () {
            var kotakUsul = tombol.closest('[data-usul-lolos]');
            var usul = (kotakUsul ? kotakUsul.getAttribute('data-kunci-usul') || '' : '').split(' ').filter(Boolean);
            kotak.forEach(function (k) {
                k.checked = usul.indexOf(k.value) !== -1;
            });
            hitung();
        });
    });

    function tampilkanUsul() {
        var pilih = formulir.querySelector('input[name="tujuan"]:checked');
        var jenis = pilih ? pilih.getAttribute('data-jenis-tujuan') || '' : '';
        Array.prototype.forEach.call(formulir.querySelectorAll('[data-usul-lolos], [data-tanda-usul]'), function (el) {
            var milik = el.getAttribute('data-usul-lolos') || el.getAttribute('data-tanda-usul');
            el.classList.toggle('hidden', milik !== jenis);
        });
    }

    formulir.addEventListener('change', function (peristiwa) {
        if (peristiwa.target.name === 'lolos[]') {
            hitung();
        }

        if (peristiwa.target.name === 'tujuan') {
            tampilkanUsul();
        }
    });
}());
