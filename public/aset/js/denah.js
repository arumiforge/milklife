/*
 * Penampil denah venue di halaman Jadwal (F14-08, K246).
 *
 * Markah di `jadwal/index.php`: tautan `[data-perbesar-denah]` dan
 * `<dialog data-penampil-denah>`. Tanpa JavaScript tautan membuka berkas
 * gambar seperti biasa. Dengan JavaScript tautan membuka jendela layar penuh
 * di halaman yang sama:
 *
 * - geser dengan satu jari atau tetikus, cubit dengan dua jari, roda tetikus
 *   memperbesar di titik penunjuk;
 * - tombol − dan + (`data-denah-aksi="kecil"`/`"besar"`), Ukuran awal
 *   (`"awal"`), dan Tutup (`"tutup"`); papan ketik: + − 0 dan panah;
 * - ditutup dengan Esc (bawaan `<dialog>`), tombol Tutup, atau ketuk latar
 *   di luar gambar; fokus kembali ke tautan.
 *
 * Ukuran awal = seluruh denah terlihat di layar. Perbesaran paling kecil
 * ukuran awal, paling besar 8 kali ukuran awal (setidaknya 3 kali ukuran asli).
 * Tanpa pustaka.
 */
(function () {
    'use strict';

    var pemicu = document.querySelector('[data-perbesar-denah]');
    var jendela = document.querySelector('dialog[data-penampil-denah]');

    if (!pemicu || !jendela || typeof jendela.showModal !== 'function') {
        return;
    }

    var wadah = jendela.querySelector('[data-denah-wadah]');
    var gambar = jendela.querySelector('[data-denah-gambar]');
    var teksSkala = jendela.querySelector('[data-denah-skala]');
    var LANGKAH = 1.5;

    // Keadaan tampilan: gambar ukuran asli digeser (x, y) lalu diskalakan s.
    var s = 1;
    var x = 0;
    var y = 0;
    var sAwal = 1;
    var sMaks = 8;

    // Penunjuk aktif (jari/tetikus) per pointerId, untuk geser dan cubit.
    var penunjuk = {};
    var gerakAwal = null;
    var bergeser = false;
    // Ketukan dimulai di luar gambar (penunjuk ditangkap wadah, jadi target saat lepas selalu wadah).
    var mulaiDiLatar = false;

    function ukuranAsli() {
        return {
            w: gambar.naturalWidth || parseInt(gambar.getAttribute('width'), 10) || 0,
            h: gambar.naturalHeight || parseInt(gambar.getAttribute('height'), 10) || 0,
        };
    }

    function batasi(nilai, bawah, atas) {
        return Math.min(Math.max(nilai, bawah), atas);
    }

    // Gambar yang lebih kecil dari wadah ditaruh di tengah; yang lebih besar tidak boleh lepas dari tepi.
    function rapikan() {
        var asli = ukuranAsli();
        var lebar = asli.w * s;
        var tinggi = asli.h * s;
        var lw = wadah.clientWidth;
        var lh = wadah.clientHeight;

        x = lebar <= lw ? (lw - lebar) / 2 : batasi(x, lw - lebar, 0);
        y = tinggi <= lh ? (lh - tinggi) / 2 : batasi(y, lh - tinggi, 0);
    }

    function gambarUlang() {
        rapikan();
        gambar.style.transform = 'translate(' + x + 'px, ' + y + 'px) scale(' + s + ')';

        if (teksSkala) {
            teksSkala.textContent = Math.round((s / sAwal) * 100) + '%';
        }
    }

    function ukuranAwal() {
        var asli = ukuranAsli();

        if (!asli.w || !asli.h || !wadah.clientWidth || !wadah.clientHeight) {
            return;
        }

        sAwal = Math.min(wadah.clientWidth / asli.w, wadah.clientHeight / asli.h);
        sMaks = Math.max(sAwal * 8, 3);
        s = sAwal;
        x = 0;
        y = 0;
        gambarUlang();
    }

    // Perbesar ke skala baru dengan titik (px, py) di wadah tetap di tempatnya.
    function skalaKe(baru, px, py) {
        baru = batasi(baru, sAwal, sMaks);

        if (px === undefined) {
            px = wadah.clientWidth / 2;
            py = wadah.clientHeight / 2;
        }

        x = px - ((px - x) * baru) / s;
        y = py - ((py - y) * baru) / s;
        s = baru;
        gambarUlang();
    }

    function titikWadah(e) {
        var kotak = wadah.getBoundingClientRect();

        return { x: e.clientX - kotak.left, y: e.clientY - kotak.top };
    }

    function buka() {
        jendela.showModal();
        document.body.style.overflow = 'hidden';

        // Gambar `loading="lazy"` baru dimuat saat jendela tampil; ukuran awal diulang setelah termuat.
        ukuranAwal();

        if (!gambar.complete || !gambar.naturalWidth) {
            gambar.addEventListener('load', ukuranAwal, { once: true });
        }
    }

    function tutup() {
        if (jendela.open) {
            jendela.close();
        }
    }

    pemicu.addEventListener('click', function (e) {
        // Tombol tengah atau Ctrl/Cmd tetap membuka gambar di tab baru.
        if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) {
            return;
        }

        e.preventDefault();
        buka();
    });

    jendela.addEventListener('close', function () {
        document.body.style.overflow = '';
        penunjuk = {};
        gerakAwal = null;
        pemicu.focus();
    });

    jendela.querySelectorAll('[data-denah-aksi]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var aksi = tombol.getAttribute('data-denah-aksi');

            if (aksi === 'besar') {
                skalaKe(s * LANGKAH);
            } else if (aksi === 'kecil') {
                skalaKe(s / LANGKAH);
            } else if (aksi === 'awal') {
                ukuranAwal();
            } else if (aksi === 'tutup') {
                tutup();
            }
        });
    });

    jendela.addEventListener('keydown', function (e) {
        var geser = 60;
        var peta = { ArrowLeft: [geser, 0], ArrowRight: [-geser, 0], ArrowUp: [0, geser], ArrowDown: [0, -geser] };

        if (e.target.closest && e.target.closest('button') && (e.key === 'Enter' || e.key === ' ')) {
            return;
        }

        if (e.key === '+' || e.key === '=') {
            skalaKe(s * LANGKAH);
        } else if (e.key === '-' || e.key === '_') {
            skalaKe(s / LANGKAH);
        } else if (e.key === '0') {
            ukuranAwal();
        } else if (peta[e.key]) {
            x += peta[e.key][0];
            y += peta[e.key][1];
            gambarUlang();
        } else {
            return;
        }

        e.preventDefault();
    });

    wadah.addEventListener('wheel', function (e) {
        e.preventDefault();
        var t = titikWadah(e);
        // deltaMode 1 = baris; satu takik roda kira-kira 100 piksel.
        var delta = e.deltaY * (e.deltaMode === 1 ? 33 : 1);

        skalaKe(s * Math.exp(-delta / 400), t.x, t.y);
    }, { passive: false });

    function jarakDanTengah() {
        var daftar = Object.keys(penunjuk).map(function (k) {
            return penunjuk[k];
        });
        var a = daftar[0];
        var b = daftar[1];

        return {
            jarak: Math.hypot(a.x - b.x, a.y - b.y),
            x: (a.x + b.x) / 2,
            y: (a.y + b.y) / 2,
        };
    }

    // Titik awal gerakan dari penunjuk yang sedang aktif (dipanggil saat jumlahnya berubah).
    function mulaiGerak() {
        var kunci = Object.keys(penunjuk);

        if (kunci.length === 0) {
            gerakAwal = null;
        } else if (kunci.length === 1) {
            var p = penunjuk[kunci[0]];
            gerakAwal = { px: p.x, py: p.y, x: x, y: y };
        } else {
            var m = jarakDanTengah();
            gerakAwal = { jarak: m.jarak || 1, tx: m.x, ty: m.y, s: s, x: x, y: y };
        }
    }

    wadah.addEventListener('pointerdown', function (e) {
        if (e.pointerType === 'mouse' && e.button !== 0) {
            return;
        }

        mulaiDiLatar = Object.keys(penunjuk).length === 0 && e.target !== gambar;
        wadah.setPointerCapture(e.pointerId);
        penunjuk[e.pointerId] = titikWadah(e);
        bergeser = Object.keys(penunjuk).length > 1;
        mulaiGerak();
    });

    wadah.addEventListener('pointermove', function (e) {
        if (!penunjuk[e.pointerId] || !gerakAwal) {
            return;
        }

        penunjuk[e.pointerId] = titikWadah(e);
        var kunci = Object.keys(penunjuk);

        if (kunci.length === 1) {
            var p = penunjuk[kunci[0]];
            var dx = p.x - gerakAwal.px;
            var dy = p.y - gerakAwal.py;

            if (Math.abs(dx) + Math.abs(dy) > 6) {
                bergeser = true;
            }

            x = gerakAwal.x + dx;
            y = gerakAwal.y + dy;
            gambarUlang();
        } else {
            // Cubit: skala mengikuti jarak dua jari, titik tengahnya ikut bergeser.
            var m = jarakDanTengah();
            var baru = batasi(gerakAwal.s * (m.jarak / gerakAwal.jarak), sAwal, sMaks);

            x = m.x - ((gerakAwal.tx - gerakAwal.x) * baru) / gerakAwal.s;
            y = m.y - ((gerakAwal.ty - gerakAwal.y) * baru) / gerakAwal.s;
            s = baru;
            gambarUlang();
        }
    });

    function lepas(e) {
        if (!penunjuk[e.pointerId]) {
            return;
        }

        var ketukLatar = e.type === 'pointerup' && !bergeser && Object.keys(penunjuk).length === 1 && mulaiDiLatar;

        delete penunjuk[e.pointerId];
        mulaiGerak();

        // Ketuk di luar gambar (tanpa menggeser) menutup jendela.
        if (ketukLatar) {
            tutup();
        }
    }

    wadah.addEventListener('pointerup', lepas);
    wadah.addEventListener('pointercancel', lepas);

    // Ketuk ganda memperbesar di titik itu; bila sudah besar, kembali ke ukuran awal.
    wadah.addEventListener('dblclick', function (e) {
        var t = titikWadah(e);

        if (s > sAwal * 1.01) {
            ukuranAwal();
        } else {
            skalaKe(s * 2.5, t.x, t.y);
        }
    });

    window.addEventListener('resize', function () {
        if (jendela.open) {
            ukuranAwal();
        }
    });
})();
