/**
 * Halaman Peserta publik (`/peserta`, F9-12, K244).
 *
 * Tanpa skrip, formulir GET dan tombol halaman tetap bekerja (render server).
 * Dengan skrip, saringan berganti tanpa memuat ulang halaman:
 * - mengetik di kotak cari (jeda 350 ms), mengganti pilihan, menekan Cari,
 *   tombol halaman, atau "Hapus saringan" meminta alamat bersih (F15-41,
 *   K307 butir 4: `/peserta/ku-10/putri/2`, `/peserta/ku-12/lari-60-m-putri`,
 *   `?cari=` hanya bila diisi, tanpa parameter kosong) yang disusun dari
 *   `data-penggal` pilihan, dengan kepala `X-Requested-With`; server
 *   menjawab potongan HTML
 *   `[data-hasil-peserta]` (`peserta/_hasil.php`) yang menggantikan potongan
 *   lama. Tidak ada HTML yang dirakit dari data di peramban;
 * - alamat peramban diganti diam-diam: `history.replaceState` saat mengetik,
 *   `history.pushState` saat memilih, berpindah halaman, atau menghapus
 *   saringan, sehingga tombol Kembali memulihkan saringan sebelumnya
 *   (`popstate` mengisi ulang formulir dan meminta potongannya lagi); tautan
 *   `canonical` ikut diganti (panel Bagikan membaca alamat peramban saat
 *   dibuka, `bagikan.js`);
 * - selama memuat, hasil lama dipudarkan (`aria-busy`); bila lebih dari
 *   `TUNDA_KERANGKA` milidetik, diganti kerangka (`[data-kerangka-peserta]`);
 * - kalimat jumlah hasil (`[data-keterangan-peserta]`, `aria-live="polite"`)
 *   diisi dari `data-keterangan` potongan, jadi dibacakan sekali per hasil;
 * - tombol "Hapus saringan" hanya tampil selama ada saringan;
 * - memilih kelompok umur menyembunyikan nomor lomba kelompok umur lain;
 * - nomor lomba yang dipilih menampilkan ilustrasinya (`data-gambar` pada
 *   `<option>`, G9-05, F9-17) di `[data-ilustrasi-nomor]`.
 *
 * Tanpa skrip sebaris (CSP, K127). Dimuat sebagai `<script src>`.
 */
