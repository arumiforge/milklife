/*
 * Bilah simpan menempel dan peringatan perubahan belum disimpan (F18-06,
 * K391 butir 1; contoh F18-04 disetujui apa adanya, K415: tombol Simpan saja).
 *
 * Dimuat tata letak `admin_tw` di akhir `<body>`. Hanya bekerja di halaman
 * yang punya formulir bertanda `data-formulir-simpan` dan satu bilah
 * `komponen('bilah_simpan')` (`[data-bilah-simpan]`):
 *
 *     <form action="…" method="post" data-formulir-simpan> … </form>
 *     <?= komponen('bilah_simpan') ?>
 *
 * - Nilai awal setiap isian bernama di formulir bertanda dicatat setelah
 *   halaman selesai disusun (skrip halaman seperti `pilih-tanggal.js` sudah
 *   jalan). Token CSRF (nama dari `data-csrf-nama` pada tag skrip ini) tidak
 *   dihitung karena bisa diganti skrip halaman.
 * - Begitu ada isian yang berbeda dari nilai awalnya, bilah muncul di bawah
 *   layar: "Ada perubahan belum disimpan" dan tombol Simpan. Isian yang
 *   dikembalikan ke nilai awal menyembunyikan bilah lagi. Isian yang
 *   ditambah skrip (kartu atlet baru, `hapus_atlet[]`) dihitung sebagai
 *   perubahan; yang dibuang tidak dihitung lagi.
 * - Simpan mengirim formulir yang terakhir diubah lewat `requestSubmit`
 *   dengan tombol kirim bawaannya (tombol `[data-simpan-utama]`, atau tombol
 *   kirim pertama seperti tombol Enter), jadi pemeriksaan isian, jendela
 *   konfirmasi (`konfirmasi.js`, K322), dan unggah berbilah kemajuan
 *   (`proses-berkas.js`, K374) tetap jalan seperti tombol Simpan biasa.
 *   Label tombol bisa diganti dengan `data-label-simpan` pada formulir.
 * - Bagian formulir `[data-bagian-formulir]` dengan penanda
 *   `[data-tanda-diubah]` (`komponen('bilah_simpan', ['tanda' => true])`)
 *   menampilkan lencana "Diubah" selama isian di bagian itu berubah.
 * - Meninggalkan halaman (tautan, muat ulang, tutup tab) selama ada
 *   perubahan memunculkan peringatan peramban (`beforeunload`).
 *   Peringatan tidak muncul bila formulir bertanda sedang dikirim: kiriman
 *   yang tidak dibatalkan skrip lain dianggap pergi menyimpan, dan bilah
 *   disembunyikan. Pendengar `submit` dipasang di `document` setelah semua
 *   skrip halaman dimuat, jadi kiriman yang dibatalkan `konfirmasi.js` atau
 *   skrip formulir sendiri (`defaultPrevented`) tidak dihitung. Skrip yang
 *   menyimpan sendiri lewat `fetch` (Ubah pendaftaran) memberi tahu dengan
 *   peristiwa `bilah-simpan:tersimpan` pada formulirnya sebelum pindah
 *   halaman. Isian yang diubah lagi setelah kiriman gagal (mis. unggah
 *   dibatalkan) menyalakan peringatan kembali.
 *
 * Halaman yang sudah punya bilah menempel sendiri (Pendaftaran, Jadwal
 * pertandingan, Susun heat, Nomor lomba, Isian wasit, Galeri foto) belum
 * diberi tanda; formulirnya ikut di tugas modul masing-masing.
 *
 * Tanpa skrip, bilah tetap tersembunyi (`hidden`) dan formulir disimpan
 * dengan tombol Simpan di bawahnya seperti biasa.
 */
