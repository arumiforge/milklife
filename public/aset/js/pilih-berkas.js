/*
 * Nama berkas di kotak pilih berkas panel (K394, `komponen('pilih_berkas')`).
 * Dimuat tata letak admin (`admin_tw`).
 *
 * Setelah berkas dipilih, "Belum ada berkas dipilih" diganti nama berkasnya
 * (beberapa berkas: "3 berkas dipilih"). Teks kembali semula bila pilihan
 * dikosongkan, formulirnya di-reset, atau skrip lain mengosongkan kotaknya
 * lalu memicu `change`. Skrip yang mengosongkan kotak tanpa `change` dapat
 * memanggil `PilihBerkas.segarkan(kotak)`.
 *
 * Tanpa skrip, kotak tetap bisa dipakai dan formulir tetap terkirim; hanya
 * nama berkasnya yang tidak tampil.
 */
(function () {
    'use strict';

    function segarkan(kotak) {
        var wadah = kotak && kotak.closest ? kotak.closest('[data-pilih-berkas]') : null;
        var nama = wadah ? wadah.querySelector('[data-pilih-berkas-nama]') : null;

        if (!nama) {
            return;
        }

        var berkas = kotak.files || [];
        var teks = nama.getAttribute('data-kosong') || 'Belum ada berkas dipilih';

        if (berkas.length === 1) {
            teks = berkas[0].name;
        } else if (berkas.length > 1) {
            teks = berkas.length.toLocaleString('id-ID') + ' berkas dipilih';
        }

        nama.textContent = teks;
        nama.title = berkas.length > 0 ? teks : '';
        nama.classList.toggle('text-gray-900', berkas.length > 0);
        nama.classList.toggle('font-medium', berkas.length > 0);
        nama.classList.toggle('text-gray-600', berkas.length === 0);
    }

    document.addEventListener('change', function (peristiwa) {
        var kotak = peristiwa.target;

        if (kotak instanceof HTMLInputElement && kotak.type === 'file') {
            segarkan(kotak);
        }
    });

    // `reset` terjadi sebelum isian dikosongkan; baca setelahnya.
    document.addEventListener('reset', function (peristiwa) {
        var formulir = peristiwa.target;

        window.setTimeout(function () {
            formulir.querySelectorAll('[data-pilih-berkas] input[type="file"]').forEach(segarkan);
        }, 0);
    });

    // Kembali lewat tombol Kembali peramban: isian berkas bisa masih terisi.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-pilih-berkas] input[type="file"]').forEach(segarkan);
    });

    window.PilihBerkas = { segarkan: segarkan };
}());
