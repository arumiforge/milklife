// Uji tampilan videotron (F9-13, K141, F11-09, K173; gaya slide panitia
// F15-23, K296) dengan Playwright (Chromium).
//
// Menyajikan public/ lewat server Node kecil dengan CSP seketat aplikasi
// (Config/ContentSecurityPolicy.php), memuat kerangka yang sama dengan
// app/Views/layar/index.php berisi data karangan yang panjang: papan putar
// (/layar/putar) dan tampilan tetap (/layar/<jenis>/…: hasil lari dengan DNF,
// daftar atlet 6 orang, hasil beregu, hasil lapangan, klasemen, kosong). Untuk
// setiap ukuran layar semua slide dibuka dan diperiksa:
// - slide berasio 16:9 di tengah layar (tidak meregang), 8 bilah dengan
//   kotak kanan bila 7–8 baris atau kosong (Daftar atlet tanpa kotak, K365); 1–6 baris hanya bilah berisi,
//   lebih tinggi, tanpa bilah kosong (F17-33, K359); kolom peringkat sempit;
//   semua sel bilah satu slide satu ukuran dan satu tebal huruf, teks
//   panjang turun baris dan hanya bilahnya yang meninggi, tanpa elipsis;
//   panel tepat di bawah kepala di semua slide (tidak ke tengah);
//   beregu tanpa kolom anggota; tanpa baris judul kolom di semua slide;
// - tidak ada teks yang keluar dari slide, terpotong, atau saling tindih;
// - huruf tidak lebih kecil dari batas baca (7,5 px, atau 1,9 % tinggi slide di layar kecil);
// - tanpa galat konsol dan tanpa pelanggaran CSP.
// Lalu tampilan tetap (seperti slide, F15-19, K280; gaya K296): judul satu baris
// tanpa heat dan pil, heat kecil tipis berblok biru tua di bawah judul (K359), kotak kosong di
// bilah sisa, Daftar atlet tanpa kolom kotak (K365), sedikit baris tanpa bilah kosong, DNF merah
// tanpa Q dan CR, tidak berganti sendiri, data baru tidak memindah slide,
// tampilan kosong berkepala lengkap dengan keterangan besar; rangkaian hasil
// satu hari (/layar/hari, F17-06, K335): tombol remote presentasi, transisi
// (keluar dari bawah ke atas, masuk dari atas ke bawah, K359),
// jeda P, dan ?putar=0; pilihan rasio
// (`data-rasio`) dan `?rasio=`; pratinjau `?pratinjau=1` tanpa pengambilan
// berkala; daftar `/layar` ringkas (F15-28, K301): tanpa bingkai saat dibuka
// dan digulir, tab hari, cari, dan Pratinjau per acara yang memasang dan
// melepas bingkai, satu acara sekaligus. Terakhir satu uji lama berjalan: ribuan pergantian
// slide dan pembaruan data tanpa jumlah elemen dan memori JS yang terus naik.
//
// Jalankan: npm run uji:layar   (atau node alat/uji-layar.mjs)
// Tangkapan layar: LAYAR_GAMBAR=/folder npm run uji:layar
// Butuh Chromium Playwright, atau Chrome lain lewat CHROMIUM_PATH (di CI: Chrome bawaan runner).
import { existsSync } from 'node:fs';
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { extname, join, normalize } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const akar = new URL('..', import.meta.url).pathname;
const publik = join(akar, 'public');

export const UKURAN = [
    [3840, 2160], [1920, 1080], [1280, 720], [1024, 768],
    [3840, 1080], [1920, 480], [1080, 1920], [512, 256],
];

const CSP = [
    "default-src 'self'", "script-src 'self'", "style-src 'self'", "style-src-attr 'self'",
    "img-src 'self' data: blob:", "connect-src 'self'", "font-src 'self'", "object-src 'none'", "base-uri 'self'",
    "frame-src 'self'", "frame-ancestors 'self'",
].join('; ');

// ---------- Data karangan (nama, sekolah, NISN tidak ada yang asli) ----------
export function dataUji(versi = 'uji-1') {
    const namaDepan = ['Bagas', 'Citra', 'Dimas', 'Eka', 'Fajar', 'Gita', 'Hendra', 'Intan', 'Joko', 'Kartika', 'Lukas', 'Maya', 'Nanda', 'Oki', 'Putri', 'Raka'];
    const namaBelakang = ['Karangan', 'Rekaan Sejahtera', 'Contoh', 'Andai Wijayakusuma Permatasari', 'Fiksi'];
    const sekolah = ['SD KARANGAN MAJU 1 KUDUS', 'SD NEGERI REKAAN BERSINAR HARAPAN BANGSA KECAMATAN CONTOH', 'MI CONTOH', 'SD FIKSI', 'SMP KARANGAN TERPADU', 'SMA REKAAN'];
    const hasil = [];
    const nomor = ['Lari 60 m putra', 'Lompat jauh tanpa awalan putri', 'Kanga\'s Escape mixed', 'Trilomba putra', 'Lari 4 × 50 m estafet putri', 'Turbo Throw putra'];
    nomor.forEach((n, i) => {
        const beregu = n.includes('Kanga') || n.includes('estafet');
        const jumlah = [16, 24, 8, 30, 12, 3][i];
        hasil.push({
            id: i + 1, nomor: n, kelompok_umur: 'KU ' + (10 + (i % 3) * 2), babak: i === 2 ? 'Penyisihan · Heat 2' : 'Final',
            judul_slide: 'Hasil ' + n.replace(/ (putra|putri|mixed)$/, '') + ' - ' + (n.match(/(putra|putri|mixed)$/)?.[0] || '') + ' KU ' + (10 + (i % 3) * 2) + (i === 2 ? ' Penyisihan' : ' Final'),
            beregu, satuan: n.includes('Lompat') || n.includes('Throw') ? 'm' : n.includes('Trilomba') ? 'poin' : '',
            baris: Array.from({ length: jumlah }, (_, j) => ({
                peringkat: j === jumlah - 1 ? null : j + 1,
                nama: beregu ? sekolah[j % sekolah.length] + (j > 5 ? ' – Regu B' : '') : namaDepan[j % namaDepan.length] + ' ' + namaBelakang[(j + i) % namaBelakang.length],
                sekolah: sekolah[(j + i) % sekolah.length],
                nomor_dada: beregu ? null : String(1000 + j * 7 + i),
                // Anggota regu tetap di data karangan: layar tidak boleh menampilkannya (F17-33, K359).
                anggota: beregu ? [0, 1, 2, 3].map((k) => namaDepan[(j + k) % namaDepan.length] + ' ' + namaBelakang[(j + k + i) % namaBelakang.length]) : [],
                prestasi: j === jumlah - 1 ? '' : n.includes('Trilomba') ? String(2400 - j * 37) : n.includes('estafet') ? '01\'0' + (j % 10) + '"2' + (j % 10) : (9 + j / 10).toFixed(2).replace('.', ','),
                keterangan: j === jumlah - 1 ? 'DNS' : null,
            })),
        });
    });
    const klasemen = [['ku-1-2', 'KU 8 dan KU 10', 14], ['ku-3', 'KU 12', 6], ['ku-4', 'KU 15', 3]];
    const juara_umum = klasemen.map(([kunci, label, n]) => ({
        kunci, label, judul_slide: 'Klasemen juara umum ' + label,
        baris: Array.from({ length: n }, (_, j) => ({
            peringkat: j + 1, juara_umum: j < 3 ? j + 1 : null, sekolah: sekolah[j % sekolah.length] + (j > 5 ? ' ' + j : ''),
            emas: Math.max(0, 9 - j), perak: (j * 3) % 7, perunggu: (j * 5) % 6, jumlah: 20 - j,
        })),
    }));
    const babak = (j, hari) => ({
        id: j + 1, nomor: nomor[j % nomor.length], kelompok_umur: 'KU ' + (10 + (j % 3) * 2), babak: j % 4 === 0 ? 'Final' : 'Penyisihan · Heat ' + ((j % 3) + 1),
        hari, jam: String(8 + Math.floor(j / 3)).padStart(2, '0') + '.' + ['00', '20', '40'][j % 3], lokasi: ['Lintasan utama', 'Bak lompat timur', 'Area lempar'][j % 3],
    });
    return {
        versi,
        acara: { nama: 'MilkLife Athletics Challenge', seri_tahun: 'Seri 2 – 2026' },
        pengaturan: { isi: ['hasil', 'juara_umum', 'berlangsung', 'jadwal'], lama: 12 },
        hasil,
        juara_umum,
        berlangsung: [babak(0, 'Hari ini'), babak(1, 'Hari ini'), babak(2, 'Hari ini')],
        jadwal: Array.from({ length: 24 }, (_, j) => babak(j + 3, j < 12 ? 'Hari ini' : j < 20 ? 'Besok' : 'Sabtu, 12 Desember')),
        istilah: { kode: { DNS: 'DNS', DNF: 'DNF', DQ: 'DQ', NM: 'NM', Q: 'Q', q: 'q', CR: 'CR' } },
    };
}

// Tampilan tetap (TampilanVideotron::tampilan()): satu panel paling banyak
// 8 baris (BARIS) yang sudah dipotong server.
export const BARIS_TETAP = 8;

