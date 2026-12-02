/*
 * Tambahan tabel sisi server untuk Rekap dan Riwayat (F12-07, K203).
 *
 * Tabelnya dibuat tabel-admin.js (<table data-tabel-admin>). Skrip ini
 * dimuat sesudahnya (bagian `skrip`) dan menambah:
 * - data-pdf="#id-tautan" pada <table>: alamat unduhan PDF selalu membawa
 *   saringan, pencarian, dan urutan yang sama dengan alamat Excel
 *   (data-excel), yang diperbarui tabel-admin.js;
 * - <tfoot data-jumlah> dengan sel <td data-kolom="…" data-bentuk="…">:
 *   baris jumlah dari `jumlah` di jawaban JSON (jumlah semua baris yang
 *   cocok, bukan hanya halaman ini); disembunyikan bila `jumlah` kosong;
 * - bentuk kolom `statusRekap`: lencana Lunas/Menunggu dari label status.
 */
(function () {
    'use strict';

    if (!window.TabelAdmin) {
        return;
    }

    var bentuk = window.TabelAdmin.bentuk;

    bentuk.statusRekap = function (nilai, baris) {
        var kode = String(nilai || '').toLowerCase();
        return bentuk.status(kode === 'lunas' || kode === 'menunggu' ? kode : nilai, baris);
    };

    function isiJumlah(kaki, jumlah) {
        kaki.hidden = !jumlah;
        if (!jumlah) {
            return;
        }
        kaki.querySelectorAll('td[data-kolom]').forEach(function (sel) {
            var nilai = jumlah[sel.getAttribute('data-kolom')];
            var fungsi = bentuk[sel.getAttribute('data-bentuk')] || bentuk.teks;
            sel.innerHTML = nilai === undefined || nilai === null ? '' : fungsi(nilai);
        });
    }

    function samakanPdf(excel, pdf) {
        if (!excel || !pdf) {
            return;
        }
        var kueri = (excel.getAttribute('href') || '').split('?')[1] || '';
        var dasar = (pdf.getAttribute('href') || '').split('?')[0];
        pdf.setAttribute('href', dasar + (kueri ? '?' + kueri : ''));
    }

    function pilih(pemilih) {
        return pemilih ? document.querySelector(pemilih) : null;
    }

    function siapkan(tabel) {
        var dt = tabel.id ? window.TabelAdmin.tabel('#' + tabel.id) : null;
        if (!dt) {
            return;
        }
        var kaki = tabel.querySelector('tfoot[data-jumlah]');
        var excel = pilih(tabel.getAttribute('data-excel'));
        var pdf = pilih(tabel.getAttribute('data-pdf'));
        var formulir = pilih(tabel.getAttribute('data-saringan'));

        if (kaki) {
            kaki.hidden = true;
            dt.on('xhr.dt', function (e, pengaturan, json) {
                isiJumlah(kaki, json && json.jumlah);
            });
        }
        if (pdf) {
            dt.on('draw.dt', function () {
                samakanPdf(excel, pdf);
            });
            if (formulir) {
                // Dipasang setelah pendengar tabel-admin.js, jadi alamat Excel sudah baru.
                formulir.addEventListener('change', function () {
                    samakanPdf(excel, pdf);
                });
            }
        }
    }

    function mulai() {
        document.querySelectorAll('table[data-tabel-admin]').forEach(siapkan);
    }

    // Didaftarkan setelah tabel-admin.js, jadi tabel sudah dibuat saat ini berjalan.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulai);
    } else {
        mulai();
    }
}());
