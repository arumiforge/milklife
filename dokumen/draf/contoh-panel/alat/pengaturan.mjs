// Contoh 1: Pengaturan › Aturan klasemen (K388, K389, K390 butir 1, K391 butir 1).
import { halaman, kolomKanan, submenu, panduan, daftarTautan, peringatanBaris, tombol, lencana, KARTU, LABEL, ISIAN, ikon } from './bantu.mjs';

const kelompokPengaturan = [
    ['Wajib diisi sebelum pendaftaran dibuka', [
        { label: 'Data acara', ikon: 'calendar-days' },
        { label: 'Pendaftaran', ikon: 'door-open' },
        { label: 'Kelompok umur', ikon: 'users' },
        { label: 'Nomor lomba', ikon: 'trophy' },
        { label: 'Pembayaran', ikon: 'landmark' },
    ]],
    ['Isi halaman depan', [
        { label: 'Agenda', ikon: 'clock' },
        { label: 'Kontak', ikon: 'phone' },
        { label: 'Teks berjalan', ikon: 'megaphone' },
        { label: 'Sponsor', ikon: 'handshake' },
        { label: 'Pengumuman', ikon: 'message-square-text' },
        { label: 'Sobat MilkLife', ikon: 'bot' },
    ]],
    ['Hasil lomba', [
        { label: 'Tabel skor', ikon: 'table' },
        { label: 'Aturan klasemen', ikon: 'award', aktif: true },
        { label: 'Aturan bagi babak', ikon: 'split' },
        { label: 'Aturan lolos', ikon: 'list-filter' },
        { label: 'Buku', ikon: 'book-open' },
        { label: 'Akun juri dan wasit', ikon: 'clipboard-pen' },
    ]],
    ['Sistem & akun', [
        { label: 'Tautan masuk', ikon: 'link' },
        { label: 'Istilah', ikon: 'languages' },
        { label: 'Tahap dasbor', ikon: 'list-checks' },
        { label: 'Akun', ikon: 'user-cog' },
    ]],
    ['Data', [
        { label: 'Cadangan', ikon: 'database-backup' },
    ]],
];

const ku = ['KU 8', 'KU 10', 'KU 12', 'KU 15', 'KU 18'];
const nomorKlasemen = { 'KU 8': '1', 'KU 10': '1', 'KU 12': '2', 'KU 15': '3', 'KU 18': 'luar' };
const poin = [7, 5, 4, 3, 2, 1, 0, 0];

const radio = (nama, id, label, bantuan, centang) => `<div class="flex items-start gap-3">
    <input class="mt-0.5 size-4 shrink-0 border-gray-300 text-primary-700 focus:ring-primary-300" type="radio" name="${nama}" id="${id}" value="${id}"${centang ? ' checked' : ''}${bantuan ? ` aria-describedby="${id}-bantuan"` : ''}>
    <div class="min-w-0"><label class="text-sm font-semibold text-gray-900" for="${id}">${label}</label>${bantuan ? `<p id="${id}-bantuan" class="text-sm text-gray-600">${bantuan}</p>` : ''}</div>
</div>`;

const kotakCentang = (id, label, bantuan) => `<div class="flex items-start gap-3">
    <input class="mt-0.5 size-4 shrink-0 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" id="${id}" checked aria-describedby="${id}-bantuan">
    <div class="min-w-0"><label class="text-sm font-semibold text-gray-900" for="${id}">${label}</label><p id="${id}-bantuan" class="text-sm text-gray-600">${bantuan}</p></div>
</div>`;

const judulKartu = (id, teks) => `<div class="mb-3 flex flex-wrap items-center gap-2"><h2 id="${id}" class="text-lg font-bold text-gray-900">${teks}</h2><span hidden data-tanda-diubah>${lencana('Diubah', 'kuning')}</span></div>`;

