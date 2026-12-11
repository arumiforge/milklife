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
 * - Tombol X mengisi atau mengosongkan percobaan gagal (lompat/lempar, juga
 *   komponen Trilomba jarak, F17-11). Kotak prestasi (atau komponen) tanpa
 *   percobaan hanya bisa diisi selama percobaan kosong.
 * - Isian laporan (F15-14): kotak angin heat (`[data-angin-seri]`, di luar
 *   kartu) ikut dikirim dengan heatnya dan ditandai belum tersimpan bila
 *   berubah; angin tiap lompatan ada di kartu dan diisi ulang dari jawaban
 *   server (`baris.angin`).
 * - Lompat Tinggi (F17-49, K377): kepala kolom `[data-kepala-tinggi]`
 *   (sentimeter) ikut dikirim dengan heatnya dan ditandai belum tersimpan
 *   bila berubah; judul kolom di kartu ponsel mengikutinya. Kotak percobaan
 *   `[data-sel-tinggi]`: ketuk berganti kosong → ○ (O) → ✕ (X) → kosong,
 *   papan ketik O/0, X, Hapus/Delete/spasi; tanpa papan ketik di ponsel.
 *   Terbaik dan peringkat (hitung mundur, `UrutPeringkat.usul()`) diperbarui
 *   selagi diisi; peringkat yang diisi sendiri (`data-peringkat-sendiri`)
 *   tidak diubah, dikosongkan = otomatis lagi. Tanda tersimpan diisi ulang
 *   dari jawaban server (`baris.ketinggian`, `ketinggian`).
 *   Kolom Tanding ulang (K400, `[data-sel-tanding-ulang]`) tampil bila
 *   heat punya prestasi sama di peringkat 1–3 (`usul().ulang`) atau tanding
 *   ulang terisi; kotaknya hanya bisa diisi di kartu yang sama itu (kartu
 *   lain dibaca saja dan dikosongkan). Urutan tanding ulang memutus
 *   peringkat sama; mengisinya menghitung lagi peringkat kartu-kartu itu.
 * - Bantu urut peringkat (F15-27, K299, `urut-peringkat.js`): tombol
 *   `[data-isi-peringkat]` mengisi kotak Peringkat dari prestasi di layar
 *   (`gabungan`: semua heat sekaligus), menandai kartu berprestasi sama
 *   (`[data-tanda-sama]`), dan menandai kartu yang berubah belum tersimpan.
 *   Multi-lomba memakai total poin tersimpan (`data-nilai`); bila komponen
 *   diubah, wasit diminta menyimpan dulu. Sebelum Simpan, peringkat yang
 *   berbeda dari urutan prestasi ditanyakan di `[data-dialog-peringkat]`
 *   (Tetap simpan atau Periksa lagi); `peringatan` dari server ditampilkan
 *   bila dialog tidak muncul.
 * - Babak berperingkat gabungan (`data-gabungan="1"`, F17-07, K336):
 *   peringkat dihitung server dari prestasi semua heat; kotak Peringkat hanya
 *   dibaca, tanpa tombol bantu dan tanpa dialog peringkat berbeda. Setelah
 *   simpan, peringkat semua kartu babak diisi ulang dari `peringkat_babak`.
 * - Pindai lembar (F17-08): panel `[data-pindai-seri]` per heat. Foto baru
 *   (`[data-pindai-berkas]`: Ambil foto dan Pilih dari galeri, F17-34) atau foto lembar juri (`[data-pindai-foto]`)
 *   dikirim ke `<aksi formulir>/pindai` (batas `BATAS_PINDAI`). Jawaban
 *   `baris` {id: {lintasan, peringkat, urutan_tiba, prestasi, percobaan,
 *   keterangan}} hanya mengisi kotak di layar: kotak yang berubah bertanda
 *   `data-terpindai` (hilang saat diubah sendiri atau tersimpan) dan kartunya
 *   ditandai belum tersimpan; `tidak_cocok` didaftar di panel. Kotak hanya
 *   dibaca (peringkat gabungan, prestasi selama ada percobaan) tidak diisi.
 * - Cari atlet (F17-08): `[data-cari-atlet]` menyaring kartu semua heat
 *   menurut `data-cari` (BIB, nama, sekolah; semua kata harus ada), membuka
 *   heat yang memuatnya, dan menyembunyikan heat tanpa kartu cocok; Enter
 *   menuju kartu pertama. Dikosongkan: semua tampil dan heat yang terbuka
 *   kembali seperti sebelum mencari. Tautan `[data-lompat-ke]` membuka heat
 *   tujuannya.
 * - Format otomatis (F17-34, K372): kotak prestasi, percobaan, dan komponen
 *   (`data-jenis-komponen`) berisi angka saja diberi tanda saat ditinggalkan
 *   dan sebelum Isi peringkat atau Simpan (`UrutPeringkat.formatAngka()`).
 * - Tabel laptop (F17-34, K360 butir 4, mulai `lg`): satu kartu satu baris,
 *   kotak bertanda `data-kolom`. Panah atas/bawah dan Enter (Shift+Enter ke
 *   atas) pindah ke kolom yang sama di baris atas/bawah, Enter di baris
 *   terakhir menuju tombol Simpan; panah kiri/kanan pindah kolom hanya bila
 *   kursor di ujung teks; Tab mengikuti urutan biasa. Kolom aktif disorot di
 *   kepala tabel (`[data-kolom-judul]`, `data-sorot`), baris aktif lewat CSS.
 * - Ponsel (F17-34, K360 butir 3): Enter (Berikutnya, `enterkeyhint="next"`)
 *   pindah ke kotak berikutnya, juga ke kartu atlet berikutnya, lalu ke
 *   tombol Simpan; kotak terakhir bertuliskan Selesai.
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
    var BATAS_PINDAI = 130000;
    var AWALAN_DRAF = 'milklife-wasit:';
    var UMUR_DRAF = 7 * 24 * 60 * 60 * 1000;
    var PESAN_PUTUS = 'Belum tersambung ke server. Isian tetap di layar; tekan Simpan lagi setelah sinyal kembali.';
    var U = window.UrutPeringkat || null;
    var halaman = document.querySelector('[data-halaman-wasit]');
    var JENIS = halaman ? halaman.getAttribute('data-jenis-hasil') : '';
    var TANGAN = halaman ? halaman.getAttribute('data-waktu-tangan') === '1' : false;
    var GABUNGAN = halaman ? halaman.getAttribute('data-gabungan') === '1' : false;
    var dialogPeringkat = document.querySelector('[data-dialog-peringkat]');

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
        // Komponen Trilomba jarak (F17-11): kotak komponen tanpa percobaan, seperti kotak prestasi.
        var prestasi = kotakTeks(kartu, 'prestasi') || kotakTeks(kartu, 'komponen');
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

    // ---------- Lompat Tinggi (F17-49, K377) ----------

    var TINGGI = !!document.querySelector('[data-sel-tinggi]');
    var TAMPIL_TANDA = { O: '○', X: '✕' };

    // Isi satu kotak percobaan menjadi O, X, atau '' (○ dan 0 dibaca O, ✕ dan × dibaca X).
    function hurufSel(teks) {
        var t = String(teks || '').trim().toUpperCase();
        if (t === 'O' || t === '0' || t === '○' || t === '◯') {
            return 'O';
        }
        return t === 'X' || t === '✕' || t === '×' || t === '✗' ? 'X' : '';
    }

    function aturSel(kotak, huruf) {
        kotak.value = huruf === '' ? '' : TAMPIL_TANDA[huruf];
        kotak.setAttribute('data-tanda', huruf);
    }

    // 110 atau 1,10 menjadi 110; selain itu null (seperti `LompatTinggi::uraiTinggi()`).
    function sentimeter(teks) {
        var t = String(teks || '').trim();
        var m = /^(\d)[.,](\d{1,2})$/.exec(t);
        var cm = m ? parseInt(m[1], 10) * 100 + parseInt((m[2] + '0').slice(0, 2), 10) : (/^\d{2,3}$/.test(t) ? parseInt(t, 10) : null);
        return cm !== null && cm >= 30 && cm <= 300 ? cm : null;
    }

    // Kepala kolom satu heat: nomor kolom => sentimeter (null bila kosong atau belum benar).
    function kepalaTinggi(form) {
        var hasil = {};
        if (form) {
            form.querySelectorAll('[data-kepala-tinggi]').forEach(function (kotak) {
                hasil[kotak.getAttribute('data-kepala-tinggi')] = sentimeter(kotak.value);
            });
        }
        return hasil;
    }

    // Tanda satu kartu: {sentimeter: 'XO'}, hanya kolom yang bertinggi dan berisi; null bila kosong.
    function tandaKartu(kartu, kepala) {
        var tanda = {};
        var ada = false;
        kartu.querySelectorAll('[data-sel-tinggi]').forEach(function (kotak) {
            var cm = kepala[kotak.getAttribute('data-sel-tinggi')];
            var huruf = hurufSel(kotak.value);
            if (cm && huruf !== '') {
                tanda[cm] = (tanda[cm] || '') + huruf;
                ada = true;
            }
        });
        return ada ? tanda : null;
    }

    function tulisMeter(cm) {
        return Math.floor(cm / 100) + ',' + String(cm % 100).padStart(2, '0');
    }

    // Judul kolom di kartu ponsel mengikuti kepala kolom.
    function judulTinggi(form) {
        var kepala = kepalaTinggi(form);
        form.querySelectorAll('[data-judul-tinggi]').forEach(function (judul) {
            var c = judul.getAttribute('data-judul-tinggi');
            judul.textContent = kepala[c] ? kepala[c] + ' cm' : 'Kolom ' + (parseInt(c, 10) + 1);
        });
    }

    // Format otomatis isian angka saja (F17-34, K372): `010971` menjadi `01'09"71`.
    // Server memformat lagi saat menyimpan (`IsianWasit::formatIsian()`).
    function jenisKotak(kotak) {
        var macam = kotak.getAttribute('data-isian-wasit');
        if (macam === 'prestasi') {
            return JENIS;
        }
        if (macam === 'percobaan') {
            return 'jarak';
        }
        return macam === 'komponen' ? kotak.getAttribute('data-jenis-komponen') : null;
    }

    function formatKotak(kotak) {
        var jenis = jenisKotak(kotak);
        if (!U || !U.formatAngka || !jenis || kotak.readOnly) {
            return false;
        }
        var baru = U.formatAngka(kotak.value, jenis, jenis === 'waktu' && kotak.getAttribute('data-isian-wasit') === 'prestasi' && TANGAN);
        if (baru === kotak.value) {
            return false;
        }
        kotak.value = baru;
        return true;
    }

    // Format semua kotak satu atau beberapa heat sebelum diurutkan atau disimpan.
    function formatSemua(daftarSeri) {
        daftarSeri.forEach(function (seri) {
            var berubah = false;
            seri.form.querySelectorAll('[data-isian-wasit]').forEach(function (kotak) {
                berubah = formatKotak(kotak) || berubah;
            });
            if (berubah) {
                seri.salin();
            }
        });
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
        kartu.querySelectorAll('[data-terpindai]').forEach(function (kotak) {
            kotak.removeAttribute('data-terpindai');
        });
        var versi = kartu.querySelector('[data-versi]');
        if (versi) {
            versi.value = baris.versi;
        }
        ['peringkat', 'urutan_tiba', 'lintasan', 'keterangan', 'tanding_ulang'].forEach(function (nama) {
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
        if (TINGGI) {
            // Tanda tersimpan {sentimeter: 'XO'} kembali ke kotak per kolom; P (lewat) menjadi kosong.
            var kepala = kepalaTinggi(kartu.closest('form'));
            var tanda = baris.ketinggian && typeof baris.ketinggian === 'object' && !Array.isArray(baris.ketinggian) ? baris.ketinggian : {};
            var urutan = {};
            kartu.querySelectorAll('[data-sel-tinggi]').forEach(function (kotak) {
                var c = kotak.getAttribute('data-sel-tinggi');
                urutan[c] = urutan[c] === undefined ? 0 : urutan[c] + 1;
                aturSel(kotak, hurufSel(String(tanda[kepala[c]] || '').replace(/P/g, '').charAt(urutan[c])));
            });
            kartu.setAttribute('data-prestasi-lama', Object.keys(tanda).length === 0 && typeof baris.nilai === 'number' ? String(baris.nilai) : '');
        }
        (baris.rincian || []).forEach(function (r, i) {
            var poin = kartu.querySelector('[data-poin-komponen="' + i + '"]');
            if (poin) {
                poin.textContent = r.prestasi === '' ? '' : r.poin + ' poin' + (r.luar !== null && r.luar !== undefined ? ', di luar tabel' : '');
            }
        });
        var terbaik = kartu.querySelector('[data-terbaik]');
        if (terbaik) {
            terbaik.textContent = baris.prestasi === '' ? '–' : baris.prestasi + ((baris.rincian || []).length > 0 ? ' poin' : '');
            if (terbaik.hasAttribute('data-nilai')) {
                terbaik.setAttribute('data-nilai', typeof baris.nilai === 'number' ? String(baris.nilai) : '');
            }
        }
        // Komponen multi-lomba (dan percobaannya, F17-11) yang sudah tersimpan: total poinnya sudah terhitung (F15-27).
        kartu.querySelectorAll('[data-isian-wasit="komponen"], [data-isian-wasit="percobaan"]').forEach(function (kotak) {
            kotak.defaultValue = kotak.value;
        });
        aturPrestasiJarak(kartu);
    }

    // ---------- Bantu urut peringkat (F15-27) ----------

    // Prestasi di layar satu kartu, seperti yang akan tersimpan.
    function prestasiKartu(kartu) {
        if (TINGGI) {
            // Lompat Tinggi (K377): best dari tanda; tanpa tanda, prestasi lama yang tersimpan.
            var tanda = tandaKartu(kartu, kepalaTinggi(kartu.closest('form')));
            var lama = kartu.getAttribute('data-prestasi-lama');
            return { prestasi: tanda ? U.terbaikTinggi(tanda) : (lama ? parseInt(lama, 10) : null), seperseribu: null, ketinggian: tanda };
        }
        if (JENIS === 'multi') {
            var total = kartu.querySelector('[data-terbaik]');
            return { prestasi: total ? total.getAttribute('data-nilai') : null, seperseribu: null };
        }
        var percobaan = Array.prototype.map.call(kartu.querySelectorAll('[data-isian-wasit="percobaan"]'), function (kotak) {
            return kotak.value.trim();
        });
        if (percobaan.some(function (teks) { return teks !== ''; })) {
            return { prestasi: U.terbaikPercobaan(percobaan), seperseribu: null };
        }
        var kotak = kotakTeks(kartu, 'prestasi');
        return (kotak && U.uraiPrestasi(kotak.value, JENIS, TANGAN)) || { prestasi: null, seperseribu: null };
    }

    function barisKartu(kartu) {
        var prestasi = prestasiKartu(kartu);
        var tiba = kotakTeks(kartu, 'urutan_tiba');
        var ket = kotakTeks(kartu, 'keterangan');
        var baris = {
            id: kartu.getAttribute('data-kartu-wasit'),
            prestasi: prestasi.prestasi,
            seperseribu: prestasi.seperseribu,
            keterangan: ket ? ket.value : '',
            urutan_tiba: tiba ? tiba.value.trim() : ''
        };
        if (TINGGI) {
            // Hitung mundur (K377) memakai tanda tiap ketinggian; prestasi sama di 1–3 diputus tanding ulang (K400).
            baris.ketinggian = prestasi.ketinggian || null;
            var ulang = kotakTeks(kartu, 'tanding_ulang');
            baris.tanding_ulang = ulang ? ulang.value.trim() : '';
        }
        return baris;
    }

    // Tanding ulang Lompat Tinggi (K400): kolom tampil bila heat punya prestasi
    // sama di peringkat 1–3 atau tanding ulang terisi; kotak hanya bisa diisi
    // di kartu yang sama itu, kotak kartu lain dikosongkan.
    function aturTandingUlang(seri, baris, usul, catatUbah) {
        var boleh = {};
        usul.ulang.forEach(function (id) {
            boleh[id] = true;
        });
        var ada = usul.ulang.length > 0;
        seri.kartu.forEach(function (kartu, i) {
            var kotak = kotakTeks(kartu, 'tanding_ulang');
            if (!kotak) {
                return;
            }
            var bisa = !!boleh[baris[i].id];
            kotak.readOnly = !bisa;
            kotak.tabIndex = bisa ? 0 : -1;
            if (!bisa && kotak.value !== '') {
                kotak.value = '';
                if (catatUbah) {
                    seri.ubah(kartu);
                }
            }
            ada = ada || kotak.value.trim() !== '';
            var tanda = kartu.querySelector('[data-tanda-sama]');
            var teks = tanda && tanda.querySelector('[data-teks-tanda]');
            if (teks && tanda.hasAttribute('data-teks-ulang')) {
                teks.textContent = tanda.getAttribute(bisa ? 'data-teks-ulang' : 'data-teks-sama');
            }
        });
        seri.form.querySelectorAll('[data-sel-tanding-ulang]').forEach(function (sel) {
            sel.hidden = !ada;
        });
    }

    // Lompat Tinggi (K377): Terbaik dan peringkat otomatis satu heat. Kotak
    // peringkat yang diisi sendiri (`data-peringkat-sendiri`) tidak diubah.
    function perbaruiTinggi(seri, catatUbah) {
        if (!TINGGI || !U) {
            return;
        }
        var baris = seri.kartu.map(barisKartu);
        var usul = U.usul(baris, 'jarak');
        var sama = {};
        usul.sama.forEach(function (id) {
            sama[id] = true;
        });
        aturTandingUlang(seri, baris, usul, catatUbah);
        seri.kartu.forEach(function (kartu, i) {
            var b = baris[i];
            var terbaik = kartu.querySelector('[data-terbaik]');
            if (terbaik) {
                terbaik.textContent = b.prestasi ? tulisMeter(b.prestasi) : '–';
            }
            var kotak = kotakTeks(kartu, 'peringkat');
            if (!kotak || kotak.readOnly || kotak.hasAttribute('data-peringkat-sendiri')) {
                return;
            }
            var tanda = kartu.querySelector('[data-tanda-sama]');
            if (tanda) {
                tanda.hidden = !sama[b.id];
            }
            var nilai = usul.peringkat[b.id];
            var baru = nilai === null || nilai === undefined ? '' : String(nilai);
            if (kotak.value !== baru) {
                kotak.value = baru;
                if (catatUbah) {
                    seri.ubah(kartu);
                }
            }
        });
    }

    // Peringkat tersimpan yang berbeda dari hitung mundur dianggap diisi sendiri (K299).
    function tandaiPeringkatSendiri(seri) {
        if (!TINGGI || !U) {
            return;
        }
        var baris = seri.kartu.map(barisKartu);
        var usul = U.usul(baris, 'jarak');
        seri.kartu.forEach(function (kartu, i) {
            var kotak = kotakTeks(kartu, 'peringkat');
            if (!kotak) {
                return;
            }
            var nilai = usul.peringkat[baris[i].id];
            var isi = kotak.value.trim();
            if (isi !== '' && isi !== (nilai === null || nilai === undefined ? '' : String(nilai))) {
                kotak.setAttribute('data-peringkat-sendiri', '1');
            } else {
                kotak.removeAttribute('data-peringkat-sendiri');
            }
        });
    }

    function namaKartu(kartu) {
        var nama = kartu.querySelector('[id$="-nama"]');
        var bib = kartu.querySelector('[data-bib]');
        return (bib ? 'BIB ' + bib.textContent.trim() + ' ' : '') + (nama ? nama.textContent.trim() : '');
    }

    // Komponen multi-lomba (atau percobaan komponen Trilomba jarak, F17-11) diubah
    // tetapi belum tersimpan: total poin di layar belum baru.
    function totalBelumBaru(kartu) {
        return Array.prototype.some.call(kartu.querySelectorAll('[data-isian-wasit="komponen"], [data-isian-wasit="percobaan"]'), function (kotak) {
            return kotak.value !== kotak.defaultValue;
        });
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

    // Kepala kolom Lompat Tinggi berubah (K377): bukan kartu, dicatat seperti angin.
    Seri.prototype.ubahTinggi = function () {
        this.nomor++;
        this.ubahan.tinggi = this.nomor;
        if (!this.sedang) {
            this.tulis('berubah', 'Ada isian yang belum tersimpan. Tekan Simpan setelah semua kartu selesai diisi.');
        }
    };

    // Heat yang diurutkan bersama: semua heat bila peringkatnya gabungan.
    Seri.prototype.kelompok = function () {
        return GABUNGAN ? semua : [this];
    };

    Seri.prototype.isiPeringkat = function () {
        var kelompok = this.kelompok();
        formatSemua(kelompok);
        var kartu = [];
        kelompok.forEach(function (seri) {
            kartu = kartu.concat(seri.kartu);
        });
        var nama = GABUNGAN ? 'semua heat' : 'heat ini';

        if (JENIS === 'multi' && kartu.some(totalBelumBaru)) {
            this.tulis('peringatan', 'Total poin baru dihitung saat disimpan. Simpan dulu ' + nama + ', lalu tekan Isi peringkat dari prestasi lagi.');
            return;
        }

        var baris = kartu.map(barisKartu);
        var usul = U.usul(baris, JENIS);
        var sama = {};
        usul.sama.forEach(function (id) {
            sama[id] = true;
        });
        var adaUsul = Object.keys(usul.rentang).length > 0;

        kartu.forEach(function (k, i) {
            var b = baris[i];
            var kotak = kotakTeks(k, 'peringkat');
            var tanda = k.querySelector('[data-tanda-sama]');
            var nilai = usul.peringkat[b.id];
            var baru = nilai !== null ? String(nilai) : (U.tanpaPeringkat(b.keterangan) ? '' : null);

            if (tanda) {
                tanda.hidden = !sama[b.id];
            }
            if (kotak && baru !== null && kotak.value !== baru) {
                kotak.value = baru;
                kotak.removeAttribute('aria-invalid');
                semua.forEach(function (seri) {
                    if (seri.kartu.indexOf(k) !== -1) {
                        seri.ubah(k);
                    }
                });
            }
        });

        var pesan = !adaUsul
            ? 'Belum ada prestasi untuk diurutkan. Isi ' + (JENIS === 'waktu' ? 'waktunya' : 'prestasinya') + ' dulu.'
            : 'Peringkat terisi dari prestasi ' + nama + (usul.sama.length > 0 ? '. Ada prestasi sama: tentukan peringkat kartu yang bertanda kuning.' : '.') + ' Periksa, lalu tekan Simpan.';
        kelompok.forEach(function (seri) {
            seri.tulis(adaUsul ? (usul.sama.length > 0 ? 'peringatan' : 'berubah') : 'peringatan', pesan);
        });
    };

    // Kartu heat ini yang peringkat isiannya berbeda dari urutan prestasi: [{kartu, teks}].
    Seri.prototype.bedaPeringkat = function () {
        var kartu = [];
        this.kelompok().forEach(function (seri) {
            kartu = kartu.concat(seri.kartu);
        });
        if (JENIS === 'multi' && kartu.some(totalBelumBaru)) {
            // Total poin belum terhitung: server memberi tahu sesudah simpan.
            return [];
        }
        var baris = kartu.map(barisKartu);
        var diisi = {};
        kartu.forEach(function (k, i) {
            var kotak = kotakTeks(k, 'peringkat');
            diisi[baris[i].id] = kotak ? kotak.value.trim() : '';
        });
        var ini = this;
        function kartuId(id) {
            return kartu[baris.findIndex(function (x) { return x.id === id; })];
        }
        return U.beda(baris, JENIS, diisi).map(function (b) {
            var k = kartuId(b.id);
            return { kartu: k, teks: namaKartu(k) + ': ' + U.teksBeda(b, b.dengan === null ? '' : namaKartu(kartuId(b.dengan))) };
        }).filter(function (b) {
            return ini.kartu.indexOf(b.kartu) !== -1;
        });
    };

    // Simpan, setelah bertanya bila peringkat berbeda dari urutan prestasi.
    Seri.prototype.simpan = function () {
        var ini = this;
        if (this.sedang) {
            return;
        }
        formatSemua(this.kelompok());
        var beda = U && dialogPeringkat && !GABUNGAN ? this.bedaPeringkat() : [];
        this.dikonfirmasi = false;
        if (beda.length === 0) {
            this.kirim();
            return;
        }
        U.tanya(dialogPeringkat, beda.map(function (b) { return b.teks; }), function (ya) {
            if (ya) {
                ini.dikonfirmasi = true;
                ini.kirim();
                return;
            }
            ini.tulis('peringatan', 'Belum disimpan. Periksa peringkat yang ditanyakan, lalu tekan Simpan lagi.');
            var kotak = kotakTeks(beda[0].kartu, 'peringkat');
            if (kotak) {
                kotak.focus();
                kotak.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }
        });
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
                    if (kotak.matches('[data-sel-tinggi]')) {
                        aturSel(kotak, hurufSel(kotak.value));
                    }
                    diubah = true;
                }
            });
            if (diubah) {
                aturPrestasiJarak(kartu);
                ini.ubah(kartu);
            }
        });
        perbaruiTinggi(this, true);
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

        // Peringkat gabungan dihitung server: kartu heat lain ikut diperbarui (F17-07).
        if (isi.peringkat_babak) {
            Array.prototype.forEach.call(document.querySelectorAll('[data-kartu-wasit]'), function (kartu) {
                var nilai = isi.peringkat_babak[kartu.getAttribute('data-kartu-wasit')];
                var kotak = kotakTeks(kartu, 'peringkat');
                if (kotak && typeof nilai === 'string') {
                    kotak.value = nilai;
                    kotak.defaultValue = nilai;
                }
            });
        }

        if (this.angin && typeof isi.angin === 'string' && (this.ubahan.angin || 0) <= batas) {
            this.angin.value = isi.angin;
            this.angin.removeAttribute('aria-invalid');
            delete this.ubahan.angin;
        }

        // Lompat Tinggi (K377): kepala kolom tersimpan; heat lain yang kolomnya cocok ikut dilengkapi.
        if (TINGGI && Array.isArray(isi.ketinggian)) {
            if ((this.ubahan.tinggi || 0) <= batas) {
                delete this.ubahan.tinggi;
            }
            semua.forEach(function (lain) {
                if (lain === ini || lain.ubahan.tinggi) {
                    return;
                }
                var kotak = Array.prototype.slice.call(lain.form.querySelectorAll('[data-kepala-tinggi]'));
                var cocok = kotak.every(function (k, i) {
                    return k.value.trim() === '' || sentimeter(k.value) === isi.ketinggian[i];
                });
                if (cocok) {
                    kotak.forEach(function (k, i) {
                        if (k.value.trim() === '' && typeof isi.ketinggian[i] === 'number') {
                            k.value = String(isi.ketinggian[i]);
                        }
                    });
                    judulTinggi(lain.form);
                }
            });
            tandaiPeringkatSendiri(this);
            perbaruiTinggi(this, false);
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
        var sisa = Object.keys(this.ubahan).length > 0 ? ' Ada isian baru yang belum tersimpan.' : '';
        if (isi.peringatan && !this.dikonfirmasi) {
            // Peringkat berbeda yang tidak sempat ditanyakan (misalnya total poin baru terhitung): tetap tersimpan.
            this.tulis('peringatan', isi.pesan + ' (' + jam() + ') ' + isi.peringatan + sisa);
            return;
        }
        this.tulis('tersimpan', isi.pesan + ' (' + jam() + ')' + sisa);
    };

    // ---------- Pindai lembar (F17-08) ----------

    // Isi satu kotak dari pindaian; true bila nilainya berubah.
    function isiKotak(kotak, nilai) {
        if (!kotak || kotak.readOnly || typeof nilai !== 'string' || nilai === '' || kotak.value === nilai) {
            return false;
        }
        if (kotak.tagName === 'SELECT' && !Array.prototype.some.call(kotak.options, function (o) { return o.value === nilai; })) {
            return false;
        }
        kotak.value = nilai;
        kotak.removeAttribute('aria-invalid');
        kotak.setAttribute('data-terpindai', '');
        return true;
    }

    Seri.prototype.isiPindaian = function (baris) {
        var ini = this;
        var terisi = 0;
        this.kartu.forEach(function (kartu) {
            var isi = baris[kartu.getAttribute('data-kartu-wasit')];
            if (!isi) {
                return;
            }
            var ubah = false;
            ['lintasan', 'peringkat', 'urutan_tiba'].forEach(function (nama) {
                ubah = isiKotak(kotakTeks(kartu, nama), isi[nama]) || ubah;
            });
            if (Array.isArray(isi.percobaan)) {
                kartu.querySelectorAll('[data-isian-wasit="percobaan"]').forEach(function (kotak, i) {
                    if (isiKotak(kotak, isi.percobaan[i])) {
                        aturTombolGagal(kartu, kotak);
                        ubah = true;
                    }
                });
                aturPrestasiJarak(kartu);
            }
            ubah = isiKotak(kotakTeks(kartu, 'prestasi'), isi.prestasi) || ubah;
            ubah = isiKotak(kotakTeks(kartu, 'keterangan'), isi.keterangan) || ubah;
            if (ubah) {
                terisi++;
                ini.ubah(kartu);
            }
        });
        return terisi;
    };

    Seri.prototype.pasangPindai = function () {
        var ini = this;
        var blok = this.form.closest('details');
        var panel = blok ? blok.querySelector('[data-pindai-seri]') : null;
        if (!panel) {
            return;
        }
        panel.hidden = false;
        // Dua kotak berkas (F17-34): Ambil foto (kamera ponsel) dan Pilih dari galeri.
        var berkas = Array.prototype.slice.call(panel.querySelectorAll('[data-pindai-berkas]'));
        var tombol = Array.prototype.slice.call(panel.querySelectorAll('[data-pindai-foto]'));
        var status = panel.querySelector('[data-pindai-status]');
        var tidak = panel.querySelector('[data-pindai-tidak-cocok]');
        var daftar = panel.querySelector('[data-pindai-daftar]');
        var sedang = false;

        function tulis(keadaan, pesan) {
            if (status) {
                status.setAttribute('data-keadaan', keadaan);
                status.textContent = pesan;
            }
        }

        function kunci(ya) {
            sedang = ya;
            berkas.forEach(function (b) {
                b.disabled = ya;
            });
            tombol.forEach(function (t) {
                t.disabled = ya;
            });
        }

        function kirim(data) {
            if (sedang) {
                return;
            }
            var token = ini.form.querySelector('input[type="hidden"][name^="csrf"]');
            if (token) {
                data.append(token.name, token.value);
            }
            data.append('seri', ini.form.getAttribute('data-form-seri'));
            var pengendali = typeof window.AbortController === 'function' ? new window.AbortController() : null;
            var selesai = false;
            var pewaktu;

            function akhiri(isi) {
                if (selesai) {
                    return;
                }
                selesai = true;
                window.clearTimeout(pewaktu);
                kunci(false);
                berkas.forEach(function (b) {
                    b.value = '';
                });
                if (isi === undefined) {
                    tulis('galat', 'Belum tersambung ke server atau pindaian terlalu lama. Isian di layar tidak berubah; coba lagi.');
                    return;
                }
                if (!isi || !isi.status) {
                    tulis('galat', 'Sesi masuk sudah habis atau halaman terlalu lama terbuka. Muat ulang halaman, lalu coba lagi.');
                    return;
                }
                perbaruiToken(isi.csrf);
                var cocok = isi.tidak_cocok || [];
                if (daftar && tidak) {
                    daftar.textContent = '';
                    cocok.forEach(function (teks) {
                        var li = document.createElement('li');
                        li.textContent = teks;
                        daftar.appendChild(li);
                    });
                    tidak.hidden = isi.status !== 'terbaca' || cocok.length === 0;
                }
                if (isi.status !== 'terbaca') {
                    tulis('galat', isi.pesan || 'Lembar belum bisa dipindai.');
                    return;
                }
                var jumlah = ini.isiPindaian(isi.baris || {});
                var dicocokkan = Object.keys(isi.baris || {}).length;
                tulis('terbaca', dicocokkan > 0 && jumlah === 0
                    ? 'Pindaian cocok dengan ' + dicocokkan + ' kartu, tetapi isinya sama dengan yang sudah di layar. Tidak ada kotak yang berubah.'
                    : isi.pesan);
                var pertama = ini.form.querySelector('[data-terpindai]');
                if (pertama) {
                    pertama.closest('[data-kartu-wasit]').scrollIntoView({ block: 'center', behavior: 'smooth' });
                }
            }

            kunci(true);
            tulis('memindai', 'Memindai lembar… biasanya 10–40 detik. Jangan tutup halaman ini.');
            pewaktu = window.setTimeout(function () {
                if (pengendali) {
                    pengendali.abort();
                }
                akhiri(undefined);
            }, BATAS_PINDAI);

            fetch(ini.form.action + '/pindai', {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: pengendali ? pengendali.signal : undefined
            }).then(function (jawaban) {
                return jawaban.json().catch(function () { return null; });
            }, function () {
                return undefined;
            }).then(akhiri);
        }

        berkas.forEach(function (b) {
            b.addEventListener('change', function () {
                var f = b.files && b.files[0];
                if (!f) {
                    return;
                }
                var maks = parseInt(b.getAttribute('data-ukuran-maksimal') || '0', 10);
                if (maks > 0 && f.size > maks) {
                    tulis('galat', 'Foto terlalu besar. Ukuran paling besar ' + Math.round(maks / 1048576) + ' MB.');
                    b.value = '';
                    return;
                }
                var data = new FormData();
                data.append('foto', f);
                kirim(data);
            });
        });
        tombol.forEach(function (t) {
            t.addEventListener('click', function () {
                var data = new FormData();
                data.append('foto_id', t.getAttribute('data-pindai-foto'));
                kirim(data);
            });
        });
    };

    // Kotak percobaan Lompat Tinggi (K377): ketuk berganti kosong → O → X → kosong;
    // papan ketik O atau 0, X, dan Hapus/Delete/spasi. Tanpa papan ketik di ponsel
    // (`inputmode="none"`); tidak hanya-baca supaya panah dan Enter tetap sampai.
    function pasangTinggi(seri) {
        var form = seri.form;
        var berikut = { '': 'O', O: 'X', X: '' };

        form.querySelectorAll('[data-sel-tinggi]').forEach(function (kotak) {
            kotak.setAttribute('inputmode', 'none');
            aturSel(kotak, hurufSel(kotak.value));
        });

        function ganti(kotak, huruf) {
            if (kotak.getAttribute('data-tanda') === huruf && hurufSel(kotak.value) === huruf) {
                return;
            }
            aturSel(kotak, huruf);
            kotak.dispatchEvent(new Event('input', { bubbles: true }));
        }

        form.addEventListener('click', function (peristiwa) {
            var kotak = peristiwa.target.closest ? peristiwa.target.closest('[data-sel-tinggi]') : null;
            if (kotak) {
                ganti(kotak, berikut[hurufSel(kotak.value)]);
            }
        });

        form.addEventListener('keydown', function (peristiwa) {
            var kotak = peristiwa.target;
            if (!kotak.matches || !kotak.matches('[data-sel-tinggi]') || peristiwa.altKey || peristiwa.ctrlKey || peristiwa.metaKey) {
                return;
            }
            var kunci = peristiwa.key;
            var huruf = kunci === 'o' || kunci === 'O' || kunci === '0' ? 'O'
                : (kunci === 'x' || kunci === 'X' ? 'X'
                    : (kunci === 'Backspace' || kunci === 'Delete' || kunci === ' ' ? '' : null));
            if (huruf !== null) {
                peristiwa.preventDefault();
                ganti(kotak, huruf);
            } else if (kunci.length === 1) {
                // Huruf lain diabaikan.
                peristiwa.preventDefault();
            }
        });

        // Ditempel atau diketik tanpa tombol: dirapikan menjadi ○, ✕, atau kosong.
        form.addEventListener('input', function (peristiwa) {
            var kotak = peristiwa.target;
            if (kotak.matches && kotak.matches('[data-sel-tinggi]') && kotak.value !== (TAMPIL_TANDA[hurufSel(kotak.value)] || '')) {
                aturSel(kotak, hurufSel(kotak.value));
            }
        }, true);

        tandaiPeringkatSendiri(seri);
        perbaruiTinggi(seri, false);
    }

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
            // Kepala kolom Lompat Tinggi (K377): judul kolom di kartu, Terbaik, dan peringkat ikut berubah.
            if (peristiwa.target.matches && peristiwa.target.matches('[data-kepala-tinggi]')) {
                peristiwa.target.removeAttribute('aria-invalid');
                seri.ubahTinggi();
                judulTinggi(form);
                perbaruiTinggi(seri, true);
                return;
            }
            var kartu = peristiwa.target.closest('[data-kartu-wasit]');
            if (!kartu || !peristiwa.target.matches('[data-isian-wasit]')) {
                return;
            }
            // Diubah sendiri: tanda hasil pindaian hilang (F17-08).
            peristiwa.target.removeAttribute('data-terpindai');
            if (peristiwa.target.matches('[data-percobaan]')) {
                aturTombolGagal(kartu, peristiwa.target);
                aturPrestasiJarak(kartu);
            }
            // Peringkat diubah sendiri: tanda prestasi sama sudah dijawab.
            if (peristiwa.target.matches('[data-isian-wasit="peringkat"]')) {
                var tanda = kartu.querySelector('[data-tanda-sama]');
                if (tanda) {
                    tanda.hidden = true;
                }
                // Lompat Tinggi (K377): peringkat yang diisi sendiri tetap; dikosongkan = otomatis lagi.
                if (TINGGI && peristiwa.type === 'input') {
                    if (peristiwa.target.value.trim() === '') {
                        peristiwa.target.removeAttribute('data-peringkat-sendiri');
                    } else {
                        peristiwa.target.setAttribute('data-peringkat-sendiri', '1');
                    }
                }
            }
            // Tanding ulang diisi (K400): peringkat kartu yang sama di 1–3 dihitung lagi, seperti saat disimpan.
            if (TINGGI && peristiwa.target.matches('[data-isian-wasit="tanding_ulang"]')) {
                seri.kartu.forEach(function (k) {
                    var ulang = kotakTeks(k, 'tanding_ulang');
                    var kotakP = kotakTeks(k, 'peringkat');
                    if (ulang && !ulang.readOnly && kotakP) {
                        kotakP.removeAttribute('data-peringkat-sendiri');
                    }
                });
            }
            seri.ubah(kartu);
            // Peringkat yang dikosongkan terisi otomatis lagi saat ditinggalkan, bukan selagi diketik.
            if (TINGGI && (!peristiwa.target.matches('[data-isian-wasit="peringkat"]') || (peristiwa.type === 'change' && peristiwa.target.value.trim() === ''))) {
                perbaruiTinggi(seri, true);
            }
        };
        form.addEventListener('input', catat);
        form.addEventListener('change', catat);
        // Kotak ditinggalkan: isian angka saja langsung tampil berformat (F17-34).
        form.addEventListener('focusout', function (peristiwa) {
            if (peristiwa.target.matches && peristiwa.target.matches('[data-isian-wasit]') && formatKotak(peristiwa.target)) {
                seri.salin();
            }
        });

        form.addEventListener('submit', function (peristiwa) {
            peristiwa.preventDefault();
            seri.simpan();
        });

        var tombolUrut = form.querySelector('[data-isi-peringkat]');
        if (tombolUrut && U) {
            tombolUrut.hidden = false;
            tombolUrut.addEventListener('click', function () {
                seri.isiPeringkat();
            });
        }

        seri.pasangPindai();

        if (TINGGI) {
            pasangTinggi(seri);
        }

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

    // ---------- Tabel laptop dan Berikutnya di ponsel (F17-34, K360) ----------

    (function () {
        // Tabel mulai `lg` (64rem), sama dengan kelas `lg:` di admin/wasit/babak.php.
        var layarLebar = typeof window.matchMedia === 'function' ? window.matchMedia('(min-width: 64rem)') : null;

        function tabel() {
            return !!(layarLebar && layarLebar.matches);
        }

        function bisaDiisi(kotak) {
            return kotak && !kotak.readOnly && !kotak.disabled && !kotak.closest('[hidden]');
        }

        function kartuTerlihat(form) {
            return Array.prototype.filter.call(form.querySelectorAll('[data-kartu-wasit]'), function (k) {
                return !k.hidden;
            });
        }

        function kotakKartu(kartu) {
            return Array.prototype.filter.call(kartu.querySelectorAll('[data-kolom]'), bisaDiisi);
        }

        function fokus(kotak) {
            kotak.focus();
            if (kotak.tagName === 'INPUT' && typeof kotak.select === 'function') {
                kotak.select();
            }
        }

        // Kotak kolom yang sama di baris atas (arah -1) atau bawah (+1); null bila tidak ada.
        function kotakBaris(kotak, arah) {
            var form = kotak.form;
            var daftar = kartuTerlihat(form);
            var i = daftar.indexOf(kotak.closest('[data-kartu-wasit]')) + arah;
            var kolom = kotak.getAttribute('data-kolom');
            for (; i >= 0 && i < daftar.length; i += arah) {
                var tujuan = daftar[i].querySelector('[data-kolom="' + kolom + '"]');
                if (bisaDiisi(tujuan)) {
                    return tujuan;
                }
            }
            return null;
        }

        // Kotak berikutnya (arah +1) atau sebelumnya (-1) di semua kartu heat ini, urut isian.
        function kotakUrut(kotak, arah, sebaris) {
            var daftar = [];
            (sebaris ? [kotak.closest('[data-kartu-wasit]')] : kartuTerlihat(kotak.form)).forEach(function (k) {
                daftar = daftar.concat(kotakKartu(k));
            });
            return daftar[daftar.indexOf(kotak) + arah] || null;
        }

        function diUjung(kotak, arah) {
            // Kotak O/X Lompat Tinggi (K377) satu tanda saja: panah kiri/kanan selalu pindah kotak.
            if (kotak.tagName !== 'INPUT' || typeof kotak.selectionStart !== 'number' || kotak.hasAttribute('data-sel-tinggi')) {
                return true;
            }
            if (kotak.selectionStart !== kotak.selectionEnd) {
                return false;
            }
            return arah < 0 ? kotak.selectionStart === 0 : kotak.selectionEnd === kotak.value.length;
        }

        function tombolSimpan(kotak) {
            return kotak.form.querySelector('[data-tombol-simpan-seri]');
        }

        // Kolom aktif disorot di kepala tabel dan di semua baris heat itu.
        function sorot(kotak) {
            document.querySelectorAll('[data-sorot]').forEach(function (el) {
                el.removeAttribute('data-sorot');
            });
            if (!kotak || !kotak.form) {
                return;
            }
            var kolom = kotak.getAttribute('data-kolom');
            // Kotak O/X `t<kolom>-<percobaan>` menyorot kepala ketinggiannya `t<kolom>` (K377).
            if (kolom && kotak.hasAttribute('data-sel-tinggi')) {
                kolom = kolom.replace(/-\d+$/, '');
            }
            var blok = kotak.form.querySelector('[data-tabel-wasit]');
            if (!blok || !kolom) {
                return;
            }
            blok.querySelectorAll('[data-kolom-judul="' + kolom + '"]').forEach(function (el) {
                el.setAttribute('data-sorot', '');
            });
        }

        document.querySelectorAll('form[data-form-seri]').forEach(function (form) {
            form.addEventListener('focusin', function (peristiwa) {
                sorot(peristiwa.target.matches('[data-kolom]') ? peristiwa.target : null);
            });
            form.addEventListener('focusout', function (peristiwa) {
                if (!peristiwa.relatedTarget || !form.contains(peristiwa.relatedTarget)) {
                    sorot(null);
                }
            });

            form.addEventListener('keydown', function (peristiwa) {
                var kotak = peristiwa.target;
                if (!kotak.matches || !kotak.matches('[data-kolom]') || peristiwa.altKey || peristiwa.ctrlKey || peristiwa.metaKey || peristiwa.isComposing) {
                    return;
                }
                var kunci = peristiwa.key;
                var tujuan;

                if (!tabel()) {
                    // Ponsel dan tablet: Enter (Berikutnya di papan ketik) ke kotak berikutnya, lalu Simpan.
                    if (kunci === 'Enter' && kotak.tagName !== 'SELECT') {
                        peristiwa.preventDefault();
                        tujuan = kotakUrut(kotak, 1, false) || tombolSimpan(kotak);
                        if (tujuan) {
                            tujuan.focus();
                        }
                    }
                    return;
                }

                if (kunci === 'ArrowDown' || kunci === 'ArrowUp' || kunci === 'Enter') {
                    var arah = kunci === 'ArrowUp' || (kunci === 'Enter' && peristiwa.shiftKey) ? -1 : 1;
                    peristiwa.preventDefault();
                    tujuan = kotakBaris(kotak, arah);
                    if (tujuan) {
                        fokus(tujuan);
                    } else if (kunci === 'Enter' && arah > 0 && tombolSimpan(kotak)) {
                        // Baris terakhir: Enter menuju tombol Simpan, Enter sekali lagi menyimpan.
                        tombolSimpan(kotak).focus();
                    }
                    return;
                }

                if ((kunci === 'ArrowLeft' || kunci === 'ArrowRight') && !peristiwa.shiftKey) {
                    var ke = kunci === 'ArrowLeft' ? -1 : 1;
                    if (!diUjung(kotak, ke)) {
                        return;
                    }
                    tujuan = kotakUrut(kotak, ke, true);
                    peristiwa.preventDefault();
                    if (tujuan) {
                        fokus(tujuan);
                    }
                }
            });
        });

        // Kotak terakhir heat: tombol papan ketik ponsel bertuliskan Selesai, bukan Berikutnya.
        document.querySelectorAll('form[data-form-seri]').forEach(function (form) {
            var semuaKotak = form.querySelectorAll('[data-kolom][enterkeyhint]');
            if (semuaKotak.length > 0) {
                semuaKotak[semuaKotak.length - 1].setAttribute('enterkeyhint', 'done');
            }
        });
    }());

    // ---------- Cari atlet dan lompat ke heat (F17-08) ----------

    (function () {
        var blokCari = document.querySelector('[data-cari-atlet-blok]');
        var kotak = blokCari ? blokCari.querySelector('[data-cari-atlet]') : null;
        var keterangan = blokCari ? blokCari.querySelector('[data-cari-atlet-hasil]') : null;
        var blokSeri = Array.prototype.slice.call(document.querySelectorAll('details[data-blok-seri]'));
        if (!blokCari || !kotak) {
            return;
        }
        blokCari.hidden = false;
        var teksAwal = keterangan ? keterangan.textContent : '';
        var bukaSebelum = null;

        function namaBlok(blok) {
            var judul = blok.querySelector('[data-judul-blok]');
            return judul && judul.getAttribute('data-judul-blok') ? judul.getAttribute('data-judul-blok') : 'daftar ini';
        }

        function saring() {
            var kata = kotak.value.toLowerCase().trim().split(/\s+/).filter(function (k) { return k !== ''; });
            if (kata.length === 0) {
                blokSeri.forEach(function (blok, i) {
                    blok.hidden = false;
                    blok.querySelectorAll('[data-kartu-wasit]').forEach(function (k) { k.hidden = false; });
                    if (bukaSebelum) {
                        blok.open = bukaSebelum[i];
                    }
                });
                bukaSebelum = null;
                if (keterangan) {
                    keterangan.textContent = teksAwal;
                }
                return [];
            }
            if (!bukaSebelum) {
                bukaSebelum = blokSeri.map(function (blok) { return blok.open; });
            }
            var cocok = [];
            var nama = [];
            blokSeri.forEach(function (blok) {
                var ada = 0;
                blok.querySelectorAll('[data-kartu-wasit]').forEach(function (k) {
                    var teks = k.getAttribute('data-cari') || '';
                    var ya = kata.every(function (w) { return teks.indexOf(w) !== -1; });
                    k.hidden = !ya;
                    if (ya) {
                        ada++;
                        cocok.push(k);
                    }
                });
                blok.hidden = ada === 0;
                if (ada > 0) {
                    blok.open = true;
                    nama.push(namaBlok(blok));
                }
            });
            if (keterangan) {
                keterangan.textContent = cocok.length === 0
                    ? 'Tidak ada atlet yang cocok dengan "' + kotak.value.trim() + '". Periksa BIB atau ejaan namanya.'
                    : cocok.length + ' atlet ditemukan' + (nama.length > 0 && nama[0] !== 'daftar ini' ? ' di ' + nama.join(', ') : '') + '. Tekan Enter untuk menuju kartu pertama.';
            }
            return cocok;
        }

        kotak.addEventListener('input', saring);
        kotak.addEventListener('keydown', function (peristiwa) {
            if (peristiwa.key !== 'Enter') {
                return;
            }
            peristiwa.preventDefault();
            var cocok = saring();
            if (cocok.length > 0) {
                cocok[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
                var isian = cocok[0].querySelector('[data-isian-wasit]:not([readonly])');
                if (isian) {
                    isian.focus({ preventScroll: true });
                }
            }
        });

        document.addEventListener('click', function (peristiwa) {
            var tautan = peristiwa.target.closest('[data-lompat-ke]');
            if (!tautan) {
                return;
            }
            var tujuan = document.getElementById('seri-' + tautan.getAttribute('data-lompat-ke'));
            if (tujuan) {
                tujuan.hidden = false;
                tujuan.open = true;
            }
        });
    }());

    window.addEventListener('beforeunload', function (peristiwa) {
        if (semua.some(function (seri) { return seri.belum(); })) {
            peristiwa.preventDefault();
            peristiwa.returnValue = '';
        }
    });
}());
