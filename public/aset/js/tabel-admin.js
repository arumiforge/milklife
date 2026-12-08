/*
 * Tabel data panel admin (Tahap 6, F6-01).
 *
 * Membuat DataTables 2 dari atribut data-* pada <table data-tabel-admin>.
 * Data diambil dari alamat JSON (App\Libraries\Panel\TabelSisiServer):
 * halaman, pencarian, saringan, dan urutan dikerjakan server.
 * Dimuat oleh tata_letak/admin_tw.php bila halaman mengisi bagian `tabel`.
 *
 * Atribut pada <table>:
 *   data-tabel-admin             penanda (wajib)
 *   data-alamat="…/data"         alamat JSON (wajib)
 *   data-saringan="#id-form"     formulir saringan (pilihan); isinya ikut dikirim
 *                                dengan nama yang sama, dan tabel dimuat ulang
 *                                setiap isian berubah
 *   data-excel="#id-tautan"      tautan unduh Excel (pilihan); alamatnya diberi
 *                                saringan, pencarian, dan urutan yang sedang aktif
 *   data-pdf="#id-tautan"        tautan unduh PDF (pilihan, F12-08); diperlakukan
 *                                sama dengan data-excel
 *   (F12-08) Saringan, pencarian, urutan, halaman, dan jumlah baris ikut
 *   ditulis di alamat halaman (`?status=lunas&cari=budi&urut=nama&arah=desc&halaman=2`),
 *   jadi tetap sama setelah kembali dari rincian atau memuat ulang halaman.
 *   data-kosong="…"              pesan bila belum ada data sama sekali
 *   data-kosong-saring="…"       pesan bila tidak ada yang cocok dengan saringan
 *   data-urut="2" data-arah="desc"   urutan awal (nomor kolom, mulai 0; bawaan: tanpa urutan, server memakai urutan bawaannya)
 *   data-panjang="25"            baris per halaman (bawaan 25)
 *   data-kosong-gambar="…"       alamat ilustrasi keadaan kosong G9-04 (pilihan,
 *                                tampilan baru); server mengisinya hanya bila
 *                                berkasnya ada (K41)
 *
 * Atribut pada setiap <th> di <thead>:
 *   data-kolom="nama_sekolah"    kunci data di JSON (wajib, kecuali bentuk nomor)
 *   data-bentuk="rupiah"         cara menampilkan (pilihan): teks (bawaan), angka,
 *                                rupiah, tanggal, status, tautan, html, atau nama
 *                                yang didaftarkan halaman di TabelAdmin.bentuk
 *   data-urut="tidak"            kolom tidak bisa diurutkan
 *   class="text-end"             ikut dipakai untuk sel isinya
 *
 * Bentuk bawaan:
 *   teks    teks biasa (selalu di-escape)
 *   angka   1.234
 *   rupiah  Rp 1.234.000
 *   tanggal 12 Nov 2026 dari 2026-11-12 atau 2026-11-12 08:30:00
 *   status  lencana Lunas (hijau) atau Menunggu (kuning) dari lunas/menunggu;
 *           merah "Semua atlet ditolak" bila baris.ditolak_semua (K117)
 *   tautan  nilai {alamat, teks} menjadi <a>; teks di-escape
 *   html    disisipkan apa adanya; hanya untuk HTML yang sudah di-escape server
 *   nomor   nomor urut baris (1, 2, …) yang berlanjut antarhalaman; tanpa
 *           data-kolom, tidak bisa diurutkan
 *
 * Halaman bisa menambah bentuk sendiri sebelum DOMContentLoaded selesai:
 *   TabelAdmin.bentuk.aksi = function (nilai, baris) { return '…'; };
 * Tabel yang sudah dibuat: TabelAdmin.tabel('#id-tabel') (objek DataTable).
 *
 * Bila data gagal dimuat (sambungan putus, atau sesi admin berakhir sehingga
 * server mengirim halaman masuk alih-alih JSON), tabel menampilkan pesan
 * yang menyebut cara memperbaikinya.
 *
 * Selama data dimuat, bilah kemajuan di atas halaman menyala (kemajuan.js) dan
 * tabel diredupkan (`opacity-60`).
 *
 * Gaya (F9-14): DataTables dimuat tanpa gaya bawaannya; skrip ini memasang
 * kelas Tailwind sendiri (GAYA_TW di bawah) pada kotak cari, pilihan jumlah
 * baris, tabel, dan tombol halaman, juga lencana status dan pesan galat.
 * Kelasnya ditulis utuh di berkas ini supaya ikut dibangun ke `tw.css`. Panah
 * urutan kolom ditulis sebagai teks (↑ ↓ ↕) karena DataTables biasanya
 * menggambarnya dengan CSS bawaannya.
 *
 * Tabel sisi klien (F10-04, F12-08): <table data-tabel-klien> yang barisnya
 * sudah ditulis server (tabel kecil atau sedang: Pengaturan, rekap, usulan
 * nama sekolah, tolak atlet, …) diurus DataTables di peramban:
 *   - urut per kolom: klik (atau Enter pada panah) judul kolom; klik ketiga
 *     kembali ke urutan semula dari server. Judul mendapat `aria-sort`.
 *     Jenis isi kolom ditebak dari teks sel yang terlihat: tanggal Indonesia
 *     ("12 November 2026", "12 Nov 2026 pukul 09.15", juga 2026-11-12),
 *     angka Indonesia ("1.234", "Rp 150.000", "12,50"), waktu ("01'02\"34"
 *     gaya panitia K296, juga "1:02,34"), selain
 *     itu teks yang dibandingkan dengan aturan bahasa Indonesia
 *     (Intl.Collator 'id', sama dengan localeCompare('id'); angka di dalam
 *     teks diurutkan sebagai angka: "KU 8" sebelum "KU 10");
 *   - kotak cari, keterangan baris, dan tombol halaman tampil bila baris
 *     lebih dari 10; bawaan 25 baris per halaman, jadi tabel berhalaman di
 *     atas 25 baris (K324 butir 3) dan tombol halaman disembunyikan bila
 *     semua baris muat satu halaman; pilihan jumlah baris (10, 25, 50, 100,
 *     Semua) hanya bila baris lebih dari 25;
 *   - saringan pilihan per kolom bila judul kolomnya diberi
 *     `data-saring-kolom` dan baris lebih dari 10: kotak pilihan berisi
 *     semua isi berbeda kolom itu, sebaris dengan pilihan jumlah baris di
 *     kiri bilah atas; kotak cari di kanan (K324 butir 2).
 *   - kolom pendek (BIB, kode, status, tanggal, tombol) selebar isinya:
 *     beri judul dan selnya `w-px whitespace-nowrap` (K324 butir 1); pada
 *     tabel sisi server kelas itu di judul ikut dipasang ke selnya.
 * Tabel dengan baris yang tidak rata (colspan/rowspan di badan tabel) atau
 * kurang dari dua baris dibiarkan apa adanya.
 *
 * Atribut tabel sisi klien:
 *   <table data-tabel-klien>          penanda (wajib)
 *   data-panjang="25"                 baris per halaman (bawaan 25)
 *   data-tanpa-urut                   (pada <table>) tabel tidak bisa diurutkan
 *   <th data-tanpa-urut>              kolom ini tidak bisa diurutkan; kolom yang
 *                                     judulnya kosong, hanya untuk pembaca layar
 *                                     (misalnya "Tindakan"), atau berisi kotak
 *                                     centang juga tidak bisa diurutkan
 *   <th data-bentuk="nomor">          nomor urut baris, ditulis ulang setelah
 *                                     setiap urut/saring/pindah halaman; judul
 *                                     "No" dianggap sama
 *   <th data-jenis-urut="teks">       paksa jenis urut: teks, angka, tanggal
 *   <th data-saring-kolom>            beri saringan pilihan untuk kolom ini;
 *                                     nilai atribut (pilihan) menjadi labelnya,
 *                                     bawaan teks judul kolom
 *   <td data-order="1052">            nilai urut sel bila teksnya tidak cocok
 *                                     untuk diurutkan (misalnya prestasi)
 *   <td data-saring="Berlaku">        nilai saringan sel bila berbeda dari teksnya
 *   data-ingat-alamat                 (pada <table>, F15-34) saringan kolom, kotak
 *                                     cari, nomor halaman, dan jumlah baris ditulis
 *                                     ke alamat halaman (`history.replaceState`,
 *                                     `?ku=KU%2010&cari=lari&halaman=2&baris=50`)
 *                                     dan dipulihkan saat halaman dibuka lagi atau
 *                                     tombol Kembali ditekan. Nama kueri saringan
 *                                     dari `<th data-kunci-alamat="ku">`, bawaan
 *                                     `saring<nomor kolom>`. Hanya untuk satu tabel
 *                                     klien per halaman; tabel sisi server tetap
 *                                     memakai caranya sendiri (F12-08).
 * Contoh:
 *   <table data-tabel-klien><thead><tr>
 *     <th>No</th><th>Nama</th><th data-saring-kolom>Status</th>
 *     <th><span class="sr-only">Tindakan</span></th>
 *   </tr></thead><tbody>…</tbody></table>
 * Baris di halaman lain tetap ikut terkirim bila tabel ada di dalam <form>
 * (peristiwa `formdata`), dan `centang-semua.js` mencentang semua baris
 * lewat TabelAdmin.semuaBaris().
 *
 * Daftar berhalaman (F10-04): <ol|ul data-daftar-berhalaman> (misalnya
 * riwayat tindakan admin) menampilkan 25 butir per halaman (`data-panjang`)
 * dengan tombol Sebelumnya/Berikutnya; tidak memerlukan DataTables.
 *
 * Skeleton (F9-17): sampai data pertama tiba, badan tabel
 * berisi baris kerangka abu berdenyut (`.kerangka`) dengan teks pembaca layar
 * "Memuat data…"; pemuatan berikutnya (cari, saring, pindah halaman) cukup
 * meredupkan tabel. Bila belum ada data sama sekali, pesan kosong diberi
 * ilustrasi dari `data-kosong-gambar` bila ada.
 */
