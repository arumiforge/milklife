/**
 * Kepala halaman publik logo tengah (F15-30, K310), tanpa skrip sebaris (K127).
 *
 * - Memberi `data-kepala-siap` pada `[data-kepala-publik]`: bilah posisi atas
 *   lalu tanpa latar, menyatu dengan halaman. Tanpa skrip ini bilah tetap
 *   berlatar putih.
 * - Setelah halaman digulir melewati penanda 24 px di atas halaman
 *   (`[data-penanda-kepala]`, diamati `IntersectionObserver`; cadangannya
 *   `scroll` dengan `requestAnimationFrame`), kepala diberi `data-kapsul` dan
 *   menyusut menjadi kapsul melayang bergradasi biru (gaya F15-30 di
 *   `masukan.css`, K318 butir 1). Kembali ke bilah penuh bening di atas
 *   halaman.
 * - Menu Lainnya (`[data-buka-lainnya]` dan `[data-menu-lainnya]`): klik
 *   membuka dan menutup, `aria-expanded` mengikuti; Esc menutup dan fokus
 *   kembali ke tombol; klik di luar, fokus pindah ke luar, atau memilih butir
 *   menutupnya.
 */
(function () {
    'use strict';

    var kepala = document.querySelector('[data-kepala-publik]');

    if (!kepala) {
        return;
    }

    kepala.setAttribute('data-kepala-siap', '');

    // ---------- Kapsul saat digulir ----------
    function aturKapsul(nyala) {
        if (nyala) {
            kepala.setAttribute('data-kapsul', '');
        } else {
            kepala.removeAttribute('data-kapsul');
        }
    }

    var penanda = document.querySelector('[data-penanda-kepala]');

    if (penanda && 'IntersectionObserver' in window) {
        new window.IntersectionObserver(function (entri) {
            aturKapsul(!entri[entri.length - 1].isIntersecting);
        }).observe(penanda);
    } else {
        var menunggu = false;
        var periksa = function () {
            menunggu = false;
            aturKapsul((window.scrollY || window.pageYOffset || 0) > 24);
        };

        window.addEventListener('scroll', function () {
            if (!menunggu) {
                menunggu = true;
                window.requestAnimationFrame(periksa);
            }
        }, { passive: true });
        periksa();
    }

    // ---------- Menu Lainnya ----------
    var wadah = kepala.querySelector('[data-lainnya]');
    var tombol = kepala.querySelector('[data-buka-lainnya]');
    var panel = kepala.querySelector('[data-menu-lainnya]');

    if (!wadah || !tombol || !panel) {
        return;
    }

    function terbuka() {
        return !panel.hidden;
    }

    function buka() {
        panel.hidden = false;
        tombol.setAttribute('aria-expanded', 'true');
    }

    function tutup(kembalikanFokus) {
        if (!terbuka()) {
            return;
        }

        panel.hidden = true;
        tombol.setAttribute('aria-expanded', 'false');

        if (kembalikanFokus) {
            tombol.focus();
        }
    }

    tombol.addEventListener('click', function () {
        if (terbuka()) {
            tutup(false);
        } else {
            buka();
        }
    });

    // Memilih butir menutup menu. Panel Bagikan (`aset/js/bagikan.js`)
    // mengembalikan fokus ke tombol pembukanya yang kini tersembunyi, jadi
    // setelah panel itu tertutup fokus dipindah ke tombol Lainnya.
    var jendelaBagikan = document.getElementById('jendela-bagikan');
    var tungguBagikan = false;

    if (jendelaBagikan && 'MutationObserver' in window) {
        new window.MutationObserver(function () {
            var tertutup = jendelaBagikan.classList.contains('hidden');

            if (tungguBagikan && tertutup) {
                tungguBagikan = false;

                if (!document.activeElement || document.activeElement === document.body) {
                    tombol.focus();
                }
            }
        }).observe(jendelaBagikan, { attributes: true, attributeFilter: ['class'] });
    }

    panel.addEventListener('click', function (e) {
        var butir = e.target.closest ? e.target.closest('a, button') : null;

        if (butir) {
            tungguBagikan = butir.hasAttribute('data-buka-bagikan');
            tutup(false);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && terbuka()) {
            e.preventDefault();
            tutup(true);
        }
    });

    document.addEventListener('click', function (e) {
        if (terbuka() && !wadah.contains(e.target)) {
            tutup(false);
        }
    });

    wadah.addEventListener('focusout', function (e) {
        if (terbuka() && e.relatedTarget && !wadah.contains(e.relatedTarget)) {
            tutup(false);
        }
    });
})();
