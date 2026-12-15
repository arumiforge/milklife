// Bangun contoh tampilan F18-04: menulis halaman HTML statis di
// `dokumen/draf/contoh-panel/` lalu CSS-nya (`aset/panel.css`) dengan Tailwind
// dari CSS panel yang sama (`aset/sumber.css` mengimpor
// `public/aset/tailwind/masukan.css`). `tw.css` panel tidak masuk git (K211),
// jadi contoh membawa salinan CSS-nya sendiri.
//
// Jalankan dari akar repo: node dokumen/draf/contoh-panel/alat/bangun.mjs
import { writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { join } from 'node:path';

import indeks from './indeks.mjs';
import pengaturan from './pengaturan.mjs';
import jadwal from './jadwal.mjs';
import rekap from './rekap.mjs';
import hasil from './hasil.mjs';

const folder = new URL('..', import.meta.url).pathname;
const akar = new URL('../../../../', import.meta.url).pathname;

const halaman = {
    'index.html': indeks,
    'pengaturan-aturan-klasemen.html': pengaturan,
    'jadwal-pertandingan.html': jadwal,
    'rekap.html': rekap,
    'isi-hasil.html': hasil,
};

for (const [nama, isi] of Object.entries(halaman)) {
    writeFileSync(join(folder, nama), isi);
}

execFileSync(join(akar, 'node_modules/.bin/tailwindcss'), ['-i', join(folder, 'aset/sumber.css'), '-o', join(folder, 'aset/panel.css'), '--minify'], { cwd: akar, stdio: 'inherit' });
console.log('Selesai: ' + Object.keys(halaman).join(', ') + ', aset/panel.css');
