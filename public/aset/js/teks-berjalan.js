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
 * `style`). Tanpa tombol Berikutnya dan Jeda (K230): animasi berhenti saat
 * ditunjuk tetikus atau difokus (CSS) dan selama disentuh (kelas `jeda`,
 * sampai `JEDA_SENTUH` milidetik setelah jari diangkat). Bila pengunjung
 * memilih kurangi gerak (`prefers-reduced-motion`), teks tidak bergeser dan
 * semua butir tampil bersusun (kelas `gerak-kurang`).
 *
 * Pembaca layar: wadah `aria-live="off"`, supaya pergantian otomatis tidak
 * terus dibacakan; semua butir tetap ada di halaman.
 */
(function () {
    'use strict';

    var akar = document.querySelector('[data-teks-berjalan]');

    if (!akar) {
        return;
    }

    var butir = Array.prototype.slice.call(akar.querySelectorAll('[data-teks-berjalan-butir]'));
    var wadah = akar.querySelector('[data-teks-berjalan-jendela]');
    var kurangGerak = window.matchMedia('(prefers-reduced-motion: reduce)');

    // Kecepatan geser (piksel per detik), lama diam butir pendek, dan bagian
    // lama animasi yang dipakai bergeser (sisanya diam di awal dan akhir).
    var KECEPATAN = 70;
    var DIAM_PENDEK = 6;
    var BAGIAN_GESER = 0.76;
    var JEDA_SENTUH = 5000;

    var kini = 0;
    var tundaUkur = null;
    var tundaSentuh = null;

    if (butir.length === 0 || !wadah) {
        return;
    }

    function isiKini() {
        return butir[kini].querySelector('[data-teks-berjalan-isi]');
    }

    function jalankan() {
        var isi = isiKini();

        isi.classList.remove('berjalan');
        isi.style.removeProperty('--jarak-geser');
        isi.style.removeProperty('--lama-geser');

        if (kurangGerak.matches) {
            return;
        }

        var lebih = Math.ceil(isi.scrollWidth - wadah.clientWidth);

        if (lebih <= 0 && butir.length === 1) {
            return;
        }

        var geser = lebih > 0 ? lebih + 16 : 0;
        var lama = geser > 0 ? Math.max(DIAM_PENDEK, geser / KECEPATAN / BAGIAN_GESER) : DIAM_PENDEK;

        isi.style.setProperty('--jarak-geser', (-geser) + 'px');
        isi.style.setProperty('--lama-geser', lama.toFixed(2) + 's');
        // Baca ukuran sekali supaya animasi mulai lagi dari awal.
        void isi.offsetWidth;
        isi.classList.add('berjalan');
    }

    function tampilkan(indeks) {
        kini = (indeks + butir.length) % butir.length;

        // Kurangi gerak: semua butir tampil bersusun, tidak bergiliran.
        butir.forEach(function (li, i) {
            li.hidden = !kurangGerak.matches && i !== kini;
        });

        jalankan();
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

    // Sentuhan menahan teks sampai beberapa detik setelah jari diangkat.
    akar.addEventListener('touchstart', function () {
        window.clearTimeout(tundaSentuh);
        akar.classList.add('jeda');
    }, { passive: true });

    function lepasSentuh() {
        window.clearTimeout(tundaSentuh);
        tundaSentuh = window.setTimeout(function () {
            akar.classList.remove('jeda');
        }, JEDA_SENTUH);
    }

    akar.addEventListener('touchend', lepasSentuh, { passive: true });
    akar.addEventListener('touchcancel', lepasSentuh, { passive: true });

    window.addEventListener('resize', function () {
        window.clearTimeout(tundaUkur);
        tundaUkur = window.setTimeout(jalankan, 200);
    });

    function gantiGerak() {
        akar.classList.toggle('gerak-kurang', kurangGerak.matches);
        tampilkan(kini);
    }

    if (typeof kurangGerak.addEventListener === 'function') {
        kurangGerak.addEventListener('change', gantiGerak);
    }

    akar.classList.add('siap');
    akar.classList.toggle('gerak-kurang', kurangGerak.matches);
    tampilkan(0);
}());
