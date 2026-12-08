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

// Jadwal pertandingan (`jadwal/index.php`, F15-33, K303 butir 4): tombol
// Sekarang dan chip saring kelompok umur di `[data-alat-jadwal]`, yang
// tersembunyi tanpa skrip.
//
// - Sekarang tampil hanya bila tab yang dibuka (`data-jadwal-hari`) adalah
//   hari ini menurut WIB. Tujuannya acara yang sedang berlangsung: acara
//   dengan jam mulai terakhir yang sudah lewat dan belum Selesai; bila
//   semuanya sudah Selesai, acara berikutnya; sebelum acara pertama, acara
//   pertama. Kartu ponsel dan baris tabel acara itu (`data-kunci-acara` sama)
//   disorot sebentar (`data-sorot`), lalu yang tampil digulir ke tengah layar.
// - Chip KU (`[data-ku-pilih]`, `aria-pressed`) menyembunyikan acara KU lain
//   (`data-ku`); UPP dan ISHOMA tidak punya `data-ku`, jadi tetap tampil.
//   Pilihan ditulis ke alamat sebagai `#ku-10` (ikut di tautan tab hari),
//   jadi tetap terpilih saat pindah hari atau memuat ulang.
(() => {
    'use strict';

    const alat = document.querySelector('[data-alat-jadwal]');

    if (!alat) {
        return;
    }

    const ZONA = 'Asia/Jakarta';
    const waktu = (opsi, lokal) => {
        try {
            return new Intl.DateTimeFormat(lokal, { timeZone: ZONA, ...opsi }).format(new Date());
        } catch (e) {
            return '';
        }
    };
    const keMenit = (teks) => {
        const m = /(\d{1,2})[.:](\d{2})/.exec(teks || '');
        return m ? Number(m[1]) * 60 + Number(m[2]) : null;
    };
    const tanggalWib = () => waktu({ year: 'numeric', month: '2-digit', day: '2-digit' }, 'en-CA');
    const menitWib = () => keMenit(waktu({ hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }, 'en-GB'));

    const semuaAcara = Array.from(document.querySelectorAll('.acara-jadwal[data-kunci-acara]'));
    const tombolSekarang = alat.querySelector('[data-sekarang]');
    const chip = Array.from(alat.querySelectorAll('[data-ku-pilih]'));
    const status = document.querySelector('[data-saring-ku-status]');
    const tabHari = Array.from(document.querySelectorAll('[data-tab-hari] a[data-hari]'));
    let ku = '';

    // ---------- Saring KU ----------
    const pilihKu = (kunci, tulisAlamat) => {
        ku = chip.some((c) => c.getAttribute('data-ku-pilih') === kunci) ? kunci : '';
        chip.forEach((c) => c.setAttribute('aria-pressed', String(c.getAttribute('data-ku-pilih') === ku)));

        let jumlah = 0;
        semuaAcara.forEach((a) => {
            const tampil = ku === '' || a.getAttribute('data-ku') === ku;
            a.hidden = !tampil;
            if (tampil && a.tagName === 'LI') {
                jumlah += 1;
            }
        });

        const hash = ku === '' ? '' : '#' + ku;
        tabHari.forEach((t) => {
            t.href = t.href.split('#')[0] + hash;
        });

        if (status) {
            const terpilih = chip.find((c) => c.getAttribute('data-ku-pilih') === ku);
            status.textContent = ku === '' ? '' : 'Menampilkan ' + jumlah + ' acara ' + (terpilih ? terpilih.textContent.trim() : '') + '.';
        }

        if (tulisAlamat && window.history.replaceState) {
            window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search + hash);
        }
    };

    chip.forEach((c) => c.addEventListener('click', () => pilihKu(c.getAttribute('data-ku-pilih'), true)));

    if (chip.length && window.location.hash.length > 1) {
        try {
            pilihKu(decodeURIComponent(window.location.hash.slice(1)), false);
        } catch (e) {
            // Alamat rusak: tetap Semua.
        }
    }

    // ---------- Sekarang ----------
    const jamnya = (a) => keMenit(a.getAttribute('data-jam'));
    const tujuanSekarang = () => {
        // Satu wakil per acara (kartu ponsel), urut seperti di halaman.
        const acara = semuaAcara.filter((a) => a.tagName === 'LI' && !a.hidden);
        const kini = menitWib();
        let terakhir = null;

        acara.forEach((a) => {
            const jam = jamnya(a);
            if (jam !== null && kini !== null && jam <= kini) {
                terakhir = jam;
            }
        });

        if (terakhir === null) {
            return acara[0] || null;
        }

        const berjalan = acara.find((a) => jamnya(a) === terakhir && a.getAttribute('data-status') !== 'selesai');
        const berikut = acara.find((a) => jamnya(a) !== null && jamnya(a) > terakhir);

        return berjalan || berikut || acara.filter((a) => jamnya(a) === terakhir).pop() || null;
    };

    if (tombolSekarang && alat.getAttribute('data-jadwal-hari') === tanggalWib()) {
        tombolSekarang.hidden = false;
        tombolSekarang.addEventListener('click', () => {
            const tujuan = tujuanSekarang();

            if (!tujuan) {
                return;
            }

            const kunci = tujuan.getAttribute('data-kunci-acara');
            const pasangan = semuaAcara.filter((a) => a.getAttribute('data-kunci-acara') === kunci);
            const tampak = pasangan.find((a) => a.getClientRects().length > 0) || tujuan;
            const reduksi = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            semuaAcara.forEach((a) => a.removeAttribute('data-sorot'));
            pasangan.forEach((a) => a.setAttribute('data-sorot', ''));
            tampak.setAttribute('tabindex', '-1');
            tampak.scrollIntoView({ block: 'center', behavior: reduksi ? 'auto' : 'smooth' });
            tampak.focus({ preventScroll: true });
            window.setTimeout(() => pasangan.forEach((a) => a.removeAttribute('data-sorot')), 4000);
        });
    }

    if (chip.length || (tombolSekarang && !tombolSekarang.hidden)) {
        alat.hidden = false;
    }
})();
