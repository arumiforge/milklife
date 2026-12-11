// Uji bantu urut peringkat (F15-27, K299) dengan Playwright (Chromium).
//
// Menyajikan public/ lewat server Node kecil dengan CSP seketat aplikasi dan
// halaman uji bermarkah sama dengan app/Views/admin/wasit/babak.php,
// app/Views/admin/hasil/babak.php, dan app/Views/admin/_dialog_peringkat.php
// (hanya penanda `data-*` yang dipakai skrip), ditambah aset/js/urut-peringkat.js,
// admin-wasit.js, dan admin-hasil-babak.js. Diperiksa:
// - contoh bersama tests/_support/data/contoh-urut-peringkat.json dijalankan di
//   peramban dan hasilnya sama dengan yang diharapkan uji PHP (UrutPeringkatTest);
// - Isian wasit per heat: tombol mengisi peringkat dari waktu di heat itu saja,
//   DNS dikosongkan, waktu sama tanpa Kedatangan berperingkat sama dan bertanda,
//   tanda hilang saat peringkatnya diubah, kartu ditandai belum tersimpan;
// - simpan dengan peringkat sesuai prestasi langsung terkirim; peringkat
//   berbeda membuka dialog: Periksa lagi tidak mengirim dan memfokuskan kotak
//   peringkat, Tetap simpan mengirim apa adanya;
// - babak gabungan: satu tombol mengurutkan semua heat; heat lain yang belum
//   diisi tidak membuat dialog palsu;
// - isian hasil admin: tombol mengisi per heat, jarak sama berperingkat sama,
//   dialog Tetap simpan mengirim formulir dengan tetap_simpan=1;
// - format otomatis (F17-34, K372): contoh bersama
//   tests/_support/data/contoh-format-prestasi.json sama dengan FormatPrestasiTest,
//   kotak ditinggalkan dan kiriman berformat; tabel laptop: panah dan Enter ke
//   kolom yang sama di baris lain, panah kiri/kanan hanya di ujung teks, Enter
//   baris terakhir ke Simpan, kolom aktif disorot; ponsel: Enter ke kotak berikutnya;
// - Lompat Tinggi (F17-49, K377): kotak O/X berganti saat diketuk dan lewat
//   o/0, x, Hapus; panah antar kotak; Terbaik dan peringkat hitung mundur
//   otomatis, mengikuti kepala kolom; peringkat yang diisi sendiri tetap;
//   kepala kolom dan kotak terkirim saat disimpan;
// - tanpa galat konsol dan tanpa pelanggaran CSP.
//
// Jalankan: npm run uji:peringkat   (atau node alat/uji-peringkat.mjs)
// Butuh Chromium Playwright, atau Chrome lain lewat CHROMIUM_PATH (di CI: Chrome bawaan runner).
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { extname, join, normalize } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const akar = new URL('..', import.meta.url).pathname;
const publik = join(akar, 'public');

const CSP = [
    "default-src 'self'", "script-src 'self'", "style-src 'self'", "style-src-attr 'self'",
    "img-src 'self' data: blob:", "connect-src 'self'", "font-src 'self'", "object-src 'none'", "base-uri 'self'",
].join('; ');

const DIALOG = `<dialog id="dialog-peringkat" data-dialog-peringkat data-judul-beda="Peringkat berbeda dari urutan prestasi:">
<p>Peringkat berbeda dari urutan prestasi:</p><ul data-daftar-beda></ul>
<button type="button" data-jawab-peringkat="periksa">Periksa lagi</button>
<button type="button" data-jawab-peringkat="simpan">Tetap simpan</button></dialog>`;

// Kartu atlet Isian wasit (nomor waktu Heat dan lintasan), nama karangan.
function kartu(id, nama) {
    const kotak = (k) => `<input type="text" id="w-${id}-${k}" name="hasil[${id}][${k}]" value="" enterkeyhint="next" data-isian-wasit="${k}" data-kolom="${k}">`;
    return `<li id="kartu-${id}" data-kartu-wasit="${id}" data-keadaan="awal">
<input type="hidden" name="hasil[${id}][versi]" value="0" data-versi>
<p id="w-${id}-nama">${nama}</p><span data-bib>${1000 + id}</span>
${kotak('lintasan')}${kotak('peringkat')}${kotak('urutan_tiba')}${kotak('prestasi')}
<select id="w-${id}-keterangan" name="hasil[${id}][keterangan]" data-isian-wasit="keterangan" data-kolom="keterangan"><option value="">Ada prestasi</option><option value="DNS">DNS</option><option value="DNF">DNF</option><option value="DQ">DQ</option></select>
<p data-tanda-sama hidden>Prestasi sama, tentukan peringkatnya.</p>
<p data-galat-kartu hidden></p></li>`;
}

