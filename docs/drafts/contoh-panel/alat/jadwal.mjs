// Contoh 2: Jadwal pertandingan berfokus ke tabel (K388, K389, K392 butir 1; F18-10).
import { halaman, kolomKanan, panduan, daftarTautan, peringatanBaris, tombol, lencana, laci, tabGaris, menuUnduh, KARTU, LABEL, ISIAN, ikon, esc } from './bantu.mjs';

const hari = [
    ['2026-12-09', 'Rabu, 9 Des', 'Rabu, 9 Desember 2026'],
    ['2026-12-10', 'Kamis, 10 Des', 'Kamis, 10 Desember 2026'],
    ['2026-12-11', 'Jumat, 11 Des', 'Jumat, 11 Desember 2026'],
    ['2026-12-12', 'Sabtu, 12 Des', 'Sabtu, 12 Desember 2026'],
];

const kelasLabel = 'mb-0.5 block text-xs font-semibold text-gray-700 lg:sr-only';
const kotak = 'block min-h-11 w-full rounded-lg border border-gray-300 bg-white p-2.5 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm lg:min-h-9 lg:py-1.5';

const pilihHari = (id, nilai) => `<select id="${id}" class="${kotak}"><option value="">Belum dijadwalkan</option>${hari.map(([t, p]) => `<option value="${t}"${t === nilai ? ' selected' : ''}>${p}</option>`).join('')}</select>`;

let n = 0;
function baris(r) {
    n += 1;
    const id = 'b' + n;
    const acara = r.jenis === 'babak' || r.jenis === 'komponen';
    const latar = r.jenis === 'upp' || r.jenis === 'ishoma' ? 'bg-gray-50 text-gray-800' : '';
    let nama;
    if (!acara) {
        nama = `<p class="font-bold">${esc(r.judul)}</p>${r.isi ? `<p class="text-sm break-words">${esc(r.isi)}</p>` : ''}<p class="flex flex-wrap gap-x-4"><a href="#" class="inline-flex min-h-8 items-center gap-1 text-sm font-semibold text-primary-700 underline" data-contoh-tautan>${ikon('pencil', 'size-3.5')}Ubah isi</a>${r.jenis === 'upp' ? `<a href="#" class="inline-flex min-h-8 items-center gap-1 text-sm font-semibold text-primary-700 underline" data-contoh-tautan>${ikon('award', 'size-3.5')}Rekap UPP</a>` : ''}</p>`;
    } else {
        nama = `<p class="leading-snug text-gray-900"><span class="font-bold break-words">${esc(r.nomor)}</span> <span class="text-sm text-gray-600">${esc(r.jk)} · ${esc(r.ku)}</span></p>`
            + `<p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-gray-700"><a href="isi-hasil.html" class="font-semibold text-primary-700 underline">${esc(r.babak)}</a>${r.status === 'selesai' ? lencana('Selesai', 'hijau', 'circle-check') : r.status === 'berlangsung' ? lencana('Berlangsung', 'kuning', 'circle-play') : ''}</p>`
            + (r.heat ? `<p class="text-xs text-gray-600">${esc(r.heat)}</p>` : '');
    }
    nama += (r.tanda ?? []).map((t) => `<p class="flex items-center gap-1 text-sm font-semibold text-yellow-800">${ikon('triangle-alert', 'size-3.5 shrink-0')}${esc(t)}</p>`).join('');
    const sebutan = acara ? `${r.nomor} ${r.jk} ${r.ku} ${r.babak}` : r.judul;

    return `<li class="grid grid-cols-[1.25rem_minmax(0,1fr)] gap-x-3 gap-y-2 px-4 py-3 sm:px-6 lg:grid-cols-[1.25rem_4.5rem_5.5rem_minmax(0,1fr)_9.5rem_10rem] lg:items-center lg:py-1.5 ${latar}" data-baris-jadwal>
        <div class="col-start-1 row-start-1 pt-0.5 lg:order-1 lg:col-start-auto lg:row-start-auto lg:pt-0">${acara ? `<input type="checkbox" class="size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300" aria-label="Centang ${esc(sebutan)}" data-centang-babak>` : ''}</div>
        <div class="col-start-2 row-start-1 min-w-0 lg:order-4 lg:col-start-auto lg:row-start-auto">${nama}</div>
        <div class="col-span-2 grid grid-cols-[3.5rem_4rem_minmax(0,1fr)] gap-2 sm:grid-cols-[4.5rem_5.5rem_minmax(0,1fr)] lg:contents">
            <div class="lg:order-2">${acara ? `<label for="${id}-kode" class="${kelasLabel}">Kode<span class="sr-only"> ${esc(sebutan)}</span></label><input type="text" id="${id}-kode" class="${kotak} tabular-nums" value="${r.kode}" inputmode="numeric" maxlength="4" placeholder="–">` : ''}</div>
            <div class="lg:order-3"><label for="${id}-jam" class="${kelasLabel}">Jam<span class="sr-only"> ${esc(sebutan)}</span></label><input type="text" id="${id}-jam" class="${kotak} tabular-nums${r.tanda ? ' border-yellow-500 bg-yellow-50' : ''}" value="${r.jam}" inputmode="numeric" maxlength="5" placeholder="07.00"></div>
            <div class="lg:order-5"><label for="${id}-hari" class="${kelasLabel}">Hari<span class="sr-only"> ${esc(sebutan)}</span></label>${pilihHari(id + '-hari', r.tanggal ?? '2026-12-09')}</div>
        </div>
        <div class="col-span-2 lg:order-6 lg:col-span-1"><label for="${id}-lokasi" class="${kelasLabel}">Lokasi<span class="sr-only"> ${esc(sebutan)}</span></label><input type="text" id="${id}-lokasi" class="${kotak}" value="${esc(r.lokasi ?? '')}" maxlength="60" placeholder="Boleh kosong"></div>
    </li>`;
}

