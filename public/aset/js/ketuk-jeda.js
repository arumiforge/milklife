/*
 * Ketuk untuk menjeda (F14-05, K238): satu pola untuk semua yang bergerak
 * sendiri di halaman publik (carousel foto pembuka, teks berjalan, dan Our
 * Athletes F14-06). Tanpa tombol.
 *
 *     var jeda = window.KetukJeda.pasang(wadah, {
 *         ubah: function (berhenti) { ... },      // setiap keadaan berganti
 *         bisa: function () { return true; },     // opsional: false = ketukan diabaikan
 *         tautanMenjedaDulu: true,                // opsional, lihat di bawah
 *         tempatTanda: elemen,                    // opsional, bawaan: wadah
 *         tandaMelayang: true,                    // opsional, bawaan: true
 *         letakTanda: 'right-3 top-3',            // opsional, kelas letak tanda melayang
 *         kelasTanda: '…'                         // opsional, warna tanda
 *     });
 *     jeda.berhenti();   // true selama dijeda, ditunjuk, difokus, atau kurangi gerak
 *     jeda.dijeda();     // true selama dijeda ketukan
 *     jeda.lepas();      // jalankan lagi
 *
 * Keadaan "berhenti" bila salah satu benar:
 * - dijeda: pengunjung mengetuk atau mengeklik wadah; ketukan berikutnya
 *   menjalankan lagi. Ketukan pada tautan, tombol, dan isian di dalam wadah
 *   tidak dihitung (tetap bekerja seperti biasa), kecuali elemen bertanda
 *   `data-tanpa-ketuk-jeda` di luar itu. Dengan `tautanMenjedaDulu`, ketukan
 *   jari pertama pada tautan selagi bergerak hanya menjeda; tautan baru
 *   terbuka pada ketukan berikutnya. Tetikus dan papan ketik tetap membuka
 *   tautan langsung (selama ditunjuk, isi sudah berhenti).
 * - ditunjuk: penunjuk tetikus di atas wadah (bukan sentuhan, supaya status
 *   hover yang tertinggal di ponsel tidak menahan gerak).
 * - difokus: fokus papan ketik (`:focus-visible`) ada di dalam wadah.
 * - kurangi gerak (`prefers-reduced-motion: reduce`); ketukan diabaikan.
 *
 * Atribut di wadah: `data-ketuk-jeda` (terpasang), `data-dijeda` (selama
 * dijeda ketukan), `data-berhenti` (selama berhenti karena apa pun), untuk
 * CSS, misalnya `[data-berhenti] .isi { animation-play-state: paused; }`.
 *
 * Tanda: pil kecil "Dijeda" (`[data-tanda-jeda]`, `aria-hidden`) tampil
 * selama dijeda ketukan, melayang di pojok kanan atas wadah atau di dalam
 * `tempatTanda`. Pembaca layar mendengar "Dijeda" lewat wilayah
 * `aria-live="polite"` tersendiri (`[data-pengumuman-jeda]`, `sr-only`).
 */
