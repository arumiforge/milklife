/*
 * Kartu atlet "Our Athletes" yang bergeser tanpa akhir di halaman depan
 * (F14-06, K245), markah di `app/Views/beranda/_tokoh.php`.
 *
 * Setiap baris `[data-atlet-berjalan-baris]` berisi jalur dengan kelompok
 * kartu asli dan salinannya (`data-atlet-berjalan-salinan`, `aria-hidden`,
 * `inert`). Geraknya animasi CSS `atlet-berjalan` (lihat `masukan.css`, blok
 * F14-06): jalur bergeser sejauh satu kelompok lalu mengulang, sehingga
 * sambungannya tidak terlihat. Baris atas ke kiri, baris bawah ke kanan
 * (`data-arah`). Skrip ini:
 * - mengisi `--lama-putaran` sebanding banyak kartu (20 kartu sekitar 55
 *   detik), lewat `style.setProperty()` (CSSOM, tidak ditolak CSP);
 * - menambah salinan bila satu kelompok lebih sempit dari layar (atlet
 *   sedikit), lalu mengisi `--salinan`;
 * - memasang ketuk untuk menjeda per baris (K238, `ketuk-jeda.js`, dimuat
 *   lebih dulu oleh `tata_letak/publik_tw`): ketukan menjeda baris itu,
 *   ketukan berikutnya menjalankan lagi, dengan tanda "Dijeda". Ketukan jari
 *   pertama pada kartu yang bergerak hanya menjeda; kartu baru terbuka pada
 *   ketukan berikutnya. Baris juga berhenti selama ditunjuk tetikus atau
 *   difokus papan ketik;
 * - memberi kelas `siap`; tanpa skrip kartu diam dan bisa digulir mendatar.
 *
 * Kurangi gerak (`prefers-reduced-motion: reduce`) ditangani CSS: kartu diam,
 * salinan disembunyikan, dan baris bisa digulir mendatar. Tanpa tombol (K230).
 */
(function () {
    'use strict';

    var semuaBaris = document.querySelectorAll('[data-atlet-berjalan-baris]');

    if (semuaBaris.length === 0) {
        return;
    }

    // Lama satu putaran per kartu (detik): 20 kartu = 55 detik.
    var DETIK_PER_KARTU = 2.75;
    var LAMA_PALING_SEDIKIT = 12;

    function pasang(baris) {
        var jalur = baris.querySelector('[data-atlet-berjalan-jalur]');
        var asli = jalur && jalur.querySelector('[data-atlet-berjalan-asli]');
        var salinan = jalur && jalur.querySelector('[data-atlet-berjalan-salinan]');

        if (!asli || !salinan || asli.children.length === 0) {
            return;
        }

        var lama = Math.max(LAMA_PALING_SEDIKIT, asli.children.length * DETIK_PER_KARTU);
        baris.style.setProperty('--lama-putaran', lama.toFixed(2) + 's');

        // Satu kelompok harus selebar jendela supaya tidak ada celah saat
        // bergeser: tambah salinan (juga `aria-hidden` dan `inert`) bila perlu.
        function cukupkan() {
            var lebarKelompok = asli.getBoundingClientRect().width;

            if (lebarKelompok <= 0) {
                return;
            }

            var perlu = Math.max(2, Math.ceil(baris.clientWidth / lebarKelompok) + 1);

            while (jalur.children.length < perlu) {
                jalur.appendChild(salinan.cloneNode(true));
            }

            jalur.style.setProperty('--salinan', String(jalur.children.length));
        }

        baris.classList.add('siap');
        cukupkan();

        var tunda = null;
        window.addEventListener('resize', function () {
            window.clearTimeout(tunda);
            tunda = window.setTimeout(cukupkan, 200);
        });

        // Selama difokus papan ketik baris diam dan bisa digulir (CSS); begitu
        // fokus keluar dan gerak berjalan lagi, guliran dikembalikan ke awal.
        var jendela = baris.querySelector('.atlet-berjalan-jendela');
        baris.addEventListener('focusout', function (e) {
            if (!jendela || (e.relatedTarget && baris.contains(e.relatedTarget))) {
                return;
            }
            window.setTimeout(function () {
                if (window.getComputedStyle(jalur).animationName !== 'none') {
                    jendela.scrollLeft = 0;
                }
            }, 0);
        });

        if (window.KetukJeda) {
            window.KetukJeda.pasang(baris, {
                tautanMenjedaDulu: true,
                letakTanda: 'right-4 top-0 sm:right-6'
            });
        }
    }

    Array.prototype.forEach.call(semuaBaris, pasang);
}());