const sesi1 = [
    { jenis: 'babak', kode: '101', jam: '06.30', nomor: '60 m', jk: 'Putra', ku: 'KU 10', babak: 'Penyisihan', status: 'selesai', heat: 'Heat 1 06.30 · Heat 2 06.38', lokasi: 'Lintasan utama' },
    { jenis: 'babak', kode: '101', jam: '06.50', nomor: '60 m', jk: 'Putri', ku: 'KU 10', babak: 'Penyisihan', status: 'selesai', lokasi: 'Lintasan utama' },
    { jenis: 'babak', kode: '102', jam: '07.15', nomor: 'Lompat Jauh', jk: 'Putra', ku: 'KU 12', babak: 'Final', status: 'berlangsung', lokasi: 'Bak lompat A' },
    { jenis: 'babak', kode: '103', jam: '07.45', nomor: '80 m', jk: 'Putri', ku: 'KU 12', babak: 'Penyisihan', lokasi: 'Lintasan utama' },
    { jenis: 'upp', judul: 'UPP 1', jam: '08.30', isi: '60 m Putra dan Putri KU 10, Lompat Jauh Putra KU 12', lokasi: 'Podium' },
    { jenis: 'komponen', kode: '104', jam: '09.00', nomor: 'Trilomba – Lari 50 m', jk: 'Putra', ku: 'KU 8', babak: 'Final', lokasi: 'Lintasan utama' },
    { jenis: 'ishoma', judul: 'ISHOMA', jam: '11.30', isi: '' },
];
const sesi2 = [
    { jenis: 'babak', kode: '105', jam: '13.00', nomor: '60 m', jk: 'Putra', ku: 'KU 10', babak: 'Final', lokasi: 'Lintasan utama' },
    { jenis: 'babak', kode: '106', jam: '12.40', nomor: 'Estafet 4×100 m', jk: 'Mix', ku: 'KU 12', babak: 'Final', lokasi: 'Lintasan utama', tanda: ['Jam lebih awal dari baris sebelumnya'] },
    { jenis: 'babak', kode: '107', jam: '13.40', nomor: 'Tolak Peluru', jk: 'Putri', ku: 'KU 15', babak: 'Final', lokasi: 'Sektor lempar' },
];

const centangKelompok = (label) => `<input type="checkbox" class="size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300" aria-label="${esc(label)}" data-centang-kelompok>`;