(function () {
    'use strict';

    if (window.KetukJeda) {
        return;
    }

    var KENDALI = 'a[href], button, input, select, textarea, label, summary, [data-tanpa-ketuk-jeda]';
    var KELAS_TANDA = 'pointer-events-none inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold leading-none shadow-lembut';
    var WARNA_TANDA = 'bg-primary-950/85 text-white';
    var kurangGerak = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

    function fokusPapanKetik(el) {
        try {
            return el.matches(':focus-visible');
        } catch (e) {
            return true;
        }
    }

    function buatTanda(pilihan) {
        var tanda = document.createElement('span');
        tanda.className = KELAS_TANDA + ' ' + (pilihan.kelasTanda || WARNA_TANDA)
            + (pilihan.tandaMelayang === false ? '' : ' absolute z-30 ' + (pilihan.letakTanda || 'right-3 top-3'));
        tanda.setAttribute('data-tanda-jeda', '');
        tanda.setAttribute('aria-hidden', 'true');
        tanda.hidden = true;

        // Lambang jeda dari dua batang, tanpa berkas ikon.
        var lambang = document.createElement('span');
        lambang.className = 'flex gap-0.5';
        for (var i = 0; i < 2; i++) {
            var batang = document.createElement('span');
            batang.className = 'block h-2.5 w-1 rounded-sm bg-current';
            lambang.appendChild(batang);
        }
        tanda.appendChild(lambang);
        tanda.appendChild(document.createTextNode('Dijeda'));

        return tanda;
    }

    function pasang(wadah, pilihan) {
        pilihan = pilihan || {};

        var dijeda = false;
        var ditunjuk = false;
        var difokus = false;
        var jariTerakhir = false;

        var tanda = buatTanda(pilihan);
        var pengumuman = document.createElement('span');
        pengumuman.className = 'sr-only';
        pengumuman.setAttribute('aria-live', 'polite');
        pengumuman.setAttribute('data-pengumuman-jeda', '');
        (pilihan.tempatTanda || wadah).appendChild(tanda);
        wadah.appendChild(pengumuman);
        wadah.setAttribute('data-ketuk-jeda', '');

        function bisa() {
            return !kurangGerak.matches && (typeof pilihan.bisa !== 'function' || pilihan.bisa());
        }

        function berhenti() {
            return dijeda || ditunjuk || difokus || kurangGerak.matches;
        }

        function perbarui() {
            var henti = berhenti();
            wadah.toggleAttribute('data-dijeda', dijeda);
            wadah.toggleAttribute('data-berhenti', henti);
            tanda.hidden = !dijeda;
            if (typeof pilihan.ubah === 'function') {
                pilihan.ubah(henti);
            }
        }

        function aturJeda(nilai) {
            if (nilai === dijeda) {
                return;
            }
            dijeda = nilai;
            pengumuman.textContent = nilai ? 'Dijeda' : '';
            perbarui();
        }

        wadah.addEventListener('pointerdown', function (e) {
            jariTerakhir = e.pointerType === 'touch' || e.pointerType === 'pen';
        });

        wadah.addEventListener('click', function (e) {
            if (e.defaultPrevented) {
                return;
            }
            var kendali = e.target.closest ? e.target.closest(KENDALI) : null;
            if (kendali && wadah.contains(kendali)) {
                // `detail` 0: klik dari papan ketik (Enter), bukan ketukan.
                var tahanTautan = pilihan.tautanMenjedaDulu && kendali.matches('a[href]')
                    && jariTerakhir && e.detail !== 0 && !dijeda && bisa();
                if (!tahanTautan) {
                    return;
                }
                e.preventDefault();
            }
            if (!dijeda && !bisa()) {
                return;
            }
            aturJeda(!dijeda);
        });

        wadah.addEventListener('pointerenter', function (e) {
            if (e.pointerType === 'mouse') {
                ditunjuk = true;
                perbarui();
            }
        });
        wadah.addEventListener('pointerleave', function (e) {
            if (e.pointerType === 'mouse' && ditunjuk) {
                ditunjuk = false;
                perbarui();
            }
        });

        wadah.addEventListener('focusin', function (e) {
            var baru = fokusPapanKetik(e.target);
            if (baru !== difokus) {
                difokus = baru;
                perbarui();
            }
        });
        // Fokus yang pindah ke elemen lain di dalam wadah ditangani `focusin`.
        wadah.addEventListener('focusout', function (e) {
            if (difokus && !(e.relatedTarget && wadah.contains(e.relatedTarget))) {
                difokus = false;
                perbarui();
            }
        });

        if (typeof kurangGerak.addEventListener === 'function') {
            kurangGerak.addEventListener('change', function () {
                if (kurangGerak.matches) {
                    aturJeda(false);
                }
                perbarui();
            });
        }

        perbarui();

        return {
            berhenti: berhenti,
            dijeda: function () { return dijeda; },
            lepas: function () { aturJeda(false); }
        };
    }

    window.KetukJeda = { pasang: pasang };
}());
