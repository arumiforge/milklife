/*
 * Tautan lama ke jangkar bagian halaman Pengaturan yang kini dipecah menjadi
 * pil (F16-09, K325), misalnya `…/pengumuman#formulir-pengumuman` atau
 * `…/cadangan#salinan-r2` dari penanda buku atau pesan lama.
 *
 * Jangkar tidak dikirim ke server, jadi pengalihannya di sini: bila alamat
 * membawa `#jangkar` yang tidak ada di pil yang sedang dibuka, cari tab pil
 * yang bagiannya memuat jangkar itu (`data-jangkar-pil`, daftar id dipisah
 * spasi, ditulis `App\Libraries\Panel\PilPengaturan::butir()`), lalu buka
 * pil itu dengan jangkar yang sama. Tanpa JavaScript pil pertama tetap
 * terbuka dan pil lain bisa dipilih dari deretan pil.
 */
(function () {
    'use strict';

    var jangkar = '';

    try {
        jangkar = decodeURIComponent(window.location.hash.slice(1));
    } catch (e) {
        return;
    }

    if (jangkar === '' || document.getElementById(jangkar)) {
        return;
    }

    var tab = document.querySelectorAll('[data-jangkar-pil]');

    for (var i = 0; i < tab.length; i++) {
        var daftar = (tab[i].getAttribute('data-jangkar-pil') || '').split(/\s+/);

        if (daftar.indexOf(jangkar) !== -1 && tab[i].getAttribute('aria-current') === null) {
            window.location.replace(tab[i].href.split('#')[0] + '#' + encodeURIComponent(jangkar));

            return;
        }
    }
})();
