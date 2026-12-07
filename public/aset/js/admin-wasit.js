/*
 * Isian wasit (F13-02, K223): simpan satu heat tanpa memuat ulang halaman
 * di admin/wasit/babak/<id>, jadi isian heat lain dan panel foto tetap di layar.
 *
 * - Tiap heat satu formulir (`form[data-form-seri]`) berisi kartu atlet
 *   (`[data-kartu-wasit]`). Kartu yang diubah ditandai `data-keadaan="berubah"`;
 *   setelah Simpan menjadi `tersimpan`, atau `galat` dengan pesan di kartunya.
 * - Jawaban server (`WasitController::simpan`, JSON): `status` tersimpan |
 *   galat | bentrok | hilang | kedaluwarsa, `pesan`, `galat` {id: pesan},
 *   `baris` {id: isi baris tersimpan}, `csrf`. Bila satu baris salah tidak ada
 *   yang tersimpan, jadi semua isian tetap di layar untuk dibetulkan.
 * - Kiriman berhenti setelah 20 detik (`BATAS_KIRIM`, K237 butir 1): pesan
 *   "Belum tersambung" dan tombol Simpan bisa ditekan lagi.
 * - Isian yang belum tersimpan disalin ke `localStorage` setiap berubah
 *   (K237 butir 1), kunci `milklife-wasit:<id babak>:<heat>:<sidik versi>`;
 *   sidik versi dari id dan versi semua baris heat itu, jadi salinan dari
 *   data yang sudah berubah di server tidak ditawarkan lagi. Isinya
 *   `{waktu, isian: {id kotak: nilai}}`, hanya kartu yang berubah. Saat
 *   halaman dibuka lagi, kotak `[data-draf-seri]` menawarkan Pulihkan atau
 *   Buang. Salinan dihapus setelah tersimpan; salinan heat yang sama dengan
 *   versi lain dan salinan lebih dari 7 hari dibuang. Peramban yang menolak
 *   `localStorage` (mode privat, penyimpanan penuh) tetap bisa menyimpan.
 * - Isian yang diubah lagi selama menyimpan tidak ditimpa jawaban server.
 * - Tombol X mengisi atau mengosongkan percobaan gagal (lompat/lempar). Kotak
 *   prestasi tanpa percobaan hanya bisa diisi selama percobaan kosong.
 * - Isian laporan (F15-14): kotak angin heat (`[data-angin-seri]`, di luar
 *   kartu) ikut dikirim dengan heatnya dan ditandai belum tersimpan bila
 *   berubah; angin tiap lompatan dan tanda O/X/P Lompat Tinggi ada di kartu
 *   dan diisi ulang dari jawaban server (`baris.angin`, `baris.ketinggian`).
 * - Peringatan sebelum meninggalkan halaman bila ada isian yang belum tersimpan.
 * - Tanpa skrip, tombol Simpan mengirim formulir biasa.
 */
