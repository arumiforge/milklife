/*
 * Lipat sidebar panel admin ke ikon saja (F15-37, K305 butir 1).
 *
 * Dimuat di `<head>` tata letak `admin_tw` (bukan di akhir `<body>`), supaya
 * pilihan terakhir langsung dipasang sebagai atribut `data-sidebar-lipat`
 * pada `<html>` sebelum halaman tampil, tanpa sidebar yang berkedip. Gaya
 * lipatnya di blok F15-37 `masukan.css` dan hanya berlaku di layar lebar;
 * laci ponsel tidak terpengaruh.
 *
 * Tombol `[data-lipat-sidebar]` di kepala halaman membalik keadaannya dan
 * memperbarui `aria-pressed`. Pilihan disimpan di localStorage
 * (`menu-admin-sidebar`, nilai `lipat` atau `buka`). localStorage bisa tidak
 * ada atau menolak (mode privat, situs diblokir), jadi setiap baca dan tulis
 * dibungkus try/catch; tanpa penyimpanan sidebar tetap bisa dilipat, hanya
 * tidak diingat.
 */
(function () {
    'use strict';

    var KUNCI_SIMPAN = 'menu-admin-sidebar';
    var akar = document.documentElement;

    function baca() {
        try {
            return window.localStorage.getItem(KUNCI_SIMPAN) === 'lipat';
        } catch (e) {
            return false;
        }
    }

    function simpan(lipat) {
        try {
            window.localStorage.setItem(KUNCI_SIMPAN, lipat ? 'lipat' : 'buka');
        } catch (e) {
            // Tidak bisa menyimpan: sidebar tetap jalan tanpa diingat.
        }
    }

    function atur(lipat) {
        if (lipat) {
            akar.setAttribute('data-sidebar-lipat', '');
        } else {
            akar.removeAttribute('data-sidebar-lipat');
        }

        Array.prototype.forEach.call(document.querySelectorAll('[data-lipat-sidebar]'), function (tombol) {
            tombol.setAttribute('aria-pressed', lipat ? 'true' : 'false');
        });
    }

    atur(baca());

    function pasang() {
        atur(akar.hasAttribute('data-sidebar-lipat'));

        Array.prototype.forEach.call(document.querySelectorAll('[data-lipat-sidebar]'), function (tombol) {
            tombol.addEventListener('click', function () {
                var lipat = !akar.hasAttribute('data-sidebar-lipat');
                atur(lipat);
                simpan(lipat);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasang);
    } else {
        pasang();
    }
}());
