/*
 * Rekap kehadiran daftar ulang (F12-01, K195).
 *
 * - Bentuk kolom tambahan untuk `tabel-admin.js`: `statusDaftarUlang`
 *   (sudah/belum ambil BIB) dan `keadaanIkut` (Ikut, Tidak ikut, belum
 *   diverifikasi).
 * - Tautan unduh lain bertanda `data-ikut-saringan="#excel-…"` (PDF, daftar
 *   hadir) memakai saringan, pencarian, dan urutan yang sama dengan tautan
 *   Excel tabelnya, yang alamatnya diperbarui `tabel-admin.js`.
 * - Batal dari rekap (F13-06, K224 butir 1): bentuk `sekolahRekap`,
 *   `bibRekap` (per sekolah), `atletRekap`, `sekolahAtletRekap`, dan
 *   `verifikasiRekap` (per atlet). Kolom status berisi formulir batal dari
 *   kunci JSON `batal` (alamat rute `batal-bib`/`batal-ikut`, kalimat dialog
 *   `konfirmasi.js`), dengan token CSRF dari `data-csrf-nama`/`data-csrf-nilai`
 *   tabel dan `rekap` dari `data-rekap`. Saat dikirim, `kueri` diisi kueri
 *   alamat halaman (saringan, urut, halaman yang ditulis `tabel-admin.js`),
 *   jadi server mengembalikan admin ke rekap yang sama dengan jangkar baris
 *   (`#sekolah-<id>` / `#atlet-<id>`). Setelah data pertama tiba, baris itu
 *   disorot dan digulir ke tengah bila belum terlihat, lalu jangkarnya dihapus
 *   dari alamat.
 * - Sel nama (bertanda `data-sel-utuh`) diberi `data-tanpa-ringkas` setiap
 *   tabel digambar, supaya `panel-ringkas.js` tidak memotongnya dua baris.
 */
