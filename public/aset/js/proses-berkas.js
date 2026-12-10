/*
 * Unggah dan unduh di latar dengan kotak kemajuan (K374, F17-46).
 * Dimuat tata letak admin (`admin_tw`) dan publik (`publik_tw`), sebelum
 * `kemajuan.js`, supaya bilah tipis di atas tidak ikut menyala untuk berkas.
 *
 * Unggah
 * - Formulir `POST` `multipart/form-data` dikirim dengan XHR: kotak kecil di
 *   kanan bawah menampilkan nama berkas, persen terkirim, dan tombol Batal.
 *   Pendengar dipasang di `window`, jadi skrip lain (konfirmasi, pengecil
 *   foto) jalan lebih dulu; kiriman yang sudah dibatalkan skrip lain
 *   (`defaultPrevented`) tidak disentuh. Pemeriksaan isian HTML tetap jalan
 *   karena peramban baru memicu `submit` setelah isian sah. Nama dan nilai
 *   tombol pengirim ikut terkirim.
 * - Kiriman berkepala `X-Proses-Berkas: 1`. Jawaban pengalihan diubah server
 *   (`App\Filters\ProsesBerkasFilter`) menjadi JSON `{alamat}`; skrip lalu
 *   membuka alamat itu sebagai halaman biasa, jadi pesan kilat tetap tampil.
 * - Jawaban halaman HTML 2xx (misalnya isian salah yang ditampilkan ulang)
 *   ditulis menggantikan halaman ini dengan `document.open()`/`write()`.
 *   Alasan: kiriman sudah sampai di server, jadi mengirim ulang formulir
 *   dengan cara biasa bisa menyimpan dua kali. Halaman tulisan memakai CSP
 *   halaman ini; skrip halaman di aplikasi ini berkas `'self'` (bukan skrip
 *   sebaris ber-nonce), jadi semuanya tetap jalan, dan alamat di bilah alamat
 *   tetap alamat formulir (muat ulang membuka formulir kosong lagi).
 * - Jawaban 4xx/5xx tampil sebagai pesan di kotak dengan Coba lagi. Sambungan
 *   putus sebelum berkas terkirim penuh: Coba lagi; sesudahnya: Muat ulang
 *   untuk memeriksa (supaya tidak tersimpan dua kali).
 *
 * Unduh
 * - Klik tautan di situs ini yang alamatnya berakhiran `/pdf`, `/excel`,
 *   `/xlsx`, `/jpg`, `/zip`, `/unduh`, `/ekspor`, atau bertanda `download`
 *   (termasuk pilihan menu kertas `tombol-pdf.js` dan menu Unduh
 *   `menu-unduh.js`), juga formulir `GET` ke alamat seperti itu, diambil
 *   dengan `fetch`: "Menyiapkan berkas…" selama server membuat berkas, lalu
 *   persen dari `Content-Length` (tanpa persen bila ukurannya tidak dikirim),
 *   lalu disimpan dengan nama dari `Content-Disposition` (`filename*` juga).
 *   Beberapa unduhan boleh berjalan bersamaan; kotaknya bertumpuk.
 * - Galat tampil di kotak: sesi habis (dialihkan ke halaman masuk), jawaban
 *   4xx/5xx, sambungan putus. Pengalihan lain (misalnya kembali dengan pesan
 *   "belum ada data") dibuka sebagai halaman biasa supaya pesannya tampil.
 *   Jawaban halaman HTML biasa (bukan berkas) dibuka sebagai halaman.
 * - Berkas lebih dari 300 MB diserahkan ke pengunduh peramban (tidak
 *   ditampung di memori).
 * - Tautan tab baru (`target="_blank"` tanpa `download`, misalnya Cetak bukti
 *   atau Lihat) dibiarkan: tab barunya sudah menampilkan pemuatan sendiri,
 *   PDF tampil di penampil peramban dengan alamat dan nama aslinya, dan tidak
 *   ada risiko jendela munculan diblokir.
 *
 * Pengecualian: `data-tanpa-proses` di formulir, tombol pengirim, tautan,
 * atau pembungkusnya (misalnya unduhan cadangan yang sangat besar). Klik
 * dengan Ctrl/Cmd/Shift/Alt atau tombol tengah juga dibiarkan.
 *
 * Tanpa skrip, atau bila peramban tidak punya `fetch`, `XMLHttpRequest`
 * dengan kemajuan unggah, `FormData`, `Blob`, dan `Promise`, formulir dan
 * tautan berjalan seperti biasa dan `window.ProsesBerkas` tidak ada.
 *
 * Untuk skrip lain:
 *
 *     ProsesBerkas.kirim(formulir, formData, { tujuan: alamat }).then(…);
 *         // kotak kemajuan; selesai = halaman berikutnya dibuka (atau `tujuan`);
 *         // gagal = pengguna menekan Batal atau Tutup.
 *     ProsesBerkas.xhr(alamat, formData, { kepala: {…}, kemajuan: function (bagian) {…} })
 *         // tanpa kotak (atau dengan `kotak: 'Judul'`); Promise
 *         // {status, jenis, teks, json, alamatJawaban}.
 *     ProsesBerkas.unduh(alamat, { nama: 'cadangan.pdf' });
 */
