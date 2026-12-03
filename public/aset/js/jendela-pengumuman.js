/*
 * Jendela pengumuman di tengah halaman (F12-06, K202).
 *
 * Markah `<dialog data-jendela-pengumuman>` dari
 * `tata_letak/_jendela_pengumuman.php`. `showModal()` memberi fokus ke dalam
 * jendela, menahan fokus di sana, dan menutup dengan Esc; fokus kembali ke
 * tempat semula saat ditutup. Klik di luar jendela juga menutupnya.
 *
 * Halaman publik: jendela terbuka sendiri sekali per versi per pengunjung.
 * Versi yang sudah dilihat disimpan di `localStorage` (kunci `data-kunci`);
 * bila penyimpanan diblokir, jendela tetap bisa tampil.
 *
 * Tidak bersamaan dengan jendela lain (jendela resmi K200, F12-04): selama
 * `document.body.dataset.jendelaTerbuka` terisi, jendela ini menunggu event
 * `jendela:tutup` di `document`. Saat jendela ini terbuka, atribut yang sama
 * diisi `'1'`; saat ditutup atribut dilepas dan event `jendela:tutup` dikirim.
 *
 * Pratinjau admin (`data-pratinjau`): dibuka tombol
 * `[data-buka-pratinjau-pengumuman]`, tanpa menyentuh `localStorage`.
 */
(function () {
    'use strict';

    var jendela = document.querySelector('[data-jendela-pengumuman]');

    if (!jendela || typeof jendela.showModal !== 'function') {
        return;
    }

    var pratinjau = jendela.hasAttribute('data-pratinjau');
    var versi = jendela.getAttribute('data-versi') || '';
    var kunci = jendela.getAttribute('data-kunci') || 'milklife-pengumuman-dilihat';
    var pemicu = null;
    var terbukaOlehKu = false;

    function sudahDilihat() {
        try {
            return window.localStorage.getItem(kunci) === versi;
        } catch (e) {
            return false;
        }
    }

    function tandaiDilihat() {
        try {
            window.localStorage.setItem(kunci, versi);
        } catch (e) {
            // Penyimpanan diblokir: jendela bisa tampil lagi di halaman berikutnya.
        }
    }

    function buka() {
        if (jendela.open) {
            return;
        }

        pemicu = document.activeElement;
        jendela.querySelectorAll('iframe[data-src]').forEach(function (bingkai) {
            bingkai.src = bingkai.getAttribute('data-src');
        });
        jendela.showModal();
        document.body.dataset.jendelaTerbuka = '1';

        // `showModal()` memfokus tombol pertama; tanpa cincin fokus saat dibuka (K230).
        var pertama = jendela.querySelector('[data-jendela-pengumuman-tutup]');

        if (pertama && document.activeElement === pertama) {
            pertama.focus({ focusVisible: false });
        }
        terbukaOlehKu = true;

        if (!pratinjau) {
            tandaiDilihat();
        }
    }

    jendela.addEventListener('close', function () {
        // Hentikan video: sematan dilepas, video unggahan dijeda.
        jendela.querySelectorAll('iframe[data-src]').forEach(function (bingkai) {
            bingkai.removeAttribute('src');
            bingkai.src = 'about:blank';
        });
        jendela.querySelectorAll('video').forEach(function (video) {
            video.pause();
        });

        if (terbukaOlehKu) {
            delete document.body.dataset.jendelaTerbuka;
            terbukaOlehKu = false;
        }

        document.dispatchEvent(new CustomEvent('jendela:tutup', { detail: { jendela: 'pengumuman' } }));

        if (pemicu && typeof pemicu.focus === 'function' && document.contains(pemicu)) {
            pemicu.focus();
        }

        pemicu = null;
    });

    // Klik di latar gelap (di luar bingkai jendela) menutup jendela.
    jendela.addEventListener('click', function (kejadian) {
        if (kejadian.target === jendela) {
            jendela.close();
        }
    });

    if (pratinjau) {
        document.querySelectorAll('[data-buka-pratinjau-pengumuman]').forEach(function (tombol) {
            tombol.hidden = false;
            tombol.addEventListener('click', buka);
        });
        return;
    }

    if (sudahDilihat()) {
        return;
    }

    function coba() {
        if (sudahDilihat()) {
            return;
        }

        // Jendela lain sedang terbuka: tunggu sampai ditutup.
        if (document.body.dataset.jendelaTerbuka) {
            document.addEventListener('jendela:tutup', function () {
                window.setTimeout(coba, 600);
            }, { once: true });
            return;
        }

        buka();
    }

    // Beri kesempatan jendela resmi (K200) terbuka lebih dulu.
    function mulai() {
        window.setTimeout(coba, 1200);
    }

    if (document.readyState === 'complete') {
        mulai();
    } else {
        window.addEventListener('load', mulai, { once: true });
    }
}());
