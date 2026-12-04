/*
 * Cetak nomor atlet (BIB) (F13-01, K216): `admin/nomor-atlet/cetak`.
 *
 * 1. Bentuk kolom `unduhBib` untuk `tabel-admin.js`: dua tombol unduh ikon saja per
 *    sekolah, "Gambar (ZIP JPG)" dan "PDF", disalin dari
 *    `<template id="templat-unduh-bib">` (dibuat server, jadi kelas dan
 *    ikonnya ikut tw.css dan sprite). `__KUNCI__` diganti kunci sekolah
 *    (NPSN atau p<id>) dan `__NAMA__` nama sekolah yang sudah di-escape.
 *
 * 2. Gambar contoh BIB (`#contoh-bib`): tulisan "Membuat gambar contoh…" di
 *    belakang gambar terlihat selama gambar dimuat. Setelah gambar tampil,
 *    tulisan itu disembunyikan dari pembaca layar. Bila gagal dimuat, gambar
 *    disembunyikan dan tulisan diganti pesan dengan tombol "Coba lagi"
 *    (memuat ulang gambar dengan alamat baru supaya tidak diambil dari cache).
 */
(function () {
    'use strict';

    // ---------- 1. Tombol unduh per sekolah ----------
    var templat = document.getElementById('templat-unduh-bib');

    if (window.TabelAdmin && templat) {
        var html = templat.innerHTML.trim();

        window.TabelAdmin.bentuk.unduhBib = function (kunci, baris) {
            return html
                .replace(/__KUNCI__/g, encodeURIComponent(String(kunci)))
                .replace(/__NAMA__/g, window.TabelAdmin.escape(baris && baris.nama));
        };
    }

    // ---------- 2. Gambar contoh ----------
    var gambar = document.getElementById('contoh-bib');
    var wadah = gambar ? gambar.closest('[data-contoh-wadah]') : null;

    if (!gambar || !wadah) {
        return;
    }

    var keadaan = wadah.querySelector('[data-contoh-keadaan]');
    var pesan = wadah.querySelector('[data-contoh-pesan]');
    var ulang = wadah.querySelector('[data-contoh-ulang]');
    var alamat = gambar.getAttribute('src');
    var percobaan = 0;

    function berhasil() {
        gambar.hidden = false;
        keadaan.setAttribute('aria-hidden', 'true');
        ulang.hidden = true;
    }

    function gagal() {
        gambar.hidden = true;
        // Wadah tetap setinggi BIB supaya pesan tidak membuat halaman melompat.
        wadah.classList.add('aspect-[2480/1754]');
        keadaan.removeAttribute('aria-hidden');
        pesan.textContent = 'Gambar contoh belum bisa dimuat. Tekan Coba lagi. Bila tetap gagal, '
            + 'unggah ulang latar atau hapus latar, lalu simpan tampilan.';
        ulang.hidden = false;
    }

    gambar.addEventListener('load', berhasil);
    gambar.addEventListener('error', gagal);

    ulang.addEventListener('click', function () {
        percobaan += 1;
        pesan.textContent = 'Membuat gambar contoh…';
        ulang.hidden = true;
        gambar.hidden = false;
        gambar.setAttribute('src', alamat + (alamat.indexOf('?') === -1 ? '?' : '&') + 'ulang=' + percobaan);
    });

    // Gambar bisa sudah selesai (atau gagal) sebelum skrip ini berjalan.
    if (gambar.complete) {
        if (gambar.naturalWidth > 0) {
            berhasil();
        } else {
            gagal();
        }
    }
}());