function heat(n, id, gabungan) {
    return `<details open id="seri-${n}" data-blok-seri="${n}"><summary><span data-terisi-seri>0/${id.length} terisi</span></summary>
<form action="/admin/wasit/babak/1" method="post" novalidate data-form-seri="${n}" data-babak="1">
<input type="hidden" name="csrf_test_name" value="token"><input type="hidden" name="seri" value="${n}">
<div data-draf-seri="heat ${n}" hidden><span data-draf-teks></span><button type="button" data-draf-pulihkan>Pulihkan</button><button type="button" data-draf-buang>Buang</button></div>
<div data-tabel-wasit><div data-kepala-tabel aria-hidden="true">${['lintasan', 'peringkat', 'urutan_tiba', 'prestasi', 'keterangan'].map((k) => `<span data-kolom-judul="${k}">${k}</span>`).join('')}</div>
<ol>${id.map((i) => kartu(i, 'Atlet Karangan ' + i)).join('')}</ol></div>
<button type="button" data-isi-peringkat="${gabungan ? 'gabungan' : 'heat'}" hidden>Isi peringkat dari prestasi</button>
<button type="submit" data-tombol-simpan-seri="${n}">Simpan heat ${n}</button>
<p role="status" data-status-seri data-keadaan="awal"></p></form></details>`;
}

function halamanWasit(gabungan) {
    return `<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Uji isian wasit</title><link rel="stylesheet" href="/aset/css/tw.css"></head>
<body><div data-halaman-wasit data-jenis-hasil="waktu" data-waktu-tangan="0" data-gabungan="${gabungan ? 1 : 0}">
${heat(1, gabungan ? [21, 22] : [11, 12, 13, 14], gabungan)}${heat(2, gabungan ? [23, 24] : [15, 16], gabungan)}</div>
${DIALOG}<script src="/aset/js/urut-peringkat.js"></script><script src="/aset/js/admin-wasit.js"></script></body></html>`;
}

// Isian wasit Lompat Tinggi (F17-49, K377): kepala kolom ketinggian dan kotak O/X, 4 kolom × 3 percobaan.
function halamanTinggi() {
    const kolom = [0, 1, 2, 3];
    const kartuTinggi = (id) => `<li id="kartu-${id}" data-kartu-wasit="${id}" data-prestasi-lama="" data-keadaan="awal">
<input type="hidden" name="hasil[${id}][versi]" value="0" data-versi>
<p id="w-${id}-nama">Atlet Karangan ${id}</p><span data-bib>${1000 + id}</span>
<input type="text" id="w-${id}-peringkat" name="hasil[${id}][peringkat]" value="" data-isian-wasit="peringkat" data-kolom="peringkat">
<div data-sel-tanding-ulang hidden><input type="text" id="w-${id}-tanding_ulang" name="hasil[${id}][tanding_ulang]" value="" maxlength="1" data-isian-wasit="tanding_ulang" data-kolom="tanding_ulang" readonly></div>
${kolom.map((c) => `<p data-judul-tinggi="${c}">Kolom ${c + 1}</p>` + [0, 1, 2].map((k) => `<input type="text" id="w-${id}-t${c}-${k}" name="hasil[${id}][ketinggian_sel][${c}][${k}]" value="" maxlength="1" data-isian-wasit="sel-tinggi" data-sel-tinggi="${c}" data-tanda="" data-kolom="t${c}-${k}">`).join('')).join('')}
<p data-terbaik>–</p>
<select id="w-${id}-keterangan" name="hasil[${id}][keterangan]" data-isian-wasit="keterangan" data-kolom="keterangan"><option value="">Ada prestasi</option><option value="NM">NM</option></select>
<p data-tanda-sama data-teks-sama="Prestasi sama, tentukan peringkatnya." data-teks-ulang="Prestasi sama di 3 besar." hidden><span data-teks-tanda>Prestasi sama, tentukan peringkatnya.</span></p>
<p data-galat-kartu hidden></p></li>`;
    const kepala = ['110', '115', '', ''];
    return `<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Uji lompat tinggi</title><link rel="stylesheet" href="/aset/css/tw.css"></head>
<body><div data-halaman-wasit data-jenis-hasil="jarak" data-waktu-tangan="0" data-gabungan="0">
<details open id="seri-1" data-blok-seri="1"><summary><span data-terisi-seri>0/3 terisi</span></summary>
<form action="/admin/wasit/babak/1" method="post" novalidate data-form-seri="1" data-babak="1">
<input type="hidden" name="csrf_test_name" value="token"><input type="hidden" name="seri" value="1">
<div data-draf-seri="heat 1" hidden><span data-draf-teks></span><button type="button" data-draf-pulihkan>Pulihkan</button><button type="button" data-draf-buang>Buang</button></div>
<div data-tabel-wasit><div data-kepala-tabel>${kolom.map((c) => `<div data-kolom-judul="t${c}"><input type="text" id="tinggi-1-${c}" name="ketinggian_babak[]" value="${kepala[c]}" data-kepala-tinggi="${c}"></div>`).join('')}<span id="judul-ulang" data-kolom-judul="tanding_ulang" data-sel-tanding-ulang hidden>Tanding ulang</span></div>
<ol>${[41, 42, 43].map(kartuTinggi).join('')}</ol></div>
<button type="button" data-isi-peringkat="heat" hidden>Isi peringkat dari prestasi</button>
<button type="submit" data-tombol-simpan-seri="1">Simpan heat 1</button>
<p role="status" data-status-seri data-keadaan="awal"></p></form></details></div>
${DIALOG}<script src="/aset/js/urut-peringkat.js"></script><script src="/aset/js/admin-wasit.js"></script></body></html>`;
}

