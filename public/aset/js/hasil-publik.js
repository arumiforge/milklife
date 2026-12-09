/*
 * Halaman publik Hasil, Hasil Lengkap, dan Klasemen ringkas di ponsel
 * (F15-32, K303 butir 1–3 dan 9). Tanpa skrip semua bagian terbuka dan
 * semua tabel bersusun; skrip hanya meringkas.
 *
 * 1. Tinggi kepala tetap: chip KU lengket dan `scroll-margin-top` sasaran
 *    jangkar memakai `--tinggi-kepala` dari F15-30 (CSS saja, tanpa skrip).
 * 2. Lipat di ponsel. `<details data-lipat-ponsel>` (KU kedua dan seterusnya
 *    di Hasil, daftar isi Hasil Lengkap) ditutup bila layar di bawah 768 px,
 *    kecuali bagian yang dituju alamat (`#hasil-ku-<id>`).
 * 3. Jangkar. Tautan `#…` di halaman ini (chip KU, Kembali ke daftar isi,
 *    jejak `hasil#hasil-ku-<id>`) membuka `<details>` tujuannya dulu.
 * 4. Klasemen (`[data-klasemen-publik]`): chip `[data-chip-jenjang]` memilih
 *    satu tabel (`data-aktif`; alamat `#klasemen-<kunci>` bisa dibagikan),
 *    tombol `[data-lihat-semua]` membuka baris ke-11 dan seterusnya
 *    (`data-semua`), dan kotak `[data-cari-sekolah]` menyaring baris yang
 *    namanya cocok di semua tabel (`data-mencari`, baris `data-cocok`), lalu
 *    menulis jumlahnya di `[data-cari-sekolah-status]`.
 * 5. Alamat bersih (F15-41, K307 butir 4). Chip KU Hasil dan chip Klasemen
 *    tetap tautan `#…` tanpa skrip; dengan skrip alamat peramban ditulis
 *    sebagai `data-jalur` (`hasil/ku-10`, `hasil/klasemen/ku-12`) lewat
 *    `history.replaceState`, tanpa pagar, beserta tautan `canonical`. Jangkar
 *    lama (`hasil#hasil-ku-<id>`, `#klasemen-<kunci>`) diganti bentuk bersih
 *    saat halaman dibuka. Alamat bersih membuka bagian `data-tujuan-awal`
 *    (Hasil) atau tab `data-klasemen-awal` (Klasemen).
 * 6. Hasil Lengkap (F17-12): tiap nomor `<details>` tertutup; kotak
 *    `[data-cari-event]` menyaring nomor yang judul, atlet, atau sekolahnya
 *    cocok (paling banyak tiga langsung dibuka) dan menulis jumlahnya di
 *    `[data-cari-event-status]`; tombol Buka semua dan Tutup semua.
 */
