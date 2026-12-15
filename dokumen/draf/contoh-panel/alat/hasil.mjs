// Contoh 4: Isi hasil satu babak (K391 butir 2 dan 3, K396 butir 3; F18-11).
import { halaman, kolomKanan, submenu, panduan, daftarTautan, tombol, lencana, menuAksi, menuUnduh, KARTU, LABEL, ISIAN, ikon, esc } from './bantu.mjs';

const hasil = [
    [1, '1', '4', '1', '1003', 'Bagas Aditya Nugroho', 'SD Negeri 2 Contoh Jaya', '8,91', '', ''],
    [1, '2', '3', '2', '1015', 'Galang Prasetyo', 'SD Negeri 5 Sukarekaan', '9,05', '', ''],
    [1, '3', '5', '3', '1041', 'Yusuf Hakim', 'SD Negeri 1 Desa Rekaan', '9,12', '', ''],
    [1, '4', '2', '4', '1050', 'Fajar Ramadhan', 'SD Contoh Tunas Bangsa', '9,40', '', ''],
    [1, '', '6', '', '1052', 'Hendra Wijaya', 'MI Contoh Al Hikmah', '', 'DQ', 'TR16.8'],
    [1, '', '1', '', '1058', 'Irfan Hidayat', 'SD Rekaan Harapan', '', 'DNS', ''],
    [2, '1', '3', '1', '1007', 'Rafi Maulana Putra', 'SD Rekaan Harapan', '8,88', '', ''],
    [2, '2', '4', '2', '1012', 'Dimas Arya Saputra', 'MI Contoh Al Hikmah', '9,01', '', ''],
    [2, '3', '2', '3', '1061', 'Kevin Santoso', 'SD Negeri 3 Kota Contoh', '9,22', '', ''],
    [2, '4', '5', '4', '1064', 'Lutfi Hamdani', 'SD Negeri 2 Contoh Jaya', '9,35', '', ''],
    [2, '5', '6', '5', '1066', 'Naufal Pratama', 'SD Contoh Tunas Bangsa', '9,58', '', ''],
    [2, '6', '1', '6', '1070', 'Oki Firmansyah', 'SD Negeri 1 Desa Rekaan', '', '', ''],
];

const kotakAngka = 'kotak-angka-lapangan block w-14 rounded-lg border border-gray-300 bg-white p-2 text-center text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm';
const kotakTeks = 'block w-full min-w-20 rounded-lg border border-gray-300 bg-white p-2 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm';

const kolomKotak = [['peringkat', 'Per.', 'Peringkat'], ['lintasan', 'Lint.', 'Lintasan'], ['tiba', 'Tiba', 'Urutan tiba']];

const kepalaKolom = ([kunci, singkat]) => `<th scope="col" class="w-px px-2 py-2 whitespace-nowrap">
    <span class="flex items-center justify-center gap-0.5">${singkat}${menuAksi({
        nama: `Tindakan kolom ${singkat}`,
        kecil: true,
        butir: [
            ...(kunci === 'peringkat' ? [{ label: 'Isi peringkat dari prestasi', ikon: 'arrow-down-wide-narrow', atr: { 'data-contoh-isi-peringkat': true } }] : []),
            { label: `Kosongkan kolom ${singkat} di 2 heat`, ikon: 'eraser', bahaya: true, atr: { 'data-konfirmasi': `Kolom ${singkat} dikosongkan di semua heat babak ini (2 heat, 12 atlet). Tersimpan setelah Anda menekan Simpan hasil.`, 'data-konfirmasi-judul': `Kosongkan kolom ${singkat}?`, 'data-konfirmasi-tombol': 'Kosongkan kolom', 'data-aksi': 'kosongkan:' + kunci } },
        ],
    })}</span>
</th>`;