(function () {
    'use strict';

    var skrip = document.currentScript;
    var NAMA_CSRF = skrip ? skrip.getAttribute('data-csrf-nama') || '' : '';
    var ISIAN = 'input[name], select[name], textarea[name]';

    function semua(pilih, dalam) {
        return Array.prototype.slice.call((dalam || document).querySelectorAll(pilih));
    }

    function nilaiIsian(el) {
        if (el.type === 'checkbox' || el.type === 'radio') {
            return el.checked ? '1' : '0';
        }
        if (el.type === 'file') {
            return Array.prototype.map.call(el.files || [], function (f) {
                return f.name + ':' + f.size;
            }).join('|');
        }
        if (el.tagName === 'SELECT' && el.multiple) {
            return Array.prototype.filter.call(el.options, function (o) {
                return o.selected;
            }).map(function (o) {
                return o.value;
            }).join('|');
        }
        return el.value;
    }

    function isianDihitung(dalam) {
        return semua(ISIAN, dalam).filter(function (el) {
            return el.name !== NAMA_CSRF && el.type !== 'submit' && el.type !== 'button' && el.type !== 'reset' && el.type !== 'image';
        });
    }

    function pasang() {
        var bilah = document.querySelector('[data-bilah-simpan]');
        var formulir = semua('form[data-formulir-simpan]');
        if (!bilah || !formulir.length) {
            return;
        }

        var tombol = bilah.querySelector('[data-bilah-simpan-tombol]');
        var labelTombol = bilah.querySelector('[data-bilah-simpan-label]');
        var awal = new Map();
        var aktif = null;
        var dikirim = false;

        function catat() {
            awal = new Map();
            formulir.forEach(function (f) {
                isianDihitung(f).forEach(function (el) {
                    awal.set(el, { nilai: nilaiIsian(el), formulir: f });
                });
            });
        }

        function beda(el) {
            var catatan = awal.get(el);
            return !catatan || catatan.nilai !== nilaiIsian(el);
        }

        function berubah(dalam) {
            return isianDihitung(dalam).some(beda);
        }

        // Isian tercatat yang dibuang skrip dari formulir ini juga perubahan.
        function adaYangDibuang(f) {
            var ada = false;
            awal.forEach(function (catatan, el) {
                if (catatan.formulir === f && !f.contains(el)) {
                    ada = true;
                }
            });
            return ada;
        }

        function tandai(wadah, ubah) {
            var tanda = wadah.querySelector('[data-tanda-diubah]');
            if (tanda) {
                tanda.hidden = !ubah;
            }
        }

        function periksa() {
            var ada = false;
            aktif = null;
            formulir.forEach(function (f) {
                var bagian = semua('[data-bagian-formulir]', f);
                var ubahF;
                if (bagian.length) {
                    ubahF = false;
                    bagian.forEach(function (b) {
                        var ubahB = berubah(b);
                        tandai(b, ubahB);
                        ubahF = ubahF || ubahB;
                    });
                    // Isian di luar bagian mana pun tetap dihitung.
                    ubahF = ubahF || isianDihitung(f).some(function (el) {
                        return !el.closest('[data-bagian-formulir]') && beda(el);
                    }) || adaYangDibuang(f);
                } else {
                    ubahF = berubah(f) || adaYangDibuang(f);
                    tandai(f, ubahF);
                }
                if (ubahF && !aktif) {
                    aktif = f;
                }
                ada = ada || ubahF;
            });

            bilah.hidden = !ada || dikirim;
            if (ada) {
                document.body.setAttribute('data-ada-perubahan', '');
                if (labelTombol) {
                    labelTombol.textContent = aktif.getAttribute('data-label-simpan') || 'Simpan';
                }
            } else {
                document.body.removeAttribute('data-ada-perubahan');
            }
            return ada;
        }

        function periksaNanti() {
            window.setTimeout(periksa, 0);
        }

        function tombolBawaan(f) {
            return f.querySelector('[data-simpan-utama]')
                || f.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
        }

        catat();
        periksa();

        formulir.forEach(function (f) {
            f.addEventListener('input', function () {
                dikirim = false;
                periksa();
            });
            f.addEventListener('change', function () {
                dikirim = false;
                periksa();
            });
            // Tombol skrip (tambah kartu, pakai pesan awal) mengubah isian tanpa peristiwa input.
            f.addEventListener('click', periksaNanti);
            f.addEventListener('reset', periksaNanti);
            f.addEventListener('bilah-simpan:tersimpan', function () {
                dikirim = true;
                bilah.hidden = true;
            });
        });

        // Setelah skrip halaman: kiriman yang dibatalkan (`defaultPrevented`)
        // oleh jendela konfirmasi atau skrip formulir tidak dihitung.
        document.addEventListener('submit', function (e) {
            if (e.defaultPrevented || formulir.indexOf(e.target) === -1) {
                return;
            }
            dikirim = true;
            bilah.hidden = true;
        });

        tombol.addEventListener('click', function () {
            var f = aktif || formulir[0];
            var pengirim = tombolBawaan(f);
            if (pengirim && pengirim.form !== f) {
                pengirim = null;
            }
            if (typeof f.requestSubmit === 'function') {
                if (pengirim) {
                    f.requestSubmit(pengirim);
                } else {
                    f.requestSubmit();
                }
            } else if (pengirim) {
                pengirim.click();
            } else {
                f.submit();
            }
        });

        window.addEventListener('beforeunload', function (e) {
            if (!dikirim && periksa()) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        // Kembali lewat tombol Back (bfcache): halaman tidak dikirim lagi.
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) {
                dikirim = false;
                periksa();
            }
        });
    }

    // Dipasang setelah semua skrip halaman (di akhir `<body>`) dan pendengar
    // DOMContentLoaded-nya jalan, supaya nilai awal sudah rapi dan pendengar
    // `submit` di `document` berjalan sesudah `konfirmasi.js`.
    function pasangNanti() {
        window.setTimeout(pasang, 0);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasangNanti);
    } else {
        pasangNanti();
    }
}());