const tabelHari = (judul, sesi) => `<section class="border-t border-gray-200" aria-label="${esc(judul)}">
    <div class="flex flex-wrap items-center gap-x-3 bg-gray-50 px-4 py-1.5 sm:px-6">${centangKelompok('Centang semua baris ' + judul)}<h3 class="min-h-9 flex-1 content-center text-base font-bold text-gray-900">${esc(judul)}</h3></div>
    ${sesi.map(([nama, daftar]) => `<div data-kelompok-sesi>
        <div class="flex items-center gap-3 border-b border-gray-100 px-4 pt-2 pb-1 sm:px-6">${centangKelompok('Centang semua baris ' + nama)}<p class="text-sm font-bold text-gray-700">${esc(nama)}</p></div>
        <ol class="divide-y divide-gray-100">${daftar.map(baris).join('')}</ol>
    </div>`).join('')}
</section>`;

const isiBerurutan = `<div class="mt-3 rounded-xl border border-gray-200 bg-gray-50 p-3" role="group" aria-labelledby="judul-isi-berurutan" id="isi-berurutan" hidden>
    <h3 id="judul-isi-berurutan" class="text-sm font-bold text-gray-900">Isi berurutan</h3>
    <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-[minmax(0,10rem)_6rem_5.5rem_minmax(0,11rem)_auto] lg:items-end">
        <div class="col-span-2 sm:col-span-1"><label for="urut-hari" class="mb-0.5 block text-xs font-semibold text-gray-700">Hari</label><select id="urut-hari" class="${kotak}"><option>Hari tidak diubah</option>${hari.map(([, p]) => `<option>${p}</option>`).join('')}</select></div>
        <div><label for="urut-jam" class="mb-0.5 block text-xs font-semibold text-gray-700">Jam pertama</label><input id="urut-jam" class="${kotak}" value="07.00"></div>
        <div><label for="urut-jeda" class="mb-0.5 block text-xs font-semibold text-gray-700">Jeda (menit)</label><input id="urut-jeda" type="number" class="${kotak}" value="15"></div>
        <div class="col-span-2 sm:col-span-1"><label for="urut-lokasi" class="mb-0.5 block text-xs font-semibold text-gray-700">Lokasi</label><input id="urut-lokasi" class="${kotak}" placeholder="Boleh kosong"></div>
        <div class="col-span-2 sm:col-span-4 lg:col-span-1">${tombol({ labelHtml: 'Isi yang dicentang <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-primary-700 px-1.5 text-xs font-bold text-white" data-jumlah-centang>0</span>', ikon: 'list-ordered', varian: 'kedua', kelas: 'w-full' })}</div>
    </div>
</div>`;

const isi = `<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <div class="flex flex-wrap items-center gap-2" data-alat-halaman>
        <p class="me-auto text-sm text-gray-600"><span class="font-semibold text-gray-900">16 dari 18 babak</span> sudah punya hari.</p>
        ${tombol({ label: 'Sesi & UPP', ikon: 'layers', varian: 'kedua', atr: { 'data-buka-laci': 'laci-sesi', 'aria-controls': 'laci-sesi', 'aria-expanded': 'false' } })}
        ${tombol({ label: 'Impor Excel', ikon: 'file-spreadsheet', varian: 'kedua', atr: { 'data-buka-laci': 'laci-impor', 'aria-controls': 'laci-impor', 'aria-expanded': 'false' } })}
        ${tombol({ label: 'Beri kode', ikon: 'list-ordered', varian: 'kedua', atr: { 'data-buka-laci': 'laci-kode', 'aria-controls': 'laci-kode', 'aria-expanded': 'false' } })}
    </div>
    ${peringatanBaris('3 hal perlu diperiksa, misalnya jam tidak urut di Sesi 2. <a href="#kanan-ringkasan" class="font-semibold underline" data-buka-kanan-tautan="ringkasan">Lihat Langkah berikutnya</a>')}

    <form novalidate data-formulir-simpan data-label-simpan="Simpan jadwal">
        <section class="rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-tabel-jadwal">
            <header class="p-4 pb-0 sm:px-6">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="judul-tabel-jadwal" class="me-auto text-lg font-bold text-gray-900">Tabel jadwal</h2>
                    <span hidden data-tanda-diubah>${lencana('Diubah', 'kuning')}</span>
                    ${tombol({ label: 'Isi berurutan', ikon: 'list-ordered', varian: 'hantu', ukuran: 'kecil', atr: { 'aria-controls': 'isi-berurutan', 'aria-expanded': 'false', 'data-buka-isi-berurutan': true } })}
                </div>
                ${tabGaris({
                    label: 'Hari jadwal',
                    kelas: 'mt-2',
                    butir: [
                        ...hari.map(([, p], i) => ({ label: p, aktif: i === 0, atr: { 'data-contoh-tab': true } })),
                        { label: 'Belum dijadwalkan', pendek: 'Belum', isi: '<span class="rounded-full bg-gray-200 px-1.5 text-xs font-bold text-gray-800">2</span>', atr: { 'data-contoh-tab': true } },
                    ],
                })}
                ${isiBerurutan}
            </header>
            <div class="mt-3 hidden gap-x-3 border-t border-gray-200 px-4 py-2 text-xs font-bold tracking-wide text-gray-600 uppercase sm:px-6 lg:grid lg:grid-cols-[1.25rem_4.5rem_5.5rem_minmax(0,1fr)_9.5rem_10rem]" aria-hidden="true">
                <span></span><span>Kode</span><span>Jam</span><span>Nomor lomba dan babak</span><span>Hari</span><span>Lokasi</span>
            </div>
            <div class="mt-3 lg:mt-0">${tabelHari('Rabu, 9 Desember 2026', [['Sesi 1 · Pagi · 06.30', sesi1], ['Sesi 2 · Siang · 12.30', sesi2]])}</div>
            <footer class="flex flex-wrap gap-2 border-t border-gray-200 p-4 sm:px-6">
                ${tombol({ label: 'Simpan jadwal', ikon: 'save', tipe: 'submit' })}
            </footer>
        </section>
    </form>
</div>`;