const isi = `<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <form class="space-y-4" novalidate data-formulir-simpan>
        <section class="${KARTU}" aria-labelledby="judul-status" data-bagian-formulir>
            ${judulKartu('judul-status', 'Status klasemen')}
            <fieldset><legend class="sr-only">Status klasemen</legend><div class="space-y-3">
                ${radio('status', 'status-otomatis', 'Otomatis: final setelah semua nomor selesai (bawaan)', '', true)}
                ${radio('status', 'status-sementara', 'Tahan sebagai klasemen sementara', '', false)}
                ${radio('status', 'status-final', 'Final sekarang', '', false)}
            </div></fieldset>
            <div class="mt-4">${peringatanBaris('5 nomor belum punya hasil Final terbit, jadi klasemen masih sementara. <a href="#kanan-ringkasan" class="font-semibold underline" data-buka-kanan-tautan="ringkasan">Lihat daftarnya</a>')}</div>
        </section>

        <div class="grid gap-4 2xl:grid-cols-2">
            <section class="${KARTU} min-w-0" aria-labelledby="judul-metode" data-bagian-formulir>
                ${judulKartu('judul-metode', 'Metode klasemen juara umum')}
                <fieldset><legend class="sr-only">Metode klasemen juara umum</legend><div class="space-y-3">
                    ${radio('metode', 'metode-medali', 'Medali (bawaan)', 'Juara I terbanyak, lalu juara II, lalu juara III.', true)}
                    ${radio('metode', 'metode-poin', 'Poin per peringkat', 'Poin terbanyak dari peringkat 1–8 babak Final.', false)}
                </div></fieldset>
            </section>

            <section class="${KARTU} min-w-0" aria-labelledby="judul-poin" data-bagian-formulir>
                ${judulKartu('judul-poin', 'Poin per peringkat')}
                <p class="-mt-2 mb-3 text-sm text-gray-600" id="poin-bantuan">Angka bulat 0–99, tidak boleh naik untuk peringkat berikutnya.</p>
                <div class="grid grid-cols-4 gap-3">
                    ${poin.map((p, i) => `<div class="min-w-0"><label for="poin-${i + 1}" class="${LABEL}">Per. ${i + 1}</label><input type="text" inputmode="numeric" maxlength="2" id="poin-${i + 1}" class="${ISIAN} text-center tabular-nums" value="${p}" aria-describedby="poin-bantuan"></div>`).join('')}
                </div>
            </section>
        </div>

        <section class="${KARTU}" aria-labelledby="judul-susunan" data-bagian-formulir>
            ${judulKartu('judul-susunan', 'Susunan klasemen')}
            <p class="-mt-2 mb-3 text-sm text-gray-600" id="susunan-bantuan">Nomor klasemen yang sama = digabung dalam satu klasemen.</p>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-5">
                ${ku.map((nama) => `<div class="min-w-0"><label for="klasemen-${nama.replace(' ', '')}" class="${LABEL}">${nama}</label><select id="klasemen-${nama.replace(' ', '')}" class="${ISIAN}" aria-describedby="susunan-bantuan">${['1', '2', '3', '4', '5'].map((n) => `<option value="${n}"${nomorKlasemen[nama] === n ? ' selected' : ''}>Klasemen ${n}</option>`).join('')}<option value="luar"${nomorKlasemen[nama] === 'luar' ? ' selected' : ''}>Tidak masuk klasemen</option></select></div>`).join('')}
            </div>
        </section>

        <section class="${KARTU}" aria-labelledby="judul-dokumen" data-bagian-formulir>
            ${judulKartu('judul-dokumen', 'Isi dokumen hasil')}
            <div class="space-y-3">
                ${kotakCentang('tanda-rekor', 'Tampilkan tanda CR (rekor kejuaraan)', 'Matikan bila rekor belum diperiksa panitia.')}
                ${kotakCentang('teks-gabungan', 'Tampilkan teks "Peringkat gabungan semua heat"', 'Tabel gabungannya tetap dicetak.')}
                ${kotakCentang('tanda-lolos', 'Tampilkan tanda lolos Q dan q', 'Kolom Q/q, kolom Lolos di Excel, dan keterangan lolos.')}
            </div>
        </section>

        <div class="flex flex-wrap gap-2">
            ${tombol({ label: 'Simpan pengaturan hasil', ikon: 'check', tipe: 'submit' })}
        </div>
    </form>
</div>`;