(function () {
    'use strict';

    var ponsel = window.matchMedia ? window.matchMedia('(max-width: 767px)') : { matches: false };

    // ---------- 2 dan 3. Lipat di ponsel dan jangkar ----------
    var sasaran = function (hash) {
        if (!hash || hash.length < 2) {
            return null;
        }

        try {
            return document.getElementById(decodeURIComponent(hash.slice(1)));
        } catch (e) {
            return null;
        }
    };

    var bukaSampai = function (el) {
        for (var d = el; d; d = d.parentElement) {
            if (d.tagName === 'DETAILS') {
                d.open = true;
            }
        }
    };

    var kanonis = document.querySelector('link[data-kanonis]');

    // Tulis alamat bersih ke peramban (tanpa pagar) dan tautan canonical.
    var tulisJalur = function (jalur) {
        if (!jalur || !window.history || !window.history.replaceState) {
            return;
        }

        window.history.replaceState(window.history.state, '', jalur);

        if (kanonis) {
            kanonis.setAttribute('href', jalur);
        }
    };

    var dariPagar = sasaran(window.location.hash);
    var tujuan = dariPagar || document.querySelector('[data-tujuan-awal]');

    if (ponsel.matches) {
        Array.prototype.forEach.call(document.querySelectorAll('details[data-lipat-ponsel]'), function (d) {
            if (!tujuan || !d.contains(tujuan)) {
                d.open = false;
            }
        });
    }

    if (tujuan) {
        bukaSampai(tujuan);
    }

    // Hasil: bagian KU dari alamat bersih digulir ke atas; jangkar lama menjadi alamat bersih.
    if (tujuan && tujuan.hasAttribute('data-hasil-ku')) {
        if (!dariPagar) {
            tujuan.scrollIntoView({ block: 'start' });
        } else {
            tulisJalur(tujuan.getAttribute('data-jalur'));
        }
    }

    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[href^="#"]') : null;
        var el = a ? sasaran(a.getAttribute('href')) : null;

        if (el) {
            bukaSampai(el);
        }

        // Chip KU Hasil: lompat seperti jangkar, alamat bersih tanpa pagar.
        if (el && a.hasAttribute('data-chip-ke') && a.getAttribute('data-jalur') && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
            e.preventDefault();
            el.scrollIntoView({ block: 'start' });

            var ringkasan = el.querySelector('summary');

            if (ringkasan) {
                ringkasan.focus({ preventScroll: true });
            }

            tulisJalur(a.getAttribute('data-jalur'));
        }
    });

    window.addEventListener('hashchange', function () {
        var el = sasaran(window.location.hash);

        if (el) {
            bukaSampai(el);
        }
    });

    // ---------- 6. Hasil Lengkap per nomor ----------
    var alatEvent = document.querySelector('[data-alat-event]');

    if (alatEvent) {
        var semuaEvent = Array.prototype.slice.call(document.querySelectorAll('[data-event-lengkap]'));
        var kotakEvent = alatEvent.querySelector('[data-cari-event]');
        var statusEvent = alatEvent.querySelector('[data-cari-event-status]');
        var rata = function (teks) {
            var t = String(teks || '').toLowerCase();

            return t.normalize ? t.normalize('NFD').replace(/[\u0300-\u036f]/g, '') : t;
        };
        var indeksEvent = semuaEvent.map(function (li) {
            return rata(li.textContent).replace(/\s+/g, ' ');
        });
        var aturSemua = function (buka) {
            semuaEvent.forEach(function (li) {
                var d = li.querySelector('details');

                if (d && !li.hidden) {
                    d.open = buka;
                }
            });
        };

        alatEvent.hidden = false;
        alatEvent.querySelector('[data-buka-semua-event]').addEventListener('click', function () { aturSemua(true); });
        alatEvent.querySelector('[data-tutup-semua-event]').addEventListener('click', function () { aturSemua(false); });

        // Saring nomor yang judul, atlet, atau sekolahnya cocok; sedikit hasil langsung dibuka.
        kotakEvent.addEventListener('input', function () {
            var cari = rata(kotakEvent.value).replace(/\s+/g, ' ').trim();
            var cocok = 0;

            semuaEvent.forEach(function (li, i) {
                var kena = cari === '' || indeksEvent[i].indexOf(cari) !== -1;

                li.hidden = !kena;
                cocok += kena ? 1 : 0;
            });

            if (cari !== '' && cocok > 0 && cocok <= 3) {
                aturSemua(true);
            }

            statusEvent.textContent = cari === '' ? '' : (cocok === 0 ? 'Tidak ada nomor yang cocok dengan "' + kotakEvent.value.trim() + '".' : cocok + ' nomor cocok.');
        });
    }

    // ---------- 4. Klasemen ----------
    var klasemen = document.querySelector('[data-klasemen-publik]');

    if (!klasemen) {
        return;
    }

    var bagian = Array.prototype.slice.call(klasemen.querySelectorAll('[data-klasemen-jenjang]'));
    var chip = Array.prototype.slice.call(klasemen.querySelectorAll('[data-chip-jenjang]'));
    var kotakCari = klasemen.querySelector('[data-cari-sekolah]');
    var alatCari = klasemen.querySelector('[data-alat-cari-sekolah]');
    var statusCari = klasemen.querySelector('[data-cari-sekolah-status]');

    if (bagian.length === 0) {
        return;
    }

    var kunciDari = function (hash) {
        var m = /^#klasemen-(.+)$/.exec(hash || '');
        var kunci = m ? decodeURIComponent(m[1]) : null;

        return bagian.some(function (b) { return b.getAttribute('data-klasemen-jenjang') === kunci; }) ? kunci : null;
    };

    var pilih = function (kunci) {
        bagian.forEach(function (b) {
            b.toggleAttribute('data-aktif', b.getAttribute('data-klasemen-jenjang') === kunci);
        });
        chip.forEach(function (c) {
            if (c.getAttribute('data-chip-jenjang') === kunci) {
                c.setAttribute('aria-current', 'true');
            } else {
                c.removeAttribute('aria-current');
            }
        });
    };

    // Satu tabel sekaligus hanya bila ada chip untuk berpindah.
    if (chip.length > 1) {
        klasemen.setAttribute('data-klasemen-siap', '');

        var jalurChip = function (kunci) {
            var c = chip.filter(function (x) { return x.getAttribute('data-chip-jenjang') === kunci; })[0];

            return c ? c.getAttribute('data-jalur') : null;
        };
        var kunciPagar = kunciDari(window.location.hash);
        var awal = klasemen.getAttribute('data-klasemen-awal');

        pilih(kunciPagar || (kunciDari('#klasemen-' + (awal || '')) ? awal : null) || bagian[0].getAttribute('data-klasemen-jenjang'));

        // Jangkar lama `#klasemen-<kunci>` menjadi alamat bersih.
        if (kunciPagar) {
            tulisJalur(jalurChip(kunciPagar));
        }

        chip.forEach(function (c) {
            c.addEventListener('click', function (e) {
                e.preventDefault();
                var kunci = c.getAttribute('data-chip-jenjang');

                if (kotakCari && kotakCari.value !== '') {
                    kotakCari.value = '';
                    cari();
                }

                pilih(kunci);
                tulisJalur(c.getAttribute('data-jalur'));
            });
        });

        window.addEventListener('hashchange', function () {
            var kunci = kunciDari(window.location.hash);

            if (kunci) {
                pilih(kunci);
            }
        });
    } else {
        klasemen.setAttribute('data-klasemen-siap', '');
        bagian.forEach(function (b) { b.setAttribute('data-aktif', ''); });
    }

    // Lihat semua (n sekolah) / Tampilkan 10 teratas.
    Array.prototype.forEach.call(klasemen.querySelectorAll('[data-lihat-semua]'), function (tombol) {
        var wadah = tombol.closest('[data-alat-lihat-semua]');
        var b = tombol.closest('[data-klasemen-jenjang]');
        var label = tombol.querySelector('[data-label-tombol]');
        var labelSemua = label ? label.textContent : '';
        var labelRingkas = tombol.getAttribute('data-label-ringkas') || '';

        if (wadah) {
            wadah.hidden = false;
        }

        tombol.addEventListener('click', function () {
            var semua = !b.hasAttribute('data-semua');
            b.toggleAttribute('data-semua', semua);
            tombol.setAttribute('aria-expanded', semua ? 'true' : 'false');

            if (label) {
                label.textContent = semua ? labelRingkas : labelSemua;
            }

            if (!semua) {
                var judul = b.querySelector('h2');

                if (judul && judul.getBoundingClientRect().top < 0) {
                    judul.scrollIntoView({ block: 'start' });
                }
            }
        });
    });

    // Cari sekolah: setiap kata harus ada di nama sekolah.
    var normal = function (teks) {
        return (teks || '').toLowerCase().replace(/\s+/g, ' ').trim();
    };

    var cari = function () {
        var kata = normal(kotakCari ? kotakCari.value : '').split(' ').filter(Boolean);
        var jumlah = 0;
        var tabel = 0;

        klasemen.toggleAttribute('data-mencari', kata.length > 0);

        bagian.forEach(function (b) {
            var adaCocok = false;

            Array.prototype.forEach.call(b.querySelectorAll('tr[data-baris-klasemen]'), function (tr) {
                var nama = tr.getAttribute('data-cari') || '';
                var cocok = kata.length > 0 && kata.every(function (k) { return nama.indexOf(k) >= 0; });
                tr.toggleAttribute('data-cocok', cocok);

                if (cocok) {
                    jumlah++;
                    adaCocok = true;
                }
            });

            b.toggleAttribute('data-ada-cocok', adaCocok);

            if (adaCocok) {
                tabel++;
            }
        });

        if (statusCari) {
            if (kata.length === 0) {
                statusCari.textContent = '';
            } else if (jumlah === 0) {
                statusCari.textContent = 'Tidak ada yang cocok.';
            } else {
                statusCari.textContent = jumlah + ' baris cocok di ' + tabel + ' tabel.';
            }
        }
    };

    if (kotakCari) {
        if (alatCari) {
            alatCari.hidden = false;
        }

        kotakCari.addEventListener('input', cari);
        kotakCari.addEventListener('search', cari);
    }
})();
