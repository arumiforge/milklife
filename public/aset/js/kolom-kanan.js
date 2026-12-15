/*
 * Kolom kanan dan laci panel admin (F18-05, K388; contoh F18-04 disetujui K415).
 *
 * Dimuat di `<head>` tata letak `admin_tw` (seperti `menu-admin.js`), supaya
 * pilihan lipat kolom kanan langsung dipasang sebagai atribut
 * `data-kanan-lipat` pada `<html>` sebelum halaman tampil.
 *
 * 1. Kolom kanan `#kolom-kanan` (`komponen('kolom_kanan')`):
 *    - ≥1280 px: kolom menempel di samping isi. Tombol `[data-lipat-kanan]`
 *      di kepala halaman (dan `[data-tutup-kanan]` di kolom) melipat atau
 *      membukanya; pilihan diingat per perangkat di localStorage
 *      (`menu-admin-kanan`, `lipat` atau `buka`). Halaman bertabel lebar
 *      (`<html data-kanan-bawaan="lipat">`) bawaannya terlipat dan memakai
 *      kunci sendiri (`menu-admin-kanan-lebar`).
 *    - <1280 px: tombol `[data-buka-kanan="<slot>"]` di kepala halaman
 *      ("Menu bagian ini", "Panduan") membuka kolom sebagai laci dari kanan,
 *      membuka slot itu dan menggulir ke sana. Tautan
 *      `[data-buka-kanan-tautan="<slot>"]` di isi berbuat sama (di layar
 *      lebar membuka kolom yang terlipat).
 * 2. Laci umum `[data-laci]` (`komponen('laci')`): dibuka
 *    `[data-buka-laci="<id>"]`, ditutup `[data-tutup-laci]`. Pembuka boleh
 *    membawa `data-laci-templat` (id `<template>` yang isinya disalin ke
 *    `[data-laci-isi]`) dan `data-laci-judul`, untuk rincian baris tabel.
 *
 * Semua laci: latar gelap `[data-latar-laci]`, Esc dan klik di luar menutup,
 * Tab tetap di dalam laci, fokus kembali ke tombol pembuka, halaman di
 * belakang tidak bergulir. localStorage bisa tidak ada atau menolak (mode
 * privat), jadi setiap baca dan tulis dibungkus try/catch.
 */