// Isian hasil admin, nomor jarak satu heat.
function halamanHasil() {
    const baris = [31, 32, 33, 34].map((id) => `<tr data-baris-hasil="${id}" data-seri="1" data-nama-baris="BIB ${1000 + id} Atlet Karangan ${id}">
<td><input type="text" id="hasil-${id}-peringkat" name="hasil[${id}][peringkat]" value="" data-kotak="peringkat"></td>
<td><input type="text" id="hasil-${id}-urutan_tiba" name="hasil[${id}][urutan_tiba]" value="" data-kotak="urutan_tiba"></td>
<td>Atlet Karangan ${id}<p data-tanda-sama hidden>Prestasi sama, tentukan peringkatnya.</p></td>
<td><input type="text" id="hasil-${id}-prestasi" name="hasil[${id}][prestasi]" value="" data-kotak="prestasi"></td>
<td><select id="hasil-${id}-keterangan" name="hasil[${id}][keterangan]" data-kotak="keterangan"><option value="">–</option><option value="NM">NM</option><option value="r">r</option></select></td></tr>`).join('');
    return `<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Uji isian hasil</title><link rel="stylesheet" href="/aset/css/tw.css"></head>
<body><form action="/admin/hasil/babak/3" method="post" novalidate data-form-hasil-babak data-jenis-hasil="jarak" data-waktu-tangan="0" data-gabungan="0">
<input type="hidden" name="tetap_simpan" value="0" data-tetap-simpan>
<div data-bantu-peringkat hidden><button type="button" data-isi-peringkat="heat">Isi peringkat dari prestasi</button><p role="status" data-status-peringkat data-keadaan="awal"></p></div>
<table><tbody>${baris}</tbody></table><button type="submit" id="simpan-hasil">Simpan hasil</button></form>
${DIALOG}<script src="/aset/js/urut-peringkat.js"></script><script src="/aset/js/admin-hasil-babak.js"></script></body></html>`;
}

const HALAMAN = { '/wasit': halamanWasit(false), '/wasit-gabungan': halamanWasit(true), '/wasit-tinggi': halamanTinggi(), '/hasil': halamanHasil() };
const JENIS = { '.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.woff2': 'font/woff2' };