(function () {
    'use strict';

    var didukung = typeof window.fetch === 'function' && typeof window.Promise === 'function'
        && typeof window.FormData === 'function' && typeof window.Blob === 'function'
        && typeof window.URL === 'function' && typeof URL.createObjectURL === 'function'
        && typeof window.XMLHttpRequest === 'function' && 'upload' in new XMLHttpRequest();

    if (!didukung) {
        return;
    }

    var KEPALA = 'X-Proses-Berkas';
    var UNDUHAN = /\/(pdf|excel|xlsx|jpg|zip|unduh|ekspor)\/?$/i;
    var HALAMAN_MASUK = /\/admin\/masuk\/?$/;
    var BATAS_MEMORI = 300 * 1024 * 1024;
    var LAMA_TAMPIL = 4000;

    // ---------- Pembantu ----------

    function samaAsal(alamat) {
        try {
            return new URL(alamat, window.location.href).origin === window.location.origin;
        } catch (e) {
            return false;
        }
    }

    function teksUkuran(bita) {
        if (bita >= 1024 * 1024) {
            return (bita / (1024 * 1024)).toFixed(1).replace('.', ',') + ' MB';
        }
        return Math.max(1, Math.round(bita / 1024)) + ' KB';
    }

    function bersihkanNama(nama) {
        return String(nama || '').replace(/[\\/:*?"<>|\u0000-\u001f]+/g, '_').replace(/^[\s.]+|\s+$/g, '').slice(0, 200);
    }

    // Nama berkas dari `Content-Disposition`; `filename*` (RFC 5987) didahulukan.
    function namaDariDisposisi(kepala) {
        var cocok = /filename\*\s*=\s*([^']*)'[^']*'([^;]+)/i.exec(kepala || '');
        if (cocok) {
            try {
                return bersihkanNama(decodeURIComponent(cocok[2].trim().replace(/^"|"$/g, '')));
            } catch (e) {
                // Penyandian rusak: pakai `filename` biasa.
            }
        }
        cocok = /filename\s*=\s*"((?:\\.|[^"\\])*)"/i.exec(kepala || '');
        if (cocok) {
            return bersihkanNama(cocok[1].replace(/\\(.)/g, '$1'));
        }
        cocok = /filename\s*=\s*([^;]+)/i.exec(kepala || '');
        return cocok ? bersihkanNama(cocok[1].trim()) : '';
    }

    function akhiranJenis(jenis) {
        var peta = {
            'application/pdf': '.pdf',
            'application/zip': '.zip',
            'image/jpeg': '.jpg',
            'image/png': '.png',
            'text/csv': '.csv',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': '.xlsx'
        };
        return peta[jenis] || '';
    }

    function judulDariAlamat(alamat) {
        var jalur = '';
        try {
            jalur = new URL(alamat, window.location.href).pathname;
        } catch (e) {
            // Biarkan kosong.
        }
        if (/\/pdf\/?$/i.test(jalur)) {
            return 'Berkas PDF';
        }
        if (/\/(excel|xlsx)\/?$/i.test(jalur)) {
            return 'Berkas Excel';
        }
        if (/\/zip\/?$/i.test(jalur)) {
            return 'Berkas ZIP';
        }
        if (/\/jpg\/?$/i.test(jalur)) {
            return 'Gambar JPG';
        }
        return 'Berkas';
    }

    // Ikon dari sprite Lucide yang sudah dipakai halaman (`ikon()` di PHP).
    var alamatSprite = null;

    function ikonSvg(nama, kelas) {
        if (alamatSprite === null) {
            var pakai = document.querySelector('svg.ikon use[href*="lucide"]');
            alamatSprite = pakai ? pakai.getAttribute('href').split('#')[0] : '';
        }
        if (alamatSprite === '') {
            return null;
        }
        var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('class', 'ikon ' + (kelas || 'size-4'));
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        var use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
        use.setAttribute('href', alamatSprite + '#' + nama);
        svg.appendChild(use);
        return svg;
    }

    function elemen(tag, kelas, teks) {
        var el = document.createElement(tag);
        if (kelas) {
            el.className = kelas;
        }
        if (teks) {
            el.textContent = teks;
        }
        return el;
    }

    // ---------- Kotak kemajuan ----------

    var wadahPanel = null;

    function wadah() {
        if (wadahPanel && document.body.contains(wadahPanel)) {
            return wadahPanel;
        }
        wadahPanel = elemen('section', 'pointer-events-none fixed inset-x-3 bottom-24 z-[70] flex flex-col gap-2 sm:inset-x-auto sm:right-4 sm:w-96 lg:bottom-6');
        wadahPanel.id = 'proses-berkas';
        wadahPanel.setAttribute('aria-label', 'Unggahan dan unduhan');
        wadahPanel.setAttribute('data-tanpa-proses', '');
        document.body.appendChild(wadahPanel);
        return wadahPanel;
    }

    var KELAS_TOMBOL = 'inline-flex min-h-9 items-center justify-center gap-1.5 rounded-lg border px-3 text-sm font-semibold focus:outline-none focus-visible:ring-3 focus-visible:ring-primary-300';
    var KELAS_TOMBOL_KEDUA = KELAS_TOMBOL + ' border-gray-300 bg-white text-gray-800 hover:bg-gray-50';
    var KELAS_TOMBOL_UTAMA = KELAS_TOMBOL + ' border-primary-700 bg-primary-700 text-white hover:bg-primary-800';

    /**
     * Satu kotak di panel. `jenis`: `unggah` atau `unduh`.
     */
    function buatButir(jenis, judul) {
        var kotak = elemen('div', 'pointer-events-auto rounded-xl border border-gray-200 bg-white p-3 text-sm shadow-angkat');
        kotak.setAttribute('data-proses-butir', jenis);

        var atas = elemen('div', 'flex items-start gap-3');
        var lingkar = elemen('span', 'inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-700');
        var tengah = elemen('div', 'min-w-0 flex-1');
        var barisJudul = elemen('div', 'flex items-baseline gap-2');
        var judulEl = elemen('p', 'min-w-0 flex-1 truncate font-semibold text-gray-900', judul);
        var persenEl = elemen('span', 'shrink-0 text-xs font-semibold tabular-nums text-gray-700');
        persenEl.setAttribute('aria-hidden', 'true');
        var statusEl = elemen('p', 'mt-0.5 text-gray-700');
        statusEl.setAttribute('role', 'status');
        statusEl.setAttribute('aria-live', 'polite');
        statusEl.setAttribute('data-proses-status', '');
        var rincianEl = elemen('p', 'text-xs text-gray-500 tabular-nums');
        var tutup = elemen('button', 'inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-3 focus-visible:ring-primary-300');
        tutup.type = 'button';
        tutup.setAttribute('aria-label', 'Tutup');
        tutup.hidden = true;
        var ikonTutup = ikonSvg('x', 'size-4');
        if (ikonTutup) {
            tutup.appendChild(ikonTutup);
        } else {
            tutup.textContent = '×';
        }

        var batang = elemen('div', 'mt-2 h-2 overflow-hidden rounded-full bg-gray-200');
        batang.setAttribute('role', 'progressbar');
        batang.setAttribute('aria-valuemin', '0');
        batang.setAttribute('aria-valuemax', '100');
        batang.setAttribute('aria-label', (jenis === 'unggah' ? 'Kemajuan unggah ' : 'Kemajuan unduh ') + judul);
        var isi = elemen('div', 'h-full w-0 rounded-full bg-primary-600 transition-[width] duration-200 ease-out motion-reduce:transition-none');
        isi.setAttribute('data-proses-isi', '');
        batang.appendChild(isi);

        var aksi = elemen('div', 'mt-2 flex flex-wrap justify-end gap-2');
        aksi.hidden = true;

        barisJudul.appendChild(judulEl);
        barisJudul.appendChild(persenEl);
        tengah.appendChild(barisJudul);
        tengah.appendChild(statusEl);
        tengah.appendChild(rincianEl);
        atas.appendChild(lingkar);
        atas.appendChild(tengah);
        atas.appendChild(tutup);
        kotak.appendChild(atas);
        kotak.appendChild(batang);
        kotak.appendChild(aksi);
        wadah().appendChild(kotak);

        var pewaktu = null;
        var saatTutup = null;

        function pasangIkon(nama, warna) {
            lingkar.className = 'inline-flex size-8 shrink-0 items-center justify-center rounded-full ' + warna;
            lingkar.textContent = '';
            var svg = ikonSvg(nama, 'size-4');
            if (svg) {
                lingkar.appendChild(svg);
            }
        }

        function tulisStatus(teks) {
            if (statusEl.textContent !== teks) {
                statusEl.textContent = teks;
            }
        }

        var butir = {
            elemen: kotak,
            judul: function (teks) {
                judulEl.textContent = teks;
                judulEl.title = teks;
                batang.setAttribute('aria-label', (jenis === 'unggah' ? 'Kemajuan unggah ' : 'Kemajuan unduh ') + teks);
            },
            persen: function (nilai, status, rincian) {
                nilai = Math.max(0, Math.min(100, Math.round(nilai)));
                isi.removeAttribute('data-tak-tentu');
                isi.style.width = nilai + '%';
                batang.setAttribute('aria-valuenow', String(nilai));
                batang.removeAttribute('aria-valuetext');
                persenEl.textContent = nilai + '%';
                tulisStatus(status);
                rincianEl.textContent = rincian || '';
            },
            takTentu: function (status, rincian) {
                isi.setAttribute('data-tak-tentu', '');
                batang.removeAttribute('aria-valuenow');
                batang.setAttribute('aria-valuetext', status);
                persenEl.textContent = '';
                tulisStatus(status);
                rincianEl.textContent = rincian || '';
            },
            tombol: function (daftar) {
                aksi.textContent = '';
                (daftar || []).forEach(function (t) {
                    var el;
                    if (t.href) {
                        el = elemen('a', t.utama ? KELAS_TOMBOL_UTAMA : KELAS_TOMBOL_KEDUA, t.teks);
                        el.href = t.href;
                    } else {
                        el = elemen('button', t.utama ? KELAS_TOMBOL_UTAMA : KELAS_TOMBOL_KEDUA, t.teks);
                        el.type = 'button';
                        el.addEventListener('click', t.aksi);
                    }
                    el.setAttribute('data-proses-tombol', t.kunci || '');
                    aksi.appendChild(el);
                });
                aksi.hidden = aksi.childNodes.length === 0;
            },
            mulai: function () {
                window.clearTimeout(pewaktu);
                kotak.className = 'pointer-events-auto rounded-xl border border-gray-200 bg-white p-3 text-sm shadow-angkat';
                kotak.removeAttribute('data-hasil');
                pasangIkon(jenis === 'unggah' ? 'upload' : 'download', 'bg-primary-50 text-primary-700');
                batang.hidden = false;
                tutup.hidden = true;
            },
            berhasil: function (status, rincian, tetap) {
                butir.persen(100, status, rincian);
                kotak.setAttribute('data-hasil', 'berhasil');
                pasangIkon('circle-check', 'bg-green-50 text-green-700');
                butir.tombol([]);
                tutup.hidden = false;
                if (!tetap) {
                    pewaktu = window.setTimeout(butir.hapus, LAMA_TAMPIL);
                }
            },
            gagal: function (status, tombol) {
                kotak.className = 'pointer-events-auto rounded-xl border border-red-200 bg-red-50 p-3 text-sm shadow-angkat';
                kotak.setAttribute('data-hasil', 'gagal');
                pasangIkon('circle-alert', 'bg-red-100 text-red-700');
                batang.hidden = true;
                persenEl.textContent = '';
                rincianEl.textContent = '';
                tulisStatus(status);
                butir.tombol(tombol);
                tutup.hidden = false;
            },
            batal: function (status) {
                kotak.setAttribute('data-hasil', 'batal');
                batang.hidden = true;
                persenEl.textContent = '';
                rincianEl.textContent = '';
                tulisStatus(status);
                butir.tombol([]);
                tutup.hidden = false;
                pewaktu = window.setTimeout(butir.hapus, LAMA_TAMPIL);
            },
            /** Fungsi yang dipanggil saat kotak ditutup (tombol Tutup atau hilang sendiri). */
            saatTutup: function (fn) {
                saatTutup = fn;
            },
            hapus: function () {
                window.clearTimeout(pewaktu);
                if (kotak.parentNode) {
                    kotak.parentNode.removeChild(kotak);
                }
                if (saatTutup) {
                    var fn = saatTutup;
                    saatTutup = null;
                    fn();
                }
            }
        };

        tutup.addEventListener('click', butir.hapus);
        butir.judul(judul);
        butir.mulai();
        return butir;
    }

    // ---------- Kiriman XHR ----------

    function galat(jenis, sampai, status) {
        var g = new Error(jenis);
        g.jenis = jenis;
        g.sampai = sampai;
        g.status = status || 0;
        return g;
    }

    /**
     * Kirim `data` (FormData) ke `alamat` dengan XHR. Tanpa kotak.
     *
     * opsi.kepala: kepala tambahan; opsi.kemajuan(bagian 0–1 atau null,
     * terkirim, total); opsi.terkirim(): badan kiriman sudah sampai penuh;
     * opsi.kotak: judul kotak kemajuan (persen dan Batal) yang hilang lagi
     * setelah server menjawab; pesan hasil diurus pemanggil.
     * Hasil: {status, jenis, teks, json, alamatJawaban}. Gagal: Error dengan
     * `jenis` (`jaringan` atau `batal`) dan `sampai` (badan sudah terkirim).
     * `.batal()` di Promise membatalkan kiriman.
     */
    function xhr(alamat, data, opsi) {
        opsi = opsi || {};
        var permintaan = new XMLHttpRequest();
        var sampai = false;
        var butir = opsi.kotak ? buatButir('unggah', opsi.kotak) : null;
        var kemajuan = opsi.kemajuan;
        var terkirim = opsi.terkirim;

        if (butir) {
            butir.persen(0, 'Mengunggah…');
            butir.tombol([{ teks: 'Batal', kunci: 'batal', aksi: function () { permintaan.abort(); } }]);
            kemajuan = function (bagian, jumlah, total) {
                if (bagian === null) {
                    butir.takTentu('Mengunggah…', teksUkuran(jumlah));
                } else {
                    butir.persen(Math.min(99, bagian * 100), 'Mengunggah…', teksUkuran(jumlah) + ' dari ' + teksUkuran(total));
                }
                if (opsi.kemajuan) {
                    opsi.kemajuan(bagian, jumlah, total);
                }
            };
            terkirim = function () {
                butir.takTentu('Menunggu jawaban server…');
                if (opsi.terkirim) {
                    opsi.terkirim();
                }
            };
        }

        var janji = new Promise(function (selesai, gagal) {
            permintaan.open(opsi.metode || 'POST', alamat, true);
            // Sama dengan navigasi biasa, tanpa `application/json`: pengendali yang
            // menjawab JSON untuk `fetch` (bukti bayar, CSRF) tetap mengalihkan.
            var kepala = { Accept: 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8' };
            kepala[KEPALA] = '1';
            Object.keys(opsi.kepala || {}).forEach(function (k) {
                kepala[k] = opsi.kepala[k];
            });
            Object.keys(kepala).forEach(function (k) {
                permintaan.setRequestHeader(k, kepala[k]);
            });
            permintaan.upload.addEventListener('progress', function (e) {
                if (kemajuan) {
                    kemajuan(e.lengthComputable && e.total > 0 ? e.loaded / e.total : null, e.loaded, e.total);
                }
            });
            permintaan.upload.addEventListener('load', function () {
                sampai = true;
                if (terkirim) {
                    terkirim();
                }
            });
            var tutupKotak = function () {
                if (butir) {
                    butir.hapus();
                }
            };
            permintaan.addEventListener('load', function () {
                tutupKotak();
                var jenis = (permintaan.getResponseHeader('Content-Type') || '').toLowerCase();
                var json = null;
                if (jenis.indexOf('application/json') !== -1) {
                    try {
                        json = JSON.parse(permintaan.responseText);
                    } catch (e) {
                        json = null;
                    }
                }
                selesai({
                    status: permintaan.status,
                    jenis: jenis,
                    teks: permintaan.responseText,
                    json: json,
                    alamatJawaban: permintaan.responseURL || alamat
                });
            });
            permintaan.addEventListener('error', function () {
                tutupKotak();
                gagal(galat('jaringan', sampai));
            });
            permintaan.addEventListener('abort', function () {
                tutupKotak();
                gagal(galat('batal', sampai));
            });
            permintaan.send(data);
        });
        janji.batal = function () {
            permintaan.abort();
        };
        return janji;
    }

    // ---------- Buka halaman berikutnya ----------

    function buka(alamat) {
        var tujuan;
        try {
            tujuan = new URL(alamat, window.location.href);
        } catch (e) {
            window.location.reload();
            return;
        }
        if (tujuan.origin !== window.location.origin) {
            window.location.reload();
            return;
        }
        sibuk = 0;
        // Alamat yang sama (atau hanya beda #jangkar): `assign()` tidak memuat ulang.
        if (tujuan.pathname === window.location.pathname && tujuan.search === window.location.search) {
            window.history.replaceState(window.history.state, '', tujuan.href);
            window.location.reload();
            return;
        }
        window.location.assign(tujuan.href);
    }

    // Halaman HTML jawaban kiriman (isian salah ditampilkan ulang) menggantikan halaman ini.
    // Bilah debug CodeIgniter dan Kint (hanya lingkungan development) dibuang: skripnya
    // membungkus XMLHttpRequest sekali lagi dan nonce-nya tidak cocok dengan CSP halaman ini.
    function tulisHalaman(html) {
        sibuk = 0;
        html = String(html).replace(/<(script|style)\b[^>]*\b(id="debugbar_|class="kint-rich-)[^>]*>[\s\S]*?<\/\1>/g, '');
        document.open();
        document.write(html);
        document.close();
        window.scrollTo(0, 0);
    }

    // ---------- Unggah ----------

    var sibuk = 0;
    var formulirBerjalan = typeof window.WeakSet === 'function' ? new WeakSet() : null;

    var dukungPengirim = (function () {
        try {
            var f = document.createElement('form');
            var b = document.createElement('button');
            b.name = 'uji';
            b.value = '1';
            f.appendChild(b);
            return new FormData(f, b).has('uji');
        } catch (e) {
            return false;
        }
    }());

    function dataFormulir(formulir, pengirim) {
        if (pengirim && dukungPengirim) {
            try {
                return new FormData(formulir, pengirim);
            } catch (e) {
                // Pengirim bukan tombol kirim formulir ini: tanpa pengirim.
            }
        }
        var data = new FormData(formulir);
        if (pengirim && pengirim.name && !pengirim.disabled) {
            data.append(pengirim.name, pengirim.value);
        }
        return data;
    }

    function judulUnggah(data) {
        var nama = [];
        if (typeof data.forEach === 'function') {
            data.forEach(function (nilai) {
                if (nilai && typeof nilai === 'object' && typeof nilai.size === 'number' && nilai.size > 0) {
                    nama.push(nilai.name || 'berkas');
                }
            });
        }
        if (nama.length === 0) {
            return 'Mengirim formulir';
        }
        return nama.length === 1 ? nama[0] : nama[0] + ' dan ' + (nama.length - 1) + ' berkas lain';
    }

    function pesanStatus(status) {
        if (status === 413) {
            return 'Berkas terlalu besar untuk server. Perkecil dulu ukurannya, lalu coba lagi.';
        }
        if (status === 403 || status === 419) {
            return 'Halaman ini sudah terlalu lama terbuka. Muat ulang halaman, lalu ulangi.';
        }
        if (status === 429) {
            return 'Terlalu banyak kiriman dalam waktu singkat. Tunggu sebentar, lalu coba lagi.';
        }
        return 'Kiriman gagal diproses server (kode ' + status + '). Coba lagi.';
    }

    function pulihkanFormulir(formulir) {
        if (!formulir) {
            return;
        }
        if (formulirBerjalan) {
            formulirBerjalan.delete(formulir);
        }
        formulir.removeAttribute('aria-busy');
        if (window.Konfirmasi && typeof window.Konfirmasi.pulihkan === 'function') {
            window.Konfirmasi.pulihkan(formulir);
        }
    }

    /**
     * Kirim formulir di latar dengan kotak kemajuan.
     *
     * opsi.alamat: alamat kiriman (bawaan `formulir.action`); opsi.judul;
     * opsi.tujuan: alamat yang dibuka setelah berhasil, menggantikan alamat
     * pengalihan dari server.
     * Promise selesai saat server menerima kiriman (halaman berikutnya mulai
     * dibuka) dan gagal bila pengguna menekan Batal atau menutup pesan galat.
     */
    function kirim(formulir, data, opsi) {
        opsi = opsi || {};
        data = data || dataFormulir(formulir, null);
        var alamat = opsi.alamat || formulir.action;
        var judulBawaan = judulUnggah(data);
        var adaBerkas = judulBawaan !== 'Mengirim formulir';
        var butir = buatButir('unggah', opsi.judul || judulBawaan);

        if (formulir) {
            if (formulirBerjalan) {
                formulirBerjalan.add(formulir);
            }
            formulir.setAttribute('aria-busy', 'true');
        }

        return new Promise(function (selesai, gagal) {
            var diterima = false;

            butir.saatTutup(function () {
                if (!diterima) {
                    pulihkanFormulir(formulir);
                    gagal(galat('batal', false));
                }
            });

            function coba() {
                var bagianAwal = adaBerkas ? 'Mengunggah…' : 'Mengirim…';
                sibuk += 1;
                butir.mulai();
                butir.persen(0, bagianAwal);

                var jalan = xhr(alamat, data, {
                    kemajuan: function (bagian, terkirim, total) {
                        if (bagian === null) {
                            butir.takTentu(bagianAwal, teksUkuran(terkirim));
                        } else {
                            butir.persen(Math.min(99, bagian * 100), bagianAwal, teksUkuran(terkirim) + ' dari ' + teksUkuran(total));
                        }
                    },
                    terkirim: function () {
                        butir.takTentu('Menunggu jawaban server…');
                    }
                });

                butir.tombol([{ teks: 'Batal', kunci: 'batal', aksi: function () { jalan.batal(); } }]);

                jalan.then(function (hasil) {
                    sibuk = Math.max(0, sibuk - 1);
                    var alamatBaru = hasil.json && typeof hasil.json.alamat === 'string' ? hasil.json.alamat : null;

                    if (hasil.status >= 200 && hasil.status < 300 && alamatBaru !== null && samaAsal(alamatBaru)) {
                        diterima = true;
                        butir.berhasil('Terkirim. Membuka halaman…', '', true);
                        selesai(hasil);
                        buka(opsi.tujuan || alamatBaru);
                        return;
                    }

                    if (hasil.status >= 200 && hasil.status < 300) {
                        diterima = true;
                        butir.berhasil('Terkirim. Membuka halaman…', '', true);
                        selesai(hasil);
                        if (opsi.tujuan) {
                            buka(opsi.tujuan);
                        } else if (hasil.jenis.indexOf('text/html') !== -1) {
                            tulisHalaman(hasil.teks);
                        } else {
                            window.location.reload();
                        }
                        return;
                    }

                    butir.gagal(pesanStatus(hasil.status), [
                        { teks: 'Coba lagi', kunci: 'coba-lagi', utama: true, aksi: coba }
                    ]);
                }, function (g) {
                    sibuk = Math.max(0, sibuk - 1);
                    if (g.jenis === 'batal') {
                        butir.batal(g.sampai
                            ? 'Dibatalkan. Berkas sudah terkirim penuh, jadi mungkin tetap tersimpan. Muat ulang halaman untuk memeriksa.'
                            : 'Unggahan dibatalkan.');
                        return;
                    }
                    if (g.sampai) {
                        butir.gagal('Sambungan terputus setelah berkas terkirim. Muat ulang halaman untuk memeriksa apakah sudah tersimpan.', [
                            { teks: 'Muat ulang', kunci: 'muat-ulang', utama: true, aksi: function () { window.location.reload(); } }
                        ]);
                        return;
                    }
                    butir.gagal('Sambungan terputus sebelum berkas terkirim. Periksa internet, lalu coba lagi.', [
                        { teks: 'Coba lagi', kunci: 'coba-lagi', utama: true, aksi: coba }
                    ]);
                });
            }

            coba();
        });
    }

    window.addEventListener('submit', function (e) {
        var formulir = e.target;
        if (e.defaultPrevented || !(formulir instanceof HTMLFormElement)) {
            return;
        }
        var pengirim = e.submitter && e.submitter.form === formulir ? e.submitter : null;
        if (formulir.closest('[data-tanpa-proses]') || (pengirim && pengirim.hasAttribute('data-tanpa-proses'))) {
            return;
        }

        var metode = ((pengirim && pengirim.getAttribute('formmethod')) || formulir.getAttribute('method') || 'get').toLowerCase();
        var enctype = ((pengirim && pengirim.getAttribute('formenctype')) || formulir.getAttribute('enctype') || '').toLowerCase();
        var sasaran = (pengirim && pengirim.getAttribute('formtarget')) || formulir.getAttribute('target') || '';
        var aksi = pengirim && pengirim.hasAttribute('formaction') ? pengirim.formAction : formulir.action;

        if ((sasaran !== '' && sasaran !== '_self') || !samaAsal(aksi)) {
            return;
        }

        if (metode === 'post' && enctype === 'multipart/form-data') {
            e.preventDefault();
            // Kiriman kedua selagi yang pertama berjalan diabaikan.
            if (formulirBerjalan && formulirBerjalan.has(formulir)) {
                return;
            }
            // Isian dibaca sekarang, selagi tombol pengirim masih aktif.
            kirim(formulir, dataFormulir(formulir, pengirim), { alamat: aksi }).catch(function () {
                // Dibatalkan atau ditutup pengguna; kotak sudah menjelaskan.
            });
            return;
        }

        if (metode === 'get') {
            var alamat = new URL(aksi, window.location.href);
            if (!UNDUHAN.test(alamat.pathname)) {
                return;
            }
            e.preventDefault();
            alamat.search = '';
            dataFormulir(formulir, pengirim).forEach(function (nilai, nama) {
                if (typeof nilai === 'string') {
                    alamat.searchParams.append(nama, nilai);
                }
            });
            unduh(alamat.href);
        }
    });

    window.addEventListener('beforeunload', function (e) {
        if (sibuk > 0) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // ---------- Unduh ----------

    function simpanBlob(blob, nama) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = nama;
        a.hidden = true;
        a.setAttribute('data-tanpa-proses', '');
        a.setAttribute('data-tanpa-kemajuan', '');
        document.body.appendChild(a);
        a.click();
        a.parentNode.removeChild(a);
        window.setTimeout(function () {
            URL.revokeObjectURL(url);
        }, 60000);
    }

    // Berkas sangat besar: serahkan ke pengunduh peramban (permintaan baru).
    function serahkanKePeramban(alamat) {
        var a = document.createElement('a');
        a.href = alamat;
        a.setAttribute('download', '');
        a.hidden = true;
        a.setAttribute('data-tanpa-proses', '');
        a.setAttribute('data-tanpa-kemajuan', '');
        document.body.appendChild(a);
        a.click();
        a.parentNode.removeChild(a);
    }

    var SERAHKAN = 'serahkan';

    /**
     * Unduh `alamat` di latar dengan kotak kemajuan.
     * opsi.nama: nama berkas bila server tidak menyebutnya; opsi.judul.
     */
    function unduh(alamat, opsi) {
        opsi = opsi || {};
        var butir = buatButir('unduh', opsi.judul || judulDariAlamat(alamat));

        function coba() {
            var kendali = typeof window.AbortController === 'function' ? new window.AbortController() : null;
            var dibatalkan = false;
            var kepala = {};
            kepala[KEPALA] = '1';

            butir.mulai();
            butir.takTentu('Menyiapkan berkas…');
            butir.tombol(kendali ? [{ teks: 'Batal', kunci: 'batal', aksi: function () { dibatalkan = true; kendali.abort(); } }] : []);

            fetch(alamat, {
                credentials: 'same-origin',
                headers: kepala,
                signal: kendali ? kendali.signal : undefined
            }).then(function (jawaban) {
                var jenis = (jawaban.headers.get('Content-Type') || '').toLowerCase();
                var disposisi = jawaban.headers.get('Content-Disposition') || '';
                var lampiran = /attachment/i.test(disposisi);

                if (jenis.indexOf('application/json') !== -1 && !lampiran) {
                    return jawaban.json().then(function (isi) {
                        if (isi && typeof isi.alamat === 'string' && samaAsal(isi.alamat)) {
                            if (HALAMAN_MASUK.test(new URL(isi.alamat, window.location.href).pathname)) {
                                var g = new Error('sesi');
                                g.alamat = isi.alamat;
                                throw g;
                            }
                            // Server mengalihkan dengan pesan (mis. belum ada data): buka halamannya.
                            butir.hapus();
                            buka(isi.alamat);
                            return;
                        }
                        throw galat('server', true, jawaban.status);
                    }, function () {
                        throw galat('server', true, jawaban.status);
                    });
                }

                if (!jawaban.ok) {
                    throw galat('server', true, jawaban.status);
                }

                if (jenis.indexOf('text/html') !== -1 && !lampiran) {
                    // Halaman biasa, bukan berkas: buka seperti tautan biasa.
                    butir.hapus();
                    window.location.assign(alamat);
                    return;
                }

                var total = parseInt(jawaban.headers.get('Content-Length') || '', 10);
                if (!(total > 0) || jawaban.headers.get('Content-Encoding')) {
                    total = 0;
                }
                if (total > BATAS_MEMORI) {
                    throw galat(SERAHKAN, false);
                }

                var nama = namaDariDisposisi(disposisi) || bersihkanNama(opsi.nama) || ('unduhan' + akhiranJenis(jenis.split(';')[0].trim()));
                var jenisBlob = jenis.split(';')[0].trim() || 'application/octet-stream';
                butir.judul(nama);

                var selesaiSimpan = function (blob) {
                    simpanBlob(blob, nama);
                    butir.berhasil('Tersimpan.', teksUkuran(blob.size));
                };

                if (!jawaban.body || typeof jawaban.body.getReader !== 'function') {
                    butir.takTentu('Mengunduh…');
                    return jawaban.blob().then(selesaiSimpan);
                }

                var pembaca = jawaban.body.getReader();
                var potongan = [];
                var diterima = 0;

                var perbarui = function () {
                    if (total > 0 && diterima <= total) {
                        butir.persen(diterima * 100 / total, 'Mengunduh…', teksUkuran(diterima) + ' dari ' + teksUkuran(total));
                    } else {
                        butir.takTentu('Mengunduh…', teksUkuran(diterima));
                    }
                };

                var baca = function () {
                    return pembaca.read().then(function (bagian) {
                        if (bagian.done) {
                            return null;
                        }
                        potongan.push(bagian.value);
                        diterima += bagian.value.length;
                        if (diterima > BATAS_MEMORI) {
                            throw galat(SERAHKAN, false);
                        }
                        perbarui();
                        return baca();
                    });
                };

                perbarui();
                return baca().then(function () {
                    selesaiSimpan(new Blob(potongan, { type: jenisBlob }));
                });
            }).catch(function (g) {
                if (g && g.jenis === SERAHKAN) {
                    if (kendali) {
                        kendali.abort();
                    }
                    butir.berhasil('Berkas besar, diunduh langsung oleh peramban.', '');
                    serahkanKePeramban(alamat);
                    return;
                }
                if (dibatalkan) {
                    butir.batal('Unduhan dibatalkan.');
                    return;
                }
                if (g && g.message === 'sesi') {
                    butir.gagal('Sesi Anda habis, silakan masuk lagi.', [
                        { teks: 'Masuk lagi', kunci: 'masuk', utama: true, href: g.alamat }
                    ]);
                    return;
                }
                if (g && g.jenis === 'server') {
                    var pesan = 'Berkas gagal dibuat. Coba lagi.';
                    if (g.status === 404) {
                        pesan = 'Berkas tidak ditemukan. Muat ulang halaman, lalu coba lagi.';
                    } else if (g.status === 429) {
                        pesan = 'Terlalu banyak unduhan dalam waktu singkat. Tunggu sebentar, lalu coba lagi.';
                    }
                    butir.gagal(pesan, [
                        { teks: 'Coba lagi', kunci: 'coba-lagi', utama: true, aksi: coba }
                    ]);
                    return;
                }
                butir.gagal('Sambungan terputus. Periksa internet, lalu coba lagi.', [
                    { teks: 'Coba lagi', kunci: 'coba-lagi', utama: true, aksi: coba }
                ]);
            });
        }

        coba();
    }

    function adalahUnduhan(tautan) {
        return tautan.hasAttribute('download') || UNDUHAN.test(tautan.pathname);
    }

    window.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) {
            return;
        }
        var tautan = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!tautan || !(tautan instanceof HTMLAnchorElement) || tautan.closest('[data-tanpa-proses]')) {
            return;
        }
        if (tautan.origin !== window.location.origin || !/^https?:$/.test(tautan.protocol) || !adalahUnduhan(tautan)) {
            return;
        }
        // Tab baru untuk melihat (Cetak bukti, Lihat): biarkan peramban.
        if (tautan.target && tautan.target !== '_self' && !tautan.hasAttribute('download')) {
            return;
        }
        e.preventDefault();
        unduh(tautan.href, { nama: tautan.getAttribute('download') || '' });
    });

    window.ProsesBerkas = {
        kirim: kirim,
        xhr: xhr,
        unduh: unduh,
        /** Benar bila tautan ini akan diunduh di latar saat diklik. */
        adalahUnduhan: adalahUnduhan
    };
}());