const barisHasil = (h, i) => {
    const [heat, per, lint, tiba, bib, nama, sekolah, prestasi, ket, pasal] = h;
    const id = 'h' + i;
    const nilai = { peringkat: per, lintasan: lint, tiba };
    return `<tr class="border-t border-gray-100 align-top${i > 0 && hasil[i - 1][0] !== heat ? ' border-t-2 border-t-gray-200' : ''}" data-baris-hasil>
        <td class="px-3 py-3 text-center font-semibold text-oranye-700 tabular-nums">${heat}</td>
        ${kolomKotak.map(([kunci, , panjang]) => `<td class="px-2 py-3"><label class="sr-only" for="${id}-${kunci}">${panjang} ${esc(nama)}</label><input type="text" inputmode="numeric" maxlength="3" autocomplete="off" class="${kotakAngka}" id="${id}-${kunci}" value="${nilai[kunci]}" data-kotak="${kunci}"></td>`).join('')}
        <td class="min-w-44 px-3 py-3"><span class="font-semibold text-gray-600">${bib}</span> <span class="font-semibold break-words text-gray-900">${esc(nama)}</span><span class="block text-sm break-words text-gray-600">${esc(sekolah)}</span></td>
        <td class="px-3 py-3"><label class="sr-only" for="${id}-prestasi">Prestasi ${esc(nama)}</label><input type="text" inputmode="decimal" class="kotak-prestasi ${kotakTeks}" id="${id}-prestasi" value="${prestasi}" placeholder="8,91"></td>
        <td class="w-32 px-3 py-3">
            <label class="sr-only" for="${id}-ket">Keterangan ${esc(nama)}</label>
            <select class="${kotakTeks}" id="${id}-ket" data-kotak="keterangan">${['', 'DNS', 'DNF', 'DQ'].map((k) => `<option value="${k}"${k === ket ? ' selected' : ''}>${k || '–'}</option>`).join('')}</select>
            <div class="mt-1"${ket === 'DQ' ? '' : ' hidden'} data-pasal><label class="sr-only" for="${id}-pasal">Pasal DQ ${esc(nama)}</label><input type="text" class="${kotakTeks}" id="${id}-pasal" value="${pasal}" maxlength="30" placeholder="Pasal DQ" autocomplete="off"></div>
        </td>
    </tr>`;
};

const alur = [
    ['Buat babak', 'Sudah', true],
    ['Bagi heat dan kunci', 'Sudah dikunci', true],
    ['Cetak lembar juri', 'Untuk juri di lapangan', null],
    ['Foto lembar juri', 'Unggah per heat', null],
    ['Isian wasit', '11 dari 12 terisi', false],
    ['Periksa', 'Tabel hasil di bawah', null],
    ['Terbitkan', 'Belum terbit', false],
    ['Susun babak berikut', 'Centang yang lolos', false],
];
const berikut = alur.findIndex((a) => a[2] === false);

const ringkasPanel = 'flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 [&::-webkit-details-marker]:hidden';
const lipat = (id, judul, ringkas, isi) => `<details class="group ${KARTU}" id="${id}">
    <summary class="${ringkasPanel}"><span><span class="block text-lg font-bold text-gray-900">${judul}</span><span class="block text-sm text-gray-600">${ringkas}</span></span>${ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open:rotate-180')}</summary>
    <div class="mt-4">${isi}</div>
</details>`;

