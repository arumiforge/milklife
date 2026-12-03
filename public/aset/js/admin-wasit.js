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
 * - Isian yang diubah lagi selama menyimpan tidak ditimpa jawaban server.
 * - Tombol X mengisi atau mengosongkan percobaan gagal (lompat/lempar). Kotak
 *   prestasi tanpa percobaan hanya bisa diisi selama percobaan kosong.
 * - Peringatan sebelum meninggalkan halaman bila ada isian yang belum tersimpan.
 * - Tanpa skrip, tombol Simpan mengirim formulir biasa.
 */
(function () {
    'use strict';

    var formulir = Array.prototype.slice.call(document.querySelectorAll('form[data-form-seri]'));
    if (formulir.length === 0 || typeof window.fetch !== 'function') {
        return;
    }

    function jam() {
        var kini = new Date();
        // Jam 24 jam bertitik, misalnya 07.05 (K217).
        return String(kini.getHours()).padStart(2, '0') + '.' + String(kini.getMinutes()).padStart(2, '0');
    }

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
        ['peringkat', 'urutan_tiba', 'lintasan', 'keterangan', 'pasal'].forEach(function (nama) {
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
            var tombol = kartu.querySelector('[data-tombol-gagal="' + kotak.id + '"]');
            if (tombol) {
                tombol.setAttribute('aria-pressed', kotak.value.toUpperCase() === 'X' ? 'true' : 'false');
            }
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

    function Seri(form) {
        this.form = form;
        this.kartu = Array.prototype.slice.call(form.querySelectorAll('[data-kartu-wasit]'));
        this.status = form.querySelector('[data-status-seri]');
        this.tombol = form.querySelector('[data-tombol-simpan-seri]');
        this.sedang = false;
        // id kartu => nomor ubahan; isian yang berubah selama menyimpan tetap ditandai belum tersimpan.
        this.ubahan = {};
        this.nomor = 0;
    }

    Seri.prototype.tulis = function (keadaan, pesan) {
        this.status.setAttribute('data-keadaan', keadaan);
        this.status.textContent = pesan;
    };

    Seri.prototype.ubah = function (kartu) {
        this.nomor++;
        this.ubahan[kartu.getAttribute('data-kartu-wasit')] = this.nomor;
        if (kartu.getAttribute('data-keadaan') !== 'galat') {
            kartu.setAttribute('data-keadaan', 'berubah');
        }
        if (!this.sedang) {
            this.tulis('berubah', 'Ada isian yang belum tersimpan. Tekan Simpan setelah heat ini selesai diisi.');
        }
    };

    Seri.prototype.belum = function () {
        return this.sedang || Object.keys(this.ubahan).length > 0;
    };

    Seri.prototype.kirim = function () {
        var ini = this;
        if (this.sedang) {
            return;
        }
        var batas = this.nomor;
        this.sedang = true;
        this.tombol.disabled = true;
        this.tulis('menyimpan', 'Menyimpan…');

        fetch(this.form.action, {
            method: 'POST',
            body: new FormData(this.form),
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (jawaban) {
            return jawaban.json().catch(function () { return null; });
        }, function () {
            return undefined;
        }).then(function (isi) {
            ini.sedang = false;
            ini.tombol.disabled = false;
            ini.terima(isi, batas);
        });
    };

    Seri.prototype.terima = function (isi, batas) {
        var ini = this;

        if (isi === undefined) {
            this.tulis('galat', 'Belum tersambung ke server. Isian tetap di layar; tekan Simpan lagi setelah sinyal kembali.');
            return;
        }
        if (!isi || !isi.status) {
            this.tulis('galat', 'Halaman ini sudah terlalu lama terbuka atau sesi masuk sudah habis. Salin isian penting dulu, lalu muat ulang halaman (masuk lagi bila diminta).');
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
            var kartu = peristiwa.target.closest('[data-kartu-wasit]');
            if (!kartu || !peristiwa.target.matches('[data-isian-wasit]')) {
                return;
            }
            if (peristiwa.target.matches('[data-percobaan]')) {
                var tombol = kartu.querySelector('[data-tombol-gagal="' + peristiwa.target.id + '"]');
                if (tombol) {
                    tombol.setAttribute('aria-pressed', peristiwa.target.value.trim().toUpperCase() === 'X' ? 'true' : 'false');
                }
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
            seri.kartu.forEach(function (kartu) {
                seri.ubah(kartu);
            });
            seri.tulis('galat', seri.status.textContent);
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
