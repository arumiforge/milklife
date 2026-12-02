/*
 * Isian jam 24 jam (K217, `komponen('isian_jam')`): kotak teks bertanda
 * `data-isian-jam` dirapikan menjadi `07.00` saat ditinggalkan. Isian
 * `07.00`, `07:00`, `7.00`, dan `0700` diterima; yang tidak terbaca dibiarkan
 * apa adanya supaya server menampilkan pesannya (`urai_jam()` di
 * `aplikasi_helper.php` memakai aturan yang sama).
 *
 * `window.IsianJam` dipakai skrip lain:
 * - `urai(teks)` → `'07:00'` atau `null`;
 * - `tulis('07:00')` → `'07.00'`;
 * - `isi(kotak, '07:00')` mengisi kotak dengan bentuk `07.00`.
 */
(function () {
    'use strict';

    function urai(teks) {
        var t = String(teks || '').trim();
        var c = t.match(/^([01]?\d|2[0-3])[.:]([0-5]\d)(?:[.:]00)?$/) || t.match(/^([01]\d|2[0-3])([0-5]\d)$/);

        return c ? ('0' + parseInt(c[1], 10)).slice(-2) + ':' + c[2] : null;
    }

    function tulis(jam) {
        var j = urai(jam);

        return j ? j.replace(':', '.') : '';
    }

    function rapikan(kotak) {
        var rapi = tulis(kotak.value);

        if (rapi !== '' && rapi !== kotak.value) {
            kotak.value = rapi;
        }
    }

    function isi(kotak, jam) {
        kotak.value = tulis(jam);
    }

    function padaJam(e) {
        if (e.target && e.target.matches && e.target.matches('input[data-isian-jam]')) {
            rapikan(e.target);
        }
    }

    // `change` dulu supaya skrip lain yang mendengar `change` membaca nilai rapi.
    document.addEventListener('change', padaJam, true);
    document.addEventListener('focusout', padaJam);

    window.IsianJam = { urai: urai, tulis: tulis, isi: isi, rapikan: rapikan };
}());
