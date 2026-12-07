/*
 * Halaman daftar tampilan videotron `/layar` (F11-09, `app/Views/layar/daftar.php`).
 *
 * 1. Tombol Salin alamat. Tombol `[data-salin-alamat]` tersembunyi tanpa
 *    JavaScript; skrip ini menampilkannya bila peramban bisa menyalin ke papan
 *    klip. Klik menyalin alamat; tombol (ikon saja, F13-11) diberi
 *    `data-tersalin` sebentar supaya ikonnya hijau, label tersembunyinya
 *    berubah "Tersalin", dan pesan untuk pembaca layar ditulis di `[data-salin-status]`.
 * 2. Gambar kecil pratinjau slide (F15-23, K296 butir 7). Setiap
 *    `[data-pratinjau-layar]` berisi alamat slide `?pratinjau=1`. Bingkai
 *    (`iframe`) baru dipasang saat tempatnya mendekati layar
 *    (`IntersectionObserver`), paling banyak `SEKALIGUS` yang sedang dimuat,
 *    jadi daftar dengan ratusan slide tidak mengirim ratusan permintaan
 *    sekaligus. Slide di dalam bingkai tidak mengambil data berkala. Bingkai
 *    tidak bisa diklik atau difokus; klik jatuh ke tautan yang membukanya di tab baru.
 */
(function () {
    'use strict';

    // ---------- Pratinjau ----------
    var SEKALIGUS = 4;
    var antre = [];
    var dimuat = 0;

    function lanjut() {
        while (dimuat < SEKALIGUS && antre.length) {
            pasang(antre.shift());
        }
    }

    function pasang(tempat) {
        var bingkai = document.createElement('iframe');
        var selesai = false;
        var beres = function () {
            if (selesai) {
                return;
            }
            selesai = true;
            dimuat--;
            tempat.setAttribute('data-pratinjau-dimuat', '');
            lanjut();
        };

        dimuat++;
        bingkai.className = 'pointer-events-none block size-full border-0';
        bingkai.setAttribute('loading', 'lazy');
        bingkai.setAttribute('tabindex', '-1');
        bingkai.setAttribute('aria-hidden', 'true');
        bingkai.setAttribute('title', 'Pratinjau slide');
        bingkai.addEventListener('load', beres);
        bingkai.addEventListener('error', beres);
        // Bila bingkai tidak pernah selesai, antrean tetap jalan.
        setTimeout(beres, 15000);
        bingkai.src = tempat.getAttribute('data-pratinjau-layar');
        tempat.appendChild(bingkai);
    }

    var semuaTempat = document.querySelectorAll('[data-pratinjau-layar]');

    if (semuaTempat.length && 'IntersectionObserver' in window) {
        var pengamat = new IntersectionObserver(function (catatan) {
            catatan.forEach(function (c) {
                if (!c.isIntersecting) {
                    return;
                }
                pengamat.unobserve(c.target);
                antre.push(c.target);
            });
            lanjut();
        }, { rootMargin: '200px 0px' });

        semuaTempat.forEach(function (tempat) {
            pengamat.observe(tempat);
        });
    }

    // ---------- Salin alamat ----------
    if (!navigator.clipboard || !window.isSecureContext) {
        return;
    }

    var status = document.querySelector('[data-salin-status]');

    document.querySelectorAll('[data-salin-alamat]').forEach(function (tombol) {
        var label = tombol.querySelector('span');
        var pewaktu = null;

        tombol.classList.remove('hidden');
        tombol.classList.add('inline-flex');
        tombol.addEventListener('click', function () {
            navigator.clipboard.writeText(tombol.getAttribute('data-salin-alamat')).then(function () {
                if (label) {
                    label.textContent = 'Tersalin';
                }
                tombol.setAttribute('data-tersalin', '');
                if (status) {
                    status.textContent = 'Alamat tersalin.';
                }
                clearTimeout(pewaktu);
                pewaktu = setTimeout(function () {
                    if (label) {
                        label.textContent = 'Salin';
                    }
                    tombol.removeAttribute('data-tersalin');
                }, 2000);
            }).catch(function () {
                if (status) {
                    status.textContent = 'Alamat belum tersalin. Pilih alamatnya lalu salin manual.';
                }
            });
        });
    });
})();