(function () {
    'use strict';

    var form = document.querySelector('[data-saring-peserta]');
    var daftar = document.querySelector('[data-daftar-peserta]');

    if (!form || !daftar || !window.fetch || !window.URLSearchParams || !window.history || !window.history.pushState) {
        return;
    }

    var alamatHalaman = form.getAttribute('action').replace(/\/+$/, '');
    var jalurHalaman = new URL(alamatHalaman, window.location.href).pathname.replace(/\/+$/, '');
    var cari = form.querySelector('[name="cari"]');
    var pilihKu = form.querySelector('[name="ku"]');
    var pilihNomor = form.querySelector('[name="nomor"]');
    var pilihJk = form.querySelector('[name="jk"]');
    var tombolHapus = daftar.querySelector('[data-hapus-saringan]');
    var keterangan = daftar.querySelector('[data-keterangan-peserta]');
    var galat = daftar.querySelector('[data-pesan-galat]');
    var kerangka = daftar.querySelector('[data-kerangka-peserta]');
    var ilustrasi = document.querySelector('[data-ilustrasi-nomor]');
    var kanonis = document.querySelector('link[data-kanonis]');

    var TUNDA_KETIK = 350;
    var TUNDA_KERANGKA = 600;
    var KELAS_MEMUAT = ['opacity-50', 'transition-opacity'];

    var pengendali = null;
    var tundaKetik = null;
    var tundaKerangka = null;
    // Alamat bersih yang hasilnya sedang tampil (atau sedang diminta).
    var alamatKini = rapikan(window.location.href);

    function hasil() {
        return daftar.querySelector('[data-hasil-peserta]');
    }

    function opsi(pilih, nilai) {
        for (var i = 0; i < pilih.options.length; i++) {
            if (nilai !== '' && pilih.options[i].value === nilai) {
                return pilih.options[i];
            }
        }
        return null;
    }

    function penggal(o) {
        return o ? (o.getAttribute('data-penggal') || '') : '';
    }

    /**
     * Alamat bersih (F15-41, sama dengan `PesertaPublik::alamat()`):
     * `/peserta[/<ku>[/<nomor>]][/putra|putri][/<halaman>]` dan `?cari=`
     * hanya bila diisi. Nomor lomba selalu bersama kelompok umurnya.
     */
    function alamatDari(k) {
        var segmen = [];
        var nomor = opsi(pilihNomor, k.nomor);
        var ku = opsi(pilihKu, nomor ? (nomor.parentNode.getAttribute('data-ku') || '') : k.ku);

        if (penggal(ku) !== '') {
            segmen.push(penggal(ku));
            if (penggal(nomor) !== '') {
                segmen.push(penggal(nomor));
            }
        }
        if (penggal(opsi(pilihJk, k.jk)) !== '') {
            segmen.push(penggal(opsi(pilihJk, k.jk)));
        }
        if (k.halaman > 1) {
            segmen.push(String(k.halaman));
        }

        var teks = k.cari.trim().replace(/\s+/g, ' ');

        return alamatHalaman + (segmen.length ? '/' + segmen.join('/') : '')
            + (teks === '' ? '' : '?' + new URLSearchParams({ cari: teks }).toString());
    }

    /** Saringan dari alamat bersih (atau `?q=` lama); segmen tak dikenal diabaikan. */
    function keadaanDari(alamat) {
        var url = new URL(alamat, window.location.href);
        var sisa = url.pathname.indexOf(jalurHalaman) === 0 ? url.pathname.slice(jalurHalaman.length) : '';
        var segmen = sisa.split('/').filter(function (s) { return s !== ''; }).map(function (s) {
            try {
                return decodeURIComponent(s).toLowerCase();
            } catch (e) {
                return s.toLowerCase();
            }
        });
        var k = { cari: url.searchParams.get('cari') || url.searchParams.get('q') || '', ku: '', nomor: '', jk: '', halaman: 1 };
        var i = 0;
        var cocok = function (pilih, pg, kuId) {
            for (var j = 0; j < pilih.options.length; j++) {
                var o = pilih.options[j];
                if (o.value !== '' && penggal(o) === pg && (!kuId || o.parentNode.getAttribute('data-ku') === kuId)) {
                    return o.value;
                }
            }
            return '';
        };

        if (segmen[i] && (k.ku = cocok(pilihKu, segmen[i])) !== '') {
            i++;
            if (segmen[i] && (k.nomor = cocok(pilihNomor, segmen[i], k.ku)) !== '') {
                i++;
            }
        }
        if (segmen[i] && (k.jk = cocok(pilihJk, segmen[i])) !== '') {
            i++;
        }
        if (segmen[i] && /^[1-9]\d{0,8}$/.test(segmen[i])) {
            k.halaman = parseInt(segmen[i], 10);
        }

        return k;
    }

    function rapikan(alamat) {
        return alamatDari(keadaanDari(alamat));
    }

    /** Saringan dari isian formulir, untuk halaman tertentu. */
    function keadaanFormulir(halaman) {
        return { cari: cari.value, ku: pilihKu.value, nomor: pilihNomor.value, jk: pilihJk.value, halaman: halaman || 1 };
    }

    function adaSaringan() {
        return cari.value.trim() !== '' || pilihKu.value !== '' || pilihNomor.value !== '' || pilihJk.value !== '';
    }

    /** Isi formulir dari alamat (tombol Kembali/Maju). */
    function isiFormulir(alamat) {
        var k = keadaanDari(alamat);
        cari.value = k.cari;
        pilihKu.value = k.ku;
        pilihJk.value = k.jk;
        rapikanNomor();
        pilihNomor.value = k.nomor;
        tampilkanIlustrasi();
    }

    /** Tautan `canonical` ikut alamat bersih tanpa teks cari. */
    function aturKanonis(alamat) {
        if (kanonis) {
            kanonis.setAttribute('href', alamat.split('?')[0]);
        }
    }

    /** Nomor lomba hanya dari kelompok umur yang dipilih. */
    function rapikanNomor() {
        var ku = pilihKu.value;
        var grup = pilihNomor.querySelectorAll('optgroup');

        for (var i = 0; i < grup.length; i++) {
            var cocok = ku === '' || grup[i].getAttribute('data-ku') === ku;
            grup[i].hidden = !cocok;
            grup[i].disabled = !cocok;
        }

        var terpilih = pilihNomor.options[pilihNomor.selectedIndex];

        if (terpilih && terpilih.parentNode && terpilih.parentNode.disabled) {
            pilihNomor.value = '';
        }

        tampilkanIlustrasi();
    }

    /** Ilustrasi G9-05 nomor lomba yang dipilih, bila berkasnya ada. */
    function tampilkanIlustrasi() {
        if (!ilustrasi) {
            return;
        }

        var terpilih = pilihNomor.value === '' ? null : pilihNomor.options[pilihNomor.selectedIndex];
        var gambar = terpilih ? terpilih.getAttribute('data-gambar') : null;

        if (gambar) {
            ilustrasi.querySelector('[data-gambar-nomor]').setAttribute('src', gambar);
            ilustrasi.querySelector('[data-nama-nomor]').textContent = terpilih.textContent;
        }

        ilustrasi.classList.toggle('hidden', !gambar);
    }

    function aturMemuat(ya) {
        var lama = hasil();
        window.clearTimeout(tundaKerangka);
        if (lama) {
            KELAS_MEMUAT.forEach(function (k) { lama.classList.toggle(k, ya); });
            if (ya) {
                lama.setAttribute('aria-busy', 'true');
            } else {
                lama.removeAttribute('aria-busy');
            }
            lama.hidden = false;
        }
        if (kerangka) {
            kerangka.hidden = true;
        }
        if (ya && kerangka) {
            tundaKerangka = window.setTimeout(function () {
                if (lama) {
                    lama.hidden = true;
                }
                kerangka.hidden = false;
            }, TUNDA_KERANGKA);
        }
    }

    /**
     * Minta potongan hasil untuk alamat bersih `alamat`. `riwayat`: 'ganti'
     * (replaceState), 'dorong' (pushState), atau null (alamat sudah benar,
     * dari popstate).
     */
    function muat(alamat, riwayat, gulir) {
        tombolHapus.hidden = !adaSaringan();

        if (riwayat === 'dorong' && alamat !== rapikan(window.location.href)) {
            window.history.pushState({ peserta: alamat }, '', alamat);
        } else if (riwayat) {
            window.history.replaceState({ peserta: alamat }, '', alamat);
        }
        aturKanonis(alamat);

        if (alamat === alamatKini) {
            return;
        }
        alamatKini = alamat;

        if (pengendali) {
            pengendali.abort();
        }
        pengendali = window.AbortController ? new AbortController() : null;

        galat.hidden = true;
        aturMemuat(true);

        fetch(alamat, {
            headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: pengendali ? pengendali.signal : undefined,
        })
            .then(function (r) {
                // 429 tetap berisi potongan dengan pesan batas pencarian.
                if (!r.ok && r.status !== 429) {
                    throw new Error('gagal');
                }
                return r.text();
            })
            .then(function (html) {
                var templat = document.createElement('template');
                templat.innerHTML = html;
                var baru = templat.content.querySelector('[data-hasil-peserta]');
                if (!baru) {
                    throw new Error('gagal');
                }
                var lama = hasil();
                // Fokus di tombol halaman yang ikut terganti pindah ke kalimat jumlah hasil.
                var fokusHilang = lama.contains(document.activeElement);
                aturMemuat(false);
                lama.replaceWith(baru);
                keterangan.textContent = baru.getAttribute('data-keterangan') || '';
                if (fokusHilang) {
                    keterangan.focus({ preventScroll: true });
                }

                if (gulir) {
                    keterangan.scrollIntoView({ block: 'start' });
                }
            })
            .catch(function (e) {
                if (e && e.name === 'AbortError') {
                    return;
                }
                // Permintaan berikutnya dengan alamat yang sama boleh dicoba lagi.
                alamatKini = null;
                aturMemuat(false);
                galat.hidden = false;
            });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        window.clearTimeout(tundaKetik);
        muat(alamatDari(keadaanFormulir(1)), 'ganti', false);
    });

    cari.addEventListener('input', function () {
        window.clearTimeout(tundaKetik);
        tombolHapus.hidden = !adaSaringan();
        tundaKetik = window.setTimeout(function () { muat(alamatDari(keadaanFormulir(1)), 'ganti', false); }, TUNDA_KETIK);
    });

    pilihKu.addEventListener('change', rapikanNomor);
    pilihNomor.addEventListener('change', tampilkanIlustrasi);

    [pilihKu, pilihNomor, pilihJk].forEach(function (el) {
        el.addEventListener('change', function () {
            window.clearTimeout(tundaKetik);
            muat(alamatDari(keadaanFormulir(1)), 'dorong', false);
        });
    });

    tombolHapus.addEventListener('click', function (e) {
        e.preventDefault();
        window.clearTimeout(tundaKetik);
        isiFormulir(alamatHalaman);
        muat(alamatHalaman, 'dorong', false);
        cari.focus();
    });

    // Tombol halaman ada di dalam potongan yang berganti: didengar dari wadahnya.
    daftar.addEventListener('click', function (e) {
        var tombol = e.target.closest ? e.target.closest('a[data-ke-halaman]') : null;
        if (!tombol || e.ctrlKey || e.metaKey || e.shiftKey || e.button > 0) {
            return;
        }
        e.preventDefault();
        if (tombol.getAttribute('aria-disabled') === 'true') {
            return;
        }
        muat(rapikan(tombol.href), 'dorong', true);
    });

    window.addEventListener('popstate', function () {
        var alamat = rapikan(window.location.href);
        window.clearTimeout(tundaKetik);
        isiFormulir(alamat);
        muat(alamat, null, false);
    });

    // Halaman yang dibuka dari alamat bersaringan: catat alamat bersih di riwayat.
    window.history.replaceState({ peserta: alamatKini }, '', alamatKini);
    rapikanNomor();
}());