const isi = `<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <div class="flex flex-wrap items-center gap-2">
        <h2 class="me-auto flex min-w-0 flex-wrap items-center gap-2 text-xl font-bold text-gray-900">Kode 101 · Penyisihan ${lencana('Belum terbit', 'kuning')}</h2>
        ${tombol({ label: 'Isian wasit', ikon: 'notebook-pen', varian: 'kedua', ukuran: 'kecil', href: '#', atr: { 'data-contoh-tautan': true } })}
        ${menuAksi({
            nama: 'Tindakan babak ini',
            butir: [
                { label: 'Atur peserta', ikon: 'users', href: '#peserta-babak', atr: { 'data-buka-lipatan': 'peserta-babak' } },
                { label: 'Jadwal babak', ikon: 'calendar-clock', href: '#jadwal-babak', atr: { 'data-buka-lipatan': 'jadwal-babak' } },
                { label: 'Ubah jenis babak', ikon: 'pencil', href: '#ubah-babak', atr: { 'data-buka-lipatan': 'ubah-babak' } },
                { label: 'Isi ulang dari babak sebelumnya', ikon: 'list-restart', href: '#peserta-babak', atr: { 'data-buka-lipatan': 'peserta-babak' } },
                { label: 'Kosongkan babak', ikon: 'eraser', bahaya: true, atr: { 'data-konfirmasi': 'Ada 12 atlet di babak ini. Semuanya dikeluarkan beserta prestasi, peringkat, heat, dan lintasannya; kunci daftar heat dibuka. Babak Penyisihan tetap ada tanpa peserta.', 'data-konfirmasi-judul': 'Kosongkan Penyisihan?', 'data-konfirmasi-tombol': 'Kosongkan babak' } },
                { label: 'Hapus babak', ikon: 'trash-2', bahaya: true, atr: { 'data-konfirmasi': 'Penyisihan 60 m Putra KU 10 dihapus beserta 12 atlet dan 10 hasilnya. Babak Final yang disusun dari babak ini tidak ikut terhapus.', 'data-konfirmasi-judul': 'Hapus Penyisihan?', 'data-konfirmasi-tombol': 'Hapus babak', 'data-konfirmasi-ketik': 'HAPUS' } },
            ],
        })}
    </div>

    <section class="${KARTU}" aria-labelledby="judul-alur">
        <h2 class="text-base font-bold text-gray-900" id="judul-alur">Alur isian</h2>
        <ol class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
            ${alur.map(([label, keadaan, selesai], i) => {
                const kini = i === berikut;
                return `<li${kini ? ' aria-current="step"' : ''}><a href="#" class="group flex h-full min-h-11 w-full items-start gap-2 rounded-lg border p-2 text-sm hover:border-gray-400 hover:bg-gray-50 ${kini ? 'border-gray-400 bg-gray-50' : 'border-gray-200 bg-white'}" data-contoh-tautan><span class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold ${selesai === true || kini ? 'bg-primary-900 text-white' : 'bg-gray-100 text-gray-700'}">${selesai === true ? ikon('check', 'size-3.5') : i + 1}</span><span class="min-w-0"><span class="block font-semibold text-gray-900 underline-offset-2 group-hover:underline">${label}</span><span class="${kini ? 'block' : 'hidden sm:block'} text-xs text-gray-600">${kini ? '<strong class="text-gray-900">Berikutnya.</strong> ' : ''}${keadaan}</span></span></a></li>`;
            }).join('')}
        </ol>
    </section>

    <section class="${KARTU}" aria-labelledby="judul-hasil">
        <form class="space-y-4" novalidate data-formulir-simpan data-label-simpan="Simpan hasil">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="me-auto text-lg font-bold text-gray-900" id="judul-hasil">Hasil babak</h2>
                <span hidden data-tanda-diubah>${lencana('Diubah', 'kuning')}</span>
                ${tombol({ label: 'Isi peringkat dari prestasi', ikon: 'arrow-down-wide-narrow', varian: 'kedua', ukuran: 'kecil', atr: { 'data-contoh-isi-peringkat': true } })}
            </div>
            <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm text-gray-700">
                    <caption class="sr-only">Hasil Penyisihan 60 m Putra KU 10, 2 heat</caption>
                    <thead class="bg-gray-50 text-xs font-semibold tracking-wide text-gray-700 uppercase">
                        <tr>
                            <th scope="col" class="w-px px-3 py-2 text-center whitespace-nowrap">Heat</th>
                            ${kolomKotak.map(kepalaKolom).join('')}
                            <th scope="col" class="px-3 py-2">Atlet</th>
                            <th scope="col" class="px-3 py-2">Prestasi</th>
                            <th scope="col" class="px-3 py-2">Ket.</th>
                        </tr>
                    </thead>
                    <tbody>${hasil.map(barisHasil).join('')}</tbody>
                </table>
            </div>
            <div class="flex flex-wrap gap-2">
                ${tombol({ label: 'Simpan hasil', ikon: 'save', tipe: 'submit' })}
            </div>
        </form>
    </section>

    ${lipat('peserta-babak', 'Peserta babak', '12 atlet dari 14 calon', `<p class="text-sm text-gray-600">Centang atlet yang ikut babak ini.</p><div class="mt-3 grid gap-x-4 sm:grid-cols-2">${hasil.slice(0, 6).map((h) => `<label class="inline-flex min-h-11 items-center gap-2 text-sm text-gray-900"><input type="checkbox" class="size-4 rounded border-gray-300 text-primary-700" checked><span><span class="font-semibold">${h[4]}</span> ${esc(h[5])} <span class="text-gray-600">${esc(h[6])}</span></span></label>`).join('')}</div><div class="mt-3">${tombol({ label: 'Simpan peserta', ikon: 'users', varian: 'kedua' })}</div>`)}
    ${lipat('jadwal-babak', 'Jadwal babak', 'Rabu, 9 Desember 2026 · 06.30 · Kode 101 · Lintasan utama', `<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"><div><label class="${LABEL}" for="jadwal-tanggal">Tanggal</label><input id="jadwal-tanggal" type="date" class="${ISIAN}" value="2026-12-09"></div><div><label class="${LABEL}" for="jadwal-jam">Jam mulai</label><input id="jadwal-jam" class="${ISIAN}" value="06.30"></div><div><label class="${LABEL}" for="jadwal-kode">Kode</label><input id="jadwal-kode" class="${ISIAN}" value="101"></div><div><label class="${LABEL}" for="jadwal-lokasi">Lokasi</label><input id="jadwal-lokasi" class="${ISIAN}" value="Lintasan utama"></div></div><div class="mt-3">${tombol({ label: 'Simpan jadwal babak', ikon: 'calendar-check', varian: 'kedua' })}</div>`)}
    ${lipat('ubah-babak', 'Ubah jenis babak', 'Penyisihan', `<div class="max-w-xs"><label class="${LABEL}" for="jenis-babak">Jenis babak</label><select id="jenis-babak" class="${ISIAN}"><option selected>Penyisihan</option><option>Semi final</option><option>Final</option></select></div><div class="mt-3">${tombol({ label: 'Simpan babak', ikon: 'save', varian: 'kedua' })}</div>`)}
