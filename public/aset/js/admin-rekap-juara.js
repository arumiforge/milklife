/*
 * Ubah nama rekap di tempat (admin/rekap-juara, F18-01; K394).
 *
 * Tiap bagian `[data-rekap-kelompok]` punya ikon pensil `[data-ubah-nama-buka]`
 * di samping judul dan formulir `[data-ubah-nama]`. Skrip menampilkan pensil
 * dan menyembunyikan formulir (kecuali bila ada galat, `data-ada-galat`);
 * klik pensil membuka formulir dengan Simpan dan Batal. Batal atau Esc
 * mengembalikan isian lalu menutupnya. Tanpa skrip formulir lama tetap tampil.
 */
(function () {
    'use strict';

    Array.prototype.forEach.call(document.querySelectorAll('[data-rekap-kelompok]'), function (bagian) {
        var buka = bagian.querySelector('[data-ubah-nama-buka]');
        var form = bagian.querySelector('form[data-ubah-nama]');
        var batal = form ? form.querySelector('[data-ubah-nama-batal]') : null;
        var isian = form ? form.querySelector('input[type="text"]') : null;
        if (!buka || !form || !isian) {
            return;
        }

        function atur(terbuka) {
            form.hidden = !terbuka;
            buka.hidden = terbuka;
            buka.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
        }

        function tutup() {
            isian.value = isian.defaultValue;
            atur(false);
            buka.focus();
        }

        buka.addEventListener('click', function () {
            atur(true);
            isian.focus();
            isian.select();
        });
        if (batal) {
            batal.hidden = false;
            batal.addEventListener('click', tutup);
        }
        form.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                tutup();
            }
        });

        atur(form.hasAttribute('data-ada-galat'));
    });
}());