const daftarSesi = [['Sesi 1', '2026-12-09', 'Pagi', '06.30'], ['Sesi 2', '2026-12-09', 'Siang', '12.30'], ['Sesi 3', '2026-12-10', 'Pagi', '06.30']];
const laciSesi = laci({
    id: 'laci-sesi',
    judul: 'Sesi & UPP',
    isi: `<section class="border-b border-gray-200 p-4 sm:p-5" aria-labelledby="judul-sesi">
            <h3 id="judul-sesi" class="text-base font-bold text-gray-900">Sesi lomba</h3>
            <p class="mt-0.5 text-sm text-gray-600">Nomor sesi diberi sendiri menurut hari lalu jam mulai.</p>
            <ol class="mt-3 space-y-3">
                ${[...daftarSesi, ['Sesi baru', '', '', '']].map(([nama, t, ket, jam], i) => `<li class="rounded-xl border border-gray-200 p-3">
                    <div class="mb-2 flex items-center gap-2"><p class="flex-1 font-bold text-gray-900">${nama}</p>${t ? `<button type="button" class="inline-flex size-11 items-center justify-center rounded-lg text-gray-600 hover:bg-red-50 hover:text-red-700 lg:size-9" data-konfirmasi="${nama} ${t === '2026-12-09' ? 'Rabu, 9 Desember 2026' : 'Kamis, 10 Desember 2026'} akan dihapus. Babak di sesi ini tidak terhapus; babak itu pindah ke sesi sebelumnya." data-konfirmasi-judul="Hapus sesi?" data-konfirmasi-tombol="Hapus sesi">${ikon('trash-2', 'size-4', 'Hapus ' + nama)}</button>` : ''}</div>
                    <div class="grid grid-cols-[minmax(0,1fr)_5.5rem] gap-2">
                        <div class="col-span-2"><label for="sesi-${i}-hari" class="mb-0.5 block text-xs font-semibold text-gray-700">Hari</label>${pilihHari('sesi-' + i + '-hari', t)}</div>
                        <div><label for="sesi-${i}-ket" class="mb-0.5 block text-xs font-semibold text-gray-700">Keterangan</label><input id="sesi-${i}-ket" class="${kotak}" value="${ket}" placeholder="Pagi"></div>
                        <div><label for="sesi-${i}-jam" class="mb-0.5 block text-xs font-semibold text-gray-700">Jam mulai</label><input id="sesi-${i}-jam" class="${kotak}" value="${jam}" placeholder="07.00"></div>
                    </div>
                    <div class="mt-2">${tombol({ label: t ? 'Simpan ' + nama : 'Tambah sesi', ikon: t ? 'check' : 'plus', varian: 'kedua', ukuran: 'kecil', atr: { 'data-contoh-simpan': true } })}</div>
                </li>`).join('')}
            </ol>
        </section>
        <section class="p-4 sm:p-5" aria-labelledby="judul-butir">
            <h3 id="judul-butir" class="text-base font-bold text-gray-900">UPP, ISHOMA, dan komponen Trilomba</h3>
            <p class="mt-0.5 text-sm text-gray-600">Sekarang ada 6 UPP, 4 ISHOMA, dan 3 komponen.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                ${tombol({ label: 'Tambah UPP', ikon: 'award', varian: 'kedua', ukuran: 'kecil', href: '#', atr: { 'data-contoh-tautan': true } })}
                ${tombol({ label: 'Tambah ISHOMA', ikon: 'utensils', varian: 'kedua', ukuran: 'kecil', href: '#', atr: { 'data-contoh-tautan': true } })}
                ${tombol({ label: 'Tambah komponen', ikon: 'plus', varian: 'kedua', ukuran: 'kecil', href: '#', atr: { 'data-contoh-tautan': true } })}
            </div>
        </section>`,
});