function mulaiServer(kiriman) {
    const server = createServer(async (minta, jawab) => {
        const alamat = new URL(minta.url, 'http://x');
        const kepala = { 'Content-Security-Policy': CSP };
        if (HALAMAN[alamat.pathname]) {
            jawab.writeHead(200, { ...kepala, 'Content-Type': 'text/html; charset=utf-8' });
            return jawab.end(HALAMAN[alamat.pathname]);
        }
        if (minta.method === 'POST') {
            let isi = '';
            for await (const potong of minta) isi += potong;
            kiriman.push({ alamat: alamat.pathname, isi });
            if (alamat.pathname.startsWith('/admin/wasit/')) {
                jawab.writeHead(200, { ...kepala, 'Content-Type': 'application/json' });
                return jawab.end(JSON.stringify({ status: 'tersimpan', pesan: 'Heat tersimpan.', galat: {}, baris: {}, berubah: 0, angin: '', peringatan: null, csrf: 'token' }));
            }
            jawab.writeHead(200, { ...kepala, 'Content-Type': 'text/html; charset=utf-8' });
            return jawab.end('<!doctype html><title>Tersimpan</title><p id="tersimpan">Hasil tersimpan apa adanya.</p>');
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

async function bukaHalaman(peramban, alamat) {
    const konteks = await peramban.newContext();
    const page = await konteks.newPage();
    const galat = [];
    page.on('console', (p) => { if (p.type() === 'error') galat.push(p.text()); });
    page.on('pageerror', (e) => galat.push(String(e)));
    await page.goto(alamat);
    return { konteks, page, galat };
}

const tunggu = (md) => new Promise((r) => setTimeout(r, md));

export async function jalankan() {
    const masalah = [];
    const cek = (benar, pesan) => { if (!benar) masalah.push(pesan); };
    const kiriman = [];
    const server = await mulaiServer(kiriman);
    const dasar = `http://127.0.0.1:${server.address().port}`;
    const contoh = JSON.parse(await readFile(join(akar, 'tests/_support/data/contoh-urut-peringkat.json'), 'utf8'));
    const peramban = await chromium.launch(process.env.CHROMIUM_PATH ? { executablePath: process.env.CHROMIUM_PATH } : {});

    try {
        // ---------- Contoh bersama dengan uji PHP ----------
        {
            const { konteks, page, galat } = await bukaHalaman(peramban, dasar + '/wasit');
            const salah = await page.evaluate((c) => {
                const U = window.UrutPeringkat;
                const hasil = [];
                const sama = (a, b) => JSON.stringify(a) === JSON.stringify(b);
                c.urut.forEach((k) => {
                    const u = U.usul(k.baris, k.jenis);
                    const p = {};
                    Object.keys(k.peringkat).forEach((id) => { p[id] = u.peringkat[id]; });
                    if (!sama(p, k.peringkat) || !sama(u.sama.map(Number).sort(), k.sama.slice().sort())) hasil.push('urut: ' + k.nama);
                    // Tanding ulang Lompat Tinggi (K400).
                    if (k.ulang !== undefined && !sama(u.ulang.map(Number).sort(), k.ulang.slice().sort())) hasil.push('urut (ulang): ' + k.nama);
                });
                c.beda.forEach((k) => { if (!sama(U.beda(k.baris, k.jenis, k.diisi), k.harap)) hasil.push('beda: ' + k.nama); });
                c.urai.forEach((k) => {
                    const r = U.uraiPrestasi(k.teks, k.jenis, k.tangan);
                    if (!sama(r ? [r.prestasi, r.seperseribu] : [null, null], [k.prestasi, k.seperseribu])) hasil.push('urai: ' + k.jenis + ' ' + k.teks);
                });
                return hasil;
            }, contoh);
            salah.forEach((s) => cek(false, 'contoh bersama berbeda dari PHP: ' + s));
            cek(contoh.urut.length >= 10 && contoh.beda.length >= 5, 'contoh bersama terlalu sedikit');
            cek(galat.length === 0, 'contoh: galat konsol ' + galat.join('; '));
            await konteks.close();
        }

        // ---------- Isian wasit per heat ----------
        {
            const { konteks, page, galat } = await bukaHalaman(peramban, dasar + '/wasit');
            const nilai = (id) => page.locator('#w-' + id + '-peringkat').inputValue();
            const tanda = (id) => page.locator('#kartu-' + id + ' [data-tanda-sama]').isVisible();
            const tombol1 = page.locator('#seri-1 [data-isi-peringkat]');
            cek(await tombol1.isVisible(), 'wasit: tombol Isi peringkat tidak tampil setelah skrip jalan');

            await page.fill('#w-11-prestasi', '12,34');
            await page.fill('#w-12-prestasi', '12,01');
            await page.fill('#w-13-prestasi', '12.01');
            await page.selectOption('#w-14-keterangan', 'DNS');
            await page.fill('#w-14-peringkat', '4');
            await page.fill('#w-15-prestasi', '9,99');
            await tombol1.click();

            cek(JSON.stringify(await Promise.all([11, 12, 13, 14].map(nilai))) === '["3","1","1",""]', 'wasit: peringkat heat 1 salah ' + JSON.stringify(await Promise.all([11, 12, 13, 14].map(nilai))));
            cek(await nilai(15) === '', 'wasit: heat 2 ikut terisi padahal babak tidak gabungan');
            cek(await tanda(12) && await tanda(13) && !(await tanda(11)), 'wasit: tanda prestasi sama tidak tepat');
            cek(await page.locator('#kartu-11').getAttribute('data-keadaan') === 'berubah', 'wasit: kartu tidak ditandai belum tersimpan');
            cek((await page.locator('#seri-1 [data-status-seri]').textContent()).includes('Ada prestasi sama'), 'wasit: status tidak menyebut prestasi sama');

            // Wasit menentukan peringkat yang sama: tanda kartu itu hilang.
            await page.fill('#w-12-peringkat', '2');
            cek(!(await tanda(12)), 'wasit: tanda prestasi sama tidak hilang setelah peringkat diubah');

            // Sesuai urutan prestasi (prestasi sama 1 dan 2): langsung terkirim tanpa dialog.
            await page.fill('#w-13-peringkat', '1');
            await page.click('#seri-1 [data-tombol-simpan-seri]');
            await page.waitForFunction(() => document.querySelector('#seri-1 [data-status-seri]').getAttribute('data-keadaan') === 'tersimpan');
            cek(kiriman.length === 1, 'wasit: simpan sesuai prestasi tidak terkirim');
            cek(!(await page.locator('[data-dialog-peringkat]').isVisible()), 'wasit: dialog muncul padahal peringkat sesuai');

            // Peringkat tertukar: dialog, Periksa lagi tidak mengirim.
            await page.fill('#w-11-peringkat', '1');
            await page.fill('#w-12-peringkat', '3');
            await page.click('#seri-1 [data-tombol-simpan-seri]');
            await page.waitForSelector('[data-dialog-peringkat][open]');
            const daftar = await page.locator('[data-daftar-beda] li').allTextContents();
            cek(daftar.length === 2 && daftar[0].startsWith('BIB 1012 Atlet Karangan 12: diisi 3, menurut prestasi 1–2') && daftar[1].includes('Atlet Karangan 11: diisi 1, menurut prestasi 3'), 'wasit: isi dialog salah ' + JSON.stringify(daftar));
            await page.click('[data-jawab-peringkat="periksa"]');
            await tunggu(200);
            cek(!(await page.locator('[data-dialog-peringkat]').isVisible()), 'wasit: dialog tidak tertutup setelah Periksa lagi');
            cek(kiriman.length === 1, 'wasit: Periksa lagi tetap mengirim');
            cek(await page.evaluate(() => document.activeElement && document.activeElement.id) === 'w-12-peringkat', 'wasit: Periksa lagi tidak memfokuskan peringkat pertama yang ditanyakan');

            // Tetap simpan: terkirim apa adanya.
            await page.click('#seri-1 [data-tombol-simpan-seri]');
            await page.waitForSelector('[data-dialog-peringkat][open]');
            await page.click('[data-jawab-peringkat="simpan"]');
            await page.waitForFunction(() => document.querySelector('#seri-1 [data-status-seri]').getAttribute('data-keadaan') === 'tersimpan');
            cek(kiriman.length === 2 && /name="hasil\[11\]\[peringkat\]"\r\n\r\n1\r\n/.test(kiriman[1].isi), 'wasit: Tetap simpan tidak mengirim peringkat apa adanya');
            cek(galat.length === 0, 'wasit: galat konsol ' + galat.join('; '));
            await konteks.close();
        }

        // ---------- Isian wasit babak gabungan ----------
        {
            kiriman.length = 0;
            const { konteks, page, galat } = await bukaHalaman(peramban, dasar + '/wasit-gabungan');
            const nilai = (id) => page.locator('#w-' + id + '-peringkat').inputValue();

            // Heat 1 disimpan dulu dengan peringkat gabungan; heat 2 belum diisi: tanpa dialog.
            await page.fill('#w-21-prestasi', '10,50');
            await page.fill('#w-22-prestasi', '10,00');
            await page.fill('#w-21-peringkat', '3');
            await page.fill('#w-22-peringkat', '2');
            await page.click('#seri-1 [data-tombol-simpan-seri]');
            await page.waitForFunction(() => document.querySelector('#seri-1 [data-status-seri]').getAttribute('data-keadaan') === 'tersimpan');
            cek(kiriman.length === 1 && !(await page.locator('[data-dialog-peringkat]').isVisible()), 'gabungan: heat lain yang belum diisi membuat dialog');

            // Satu tombol mengurutkan semua heat.
            await page.fill('#w-23-prestasi', '10,20');
            await page.fill('#w-24-prestasi', '11,00');
            await page.click('#seri-2 [data-isi-peringkat]');
            const semua = await Promise.all([21, 22, 23, 24].map(nilai));
            cek(JSON.stringify(semua) === '["3","1","2","4"]', 'gabungan: peringkat semua heat salah ' + JSON.stringify(semua));
            cek(await page.locator('#kartu-21').getAttribute('data-keadaan') === 'berubah', 'gabungan: kartu heat lain tidak ditandai belum tersimpan');
            cek((await page.locator('#seri-1 [data-status-seri]').textContent()).includes('semua heat'), 'gabungan: status heat lain tidak diperbarui');
            cek(galat.length === 0, 'gabungan: galat konsol ' + galat.join('; '));
            await konteks.close();
        }

        // ---------- Format otomatis, tabel laptop, dan Berikutnya ponsel (F17-34, K360, K372) ----------
        {
            kiriman.length = 0;
            const format = JSON.parse(await readFile(join(akar, 'tests/_support/data/contoh-format-prestasi.json'), 'utf8'));
            const { konteks, page, galat } = await bukaHalaman(peramban, dasar + '/wasit');
            await page.setViewportSize({ width: 1366, height: 900 });
            const salah = await page.evaluate((c) => c.filter((k) => window.UrutPeringkat.formatAngka(k.isi, k.jenis, k.tangan) !== k.hasil).map((k) => k.jenis + ' ' + k.isi), format);
            salah.forEach((x) => cek(false, 'format: contoh bersama berbeda dari PHP: ' + x));
            cek(format.length >= 20, 'format: contoh bersama terlalu sedikit');
            const aktif = () => page.evaluate(() => document.activeElement && document.activeElement.id);

            // Laptop: panah bawah ke kolom sama baris berikutnya, kotak ditinggalkan langsung berformat.
            await page.click('#w-11-prestasi');
            await page.keyboard.type('010971');
            await page.keyboard.press('ArrowDown');
            cek(await aktif() === 'w-12-prestasi', 'tabel: panah bawah tidak ke prestasi baris 2 (' + await aktif() + ')');
            cek(await page.inputValue('#w-11-prestasi') === '01\'09"71', 'tabel: 010971 tidak menjadi 01\'09"71 (' + await page.inputValue('#w-11-prestasi') + ')');
            cek(await page.locator('#seri-1 [data-kolom-judul="prestasi"]').getAttribute('data-sorot') !== null, 'tabel: kolom aktif tidak disorot di kepala');
            await page.keyboard.type('1234');
            await page.keyboard.press('Enter');
            cek(await aktif() === 'w-13-prestasi', 'tabel: Enter tidak ke baris berikutnya');
            await page.keyboard.press('Shift+Enter');
            cek(await aktif() === 'w-12-prestasi', 'tabel: Shift+Enter tidak ke baris atas');
            await page.keyboard.press('ArrowUp');
            cek(await aktif() === 'w-11-prestasi', 'tabel: panah atas tidak ke baris atas');
            // Kursor di tengah teks: panah kiri tetap di kotak; di ujung kiri pindah kolom.
            await page.keyboard.press('End');
            await page.keyboard.press('ArrowLeft');
            cek(await aktif() === 'w-11-prestasi', 'tabel: panah kiri pindah kolom padahal kursor di tengah teks');
            await page.keyboard.press('Home');
            await page.keyboard.press('ArrowLeft');
            cek(await aktif() === 'w-11-urutan_tiba', 'tabel: panah kiri di ujung tidak pindah kolom');
            // Kotak tujuan berisi teks terpilih: panah kanan pertama hanya menaruh kursor di ujung.
            await page.keyboard.press('ArrowRight');
            cek(await aktif() === 'w-11-prestasi', 'tabel: panah kanan dari Kedatangan tidak ke prestasi');
            await page.keyboard.press('ArrowRight');
            cek(await aktif() === 'w-11-prestasi', 'tabel: panah kanan melewati teks terpilih');
            await page.keyboard.press('ArrowRight');
            cek(await aktif() === 'w-11-keterangan', 'tabel: panah kanan tidak ke Keterangan');
            await page.keyboard.press('ArrowDown');
            cek(await aktif() === 'w-12-keterangan' && await page.inputValue('#w-11-keterangan') === '', 'tabel: panah bawah di pilihan mengubah isinya atau tidak pindah baris');
            // Baris terakhir: Enter menuju tombol Simpan.
            await page.click('#w-14-prestasi');
            await page.keyboard.press('Enter');
            cek(await aktif() === '' && await page.evaluate(() => document.activeElement.matches('[data-tombol-simpan-seri="1"]')), 'tabel: Enter di baris terakhir tidak ke tombol Simpan');
            // Angka yang belum ditinggalkan tetap berformat saat disimpan.
            await page.fill('#w-14-prestasi', '730');
            await page.click('#seri-1 [data-tombol-simpan-seri]');
            await page.waitForFunction(() => ['tersimpan', 'peringatan'].includes(document.querySelector('#seri-1 [data-status-seri]').getAttribute('data-keadaan')) || document.querySelector('[data-dialog-peringkat][open]'));
            if (await page.locator('[data-dialog-peringkat][open]').count() > 0) {
                await page.click('[data-jawab-peringkat="simpan"]');
            }
            await page.waitForFunction(() => document.querySelector('#seri-1 [data-status-seri]').getAttribute('data-keadaan') === 'tersimpan');
            cek(kiriman.length === 1 && /name="hasil\[14\]\[prestasi\]"\r\n\r\n7,30\r\n/.test(kiriman[0].isi) && /name="hasil\[11\]\[prestasi\]"\r\n\r\n01'09"71\r\n/.test(kiriman[0].isi), 'format: kiriman tidak berformat');

            // Ponsel: Enter (Berikutnya) ke kotak berikutnya dan kartu berikutnya; kotak terakhir Selesai.
            await page.setViewportSize({ width: 390, height: 844 });
            await page.click('#w-11-urutan_tiba');
            await page.keyboard.press('Enter');
            cek(await aktif() === 'w-11-prestasi', 'ponsel: Enter tidak ke kotak berikutnya');
            await page.click('#w-11-prestasi');
            await page.keyboard.press('Enter');
            cek(await aktif() === 'w-11-keterangan', 'ponsel: Enter dari prestasi tidak ke Keterangan');
            await page.click('#w-12-lintasan');
            await page.keyboard.press('ArrowDown');
            cek(await aktif() === 'w-12-lintasan', 'ponsel: panah bawah ikut pindah baris padahal bukan tabel');
            cek(await page.getAttribute('#w-14-prestasi', 'enterkeyhint') === 'done' && await page.getAttribute('#w-13-prestasi', 'enterkeyhint') === 'next', 'ponsel: kotak terakhir heat tidak bertuliskan Selesai');
            cek(galat.length === 0, 'format: galat konsol ' + galat.join('; '));
            await konteks.close();
        }

        // ---------- Isian wasit Lompat Tinggi (F17-49, K377) ----------
        {
            kiriman.length = 0;
            const { konteks, page, galat } = await bukaHalaman(peramban, dasar + '/wasit-tinggi');
            await page.setViewportSize({ width: 1366, height: 900 });
            const sel = (id, c, k) => page.locator(`#w-${id}-t${c}-${k}`);
            const isi = async (id, c, k) => [await sel(id, c, k).inputValue(), await sel(id, c, k).getAttribute('data-tanda')];
            const aktif = () => page.evaluate(() => document.activeElement && document.activeElement.id);
            const terbaik = (id) => page.locator(`#kartu-${id} [data-terbaik]`).textContent();
            const nilai = (id) => page.locator(`#w-${id}-peringkat`).inputValue();

            // Ketuk berganti kosong → O → X → kosong.
            await sel(41, 0, 0).click();
            cek(JSON.stringify(await isi(41, 0, 0)) === '["○","O"]', 'tinggi: ketukan pertama bukan O ' + JSON.stringify(await isi(41, 0, 0)));
            await sel(41, 0, 0).click();
            cek(JSON.stringify(await isi(41, 0, 0)) === '["✕","X"]', 'tinggi: ketukan kedua bukan X');
            await sel(41, 0, 0).click();
            cek(JSON.stringify(await isi(41, 0, 0)) === '["",""]', 'tinggi: ketukan ketiga tidak mengosongkan');

            // Papan ketik: o/0 dan x; huruf lain diabaikan; Backspace mengosongkan.
            await page.keyboard.press('o');
            cek((await isi(41, 0, 0))[1] === 'O', 'tinggi: tombol o tidak mengisi O');
            await page.keyboard.press('a');
            cek((await isi(41, 0, 0))[0] === '○', 'tinggi: huruf lain mengubah kotak');
            await page.keyboard.press('Backspace');
            cek((await isi(41, 0, 0))[1] === '', 'tinggi: Backspace tidak mengosongkan');
            await page.keyboard.press('0');
            cek((await isi(41, 0, 0))[1] === 'O', 'tinggi: tombol 0 tidak mengisi O');

            // Panah: kanan ke percobaan berikutnya, bawah ke kotak yang sama di baris berikutnya.
            await page.keyboard.press('ArrowRight');
            cek(await aktif() === 'w-41-t0-1', 'tinggi: panah kanan tidak ke percobaan berikutnya (' + await aktif() + ')');
            cek(await page.locator('#seri-1 [data-kolom-judul="t0"]').getAttribute('data-sorot') !== null, 'tinggi: kepala ketinggian tidak disorot');
            await page.keyboard.press('ArrowLeft');
            await page.keyboard.press('ArrowDown');
            cek(await aktif() === 'w-42-t0-0', 'tinggi: panah bawah tidak ke baris berikutnya (' + await aktif() + ')');

            // 41: 110 O, 115 O. 42: 110 XO, 115 XXX. Terbaik dan peringkat otomatis (hitung mundur).
            await page.keyboard.press('x');
            await page.keyboard.press('ArrowRight');
            await page.keyboard.press('o');
            await sel(41, 1, 0).focus();
            await page.keyboard.press('o');
            for (const k of [0, 1, 2]) {
                await sel(42, 1, k).focus();
                await page.keyboard.press('x');
            }
            cek(await terbaik(41) === '1,15' && await terbaik(42) === '1,10' && await terbaik(43) === '–', 'tinggi: Terbaik salah ' + JSON.stringify([await terbaik(41), await terbaik(42), await terbaik(43)]));
            cek(JSON.stringify([await nilai(41), await nilai(42), await nilai(43)]) === '["1","2",""]', 'tinggi: peringkat otomatis salah ' + JSON.stringify([await nilai(41), await nilai(42), await nilai(43)]));
            cek(await page.locator('#kartu-41').getAttribute('data-keadaan') === 'berubah', 'tinggi: kartu tidak ditandai belum tersimpan');

            // 43: 110 XXO sama best dengan 42 tetapi lebih banyak gagal di best.
            for (const [k, t] of [[0, 'x'], [1, 'x'], [2, 'o']]) {
                await sel(43, 0, k).focus();
                await page.keyboard.press(t);
            }
            cek(JSON.stringify([await nilai(41), await nilai(42), await nilai(43)]) === '["1","2","3"]', 'tinggi: hitung mundur salah ' + JSON.stringify([await nilai(41), await nilai(42), await nilai(43)]));
            cek(await page.locator('#judul-ulang').isHidden(), 'tinggi: kolom Tanding ulang tampil tanpa prestasi sama');

            // Tanding ulang (K400): 43 dibuat sama dengan 42 (110 XO) di peringkat 2; kolom tampil, hanya 42 dan 43 bisa diisi.
            const ulang = (id) => page.locator('#w-' + id + '-tanding_ulang');
            for (const [k, t] of [[1, 'o'], [2, 'Delete']]) {
                await sel(43, 0, k).focus();
                await page.keyboard.press(t);
            }
            cek(JSON.stringify([await nilai(41), await nilai(42), await nilai(43)]) === '["1","2","2"]', 'tinggi: prestasi sama bukan 2 dan 2 ' + JSON.stringify([await nilai(41), await nilai(42), await nilai(43)]));
            cek(await page.locator('#judul-ulang').isVisible() && await ulang(42).isVisible(), 'tinggi: kolom Tanding ulang tidak tampil');
            cek(await ulang(41).getAttribute('readonly') !== null && await ulang(42).getAttribute('readonly') === null && await ulang(43).getAttribute('readonly') === null, 'tinggi: kotak Tanding ulang yang bisa diisi salah');
            cek(await page.locator('#kartu-43 [data-teks-tanda]').textContent() === 'Prestasi sama di 3 besar.', 'tinggi: tanda tanding ulang salah');
            await ulang(43).fill('1');
            await ulang(42).fill('2');
            cek(JSON.stringify([await nilai(41), await nilai(42), await nilai(43)]) === '["1","3","2"]', 'tinggi: tanding ulang tidak memutus peringkat ' + JSON.stringify([await nilai(41), await nilai(42), await nilai(43)]));
            // Tidak sama lagi: tanding ulang dikosongkan, kolom tersembunyi.
            for (const [k, t] of [[1, 'x'], [2, 'o']]) {
                await sel(43, 0, k).focus();
                await page.keyboard.press(t);
            }
            cek(JSON.stringify([await nilai(41), await nilai(42), await nilai(43)]) === '["1","2","3"]' && await ulang(42).inputValue() === '' && await ulang(43).inputValue() === '', 'tinggi: tanding ulang tidak dikosongkan ' + JSON.stringify([await nilai(41), await nilai(42), await nilai(43)]));
            cek(await page.locator('#judul-ulang').isHidden(), 'tinggi: kolom Tanding ulang tetap tampil');

            // Kepala kolom: judul di kartu ikut; tinggi kolom 1 diganti menggeser Terbaik.
            await page.fill('#tinggi-1-2', '120');
            cek(await page.locator('#kartu-41 [data-judul-tinggi="2"]').textContent() === '120 cm', 'tinggi: judul kolom kartu tidak mengikuti kepala');
            await page.fill('#tinggi-1-1', '116');
            cek(await terbaik(41) === '1,16', 'tinggi: Terbaik tidak mengikuti kepala kolom (' + await terbaik(41) + ')');
            await page.fill('#tinggi-1-1', '115');

            // Peringkat diisi sendiri tetap; dikosongkan kembali otomatis.
            await page.fill('#w-43-peringkat', '2');
            await sel(41, 2, 0).focus();
            await page.keyboard.press('x');
            cek(await nilai(43) === '2', 'tinggi: peringkat yang diisi sendiri tertimpa');
            await sel(41, 2, 0).focus();
            await page.keyboard.press('Delete');

            // Simpan: kepala kolom dan kotak O/X ikut terkirim; peringkat berbeda membuka dialog.
            await page.click('#seri-1 [data-tombol-simpan-seri]');
            await page.waitForFunction(() => document.querySelector('[data-dialog-peringkat][open]') || document.querySelector('#seri-1 [data-status-seri]').getAttribute('data-keadaan') === 'tersimpan');
            if (await page.locator('[data-dialog-peringkat][open]').count() > 0) {
                await page.click('[data-jawab-peringkat="simpan"]');
            }
            await page.waitForFunction(() => document.querySelector('#seri-1 [data-status-seri]').getAttribute('data-keadaan') === 'tersimpan');
            const kirim = kiriman[0] ? kiriman[0].isi : '';
            cek(/name="ketinggian_babak\[\]"\r\n\r\n110\r\n/.test(kirim) && /name="ketinggian_babak\[\]"\r\n\r\n120\r\n/.test(kirim), 'tinggi: kepala kolom tidak terkirim');
            cek(/name="hasil\[42\]\[ketinggian_sel\]\[0\]\[1\]"\r\n\r\n○\r\n/.test(kirim) && /name="hasil\[43\]\[peringkat\]"\r\n\r\n2\r\n/.test(kirim), 'tinggi: kotak O/X atau peringkat tidak terkirim');

            // Ponsel: kotak tetap bisa diketuk.
            await page.setViewportSize({ width: 360, height: 800 });
            await sel(43, 3, 0).click();
            cek((await isi(43, 3, 0))[1] === 'O' && await sel(43, 3, 0).getAttribute('inputmode') === 'none', 'tinggi: ponsel ketuk atau inputmode salah');
            cek(galat.length === 0, 'tinggi: galat konsol ' + galat.join('; '));
            await konteks.close();
        }

        // ---------- Isian hasil admin ----------
        {
            kiriman.length = 0;
            const { konteks, page, galat } = await bukaHalaman(peramban, dasar + '/hasil');
            const nilai = (id) => page.locator('#hasil-' + id + '-peringkat').inputValue();
            cek(await page.locator('[data-bantu-peringkat]').isVisible(), 'admin: tombol tidak tampil setelah skrip jalan');

            await page.fill('#hasil-31-prestasi', '3,45');
            await page.fill('#hasil-32-prestasi', '4,10');
            await page.fill('#hasil-33-prestasi', '3.45');
            await page.selectOption('#hasil-34-keterangan', 'NM');
            await page.click('[data-isi-peringkat]');
            cek(JSON.stringify(await Promise.all([31, 32, 33, 34].map(nilai))) === '["2","1","2",""]', 'admin: peringkat jarak salah ' + JSON.stringify(await Promise.all([31, 32, 33, 34].map(nilai))));
            cek(await page.locator('[data-baris-hasil="31"] [data-tanda-sama]').isVisible() && !(await page.locator('[data-baris-hasil="32"] [data-tanda-sama]').isVisible()), 'admin: tanda jarak sama tidak tepat');

            await page.fill('#hasil-33-peringkat', '4');
            await page.click('#simpan-hasil');
            await page.waitForSelector('[data-dialog-peringkat][open]');
            const daftar = await page.locator('[data-daftar-beda] li').allTextContents();
            cek(daftar.length === 1 && daftar[0] === 'BIB 1033 Atlet Karangan 33: diisi 4, menurut prestasi 2–3', 'admin: isi dialog salah ' + JSON.stringify(daftar));
            cek(kiriman.length === 0, 'admin: formulir terkirim sebelum dijawab');
            await Promise.all([page.waitForURL('**/admin/hasil/babak/3'), page.click('[data-jawab-peringkat="simpan"]')]);
            cek(kiriman.length === 1 && kiriman[0].isi.includes('tetap_simpan=1') && kiriman[0].isi.includes('hasil%5B33%5D%5Bperingkat%5D=4'), 'admin: Tetap simpan tidak mengirim apa adanya');
            cek(galat.length === 0, 'admin: galat konsol ' + galat.join('; '));
            await konteks.close();
        }
    } finally {
        await peramban.close();
        server.close();
    }
    return masalah;
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
    const masalah = await jalankan();
    if (masalah.length) {
        console.error('Uji bantu urut peringkat gagal:\n- ' + masalah.join('\n- '));
        process.exit(1);
    }
    console.log('Uji bantu urut peringkat lulus: contoh bersama sama dengan PHP, tombol, tanda, dan dialog di Isian wasit dan isian hasil admin.');
}