</div>`;

const kanan = kolomKanan({
    submenu: submenu([['Babak 60 m Putra KU 10', [
        { label: 'Penyisihan', ikon: 'list-ordered', aktif: true, angka: '12' },
        { label: 'Final', ikon: 'trophy', angka: '8' },
    ]]]),
    panduan: panduan([
        ['Cara mengisi', '<p>Prestasi waktu: makin kecil makin baik; ditulis <strong>8,91</strong> (di bawah 1 menit) atau <strong>01\'09"71</strong>.</p><p class="mt-1">Isi hasil dari rekap wasit: peringkat, lintasan, urutan tiba, dan prestasi. Isi peringkat dari prestasi membantu mengurutkan peringkat; periksa hasilnya, karena peringkat yang disimpan adalah keputusan wasit. Peringkat yang sama boleh.</p>'],
        ['Kode keterangan', '<dl class="grid grid-cols-[3rem_1fr] gap-x-2 gap-y-1"><dt class="font-semibold text-gray-900">DNS</dt><dd>tidak start</dd><dt class="font-semibold text-gray-900">DNF</dt><dd>tidak finis</dd><dt class="font-semibold text-gray-900">DQ</dt><dd>diskualifikasi; kotak Pasal DQ muncul, tulis pasalnya bila ada, misalnya TR16.8</dd></dl><p class="mt-1">Peringkat peserta berketerangan dikosongkan saat disimpan. Pasal yang sudah tersimpan tetap ada walau keterangan diganti.</p>'],
        ['Kosongkan kolom', '<p>Tombol ⋮ di judul kolom Per., Lint., dan Tiba mengosongkan kolom itu di semua heat. Tersimpan setelah Simpan hasil.</p>'],
    ]),
    ringkasan: `<div class="space-y-2 px-2 text-sm">
        <dl class="grid grid-cols-3 gap-2 text-center">
            <div class="rounded-lg border border-gray-200 bg-white p-2"><dt class="text-xs text-gray-500">Atlet</dt><dd class="text-lg font-bold text-gray-900 tabular-nums">12</dd></div>
            <div class="rounded-lg border border-gray-200 bg-white p-2"><dt class="text-xs text-gray-500">Terisi</dt><dd class="text-lg font-bold text-gray-900 tabular-nums">11</dd></div>
            <div class="rounded-lg border border-gray-200 bg-white p-2"><dt class="text-xs text-gray-500">Heat</dt><dd class="text-lg font-bold text-gray-900 tabular-nums">2</dd></div>
        </dl>
        <ul class="space-y-1.5 text-gray-700">
            <li class="flex items-center gap-2">${lencana('Belum terbit', 'kuning')}<span>isian belum tampil untuk umum</span></li>
            <li class="flex items-center gap-2">${lencana('Dikunci', 'hijau', 'lock')}<span>daftar heat 2 heat</span></li>
            <li>1 DNS, 1 DQ, 1 prestasi kosong (Heat 2, Oki Firmansyah)</li>
            <li>Lolos ke Final: 3 teratas tiap heat (Q) dan 2 waktu terbaik (q)</li>
        </ul>
    </div>`,
    tautan: daftarTautan([
        { html: menuUnduh({ label: 'Lembar juri', namaAksesibel: 'Cetak lembar juri', ikonTombol: 'printer', ukuran: 'kecil', blok: true, butir: [{ jenis: 'pdf', teks: 'Lembar juri 2 heat' }] }) },
        { label: 'Foto lembar juri', ikon: 'camera' },
        { label: 'Heat dan lintasan', ikon: 'list-ordered' },
        { label: 'Semua hasil urut terbaik', ikon: 'arrow-down-wide-narrow' },
        { label: 'Unduh buku (Dokumen & Cetak)', ikon: 'printer' },
    ]),
});

export default halaman({
    judul: 'Penyisihan 60 m Putra KU 10',
    jejak: ['Dasbor', 'Hasil lomba', '60 m Putra KU 10', 'Penyisihan'],
    aktif: 'hasil',
    isi,
    kanan,
    bukaKanan: [{ slot: 'panduan', label: 'Panduan', ikon: 'book-open-text' }, { slot: 'ringkasan', label: 'Ringkasan', ikon: 'gauge' }],
    bilahSimpan: true,
});