const kanan = kolomKanan({
    submenu: submenu(kelompokPengaturan, `Konten halaman publik (Halaman depan, Bantuan, Galeri, Unduhan) dan Videotron ada di menu samping. <a href="#" class="font-semibold text-primary-700 underline" data-contoh-tautan>Buka Konten halaman publik</a>`),
    panduan: panduan([
        ['Halaman ini', '<p>Pilih cara menentukan juara umum di klasemen sekolah dan kelompok umur mana yang digabung dalam satu klasemen. Perubahan langsung berlaku di klasemen panel, halaman Hasil, PDF, Excel, dan videotron.</p>'],
        ['Status klasemen', '<p>Selama klasemen sementara, halaman Hasil, Klasemen, PDF, halaman depan, dan videotron menulis "Klasemen sementara" dan belum menyebut juara umum. Peringkat sekolah tetap tampil.</p>'],
        ['Metode', '<p><strong>Medali</strong>: sesuai petunjuk teknis bagian 11, sekolah dengan juara I terbanyak menjadi juara umum. Bila sama, yang dibandingkan juara II, lalu juara III.</p><p class="mt-1"><strong>Poin per peringkat</strong>: atlet atau regu di peringkat 1–8 babak Final menyumbang poin untuk sekolahnya. Bila sama, yang dibandingkan juara I, lalu II, lalu III.</p><p class="mt-1">Bila masih sama, sekolah-sekolah itu berbagi peringkat. Peringkat 1–3 di setiap klasemen menjadi juara umum I–III.</p>'],
        ['Poin', '<p>Bawaan 7-5-4-3-2-1, peringkat 7 dan 8 tanpa poin. Peringkat sama di Final mendapat poin yang sama. Kolom poin tampil di klasemen apa pun metodenya.</p>'],
        ['Susunan', '<p>Setiap kelompok umur punya klasemen sendiri. Untuk menggabung, pilih nomor klasemen yang sama, misalnya KU 8 dan KU 10 sama-sama Klasemen 1. Kontingen dihitung per sekolah (NPSN). <strong>Tidak masuk klasemen</strong>: juara nomornya tetap tampil di hasil dan Rekap juara.</p>'],
        ['Isi dokumen hasil', '<p>Berlaku untuk Buku Hasil, PDF dan Excel hasil nomor, Semua hasil babak, daftar heat PDF, dan Rekap UPP PDF. Halaman web dan videotron tetap menampilkannya.</p>'],
    ]),
    ringkasan: `<div class="space-y-2 px-2 text-sm">
        <dl class="grid grid-cols-2 gap-2">
            <div class="rounded-lg border border-gray-200 bg-white p-2.5"><dt class="text-xs text-gray-500">Metode</dt><dd class="font-semibold text-gray-900">Medali</dd></div>
            <div class="rounded-lg border border-gray-200 bg-white p-2.5"><dt class="text-xs text-gray-500">Status</dt><dd class="font-semibold text-gray-900">Sementara</dd></div>
        </dl>
        <p class="text-gray-700">Berlaku sekarang (3 klasemen): Klasemen 1 KU 8 dan KU 10; Klasemen 2 KU 12; Klasemen 3 KU 15. Tidak masuk klasemen: KU 18.</p>
        <details class="group/belum rounded-lg border border-yellow-200 bg-yellow-50 p-2.5 text-yellow-900">
            <summary class="flex min-h-9 cursor-pointer list-none items-center gap-2 font-semibold [&::-webkit-details-marker]:hidden">${ikon('triangle-alert', 'size-4 shrink-0')}<span class="flex-1">5 nomor belum selesai</span>${ikon('chevron-down', 'size-4 transition-transform group-open/belum:rotate-180')}</summary>
            <ul class="mt-1 list-disc space-y-0.5 ps-5">${['60 m Putri KU 8', 'Lompat Jauh Putra KU 10', 'Estafet 4×100 m Mix KU 12', '600 m Putri KU 15', 'Tolak Peluru Putra KU 15'].map((n) => `<li><a href="#" class="underline" data-contoh-tautan>${n}</a></li>`).join('')}</ul>
        </details>
    </div>`,
    tautan: daftarTautan([
        { label: 'Lihat klasemen', ikon: 'trophy' },
        { label: 'Rekap juara', ikon: 'medal' },
        { label: 'Kelompok umur', ikon: 'users' },
    ]),
});

export default halaman({
    judul: 'Aturan klasemen',
    jejak: ['Dasbor', 'Pengaturan', 'Aturan klasemen'],
    aktif: 'pengaturan',
    isi,
    kanan,
    bukaKanan: [{ slot: 'submenu', label: 'Menu bagian ini', ikon: 'list' }, { slot: 'panduan', label: 'Panduan', ikon: 'book-open-text' }],
    bilahSimpan: true,
});
