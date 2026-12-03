/*
 * Jendela "Keputusan resmi panitia" (K200, F12-04), markah di
 * `app/Views/tata_letak/_jendela_keputusan.php`.
 *
 * - `data-jendela-keputusan="jam"` (halaman depan): tampil sekali per jam per
 *   pengunjung (K226, dulu sekali per hari). Waktu terakhir tampil (milidetik)
 *   dan versi isinya disimpan di `localStorage` (`milklife-keputusan-panitia`,
 *   isi `<waktu>|<versi>`); jendela tampil lagi bila sudah lewat satu jam, bila
 *   versinya beda dengan `data-jendela-keputusan-versi` (admin mengubah judul
 *   atau isi, K235), bila isinya bukan waktu (misalnya tanggal dari versi
 *   lama), atau bila jam perangkat mundur. Simpanan lama tanpa versi dianggap
 *   versi yang sama. Bila penyimpanan tidak bisa dipakai (mode privat,
 *   diblokir), jendela tetap boleh tampil.
 * - `data-jendela-keputusan="selalu"` (Cek Pendaftaran): tampil setiap kali
 *   halaman memuatnya, yaitu setiap hasil cek tampil.
 *
 * Modal Flowbite (`window.Modal`): Esc dan ketuk latar menutup jendela. Fokus
 * pindah ke tombol "Saya mengerti" saat terbuka, Tab berputar di dalam
 * jendela, dan fokus kembali ke elemen sebelumnya saat ditutup.
 *
 * Koordinasi dengan jendela pengumuman admin (F12-06, K202): selama jendela
 * ini terbuka `document.body.dataset.jendelaTerbuka = '1'`; saat ditutup
 * atribut itu dihapus dan peristiwa `jendela:tutup` dikirim ke `document`.
 * Bila jendela lain sedang terbuka, jendela ini menunggu `jendela:tutup`.
 */
(function () {
    'use strict';

    var KUNCI = 'milklife-keputusan-panitia';
    var elemen = document.querySelector('[data-jendela-keputusan]');

    if (!elemen || typeof window.Modal !== 'function') {
        return;
    }

    var SATU_JAM = 60 * 60 * 1000;
    var berkala = elemen.getAttribute('data-jendela-keputusan') !== 'selalu';
    var versi = elemen.getAttribute('data-jendela-keputusan-versi') || '';
    var tombolUtama = elemen.querySelector('[data-jendela-keputusan-utama]');
    var sebelumnya = null;
    var terbuka = false;

    function baruSaja() {
        try {
            var simpanan = window.localStorage.getItem(KUNCI) || '';
            var cocok = /^(\d+)(?:\|([0-9a-f]*))?$/.exec(simpanan);

            if (!cocok || (cocok[2] !== undefined && cocok[2] !== versi)) {
                return false;
            }

            var selisih = Date.now() - parseInt(cocok[1], 10);

            return selisih >= 0 && selisih < SATU_JAM;
        } catch (e) {
            return false;
        }
    }

    function catatTampil() {
        try {
            window.localStorage.setItem(KUNCI, String(Date.now()) + (versi === '' ? '' : '|' + versi));
        } catch (e) {
            // Penyimpanan tidak bisa dipakai: jendela mungkin tampil lagi, tidak apa-apa.
        }
    }

    var modal = new window.Modal(elemen, {
        backdrop: 'dynamic',
        closable: true,
        onShow: function () {
            terbuka = true;
            document.body.dataset.jendelaTerbuka = '1';
        },
        onHide: function () {
            if (!terbuka) {
                return;
            }

            terbuka = false;
            delete document.body.dataset.jendelaTerbuka;
            document.dispatchEvent(new CustomEvent('jendela:tutup', { detail: { jendela: 'keputusan' } }));

            if (sebelumnya && typeof sebelumnya.focus === 'function' && document.contains(sebelumnya)) {
                sebelumnya.focus();
            }
            sebelumnya = null;
        }
    }, { id: 'jendela-keputusan', override: true });

    elemen.querySelectorAll('[data-jendela-keputusan-tutup]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            modal.hide();
        });
    });

    // Tab dan Shift+Tab berputar di dalam jendela selama terbuka.
    elemen.addEventListener('keydown', function (kejadian) {
        if (kejadian.key !== 'Tab') {
            return;
        }

        var bisaFokus = Array.prototype.filter.call(
            elemen.querySelectorAll('a[href], button:not([disabled])'),
            function (el) { return el.offsetParent !== null; }
        );

        if (bisaFokus.length === 0) {
            return;
        }

        var awal = bisaFokus[0];
        var akhir = bisaFokus[bisaFokus.length - 1];

        if (kejadian.shiftKey && document.activeElement === awal) {
            kejadian.preventDefault();
            akhir.focus();
        } else if (!kejadian.shiftKey && document.activeElement === akhir) {
            kejadian.preventDefault();
            awal.focus();
        }
    });

    function tampilkan() {
        // Jendela lain (pengumuman admin) sedang terbuka: tunggu sampai ditutup.
        if (document.body.dataset.jendelaTerbuka === '1') {
            document.addEventListener('jendela:tutup', function tunggu() {
                document.removeEventListener('jendela:tutup', tunggu);
                window.setTimeout(tampilkan, 0);
            });
            return;
        }

        sebelumnya = document.activeElement;
        modal.show();

        if (berkala) {
            catatTampil();
        }

        if (tombolUtama) {
            // Tanpa cincin fokus saat jendela dibuka (K230); cincin tetap
            // muncul begitu pengunjung memakai papan ketik.
            tombolUtama.focus({ focusVisible: false });
        }
    }

    if (berkala && baruSaja()) {
        return;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tampilkan);
    } else {
        tampilkan();
    }
})();
