/**
 * Halaman Peserta publik (`/peserta`, F9-12, K244).
 *
 * Tanpa skrip, formulir GET dan tombol halaman tetap bekerja (render server).
 * Dengan skrip, saringan berganti tanpa memuat ulang halaman:
 * - mengetik di kotak cari (jeda 350 ms), mengganti pilihan, menekan Cari,
 *   tombol halaman, atau "Hapus saringan" meminta alamat `/peserta?…` yang
 *   sama dengan kepala `X-Requested-With`; server menjawab potongan HTML
 *   `[data-hasil-peserta]` (`peserta/_hasil.php`) yang menggantikan potongan
 *   lama. Tidak ada HTML yang dirakit dari data di peramban;
 * - alamat peramban diganti diam-diam: `history.replaceState` saat mengetik,
 *   `history.pushState` saat memilih, berpindah halaman, atau menghapus
 *   saringan, sehingga tombol Kembali memulihkan saringan sebelumnya
 *   (`popstate` mengisi ulang formulir dan meminta potongannya lagi);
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

    var alamatHalaman = form.getAttribute('action');
    var cari = form.querySelector('[name="q"]');
    var pilihKu = form.querySelector('[name="ku"]');
    var pilihNomor = form.querySelector('[name="nomor"]');
    var pilihJk = form.querySelector('[name="jk"]');
    var tombolHapus = daftar.querySelector('[data-hapus-saringan]');
    var keterangan = daftar.querySelector('[data-keterangan-peserta]');
    var galat = daftar.querySelector('[data-pesan-galat]');
    var kerangka = daftar.querySelector('[data-kerangka-peserta]');
    var ilustrasi = document.querySelector('[data-ilustrasi-nomor]');

    var TUNDA_KETIK = 350;
    var TUNDA_KERANGKA = 600;
    var KELAS_MEMUAT = ['opacity-50', 'transition-opacity'];

    var pengendali = null;
    var tundaKetik = null;
    var tundaKerangka = null;
    // Kueri yang hasilnya sedang tampil (atau sedang diminta).
    var kueriKini = kueriDari(window.location.search);

    function hasil() {
        return daftar.querySelector('[data-hasil-peserta]');
    }

    /** Kueri rapi (urutan tetap, tanpa nilai kosong) dari teks `?…`. */
    function kueriDari(teks) {
        var masuk = new URLSearchParams(teks);
        var keluar = new URLSearchParams();
        ['q', 'ku', 'nomor', 'jk', 'halaman'].forEach(function (kunci) {
            var nilai = (masuk.get(kunci) || '').trim();
            if (nilai !== '' && !(kunci === 'halaman' && nilai === '1')) {
                keluar.set(kunci, nilai);
            }
        });
        return keluar.toString();
    }

    /** Kueri dari isian formulir, untuk halaman tertentu. */
    function kueriFormulir(halaman) {
        var p = new URLSearchParams();
        p.set('q', cari.value);
        p.set('ku', pilihKu.value);
        p.set('nomor', pilihNomor.value);
        p.set('jk', pilihJk.value);
        p.set('halaman', String(halaman || 1));
        return kueriDari(p.toString());
    }

    function adaSaringan() {
        return cari.value.trim() !== '' || pilihKu.value !== '' || pilihNomor.value !== '' || pilihJk.value !== '';
    }

    function alamat(kueri) {
        return alamatHalaman + (kueri === '' ? '' : '?' + kueri);
    }

    /** Isi formulir dari kueri alamat (tombol Kembali/Maju). */
    function isiFormulir(kueri) {
        var p = new URLSearchParams(kueri);
        cari.value = p.get('q') || '';
        pilihKu.value = p.get('ku') || '';
        pilihJk.value = p.get('jk') || '';
        rapikanNomor();
        pilihNomor.value = p.get('nomor') || '';
        tampilkanIlustrasi();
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
     * Minta potongan hasil untuk `kueri`. `riwayat`: 'ganti' (replaceState),
     * 'dorong' (pushState), atau null (alamat sudah benar, dari popstate).
     */
    function muat(kueri, riwayat, gulir) {
        tombolHapus.hidden = !adaSaringan();

        if (riwayat === 'dorong' && kueri !== kueriDari(window.location.search)) {
            window.history.pushState({ peserta: kueri }, '', alamat(kueri));
        } else if (riwayat) {
            window.history.replaceState({ peserta: kueri }, '', alamat(kueri));
        }

        if (kueri === kueriKini) {
            return;
        }
        kueriKini = kueri;

        if (pengendali) {
            pengendali.abort();
        }
        pengendali = window.AbortController ? new AbortController() : null;

        galat.hidden = true;
        aturMemuat(true);

        fetch(alamat(kueri), {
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
                // Permintaan berikutnya dengan kueri yang sama boleh dicoba lagi.
                kueriKini = null;
                aturMemuat(false);
                galat.hidden = false;
            });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        window.clearTimeout(tundaKetik);
        muat(kueriFormulir(1), 'ganti', false);
    });

    cari.addEventListener('input', function () {
        window.clearTimeout(tundaKetik);
        tombolHapus.hidden = !adaSaringan();
        tundaKetik = window.setTimeout(function () { muat(kueriFormulir(1), 'ganti', false); }, TUNDA_KETIK);
    });

    pilihKu.addEventListener('change', rapikanNomor);
    pilihNomor.addEventListener('change', tampilkanIlustrasi);

    [pilihKu, pilihNomor, pilihJk].forEach(function (el) {
        el.addEventListener('change', function () {
            window.clearTimeout(tundaKetik);
            muat(kueriFormulir(1), 'dorong', false);
        });
    });

    tombolHapus.addEventListener('click', function (e) {
        e.preventDefault();
        window.clearTimeout(tundaKetik);
        isiFormulir('');
        muat('', 'dorong', false);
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
        muat(kueriDari(new URL(tombol.href, window.location.href).search), 'dorong', true);
    });

    window.addEventListener('popstate', function () {
        var kueri = kueriDari(window.location.search);
        window.clearTimeout(tundaKetik);
        isiFormulir(kueri);
        muat(kueri, null, false);
    });

    // Halaman yang dibuka dari alamat bersaringan: catat kueri rapi di riwayat.
    window.history.replaceState({ peserta: kueriKini }, '', alamat(kueriKini));
    rapikanNomor();
}());
