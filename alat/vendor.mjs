// Menyalin berkas jadi pustaka tampilan dari node_modules ke public/aset/vendor/
// (K140, K141). Hasilnya di-commit supaya server produksi tidak butuh Node.
// Jalankan: npm run vendor
import { cpSync, mkdirSync, rmSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { inflateSync } from 'node:zlib';

const akar = new URL('..', import.meta.url).pathname;
const nm = (j) => join(akar, 'node_modules', j);
const tujuan = (j) => join(akar, 'public/aset/vendor', j);

const salinan = [
    // JS komponen Flowbite yang dipasang templat Pro (carousel, laci, modal, dropdown, tab, tooltip,
    // akordeon, pemilih tanggal); pemilih tanggal sudah termasuk di flowbite.min.js.
    ['flowbite/dist/flowbite.min.js', 'flowbite/flowbite.min.js'],
    ['flowbite/LICENSE.md', 'flowbite/LICENSE-flowbite.md'],
    // Pemilih tanggal Flowbite termasuk di flowbite.min.js; panel admin memakai `js/pilih-tanggal.js` (K89, F9-17).
    ['flowbite-datepicker/LICENSE', 'flowbite/LICENSE-flowbite-datepicker'],
    // Three.js: modul ES; three.module.min.js mengimpor three.core.min.js dari folder yang sama.
    ['three/build/three.module.min.js', 'three/three.module.min.js'],
    ['three/build/three.core.min.js', 'three/three.core.min.js'],
    ['three/LICENSE', 'three/LICENSE'],
    // Huruf Inter (OFL), huruf templat Flowbite Pro, disimpan lokal.
    ['@fontsource-variable/inter/files/inter-latin-wght-normal.woff2', 'inter/inter-latin-wght-normal.woff2'],
    ['@fontsource-variable/inter/files/inter-latin-ext-wght-normal.woff2', 'inter/inter-latin-ext-wght-normal.woff2'],
    ['@fontsource-variable/inter/LICENSE', 'inter/LICENSE'],
    ['lucide-static/LICENSE', 'lucide/LICENSE'],
    // Huruf judul Barlow Condensed (OFL, K155, F10-05): berat 600 dan 800, tegak dan miring, latin dan latin-ext.
    ...['latin', 'latin-ext'].flatMap((subset) => ['600', '800'].flatMap((berat) => ['normal', 'italic'].map((gaya) => {
        const nama = `barlow-condensed-${subset}-${berat}-${gaya}.woff2`;
        return [`@fontsource/barlow-condensed/files/${nama}`, `barlow-condensed/${nama}`];
    }))),
    ['@fontsource/barlow-condensed/LICENSE', 'barlow-condensed/LICENSE'],
    // Huruf lembar resmi Courier Prime (OFL, K274, K286): lisensinya; TTF-nya dibuat di bawah.
    ['@fontsource/courier-prime/LICENSE', 'courier-prime/LICENSE'],
    // jsQR (Apache-2.0, K195, F12-01): pembaca kode QR cadangan di halaman Daftar ulang bila peramban
    // tidak punya BarcodeDetector; dimuat lokal lewat <script src>, tanpa CDN.
    ['jsqr/dist/jsQR.js', 'jsqr/jsQR.js'],
    ['jsqr/LICENSE', 'jsqr/LICENSE'],
];

for (const folder of ['three', 'inter', 'barlow-condensed', 'courier-prime', 'jsqr']) {
    rmSync(tujuan(folder), { recursive: true, force: true });
}

for (const [dari, ke] of salinan) {
    mkdirSync(dirname(tujuan(ke)), { recursive: true });
    cpSync(nm(dari), tujuan(ke));
}

// Barlow Condensed 800 sebagai TTF untuk nomor atlet (BIB) cetak (K198): GD dan mPDF
// tidak membaca WOFF/WOFF2, jadi WOFF 1.0 dari fontsource dibongkar menjadi TTF utuh
// (tabel sama persis, hanya dikembalikan dari zlib).
writeFileSync(
    tujuan('barlow-condensed/barlow-condensed-latin-800-normal.ttf'),
    woffKeTtf(readFileSync(nm('@fontsource/barlow-condensed/files/barlow-condensed-latin-800-normal.woff'))),
);

// Courier Prime 400 dan 700 sebagai TTF untuk lembar resmi mPDF (lembar juri, K286).
for (const berat of ['400', '700']) {
    writeFileSync(
        tujuan(`courier-prime/courier-prime-latin-${berat}-normal.ttf`),
        woffKeTtf(readFileSync(nm(`@fontsource/courier-prime/files/courier-prime-latin-${berat}-normal.woff`))),
    );
}

const versi = (p) => JSON.parse(readFileSync(nm(p + '/package.json'), 'utf8')).version;
writeFileSync(
    tujuan('VERSI-TAMPILAN.txt'),
    ['flowbite', 'flowbite-datepicker', 'three', '@fontsource-variable/inter', '@fontsource/barlow-condensed', '@fontsource/courier-prime', 'lucide-static', 'tailwindcss', 'jsqr']
        .map((p) => `${p} ${versi(p)}`)
        .join('\n') + '\n',
);

console.log('Pustaka tampilan disalin ke public/aset/vendor/.');

/**
 * WOFF 1.0 menjadi TTF/OTF (sfnt): tabel diurutkan menurut tag, dikembalikan
 * dari zlib bila dikompres, dan diratakan ke kelipatan 4 bita.
 */
function woffKeTtf(woff) {
    if (woff.toString('latin1', 0, 4) !== 'wOFF') {
        throw new Error('Berkas huruf bukan WOFF 1.0.');
    }

    const jumlah = woff.readUInt16BE(12);
    const tabel = [];

    for (let i = 0; i < jumlah; i++) {
        const awal = 44 + i * 20;
        const tag = woff.toString('latin1', awal, awal + 4);
        const letak = woff.readUInt32BE(awal + 4);
        const panjangKompres = woff.readUInt32BE(awal + 8);
        const panjangAsli = woff.readUInt32BE(awal + 12);
        const ceksum = woff.readUInt32BE(awal + 16);
        const mentah = woff.subarray(letak, letak + panjangKompres);
        const isi = panjangKompres < panjangAsli ? inflateSync(mentah) : mentah;

        if (isi.length !== panjangAsli) {
            throw new Error(`Tabel huruf ${tag} rusak.`);
        }

        tabel.push({ tag, ceksum, isi });
    }

    tabel.sort((a, b) => (a.tag < b.tag ? -1 : 1));
    const pangkat = Math.floor(Math.log2(jumlah));
    const kepala = Buffer.alloc(12 + 16 * jumlah);
    kepala.writeUInt32BE(woff.readUInt32BE(4), 0);
    kepala.writeUInt16BE(jumlah, 4);
    kepala.writeUInt16BE(2 ** pangkat * 16, 6);
    kepala.writeUInt16BE(pangkat, 8);
    kepala.writeUInt16BE(jumlah * 16 - 2 ** pangkat * 16, 10);

    const badan = [];
    let letak = kepala.length;

    tabel.forEach(({ tag, ceksum, isi }, i) => {
        const awal = 12 + i * 16;
        kepala.write(tag, awal, 'latin1');
        kepala.writeUInt32BE(ceksum, awal + 4);
        kepala.writeUInt32BE(letak, awal + 8);
        kepala.writeUInt32BE(isi.length, awal + 12);
        const isian = Buffer.alloc((4 - (isi.length % 4)) % 4);
        badan.push(isi, isian);
        letak += isi.length + isian.length;
    });

    return Buffer.concat([kepala, ...badan]);
}