(function () {
    'use strict';

    // ---------- F10-04: daftar berhalaman (tanpa DataTables) ----------
    var KELAS_TOMBOL_DAFTAR = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-700 hover:bg-gray-100 disabled:pointer-events-none disabled:opacity-50 lg:pointer-fine:min-h-9';

    function buatDaftar(daftar) {
        if (daftar.getAttribute('data-daftar-siap') === 'ya') {
            return;
        }
        var butir = Array.prototype.filter.call(daftar.children, function (el) {
            return el.tagName === 'LI';
        });
        var panjang = parseInt(daftar.getAttribute('data-panjang'), 10) || 25;
        if (butir.length <= panjang) {
            return;
        }
        daftar.setAttribute('data-daftar-siap', 'ya');

        var halaman = 0;
        var jumlahHalaman = Math.ceil(butir.length / panjang);
        var nav = document.createElement('nav');
        nav.className = 'mt-3 flex flex-wrap items-center justify-between gap-3';
        nav.setAttribute('aria-label', 'Halaman daftar');
        nav.setAttribute('data-navigasi-daftar', '');
        nav.innerHTML = '<p class="text-sm text-gray-600" aria-live="polite" data-info-daftar></p>'
            + '<div class="flex items-center gap-1">'
            + '<button type="button" class="' + KELAS_TOMBOL_DAFTAR + '" data-daftar-sebelumnya>Sebelumnya</button>'
            + '<button type="button" class="' + KELAS_TOMBOL_DAFTAR + '" data-daftar-berikutnya>Berikutnya</button>'
            + '</div>';
        daftar.insertAdjacentElement('afterend', nav);

        var info = nav.querySelector('[data-info-daftar]');
        var sebelumnya = nav.querySelector('[data-daftar-sebelumnya]');
        var berikutnya = nav.querySelector('[data-daftar-berikutnya]');

        function tampilkan(ke, gulir) {
            halaman = Math.max(0, Math.min(jumlahHalaman - 1, ke));
            var awal = halaman * panjang;
            butir.forEach(function (li, i) {
                li.hidden = i < awal || i >= awal + panjang;
            });
            info.textContent = 'Butir ' + (awal + 1) + '–' + Math.min(awal + panjang, butir.length)
                + ' dari ' + butir.length + ' (halaman ' + (halaman + 1) + ' dari ' + jumlahHalaman + ')';
            sebelumnya.disabled = halaman === 0;
            berikutnya.disabled = halaman === jumlahHalaman - 1;
            if (gulir && daftar.scrollIntoView) {
                daftar.scrollIntoView({ block: 'nearest' });
            }
        }

        sebelumnya.addEventListener('click', function () { tampilkan(halaman - 1, true); });
        berikutnya.addEventListener('click', function () { tampilkan(halaman + 1, true); });
        tampilkan(0, false);
    }

    function mulaiDaftar() {
        document.querySelectorAll('[data-daftar-berhalaman]').forEach(buatDaftar);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulaiDaftar);
    } else {
        mulaiDaftar();
    }

    if (typeof window.DataTable !== 'function') {
        return;
    }


    // Kelas Tailwind untuk tampilan baru; padanan dataTables.bootstrap5.js.
    var GAYA_TW = {
        container: 'dt-container space-y-3',
        info: { container: 'dt-info text-sm text-gray-600' },
        layout: {
            row: 'dt-layout-row flex flex-wrap items-center justify-between gap-x-4 gap-y-2',
            cell: 'dt-layout-cell flex flex-wrap items-center gap-x-4 gap-y-2',
            tableRow: 'dt-layout-table',
            tableCell: 'relative block! w-full min-w-0 overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-lembut',
            // K324 butir 2 (F16-08): bilah atas satu baris selama muat; per halaman
            // dan saringan kolom di kiri, cari di kanan (penuh hanya di bawah `sm`).
            start: 'dt-layout-start min-w-0',
            end: 'dt-layout-end w-full sm:ms-auto sm:w-auto',
            full: 'dt-layout-full w-full'
        },
        length: {
            container: 'dt-length flex items-center gap-2 text-sm whitespace-nowrap text-gray-700',
            select: 'dt-input min-h-11 rounded-lg border border-gray-300 bg-white py-1.5 ps-3 pe-8 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 lg:min-h-9'
        },
        search: {
            container: 'dt-search flex w-full items-center gap-2 text-sm text-gray-700 sm:w-auto',
            input: 'dt-input min-h-11 w-full min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 sm:w-60 sm:flex-none lg:min-h-9'
        },
        table: 'dataTable w-full text-left text-sm text-gray-700',
        thead: { row: '', cell: 'border-b border-gray-200 bg-gray-50 px-3 py-2.5 text-xs font-bold uppercase tracking-wide whitespace-nowrap text-gray-600' },
        tbody: { row: 'border-b border-gray-100 last:border-b-0 hover:bg-gray-50', cell: 'px-3 py-2 align-top' },
        empty: { row: 'dt-empty px-4 py-8 text-center text-gray-500' },
        paging: {
            container: 'dt-paging',
            nav: 'flex flex-wrap items-center gap-1',
            button: 'dt-paging-button inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-700 hover:bg-gray-100 disabled:opacity-50 lg:pointer-fine:min-h-9 lg:pointer-fine:min-w-9',
            active: 'current border-primary-700! bg-primary-700! text-white!',
            disabled: 'disabled pointer-events-none opacity-50'
        }
    };

    // Lencana panel netral bergaris abu-abu dengan titik warna (K305 butir 4, F15-38),
    // sama dengan `komponen('lencana')` di halaman admin.
    var LENCANA_TW = {
        hijau: 'bg-green-600',
        kuning: 'bg-yellow-400',
        oranye: 'bg-oranye-500',
        merah: 'bg-red-600'
    };

    Object.keys(GAYA_TW).forEach(function (kunci) {
        var nilai = GAYA_TW[kunci];
        DataTable.ext.classes[kunci] = typeof nilai === 'string'
            ? nilai
            : Object.assign({}, DataTable.ext.classes[kunci] || {}, nilai);
    });

    // Lebar kotak kerangka per kolom, bergantian supaya tidak tampak seperti garis.
    var LEBAR_KERANGKA = ['w-3/4', 'w-1/2', 'w-2/3', 'w-5/6', 'w-2/5'];

    /** Baris kerangka (skeleton) selama data pertama dimuat; diganti DataTables saat data tiba. */
    function isiKerangka(tabel, jumlahKolom, jumlahBaris) {
        var tubuh = tabel.querySelector('tbody');
        if (!tubuh) {
            tubuh = document.createElement('tbody');
            tabel.appendChild(tubuh);
        }
        var html = '';
        for (var b = 0; b < jumlahBaris; b++) {
            html += '<tr class="border-b border-gray-100 last:border-b-0" data-baris-kerangka>';
            for (var k = 0; k < jumlahKolom; k++) {
                html += '<td class="px-3 py-3">' + (b === 0 && k === 0 ? '<span class="sr-only">Memuat data…</span>' : '')
                    + '<div class="kerangka h-4 ' + LEBAR_KERANGKA[(b + k) % LEBAR_KERANGKA.length] + '" aria-hidden="true"></div></td>';
            }
            html += '</tr>';
        }
        tubuh.innerHTML = html;
        tabel.setAttribute('aria-busy', 'true');
    }

    function lencana(teks, warna) {
        return '<span class="inline-flex items-center gap-1.5 rounded-md border border-gray-200 bg-white px-2 py-0.5 text-xs font-medium whitespace-nowrap text-gray-700" data-lencana="' + warna + '">'
            + '<span class="size-1.5 shrink-0 rounded-full ' + LENCANA_TW[warna] + '" aria-hidden="true"></span>' + teks + '</span>';
    }

    /** Panah urutan pada judul kolom (tampilan baru), dari aria-sort DataTables. */
    function tandaiUrutan(tabel) {
        tabel.querySelectorAll('thead th').forEach(function (th) {
            var panah = th.querySelector('.dt-column-order');
            if (!panah || !(th.classList.contains('dt-orderable-asc') || th.classList.contains('dt-orderable-desc'))) {
                return;
            }
            var arah = th.getAttribute('aria-sort');
            th.classList.add('cursor-pointer', 'select-none');
            panah.classList.add('ms-1', 'inline-block', 'w-3', 'text-gray-400');
            panah.textContent = arah === 'ascending' ? '↑' : (arah === 'descending' ? '↓' : '↕');
        });
    }

    var BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    var angkaId = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    function escape(teks) {
        return String(teks === null || teks === undefined ? '' : teks)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function kosong(nilai) {
        return nilai === null || nilai === undefined || nilai === '';
    }

    var bentuk = {
        teks: function (nilai) {
            return kosong(nilai) ? '' : escape(nilai);
        },
        angka: function (nilai) {
            return kosong(nilai) || isNaN(Number(nilai)) ? escape(nilai) : angkaId.format(Number(nilai));
        },
        rupiah: function (nilai) {
            return kosong(nilai) || isNaN(Number(nilai)) ? escape(nilai) : 'Rp ' + angkaId.format(Number(nilai));
        },
        tanggal: function (nilai) {
            var cocok = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(nilai || ''));
            if (!cocok) {
                return escape(nilai);
            }
            return Number(cocok[3]) + ' ' + BULAN[Number(cocok[2]) - 1] + ' ' + cocok[1];
        },
        status: function (nilai, baris) {
            // Pendaftaran yang semua atletnya ditolak panitia (K117).
            if (baris && baris.ditolak_semua) {
                return lencana('Semua atlet ditolak', 'merah');
            }
            if (nilai === 'lunas') {
                return lencana('Lunas', 'hijau');
            }
            if (nilai === 'menunggu') {
                return lencana('Menunggu', 'kuning');
            }
            return escape(nilai);
        },
        tautan: function (nilai) {
            if (!nilai || typeof nilai !== 'object' || !nilai.alamat) {
                return escape(nilai && nilai.teks);
            }
            return '<a' + ' class="font-semibold text-primary-700 hover:underline"' + ' href="' + escape(nilai.alamat) + '">' + escape(nilai.teks || nilai.alamat) + '</a>';
        },
        html: function (nilai) {
            return kosong(nilai) ? '' : String(nilai);
        }
    };

    // Teks DataTables dalam bahasa Indonesia, untuk orang non-teknis.
    var BAHASA = {
        processing: 'Memuat data…',
        search: 'Cari:',
        searchPlaceholder: 'Ketik untuk mencari',
        lengthMenu: 'Tampilkan _MENU_ baris',
        info: 'Baris _START_–_END_ dari _TOTAL_',
        infoEmpty: 'Tidak ada baris',
        infoFiltered: '(disaring dari _MAX_ baris)',
        infoThousands: '.',
        thousands: '.',
        decimal: ',',
        loadingRecords: 'Memuat data…',
        zeroRecords: 'Tidak ada data yang cocok. Coba kata pencarian lain.',
        emptyTable: 'Belum ada data.',
        paginate: {
            first: 'Pertama',
            previous: 'Sebelumnya',
            next: 'Berikutnya',
            last: 'Terakhir'
        },
        aria: {
            sortAscending: ': urutkan naik',
            sortDescending: ': urutkan turun',
            // Nama DataTables 2 (label tombol panah urut di judul kolom).
            orderable: ': tekan untuk mengurutkan',
            orderableReverse: ': tekan untuk membalik urutan',
            orderableRemove: ': tekan untuk kembali ke urutan semula',
            paginate: {
                first: 'Halaman pertama',
                previous: 'Halaman sebelumnya',
                next: 'Halaman berikutnya',
                last: 'Halaman terakhir',
                number: 'Halaman '
            }
        },
        entries: { _: 'baris', 1: 'baris' }
    };

    var PESAN_GALAT = 'Data gagal dimuat. Periksa sambungan internet, lalu muat ulang halaman. '
        + 'Bila Anda sudah lama tidak membuka panel, masuk lagi lebih dulu.';

    var daftarTabel = {};

    function pilih(pemilih) {
        return pemilih ? document.querySelector(pemilih) : null;
    }

    /** Isian formulir saringan yang terisi, sebagai pasangan nama → nilai. */
    function isiSaringan(formulir) {
        var hasil = {};
        if (!formulir) {
            return hasil;
        }
        new FormData(formulir).forEach(function (nilai, nama) {
            if (typeof nilai === 'string' && nilai.trim() !== '') {
                hasil[nama] = nilai.trim();
            }
        });
        return hasil;
    }

    /** Alamat tautan unduh (Excel, PDF) diberi saringan, pencarian, dan urutan aktif. */
    function perbaruiExcel(daftarTautan, formulir, dt, kolom) {
        daftarTautan.forEach(function (tautan) {
            perbaruiTautan(tautan, formulir, dt, kolom);
        });
    }

    /** Saringan, pencarian (`cari`), dan urutan (`urut`, `arah`) aktif sebagai kueri alamat. */
    function kueriAktif(formulir, dt, kolom) {
        var kueri = new URLSearchParams(isiSaringan(formulir));
        var cari = dt.search();
        if (cari) {
            kueri.set('cari', cari);
        }
        var urut = dt.order();
        if (urut.length && kolom[urut[0][0]] && kolom[urut[0][0]].data) {
            kueri.set('urut', kolom[urut[0][0]].data);
            kueri.set('arah', urut[0][1] === 'desc' ? 'desc' : 'asc');
        }
        return kueri;
    }

    function perbaruiTautan(tautan, formulir, dt, kolom) {
        var dasar = tautan.getAttribute('data-alamat-dasar');
        if (!dasar) {
            dasar = tautan.getAttribute('href').split('?')[0];
            tautan.setAttribute('data-alamat-dasar', dasar);
        }

        var teks = kueriAktif(formulir, dt, kolom).toString();
        tautan.setAttribute('href', dasar + (teks ? '?' + teks : ''));
    }

    /*
     * Keadaan tabel di alamat halaman (F12-08): saringan, `cari`, `urut`,
     * `arah`, `halaman` (mulai 1), dan `baris` (bila bukan bawaan) ditulis ke
     * alamat setiap kali tabel digambar ulang (history.replaceState, tanpa
     * menambah riwayat). Saat halaman dibuka lagi (misalnya kembali dari
     * rincian, atau tautan yang dibagikan), tabel mulai dari keadaan itu.
     * Hanya untuk halaman dengan satu tabel sisi server.
     */
    function keadaanDariAlamat(formulir, kolom, panjangBawaan) {
        var hasil = { cari: '', urut: null, mulai: 0, panjang: panjangBawaan };
        if (!window.URLSearchParams) {
            return hasil;
        }
        var kueri = new URLSearchParams(window.location.search);
        if (formulir) {
            kueri.forEach(function (nilai, nama) {
                var kotak = formulir.elements.namedItem(nama);
                if (!kotak || !kotak.tagName) {
                    return;
                }
                if (kotak.tagName === 'SELECT') {
                    // Hanya nilai yang ada di pilihan.
                    if (Array.prototype.some.call(kotak.options, function (o) { return o.value === nilai; })) {
                        kotak.value = nilai;
                    }
                } else if (kotak.tagName === 'INPUT' && /^(text|search|number|date)$/.test(kotak.type || 'text')) {
                    kotak.value = nilai;
                }
            });
        }
        hasil.cari = (kueri.get('cari') || '').slice(0, 100);
        var urut = kueri.get('urut');
        kolom.forEach(function (k, i) {
            if (urut && k.data === urut && k.orderable) {
                hasil.urut = [i, kueri.get('arah') === 'desc' ? 'desc' : 'asc'];
            }
        });
        var baris = parseInt(kueri.get('baris'), 10);
        if ([10, 25, 50, 100].indexOf(baris) !== -1) {
            hasil.panjang = baris;
        }
        var halaman = parseInt(kueri.get('halaman'), 10);
        if (halaman > 1 && halaman < 100000) {
            hasil.mulai = (halaman - 1) * hasil.panjang;
        }
        return hasil;
    }

    function tulisKeAlamat(formulir, dt, kolom, panjangBawaan) {
        if (!window.history || !window.history.replaceState || !window.URLSearchParams) {
            return;
        }
        var kueri = kueriAktif(formulir, dt, kolom);
        var info = dt.page.info();
        if (info.page > 0) {
            kueri.set('halaman', String(info.page + 1));
        }
        if (info.length !== panjangBawaan) {
            kueri.set('baris', String(info.length));
        }
        var teks = kueri.toString();
        var alamat = window.location.pathname + (teks ? '?' + teks : '') + window.location.hash;
        if (alamat !== window.location.pathname + window.location.search + window.location.hash) {
            try {
                window.history.replaceState(window.history.state, '', alamat);
            } catch (e) {
                // Peramban menolak (misalnya terlalu sering): alamat tidak diperbarui.
            }
        }
    }

    function buat(tabel) {
        var alamat = tabel.getAttribute('data-alamat');
        if (!alamat || tabel.getAttribute('data-tabel-siap') === 'ya') {
            return;
        }
        tabel.setAttribute('data-tabel-siap', 'ya');

        var formulir = pilih(tabel.getAttribute('data-saringan'));
        var tautanExcel = [pilih(tabel.getAttribute('data-excel')), pilih(tabel.getAttribute('data-pdf'))].filter(Boolean);
        var pesanKosong = tabel.getAttribute('data-kosong') || BAHASA.emptyTable;
        var pesanKosongSaring = tabel.getAttribute('data-kosong-saring')
            || 'Tidak ada data yang cocok dengan pencarian atau saringan. Ubah atau kosongkan saringan.';
        var panjang = parseInt(tabel.getAttribute('data-panjang'), 10) || 25;

        var kolom = [];
        tabel.querySelectorAll('thead th').forEach(function (th) {
            var namaBentuk = th.getAttribute('data-bentuk') || 'teks';
            var nomorUrut = namaBentuk === 'nomor';
            // Perataan dan lebar kolom (K324 butir 1): `w-px whitespace-nowrap` di
            // judul membuat kolom pendek selebar isinya; ikut dipasang di selnya.
            var kelas = (th.className || '').split(/\s+/).filter(function (k) {
                return /^(text-|min-w-|max-w-)/.test(k) || k === 'w-px' || k === 'whitespace-nowrap';
            }).join(' ');
            var satuKolom = {
                data: nomorUrut ? null : th.getAttribute('data-kolom'),
                orderable: !nomorUrut && th.getAttribute('data-urut') !== 'tidak',
                className: nomorUrut ? 'w-px whitespace-nowrap text-end text-gray-500' : kelas,
                render: function (nilai, jenis, baris, meta) {
                    if (nomorUrut) {
                        return jenis === 'display' ? String(meta.settings._iDisplayStart + meta.row + 1) : null;
                    }
                    var fungsi = bentuk[namaBentuk] || bentuk.teks;
                    if (jenis !== 'display') {
                        return nilai;
                    }
                    return fungsi(nilai, baris);
                }
            };
            kolom.push(satuKolom);
        });

        var urutAwal = [];
        if (tabel.hasAttribute('data-urut')) {
            urutAwal.push([parseInt(tabel.getAttribute('data-urut'), 10) || 0, tabel.getAttribute('data-arah') === 'desc' ? 'desc' : 'asc']);
        }

        // Keadaan dari alamat halaman hanya bila tabel ini satu-satunya tabel sisi server.
        var pakaiAlamat = document.querySelectorAll('table[data-tabel-admin]').length === 1;
        var awal = pakaiAlamat
            ? keadaanDariAlamat(formulir, kolom, panjang)
            : { cari: '', urut: null, mulai: 0, panjang: panjang };
        if (awal.urut) {
            urutAwal = [awal.urut];
        }

        var gambarKosong = tabel.getAttribute('data-kosong-gambar');
        var htmlKosong = gambarKosong
            ? '<span class="flex flex-col items-center gap-3 py-4"><img src="' + escape(gambarKosong) + '" alt="" class="h-24 w-auto" loading="lazy">'
                + '<span class="max-w-md text-base font-semibold text-gray-700">' + escape(pesanKosong) + '</span></span>'
            : pesanKosong;
        var bahasa = Object.assign({}, BAHASA, { emptyTable: htmlKosong, zeroRecords: pesanKosongSaring });
        var dt;
        var bilahMenyala = false;

        var kelasMemuat = 'opacity-60';

        function mulaiMemuat() {
            tabel.classList.add(kelasMemuat);
            if (!bilahMenyala && window.Kemajuan) {
                window.Kemajuan.mulai();
                bilahMenyala = true;
            }
        }

        function selesaiMemuat() {
            tabel.classList.remove(kelasMemuat);
            if (bilahMenyala && window.Kemajuan) {
                window.Kemajuan.selesai();
            }
            bilahMenyala = false;
        }

        DataTable.ext.errMode = 'none';

        dt = new DataTable(tabel, {
            serverSide: true,
            processing: false,
            searchDelay: 400,
            pageLength: awal.panjang,
            displayStart: awal.mulai,
            search: { search: awal.cari },
            lengthMenu: [10, 25, 50, 100],
            order: urutAwal,
            autoWidth: false,
            columns: kolom,
            language: bahasa,
            layout: {
                topStart: 'pageLength',
                topEnd: 'search',
                bottomStart: 'info',
                // Tanpa tombol Pertama/Terakhir supaya muat di ponsel.
                bottomEnd: { paging: { firstLast: false, buttons: 5 } }
            },
            ajax: {
                url: alamat,
                type: 'GET',
                data: function (d) {
                    // Dipanggil tepat sebelum setiap permintaan, termasuk yang pertama
                    // saat tabel dibuat (sebelum pendengar peristiwa sempat dipasang).
                    mulaiMemuat();
                    // Kirim nama kolom dan urutan saja; daftar kolom lengkap tidak dibutuhkan server.
                    var kirim = {
                        draw: d.draw,
                        start: d.start,
                        length: d.length,
                        'search[value]': d.search.value
                    };
                    d.order.forEach(function (o, i) {
                        kirim['order[' + i + '][column]'] = o.column;
                        kirim['order[' + i + '][dir]'] = o.dir;
                        kirim['columns[' + o.column + '][data]'] = d.columns[o.column].data;
                    });
                    return Object.assign(kirim, isiSaringan(formulir));
                }
            }
        });

        // DataTables sendiri memilih pesan kosong: emptyTable bila belum ada data
        // sama sekali (recordsTotal 0), zeroRecords bila saringan terlalu ketat.
        dt.on('xhr.dt', function () {
            selesaiMemuat();
            tabel.removeAttribute('aria-busy');
        });

        // DataTables 2 menamai peristiwa galatnya `dt-error`.
        dt.on('dt-error', function () {
            selesaiMemuat();
            tabel.removeAttribute('aria-busy');
            var tubuh = tabel.querySelector('tbody');
            if (tubuh) {
                tubuh.innerHTML = '<tr><td colspan="' + kolom.length + '" class="px-4 py-6 font-semibold text-red-700" data-tabel-galat>'
                    + escape(PESAN_GALAT) + '</td></tr>';
            }
        });

        dt.on('draw.dt', function () {
            perbaruiExcel(tautanExcel, formulir, dt, kolom);
            tandaiUrutan(tabel);
            if (pakaiAlamat) {
                tulisKeAlamat(formulir, dt, kolom, panjang);
            }
        });

        if (formulir) {
            var muatUlang = function () {
                dt.ajax.reload();
                perbaruiExcel(tautanExcel, formulir, dt, kolom);
            };
            formulir.addEventListener('change', muatUlang);
            formulir.addEventListener('submit', function (e) {
                e.preventDefault();
                muatUlang();
            });
            formulir.addEventListener('reset', function () {
                window.setTimeout(muatUlang, 0);
            });
        }

        perbaruiExcel(tautanExcel, formulir, dt, kolom);

        // Data pertama masih di jalan (ajax selalu tak serempak): ganti baris
        // "Memuat data…" DataTables dengan kerangka setinggi beberapa baris.
        isiKerangka(tabel, kolom.length, Math.min(panjang, 8));

        if (tabel.id) {
            daftarTabel['#' + tabel.id] = dt;
        }
    }

    // ---------- F10-04: tabel sisi klien ----------
    var daftarKlien = [];

    /** Nilai isian di baris yang sedang tidak tampil (halaman lain), untuk ikut dikirim. */
    function isianTersembunyi(dt, formulir) {
        var hasil = [];
        dt.rows().nodes().each(function (tr) {
            if (formulir.contains(tr)) {
                return;
            }
            tr.querySelectorAll('input, select, textarea').forEach(function (isian) {
                if (!isian.name || isian.disabled) {
                    return;
                }
                var jenis = (isian.type || '').toLowerCase();
                if (jenis === 'button' || jenis === 'submit' || jenis === 'reset' || jenis === 'file' || jenis === 'image') {
                    return;
                }
                if ((jenis === 'checkbox' || jenis === 'radio') && !isian.checked) {
                    return;
                }
                if (isian.tagName === 'SELECT' && isian.multiple) {
                    Array.prototype.forEach.call(isian.selectedOptions, function (o) {
                        hasil.push([isian.name, o.value]);
                    });
                    return;
                }
                hasil.push([isian.name, jenis === 'checkbox' || jenis === 'radio' ? (isian.value || 'on') : isian.value]);
            });
        });
        return hasil;
    }

    // ---------- F12-08: urut, cari, dan saring tabel sisi klien ----------
    var pembanding = typeof Intl !== 'undefined' && Intl.Collator
        ? new Intl.Collator('id', { numeric: true, sensitivity: 'base' })
        : { compare: function (a, b) { return String(a).localeCompare(String(b), 'id'); } };

    // Jenis urut sendiri: teks Indonesia, dan angka (juga tanggal sebagai angka).
    DataTable.ext.type.order['teks-id-asc'] = function (a, b) {
        return pembanding.compare(String(a), String(b));
    };
    DataTable.ext.type.order['teks-id-desc'] = function (a, b) {
        return pembanding.compare(String(b), String(a));
    };
    DataTable.ext.type.order['angka-id-pre'] = function (nilai) {
        var angka = parseFloat(nilai);
        return isNaN(angka) ? -Infinity : angka;
    };

    var BULAN_URUT = {
        jan: 0, feb: 1, mar: 2, apr: 3, mei: 4, may: 4, jun: 5, jul: 6, agu: 7, ags: 7, aug: 7,
        sep: 8, okt: 9, oct: 9, nov: 10, des: 11, dec: 11
    };

    /**
     * Teks isi sel, tanpa teks khusus pembaca layar, tombol (misalnya
     * "Selengkapnya" dari panel-ringkas.js), dan spasi berlebih.
     */
    function teksTerlihat(sel) {
        var salinan = sel.cloneNode(true);
        salinan.querySelectorAll('.sr-only, button, script, template').forEach(function (el) {
            el.parentNode.removeChild(el);
        });
        return (salinan.textContent || '').replace(/\s+/g, ' ').trim();
    }

    /** "12 November 2026", "Senin, 12 Nov 2026 pukul 09.15", "2026-11-12 08:30" → angka; selain itu null. */
    function tanggalDari(teks) {
        var iso = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/.exec(teks);
        if (iso) {
            return Date.UTC(+iso[1], +iso[2] - 1, +iso[3], +(iso[4] || 0), +(iso[5] || 0));
        }
        var id = /^(?:[A-Za-z]+,\s*)?(\d{1,2})\s+([A-Za-z]{3})[A-Za-z]*\s+(\d{4})(?:\s+(?:pukul\s+)?(\d{1,2})[.:](\d{2}))?/.exec(teks);
        if (!id || BULAN_URUT[id[2].toLowerCase()] === undefined) {
            return null;
        }
        return Date.UTC(+id[3], BULAN_URUT[id[2].toLowerCase()], +id[1], +(id[4] || 0), +(id[5] || 0));
    }

    /** "1.234", "Rp 150.000", "12,50", "-3", "01'02\"34", "1:02,34", "12 baris" → angka; selain itu null. */
    function angkaDari(teks) {
        var waktu = /^(\d+)[:'’′](\d{2})(?:[,"”″](\d+))?$/.exec(teks);
        if (waktu) {
            return Number(waktu[1]) * 60 + Number(waktu[2]) + (waktu[3] ? Number('0.' + waktu[3]) : 0);
        }
        var cocok = /^(-?)(?:Rp\s?)?(\d{1,3}(?:\.\d{3})+|\d+)(?:,(\d+))?(?:\s*(?:%|[A-Za-z]+))?$/.exec(teks);
        if (!cocok) {
            return null;
        }
        return Number(cocok[1] + cocok[2].replace(/\./g, '') + (cocok[3] ? '.' + cocok[3] : ''));
    }

    /** Jenis urut kolom dari isinya: teks, angka, atau tanggal. Isi tanpa angka ("–", "Belum diisi") tidak menentukan. */
    function jenisKolom(nilai, paksa) {
        if (paksa === 'teks' || paksa === 'angka' || paksa === 'tanggal') {
            return paksa;
        }
        var berangka = nilai.filter(function (t) {
            return /\d/.test(t);
        });
        if (!berangka.length) {
            return 'teks';
        }
        if (berangka.every(function (t) { return tanggalDari(t) !== null; })) {
            return 'tanggal';
        }
        if (berangka.every(function (t) { return angkaDari(t) !== null; })) {
            return 'angka';
        }
        return 'teks';
    }

    function kunciUrut(teks, jenis) {
        if (jenis === 'teks') {
            return teks;
        }
        var nilai = jenis === 'tanggal' ? tanggalDari(teks) : angkaDari(teks);
        return nilai === null ? '' : String(nilai);
    }

    /** Judul kolom tanpa teks yang terlihat (hanya pembaca layar) atau berisi isian tidak bisa diurutkan. */
    function kolomBisaDiurutkan(th) {
        return !th.hasAttribute('data-tanpa-urut')
            && !th.querySelector('input, select, button, textarea')
            && teksTerlihat(th) !== '';
    }

    function kolomNomor(th) {
        return th.getAttribute('data-bentuk') === 'nomor' || /^no\.?$/i.test(teksTerlihat(th));
    }

    /** Baris badan tabel rata: tanpa colspan/rowspan dan jumlah sel sama dengan jumlah judul. */
    function barisRata(baris, jumlahKolom) {
        return baris.every(function (tr) {
            if (tr.cells.length !== jumlahKolom) {
                return false;
            }
            for (var i = 0; i < tr.cells.length; i++) {
                if (tr.cells[i].colSpan > 1 || tr.cells[i].rowSpan > 1) {
                    return false;
                }
            }
            return true;
        });
    }

    var nomorPilihan = 0;
    // K324 butir 2 (F16-08): label di samping kotak pilihan, sebaris dengan
    // pilihan jumlah baris, supaya bilah atas tabel tetap satu baris.
    var KELAS_LABEL_SARING = 'shrink-0 text-sm font-semibold whitespace-nowrap text-gray-700';
    var KELAS_PILIHAN_SARING = 'block min-h-11 w-full min-w-0 rounded-lg border border-gray-300 bg-white py-1.5 ps-3 pe-8 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:w-auto sm:max-w-52 sm:text-sm lg:min-h-9';

    /** Kotak pilihan saringan per kolom (`data-saring-kolom`) di bilah atas tabel, kiri. */
    function buatSaringanKolom(saringan, nilaiSaring, padaPerubahan) {
        var wadah = document.createElement('div');
        wadah.className = 'flex w-full flex-wrap items-center gap-x-4 gap-y-2 sm:w-auto';
        wadah.setAttribute('role', 'group');
        wadah.setAttribute('aria-label', 'Saring tabel');
        wadah.setAttribute('data-saringan-kolom', '');

        saringan.forEach(function (s) {
            var berbeda = {};
            nilaiSaring.forEach(function (baris) {
                if (baris[s.kolom] !== '') {
                    berbeda[baris[s.kolom]] = true;
                }
            });
            var nilai = Object.keys(berbeda).sort(pembanding.compare);
            var id = 'saring-kolom-' + (++nomorPilihan);
            var kotak = document.createElement('div');
            kotak.className = 'flex min-w-0 flex-1 items-center gap-2 sm:flex-none';
            var html = '<label class="' + KELAS_LABEL_SARING + '" for="' + id + '">' + escape(s.label) + '</label>'
                + '<select class="' + KELAS_PILIHAN_SARING + '" id="' + id + '" data-saring-kolom-ke="' + s.kolom + '">'
                + '<option value="">Semua</option>';
            nilai.forEach(function (n) {
                html += '<option value="' + escape(n) + '">' + escape(n) + '</option>';
            });
            kotak.innerHTML = html + '</select>';
            s.pilihan = kotak.querySelector('select');
            s.pilihan.addEventListener('change', function (e) {
                s.nilai = e.target.value;
                padaPerubahan();
            });
            wadah.appendChild(kotak);
        });

        return wadah;
    }

    function buatKlien(tabel) {
        if (tabel.getAttribute('data-tabel-siap') === 'ya' || !tabel.tBodies.length || !tabel.tHead) {
            return;
        }
        var panjang = parseInt(tabel.getAttribute('data-panjang'), 10) || 25;
        var baris = Array.prototype.slice.call(tabel.tBodies[0].rows);
        var judul = tabel.tHead.rows.length === 1 ? Array.prototype.slice.call(tabel.tHead.rows[0].cells) : [];
        if (baris.length < 2 || !judul.length || !barisRata(baris, judul.length)) {
            return;
        }
        tabel.setAttribute('data-tabel-siap', 'ya');

        // Formulir induk dicari sebelum DataTables membungkus tabel.
        var formulir = tabel.closest('form');
        var bisaUrut = !tabel.hasAttribute('data-tanpa-urut');
        var lengkap = baris.length > 10;

        // Nilai urut setiap sel ditulis ke `data-order` (dibaca DataTables tanpa
        // menulis ulang isi sel, jadi isian dan pendengar peristiwa di sel tetap).
        var kolom = [];
        var kolomNo = [];
        var saringan = [];
        judul.forEach(function (th, k) {
            var nomor = kolomNomor(th);
            var urut = bisaUrut && !nomor && kolomBisaDiurutkan(th);
            var definisi = { orderable: urut };
            if (nomor) {
                kolomNo.push(k);
            }
            if (urut) {
                var mentah = baris.map(function (tr) {
                    var sel = tr.cells[k];
                    return sel.hasAttribute('data-order') ? sel.getAttribute('data-order') : teksTerlihat(sel);
                });
                var jenis = jenisKolom(mentah, th.getAttribute('data-jenis-urut'));
                baris.forEach(function (tr, b) {
                    tr.cells[k].setAttribute('data-order', kunciUrut(mentah[b], jenis));
                });
                definisi.type = jenis === 'teks' ? 'teks-id' : 'angka-id';
            }
            if (th.hasAttribute('data-saring-kolom')) {
                saringan.push({
                    kolom: k,
                    label: th.getAttribute('data-saring-kolom') || teksTerlihat(th) || 'Saringan',
                    kunci: th.getAttribute('data-kunci-alamat') || 'saring' + k,
                    nilai: ''
                });
            }
            kolom.push(definisi);
        });

        // Teks pencarian setiap sel (`data-search`) tanpa teks tombol, supaya
        // kata seperti "Selengkapnya" tidak membuat semua baris cocok.
        baris.forEach(function (tr) {
            Array.prototype.forEach.call(tr.cells, function (sel) {
                if (!sel.hasAttribute('data-search')) {
                    sel.setAttribute('data-search', teksTerlihat(sel));
                }
            });
        });

        // Nilai saringan per baris (urutan sama dengan indeks data DataTables).
        var nilaiSaring = baris.map(function (tr) {
            var hasil = {};
            saringan.forEach(function (s) {
                var sel = tr.cells[s.kolom];
                hasil[s.kolom] = sel.hasAttribute('data-saring') ? sel.getAttribute('data-saring').trim() : teksTerlihat(sel);
            });
            return hasil;
        });

        // Kelas asli sel dan baris disimpan: GAYA_TW untuk tabel sisi server
        // (jarak sel, warna kepala) tidak boleh mengubah tampilan tabel ini.
        var kelasAsli = [];
        tabel.querySelectorAll('thead th, tbody tr, tbody td, tbody th, tfoot td, tfoot th').forEach(function (el) {
            kelasAsli.push([el, el.className]);
        });
        var kelasTabel = tabel.className;

        var dt;
        // Saringan per kolom hanya untuk tabel yang lebih dari 10 baris.
        if (!lengkap) {
            saringan = [];
        }
        var elSaringan = saringan.length ? buatSaringanKolom(saringan, nilaiSaring, function () {
            dt.draw();
        }) : null;

        // K324 butir 3 (F16-08): pilihan jumlah baris hanya bila baris lebih
        // dari 25 (atau `data-panjang` yang lebih kecil); saringan kolom sebaris
        // dengannya di kiri, cari di kanan.
        var kiri = [];
        if (lengkap && baris.length > Math.min(panjang, 25)) {
            kiri.push('pageLength');
        }
        if (elSaringan) {
            kiri.push(function () {
                return elSaringan;
            });
        }
        var tata = lengkap
            ? { topStart: kiri.length ? kiri : null, topEnd: 'search', bottomStart: 'info', bottomEnd: { paging: { firstLast: false, buttons: 5 } } }
            : { topStart: null, topEnd: null, bottomStart: null, bottomEnd: null };

        DataTable.ext.errMode = 'none';
        dt = new DataTable(tabel, {
            pageLength: lengkap ? panjang : -1,
            lengthMenu: [10, 25, 50, 100, { label: 'Semua', value: -1 }],
            paging: lengkap,
            ordering: bisaUrut,
            order: [],
            columns: kolom,
            autoWidth: false,
            language: Object.assign({}, BAHASA, {
                zeroRecords: 'Tidak ada baris yang cocok dengan pencarian atau saringan. Ubah atau kosongkan saringan.'
            }),
            layout: tata
        });

        if (saringan.length) {
            DataTable.ext.search.push(function (settings, data, indeks) {
                if (settings.nTable !== tabel) {
                    return true;
                }
                return saringan.every(function (s) {
                    return s.nilai === '' || (nilaiSaring[indeks] && nilaiSaring[indeks][s.kolom] === s.nilai);
                });
            });
        }

        kelasAsli.forEach(function (pasangan) {
            // Kelas DataTables (dt-…) tetap, misalnya penanda kolom yang bisa diurutkan.
            var kelasDt = (pasangan[0].className || '').split(/\s+/).filter(function (k) {
                return /^dt-/.test(k);
            });
            pasangan[0].className = (pasangan[1] + ' ' + kelasDt.join(' ')).trim();
        });
        tabel.className = kelasTabel + ' dataTable';

        // Tabel ini sudah berada di dalam kotak bergaris; bingkai kedua dari
        // GAYA_TW.layout.tableCell tidak diperlukan.
        var sel = tabel.parentElement;
        if (sel && sel.classList.contains('dt-layout-cell')) {
            sel.className = 'dt-layout-cell dt-layout-full relative block! w-full min-w-0 overflow-x-auto';
        }
        var wadah = tabel.closest('.dt-container');
        if (wadah && (lengkap || elSaringan) && wadah.parentElement && wadah.parentElement.classList.contains('overflow-x-auto')) {
            // Baris cari dan halaman diberi jarak dari tepi kotak pembungkus.
            wadah.classList.add('py-3', '[&>.dt-layout-row:not(.dt-layout-table)]:px-3');
        }

        function setelahGambar() {
            tandaiUrutan(tabel);
            // Nomor urut mengikuti baris yang tampil, bukan urutan dari server.
            if (kolomNo.length) {
                var awal = dt.page.info().start;
                dt.rows({ page: 'current', search: 'applied', order: 'applied' }).nodes().each(function (tr, i) {
                    kolomNo.forEach(function (k) {
                        if (tr.cells[k]) {
                            tr.cells[k].textContent = String(awal + i + 1);
                        }
                    });
                });
            }
            // Tombol halaman tidak perlu bila semua baris muat satu halaman.
            var halaman = wadah ? wadah.querySelector('.dt-paging') : null;
            if (halaman) {
                halaman.hidden = dt.page.info().pages <= 1;
            }
        }
        dt.on('draw.dt', setelahGambar);
        setelahGambar();

        if (lengkap && tabel.hasAttribute('data-ingat-alamat')) {
            ingatDiAlamat(dt, saringan, panjang);
        }

        if (formulir) {
            formulir.addEventListener('formdata', function (e) {
                isianTersembunyi(dt, formulir).forEach(function (pasangan) {
                    e.formData.append(pasangan[0], pasangan[1]);
                });
            });
        }

        daftarKlien.push({ tabel: tabel, dt: dt });
        if (tabel.id) {
            daftarTabel['#' + tabel.id] = dt;
        }
    }

    /**
     * Keadaan tabel klien di alamat halaman (`data-ingat-alamat`, F15-34):
     * pulihkan saringan kolom, cari, jumlah baris, dan halaman dari kueri,
     * lalu tulis ulang kueri setiap tabel digambar ulang. Kueri lain dan
     * jangkar (#…) di alamat tetap.
     */
    function ingatDiAlamat(dt, saringan, panjang) {
        var kueri = new URLSearchParams(window.location.search);
        var berubah = false;

        saringan.forEach(function (s) {
            var nilai = kueri.get(s.kunci);
            if (nilai !== null && s.pilihan && Array.prototype.some.call(s.pilihan.options, function (o) { return o.value === nilai; })) {
                s.pilihan.value = nilai;
                s.nilai = nilai;
                berubah = true;
            }
        });
        var cari = kueri.get('cari');
        if (cari) {
            dt.search(cari.slice(0, 100));
            berubah = true;
        }
        var baris = parseInt(kueri.get('baris'), 10);
        if ([10, 25, 50, 100, -1].indexOf(baris) !== -1 && baris !== panjang) {
            dt.page.len(baris);
            berubah = true;
        }
        if (berubah) {
            dt.draw();
        }
        var halaman = parseInt(kueri.get('halaman'), 10);
        if (halaman > 1) {
            dt.page(Math.min(halaman, dt.page.info().pages) - 1).draw('page');
        }

        function tulis() {
            var alamat = new URL(window.location.href);
            var q = alamat.searchParams;
            var setel = function (nama, nilai) {
                if (nilai) {
                    q.set(nama, nilai);
                } else {
                    q.delete(nama);
                }
            };
            saringan.forEach(function (s) {
                setel(s.kunci, s.nilai);
            });
            setel('cari', dt.search());
            var info = dt.page.info();
            setel('halaman', info.page > 0 ? String(info.page + 1) : '');
            setel('baris', dt.page.len() !== panjang ? String(dt.page.len()) : '');
            var teks = q.toString();
            window.history.replaceState(window.history.state, '', alamat.pathname + (teks ? '?' + teks : '') + alamat.hash);
        }
        dt.on('draw.dt', tulis);
        // Kueri yang tidak terpakai (misalnya halaman di luar jumlah halaman) langsung dirapikan.
        tulis();
    }

    /** Semua baris <tr> tabel klien, termasuk yang di halaman lain; null bila bukan tabel klien. */
    function semuaBaris(tabel) {
        for (var i = 0; i < daftarKlien.length; i++) {
            if (daftarKlien[i].tabel === tabel) {
                return daftarKlien[i].dt.rows().nodes().toArray();
            }
        }
        return null;
    }

    function mulai() {
        document.querySelectorAll('table[data-tabel-admin]').forEach(buat);
        document.querySelectorAll('table[data-tabel-klien]').forEach(buatKlien);
    }

    window.TabelAdmin = {
        bentuk: bentuk,
        escape: escape,
        /** Objek DataTable untuk tabel dengan id tertentu, contoh TabelAdmin.tabel('#tabel-pendaftaran'). */
        tabel: function (pemilih) {
            return daftarTabel[pemilih] || null;
        },
        /** Buat tabel yang ditambahkan ke halaman setelah halaman dimuat. */
        buat: buat,
        /** Buat tabel sisi klien (F10-04) yang ditambahkan setelah halaman dimuat. */
        buatKlien: buatKlien,
        /** Semua <tr> tabel sisi klien, termasuk halaman lain (F10-04); null bila bukan tabel klien. */
        semuaBaris: semuaBaris
    };

    // Skrip ini dimuat di akhir <body>, sebelum bagian `skrip` halaman; tabel
    // dibuat setelah seluruh halaman terbaca supaya bentuk tambahan halaman
    // (TabelAdmin.bentuk.…) sudah terdaftar.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulai);
    } else {
        mulai();
    }
}());