export function dataTetap(jenis = 'hasil', versi = 'tetap-1') {
    const dasar = dataUji(versi);
    const data = {
        versi,
        acara: dasar.acara,
        judul: '101 · Lari 60 m putra · KU 10 · Penyisihan · Heat 2',
        judul_slide: 'Hasil Lari 60 m - Putra KU 10 Penyisihan',
        latar: 'oranye',
        kepala: { judul: 'Lari 60 m putra', ku: 'KU 10', sub: 'Penyisihan · Heat 2' },
        pengaturan: { isi: ['hasil'], tetap: true },
        halaman: { ke: 1, dari: 2 },
        kosong: 'Hasil belum ada',
        start: [],
        hasil: [],
        juara_umum: [],
        istilah: dasar.istilah,
    };
    if (jenis === 'hasil') {
        // Nama dan sekolah terpanjang dari data karangan supaya pemeriksaan tumpang tindih teruji;
        // satu DNF, dua tanda lolos Q, dan satu CR yang tidak boleh tampil.
        const n = dasar.hasil[0];
        data.hasil = [{
            ...n, kunci: 'babak:1:2:1', babak: 'Penyisihan · Heat 2', judul_slide: data.judul_slide,
            baris: n.baris.slice(0, BARIS_TETAP).map((b, j) => ({
                ...b, tanda: j < 2 ? 'Q' : null, rekor: j === 0,
                ...(j === BARIS_TETAP - 1 ? { peringkat: null, prestasi: '', keterangan: 'DNF' } : {}),
            })),
        }];
    } else if (jenis === 'atlet') {
        data.pengaturan.isi = ['start'];
        data.kosong = 'Daftar atlet belum ada';
        data.latar = 'biru';
        data.judul_slide = 'Daftar atlet Lari 60 m - Putra KU 10 Penyisihan';
        data.start = [{
            id: 9, kunci: 'start:9:2:1', nomor: 'Lari 60 m putra', kelompok_umur: 'KU 10', babak: 'Penyisihan · Heat 2', beregu: false, lintasan: true,
            baris: dasar.hasil[0].baris.slice(0, 6).map((b, j) => ({ lintasan: j + 2, nama: b.nama, sekolah: b.sekolah, nomor_dada: b.nomor_dada })),
        }];
        // Heat berikutnya untuk panah kanan (F17-39, K365); heat pertama tanpa sebelum.
        data.navigasi = { sebelum: null, sesudah: '/layar/tetap-sedikit' };
    } else if (jenis === 'sedikit') {
        // Empat baris satu heat: bilah lebih tinggi, tanpa bilah kosong (F17-33, K359).
        const n = dasar.hasil[0];
        data.judul = '101 · Lari 60 m putra · KU 10 · Penyisihan · Heat 3';
        data.kepala = { ...data.kepala, sub: 'Penyisihan · Heat 3' };
        data.hasil = [{ ...n, kunci: 'babak:1:3:1', babak: 'Penyisihan · Heat 3', judul_slide: data.judul_slide, baris: n.baris.slice(8, 12) }];
    } else if (jenis === 'regu') {
        const n = dasar.hasil[4];
        data.judul_slide = 'Hasil Lari 4 × 50 m estafet - Putri KU 12 Final';
        data.hasil = [{ ...n, kunci: 'babak:5:1', judul_slide: data.judul_slide, baris: n.baris.slice(0, BARIS_TETAP) }];
    } else if (jenis === 'lapangan') {
        const n = dasar.hasil[1];
        data.judul_slide = 'Hasil Lompat jauh tanpa awalan - Putri KU 12 Final';
        data.hasil = [{ ...n, kunci: 'babak:2:1', judul_slide: data.judul_slide, baris: n.baris.slice(0, BARIS_TETAP) }];
    } else if (jenis === 'klasemen') {
        data.judul = 'Klasemen juara umum · KU 8 dan KU 10';
        data.judul_slide = 'Klasemen juara umum KU 8 dan KU 10';
        data.kepala = { judul: 'KU 8 dan KU 10', ku: '', sub: '' };
        data.pengaturan.isi = ['juara_umum'];
        data.juara_umum = [{ ...dasar.juara_umum[0], kunci: 'ku-1-2:1', baris: dasar.juara_umum[0].baris.slice(0, BARIS_TETAP), metode: 'medali' }];
    } else if (jenis === 'kosong-atlet') {
        data.pengaturan.isi = ['start'];
        data.kosong = 'Daftar atlet belum ada';
        data.latar = 'biru';
        data.judul_slide = 'Daftar atlet Lari 1000 m - Putri KU 12 Final';
    }
    return data;
}

/**
 * Rangkaian hasil satu hari (`/layar/hari/<tanggal>`, F17-06, K335): semua
 * panel hasil, berganti sendiri dengan transisi.
 */
export function dataHari(versi = 'hari-1') {
    const dasar = dataUji(versi);
    return {
        versi,
        acara: dasar.acara,
        judul: 'Hasil Rabu, 9 Desember 2026',
        judul_slide: 'Hasil Rabu, 9 Desember 2026',
        latar: 'oranye',
        kepala: { judul: 'Hasil Rabu, 9 Desember 2026', ku: '', sub: '' },
        pengaturan: { isi: ['hasil'], tetap: false, lama: 3, transisi: true },
        halaman: { ke: 1, dari: 1 },
        kosong: 'Hasil belum ada',
        start: [],
        hasil: dasar.hasil,
        juara_umum: [],
        istilah: dasar.istilah,
    };
}

const HALAMAN_TETAP = {
    '/layar/tetap': () => dataTetap('hasil'),
    '/layar/tetap-atlet': () => dataTetap('atlet'),
    '/layar/tetap-sedikit': () => dataTetap('sedikit'),
    '/layar/tetap-regu': () => dataTetap('regu'),
    '/layar/tetap-lapangan': () => dataTetap('lapangan'),
    '/layar/tetap-klasemen': () => dataTetap('klasemen'),
    '/layar/tetap-kosong': () => dataTetap('kosong'),
    '/layar/tetap-kosong-atlet': () => dataTetap('kosong-atlet'),
    '/layar/hari': () => dataHari(),
};

/**
 * Kerangka seperti app/Views/layar/index.php, ditambah `data-uji` dan tanpa
 * sumber jaringan. `?atur=` meniru Pengaturan > Videotron (`data-rasio`),
 * `?segar=` detik pengambilan data.
 */
function halamanUji(data, kueri) {
    const attr = (s) => String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    const pratinjau = kueri.get('pratinjau') === '1';
    const atribut = ` data-rasio="${attr(kueri.get('atur') || '16:9')}"`
        // Logo acara di kiri atas (K296), seperti LayarController bila logo bawaan ada.
        + (existsSync(join(publik, 'aset/gambar/logo.webp')) ? ' data-logo="/aset/gambar/logo.webp"' : '')
        + (pratinjau ? ' data-pratinjau' : '');
    return `<!doctype html>
<html lang="id" class="h-full bg-black">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Uji papan hasil</title><link rel="stylesheet" href="/aset/css/tw.css"></head>
<body class="h-full overflow-hidden bg-black font-sans text-white antialiased">
<div id="layar" class="vt-layar" data-layar data-uji data-sumber="/layar/data" data-segar="${Number(kueri.get('segar')) || 30}" data-awal="${attr(JSON.stringify(data))}"${atribut}><h1 class="sr-only">Papan hasil</h1></div>
${pratinjau ? '' : '<button type="button" data-layar-penuh class="fixed end-3 top-3 z-30 hidden size-11 items-center justify-center rounded-lg bg-primary-900/80 text-white ring-1 ring-white/30 transition-opacity hover:bg-primary-800 focus:outline-none focus:ring-4 focus:ring-white/60" aria-label="Layar penuh"><svg class="ikon size-6"></svg><svg class="ikon hidden size-6"></svg></button>'
    + '<nav class="vt-panah" aria-label="Pindah slide" data-panah-layar><button type="button" data-panah="sebelum" aria-label="Slide sebelumnya"><svg viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></button><button type="button" data-panah="sesudah" aria-label="Slide berikutnya"><svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg></button></nav>'}
<script type="module" src="/aset/js/layar.js"></script>
</body></html>`;
}

/**
 * Tiruan daftar `/layar` (F15-28, K301) dengan `hari` tab hari berisi `acara`
 * baris acara, masing-masing dua tombol Daftar atlet dan dua tombol Hasil;
 * bentuknya sama dengan app/Views/layar/daftar.php (atribut `data-*` yang
 * dipakai `layar-daftar.js`).
 */
