/*
 * Tombol PDF dengan pilihan kertas F4 atau A4 (`komponen('tombol_pdf')`,
 * F14-04, K241). Dimuat tata letak admin dan publik.
 *
 * - Klik, Enter, Spasi, atau panah bawah pada tombol membuka menu kecil
 *   "F4 (215 × 330 mm)" dan "A4"; fokus pindah ke pilihan yang bercentang.
 * - Panah atas/bawah, Home, dan End berpindah pilihan; Enter atau klik
 *   mengunduh; Esc menutup dan kembali ke tombol; Tab atau klik di luar menutup.
 * - Pilihan terakhir disimpan di `localStorage` (`milklife-kertas-pdf`) dan
 *   ditandai centang (`aria-checked`); tanpa simpanan, kertas bawaan tombol
 *   (`data-kertas-bawaan`). Penyimpanan yang ditolak peramban diabaikan.
 * - Alamat pilihan dibuat dari `href` tombol saat menu dibuka (`?kertas=`),
 *   jadi saringan tabel atau skrip wizard yang mengubah `href` tetap ikut.
 *   `target` dan `rel` tombol ikut ke pilihan.
 * - Menu memakai `position: fixed` di bawah tombol (di atasnya bila ruang
 *   bawah kurang), jadi tidak terpotong wadah bergeser.
 *
 * Tanpa skrip ini tombolnya tautan biasa ke kertas bawaan server.
 */
(function () {
    'use strict';

    var KUNCI = 'milklife-kertas-pdf';
    var KERTAS = ['f4', 'a4'];
    var JARAK = 4;
    var TEPI = 8;

    var terbuka = null;
    var nomor = 0;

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
            // Mode pribadi atau penyimpanan diblokir: pilihan tidak diingat.
        }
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

    function bagian(wadah) {
        return {
            pemicu: wadah.querySelector('[data-tombol-pdf-pemicu]'),
            menu: wadah.querySelector('[data-tombol-pdf-menu]')
        };
    }

    function pilihan(menu) {
        return Array.prototype.slice.call(menu.querySelectorAll('[data-kertas]'));
    }

    /** Samakan alamat, target, dan centang pilihan; kembalikan pilihan bercentang. */
    function segarkan(wadah) {
        var b = bagian(wadah);
        var href = b.pemicu.getAttribute('href');
        var dipilih = bacaPilihan() || wadah.getAttribute('data-kertas-bawaan') || 'a4';
        var tercentang = null;

        pilihan(b.menu).forEach(function (a) {
            var kertas = a.getAttribute('data-kertas');
            if (href) {
                a.setAttribute('href', alamatKertas(href, kertas));
            }
            ['target', 'rel'].forEach(function (nama) {
                if (b.pemicu.hasAttribute(nama)) {
                    a.setAttribute(nama, b.pemicu.getAttribute(nama));
                } else {
                    a.removeAttribute(nama);
                }
            });
            a.setAttribute('aria-checked', kertas === dipilih ? 'true' : 'false');
            if (kertas === dipilih) {
                tercentang = a;
            }
        });

        return tercentang || pilihan(b.menu)[0];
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

    function buka(wadah) {
        var b = bagian(wadah);
        if (!b.pemicu.getAttribute('href')) {
            return;
        }
        tutup(false);
        var fokus = segarkan(wadah);
        b.menu.hidden = false;
        b.pemicu.setAttribute('aria-expanded', 'true');
        terbuka = wadah;
        letakkan(wadah);
        fokus.focus();
    }

    function pindah(menu, dari, langkah) {
        var daftar = pilihan(menu);
        var ke = langkah === 'awal' ? 0 : langkah === 'akhir' ? daftar.length - 1
            : (daftar.indexOf(dari) + langkah + daftar.length) % daftar.length;
        daftar[ke].focus();
    }

    function siapkan(wadah) {
        var b = bagian(wadah);
        if (!b.pemicu || !b.menu || wadah.hasAttribute('data-tombol-pdf-siap')) {
            return;
        }
        wadah.setAttribute('data-tombol-pdf-siap', '');
        b.menu.id = b.menu.id || 'menu-kertas-pdf-' + (++nomor);
        b.pemicu.setAttribute('aria-haspopup', 'menu');
        b.pemicu.setAttribute('aria-expanded', 'false');
        b.pemicu.setAttribute('aria-controls', b.menu.id);
        segarkan(wadah);
    }

    function wadahDari(unsur) {
        return unsur && unsur.closest ? unsur.closest('[data-tombol-pdf]') : null;
    }

    document.addEventListener('click', function (e) {
        var pemicu = e.target.closest ? e.target.closest('[data-tombol-pdf-pemicu]') : null;
        var butir = e.target.closest ? e.target.closest('[data-tombol-pdf-menu] [data-kertas]') : null;

        if (pemicu) {
            var wadah = wadahDari(pemicu);
            if (!wadah || !pemicu.getAttribute('href')) {
                return;
            }
            siapkan(wadah);
            e.preventDefault();
            if (terbuka === wadah) {
                tutup(false);
            } else {
                buka(wadah);
            }
            return;
        }

        if (butir) {
            var asal = wadahDari(butir);
            simpanPilihan(butir.getAttribute('data-kertas'));
            segarkan(asal);
            // Unduhan berjalan dari alamat pilihan; menu ditutup dan fokus kembali ke tombol.
            window.setTimeout(function () {
                if (terbuka === asal) {
                    tutup(true);
                }
            }, 0);
        }
    });

    document.addEventListener('keydown', function (e) {
        var pemicu = e.target.closest ? e.target.closest('[data-tombol-pdf-pemicu]') : null;

        if (pemicu && (e.key === ' ' || e.key === 'Spacebar' || e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            var wadah = wadahDari(pemicu);
            if (wadah && pemicu.getAttribute('href')) {
                e.preventDefault();
                siapkan(wadah);
                buka(wadah);
            }
            return;
        }

        if (!terbuka || !terbuka.contains(e.target)) {
            return;
        }
        var menu = bagian(terbuka).menu;
        if (!menu.contains(e.target)) {
            if (e.key === 'Escape' || e.key === 'Esc') {
                tutup(false);
            }
            return;
        }
        switch (e.key) {
        case 'ArrowDown':
        case 'Down':
            e.preventDefault();
            pindah(menu, e.target, 1);
            break;
        case 'ArrowUp':
        case 'Up':
            e.preventDefault();
            pindah(menu, e.target, -1);
            break;
        case 'Home':
            e.preventDefault();
            pindah(menu, e.target, 'awal');
            break;
        case 'End':
            e.preventDefault();
            pindah(menu, e.target, 'akhir');
            break;
        case 'Escape':
        case 'Esc':
            e.preventDefault();
            tutup(true);
            break;
        case 'Tab':
            tutup(false);
            break;
        case ' ':
        case 'Spacebar':
            e.preventDefault();
            e.target.click();
            break;
        }
    });

    document.addEventListener('pointerdown', function (e) {
        if (terbuka && !terbuka.contains(e.target)) {
            tutup(false);
        }
    }, true);

    document.addEventListener('focusout', function (e) {
        if (terbuka && terbuka.contains(e.target) && e.relatedTarget && !terbuka.contains(e.relatedTarget)) {
            tutup(false);
        }
    });

    window.addEventListener('resize', function () {
        if (terbuka) {
            letakkan(terbuka);
        }
    });
    window.addEventListener('scroll', function () {
        if (terbuka) {
            letakkan(terbuka);
        }
    }, true);

    Array.prototype.forEach.call(document.querySelectorAll('[data-tombol-pdf]'), siapkan);
}());
