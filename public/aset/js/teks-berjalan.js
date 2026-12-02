/*
 * Teks berjalan satu baris di atas halaman publik (F12-06, K202).
 *
 * Markah dari `tata_letak/_teks_berjalan.php` (`[data-teks-berjalan]`).
 * Satu butir tampil pada satu waktu (butir lain diberi `hidden`):
 * - butir yang lebih panjang dari lebar wadah bergeser ke kiri sampai
 *   ujungnya terbaca, diam sebentar di awal dan di akhir;
 * - butir pendek diam beberapa detik;
 * - lalu butir berikutnya. Satu butir pendek saja tidak bergerak sama sekali.
 *
 * Gerakan memakai animasi CSS `.teks-berjalan-isi.berjalan` (lihat
 * `masukan.css`, blok F12-06) dengan jarak dan lama di variabel CSS yang
 * diisi lewat `style.setProperty()` (CSSOM, tidak ditolak CSP seperti atribut
 * `style`). Animasi berhenti saat ditunjuk tetikus atau difokus (CSS) dan saat
 * tombol Jeda ditekan. Bila pengunjung memilih kurangi gerak
 * (`prefers-reduced-motion`), teks tidak bergeser, boleh dua baris, dan
 * butir berganti lewat tombol Berikutnya saja.
 *
 * Pembaca layar: wadah `aria-live="off"` selama bergiliran sendiri, dan
 * `polite` saat dijeda atau diganti dengan tombol, supaya pergantian otomatis
 * tidak terus dibacakan.
 */
(function () {
    'use strict';

    var akar = document.querySelector('[data-teks-berjalan]');

    if (!akar) {
        return;
    }

    var butir = Array.prototype.slice.call(akar.querySelectorAll('[data-teks-berjalan-butir]'));
    var wadah = akar.querySelector('[data-teks-berjalan-jendela]');
    var posisi = akar.querySelector('[data-teks-berjalan-posisi]');
    var tombolBerikutnya = akar.querySelector('[data-teks-berjalan-berikutnya]');
    var tombolJeda = akar.querySelector('[data-teks-berjalan-jeda]');
    var kurangGerak = window.matchMedia('(prefers-reduced-motion: reduce)');

    // Kecepatan geser (piksel per detik), lama diam butir pendek, dan bagian
    // lama animasi yang dipakai bergeser (sisanya diam di awal dan akhir).
    var KECEPATAN = 70;
    var DIAM_PENDEK = 6;
    var BAGIAN_GESER = 0.76;

    var kini = 0;
    var dijeda = false;
    var tundaUkur = null;

    if (butir.length === 0 || !wadah) {
        return;
    }

    function isiKini() {
        return butir[kini].querySelector('[data-teks-berjalan-isi]');
    }

    function aturSuara() {
        wadah.setAttribute('aria-live', dijeda || kurangGerak.matches ? 'polite' : 'off');
    }

    function jalankan() {
        var isi = isiKini();

        isi.classList.remove('berjalan');
        isi.style.removeProperty('--jarak-geser');
        isi.style.removeProperty('--lama-geser');

        if (kurangGerak.matches) {
            tombolJeda.hidden = true;
            return;
        }

        var lebih = Math.ceil(isi.scrollWidth - wadah.clientWidth);

        if (lebih <= 0 && butir.length === 1) {
            tombolJeda.hidden = true;
            return;
        }

        var geser = lebih > 0 ? lebih + 16 : 0;
        var lama = geser > 0 ? Math.max(DIAM_PENDEK, geser / KECEPATAN / BAGIAN_GESER) : DIAM_PENDEK;

        isi.style.setProperty('--jarak-geser', (-geser) + 'px');
        isi.style.setProperty('--lama-geser', lama.toFixed(2) + 's');
        // Baca ukuran sekali supaya animasi mulai lagi dari awal.
        void isi.offsetWidth;
        isi.classList.add('berjalan');
        tombolJeda.hidden = false;
    }

    function tampilkan(indeks) {
        kini = (indeks + butir.length) % butir.length;

        butir.forEach(function (li, i) {
            li.hidden = i !== kini;
        });

        if (posisi) {
            posisi.textContent = butir.length > 1 ? 'Teks ' + (kini + 1) + ' dari ' + butir.length : '';
        }

        jalankan();
    }

    function aturJeda(jeda) {
        dijeda = jeda;
        akar.classList.toggle('jeda', jeda);
        tombolJeda.querySelector('[data-ikon-jeda]').hidden = jeda;
        tombolJeda.querySelector('[data-ikon-lanjut]').hidden = !jeda;
        aturSuara();
    }

    akar.addEventListener('animationend', function (kejadian) {
        if (!kejadian.target.matches || !kejadian.target.matches('[data-teks-berjalan-isi]')) {
            return;
        }

        if (butir.length > 1) {
            tampilkan(kini + 1);
        } else {
            jalankan();
        }
    });

    tombolJeda.addEventListener('click', function () {
        aturJeda(!dijeda);
    });

    if (tombolBerikutnya) {
        tombolBerikutnya.hidden = false;
        tombolBerikutnya.addEventListener('click', function () {
            // Ganti dengan tombol: bacakan butir baru.
            wadah.setAttribute('aria-live', 'polite');
            tampilkan(kini + 1);
        });
        tombolBerikutnya.addEventListener('blur', aturSuara);
    }

    window.addEventListener('resize', function () {
        window.clearTimeout(tundaUkur);
        tundaUkur = window.setTimeout(jalankan, 200);
    });

    function gantiGerak() {
        akar.classList.toggle('gerak-kurang', kurangGerak.matches);
        aturSuara();
        jalankan();
    }

    if (typeof kurangGerak.addEventListener === 'function') {
        kurangGerak.addEventListener('change', gantiGerak);
    }

    akar.classList.add('siap');
    akar.classList.toggle('gerak-kurang', kurangGerak.matches);
    aturJeda(false);
    tampilkan(0);
}());