(function () {
    'use strict';

    if (!window.TabelAdmin) {
        return;
    }

    // Lencana panel netral bergaris abu-abu dengan titik warna (K305 butir 4, F15-38),
    // sama dengan `komponen('lencana')` di halaman admin.
    var LENCANA = {
        hijau: 'bg-green-600',
        kuning: 'bg-yellow-400',
        oranye: 'bg-oranye-500',
        merah: 'bg-red-600'
    };

    function lencana(teks, warna) {
        return '<span class="inline-flex items-center gap-1.5 rounded-md border border-gray-200 bg-white px-2 py-0.5 text-xs font-medium whitespace-nowrap text-gray-700" data-lencana="' + warna + '">'
            + '<span class="size-1.5 shrink-0 rounded-full ' + LENCANA[warna] + '" aria-hidden="true"></span>' + teks + '</span>';
    }

    window.TabelAdmin.bentuk.statusDaftarUlang = function (nilai) {
        return nilai === 'sudah' ? lencana('Sudah', 'hijau') : lencana('Belum', 'oranye');
    };

    window.TabelAdmin.bentuk.keadaanIkut = function (nilai) {
        if (nilai === 'ikut') {
            return lencana('Ikut', 'hijau');
        }

        return nilai === 'tidak' ? lencana('Tidak ikut', 'merah') : lencana('Belum diverifikasi', 'kuning');
    };

    // ---------- Batal dari rekap (F13-06) ----------

    var E = window.TabelAdmin.escape;
    var tabel = document.getElementById('tabel-daftar-ulang');
    var templatIkon = document.querySelector('template[data-ikon-batal]');
    var ikonBatal = templatIkon ? templatIkon.innerHTML : '';
    // Ukuran ringkas (K324 butir 1, F16-08): 44 px di layar sentuh, 36 px mulai `lg` dengan tetikus;
    // padanan `KelasTombol::RINGKAS` bergaya tombol kedua panel.
    var KELAS_TOMBOL = 'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-sm font-semibold whitespace-nowrap text-gray-900 hover:bg-gray-50 hover:text-red-700 focus:outline-none focus:ring-4 focus:ring-gray-100 lg:pointer-fine:min-h-9';
    var KELAS_JANGKAR = 'scroll-mt-24 focus:outline-none';

    function tersembunyi(nama, nilai) {
        return '<input type="hidden" name="' + E(nama) + '" value="' + E(nilai) + '">';
    }

    /** Formulir batal satu baris; kosong bila tidak ada yang bisa dibatalkan. */
    function formulirBatal(batal, untuk) {
        if (!batal || !batal.alamat || !tabel) {
            return '';
        }

        return '<form action="' + E(batal.alamat) + '" method="post" class="mt-1.5" data-batal-rekap'
            + ' data-konfirmasi="' + E(batal.pesan) + '" data-konfirmasi-judul="' + E(batal.judul) + '" data-konfirmasi-tombol="' + E(batal.tombol) + '">'
            + tersembunyi(tabel.getAttribute('data-csrf-nama') || '', tabel.getAttribute('data-csrf-nilai') || '')
            + tersembunyi('rekap', tabel.getAttribute('data-rekap') || '')
            + tersembunyi('kueri', '')
            + (batal.atlet ? tersembunyi('atlet', batal.atlet) : '')
            + '<button type="submit" class="' + KELAS_TOMBOL + '">' + ikonBatal + '<span>' + E(batal.label)
            + '<span class="sr-only"> untuk ' + E(untuk) + '</span></span></button></form>';
    }

    function keterangan(teks) {
        return teks ? '<span class="mt-0.5 block text-xs text-gray-600">' + teks + '</span>' : '';
    }

    window.TabelAdmin.bentuk.sekolahRekap = function (nilai, baris) {
        var rincian = [baris.npsn ? 'NPSN ' + E(baris.npsn) : '', E(baris.kabupaten)].filter(Boolean).join(' · ');

        return '<span class="block min-w-44 font-semibold text-gray-900 ' + KELAS_JANGKAR + '" id="sekolah-' + Number(baris.pendaftaran_id) + '" tabindex="-1" data-sel-utuh>'
            + E(nilai) + '</span>' + keterangan(window.TabelAdmin.bentuk.tautan(baris.id_pendaftaran)) + keterangan(rincian);
    };

    window.TabelAdmin.bentuk.bibRekap = function (nilai, baris) {
        var html = window.TabelAdmin.bentuk.statusDaftarUlang(baris.status);

        if (baris.status === 'sudah') {
            html += keterangan('BIB diambil ' + E(nilai) + (baris.nama_pengambil ? ' oleh ' + E(baris.nama_pengambil) : ''));
        }

        return '<div class="min-w-64" data-sel-status>' + html + formulirBatal(baris.batal, baris.nama_sekolah) + '</div>';
    };

    window.TabelAdmin.bentuk.atletRekap = function (nilai, baris) {
        var rincian = [E(baris.kelompok_umur), E(baris.jenis_kelamin)].filter(Boolean).join(' · ');

        return '<span class="block min-w-36 font-semibold text-gray-900 ' + KELAS_JANGKAR + '" id="atlet-' + Number(baris.id) + '" tabindex="-1" data-sel-utuh>'
            + E(nilai) + '</span>' + keterangan(rincian);
    };

    window.TabelAdmin.bentuk.sekolahAtletRekap = function (nilai, baris) {
        return '<span class="block min-w-40 text-gray-900" data-sel-utuh>' + E(nilai) + '</span>'
            + keterangan(window.TabelAdmin.bentuk.tautan(baris.id_pendaftaran));
    };

    window.TabelAdmin.bentuk.verifikasiRekap = function (nilai, baris) {
        var html = window.TabelAdmin.bentuk.keadaanIkut(nilai);

        if (baris.ikut_pada) {
            html += keterangan(E(baris.ikut_pada) + (baris.ikut_oleh ? ' oleh ' + E(baris.ikut_oleh) : ''));
        }

        return '<div class="min-w-64" data-sel-status>' + html + formulirBatal(baris.batal, baris.nama) + '</div>';
    };

    // Kueri alamat terkini ikut dikirim (sebelum dialog konfirmasi.js, yang
    // mendengar di fase gelembung).
    document.addEventListener('submit', function (peristiwa) {
        var formulir = peristiwa.target;

        if (formulir instanceof HTMLFormElement && formulir.hasAttribute('data-batal-rekap') && formulir.elements.namedItem('kueri')) {
            formulir.elements.namedItem('kueri').value = window.location.search;
        }
    }, true);

    function sorotBaris(dt) {
        var jangkar = /^#((?:sekolah|atlet)-\d+)$/.exec(window.location.hash || '');
        var sasaran = jangkar ? document.getElementById(jangkar[1]) : null;

        if (jangkar && window.history && window.history.replaceState) {
            try {
                window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
            } catch (e) {
                // Alamat tetap berjangkar; tidak mengganggu.
            }
        }

        if (!sasaran || !tabel.contains(sasaran)) {
            return;
        }

        var baris = sasaran.closest('tr');
        // Yang digulir ke pandangan: sel status (tempat tombol batal tadi),
        // juga ke samping bila tabel lebih lebar dari layar (ponsel).
        var status = (baris && baris.querySelector('[data-sel-status]')) || sasaran;
        var gulir = tabel.parentElement;
        var kotak = status.getBoundingClientRect();
        var wadah = gulir.getBoundingClientRect();

        if (baris) {
            baris.classList.add('bg-primary-50');
        }

        // Ke samping di dalam kotak tabel saja; halaman tidak ikut bergeser.
        if (kotak.right > wadah.right) {
            gulir.scrollLeft += Math.min(kotak.right - wadah.right + 16, kotak.left - wadah.left);
        } else if (kotak.left < wadah.left) {
            gulir.scrollLeft -= wadah.left - kotak.left + 16;
        }

        // Ke bawah hanya bila barisnya belum terlihat, supaya pesan di atas
        // tetap tampak bila baris itu dekat.
        kotak = status.getBoundingClientRect();

        if (kotak.top < 64 || kotak.bottom > window.innerHeight) {
            status.scrollIntoView({ block: 'center' });
        }

        sasaran.focus({ preventScroll: true });
        dt.one('draw.dt', function () {
            if (baris) {
                baris.classList.remove('bg-primary-50');
            }
        });
    }

    function pasangTabel() {
        var dt = tabel ? window.TabelAdmin.tabel('#tabel-daftar-ulang') : null;
        var pertama = true;

        if (!dt) {
            return;
        }

        dt.on('draw.dt', function () {
            tabel.querySelectorAll('[data-sel-utuh]').forEach(function (sel) {
                var td = sel.closest('td');

                if (td) {
                    td.setAttribute('data-tanpa-ringkas', '');
                }
            });

            if (!pertama) {
                return;
            }

            // Setelah batal, baris bisa keluar dari saringan sehingga halaman
            // terakhir kosong: pindah ke halaman terakhir yang masih berisi.
            var info = dt.page.info();

            if (info.recordsDisplay > 0 && info.start >= info.recordsDisplay) {
                dt.page('last').draw('page');
                return;
            }

            pertama = false;
            sorotBaris(dt);
        });
    }

    // tabel-admin.js membuat tabel pada DOMContentLoaded (pendengarnya
    // terpasang lebih dulu), jadi objek tabelnya sudah ada di sini.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasangTabel);
    } else {
        pasangTabel();
    }

    document.querySelectorAll('a[data-ikut-saringan]').forEach(function (tautan) {
        var dasar = tautan.getAttribute('href').split('?')[0];

        function perbarui() {
            var sumber = document.querySelector(tautan.getAttribute('data-ikut-saringan'));
            var kueri = sumber ? (sumber.getAttribute('href') || '').split('?')[1] : '';

            tautan.setAttribute('href', dasar + (kueri ? '?' + kueri : ''));
        }

        ['pointerdown', 'focus', 'click'].forEach(function (peristiwa) {
            tautan.addEventListener(peristiwa, perbarui);
        });
    });
}());
