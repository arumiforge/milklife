/*
 * Menu JPG jadwal bergambar banyak di halaman Jadwal (F16-04, K320).
 *
 * Markah di `jadwal/index.php`: `<details data-unduh-gambar>` berisi tautan
 * `[data-gambar-jadwal]` (Gambar 1, Gambar 2, …) dan butir tersembunyi
 * `[data-semua-gambar]`. Tanpa JavaScript menu tetap bisa dibuka dan tiap
 * gambar diunduh lewat tautannya; Semua gambar tidak tampil.
 *
 * Dengan JavaScript:
 * - Semua gambar tampil dan mengunduh tiap gambar berurutan dengan jeda
 *   singkat (peramban bisa meminta izin unduhan banyak berkas);
 * - menu tertutup setelah memilih, saat klik di luar, atau dengan Esc
 *   (fokus kembali ke tombol JPG).
 * Tanpa pustaka.
 */
(function () {
    'use strict';

    var JEDA = 800;

    Array.prototype.forEach.call(document.querySelectorAll('[data-unduh-gambar]'), function (menu) {
        var pemicu = menu.querySelector('summary');
        var tautan = Array.prototype.slice.call(menu.querySelectorAll('a[data-gambar-jadwal]'));
        var semua = menu.querySelector('[data-semua-gambar]');
        var sibuk = false;

        var tutup = function (fokus) {
            if (!menu.open) {
                return;
            }
            menu.open = false;
            if (fokus && pemicu) {
                pemicu.focus();
            }
        };

        var unduh = function (alamat) {
            var a = document.createElement('a');
            a.href = alamat;
            a.setAttribute('download', '');
            a.hidden = true;
            document.body.appendChild(a);
            a.click();
            a.remove();
        };

        tautan.forEach(function (t) {
            t.addEventListener('click', function () {
                // Biarkan unduhan berjalan, lalu tutup menu.
                window.setTimeout(function () { tutup(false); }, 0);
            });
        });

        if (semua && tautan.length > 1) {
            semua.hidden = false;
            semua.querySelector('button').addEventListener('click', function () {
                if (sibuk) {
                    return;
                }
                sibuk = true;
                tutup(true);
                tautan.forEach(function (t, i) {
                    window.setTimeout(function () {
                        unduh(t.href);
                        if (i === tautan.length - 1) {
                            sibuk = false;
                        }
                    }, i * JEDA);
                });
            });
        }

        menu.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && menu.open) {
                e.preventDefault();
                tutup(true);
            }
        });

        document.addEventListener('click', function (e) {
            if (menu.open && !menu.contains(e.target)) {
                tutup(false);
            }
        });
    });
}());
