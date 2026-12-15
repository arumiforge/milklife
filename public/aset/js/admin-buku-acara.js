/*
 * Hitungan acara di menu Buku Acara (admin/buku-acara, F18-01; K390 butir 3,
 * K398 butir 1).
 *
 * Tiap hari `[data-hari-buku]` membawa `data-semua` (banyak acara) dan
 * `data-cetak` (JSON banyak acara yang dicetak menurut dua centang Lewati:
 * kunci "11" = lewati yang sudah ada hasilnya dan yang belum dibagi, "10",
 * "01", "00"; `PilihanBukuAcara::jumlahCetak()`). Saat centang hari atau
 * pilihan diganti, `[data-hitung-cetak]` ditulis ulang menjadi "n acara akan
 * dicetak, m dilewati", dan `[data-peringatan-cetak]` tampil bila n = 0.
 * Tombol unduh tetap menyala; server menolak dengan pesan bila tidak ada
 * yang bisa dicetak. Tanpa skrip, hitungan awal dari server tetap tampil.
 */
(function () {
    'use strict';

    var form = document.getElementById('pilih-buku-acara');
    var hitung = form ? form.querySelector('[data-hitung-cetak]') : null;
    if (!hitung) {
        return;
    }
    var peringatan = form.querySelector('[data-peringatan-cetak]');

    function dicentang(nama) {
        var kotak = form.querySelector('input[type="checkbox"][name="' + nama + '"]');
        return kotak ? kotak.checked : false;
    }

    function tulis() {
        var kunci = (dicentang('selesai') ? '1' : '0') + (dicentang('lewati') ? '1' : '0');
        var cetak = 0;
        var semua = 0;

        Array.prototype.forEach.call(form.querySelectorAll('[data-hari-buku]'), function (hari) {
            var centang = hari.querySelector('input[name="hari[]"]');
            var jumlah = {};
            if (!centang || !centang.checked) {
                return;
            }
            try {
                jumlah = JSON.parse(hari.getAttribute('data-cetak') || '{}');
            } catch (e) {
                jumlah = {};
            }
            semua += parseInt(hari.getAttribute('data-semua'), 10) || 0;
            cetak += parseInt(jumlah[kunci], 10) || 0;
        });

        hitung.textContent = cetak + ' acara akan dicetak, ' + (semua - cetak) + ' dilewati';
        if (peringatan) {
            peringatan.hidden = cetak > 0;
        }
    }

    form.addEventListener('change', tulis);
    tulis();
}());
