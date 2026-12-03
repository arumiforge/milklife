/*
 * Gelembung atlet "Our Athletes" di halaman depan (F13-09, K228), markah di
 * `app/Views/beranda/_tokoh.php`.
 *
 * Semua gelembung (paling banyak 12) sudah ditulis server. Yang tampil
 * sekaligus sebanyak `--jumlah-gelembung` (CSS: 4 di ponsel, 6 mulai md);
 * setiap `JEDA_GANTI` milidetik satu gelembung diganti atlet berikutnya yang
 * belum tampil, bergiliran dari kiri ke kanan.
 *
 * - Kurangi gerak (`prefers-reduced-motion: reduce`): gelembung diam, tidak
 *   bergantian, tombol Jeda tidak tampil.
 * - Tombol Jeda (`[data-gelembung-jeda]`, `aria-pressed`) menghentikan dan
 *   melanjutkan pergantian. Pergantian juga berhenti selama kursor (perangkat
 *   bertetikus) atau fokus ada di daftar, tab tidak terlihat, atau bagian tidak tampak di layar.
 * - Daftar `aria-live="off"`: pergantian tidak dibacakan pembaca layar.
 */
(function () {
    'use strict';

    var daftar = document.querySelector('[data-gelembung-atlet]');

    if (!daftar) {
        return;
    }

    var JEDA_GANTI = 3500;
    var LAMA_KELUAR = 400;
    var wadah = daftar.closest('[data-gelembung-atlet-wadah]') || daftar.parentNode;
    var tombol = wadah.querySelector('[data-gelembung-jeda]');
    var kurangGerak = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
    var semua = Array.prototype.slice.call(daftar.querySelectorAll('[data-gelembung]'));
    var giliran = 0;
    var pewaktu = null;
    var dijeda = false;
    var ditahan = false;
    var terlihat = true;

    function jumlahTampil() {
        var n = parseInt(window.getComputedStyle(daftar).getPropertyValue('--jumlah-gelembung'), 10);

        return n > 0 ? n : 4;
    }

    function tampil() {
        return semua.filter(function (li) { return !li.hidden; });
    }

    // Susun ulang: gelembung pertama sebanyak jumlah tampil terlihat, sisanya disembunyikan.
    function aturJumlah() {
        var n = jumlahTampil();
        tampil().slice(n).forEach(function (li) {
            li.hidden = true;
        });

        for (var i = 0; tampil().length < n && i < semua.length; i++) {
            if (semua[i].hidden) {
                semua[i].hidden = false;
                daftar.appendChild(semua[i]);
            }
        }

        giliran = giliran % Math.max(1, n);
    }

    function ganti() {
        var sekarang = Array.prototype.filter.call(daftar.children, function (li) { return !li.hidden; });
        var cadangan = semua.filter(function (li) { return li.hidden; });

        if (sekarang.length === 0 || cadangan.length === 0) {
            return;
        }

        var keluar = sekarang[giliran % sekarang.length];
        // Atlet yang paling lama tidak tampil: paling depan di antrean `semua`.
        var masuk = cadangan[0];

        giliran = (giliran + 1) % sekarang.length;
        keluar.classList.add('keluar');

        window.setTimeout(function () {
            keluar.classList.remove('keluar');
            daftar.insertBefore(masuk, keluar);
            keluar.hidden = true;
            masuk.hidden = false;
            masuk.classList.add('masuk');

            // Yang keluar pindah ke akhir antrean supaya semua atlet mendapat giliran.
            semua.splice(semua.indexOf(masuk), 1);
            semua.splice(semua.indexOf(keluar), 1);
            semua.push(keluar);
            semua.unshift(masuk);

            window.setTimeout(function () {
                masuk.classList.remove('masuk');
            }, 700);
        }, LAMA_KELUAR);
    }

    function jalan() {
        return !kurangGerak.matches && !dijeda && !ditahan && terlihat && !document.hidden && semua.length > jumlahTampil();
    }

    function atur() {
        window.clearInterval(pewaktu);
        pewaktu = null;
        daftar.classList.toggle('jeda', dijeda || ditahan);

        if (tombol) {
            tombol.hidden = kurangGerak.matches || semua.length <= jumlahTampil();
        }

        if (jalan()) {
            pewaktu = window.setInterval(function () {
                if (jalan()) {
                    ganti();
                }
            }, JEDA_GANTI);
        }
    }

    function aturTombol() {
        if (!tombol) {
            return;
        }

        tombol.setAttribute('aria-pressed', dijeda ? 'true' : 'false');
        tombol.querySelector('[data-ikon-jeda]').hidden = dijeda;
        tombol.querySelector('[data-ikon-lanjut]').hidden = !dijeda;
    }

    daftar.setAttribute('aria-live', 'off');
    aturJumlah();
    daftar.classList.add('siap');

    if (tombol) {
        tombol.addEventListener('click', function () {
            dijeda = !dijeda;
            aturTombol();
            atur();
        });
    }

    // Kursor di atas daftar menahan pergantian, hanya di perangkat bertetikus:
    // di layar sentuh ketukan juga memicu `mouseenter` dan menahan terus.
    var adaKursor = window.matchMedia && window.matchMedia('(hover: hover)').matches;

    if (adaKursor) {
        daftar.addEventListener('mouseenter', function () {
            ditahan = true;
            atur();
        });

        daftar.addEventListener('mouseleave', function () {
            ditahan = daftar.contains(document.activeElement);
            atur();
        });
    }

    daftar.addEventListener('focusin', function () {
        ditahan = true;
        atur();
    });

    daftar.addEventListener('focusout', function (e) {
        ditahan = daftar.contains(e.relatedTarget) || (adaKursor && daftar.matches(':hover'));
        atur();
    });

    document.addEventListener('visibilitychange', atur);

    if (kurangGerak.addEventListener) {
        kurangGerak.addEventListener('change', atur);
    }

    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (isian) {
            terlihat = isian[0].isIntersecting;
            atur();
        }).observe(daftar);
    }

    var tundaUkuran = null;

    window.addEventListener('resize', function () {
        window.clearTimeout(tundaUkuran);
        tundaUkuran = window.setTimeout(function () {
            aturJumlah();
            atur();
        }, 200);
    });

    aturTombol();
    atur();
})();
