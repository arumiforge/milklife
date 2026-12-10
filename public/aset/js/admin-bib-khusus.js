/*
 * Halaman BIB khusus (K268), `admin/bib-khusus`.
 *
 * Formulir buat (`#formulir-bib-khusus`):
 * - Tombol "Tambah baris" (`[data-tambah-baris]`) menyalin templat
 *   `[data-templat-baris]` (`__i__` diganti nomor baris baru), mengisi
 *   sekolah dan kelompok umur dari baris terakhir yang KU-nya sudah dipilih,
 *   lalu memfokus nama.
 *   Paling banyak `data-baris-maks` baris.
 * - Tombol x (`[data-hapus-baris]`) menghapus baris itu bila masih ada
 *   lebih dari satu baris. Nomor "Nama 1, 2, …" diperbarui.
 *
 * Daftar (`#tabel-bib-khusus`, tabel berhalaman `data-tabel-klien`):
 * - Kotak centang `[data-pilih-bib]` milik formulir ZIP `#pilih-bib-khusus`.
 *   Karena baris di halaman lain tabel tidak selalu ada di DOM, saat dikirim
 *   skrip ini membuat alamat ZIP dari semua baris yang dicentang
 *   (`TabelAdmin.semuaBaris()`), dan menyalin pilihan ke `id[]` tersembunyi
 *   di formulir hapus `#hapus-pilihan-bib-khusus` (tampil hanya dengan
 *   JavaScript, lalu ditanyakan `konfirmasi.js`).
 * - Tombol `[data-butuh-pilihan]` nonaktif selama belum ada yang dicentang;
 *   `[data-jumlah-pilihan]` menyebut berapa yang dipilih.
 *
 * Tanpa JavaScript: tiga baris formulir, centang + ZIP tetap jalan, hapus
 * per baris tetap jalan.
 */
(function () {
    'use strict';

    // ---------- Formulir beberapa nama ----------
    var formulir = document.getElementById('formulir-bib-khusus');

    if (formulir) {
        var daftar = formulir.querySelector('[data-daftar-baris]');
        var templat = formulir.querySelector('[data-templat-baris]');
        var tambah = formulir.querySelector('[data-tambah-baris]');
        var pesan = formulir.querySelector('[data-pesan-baris]');
        var maks = parseInt(daftar.getAttribute('data-baris-maks'), 10) || 50;
        var berikut = daftar.children.length;

        var semuaBaris = function () {
            return Array.prototype.slice.call(daftar.querySelectorAll('[data-baris]'));
        };

        var rapikan = function () {
            var baris = semuaBaris();

            baris.forEach(function (li, i) {
                var nomor = li.querySelector('[data-nomor-baris]');
                var hapus = li.querySelector('[data-hapus-baris]');

                if (nomor) {
                    nomor.textContent = String(i + 1);
                }

                if (hapus) {
                    hapus.hidden = baris.length <= 1;
                    hapus.querySelector('.sr-only').textContent = 'Hapus baris nama ' + (i + 1);
                }
            });

            tambah.disabled = baris.length >= maks;
            pesan.textContent = baris.length >= maks ? 'Sudah ' + maks + ' baris, batas sekali buat.' : '';
        };

        tambah.hidden = false;
        rapikan();

        tambah.addEventListener('click', function () {
            if (semuaBaris().length >= maks) {
                return;
            }

            // Salin dari baris terakhir yang kelompok umurnya sudah dipilih.
            var sebelum = semuaBaris().reverse().filter(function (li) {
                var ku = li.querySelector('[data-isian="ku"]');
                return ku && ku.value !== '';
            })[0];
            var wadah = document.createElement('div');
            wadah.innerHTML = templat.innerHTML.replace(/__i__/g, String(berikut));
            berikut++;

            var baru = wadah.querySelector('[data-baris]');
            daftar.appendChild(baru);

            if (sebelum) {
                ['sekolah', 'ku'].forEach(function (kolom) {
                    var dari = sebelum.querySelector('[data-isian="' + kolom + '"]');
                    var ke = baru.querySelector('[data-isian="' + kolom + '"]');

                    if (dari && ke) {
                        ke.value = dari.value;
                    }
                });
            }

            rapikan();
            baru.querySelector('[data-isian="nama"]').focus();
        });

        daftar.addEventListener('click', function (peristiwa) {
            var tombol = peristiwa.target.closest('[data-hapus-baris]');

            if (!tombol || semuaBaris().length <= 1) {
                return;
            }

            var li = tombol.closest('[data-baris]');
            var baris = semuaBaris();
            var tetangga = baris[baris.indexOf(li) + 1] || baris[baris.indexOf(li) - 1];
            li.remove();
            rapikan();

            if (tetangga) {
                tetangga.querySelector('[data-isian="nama"]').focus();
            }
        });
    }

    // ---------- Pilihan di daftar ----------
    var tabel = document.getElementById('tabel-bib-khusus');
    var formZip = document.getElementById('pilih-bib-khusus');
    var formHapus = document.getElementById('hapus-pilihan-bib-khusus');

    if (!tabel || !formZip || !formHapus) {
        return;
    }

    var semuaKotak = function () {
        var baris = window.TabelAdmin && window.TabelAdmin.semuaBaris ? window.TabelAdmin.semuaBaris(tabel) : null;
        var kotak = [];

        (baris || Array.prototype.slice.call(tabel.querySelectorAll('tbody tr'))).forEach(function (tr) {
            Array.prototype.push.apply(kotak, tr.querySelectorAll('input[data-pilih-bib]'));
        });

        return kotak;
    };

    var terpilih = function () {
        return semuaKotak().filter(function (k) { return k.checked; }).map(function (k) { return k.value; });
    };

    var jumlah = document.querySelector('[data-jumlah-pilihan]');
    var tombolPilihan = document.querySelectorAll('[data-butuh-pilihan]');

    var perbarui = function () {
        var n = terpilih().length;

        tombolPilihan.forEach(function (t) { t.disabled = n === 0; });
        jumlah.textContent = n === 0 ? 'Centang BIB untuk mengunduh ZIP atau menghapus beberapa BIB sekaligus.' : n + ' BIB dipilih.';
    };

    formHapus.hidden = false;
    perbarui();

    document.addEventListener('change', function (peristiwa) {
        if (peristiwa.target.matches && peristiwa.target.matches('input[data-pilih-bib], [data-centang-semua]')) {
            window.setTimeout(perbarui, 0);
        }
    });

    formZip.addEventListener('submit', function (peristiwa) {
        var id = terpilih();
        peristiwa.preventDefault();

        if (id.length === 0) {
            return;
        }

        var alamat = formZip.action + '?' + id.map(function (n) { return 'id%5B%5D=' + encodeURIComponent(n); }).join('&');
        // Unduh di latar dengan kotak kemajuan bila tersedia (K374).
        if (window.ProsesBerkas) {
            window.ProsesBerkas.unduh(alamat);
        } else {
            window.location.href = alamat;
        }
    });

    formHapus.addEventListener('submit', function () {
        formHapus.querySelectorAll('input[data-id-terpilih]').forEach(function (k) { k.remove(); });

        terpilih().forEach(function (n) {
            var kotak = document.createElement('input');
            kotak.type = 'hidden';
            kotak.name = 'id[]';
            kotak.value = n;
            kotak.setAttribute('data-id-terpilih', '');
            formHapus.appendChild(kotak);
        });
    });
})();
