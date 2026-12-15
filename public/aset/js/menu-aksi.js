/*
 * Menu aksi ⋮ (`komponen('menu_aksi')`, F18-07, K391 butir 2). Dimuat halaman
 * yang memakai komponennya.
 *
 * Tanpa skrip, `<details>` sudah bisa dibuka dan butirnya dicapai dengan Tab.
 * Skrip ini menjadikannya menu seperti contoh F18-04 (K415):
 * - `role="menu"` dan `role="menuitem"` (tabindex -1) dipasang; menu melayang
 *   `position: fixed` rata kanan di bawah tombol, di atasnya bila ruang bawah
 *   kurang, jadi tidak terpotong wadah tabel yang bergeser.
 * - Klik, Enter, Spasi, atau panah bawah pada tombol membuka menu dan memfokus
 *   butir pertama (panah atas: butir terakhir); panah atas/bawah, Home, End
 *   berpindah butir (butir nonaktif dilewati); Esc menutup dan kembali ke
 *   tombol; Tab, klik di luar, atau ubah ukuran jendela menutup. Saat
 *   digulir, menu ikut tombolnya.
 * - Butir yang dipilih menutup menu. Formulir berkonfirmasi tetap ditangani
 *   `konfirmasi.js`.
 */
(function () {
    'use strict';

    var JARAK = 4;
    var TEPI = 8;
    var terbuka = null;

    function bagian(wadah) {
        return {
            pemicu: wadah.querySelector('[data-menu-aksi-pemicu]'),
            menu: wadah.querySelector('[data-menu-aksi-isi]')
        };
    }

    function butir(menu) {
        return Array.prototype.filter.call(menu.querySelectorAll('[data-menu-aksi-butir]'), function (b) {
            return !b.disabled;
        });
    }

    function siapkan(wadah) {
        if (wadah.hasAttribute('data-menu-aksi-siap')) {
            return;
        }
        var b = bagian(wadah);
        if (!b.pemicu || !b.menu) {
            return;
        }
        wadah.open = false;
        wadah.setAttribute('data-menu-aksi-siap', '');
        b.pemicu.setAttribute('aria-haspopup', 'menu');
        b.pemicu.setAttribute('aria-expanded', 'false');
        b.menu.setAttribute('role', 'menu');
        b.menu.setAttribute('aria-label', b.pemicu.getAttribute('aria-label') || '');
        Array.prototype.forEach.call(b.menu.querySelectorAll('[data-menu-aksi-butir]'), function (el) {
            el.setAttribute('role', 'menuitem');
            el.setAttribute('tabindex', '-1');
            if (el.disabled) {
                el.setAttribute('aria-disabled', 'true');
            }
        });
    }

    function letakkan(wadah) {
        var b = bagian(wadah);
        var kotak = b.pemicu.getBoundingClientRect();
        b.menu.style.left = '0px';
        b.menu.style.top = '0px';
        var lebar = b.menu.offsetWidth;
        var tinggi = b.menu.offsetHeight;
        var kiri = Math.min(Math.max(TEPI, kotak.right - lebar), window.innerWidth - lebar - TEPI);
        var atas = kotak.bottom + JARAK;

        if (atas + tinggi > window.innerHeight - TEPI && kotak.top - JARAK - tinggi >= TEPI) {
            atas = kotak.top - JARAK - tinggi;
        }
        b.menu.style.left = Math.max(TEPI, kiri) + 'px';
        b.menu.style.top = atas + 'px';
    }

    function tutup(kembaliKeTombol) {
        if (!terbuka) {
            return;
        }
        var wadah = terbuka;
        var b = bagian(wadah);
        terbuka = null;
        wadah.open = false;
        b.pemicu.setAttribute('aria-expanded', 'false');
        if (kembaliKeTombol) {
            b.pemicu.focus();
        }
    }

    function buka(wadah, fokusAkhir) {
        var b = bagian(wadah);
        tutup(false);
        wadah.open = true;
        b.pemicu.setAttribute('aria-expanded', 'true');
        terbuka = wadah;
        letakkan(wadah);
        var daftar = butir(b.menu);
        if (daftar.length) {
            daftar[fokusAkhir ? daftar.length - 1 : 0].focus();
        } else {
            b.menu.setAttribute('tabindex', '-1');
            b.menu.focus();
        }
    }

    function pindah(menu, dari, langkah) {
        var daftar = butir(menu);
        if (!daftar.length) {
            return;
        }
        var ke = langkah === 'awal' ? 0 : langkah === 'akhir' ? daftar.length - 1
            : (daftar.indexOf(dari) + langkah + daftar.length) % daftar.length;
        daftar[ke].focus();
    }

    function siapkanSemua() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-menu-aksi]'), siapkan);
    }

    document.addEventListener('click', function (e) {
        var pemicu = e.target.closest ? e.target.closest('[data-menu-aksi-pemicu]') : null;
        if (pemicu) {
            var wadah = pemicu.closest('[data-menu-aksi]');
            siapkan(wadah);
            // `<details>` tidak dibuka-tutup sendiri; skrip ini yang mengatur.
            e.preventDefault();
            if (terbuka === wadah) {
                tutup(false);
            } else {
                buka(wadah, false);
            }
            return;
        }
        if (!terbuka) {
            return;
        }
        if (!bagian(terbuka).menu.contains(e.target)) {
            tutup(false);
            return;
        }
        var pilih = e.target.closest ? e.target.closest('[data-menu-aksi-butir]') : null;
        if (pilih && !pilih.disabled) {
            // Setelah tautan atau formulir (dan jendela konfirmasinya) berjalan.
            window.setTimeout(function () { tutup(false); }, 0);
        }
    });

    document.addEventListener('keydown', function (e) {
        var pemicu = e.target.closest ? e.target.closest('[data-menu-aksi-pemicu]') : null;
        if (pemicu && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            var wadah = pemicu.closest('[data-menu-aksi]');
            e.preventDefault();
            siapkan(wadah);
            buka(wadah, e.key === 'ArrowUp');
            return;
        }
        if (!terbuka) {
            return;
        }
        var menu = bagian(terbuka).menu;
        if (!menu.contains(e.target)) {
            if (e.key === 'Escape') {
                tutup(true);
            }
            return;
        }
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            pindah(menu, e.target, 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            pindah(menu, e.target, -1);
        } else if (e.key === 'Home') {
            e.preventDefault();
            pindah(menu, e.target, 'awal');
        } else if (e.key === 'End') {
            e.preventDefault();
            pindah(menu, e.target, 'akhir');
        } else if (e.key === 'Escape') {
            e.preventDefault();
            tutup(true);
        } else if (e.key === 'Tab') {
            tutup(false);
        } else if (e.key === ' ' && e.target.tagName === 'A') {
            e.preventDefault();
            e.target.click();
        }
    });

    window.addEventListener('resize', function () { tutup(false); });
    // Saat halaman atau tabel digulir, menu ikut tombolnya.
    window.addEventListener('scroll', function (e) {
        if (terbuka && !bagian(terbuka).menu.contains(e.target)) {
            letakkan(terbuka);
        }
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', siapkanSemua);
    } else {
        siapkanSemua();
    }
}());