const laciImpor = laci({
    id: 'laci-impor',
    judul: 'Impor Excel jadwal panitia',
    isi: `<div class="space-y-4 p-4 sm:p-5">
        <p class="text-sm text-gray-600">Satu baris untuk satu heat. Anda melihat pratinjaunya dulu sebelum disimpan.</p>
        <div><a href="#" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-primary-700 underline" data-contoh-unduh>${ikon('file-spreadsheet', 'size-4')}Unduh contoh kosong (.xlsx)</a></div>
        <div>
            <label for="berkas-jadwal" class="${LABEL}">Berkas Excel jadwal</label>
            <input type="file" id="berkas-jadwal" accept=".xlsx,.xls,.csv" class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 file:me-3 file:min-h-11 file:cursor-pointer file:border-0 file:bg-gray-800 file:px-4 file:font-semibold file:text-white hover:file:bg-gray-700 focus:outline-none focus:ring-4 focus:ring-primary-100" aria-describedby="berkas-jadwal-bantuan">
            <p id="berkas-jadwal-bantuan" class="mt-1 text-sm text-gray-600">Excel (.xlsx, .xls) atau .csv, paling besar 2 MB.</p>
        </div>
    </div>`,
    kaki: tombol({ label: 'Unggah dan periksa', ikon: 'upload', atr: { 'data-contoh-simpan': true } }),
});

const laciKode = laci({
    id: 'laci-kode',
    judul: 'Beri kode berurutan',
    isi: `<div class="space-y-4 p-4 sm:p-5">
        <p class="text-sm text-gray-600">Kode diberi menurut hari dan jam di tabel. Kode yang sudah ada diganti.</p>
        <div class="w-40"><label for="kode-awal" class="${LABEL}">Kode awal</label><input type="number" id="kode-awal" class="${ISIAN}" value="101" min="1" inputmode="numeric"></div>
    </div>`,
    kaki: tombol({ label: 'Beri kode', ikon: 'list-ordered', atr: { 'data-konfirmasi': 'Semua baris yang punya hari akan diberi kode baru berurutan menurut jadwal. Kode yang sudah ada diganti.', 'data-konfirmasi-judul': 'Beri kode?', 'data-konfirmasi-tombol': 'Beri kode', 'data-konfirmasi-jenis': 'utama' } }),
});

const butirUnduh = hari.flatMap(([, p, panjang]) => [
    { jenis: 'pdf', grup: panjang, teks: 'PDF ' + p },
    { jenis: 'jpg', grup: panjang, teks: 'Flyer JPG ' + p },
]).concat([{ jenis: 'excel', grup: 'Semua hari', teks: 'Excel semua hari' }]);