(function () {
    'use strict';

    var akar = document.documentElement;
    var LEBAR = '(min-width: 80rem)';
    var KUNCI = akar.getAttribute('data-kanan-bawaan') === 'lipat' ? 'menu-admin-kanan-lebar' : 'menu-admin-kanan';
    var BISA_FOKUS = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), summary, [tabindex]:not([tabindex="-1"])';

    function baca() {
        try {
            return window.localStorage.getItem(KUNCI);
        } catch (e) {
            return null;
        }
    }

    function simpan(nilai) {
        try {
            window.localStorage.setItem(KUNCI, nilai);
        } catch (e) {
            // Tanpa penyimpanan: tetap bisa dilipat, hanya tidak diingat.
        }
    }

    var tersimpan = baca();
    if (tersimpan === 'lipat' || (tersimpan === null && akar.getAttribute('data-kanan-bawaan') === 'lipat')) {
        akar.setAttribute('data-kanan-lipat', '');
    }

    function semua(pilih, dalam) {
        return Array.prototype.slice.call((dalam || document).querySelectorAll(pilih));
    }

    function terlihat(el) {
        return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
    }

    function lebar() {
        return window.matchMedia(LEBAR).matches;
    }

    // ---------- Laci (kolom kanan di layar kecil dan laci umum) ----------

    var terbuka = null;
    var pemicu = null;

    function latar() {
        return document.querySelector('[data-latar-laci]');
    }

    function buka(el, tombol) {
        if (terbuka && terbuka !== el) {
            tutup(true);
        }
        terbuka = el;
        pemicu = tombol || document.activeElement;
        if (el.hasAttribute('data-laci')) {
            el.hidden = false;
        } else {
            el.setAttribute('data-terbuka', '');
            el.setAttribute('role', 'dialog');
            el.setAttribute('aria-modal', 'true');
        }
        if (latar()) {
            latar().hidden = false;
        }
        if (tombol) {
            tombol.setAttribute('aria-expanded', 'true');
        }
        document.body.classList.add('overflow-hidden');
        window.setTimeout(function () {
            var pertama = semua(BISA_FOKUS, el).filter(terlihat)[0];
            (pertama || el).focus();
        }, 30);
    }

    function tutup(tanpaFokus) {
        var el = terbuka;
        if (!el) {
            return;
        }
        if (el.hasAttribute('data-laci')) {
            el.hidden = true;
        } else {
            el.removeAttribute('data-terbuka');
            el.removeAttribute('role');
            el.removeAttribute('aria-modal');
        }
        if (latar()) {
            latar().hidden = true;
        }
        semua('[aria-expanded="true"][data-buka-kanan], [aria-expanded="true"][data-buka-laci]').forEach(function (b) {
            b.setAttribute('aria-expanded', 'false');
        });
        document.body.classList.remove('overflow-hidden');
        terbuka = null;
        if (!tanpaFokus && pemicu && pemicu.focus && terlihat(pemicu)) {
            pemicu.focus();
        }
        pemicu = null;
    }

    // ---------- Kolom kanan ----------

    function aturLipat(lipat) {
        if (lipat) {
            akar.setAttribute('data-kanan-lipat', '');
        } else {
            akar.removeAttribute('data-kanan-lipat');
        }
        semua('[data-lipat-kanan]').forEach(function (t) {
            t.setAttribute('aria-pressed', lipat ? 'true' : 'false');
        });
        simpan(lipat ? 'lipat' : 'buka');
    }

    function bukaKanan(slot, tombol) {
        var kanan = document.getElementById('kolom-kanan');
        if (!kanan) {
            return;
        }
        var bagian = slot ? document.getElementById('kanan-' + slot) : null;
        if (bagian) {
            bagian.open = true;
        }
        if (lebar()) {
            if (akar.hasAttribute('data-kanan-lipat')) {
                aturLipat(false);
            }
            if (bagian) {
                var ringkasan = bagian.querySelector('summary');
                if (ringkasan) {
                    ringkasan.focus({ preventScroll: true });
                }
            }
        } else {
            buka(kanan, tombol);
        }
        if (bagian) {
            window.setTimeout(function () {
                kanan.scrollTop = Math.max(0, bagian.offsetTop - 64);
            }, 40);
        }
    }

    // ---------- Pasang ----------

    function pasang() {
        semua('[data-lipat-kanan]').forEach(function (t) {
            t.setAttribute('aria-pressed', akar.hasAttribute('data-kanan-lipat') ? 'true' : 'false');
            t.addEventListener('click', function () {
                aturLipat(!akar.hasAttribute('data-kanan-lipat'));
            });
        });

        semua('[data-tutup-kanan]').forEach(function (t) {
            t.addEventListener('click', function () {
                if (lebar()) {
                    aturLipat(true);
                    var lipat = document.querySelector('[data-lipat-kanan]');
                    if (lipat) {
                        lipat.focus();
                    }
                } else {
                    tutup();
                }
            });
        });

        semua('[data-buka-kanan]').forEach(function (t) {
            t.addEventListener('click', function () {
                bukaKanan(t.getAttribute('data-buka-kanan'), t);
            });
        });

        document.addEventListener('click', function (e) {
            var tautan = e.target.closest ? e.target.closest('[data-buka-kanan-tautan]') : null;
            if (tautan && document.getElementById('kolom-kanan')) {
                e.preventDefault();
                bukaKanan(tautan.getAttribute('data-buka-kanan-tautan'), tautan);
            }
        });

        document.addEventListener('click', function (e) {
            var t = e.target.closest ? e.target.closest('[data-buka-laci]') : null;
            if (!t) {
                return;
            }
            var laci = document.getElementById(t.getAttribute('data-buka-laci'));
            if (!laci) {
                return;
            }
            e.preventDefault();
            var templat = t.getAttribute('data-laci-templat');
            var isi = laci.querySelector('[data-laci-isi]');
            if (templat && isi && document.getElementById(templat)) {
                isi.textContent = '';
                isi.appendChild(document.getElementById(templat).content.cloneNode(true));
            }
            var judul = t.getAttribute('data-laci-judul');
            var tempatJudul = laci.querySelector('[data-laci-judul]');
            if (judul && tempatJudul) {
                tempatJudul.textContent = judul;
            }
            buka(laci, t);
        });

        semua('[data-tutup-laci]').forEach(function (t) {
            t.addEventListener('click', function () {
                tutup();
            });
        });

        if (latar()) {
            latar().addEventListener('click', function () {
                tutup();
            });
        }

        // Layar dilebarkan sampai ≥1280 px: kolom kanan bukan laci lagi.
        var media = window.matchMedia(LEBAR);
        var ganti = function (m) {
            if (m.matches && terbuka && terbuka.id === 'kolom-kanan') {
                tutup(true);
            }
        };
        if (media.addEventListener) {
            media.addEventListener('change', ganti);
        } else if (media.addListener) {
            media.addListener(ganti);
        }

        // Esc menutup laci; Tab tetap di dalam laci yang terbuka.
        document.addEventListener('keydown', function (e) {
            if (!terbuka) {
                return;
            }
            if (e.key === 'Escape') {
                // Menu ⋮ atau menu unduh di dalam laci menutup dirinya sendiri dulu.
                if (e.defaultPrevented || document.querySelector('[data-menu-unduh-isi]:not([hidden])')) {
                    return;
                }
                e.preventDefault();
                tutup();
                return;
            }
            if (e.key !== 'Tab') {
                return;
            }
            var daftar = semua(BISA_FOKUS, terbuka).filter(terlihat);
            if (!daftar.length) {
                e.preventDefault();
                terbuka.focus();
                return;
            }
            var awal = daftar[0];
            var akhir = daftar[daftar.length - 1];
            if (!terbuka.contains(document.activeElement)) {
                e.preventDefault();
                awal.focus();
            } else if (e.shiftKey && (document.activeElement === awal || document.activeElement === terbuka)) {
                e.preventDefault();
                akhir.focus();
            } else if (!e.shiftKey && document.activeElement === akhir) {
                e.preventDefault();
                awal.focus();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasang);
    } else {
        pasang();
    }
}());
