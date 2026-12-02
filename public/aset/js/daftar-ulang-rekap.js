/*
 * Rekap kehadiran daftar ulang (F12-01, K195).
 *
 * - Bentuk kolom tambahan untuk `tabel-admin.js`: `statusDaftarUlang`
 *   (sudah/belum ambil BIB) dan `keadaanIkut` (Ikut, Tidak ikut, belum
 *   diverifikasi).
 * - Tautan unduh lain bertanda `data-ikut-saringan="#excel-…"` (PDF, daftar
 *   hadir) memakai saringan, pencarian, dan urutan yang sama dengan tautan
 *   Excel tabelnya, yang alamatnya diperbarui `tabel-admin.js`.
 */
(function () {
    'use strict';

    if (!window.TabelAdmin) {
        return;
    }

    var LENCANA = {
        hijau: 'inline-flex items-center rounded-md bg-green-100 px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap text-green-800',
        oranye: 'inline-flex items-center rounded-md bg-oranye-100 px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap text-oranye-800',
        merah: 'inline-flex items-center rounded-md bg-red-100 px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap text-red-800',
        kuning: 'inline-flex items-center rounded-md bg-yellow-100 px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap text-yellow-800'
    };

    function lencana(teks, warna) {
        return '<span class="' + LENCANA[warna] + '">' + teks + '</span>';
    }

    window.TabelAdmin.bentuk.statusDaftarUlang = function (nilai) {
        return nilai === 'sudah' ? lencana('Sudah', 'hijau') : lencana('Belum', 'oranye');
    };

    window.TabelAdmin.bentuk.keadaanIkut = function (nilai) {
        if (nilai === 'ikut') {
            return lencana('Ikut', 'hijau');
        }

        return nilai === 'tidak' ? lencana('Tidak ikut', 'merah') : lencana('Belum diverifikasi', 'kuning');
    };

    document.querySelectorAll('a[data-ikut-saringan]').forEach(function (tautan) {
        var dasar = tautan.getAttribute('href').split('?')[0];

        function perbarui() {
            var sumber = document.querySelector(tautan.getAttribute('data-ikut-saringan'));
            var kueri = sumber ? (sumber.getAttribute('href') || '').split('?')[1] : '';

            tautan.setAttribute('href', dasar + (kueri ? '?' + kueri : ''));
        }

        ['pointerdown', 'focus', 'click'].forEach(function (peristiwa) {
            tautan.addEventListener(peristiwa, perbarui);
        });
    });
}());