function halamanDaftar(hari, acara) {
    const tanggal = Array.from({ length: hari }, (_, h) => `2026-12-${String(9 + h).padStart(2, '0')}`);
    let no = 0;
    const tombol = (label, alamat) => {
        no++;
        return `<span class="layar-tombol" data-tautan-layar="${alamat}" data-label-penuh="${label}"><a href="/layar/tetap?no=${encodeURIComponent(alamat)}" target="_blank" rel="noopener" class="layar-tombol-buka"><span class="layar-nomor" data-nomor-tampilan>${no}</span><span data-label-tautan>${label}</span></a>`
            + `<button type="button" class="layar-tombol-salin hidden" data-salin-alamat="/${alamat}" title="Salin alamat"><span class="sr-only">Salin</span></button></span>`;
    };
    const panel = tanggal.map((t, h) => {
        const baris = Array.from({ length: acara }, (_, i) => {
            const id = h * 100 + i;
            const kode = 101 + h * acara + i;
            const jam = `${String(7 + Math.floor(i / 3)).padStart(2, '0')}.${String((i % 3) * 20).padStart(2, '0')}`;
            const nama = `Lari ${60 + i} m ${i % 2 ? 'putri' : 'putra'} · KU ${8 + (i % 3) * 2} · Final`;
            return `<li class="layar-acara px-3 py-2" data-acara-layar="${id}" data-jam="${jam}" data-cari="${(kode + ' · ' + nama).toLowerCase()}" tabindex="-1">`
                + `<div class="flex flex-wrap items-center gap-x-4 gap-y-1.5"><p class="flex min-w-0 basis-full items-baseline gap-x-2 text-sm lg:shrink-0 lg:basis-96"><span class="w-11 shrink-0">${jam}</span><span class="shrink-0">${kode}</span><span class="min-w-0 break-words">${nama}</span></p>`
                + `<div class="layar-grup" data-grup-layar="atlet"><span class="layar-label-grup">Daftar atlet</span>${tombol('Heat 1', `layar/tetap/${id}/a1`)}${tombol('Heat 2', `layar/tetap/${id}/a2`)}</div>`
                + `<div class="layar-grup" data-grup-layar="hasil"><span class="layar-label-grup">Hasil</span>${tombol('Hasil heat 1', `layar/tetap/${id}/h1`)}${tombol('Gabungan 1/1', `layar/tetap/${id}/g1`)}</div>`
                + `<button type="button" class="layar-pratinjau-buka" hidden aria-expanded="false" aria-controls="pratinjau-acara-${id}" data-pratinjau-acara><span data-pratinjau-teks>Pratinjau</span></button></div>`
                + `<div id="pratinjau-acara-${id}" class="mt-2 flex flex-wrap gap-2" hidden data-pratinjau-tempat></div></li>`;
        }).join('');
        return `<div id="hari-${t}" class="layar-hari space-y-2" data-hari-layar="${t}"${h === 0 ? ' data-hari-aktif' : ''}><h3>Hari ${h + 1}</h3><ul class="divide-y divide-gray-100 rounded-2xl border border-gray-200 bg-white">${baris}</ul></div>`;
    }).join('');
    const tab = tanggal.map((t, h) => `<li><a href="#hari-${t}" data-hari="${t}"${h === 0 ? ' aria-current="true"' : ''}>Hari ${h + 1}</a></li>`).join('');
    return `<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Uji daftar</title><link rel="stylesheet" href="/aset/css/tw.css"></head>
<body><main class="mx-auto max-w-screen-xl p-4"><section id="bagian-acara" data-daftar-hari data-hari-bawaan="${tanggal[0]}" data-lebar="w-44" data-aspek="aspect-video">
<nav data-tab-hari-layar><ul class="flex gap-2">${tab}</ul></nav>
<div hidden data-alat-cari><input type="search" data-cari-acara><button type="button" hidden data-sekarang>Sekarang</button></div>
<p role="status" data-cari-status></p><p hidden data-cari-kosong>Tidak ada acara yang cocok.</p>${panel}</section>
<p class="sr-only" role="status" data-salin-status></p></main><script src="/aset/js/layar-daftar.js" defer></script></body></html>`;
}

const JENIS = { '.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.woff2': 'font/woff2', '.webp': 'image/webp', '.png': 'image/png' };

export function mulaiServer(data) {
    const server = createServer(async (minta, jawab) => {
        const alamat = new URL(minta.url, 'http://x');
        const kepala = { 'Content-Security-Policy': CSP };
        if (alamat.pathname === '/layar/putar' || HALAMAN_TETAP[alamat.pathname]) {
            server.permintaanSlide = (server.permintaanSlide || 0) + 1;
            jawab.writeHead(200, { ...kepala, 'Content-Type': 'text/html; charset=utf-8' });
            return jawab.end(halamanUji(HALAMAN_TETAP[alamat.pathname]?.() ?? data, alamat.searchParams));
        }
        if (alamat.pathname === '/layar') {
            jawab.writeHead(200, { ...kepala, 'Content-Type': 'text/html; charset=utf-8' });
            return jawab.end(halamanDaftar(Number(alamat.searchParams.get('hari')) || 4, Number(alamat.searchParams.get('acara')) || 22));
        }
        if (alamat.pathname === '/layar/data') {
            // Selama uji jaringan dianggap putus: data terakhir harus tetap tampil.
            jawab.writeHead(503, kepala);
            return jawab.end();
        }
        const jalur = normalize(join(publik, decodeURIComponent(alamat.pathname)));
        if (!jalur.startsWith(publik)) {
            jawab.writeHead(403);
            return jawab.end();
        }
        try {
            const isi = await readFile(jalur);
            jawab.writeHead(200, { ...kepala, 'Content-Type': JENIS[extname(jalur)] || 'application/octet-stream' });
            jawab.end(isi);
        } catch {
            jawab.writeHead(404, kepala);
            jawab.end();
        }
    });
    return new Promise((selesai) => server.listen(0, '127.0.0.1', () => selesai(server)));
}

// ---------- Pemeriksaan di halaman ----------
function periksaHalaman() {
    const masalah = [];
    const L = window.innerWidth;
    const T = window.innerHeight;
    const slide = document.querySelector('#layar .vt-slide');
    if (!slide) return ['slide tidak ada'];
    const rs = slide.getBoundingClientRect();
    const batasHuruf = Math.min(7.5, rs.height * 0.019);
    const daun = [];
    for (const e of document.querySelectorAll('#layar *')) {
        if (e.closest('.sr-only, .invisible, .hidden') || e.matches('.sr-only')) continue;
        const gaya = getComputedStyle(e);
        if (gaya.display === 'none' || gaya.visibility === 'hidden') continue;
        const adaTeks = [...e.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim());
        if (!adaTeks) continue;
        const r = e.getBoundingClientRect();
        if (r.width === 0 || r.height === 0) continue;
        const teks = e.textContent.trim().slice(0, 40);
        if (r.left < -1 || r.top < -1 || r.right > L + 1 || r.bottom > T + 1) masalah.push(`keluar layar: "${teks}"`);
        if (!e.closest('.vt-kaki') && (r.left < rs.left - 1 || r.top < rs.top - 1 || r.right > rs.right + 1 || r.bottom > rs.bottom + 1)) masalah.push(`keluar slide: "${teks}"`);
        if (e.scrollWidth > e.clientWidth + 1 && gaya.display !== 'inline') masalah.push(`terpotong mendatar: "${teks}"`);
        if (parseFloat(gaya.fontSize) < batasHuruf) masalah.push(`huruf ${gaya.fontSize}: "${teks}"`);
        // Terpotong oleh induk yang menyembunyikan luapan.
        for (let p = e.parentElement; p && p.id !== 'layar'; p = p.parentElement) {
            const g = getComputedStyle(p);
            if (g.overflow !== 'visible' || g.overflowY !== 'visible') {
                const pr = p.getBoundingClientRect();
                if (r.top < pr.top - 1 || r.bottom > pr.bottom + 1 || r.left < pr.left - 1 || r.right > pr.right + 1) masalah.push(`terpotong induk: "${teks}"`);
                break;
            }
        }
        // Kotak teks sebenarnya (baris-baris teks), untuk uji tindih.
        const range = document.createRange();
        for (const n of e.childNodes) {
            if (n.nodeType !== 3 || !n.textContent.trim()) continue;
            range.selectNodeContents(n);
            for (const k of range.getClientRects()) {
                if (k.width > 0.5 && k.height > 0.5) daun.push({ k, teks, e });
            }
        }
    }
    // Logo kiri atas tidak boleh ditimpa judul.
    const logo = document.querySelector('#layar [data-logo-layar]');
    const judul = document.querySelector('#layar [data-judul-slide]');
    if (logo && judul && logo.naturalWidth) {
        const a = logo.getBoundingClientRect();
        const r = document.createRange();
        r.selectNodeContents(judul);
        const b = r.getBoundingClientRect();
        if (Math.min(a.right, b.right) - Math.max(a.left, b.left) > 1 && Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top) > 1) masalah.push('judul menimpa logo');
    }
    // Tombol layar penuh (tampil saat tetikus bergerak) tidak boleh menutupi teks, kecuali di layar kecil.
    const tombol = document.querySelector('[data-layar-penuh]');
    if (tombol && !tombol.classList.contains('hidden') && Math.min(L, T) >= 400) {
        const b = tombol.getBoundingClientRect();
        for (const { k: a, teks } of daun) {
            if (Math.min(a.right, b.right) - Math.max(a.left, b.left) > 1 && Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top) > 1) masalah.push(`tertutup tombol: "${teks}"`);
        }
    }
    for (let i = 0; i < daun.length; i++) {
        for (let j = i + 1; j < daun.length; j++) {
            const a = daun[i].k;
            const b = daun[j].k;
            const x = Math.min(a.right, b.right) - Math.max(a.left, b.left);
            const y = Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top);
            if (x > 1 && y > 1 && daun[i].e !== daun[j].e) masalah.push(`tindih: "${daun[i].teks}" × "${daun[j].teks}"`);
        }
    }
    // 8 bilah bila 7–8 baris atau kosong; 1–6 baris hanya bilah berisi, tanpa bilah kosong (K359).
    const bilah = [...document.querySelectorAll('#layar .vt-bilah')];
    const n = window.layarUji.barisSlide();
    const harus = n >= 1 && n <= 6 ? n : 8;
    if (bilah.length !== harus) masalah.push(`${bilah.length} bilah untuk ${n} baris, seharusnya ${harus}`);
    if (harus < 8 && bilah.some((b) => b.hasAttribute('data-kosong'))) masalah.push('bilah kosong di slide sedikit baris');
    // Kotak kanan di semua bilah kecuali Daftar atlet, yang tanpa kolom kotak (F17-39, K365).
    if (bilah.some((b) => !b.hasAttribute('data-tanpa-kotak') && !b.querySelector('.vt-kotak'))) masalah.push('bilah tanpa kotak');
    if (bilah.some((b) => b.hasAttribute('data-tanpa-kotak') && b.querySelector('.vt-kotak'))) masalah.push('daftar atlet berkotak');
    // Bilah sedikit baris lebih tinggi dari bilah slide 8 baris (81 % tinggi slide / 8), kali
    // pengaman `--vt-susut` bila slide dikecilkan.
    const susutSlide = parseFloat(document.querySelector('#layar .vt-tabel')?.style.getPropertyValue('--vt-susut')) || 1;
    if (harus < 8 && bilah[0] && bilah[0].getBoundingClientRect().height < rs.height * 0.81 / 8 * 1.25 * susutSlide) masalah.push('bilah sedikit baris tidak membesar');
    // Kolom peringkat/lintasan sempit: paling lebar 1,8 kali ukuran huruf bilah (K359).
    for (const b of bilah.slice(0, 1)) {
        const no = b.querySelector('.vt-no');
        if (no && no.getBoundingClientRect().width > parseFloat(getComputedStyle(b).fontSize) * 1.8) masalah.push(`kolom peringkat lebar ${Math.round(no.getBoundingClientRect().width)} px`);
    }
    // Satu ukuran dan satu tebal huruf untuk semua sel bilah satu slide, tanpa
    // paskan per sel dan tanpa elipsis (F17-33, K359).
    const gayaSel = new Set();
    for (const e of document.querySelectorAll('#layar .vt-bilah :is(.vt-sel, .vt-kotak, .vt-medali)')) {
        if (!e.textContent.trim()) continue;
        const g = getComputedStyle(e);
        gayaSel.add(`${g.fontSize} ${g.fontWeight} ${g.letterSpacing}`);
        if (e.style.fontSize || e.hasAttribute('data-ringan') || e.hasAttribute('data-potong')) masalah.push(`sel dipaskan sendiri: "${e.textContent.slice(0, 30)}"`);
        if (e.firstElementChild && getComputedStyle(e.firstElementChild).webkitLineClamp !== 'none') masalah.push(`sel berelipsis: "${e.textContent.slice(0, 30)}"`);
    }
    if (gayaSel.size > 1) masalah.push(`ukuran atau tebal huruf sel beda: ${[...gayaSel].join(' | ')}`);
    // Panel tepat di bawah kepala (16,4 % tinggi slide), tidak ke tengah (K359). Bilah
    // setinggi dasar (81 % / 8, kali `--vt-tinggi` dan pengaman `--vt-susut`); hanya
    // bilah yang teksnya lebih tinggi dari dasar yang meninggi. Bilah terakhir di dalam panel.
    const tabel = document.querySelector('#layar .vt-tabel');
    if (tabel && bilah.length) {
        const rt = tabel.getBoundingClientRect();
        if (Math.abs(rt.top - rs.top - rs.height * 0.164) > 1.5) masalah.push(`panel tidak tepat di bawah kepala: ${((rt.top - rs.top) / rs.height * 100).toFixed(1)} %`);
        const dasar = rs.height * 0.81 / 8 * (harus < 8 ? Math.min(1.5, 8 / harus) : 1) * susutSlide;
        for (const b of bilah) {
            const tb = b.getBoundingClientRect().height;
            // Tinggi isi: dari teks teratas sampai terbawah (slide tegak menumpuk nama dan sekolah).
            const kotakIsi = [...b.children].map((c) => (c.firstElementChild || c).getBoundingClientRect()).filter((k) => k.height > 0);
            const isi = kotakIsi.length ? Math.max(...kotakIsi.map((k) => k.bottom)) - Math.min(...kotakIsi.map((k) => k.top)) : 0;
            if (tb < dasar - 1) masalah.push(`bilah ${tb.toFixed(1)} px lebih pendek dari dasar ${dasar.toFixed(1)} px`);
            if (isi < dasar * 0.8 && tb > dasar + 1) masalah.push(`bilah meninggi tanpa teks panjang: ${tb.toFixed(1)} px`);
        }
        if (bilah.at(-1).getBoundingClientRect().bottom > rt.bottom + 1) masalah.push('bilah terakhir keluar panel');
    }
    // Tanpa baris judul kolom di semua jenis slide (F17-33, K359).
    if (document.querySelector('#layar .vt-judul-kolom, #layar [role="columnheader"]')) masalah.push('baris judul kolom masih ada');
    // Beregu: nama regu saja, tanpa kolom anggota (K359).
    if (document.querySelector('#layar [data-kolom="regu"] .vt-sekolah')) masalah.push('beregu masih berkolom anggota');
    return masalah;
}

