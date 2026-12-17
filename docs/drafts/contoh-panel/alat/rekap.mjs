// Contoh 3: Rekap bertingkat jelas (K388, K389; F18-14).
import { halaman, kolomKanan, submenu, panduan, daftarTautan, tombol, tabGaris, segmen, menuUnduh, KARTU, ikon, esc } from './bantu.mjs';

const pilih = 'block min-h-11 w-full min-w-0 rounded-lg border border-gray-300 bg-white py-1.5 ps-3 pe-8 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm lg:min-h-9';
const labelKecil = 'mb-1 block text-xs font-semibold text-gray-700';

const baris = [
    ['KU 10', '60 m Putra', '1003', 'Bagas Aditya Nugroho', '3141592601', 'SD Negeri 2 Contoh Jaya', 'Kudus', 'lunas'],
    ['KU 10', '60 m Putra', '1007', 'Rafi Maulana Putra', '3141592602', 'SD Rekaan Harapan', 'Jepara', 'lunas'],
    ['KU 10', '60 m Putra', '1012', 'Dimas Arya Saputra', '3141592603', 'MI Contoh Al Hikmah', 'Kudus', 'menunggu'],
    ['KU 10', '60 m Putra', '1015', 'Galang Prasetyo', '3141592604', 'SD Negeri 5 Sukarekaan', 'Pati', 'lunas'],
    ['KU 10', '60 m Putri', '1021', 'Nadia Putri Lestari', '3141592605', 'SD Negeri 2 Contoh Jaya', 'Kudus', 'lunas'],
    ['KU 10', '60 m Putri', '1024', 'Alya Zahra Ramadhani', '3141592606', 'SD Rekaan Harapan', 'Jepara', 'menunggu'],
    ['KU 10', '60 m Putri', '1030', 'Keisha Anindya', '3141592607', 'SD Contoh Tunas Bangsa', 'Demak', 'lunas'],
    ['KU 10', 'Lompat Jauh Putra', '1003', 'Bagas Aditya Nugroho', '3141592601', 'SD Negeri 2 Contoh Jaya', 'Kudus', 'lunas'],
    ['KU 10', 'Lompat Jauh Putra', '1041', 'Yusuf Hakim', '3141592608', 'SD Negeri 1 Desa Rekaan', 'Kudus', 'lunas'],
    ['KU 10', 'Lompat Jauh Putri', '1024', 'Alya Zahra Ramadhani', '3141592606', 'SD Rekaan Harapan', 'Jepara', 'menunggu'],
];

const lencanaStatus = (s) => s === 'lunas'
    ? '<span class="inline-flex items-center gap-1.5 rounded-md border border-gray-200 bg-white px-2 py-0.5 text-xs font-medium whitespace-nowrap text-gray-700" data-lencana="hijau"><span class="size-1.5 shrink-0 rounded-full bg-green-600" aria-hidden="true"></span>Lunas</span>'
    : '<span class="inline-flex items-center gap-1.5 rounded-md border border-gray-200 bg-white px-2 py-0.5 text-xs font-medium whitespace-nowrap text-gray-700" data-lencana="kuning"><span class="size-1.5 shrink-0 rounded-full bg-yellow-400" aria-hidden="true"></span>Menunggu</span>';

