// Bayangan tepi tabel publik yang menggulir mendatar (F14-10, K254).
//
// Setiap `.tabel-publik` berisi `.tabel-publik-gulir`. Selama masih ada isi
// tersembunyi di kiri atau kanan, bingkai diberi `data-gulir-kiri` atau
// `data-gulir-kanan`; gaya bayangannya di `masukan.css` (blok F14-10).
// Tabel yang dipasang belakangan (misalnya hasil saringan Peserta) ikut
// diperiksa lewat MutationObserver.
(() => {
    'use strict';

    const periksa = (bingkai) => {
        const gulir = bingkai.querySelector('.tabel-publik-gulir');

        if (!gulir) {
            return;
        }

        const sisa = gulir.scrollWidth - gulir.clientWidth;
        bingkai.toggleAttribute('data-gulir-kiri', gulir.scrollLeft > 1);
        bingkai.toggleAttribute('data-gulir-kanan', sisa - gulir.scrollLeft > 1);
    };

    const pasang = (bingkai) => {
        if (bingkai.dataset.tabelPublikSiap) {
            return;
        }

        bingkai.dataset.tabelPublikSiap = '1';
        const gulir = bingkai.querySelector('.tabel-publik-gulir');

        if (gulir) {
            gulir.addEventListener('scroll', () => periksa(bingkai), { passive: true });
        }

        periksa(bingkai);
    };

    const semua = () => document.querySelectorAll('.tabel-publik').forEach(pasang);
    const segarkan = () => document.querySelectorAll('.tabel-publik').forEach(periksa);

    semua();
    window.addEventListener('resize', segarkan, { passive: true });
    window.addEventListener('load', segarkan);

    if ('MutationObserver' in window) {
        let tertunda = false;
        new MutationObserver(() => {
            if (tertunda) {
                return;
            }

            tertunda = true;
            requestAnimationFrame(() => {
                tertunda = false;
                semua();
                segarkan();
            });
        }).observe(document.body, { childList: true, subtree: true });
    }
})();
