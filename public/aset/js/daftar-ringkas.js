/*
 * Daftar ringkas (F17-50, K378): daftar panjang hanya menampilkan beberapa
 * butir pertama, dengan tombol "Lihat semua (n)" untuk membuka seluruhnya
 * dan "Ringkas" untuk menutup lagi. Pertama dipakai di Pemeriksaan data
 * Buku Lomba; bisa dipakai di halaman lain cukup dengan atribut:
 *
 *     <ul id="daftar-cek-2026-12-12" data-daftar-ringkas="5">…</ul>
 *     <script src="<?= aset('js/daftar-ringkas.js') ?>"></script>
 *
 * - Angka atribut = banyak butir yang tetap tampil (bawaan 5). Butir
 *   sesudahnya diberi `hidden` hanya saat skrip berjalan, jadi tanpa skrip
 *   semua butir tampil.
 * - Daftar yang tidak lebih panjang dari batas dibiarkan tanpa tombol.
 * - Tombol dibuat tepat setelah daftar, dengan `aria-controls` (id daftar,
 *   dibuatkan bila belum ada) dan `aria-expanded`. Warna teks mengikuti
 *   kotak di sekitarnya.
 * - Label bisa diganti: `data-label-semua` (bawaan "Lihat semua", jumlah
 *   butir ditambahkan dalam kurung) dan `data-label-ringkas` (bawaan
 *   "Ringkas").
 */
(function () {
    'use strict';

    var urutan = 0;

    Array.prototype.forEach.call(document.querySelectorAll('[data-daftar-ringkas]'), function (daftar) {
        var batas = parseInt(daftar.getAttribute('data-daftar-ringkas'), 10);
        var butir = Array.prototype.filter.call(daftar.children, function (anak) {
            return anak.tagName === 'LI';
        });

        if (!(batas > 0)) {
            batas = 5;
        }

        if (butir.length <= batas) {
            return;
        }

        if (!daftar.id) {
            urutan += 1;
            daftar.id = 'daftar-ringkas-' + urutan;
        }

        var labelSemua = (daftar.getAttribute('data-label-semua') || 'Lihat semua') + ' (' + butir.length + ')';
        var labelRingkas = daftar.getAttribute('data-label-ringkas') || 'Ringkas';
        var tombol = document.createElement('button');

        tombol.type = 'button';
        tombol.className = 'mt-1 inline-flex min-h-11 items-center rounded-md font-semibold underline underline-offset-2 hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600';
        tombol.setAttribute('aria-controls', daftar.id);
        tombol.setAttribute('data-daftar-ringkas-tombol', '');

        var atur = function (terbuka) {
            butir.forEach(function (li, i) {
                li.hidden = !terbuka && i >= batas;
            });
            tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
            tombol.textContent = terbuka ? labelRingkas : labelSemua;
            daftar.setAttribute('data-daftar-terbuka', terbuka ? '1' : '0');
        };

        tombol.addEventListener('click', function () {
            atur(tombol.getAttribute('aria-expanded') !== 'true');
        });

        daftar.insertAdjacentElement('afterend', tombol);
        atur(false);
    });
}());