const th = 'px-4 py-3 whitespace-nowrap';
const tabel = `<div class="relative overflow-x-auto rounded-xl border border-gray-200">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 p-3">
        <div class="flex items-center gap-2 text-sm text-gray-700"><label for="panjang" class="whitespace-nowrap">Tampilkan</label><select id="panjang" class="${pilih} !w-auto"><option>10</option><option>25</option><option>50</option></select></div>
        <div class="relative w-full sm:w-64"><label for="cari-tabel" class="sr-only">Cari di tabel</label><span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-gray-500">${ikon('search', 'size-4')}</span><input id="cari-tabel" type="search" placeholder="Cari nama, BIB, sekolah…" class="block min-h-11 w-full rounded-lg border border-gray-300 bg-white ps-9 text-sm text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 lg:min-h-9" data-cari-tabel></div>
    </div>
    <table class="w-full text-left text-sm text-gray-700" id="tabel-rekap">
        <caption class="sr-only">Rekap Peserta per Nomor Lomba</caption>
        <thead class="bg-gray-50 text-xs font-semibold tracking-wide text-gray-700 uppercase"><tr>
            <th scope="col" class="${th} w-px text-end">No</th><th scope="col" class="${th}">Kelompok umur</th><th scope="col" class="${th}">Nomor lomba</th><th scope="col" class="${th} text-end">BIB</th><th scope="col" class="${th}">Nama</th><th scope="col" class="${th}">NISN</th><th scope="col" class="${th}">Sekolah</th><th scope="col" class="${th}">Kabupaten</th><th scope="col" class="${th}">Status</th>
        </tr></thead>
        <tbody>
            ${baris.map((b, i) => `<tr class="border-t border-gray-100 hover:bg-gray-50" data-status="${b[7]}" data-baris-rekap><td class="w-px px-4 py-3 text-end whitespace-nowrap text-gray-500" data-no>${i + 1}</td><td class="px-4 py-3 whitespace-nowrap">${b[0]}</td><td class="px-4 py-3 whitespace-nowrap">${esc(b[1])}</td><td class="px-4 py-3 text-end tabular-nums">${b[2]}</td><td class="px-4 py-3 font-medium text-gray-900">${esc(b[3])}</td><td class="px-4 py-3 tabular-nums">${b[4]}</td><td class="min-w-48 px-4 py-3">${esc(b[5])}</td><td class="px-4 py-3">${b[6]}</td><td class="px-4 py-3">${lencanaStatus(b[7])}</td></tr>`).join('')}
        </tbody>
    </table>
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 p-3">
        <p class="text-sm text-gray-600" data-info-tabel>Menampilkan 1–10 dari 1.284 baris</p>
        <div class="flex items-center gap-1">${['Sebelumnya', '1', '2', '3', '…', '129', 'Berikutnya'].map((t) => `<button type="button" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border px-3 text-sm font-semibold lg:min-h-9 ${t === '1' ? 'border-primary-900 bg-primary-900 text-white' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-100'} ${['2', '3', '…', '129'].includes(t) ? 'max-sm:hidden' : ''}"${t === 'Sebelumnya' ? ' disabled' : ''}>${t}</button>`).join('')}</div>
    </div>
</div>`;

const isi = `<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <section class="${KARTU} space-y-4" aria-labelledby="judul-rekap">
        <div class="flex flex-wrap items-center gap-3">
            <h2 id="judul-rekap" class="me-auto text-lg font-bold text-gray-900">Peserta per Nomor Lomba</h2>
            ${menuUnduh({ namaAksesibel: 'Unduh rekap Peserta per Nomor Lomba', butir: [{ jenis: 'excel', teks: 'Excel' }, { jenis: 'pdf', teks: 'PDF' }] })}
        </div>

        <form class="space-y-3" role="search" aria-label="Saring rekap" data-saringan>
            <div class="flex flex-wrap items-end gap-3">
                <div><span class="${labelKecil}" id="label-status">Status pembayaran</span>${segmen({ label: 'Status pembayaran', atr: { 'aria-labelledby': 'label-status', 'data-segmen-status': true }, butir: [{ label: 'Semua', angka: '1.284', aktif: true, atr: { 'data-nilai': '' } }, { label: 'Lunas', angka: '1.201', atr: { 'data-nilai': 'lunas' } }, { label: 'Menunggu', angka: '83', atr: { 'data-nilai': 'menunggu' } }] })}</div>
                <div class="min-w-36 flex-1 sm:flex-none"><label class="${labelKecil}" for="saring-ku">Kelompok umur</label><select id="saring-ku" class="${pilih}"><option>Semua kelompok umur</option><option selected>KU 10</option><option>KU 12</option></select></div>
                <div class="min-w-48 flex-1 sm:flex-none"><label class="${labelKecil}" for="saring-nomor">Nomor lomba</label><select id="saring-nomor" class="${pilih}"><option>Semua nomor lomba</option><option>60 m Putra</option><option>60 m Putri</option></select></div>
                <div class="flex items-center gap-1">
                    ${tombol({ label: 'Saringan lanjutan', ikon: 'list-filter-plus', varian: 'hantu', atr: { 'aria-expanded': 'false', 'aria-controls': 'saringan-lanjutan', 'data-buka-saringan-lanjutan': true } })}
                    ${tombol({ label: 'Hapus saringan', ikon: 'circle-x', varian: 'hantu', tipe: 'reset' })}
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 sm:grid-cols-3" id="saringan-lanjutan" hidden>
                <div><label class="${labelKecil}" for="saring-kab">Kabupaten/Kota</label><select id="saring-kab" class="${pilih}"><option>Semua kabupaten</option><option>Kudus</option><option>Jepara</option></select></div>
                <div><label class="${labelKecil}" for="saring-jenjang">Jenjang</label><select id="saring-jenjang" class="${pilih}"><option>Semua jenjang</option><option>SD</option><option>MI</option></select></div>
                <div class="col-span-2 sm:col-span-1"><label class="${labelKecil}" for="saring-jk">Jenis kelamin</label><select id="saring-jk" class="${pilih}"><option>Putra dan Putri</option><option>Putra</option><option>Putri</option></select></div>
            </div>
        </form>

        ${tabel}
    </section>
</div>`;

const angka = (label, nilai, namaIkon) => `<div class="rounded-lg border border-gray-200 bg-white p-2.5"><dt class="flex items-center gap-1.5 text-xs font-medium text-gray-600">${ikon(namaIkon, 'size-3.5 shrink-0 text-gray-500')}${label}</dt><dd class="mt-0.5 text-xl font-bold tracking-tight text-gray-900 tabular-nums">${nilai}</dd></div>`;

const kanan = kolomKanan({
    submenu: submenu([['Jenis rekap', [
        { label: 'Peserta per Nomor Lomba', ikon: 'list', aktif: true },
        { label: 'Atlet Unik', ikon: 'user-round' },
        { label: 'Tim Beregu', ikon: 'users' },
        { label: 'Per Sekolah', ikon: 'landmark' },
        { label: 'Per Kelompok Umur', ikon: 'layers' },
        { label: 'Keuangan', ikon: 'wallet' },
    ]]]),
    panduan: panduan([
        ['Rekap ini', '<p>Satu baris untuk satu atlet di satu nomor lomba. Atlet yang ikut tiga nomor muncul tiga kali.</p>'],
        ['Saringan', '<p>Pilih Semua, Lunas, atau Menunggu untuk status pembayaran. Saringan lanjutan berisi kabupaten, jenjang, dan jenis kelamin.</p>'],
        ['Tabel dan unduhan', '<p>Klik judul kolom untuk mengurutkan. Pencarian mencocokkan semua kolom teks. Excel dan PDF memuat semua baris yang cocok dengan saringan dan pencarian, dengan urutan yang sama, tanpa batas halaman.</p>'],
        ['Atlet unik dan entri', '<p>Satu atlet dihitung sekali walau ikut beberapa nomor. Entri nomor lomba menghitung setiap nomor yang diikuti atlet.</p>'],
    ]),
    ringkasan: `<div class="space-y-2 px-2">
        <p class="text-xs text-gray-500">Menurut status Semua</p>
        <dl class="grid grid-cols-2 gap-2">${angka('Atlet unik', '612', 'user-round')}${angka('Entri nomor', '1.284', 'list-checks')}${angka('Putra', '318', 'user')}${angka('Putri', '294', 'user-round')}</dl>
        <ul class="space-y-1 text-sm text-gray-700" aria-label="Atlet unik per kelompok umur">
            ${[['KU 8', 98, 176], ['KU 10', 164, 352], ['KU 12', 151, 330], ['KU 15', 127, 268], ['KU 18', 72, 158]].map(([k, a, e]) => `<li class="flex items-baseline justify-between gap-2 rounded-md px-1 py-0.5"><span class="font-semibold text-gray-900">${k}</span><span class="text-end tabular-nums">${a} atlet · ${e} entri</span></li>`).join('')}
        </ul>
    </div>`,
    tautan: daftarTautan([
        { html: menuUnduh({ label: 'Rekap gabungan', namaAksesibel: 'Unduh rekap gabungan', ikonTombol: 'layers', ukuran: 'kecil', blok: true, butir: [{ jenis: 'excel', teks: 'Excel semua rekap' }] }) },
        { label: 'Pendaftaran', ikon: 'inbox' },
        { label: 'Rekap juara', ikon: 'medal' },
    ]),
});

export default halaman({
    judul: 'Rekap',
    jejak: ['Dasbor', 'Rekap', 'Peserta per Nomor Lomba'],
    aktif: 'rekap',
    tabAtas: tabGaris({ label: 'Halaman Rekap', butir: [{ label: 'Rekap', aktif: true }, { label: 'Sekolah per KU', pendek: 'Per KU', atr: { 'data-contoh-tautan': true } }, { label: 'Analitik', atr: { 'data-contoh-tautan': true } }] }),
    isi,
    kanan,
    bukaKanan: [{ slot: 'submenu', label: 'Menu bagian ini', ikon: 'list' }, { slot: 'panduan', label: 'Panduan', ikon: 'book-open-text' }],
});
