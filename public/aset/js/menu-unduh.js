/*
 * Tombol Unduh bermenu (`komponen('menu_unduh')`, K305 butir 5, F15-38).
 * Dimuat tata letak admin.
 *
 * - Klik, Enter, Spasi, atau panah bawah pada tombol membuka menu dan memfokus
 *   pilihan pertama; panah atas/bawah, Home, dan End berpindah pilihan; Esc
 *   menutup dan kembali ke tombol; Tab atau klik di luar menutup.
 * - Pilihan PDF kertas lain (`data-kertas-dari`) disusun ulang dari alamat
 *   pilihan PDF sebelumnya (`data-kertas-dasar`) setiap kali menu dibuka, jadi
 *   saringan tabel yang mengubah `href` pilihan bawaan tetap ikut.
 * - Menu `position: fixed` di bawah tombol, rata kanan (di atasnya bila ruang
 *   bawah kurang), jadi tidak terpotong wadah bergeser.
 */
(function () {
    'use strict';

    var JARAK = 4;
    var TEPI = 8;
    var terbuka = null;

    function bagian(wadah) {
        return {
            pemicu: wadah.querySelector('[data-menu-unduh-pemicu]'),
            menu: wadah.querySelector('[data-menu-unduh-isi]')
        };
    }

    function pilihan(menu) {
        return Array.prototype.slice.call(menu.querySelectorAll('[role="menuitem"]'));
    }

    function alamatKertas(href, kertas) {
        try {
            var alamat = new URL(href, window.location.href);
            alamat.searchParams.set('kertas', kertas);
            return alamat.href;
        } catch (e) {
            return href;
        }
    }

    function segarkan(menu) {
        var dasar = null;
        pilihan(menu).forEach(function (a) {
            if (a.hasAttribute('data-kertas-dasar')) {
                dasar = a;
            } else if (a.hasAttribute('data-kertas-dari') && dasar && dasar.getAttribute('href')) {
                a.setAttribute('href', alamatKertas(dasar.getAttribute('href'), a.getAttribute('data-kertas')));
            }
        });
    }

    function letakkan(wadah) {
        var b = bagian(wadah);
        var kotak = b.pemicu.getBoundingClientRect();
        var lebar = b.menu.offsetWidth;
        var tinggi = b.menu.offsetHeight;
        var kiri = kotak.right - lebar;
        var atas = kotak.bottom + JARAK;

        if (kiri < TEPI) {
            kiri = Math.min(kotak.left, window.innerWidth - lebar - TEPI);
        }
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
        var b = bagian(terbuka);
        b.menu.hidden = true;
        b.pemicu.setAttribute('aria-expanded', 'false');
        terbuka = null;
        if (kembaliKeTombol) {
            b.pemicu.focus();
        }
    }

    function buka(wadah, fokusAkhir) {
        var b = bagian(wadah);
        tutup(false);
        segarkan(b.menu);
        b.menu.hidden = false;
        b.pemicu.setAttribute('aria-expanded', 'true');
        terbuka = wadah;
        letakkan(wadah);
        var daftar = pilihan(b.menu);
        if (daftar.length) {
            daftar[fokusAkhir ? daftar.length - 1 : 0].focus();
        }
    }

    function pindah(menu, dari, langkah) {
        var daftar = pilihan(menu);
        if (!daftar.length) {
            return;
        }
        var ke = langkah === 'awal' ? 0 : langkah === 'akhir' ? daftar.length - 1
            : (daftar.indexOf(dari) + langkah + daftar.length) % daftar.length;
        daftar[ke].focus();
    }

    document.addEventListener('click', function (e) {
        var pemicu = e.target.closest ? e.target.closest('[data-menu-unduh-pemicu]') : null;
        if (pemicu) {
            var wadah = pemicu.closest('[data-menu-unduh]');
            e.preventDefault();
            if (terbuka === wadah) {
                tutup(false);
            } else {
                buka(wadah, false);
            }
            return;
        }
        if (terbuka && !terbuka.contains(e.target)) {
            tutup(false);
        } else if (terbuka && e.target.closest && e.target.closest('[role="menuitem"]')) {
            // Unduhan berjalan; menu ditutup supaya tidak tertinggal terbuka.
            window.setTimeout(function () { tutup(false); }, 0);
        }
    });

    document.addEventListener('keydown', function (e) {
        var pemicu = e.target.closest ? e.target.closest('[data-menu-unduh-pemicu]') : null;
        if (pemicu && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault();
            buka(pemicu.closest('[data-menu-unduh]'), e.key === 'ArrowUp');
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
        } else if (e.key === ' ') {
            e.preventDefault();
            e.target.click();
        }
    });

    window.addEventListener('resize', function () { tutup(false); });
    window.addEventListener('scroll', function () {
        if (terbuka) {
            letakkan(terbuka);
        }
    }, true);
}());
