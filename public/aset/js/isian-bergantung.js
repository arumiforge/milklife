/*
 * Isian yang bergantung pada pilihan lain di formulir yang sama (F18-03, K394).
 *
 * - `data-baca-saja-bila="nama=nilai"`: isian menjadi `readonly` selama
 *   pilihan `nama` (radio atau select) bernilai `nilai`, dan bisa diisi lagi
 *   bila pilihannya lain. Isian `readonly` tetap terkirim, jadi nilai lamanya
 *   tetap tersimpan (Poin per peringkat saat metode Medali, `pengaturan/hasil`).
 * - `data-tampil-bila="nama=nilai"`: bagian ini tampil hanya selama pilihan
 *   `nama` bernilai `nilai` (keterangan Medali; isian "Jalur lain" di
 *   Tahap dasbor). Saat bagian ini baru tampil karena pilihan diganti, isian
 *   pertamanya difokus.
 *
 * Keadaan awal ditulis server, jadi skrip ini hanya bekerja saat pilihan
 * diganti.
 */
(function () {
    'use strict';

    var syarat = function (el, atribut) {
        var teks = el.getAttribute(atribut) || '';
        var i = teks.indexOf('=');

        return i < 0 ? null : { nama: teks.slice(0, i), nilai: teks.slice(i + 1) };
    };

    var nilaiPilihan = function (form, nama) {
        var kendali = form.elements.namedItem(nama);

        return kendali ? kendali.value : '';
    };

    document.addEventListener('change', function (e) {
        var form = e.target.form;
        var nama = e.target.name;

        if (!form || !nama) {
            return;
        }

        form.querySelectorAll('[data-baca-saja-bila]').forEach(function (isian) {
            var s = syarat(isian, 'data-baca-saja-bila');

            if (s && s.nama === nama) {
                isian.readOnly = nilaiPilihan(form, nama) === s.nilai;
            }
        });

        form.querySelectorAll('[data-tampil-bila]').forEach(function (bagian) {
            var s = syarat(bagian, 'data-tampil-bila');

            if (!s || s.nama !== nama) {
                return;
            }

            var tampil = nilaiPilihan(form, nama) === s.nilai;
            var baru = tampil && bagian.hidden;

            bagian.hidden = !tampil;

            if (baru) {
                var isian = bagian.querySelector('input, select, textarea');

                if (isian) {
                    isian.focus();
                }
            }
        });
    });
}());
