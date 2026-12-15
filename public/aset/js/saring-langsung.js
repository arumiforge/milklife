/*
 * Saringan langsung berlaku (F18-01, K398 butir 6): formulir
 * `[data-saring-langsung]` dikirim begitu pilihan (`select`, kotak centang,
 * tombol radio) diganti, seperti saringan halaman lain. Kotak ketik (Cari)
 * tetap berlaku saat Enter ditekan. Tombol Saring tetap ada untuk tanpa skrip.
 * Dipakai Lembar juri, Isian wasit (`admin/juri/_daftar_babak`), dan Hasil
 * lomba (`admin/hasil`).
 */
(function () {
    'use strict';

    Array.prototype.forEach.call(document.querySelectorAll('form[data-saring-langsung]'), function (form) {
        if (form.dataset.saringLangsungAktif === '1') {
            return;
        }
        form.dataset.saringLangsungAktif = '1';
        form.addEventListener('change', function (e) {
            var kotak = e.target;
            if (!(kotak instanceof HTMLSelectElement) && !(kotak instanceof HTMLInputElement && (kotak.type === 'checkbox' || kotak.type === 'radio'))) {
                return;
            }
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    });
}());
