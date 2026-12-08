/*
 * Tombol Unduh bermenu (`komponen('menu_unduh')`, K305 butir 5, F15-38).
 * Dimuat tata letak admin.
 *
 * - Klik, Enter, Spasi, atau panah bawah pada tombol membuka menu dan memfokus
 *   pilihan pertama; panah atas/bawah, Home, dan End berpindah pilihan; Esc
 *   menutup dan kembali ke tombol; Tab atau klik di luar menutup.
 * - Pilihan kertas PDF (`[data-kertas]`, A4 atau F4) di atas menu: pilihan
 *   terakhir disimpan di `localStorage` (`milklife-kertas-pdf`, sama dengan
 *   `tombol-pdf.js`); tanpa simpanan, kertas bawaan menu
 *   (`data-kertas-bawaan`). `?kertas=` baru dipasang ke alamat PDF saat
 *   diklik, jadi saringan tabel yang mengubah `href` tetap ikut.
 * - Menu `position: fixed` di bawah tombol, rata kanan (di atasnya bila ruang
 *   bawah kurang), jadi tidak terpotong wadah bergeser.
 */
(function () {
    'use strict';

    var JARAK = 4;
    var TEPI = 8;
    var KUNCI = 'milklife-kertas-pdf';
    var KERTAS = ['f4', 'a4'];
    var terbuka = null;

    function bacaPilihan() {
        try {
            var nilai = window.localStorage.getItem(KUNCI);
            return KERTAS.indexOf(nilai) === -1 ? null : nilai;
        } catch (e) {
            return null;
        }
    }

    function simpanPilihan(kertas) {
        try {
            window.localStorage.setItem(KUNCI, kertas);
        } catch (e) {
            // Penyimpanan diblokir: pilihan tidak diingat.
        }
    }

    function bagian(wadah) {
        return {
            pemicu: wadah.querySelector('[data-menu-unduh-pemicu]'),
            menu: wadah.querySelector('[data-menu-unduh-isi]')
        };
    }

    function pilihan(menu) {
        return Array.prototype.slice.call(menu.querySelectorAll('[role="menuitem"], [role="menuitemradio"]'));
    }

    function tandaiKertas(wadah, kertas) {
        Array.prototype.forEach.call(wadah.querySelectorAll('[data-kertas]'), function (t) {
            t.setAttribute('aria-checked', t.getAttribute('data-kertas') === kertas ? 'true' : 'false');
        });
    }

    function kertasTerpilih(wadah) {
        var t = wadah.querySelector('[data-kertas][aria-checked="true"]');
        return t ? t.getAttribute('data-kertas') : (wadah.getAttribute('data-kertas-bawaan') || 'a4');
    }

    function segarkan(wadah) {
        tandaiKertas(wadah, bacaPilihan() || wadah.getAttribute('data-kertas-bawaan') || 'a4');
    }

    /** Pasang `?kertas=` pilihan ke alamat PDF tepat sebelum diunduh. */
    function pasangKertas(wadah, tautan) {
        var href = tautan.getAttribute('href');
        if (!href) {
            return;
        }
        try {
            var alamat = new URL(href, window.location.href);
            var kertas = kertasTerpilih(wadah);
            if (kertas === (wadah.getAttribute('data-kertas-bawaan') || 'a4')) {
                alamat.searchParams.delete('kertas');
            } else {
                alamat.searchParams.set('kertas', kertas);
            }
            tautan.setAttribute('href', alamat.href);
        } catch (e) {
            // Alamat tidak terbaca: unduh dengan kertas bawaan.
        }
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
        segarkan(wadah);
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
            return;
        }
        var radio = terbuka && e.target.closest ? e.target.closest('[data-kertas]') : null;
        if (radio) {
            tandaiKertas(terbuka, radio.getAttribute('data-kertas'));
            simpanPilihan(radio.getAttribute('data-kertas'));
            radio.focus();
            return;
        }
        var butir = terbuka && e.target.closest ? e.target.closest('[role="menuitem"]') : null;
        if (butir) {
            if (butir.getAttribute('data-menu-unduh-jenis') === 'pdf') {
                pasangKertas(terbuka, butir);
            }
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