(function () {
    'use strict';

    var formulir = Array.prototype.slice.call(document.querySelectorAll('form[data-form-seri]'));
    if (formulir.length === 0 || typeof window.fetch !== 'function') {
        return;
    }

    var BATAS_KIRIM = 20000;
    var AWALAN_DRAF = 'milklife-wasit:';
    var UMUR_DRAF = 7 * 24 * 60 * 60 * 1000;
    var PESAN_PUTUS = 'Belum tersambung ke server. Isian tetap di layar; tekan Simpan lagi setelah sinyal kembali.';

    function jam(waktu) {
        var kini = waktu ? new Date(waktu) : new Date();
        // Jam 24 jam bertitik, misalnya 07.05 (K217).
        return String(kini.getHours()).padStart(2, '0') + '.' + String(kini.getMinutes()).padStart(2, '0');
    }

    // ---------- Salinan di peramban (semua akses di dalam try/catch) ----------

    function bacaDraf(kunci) {
        try {
            var isi = JSON.parse(window.localStorage.getItem(kunci) || 'null');
            return isi && typeof isi === 'object' && isi.isian && typeof isi.isian === 'object' ? isi : null;
        } catch (e) {
            return null;
        }
    }

    function tulisDraf(kunci, isi) {
        try {
            window.localStorage.setItem(kunci, JSON.stringify(isi));
        } catch (e) {
            // Penyimpanan ditolak atau penuh: isian tetap di layar.
        }
    }

    function hapusDraf(kunci) {
        try {
            window.localStorage.removeItem(kunci);
        } catch (e) {
            // Abaikan.
        }
    }

    function semuaKunciDraf() {
        var hasil = [];
        try {
            for (var i = 0; i < window.localStorage.length; i++) {
                var kunci = window.localStorage.key(i);
                if (kunci && kunci.indexOf(AWALAN_DRAF) === 0) {
                    hasil.push(kunci);
                }
            }
        } catch (e) {
            return [];
        }
        return hasil;
    }

    // Sidik pendek (djb2, basis 36) dari teks id dan versi baris.
    function sidik(teks) {
        var h = 5381;
        for (var i = 0; i < teks.length; i++) {
            h = ((h * 33) ^ teks.charCodeAt(i)) >>> 0;
        }
        return h.toString(36);
    }

    // ---------- Kartu ----------

    function perbaruiToken(nilai) {
        if (!nilai) {
            return;
        }
        document.querySelectorAll('form input[type="hidden"][name^="csrf"]').forEach(function (token) {
            token.value = nilai;
        });
    }

    function kotakTeks(kartu, jenis) {
        return kartu.querySelector('[data-isian-wasit="' + jenis + '"]');
    }

    function aturPrestasiJarak(kartu) {
        var prestasi = kotakTeks(kartu, 'prestasi');
        var percobaan = kartu.querySelectorAll('[data-isian-wasit="percobaan"]');
        if (!prestasi || percobaan.length === 0) {
            return;
        }
        var adaCoba = Array.prototype.some.call(percobaan, function (p) {
            return p.value.trim() !== '';
        });
        prestasi.readOnly = adaCoba;
        prestasi.classList.toggle('bg-gray-100', adaCoba);
    }

    function aturTombolGagal(kartu, kotak) {
        var tombol = kartu.querySelector('[data-tombol-gagal="' + kotak.id + '"]');
        if (tombol) {
            tombol.setAttribute('aria-pressed', kotak.value.trim().toUpperCase() === 'X' ? 'true' : 'false');
        }
    }

    function tandaiSalah(kartu, pesan) {
        var galat = kartu.querySelector('[data-galat-kartu]');
        kartu.querySelectorAll('[data-isian-wasit]').forEach(function (kotak) {
            if (pesan) {
                kotak.setAttribute('aria-invalid', 'true');
            } else {
                kotak.removeAttribute('aria-invalid');
            }
        });
        if (galat) {
            galat.textContent = pesan || '';
            galat.hidden = !pesan;
        }
    }

    function isiKartu(kartu, baris) {
        var versi = kartu.querySelector('[data-versi]');
        if (versi) {
            versi.value = baris.versi;
        }
        ['peringkat', 'urutan_tiba', 'lintasan', 'keterangan'].forEach(function (nama) {
            var kotak = kotakTeks(kartu, nama);
            if (kotak && typeof baris[nama] === 'string') {
                kotak.value = baris[nama];
            }
        });
        var prestasi = kotakTeks(kartu, 'prestasi');
        if (prestasi && typeof baris.isian === 'string') {
            prestasi.value = baris.isian;
        }
        kartu.querySelectorAll('[data-isian-wasit="percobaan"]').forEach(function (kotak, i) {
            var teks = (baris.percobaan || [])[i];
            kotak.value = typeof teks === 'string' ? teks : '';
            aturTombolGagal(kartu, kotak);
        });
        kartu.querySelectorAll('[data-isian-wasit="angin"]').forEach(function (kotak, i) {
            var teks = (baris.angin || [])[i];
            kotak.value = typeof teks === 'string' ? teks : '';
        });
        kartu.querySelectorAll('[data-isian-wasit="ketinggian"]').forEach(function (kotak) {
            var teks = (baris.ketinggian || {})[kotak.getAttribute('data-tinggi')];
            kotak.value = typeof teks === 'string' ? teks : '';
        });
        (baris.rincian || []).forEach(function (r, i) {
            var poin = kartu.querySelector('[data-poin-komponen="' + i + '"]');
            if (poin) {
                poin.textContent = r.prestasi === '' ? '' : r.poin + ' poin' + (r.luar !== null && r.luar !== undefined ? ', di luar tabel' : '');
            }
        });
        var terbaik = kartu.querySelector('[data-terbaik]');
        if (terbaik) {
            terbaik.textContent = baris.prestasi === '' ? '–' : baris.prestasi + ((baris.rincian || []).length > 0 ? ' poin' : '');
        }
        aturPrestasiJarak(kartu);
    }

    // ---------- Satu heat ----------

    function Seri(form) {
        this.form = form;
        this.kartu = Array.prototype.slice.call(form.querySelectorAll('[data-kartu-wasit]'));
        this.status = form.querySelector('[data-status-seri]');
        this.tombol = form.querySelector('[data-tombol-simpan-seri]');
        this.draf = form.querySelector('[data-draf-seri]');
        this.angin = form.querySelector('[data-angin-seri]');
        this.awalanKunci = AWALAN_DRAF + (form.getAttribute('data-babak') || '0') + ':' + form.getAttribute('data-form-seri') + ':';
        this.sedang = false;
        // id kartu => nomor ubahan; isian yang berubah selama menyimpan tetap ditandai belum tersimpan.
        this.ubahan = {};
        this.nomor = 0;
    }

    Seri.prototype.tulis = function (keadaan, pesan) {
        this.status.setAttribute('data-keadaan', keadaan);
        this.status.textContent = pesan;
    };

    // Kunci salinan untuk versi baris yang sedang di layar.
    Seri.prototype.kunci = function () {
        var teks = this.kartu.map(function (kartu) {
            var versi = kartu.querySelector('[data-versi]');
            return kartu.getAttribute('data-kartu-wasit') + '.' + (versi ? versi.value : '');
        }).join(',');
        return this.awalanKunci + sidik(teks);
    };

    Seri.prototype.isianKartu = function (kartu) {
        var isian = {};
        kartu.querySelectorAll('[data-isian-wasit]').forEach(function (kotak) {
            if (kotak.id) {
                isian[kotak.id] = kotak.value;
            }
        });
        return isian;
    };

    // Salin isian kartu yang belum tersimpan; tanpa ubahan, salinan dihapus.
    Seri.prototype.salin = function () {
        var ini = this;
        var kunci = this.kunci();
        var isian = {};
        var ada = false;
        this.kartu.forEach(function (kartu) {
            if (ini.ubahan[kartu.getAttribute('data-kartu-wasit')]) {
                Object.assign(isian, ini.isianKartu(kartu));
                ada = true;
            }
        });
        if (ada) {
            tulisDraf(kunci, { waktu: Date.now(), isian: isian });
        } else {
            hapusDraf(kunci);
        }
    };

    Seri.prototype.ubah = function (kartu) {
        this.nomor++;
        this.ubahan[kartu.getAttribute('data-kartu-wasit')] = this.nomor;
        if (kartu.getAttribute('data-keadaan') !== 'galat') {
            kartu.setAttribute('data-keadaan', 'berubah');
        }
        if (!this.sedang) {
            this.tulis('berubah', 'Ada isian yang belum tersimpan. Tekan Simpan setelah semua kartu selesai diisi.');
        }
        this.salin();
    };

    // Angin heat berubah (F15-14): bukan kartu, jadi dicatat dengan kunci sendiri.
    Seri.prototype.ubahAngin = function () {
        this.nomor++;
        this.ubahan.angin = this.nomor;
        if (!this.sedang) {
            this.tulis('berubah', 'Ada isian yang belum tersimpan. Tekan Simpan setelah semua kartu selesai diisi.');
        }
    };

    Seri.prototype.belum = function () {
        return this.sedang || Object.keys(this.ubahan).length > 0;
    };

    // Saat halaman dibuka: tawarkan salinan yang berbeda dari isian di layar.
    Seri.prototype.periksaDraf = function () {
        var ini = this;
        var kunci = this.kunci();

        semuaKunciDraf().forEach(function (k) {
            var lama = bacaDraf(k);
            var basi = !lama || typeof lama.waktu !== 'number' || Date.now() - lama.waktu > UMUR_DRAF;
            if (basi || (k.indexOf(ini.awalanKunci) === 0 && k !== kunci)) {
                hapusDraf(k);
            }
        });

        var draf = bacaDraf(kunci);
        if (!draf || !this.draf) {
            return;
        }
        var beda = Object.keys(draf.isian).some(function (id) {
            var kotak = document.getElementById(id);
            return kotak && ini.form.contains(kotak) && kotak.value !== String(draf.isian[id]);
        });
        if (!beda) {
            hapusDraf(kunci);
            return;
        }

        var teks = this.draf.querySelector('[data-draf-teks]');
        if (teks) {
            teks.textContent = 'Isian ' + (this.draf.getAttribute('data-draf-seri') || 'heat ini') + ' dari jam ' + jam(draf.waktu) + ' masih tersimpan di perangkat ini dan belum terkirim ke server. Pulihkan untuk memasukkannya lagi ke kartu, lalu tekan Simpan.';
        }
        this.draf.hidden = false;
        var blok = this.form.closest('details');
        if (blok) {
            blok.open = true;
        }

        this.draf.querySelector('[data-draf-pulihkan]').addEventListener('click', function () {
            ini.pulihkan(draf.isian);
        });
        this.draf.querySelector('[data-draf-buang]').addEventListener('click', function () {
            ini.draf.hidden = true;
            if (!ini.belum()) {
                hapusDraf(kunci);
            }
        });
    };

    Seri.prototype.pulihkan = function (isian) {
        var ini = this;
        this.draf.hidden = true;
        this.kartu.forEach(function (kartu) {
            var diubah = false;
            kartu.querySelectorAll('[data-isian-wasit]').forEach(function (kotak) {
                if (kotak.id && Object.prototype.hasOwnProperty.call(isian, kotak.id) && kotak.value !== String(isian[kotak.id])) {
                    kotak.value = String(isian[kotak.id]);
                    if (kotak.matches('[data-percobaan]')) {
                        aturTombolGagal(kartu, kotak);
                    }
                    diubah = true;
                }
            });
            if (diubah) {
                aturPrestasiJarak(kartu);
                ini.ubah(kartu);
            }
        });
        this.tulis('berubah', 'Isian dipulihkan dan belum tersimpan. Periksa kartunya, lalu tekan Simpan.');
    };

    Seri.prototype.kirim = function () {
        var ini = this;
        if (this.sedang) {
            return;
        }
        var batas = this.nomor;
        var kunciLama = this.kunci();
        var pengendali = typeof window.AbortController === 'function' ? new window.AbortController() : null;
        var selesai = false;
        var pewaktu;

        // Sekali saja: jawaban server atau habis waktu, mana yang lebih dulu.
        function akhiri(isi) {
            if (selesai) {
                return;
            }
            selesai = true;
            window.clearTimeout(pewaktu);
            ini.sedang = false;
            ini.tombol.disabled = false;
            ini.terima(isi, batas, kunciLama);
        }

        this.sedang = true;
        this.tombol.disabled = true;
        this.tulis('menyimpan', 'Menyimpan…');

        pewaktu = window.setTimeout(function () {
            if (pengendali) {
                pengendali.abort();
            }
            akhiri(undefined);
        }, BATAS_KIRIM);

        fetch(this.form.action, {
            method: 'POST',
            body: new FormData(this.form),
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: pengendali ? pengendali.signal : undefined
        }).then(function (jawaban) {
            return jawaban.json().catch(function () { return null; });
        }, function () {
            return undefined;
        }).then(akhiri);
    };

    Seri.prototype.terima = function (isi, batas, kunciLama) {
        var ini = this;

        if (isi === undefined) {
            this.tulis('galat', PESAN_PUTUS);
            return;
        }
        if (!isi || !isi.status) {
            this.tulis('galat', 'Halaman ini sudah terlalu lama terbuka atau sesi masuk sudah habis. Isian tetap tersimpan di perangkat ini; muat ulang halaman (masuk lagi bila diminta), lalu tekan Pulihkan.');
            return;
        }

        perbaruiToken(isi.csrf);

        if (isi.status !== 'tersimpan') {
            var pertama = null;
            this.kartu.forEach(function (kartu) {
                var pesan = (isi.galat || {})[kartu.getAttribute('data-kartu-wasit')];
                tandaiSalah(kartu, pesan || '');
                if (pesan) {
                    kartu.setAttribute('data-keadaan', 'galat');
                    pertama = pertama || kartu;
                } else if (kartu.getAttribute('data-keadaan') === 'galat') {
                    kartu.setAttribute('data-keadaan', 'berubah');
                }
            });
            this.tulis('galat', isi.pesan || 'Belum tersimpan. Coba lagi.');
            if (pertama) {
                pertama.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }
            return;
        }

        var terisi = 0;
        this.kartu.forEach(function (kartu) {
            var id = kartu.getAttribute('data-kartu-wasit');
            var baris = (isi.baris || {})[id];
            if (!baris) {
                return;
            }
            if (baris.prestasi !== '' || baris.keterangan !== '') {
                terisi++;
            }
            tandaiSalah(kartu, '');
            if ((ini.ubahan[id] || 0) > batas) {
                // Diubah lagi selama menyimpan: hanya versinya yang diperbarui.
                kartu.querySelector('[data-versi]').value = baris.versi;
                return;
            }
            delete ini.ubahan[id];
            isiKartu(kartu, baris);
            kartu.setAttribute('data-keadaan', 'tersimpan');
        });

        if (this.angin && typeof isi.angin === 'string' && (this.ubahan.angin || 0) <= batas) {
            this.angin.value = isi.angin;
            this.angin.removeAttribute('aria-invalid');
            delete this.ubahan.angin;
        }

        // Versi baris berubah: salinan lama dihapus, ubahan yang tersisa disalin dengan kunci baru.
        hapusDraf(kunciLama);
        this.salin();
        if (this.draf) {
            this.draf.hidden = true;
        }

        var jumlah = this.form.closest('details') && this.form.closest('details').querySelector('[data-terisi-seri]');
        if (jumlah) {
            jumlah.textContent = terisi + '/' + this.kartu.length + ' terisi';
        }
        this.tulis('tersimpan', isi.pesan + ' (' + jam() + ')' + (Object.keys(this.ubahan).length > 0 ? ' Ada isian baru yang belum tersimpan.' : ''));
    };

    var semua = formulir.map(function (form) {
        var seri = new Seri(form);

        seri.kartu.forEach(function (kartu) {
            aturPrestasiJarak(kartu);
            kartu.querySelectorAll('[data-tombol-gagal]').forEach(function (tombol) {
                tombol.hidden = false;
                tombol.addEventListener('click', function () {
                    var kotak = document.getElementById(tombol.getAttribute('data-tombol-gagal'));
                    var gagal = kotak.value.trim().toUpperCase() !== 'X';
                    kotak.value = gagal ? 'X' : '';
                    tombol.setAttribute('aria-pressed', gagal ? 'true' : 'false');
                    aturPrestasiJarak(kartu);
                    seri.ubah(kartu);
                });
            });
        });

        var catat = function (peristiwa) {
            if (peristiwa.target === seri.angin) {
                seri.ubahAngin();
                return;
            }
            var kartu = peristiwa.target.closest('[data-kartu-wasit]');
            if (!kartu || !peristiwa.target.matches('[data-isian-wasit]')) {
                return;
            }
            if (peristiwa.target.matches('[data-percobaan]')) {
                aturTombolGagal(kartu, peristiwa.target);
                aturPrestasiJarak(kartu);
            }
            seri.ubah(kartu);
        };
        form.addEventListener('input', catat);
        form.addEventListener('change', catat);

        form.addEventListener('submit', function (peristiwa) {
            peristiwa.preventDefault();
            seri.kirim();
        });

        // Halaman dimuat dengan isian yang ditolak (tanpa skrip sebelumnya): tandai belum tersimpan.
        if (seri.status.getAttribute('data-keadaan') === 'galat') {
            var pesan = seri.status.textContent;
            seri.kartu.forEach(function (kartu) {
                seri.ubah(kartu);
            });
            seri.tulis('galat', pesan);
        } else {
            seri.periksaDraf();
        }

        return seri;
    });

    window.addEventListener('beforeunload', function (peristiwa) {
        if (semua.some(function (seri) { return seri.belum(); })) {
            peristiwa.preventDefault();
            peristiwa.returnValue = '';
        }
    });
}());