/** Ukuran slide dan letaknya: rasio, terpusat, tidak keluar layar. */
function ukuranSlide() {
    const r = document.querySelector('#layar .vt-slide').getBoundingClientRect();
    return { l: r.width, t: r.height, kiri: r.left, atas: r.top, kanan: window.innerWidth - r.right, bawah: window.innerHeight - r.bottom };
}

function periksaRasio(u, rasio, [L, T]) {
    const masalah = [];
    if (rasio === null) {
        if (Math.abs(u.l - L) > 1 || Math.abs(u.t - T) > 1) masalah.push(`rasio penuh: slide ${u.l}×${u.t} di layar ${L}×${T}`);
        return masalah;
    }
    if (Math.abs(u.l / u.t - rasio) > 0.01) masalah.push(`rasio slide ${(u.l / u.t).toFixed(3)}, seharusnya ${rasio.toFixed(3)}`);
    if (Math.abs(u.kiri - u.kanan) > 1.5 || Math.abs(u.atas - u.bawah) > 1.5) masalah.push('slide tidak di tengah');
    if (Math.min(Math.abs(u.l - L), Math.abs(u.t - T)) > 1.5) masalah.push('slide tidak memenuhi salah satu sisi layar');
    return masalah;
}

async function bukaHalaman(peramban, alamat, [l, t], jalur) {
    const konteks = await peramban.newContext({ viewport: { width: l, height: t }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
    const halaman = await konteks.newPage();
    const galat = [];
    halaman.on('console', (p) => {
        if (p.type() === 'error' && !p.text().includes('503')) galat.push('konsol: ' + p.text());
    });
    halaman.on('pageerror', (g) => galat.push('skrip: ' + g.message));
    await halaman.goto(alamat + jalur, { waitUntil: 'load' });
    await halaman.waitForFunction(() => window.layarUji && window.layarUji.jumlah() > 0);
    await halaman.evaluate(() => document.fonts.ready);
    await halaman.evaluate(() => { window.layarUji.susunUlang(); window.layarUji.kendali(); });
    return { konteks, halaman, galat };
}

async function ujiUkuran(peramban, alamat, ukuran, jalur = '/layar/putar') {
    const { konteks, halaman, galat } = await bukaHalaman(peramban, alamat, ukuran, jalur);
    const jumlah = await halaman.evaluate(() => window.layarUji.jumlah());
    const masalah = periksaRasio(await halaman.evaluate(ukuranSlide), 16 / 9, ukuran);
    for (let i = 0; i < jumlah; i++) {
        await halaman.evaluate((n) => window.layarUji.tampilkan(n), i);
        for (const m of await halaman.evaluate(periksaHalaman)) masalah.push(`slide ${i + 1}: ${m}`);
    }
    if (process.env.LAYAR_GAMBAR) {
        await halaman.evaluate(() => { window.layarUji.tampilkan(0); document.querySelector('[data-layar-penuh]')?.style.setProperty('visibility', 'hidden'); });
        await halaman.screenshot({ path: join(process.env.LAYAR_GAMBAR, `${jalur.slice(1).replace(/\//g, '-')}-${ukuran[0]}x${ukuran[1]}.png`) });
    }
    // Jaringan putus (server uji menjawab 503): data terakhir tetap tampil dengan tanda.
    const putus = await halaman.evaluate(async () => {
        await window.layarUji.ambil();
        return { putus: window.layarUji.putus(), jumlah: window.layarUji.jumlah() };
    });
    if (!putus.putus || putus.jumlah !== jumlah) masalah.push('jaringan putus: data terakhir tidak tetap tampil');
    await konteks.close();
    return { jumlah, masalah: [...galat, ...masalah] };
}

/**
 * Tampilan tetap (seperti slide) bergaya slide panitia: judul satu baris tanpa
 * heat dan pil, 8 bilah tanpa baris judul kolom, kotak kosong di daftar atlet dan
 * bilah sisa, DNF merah tanpa Q dan CR, tidak berganti sendiri, data baru masuk
 * di slide yang sama, tampilan kosong berkepala lengkap dengan keterangan besar.
 */
async function ujiTetap(peramban, alamat) {
    const masalah = [];
    const { konteks, halaman } = await bukaHalaman(peramban, alamat, [1920, 1080], '/layar/tetap?halaman=2&lama=3');
    const isiBilah = () => halaman.evaluate(() => [...document.querySelectorAll('#layar .vt-bilah')].map((b) => ({
        kosong: b.hasAttribute('data-kosong'),
        sel: [...b.querySelectorAll('.vt-sel')].map((s) => s.textContent),
        kotak: b.querySelector('.vt-kotak')?.textContent ?? null,
        kode: b.querySelector('.vt-kotak')?.dataset.kode ?? null,
        merah: b.querySelector('.vt-kotak') ? getComputedStyle(b.querySelector('.vt-kotak')).color : null,
    })));
    const awal = await halaman.evaluate(() => ({ tetap: window.layarUji.tetap(), indeks: window.layarUji.indeks(), jumlah: window.layarUji.jumlah(), judul: window.layarUji.judul() }));
    if (!awal.tetap) masalah.push('pengaturan.tetap tidak terbaca');
    if (awal.jumlah !== 1) masalah.push(`8 baris dipecah menjadi ${awal.jumlah} slide`);
    if (awal.indeks !== 0) masalah.push(`?halaman=2 masih dibaca layar (slide ${awal.indeks + 1})`);
    // Judul satu baris kapital tanpa heat, tanpa pil, tanpa judul kolom (K296 butir 1 dan 3).
    const judulTampil = await halaman.locator('#layar [data-judul-slide]').innerText();
    if (judulTampil !== 'HASIL LARI 60 M - PUTRA KU 10 PENYISIHAN') masalah.push(`judul "${judulTampil}"`);
    if (/HEAT/i.test(judulTampil)) masalah.push('judul masih menulis heat');
    // Heat kecil, tipis, pudar di bawah judul (F17-33, K359).
    const sub = await halaman.evaluate(() => {
        const e = document.querySelector('#layar [data-sub-judul]');
        const j = document.querySelector('#layar [data-judul-slide]');
        if (!e) return null;
        const g = getComputedStyle(e);
        const r = e.getBoundingClientRect();
        const latar = g.backgroundColor.match(/[\d.]+/g)?.map(Number) ?? [];
        return {
            teks: e.innerText, rasio: parseFloat(g.fontSize) / parseFloat(getComputedStyle(j).fontSize), tebal: Number(g.fontWeight),
            bawah: r.top >= j.getBoundingClientRect().bottom - 1,
            // Blok latar biru tua selebar teks saja, tidak menempel panel (K359).
            latar: latar.length === 3 ? 1 : (latar[3] ?? 0),
            lebar: r.width / document.querySelector('#layar .vt-slide').getBoundingClientRect().width,
            tengah: Math.abs((r.left + r.right) / 2 - (j.getBoundingClientRect().left + j.getBoundingClientRect().right) / 2),
            jarakPanel: document.querySelector('#layar .vt-tabel').getBoundingClientRect().top - r.bottom,
        };
    });
    if (!sub || sub.teks !== 'HEAT 2') masalah.push(`heat di bawah judul "${sub?.teks}"`);
    else if (sub.rasio > 0.6 || sub.tebal > 400 || !sub.bawah) masalah.push(`heat tidak kecil dan tipis di bawah judul: ${JSON.stringify(sub)}`);
    else if (sub.latar < 0.8 || sub.lebar > 0.3 || sub.tengah > 2 || sub.jarakPanel < 4) masalah.push(`heat tanpa blok latar rapi: ${JSON.stringify(sub)}`);
    // 8 baris: kolom peringkat sempit (paling lebar 4 % lebar slide, K359).
    const lebarNo = await halaman.evaluate(() => document.querySelector('#layar .vt-bilah .vt-no').getBoundingClientRect().width / document.querySelector('#layar .vt-slide').getBoundingClientRect().width);
    if (lebarNo > 0.04) masalah.push(`kolom peringkat ${(lebarNo * 100).toFixed(1)} % lebar slide`);
    const tinggiJudul = await halaman.evaluate(() => {
        const r = document.createRange();
        r.selectNodeContents(document.querySelector('#layar [data-judul-slide]'));
        return r.getClientRects().length;
    });
    if (tinggiJudul !== 1) masalah.push(`judul ${tinggiJudul} baris`);
    if (await halaman.locator('#layar [data-pil-heat], #layar thead, #layar th, #layar .vt-judul-kolom').count()) masalah.push('pil atau judul kolom masih ada');
    const teksLayar = await halaman.locator('#layar').innerText();
    if (teksLayar.includes('MilkLife Athletics Challenge') || teksLayar.includes('Seri 2 – 2026')) masalah.push('nama atau seri acara masih tampil');
    if (/\bCR\b|\bQ\b/.test(teksLayar)) masalah.push('tanda Q atau CR masih tampil');
    if (existsSync(join(publik, 'aset/gambar/logo.webp')) && (await halaman.locator('#layar [data-logo-layar]').count()) !== 1) masalah.push('logo kiri atas tidak ada');
    const latar = await halaman.evaluate(() => document.querySelector('#layar .vt-slide').dataset.latarBawaan);
    if (latar !== 'oranye') masalah.push(`latar hasil ${latar}, seharusnya oranye`);
    // Peringkat polos, DNF merah muda di kolom kanan (terbaca di panel biru tua, K359).
    const bilah = await isiBilah();
    if (bilah[0].sel[0] !== '1') masalah.push(`kolom pertama bilah 1 "${bilah[0].sel[0]}"`);
    if (bilah[7].kotak !== 'DNF' || bilah[7].kode !== 'DNF' || bilah[7].merah !== 'rgb(252, 165, 165)') masalah.push(`DNF tidak merah di kotak: ${JSON.stringify(bilah[7])}`);
    if (bilah[1].kotak !== '9,10') masalah.push(`prestasi bilah 2 "${bilah[1].kotak}"`);
    if ((await halaman.locator('#layar footer').innerText()).trim() !== '') masalah.push('kaki layar berisi teks');

    await halaman.waitForTimeout(4500);
    const sesudah = await halaman.evaluate(() => ({ indeks: window.layarUji.indeks(), judul: window.layarUji.judul() }));
    if (sesudah.indeks !== 0 || sesudah.judul !== awal.judul) masalah.push('tampilan tetap berganti sendiri');
    // Data baru (versi lain, prestasi berubah) masuk diam-diam di slide yang sama.
    await halaman.evaluate((baru) => window.layarUji.terapkan(baru), (() => {
        const d = dataTetap('hasil', 'tetap-2');
        d.hasil[0].baris[6] = { ...d.hasil[0].baris[6], nama: 'Atlet Susulan Rekaan', peringkat: null, prestasi: '', keterangan: 'DQ' };
        return d;
    })());
    const baru = await halaman.evaluate(() => ({ indeks: window.layarUji.indeks(), judul: window.layarUji.judul(), teks: document.querySelector('#layar').innerText }));
    if (baru.indeks !== 0 || baru.judul !== awal.judul) masalah.push('data baru memindah tampilan');
    if (!baru.teks.includes('ATLET SUSULAN REKAAN')) masalah.push('data baru tidak masuk');
    await halaman.keyboard.press('ArrowRight');
    if ((await halaman.evaluate(() => window.layarUji.indeks())) !== 0) masalah.push('panah kanan memindah tampilan tetap');

    // Daftar atlet heat: 6 atlet tanpa bilah kosong (K359), tanpa kolom kotak kosong di kanan:
    // sekolah sampai dekat tepi kanan panel (F17-39, K365), lintasan di kolom pertama, latar biru.
    await halaman.goto(alamat + '/layar/tetap-atlet?skala=1', { waitUntil: 'load' });
    await halaman.waitForFunction(() => window.layarUji && window.layarUji.jumlah() > 0);
    const atlet = await isiBilah();
    if (atlet.length !== 6 || atlet.some((b) => b.kosong)) masalah.push(`daftar atlet: ${atlet.length} bilah (${atlet.filter((b) => b.kosong).length} kosong), seharusnya 6 tanpa bilah kosong`);
    if ((await halaman.locator('#layar [data-sub-judul]').innerText()) !== 'HEAT 2') masalah.push('daftar atlet: heat tidak tampil di bawah judul');
    if (atlet.some((b) => b.kotak !== null)) masalah.push('daftar atlet: masih ada kolom kotak');
    const sisaKanan = await halaman.evaluate(() => {
        const b = document.querySelector('#layar .vt-bilah');
        return (b.getBoundingClientRect().right - b.querySelector('.vt-sekolah').getBoundingClientRect().right) / document.querySelector('#layar .vt-slide').getBoundingClientRect().width;
    });
    if (sisaKanan > 0.03) masalah.push(`daftar atlet: ruang kosong kanan ${(sisaKanan * 100).toFixed(1)} % lebar slide`);
    if (atlet.slice(0, 6).map((b) => b.sel[0]).join(',') !== '2,3,4,5,6,7') masalah.push('daftar atlet: kolom pertama bukan lintasan');
    if ((await halaman.locator('#layar [data-judul-slide]').innerText()) !== 'DAFTAR ATLET LARI 60 M - PUTRA KU 10 PENYISIHAN') masalah.push('judul daftar atlet salah');
    if ((await halaman.evaluate(() => document.querySelector('#layar .vt-slide').dataset.latarBawaan)) !== 'biru') masalah.push('daftar atlet tidak berlatar biru');
    // Panah di tampilan tetap (F17-39, K365): kiri di awal deret tidak berpindah; kanan membuka
    // `navigasi.sesudah` dengan parameter alamat yang sama.
    await halaman.keyboard.press('ArrowLeft');
    await halaman.waitForTimeout(300);
    if (new URL(halaman.url()).pathname !== '/layar/tetap-atlet') masalah.push(`panah kiri di awal deret pindah ke ${halaman.url()}`);
    // Tombol panah kecil di pojok kanan bawah (F17-43, K370): tipis, agak tembus pandang,
    // "sebelum" redup di awal deret, "sesudah" berpindah seperti tombol panah kanan.
    const panah = await halaman.evaluate(() => {
        const n = document.querySelector('[data-panah-layar]');
        if (!n) return null;
        const r = n.getBoundingClientRect();
        const [kiri, kanan] = n.querySelectorAll('[data-panah]');
        return {
            kanan: innerWidth - r.right, bawah: innerHeight - r.bottom, tinggi: r.height,
            kiriMati: kiri.disabled, kananMati: kanan.disabled,
            redup: Number(getComputedStyle(kanan).opacity),
        };
    });
    if (!panah) masalah.push('tombol panah tidak ada');
    else {
        if (panah.kanan > 24 || panah.bawah > 24) masalah.push(`tombol panah tidak di pojok kanan bawah: ${JSON.stringify(panah)}`);
        if (panah.tinggi > 48) masalah.push(`tombol panah terlalu besar: ${panah.tinggi}px`);
        if (!(panah.redup > 0.2 && panah.redup < 0.7)) masalah.push(`tombol panah tidak agak tembus pandang: ${panah.redup}`);
        if (!panah.kiriMati || panah.kananMati) masalah.push(`status tombol panah di awal deret salah: ${JSON.stringify(panah)}`);
    }
    await Promise.all([halaman.waitForURL('**/layar/tetap-sedikit?skala=1', { timeout: 5000 }).catch(() => {}), halaman.click('[data-panah="sesudah"]')]);
    if (!halaman.url().endsWith('/layar/tetap-sedikit?skala=1')) masalah.push(`tombol panah berikutnya ke ${halaman.url()}, seharusnya heat berikutnya`);
    await halaman.goto(alamat + '/layar/tetap-atlet?skala=1', { waitUntil: 'load' });
    await halaman.waitForFunction(() => window.layarUji && window.layarUji.jumlah() > 0);
    await Promise.all([halaman.waitForURL('**/layar/tetap-sedikit?skala=1', { timeout: 5000 }).catch(() => {}), halaman.keyboard.press('ArrowRight')]);
    if (!halaman.url().endsWith('/layar/tetap-sedikit?skala=1')) masalah.push(`panah kanan di tampilan tetap ke ${halaman.url()}, seharusnya heat berikutnya`);

    // Sedikit baris (4): hanya 4 bilah, lebih tinggi dan berhuruf lebih besar, panel tepat di
    // bawah kepala, bukan di tengah (K359).
    await halaman.goto(alamat + '/layar/tetap-sedikit', { waitUntil: 'load' });
    await halaman.waitForFunction(() => window.layarUji && window.layarUji.jumlah() > 0);
    const sedikit = await halaman.evaluate(() => {
        const t = document.querySelector('#layar .vt-tabel').getBoundingClientRect();
        const s = document.querySelector('#layar .vt-slide').getBoundingClientRect();
        const b = document.querySelector('#layar .vt-bilah');
        return {
            bilah: document.querySelectorAll('#layar .vt-bilah').length,
            tinggi: b.getBoundingClientRect().height / s.height,
            huruf: parseFloat(getComputedStyle(b).fontSize) / s.height,
            atas: (t.top - s.top) / s.height - 0.164,
            sub: document.querySelector('#layar [data-sub-judul]').innerText,
            // Nama terpanjang di bilah pertama ("Joko Andai Wijayakusuma Permatasari"): ukuran
            // dan tebal sama dengan sel lain, turun baris, tanpa elipsis.
            panjang: (() => {
                const e = b.querySelector('.vt-nama');
                const g = getComputedStyle(e);
                const r = document.createRange();
                r.selectNodeContents(e);
                const baris = new Set([...r.getClientRects()].filter((k) => k.width > 0.5).map((k) => Math.round(k.top))).size;
                return { tebal: Number(g.fontWeight), rasio: parseFloat(g.fontSize) / parseFloat(getComputedStyle(b).fontSize), baris };
            })(),
        };
    });
    if (sedikit.bilah !== 4) masalah.push(`sedikit baris: ${sedikit.bilah} bilah, seharusnya 4`);
    // Bilah meninggi sampai 1,5 kali, huruf paling besar 1,25 kali (K359).
    if (sedikit.tinggi < 0.81 / 8 * 1.45) masalah.push(`sedikit baris: bilah ${(sedikit.tinggi * 100).toFixed(1)} % tinggi slide, kurang tinggi`);
    if (sedikit.huruf < 0.037 * 1.2 || sedikit.huruf > 0.037 * 1.3) masalah.push(`sedikit baris: huruf ${(sedikit.huruf * 100).toFixed(2)} % tinggi slide, seharusnya ±1,25 kali`);
    if (sedikit.panjang.tebal !== 700 || Math.abs(sedikit.panjang.rasio - 1) > 0.001 || sedikit.panjang.baris < 2) masalah.push(`sedikit baris: nama panjang tidak seukuran sel lain atau tidak turun baris: ${JSON.stringify(sedikit.panjang)}`);
    if (Math.abs(sedikit.atas) > 0.003) masalah.push('sedikit baris: panel tidak tepat di bawah kepala');
    if (sedikit.sub !== 'HEAT 3') masalah.push(`sedikit baris: heat "${sedikit.sub}"`);

    // Beregu: kolom pertama, nama regu (memuat sekolah), kotak; tanpa anggota (F17-33, K359).
    await halaman.goto(alamat + '/layar/tetap-regu', { waitUntil: 'load' });
    await halaman.waitForFunction(() => window.layarUji && window.layarUji.jumlah() > 0);
    const regu = await isiBilah();
    if (regu[0].sel.length !== 3 || !regu[0].kotak || regu[0].sel[1] !== 'SD KARANGAN MAJU 1 KUDUS') masalah.push(`beregu: ${JSON.stringify(regu[0])}`);
    const teksRegu = await halaman.locator('#layar').innerText();
    if (/ANGGOTA|BAGAS|CITRA|DIMAS/.test(teksRegu)) masalah.push('beregu: anggota masih tampil');
    if (await halaman.locator('#layar [data-sub-judul]').isVisible()) masalah.push('beregu final tanpa heat: baris heat tampil');

    // Kosong: kepala lengkap, 8 bilah kosong berkotak, keterangan besar.
    for (const [jalur, teks, judulKosong] of [
        ['/layar/tetap-kosong', 'Hasil belum ada', 'HASIL LARI 60 M - PUTRA KU 10 PENYISIHAN'],
        ['/layar/tetap-kosong-atlet', 'Daftar atlet belum ada', 'DAFTAR ATLET LARI 1000 M - PUTRI KU 12 FINAL'],
    ]) {
        await halaman.goto(alamat + jalur, { waitUntil: 'load' });
        await halaman.waitForFunction(() => window.layarUji && window.layarUji.jumlah() > 0);
        const k = await isiBilah();
        // Hasil kosong berkotak; Daftar atlet kosong tanpa kotak (F17-39, K365).
        const kotakKosong = jalur.endsWith('-atlet') ? null : '';
        if (k.length !== 8 || k.some((b) => !b.kosong || b.kotak !== kotakKosong)) masalah.push(`${jalur}: bilah kosong salah: ${JSON.stringify(k[0])}`);
        if ((await halaman.locator('#layar [data-judul-slide]').innerText()) !== judulKosong) masalah.push(`${jalur}: judul kosong salah`);
        if ((await halaman.locator('#layar [data-sub-judul]').innerText()) !== 'HEAT 2') masalah.push(`${jalur}: heat tidak tampil di bawah judul`);
        const keterangan = await halaman.evaluate(() => {
            const p = document.querySelector('#layar .vt-kosong p');
            return p ? { teks: p.textContent, rasio: parseFloat(getComputedStyle(p).fontSize) / parseFloat(getComputedStyle(document.querySelector('#layar .vt-bilah')).fontSize) } : null;
        });
        if (!keterangan || keterangan.teks !== teks) masalah.push(`${jalur}: keterangan "${keterangan?.teks}"`);
        else if (keterangan.rasio < 1.5) masalah.push(`${jalur}: keterangan kurang besar (${keterangan.rasio.toFixed(2)}×)`);
    }
    await konteks.close();
    return masalah;
}

/**
 * Rasio (K296 butir 5): bawaan 16:9 di layar 3840 × 1080 dan 1080 × 1920 tanpa
 * meregang, pilihan Pengaturan (`data-rasio`) dan `?rasio=` menimpanya, Penuh
 * memenuhi layar, 9:16 dan 4:3 tetap tanpa teks terpotong.
 */
/**
 * Rangkaian hasil satu hari (K335): Page Down, Spasi, dan panah kanan maju;
 * Page Up dan panah kiri mundur; transisi saat slide berganti, tidak saat
 * data slide yang sama diperbarui; P menjeda dengan tanda; `?putar=0` tidak
 * berganti sendiri; berganti sendiri setelah `lama` detik.
 */
async function ujiHari(peramban, alamat) {
    const masalah = [];
    const { konteks, halaman } = await bukaHalaman(peramban, alamat, [1920, 1080], '/layar/hari?lama=3');
    const indeks = () => halaman.evaluate(() => window.layarUji.indeks());
    const masuk = () => halaman.evaluate(() => document.querySelector('#layar .vt-slide').classList.contains('vt-masuk'));
    const jumlah = await halaman.evaluate(() => window.layarUji.jumlah());
    if (jumlah < 5) masalah.push(`hanya ${jumlah} slide`);
    if (await halaman.evaluate(() => window.layarUji.tetap())) masalah.push('rangkaian satu hari terbaca sebagai tampilan tetap');
    if (await masuk()) masalah.push('transisi sebelum slide berganti');

    for (const [tombol, harus] of [['PageDown', 1], ['Space', 2], ['ArrowRight', 3], ['PageUp', 2], ['ArrowLeft', 1]]) {
        await halaman.keyboard.press(tombol);
        if ((await indeks()) !== harus) masalah.push(`${tombol}: slide ${await indeks()}, seharusnya ${harus}`);
    }
    // Tombol panah kecil (F17-43, K370) berpindah seperti tombol panah keyboard.
    for (const [tombol, harus] of [['sesudah', 2], ['sebelum', 1]]) {
        await halaman.click(`[data-panah="${tombol}"]`);
        if ((await indeks()) !== harus) masalah.push(`tombol panah ${tombol}: slide ${await indeks()}, seharusnya ${harus}`);
    }
    if (!(await masuk())) masalah.push('tanpa transisi saat slide berganti');
    if ((await halaman.evaluate(() => window.scrollY)) !== 0) masalah.push('Spasi atau Page Down menggulir halaman');

    // Data baru di slide yang sama: tanpa transisi ulang.
    await halaman.evaluate(() => document.querySelector('#layar .vt-slide').classList.remove('vt-masuk'));
    await halaman.evaluate(() => window.layarUji.susunUlang());
    if (await masuk()) masalah.push('transisi saat slide yang sama disusun ulang');

    // P: jeda dengan tanda, tidak berganti sendiri; P lagi: jalan lagi.
    await halaman.keyboard.press('p');
    if (!(await halaman.evaluate(() => window.layarUji.jeda()))) masalah.push('P tidak menjeda');
    if (!(await halaman.locator('#layar [role="status"]').innerText()).includes('Dijeda')) masalah.push('tanda Dijeda tidak tampil');
    const sebelumJeda = await indeks();
    await halaman.waitForTimeout(4200);
    if ((await indeks()) !== sebelumJeda) masalah.push('berganti sendiri selama dijeda');
    await halaman.keyboard.press('p');
    await halaman.waitForTimeout(4200);
    if ((await indeks()) === sebelumJeda) masalah.push('tidak berganti sendiri setelah jeda dilepas');
    await konteks.close();

    // `?putar=0`: hanya pindah dengan tombol.
    const manual = await bukaHalaman(peramban, alamat, [1920, 1080], '/layar/hari?lama=3&putar=0');
    await manual.halaman.waitForTimeout(4200);
    if ((await manual.halaman.evaluate(() => window.layarUji.indeks())) !== 0) masalah.push('?putar=0 tetap berganti sendiri');
    await manual.halaman.keyboard.press('PageDown');
    if ((await manual.halaman.evaluate(() => window.layarUji.indeks())) !== 1) masalah.push('?putar=0: Page Down tidak memindah slide');
    await manual.konteks.close();

    // Transisi bergerak (gerak tidak dikurangi, F17-33, K359): bilah hilang dari bawah ke atas
    // (judul terakhir), lalu slide baru muncul dari atas ke bawah (judul dulu). Tanpa baris judul kolom.
    const gerak = await peramban.newContext({ viewport: { width: 1920, height: 1080 }, deviceScaleFactor: 1, reducedMotion: 'no-preference' });
    const hg = await gerak.newPage();
    const galatGerak = [];
    hg.on('pageerror', (g) => galatGerak.push('skrip: ' + g.message));
    await hg.goto(alamat + '/layar/hari?putar=0', { waitUntil: 'load' });
    await hg.waitForFunction(() => window.layarUji && window.layarUji.jumlah() > 0);
    await hg.evaluate(() => document.fonts.ready);
    const urutan = (kelas) => hg.evaluate((k) => {
        const tunda = (e) => parseFloat(getComputedStyle(e).animationDelay);
        const bilah = [...document.querySelectorAll('#layar .vt-bilah')];
        return {
            kelas: document.querySelector('#layar .vt-slide').classList.contains(k),
            nama: bilah.length ? getComputedStyle(bilah[0]).animationName : '',
            judul: tunda(document.querySelector('#layar .vt-judul')),
            bilah: bilah.map(tunda),
        };
    }, kelas);
    await hg.keyboard.press('PageDown');
    const keluar = await urutan('vt-keluar');
    if (!keluar.kelas || keluar.nama !== 'vt-keluar' || !(await hg.evaluate(() => window.layarUji.keluar()))) masalah.push(`transisi keluar tidak berjalan: ${JSON.stringify(keluar)}`);
    else if (keluar.bilah.at(-1) !== 0 || keluar.bilah.some((t, i) => i > 0 && t >= keluar.bilah[i - 1]) || keluar.judul <= keluar.bilah[0]) masalah.push(`transisi keluar bukan dari bawah ke atas: ${JSON.stringify(keluar)}`);
    if ((await hg.evaluate(() => window.layarUji.indeks())) !== 1) masalah.push('transisi: indeks tidak langsung pindah');
    // Tombol ditekan lagi selama fase keluar: hanya tujuan yang berganti.
    await hg.keyboard.press('PageDown');
    await hg.waitForFunction(() => !window.layarUji.keluar(), null, { timeout: 3000 });
    const tiba = await urutan('vt-masuk');
    if (!tiba.kelas || tiba.nama !== 'vt-masuk') masalah.push(`transisi masuk tidak berjalan: ${JSON.stringify(tiba)}`);
    else if (tiba.judul !== 0 || tiba.bilah[0] <= tiba.judul || tiba.bilah.some((t, i) => i > 0 && t <= tiba.bilah[i - 1])) masalah.push(`transisi masuk bukan dari atas ke bawah: ${JSON.stringify(tiba)}`);
    if ((await hg.evaluate(() => window.layarUji.indeks())) !== 2) masalah.push('transisi: tombol selama fase keluar tidak mengganti tujuan');
    // Setelah transisi selesai: semua tampak, tanpa masalah tata letak.
    await hg.waitForTimeout(1300);
    if ((await hg.evaluate(() => getComputedStyle([...document.querySelectorAll('#layar .vt-bilah')].at(-1)).opacity)) !== '1') masalah.push('transisi: bilah terakhir tidak tampak setelah masuk');
    for (const m of await hg.evaluate(periksaHalaman)) masalah.push(`setelah transisi: ${m}`);
    masalah.push(...galatGerak);
    if (process.env.LAYAR_GAMBAR) {
        await hg.keyboard.press('PageDown');
        await hg.waitForTimeout(400);
        await hg.screenshot({ path: join(process.env.LAYAR_GAMBAR, 'transisi-keluar.png') });
        await hg.waitForFunction(() => !window.layarUji.keluar(), null, { timeout: 3000 });
        await hg.waitForTimeout(350);
        await hg.screenshot({ path: join(process.env.LAYAR_GAMBAR, 'transisi-masuk.png') });
    }
    await gerak.close();
    return masalah;
}

async function ujiRasio(peramban, alamat) {
    const masalah = [];
    const kasus = [
        ['/layar/tetap', [3840, 1080], 16 / 9],
        ['/layar/tetap', [1080, 1920], 16 / 9],
        ['/layar/tetap?atur=4:3', [1920, 1080], 4 / 3],
        ['/layar/tetap?atur=4:3&rasio=21:9', [1920, 1080], 21 / 9],
        ['/layar/tetap?rasio=32:9', [3840, 1080], 32 / 9],
        ['/layar/tetap?rasio=9:16', [1080, 1920], 9 / 16],
        ['/layar/tetap-klasemen?rasio=9:16', [1080, 1920], 9 / 16],
        ['/layar/tetap-atlet?rasio=9:16', [1920, 1080], 9 / 16],
        ['/layar/tetap?rasio=4:3', [1024, 768], 4 / 3],
        ['/layar/tetap-regu?rasio=4:3', [1920, 1080], 4 / 3],
        ['/layar/tetap?rasio=penuh', [1920, 480], null],
        ['/layar/tetap?rasio=salah', [1920, 1080], 16 / 9],
        ['/layar/putar?rasio=9:16', [1080, 1920], 9 / 16],
    ];
    for (const [jalur, ukuran, rasio] of kasus) {
        const { konteks, halaman, galat } = await bukaHalaman(peramban, alamat, ukuran, jalur);
        const label = `${jalur} ${ukuran.join('×')}`;
        for (const m of periksaRasio(await halaman.evaluate(ukuranSlide), rasio, ukuran)) masalah.push(`${label}: ${m}`);
        const jumlah = await halaman.evaluate(() => window.layarUji.jumlah());
        for (let i = 0; i < jumlah; i++) {
            await halaman.evaluate((n) => window.layarUji.tampilkan(n), i);
            for (const m of await halaman.evaluate(periksaHalaman)) masalah.push(`${label} slide ${i + 1}: ${m}`);
        }
        masalah.push(...galat.map((g) => `${label}: ${g}`));
        if (process.env.LAYAR_GAMBAR) {
            await halaman.evaluate(() => { window.layarUji.tampilkan(0); document.querySelector('[data-layar-penuh]')?.style.setProperty('visibility', 'hidden'); });
            await halaman.screenshot({ path: join(process.env.LAYAR_GAMBAR, `rasio-${jalur.slice(1).replace(/[/?&=:]/g, '-')}-${ukuran.join('x')}.png`) });
        }
        await konteks.close();
    }
    return masalah;
}

/**
 * Pratinjau (K296 butir 7): `?pratinjau=1` tidak mengambil data berkala dan
 * tanpa tombol layar penuh; slide biasa tetap mengambil. Daftar `/layar`
 * ringkas (K301): tanpa bingkai saat dibuka dan digulir; tab hari, cari, dan
 * Pratinjau satu acara sekaligus yang dilepas saat ditutup.
 */
async function ujiPratinjau(peramban, alamat, server) {
    const masalah = [];
    const konteks = await peramban.newContext({ viewport: { width: 1280, height: 800 }, reducedMotion: 'reduce' });
    const halaman = await konteks.newPage();
    for (const [jalur, harusAmbil] of [['/layar/tetap?pratinjau=1&segar=5', false], ['/layar/tetap?segar=5', true]]) {
        await halaman.goto(alamat + jalur, { waitUntil: 'load' });
        await halaman.waitForFunction(() => window.layarUji && window.layarUji.jumlah() > 0);
        await halaman.waitForTimeout(6500);
        const ambil = await halaman.evaluate(() => window.layarUji.jumlahAmbil());
        if (harusAmbil && ambil < 1) masalah.push(`${jalur}: tidak mengambil data berkala`);
        if (!harusAmbil && ambil !== 0) masalah.push(`${jalur}: pratinjau mengambil data ${ambil} kali`);
        if (!harusAmbil && (await halaman.locator('[data-layar-penuh]').count())) masalah.push('pratinjau berisi tombol layar penuh');
        if (!harusAmbil && (await halaman.locator('[data-panah-layar]').count())) masalah.push('pratinjau berisi tombol panah');
    }

    // Daftar ringkas (K301): 4 hari × 22 acara × 4 slide. Dibuka dan digulir tanpa bingkai.
    server.permintaanSlide = 0;
    await halaman.goto(alamat + '/layar?hari=4&acara=22', { waitUntil: 'load' });
    await halaman.waitForTimeout(500);
    const bingkai = () => halaman.locator('iframe').count();
    if (await bingkai()) masalah.push(`daftar: ${await bingkai()} bingkai saat dibuka`);
    await halaman.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
    await halaman.waitForTimeout(800);
    if (await bingkai()) masalah.push(`daftar: ${await bingkai()} bingkai setelah digulir`);
    if (server.permintaanSlide) masalah.push(`daftar: ${server.permintaanSlide} permintaan slide tanpa Pratinjau`);
    // Tab hari: hanya satu hari tampil; pindah tab menulis #hari-… tanpa memuat ulang.
    const hariTampil = () => halaman.evaluate(() => [...document.querySelectorAll('[data-hari-layar]')].filter((h) => h.offsetParent !== null).map((h) => h.dataset.hariLayar).join());
    if ((await hariTampil()) !== '2026-12-09') masalah.push(`daftar: hari tampil ${await hariTampil()}, seharusnya hanya hari pertama`);
    await halaman.evaluate(() => { window.__belumDimuatUlang = true; });
    await halaman.click('[data-tab-hari-layar] a[data-hari="2026-12-11"]');
    if ((await hariTampil()) !== '2026-12-11') masalah.push('daftar: tab hari ketiga tidak tampil');
    if (!(await halaman.evaluate(() => location.hash === '#hari-2026-12-11' && window.__belumDimuatUlang))) masalah.push('daftar: tab tidak menulis #hari-… atau memuat ulang');
    if ((await halaman.getAttribute('[data-tab-hari-layar] a[aria-current="true"]', 'data-hari')) !== '2026-12-11') masalah.push('daftar: tab aktif tidak ditandai');
    // Alamat #hari-… dibuka langsung: tab itu terpilih.
    await halaman.goto(alamat + '/layar?hari=4&acara=22#hari-2026-12-10', { waitUntil: 'load' });
    await halaman.waitForTimeout(300);
    if ((await hariTampil()) !== '2026-12-10') masalah.push('daftar: alamat #hari-2026-12-10 tidak memilih tab kedua');
    // Cari: semua hari ikut dicari, tanpa beda huruf besar/kecil; kosong bila tidak cocok.
    const acaraTampil = () => halaman.evaluate(() => [...document.querySelectorAll('[data-acara-layar]')].filter((a) => a.offsetParent !== null).length);
    await halaman.fill('[data-cari-acara]', 'LARI 61 m putri');
    if ((await acaraTampil()) !== 4) masalah.push(`daftar: cari "LARI 61 m putri" menemukan ${await acaraTampil()} acara, seharusnya 4 (satu per hari)`);
    await halaman.fill('[data-cari-acara]', 'ku10');
    if ((await acaraTampil()) < 4) masalah.push(`daftar: cari "ku10" menemukan ${await acaraTampil()} acara`);
    await halaman.fill('[data-cari-acara]', 'lompat galah');
    if (!(await halaman.isVisible('[data-cari-kosong]'))) masalah.push('daftar: keadaan kosong cari tidak tampil');
    await halaman.fill('[data-cari-acara]', '');
    if ((await hariTampil()) !== '2026-12-10') masalah.push('daftar: setelah cari dikosongkan tab aktif hilang');
    // Pratinjau: satu acara; buka acara lain menutup yang lama; Tutup melepas bingkai.
    const tombolPratinjau = halaman.locator('[data-hari-layar="2026-12-10"] [data-pratinjau-acara]');
    await tombolPratinjau.nth(0).click();
    if ((await bingkai()) !== 4) masalah.push(`daftar: Pratinjau memasang ${await bingkai()} bingkai, seharusnya 4`);
    const satu = halaman.locator('[data-pratinjau-layar] iframe').first();
    if ((await satu.getAttribute('tabindex')) !== '-1') masalah.push('daftar: bingkai pratinjau bisa difokus');
    if ((await satu.evaluate((e) => getComputedStyle(e).pointerEvents)) !== 'none') masalah.push('daftar: bingkai menangkap klik');
    if (!/[?&]pratinjau=1$/.test(await satu.getAttribute('src'))) masalah.push('daftar: bingkai tanpa ?pratinjau=1');
    const isiBingkai = await (await satu.elementHandle()).contentFrame();
    await isiBingkai.waitForFunction(() => window.layarUji && window.layarUji.pratinjau());
    if ((await isiBingkai.evaluate(() => document.querySelectorAll('.vt-bilah').length)) !== 8) masalah.push('daftar: gambar kecil tanpa 8 bilah');
    if (process.env.LAYAR_GAMBAR) await halaman.screenshot({ path: join(process.env.LAYAR_GAMBAR, 'daftar-pratinjau.png') });
    await tombolPratinjau.nth(1).click();
    const terbuka = await halaman.locator('[data-pratinjau-acara][aria-expanded="true"]').count();
    if (terbuka !== 1 || (await bingkai()) !== 4) masalah.push(`daftar: ${terbuka} acara terbuka dengan ${await bingkai()} bingkai setelah membuka acara lain`);
    await tombolPratinjau.nth(1).click();
    if (await bingkai()) masalah.push('daftar: menutup Pratinjau tidak melepas bingkai');
    // Ponsel 390 px: baris membungkus tanpa geser samping.
    await halaman.setViewportSize({ width: 390, height: 844 });
    await halaman.waitForTimeout(300);
    const lebih = await halaman.evaluate(() => document.documentElement.scrollWidth > window.innerWidth ? [document.documentElement.scrollWidth, window.innerWidth, ...[...document.querySelectorAll('body *')].filter((e) => e.getBoundingClientRect().right > window.innerWidth + 1).slice(0, 5).map((e) => e.tagName + '.' + e.className)].join(' ') : '');
    if (lebih) masalah.push('daftar: geser samping di ponsel ' + lebih);
    await konteks.close();
    return masalah;
}

async function ujiLama(peramban, alamat) {
    const konteks = await peramban.newContext({ viewport: { width: 1920, height: 1080 } });
    const halaman = await konteks.newPage();
    await halaman.goto(alamat + '/layar/putar', { waitUntil: 'load' });
    await halaman.waitForFunction(() => window.layarUji && window.layarUji.jumlah() > 0);
    const cdp = await konteks.newCDPSession(halaman);
    const ukur = async () => {
        // Ukur di slide yang sama supaya isinya sebanding.
        await halaman.evaluate(() => window.layarUji.tampilkan(0));
        await cdp.send('HeapProfiler.collectGarbage');
        const { usedSize } = await cdp.send('Runtime.getHeapUsage');
        const elemen = await halaman.evaluate(() => document.getElementsByTagName('*').length);
        return { memori: usedSize, elemen };
    };
    const putar = (n) => halaman.evaluate(async (jumlah) => {
        const dasar = JSON.parse(JSON.stringify(window.__dataUji));
        for (let i = 0; i < jumlah; i++) {
            window.layarUji.tampilkan(i);
            if (i % 25 === 0) {
                dasar.versi = 'lama-' + i;
                window.layarUji.terapkan(JSON.parse(JSON.stringify(dasar)));
            }
            if (i % 50 === 0) await new Promise((r) => requestAnimationFrame(r));
        }
    }, n);
    await halaman.evaluate((d) => { window.__dataUji = d; }, dataUji());
    await putar(400);
    const awal = await ukur();
    await putar(2000);
    const akhir = await ukur();
    await konteks.close();
    const masalah = [];
    if (akhir.elemen > awal.elemen * 1.1 + 20) masalah.push(`elemen naik ${awal.elemen} → ${akhir.elemen}`);
    if (akhir.memori > awal.memori * 1.5 + 2_000_000) masalah.push(`memori naik ${awal.memori} → ${akhir.memori}`);
    return { awal, akhir, masalah };
}

async function utama() {
    const server = await mulaiServer(dataUji());
    const alamat = `http://127.0.0.1:${server.address().port}`;
    const peramban = await chromium.launch(process.env.CHROMIUM_PATH ? { executablePath: process.env.CHROMIUM_PATH } : {});
    let gagal = 0;
    const lapor = (judul, masalah) => {
        if (masalah.length) {
            gagal++;
            console.log(`GAGAL ${judul}`);
            for (const m of [...new Set(masalah)].slice(0, 25)) console.log('  - ' + m);
        } else {
            console.log(`lulus ${judul}`);
        }
    };
    try {
        for (const jalur of ['/layar/putar', ...Object.keys(HALAMAN_TETAP)]) {
            for (const ukuran of UKURAN) {
                const { jumlah, masalah } = await ujiUkuran(peramban, alamat, ukuran, jalur);
                lapor(`${jalur} ${ukuran[0]}×${ukuran[1]} (${jumlah} slide)`, masalah);
            }
        }
        lapor('tampilan tetap (judul tanpa heat, 8 bilah berkotak, DNF merah, tidak berganti sendiri, data baru, kosong berkepala)', await ujiTetap(peramban, alamat));
        lapor('hasil satu hari (Page Down/Up, Spasi, panah, transisi keluar bawah-ke-atas dan masuk atas-ke-bawah, P jeda, ?putar=0)', await ujiHari(peramban, alamat));
        lapor('rasio (16:9 tidak meregang, pilihan dan ?rasio=, penuh, 4:3, 9:16)', await ujiRasio(peramban, alamat));
        lapor('pratinjau (tanpa pengambilan berkala; daftar tanpa bingkai, tab hari, cari, Pratinjau satu acara)', await ujiPratinjau(peramban, alamat, server));
        const lama = await ujiLama(peramban, alamat);
        lapor(`berjalan lama (elemen ${lama.awal.elemen} → ${lama.akhir.elemen}, memori ${(lama.awal.memori / 1e6).toFixed(1)} → ${(lama.akhir.memori / 1e6).toFixed(1)} MB)`, lama.masalah);
    } finally {
        await peramban.close();
        server.close();
    }
    if (gagal) {
        console.log(`${gagal} pemeriksaan gagal.`);
        process.exit(1);
    }
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
    utama().catch((g) => {
        console.error(g);
        process.exit(1);
    });
}