const kanan = kolomKanan({
    panduan: panduan([
        ['Tabel jadwal', '<p>Satu baris berisi satu babak di Hasil lomba, ditambah UPP, ISHOMA, dan komponen Trilomba. Babak tanpa hari belum tampil di halaman Jadwal. Status Selesai muncul sendiri setelah hasil nomornya diterbitkan.</p><p class="mt-1">Pilih harinya, ubah barisnya, lalu tekan Simpan jadwal. Yang tersimpan hanya hari yang tampil. Jam ditulis 24 jam, misalnya 07.00 atau 13.30.</p>'],
        ['Isi berurutan', '<p>Centang baris, satu sesi, satu hari, atau semua. Isi jam mulai pertama dan jedanya, lalu tekan tombolnya. Periksa hasilnya, lalu simpan.</p>'],
        ['Sesi lomba', '<p>Tiap hari boleh punya sesi berapa saja. Nomor sesi berlanjut ke hari berikutnya. Babak masuk sesi menurut jam mulainya.</p>'],
        ['Excel jadwal panitia', '<p>Kolom: tanggal, nomor heat, waktu mulai, nomor lomba, putra/putri, KU, dan babak. Hasil yang sudah diisi juri tidak berubah. Sesi, UPP, dan ISHOMA tidak dibaca dari Excel.</p>'],
        ['Beri kode', '<p>Kode dipakai pembawa acara, juri, dan lembar hasil. Babak putra dan putri dengan nomor, KU, babak, dan jam yang sama mendapat satu kode. Baris tanpa hari tidak diberi kode.</p>'],
    ]),
    ringkasan: `<div class="space-y-3 px-2 text-sm">
        <div class="rounded-lg border border-gray-200 bg-white p-3">
            <p class="font-semibold text-gray-900">Tampil untuk umum</p>
            <p class="mt-0.5 text-xs text-gray-600">Halaman Jadwal sedang terbuka di menu halaman depan.</p>
            <label for="tampil-jadwal" class="mt-2 inline-flex min-h-11 cursor-pointer items-center gap-3 xl:min-h-9">
                <input type="checkbox" id="tampil-jadwal" class="peer sr-only" checked data-contoh-sakelar>
                <span class="relative h-6 w-11 shrink-0 rounded-full bg-gray-300 transition-colors after:absolute after:start-[2px] after:top-[2px] after:size-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-primary-700 peer-checked:after:translate-x-full peer-focus-visible:ring-4 peer-focus-visible:ring-primary-300" aria-hidden="true"></span>
                <span class="text-sm font-semibold text-gray-900">Tampilkan halaman Jadwal</span>
            </label>
        </div>
        <dl class="grid grid-cols-3 gap-2 text-center">
            <div class="rounded-lg border border-gray-200 bg-white p-2"><dt class="text-xs text-gray-500">Babak</dt><dd class="text-lg font-bold text-gray-900 tabular-nums">18</dd></div>
            <div class="rounded-lg border border-gray-200 bg-white p-2"><dt class="text-xs text-gray-500">Berhari</dt><dd class="text-lg font-bold text-gray-900 tabular-nums">16</dd></div>
            <div class="rounded-lg border border-gray-200 bg-white p-2"><dt class="text-xs text-gray-500">Sesi</dt><dd class="text-lg font-bold text-gray-900 tabular-nums">7</dd></div>
        </dl>
        <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-3 text-yellow-900">
            <p class="flex items-center gap-2 font-semibold">${ikon('triangle-alert', 'size-4 shrink-0')}Langkah berikutnya</p>
            <ul class="mt-1 list-disc space-y-1 ps-5">
                <li>2 babak belum punya hari. <a href="#" class="font-semibold underline" data-contoh-tautan>Buka</a></li>
                <li>Sesi 2 Rabu: jam Estafet 4×100 m Mix KU 12 lebih awal dari baris sebelumnya. <a href="#" class="font-semibold underline" data-contoh-tautan>Buka</a></li>
                <li>UPP 3 Kamis belum berisi nomor lomba. <a href="#" class="font-semibold underline" data-contoh-tautan>Buka</a></li>
            </ul>
        </div>
    </div>`,
    tautan: daftarTautan([
        { html: menuUnduh({ label: 'Unduh jadwal', butir: butirUnduh, ukuran: 'kecil', blok: true }) },
        { label: 'Unduh buku (Dokumen & Cetak)', ikon: 'printer' },
        { label: 'Lihat halaman Jadwal', ikon: 'external-link', luar: false },
        { label: 'Denah venue (Halaman depan)', ikon: 'map' },
    ]),
});

export default halaman({
    judul: 'Jadwal pertandingan',
    jejak: ['Dasbor', 'Jadwal pertandingan'],
    aktif: 'jadwal',
    isi,
    kanan,
    bukaKanan: [{ slot: 'panduan', label: 'Panduan', ikon: 'book-open-text' }, { slot: 'ringkasan', label: 'Ringkasan', ikon: 'gauge' }],
    laciLain: laciSesi + laciImpor + laciKode,
    bilahSimpan: true,
});
