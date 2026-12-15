// Pembantu contoh tampilan F18-04: ikon Lucide sebaris, tombol, lencana, menu ⋮,
// tab tiga tingkat, kolom kanan, laci, dan kerangka halaman panel. Kelasnya
// meniru komponen panel (`app/Views/komponen/`, `KelasTombol::VARIAN_PANEL`,
// `tata_letak/admin_tw.php`) supaya rupanya sama dengan panel.
import { readFileSync } from 'node:fs';
import { join } from 'node:path';

const akar = new URL('../../../../', import.meta.url).pathname;

export function esc(teks) {
    return String(teks)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

const cacheIkon = new Map();

/** Ikon Lucide disalin sebaris (sprite panel tidak bisa dibaca dari file://). */
export function ikon(nama, kelas = '', label = null) {
    if (!cacheIkon.has(nama)) {
        const svg = readFileSync(join(akar, 'node_modules/lucide-static/icons', nama + '.svg'), 'utf8');
        const isi = svg.slice(svg.indexOf('>', svg.indexOf('<svg')) + 1, svg.lastIndexOf('</svg>'))
            .split('\n').map((b) => b.trim()).filter(Boolean).join('');
        cacheIkon.set(nama, isi);
    }
    const aria = label === null ? ' aria-hidden="true" focusable="false"' : ` role="img" aria-label="${esc(label)}"`;
    return `<svg class="${esc(('ikon ' + kelas).trim())}" viewBox="0 0 24 24"${aria}>${cacheIkon.get(nama)}</svg>`;
}

export function atribut(daftar = {}) {
    return Object.entries(daftar)
        .filter(([, v]) => v !== null && v !== false && v !== undefined)
        .map(([k, v]) => (v === true ? ` ${k}` : ` ${k}="${esc(v)}"`))
        .join('');
}

const VARIAN = {
    utama: 'bg-primary-900 text-white hover:bg-primary-800 focus:ring-primary-300',
    kedua: 'border border-gray-200 bg-white text-gray-900 hover:bg-gray-50 focus:ring-gray-100',
    bahaya: 'bg-red-700 text-white hover:bg-red-800 focus:ring-red-300',
    'bahaya-garis': 'border border-red-200 bg-white text-red-700 hover:bg-red-50 hover:text-red-800 focus:ring-red-100',
    hantu: 'text-gray-700 hover:bg-gray-100 hover:text-gray-900 focus:ring-gray-100',
};
const UKURAN = {
    kecil: 'min-h-11 px-3 py-1.5 text-sm lg:min-h-8 lg:py-1',
    sedang: 'min-h-11 px-3.5 py-2 text-sm lg:min-h-9 lg:py-1.5',
};
export const KELAS_TOMBOL = 'inline-flex items-center justify-center gap-2 rounded-lg text-center font-semibold transition-colors focus:outline-none focus:ring-4';

/** `komponen('tombol')` versi panel. */
export function tombol({ label = '', ikon: namaIkon = null, varian = 'utama', ukuran = 'sedang', tipe = 'button', href = null, kelas = '', atr = {}, labelHtml = null }) {
    const k = [KELAS_TOMBOL, VARIAN[varian], UKURAN[ukuran], kelas].filter(Boolean).join(' ');
    const isi = (namaIkon ? ikon(namaIkon, 'size-4 shrink-0') : '') + (labelHtml ?? esc(label));
    return href
        ? `<a href="${esc(href)}" class="${k}"${atribut(atr)}>${isi}</a>`
        : `<button type="${tipe}" class="${k}"${atribut(atr)}>${isi}</button>`;
}

const TITIK = { biru: 'bg-primary-600', hijau: 'bg-green-600', kuning: 'bg-yellow-400', merah: 'bg-red-600', abu: 'bg-gray-400', oranye: 'bg-oranye-500' };

/** `komponen('lencana')` versi panel: garis abu-abu, warna di titik kecil. */
export function lencana(label, warna = 'biru', namaIkon = null, atr = {}) {
    const penanda = namaIkon
        ? ikon(namaIkon, 'size-3.5 shrink-0 ' + TITIK[warna].replace('bg-', 'text-'))
        : `<span class="size-1.5 shrink-0 rounded-full ${TITIK[warna]}" aria-hidden="true"></span>`;
    return `<span class="inline-flex items-center gap-1.5 rounded-md border border-gray-200 bg-white px-2 py-0.5 text-xs font-medium whitespace-nowrap text-gray-700" data-lencana="${warna}"${atribut(atr)}>${penanda}${esc(label)}</span>`;
}

/** Satu baris peringatan berwarna (K388 butir 4). */
export function peringatanBaris(isi, jenis = 'peringatan') {
    const warna = jenis === 'bahaya' ? 'border-red-200 bg-red-50 text-red-900' : 'border-yellow-200 bg-yellow-50 text-yellow-900';
    const nama = jenis === 'bahaya' ? 'circle-alert' : 'triangle-alert';
    return `<p class="flex items-start gap-2 rounded-lg border px-3 py-2 text-sm ${warna}" role="alert">${ikon(nama, 'mt-px size-4 shrink-0')}<span class="min-w-0">${isi}</span></p>`;
}

/**
 * Menu aksi ⋮ (K391 butir 2, F18-07): butir biasa di atas, butir berbahaya
 * paling bawah, merah, dipisah garis, dengan konfirmasi.
 *
 * butir: [{ label, ikon, href?, atr?, bahaya? }]
 */
export function menuAksi({ nama, butir, kecil = false, kelasPemicu = '' }) {
    const biasa = butir.filter((b) => !b.bahaya);
    const bahaya = butir.filter((b) => b.bahaya);
    const kelasButir = 'flex min-h-11 w-full items-center gap-2 rounded-md px-3 text-start text-sm font-medium normal-case tracking-normal focus:outline-none lg:min-h-9';
    const satu = (b) => {
        const k = kelasButir + (b.bahaya ? ' text-red-700 hover:bg-red-50 focus:bg-red-50' : ' text-gray-900 hover:bg-gray-100 focus:bg-gray-100');
        const isi = (b.ikon ? ikon(b.ikon, 'size-4 shrink-0 ' + (b.bahaya ? 'text-red-600' : 'text-gray-500')) : '') + `<span class="flex-1">${esc(b.label)}</span>`;
        return b.href
            ? `<a href="${esc(b.href)}" class="${k}" role="menuitem" tabindex="-1"${atribut(b.atr)}>${isi}</a>`
            : `<button type="button" class="${k}" role="menuitem" tabindex="-1"${atribut(b.atr)}>${isi}</button>`;
    };
    const ukuranPemicu = kecil ? 'size-8 lg:size-7' : 'size-11 lg:size-9';
    return `<div class="relative inline-flex" data-menu-aksi>`
        + `<button type="button" class="inline-flex ${ukuranPemicu} shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-gray-200 aria-expanded:bg-gray-100 ${kelasPemicu}" aria-haspopup="menu" aria-expanded="false" aria-label="${esc(nama)}" title="${esc(nama)}" data-menu-aksi-pemicu>${ikon('ellipsis-vertical', kecil ? 'size-4' : 'size-5')}</button>`
        + `<div class="fixed z-50 w-max max-w-[calc(100vw-1rem)] min-w-56 rounded-lg border border-gray-200 bg-white p-1 text-start shadow-lg" role="menu" aria-label="${esc(nama)}" hidden data-menu-aksi-isi>`
        + biasa.map(satu).join('')
        + (bahaya.length ? '<div class="my-1 border-t border-gray-100" role="separator"></div>' + bahaya.map(satu).join('') : '')
        + '</div></div>';
}

/** Tombol Unduh bermenu (`komponen('menu_unduh')`), dipakai ulang oleh skrip menu ⋮. */
export function menuUnduh({ label = 'Unduh', butir, ukuran = 'sedang', ikonTombol = 'download', namaAksesibel = null, blok = false }) {
    const ikonJenis = { excel: 'file-spreadsheet', pdf: 'file-text', jpg: 'image-down', zip: 'file-archive' };
    const akhiran = { excel: '.xlsx', pdf: '.pdf', jpg: '.jpg', zip: '.zip' };
    let grup = null;
    let html = '';
    let adaPdf = false;
    for (const b of butir) {
        adaPdf ||= b.jenis === 'pdf';
        if (b.grup && b.grup !== grup) {
            grup = b.grup;
            html += `<p class="px-3 pt-2 pb-0.5 text-xs font-semibold text-gray-500" role="presentation">${esc(grup)}</p>`;
        }
        html += `<a href="#" class="flex min-h-11 items-center gap-2 rounded-md px-3 text-sm font-medium text-gray-900 hover:bg-gray-100 focus:bg-gray-100 focus:outline-none lg:min-h-9" role="menuitem" tabindex="-1" data-contoh-unduh>`
            + ikon(ikonJenis[b.jenis], 'size-4 shrink-0 text-gray-500') + `<span class="flex-1">${esc(b.teks)}</span><span class="text-xs text-gray-500" aria-hidden="true">${akhiran[b.jenis]}</span></a>`;
    }
    const kertas = adaPdf
        ? '<div class="flex items-center gap-1 border-b border-gray-100 px-2 pt-1 pb-1.5" role="group" aria-label="Ukuran kertas PDF"><span class="me-1 text-xs font-semibold text-gray-500" aria-hidden="true">Kertas PDF</span>'
            + ['A4', 'F4'].map((k, i) => `<button type="button" class="inline-flex min-h-9 items-center gap-1 rounded-md border px-2 text-xs font-semibold lg:min-h-8 ${i === 0 ? 'border-gray-900 text-gray-900' : 'border-gray-200 text-gray-700 hover:bg-gray-50'}" role="menuitemradio" aria-checked="${i === 0}" tabindex="-1" data-kertas>${i === 0 ? ikon('check', 'size-3.5 shrink-0') : ''}${k}</button>`).join('')
            + '</div>'
        : '';
    const pemicu = tombol({
        labelHtml: esc(label) + ikon('chevron-down', 'size-4 shrink-0 opacity-60'),
        ikon: ikonTombol,
        varian: 'kedua',
        ukuran,
        kelas: blok ? 'w-full' : '',
        atr: { 'aria-haspopup': 'menu', 'aria-expanded': 'false', 'aria-label': namaAksesibel, 'data-menu-aksi-pemicu': true },
    });
    return `<div class="relative ${blok ? 'flex' : 'inline-flex'}" data-menu-aksi>${pemicu}<div class="fixed z-50 w-max max-w-[calc(100vw-1rem)] min-w-56 rounded-lg border border-gray-200 bg-white p-1 text-start shadow-lg" role="menu" aria-label="${esc(namaAksesibel ?? label)}" hidden data-menu-aksi-isi>${kertas}${html}</div></div>`;
}

/**
 * Tab tingkat 1 bergaris bawah (K389 butir 1): 2–5 halaman sekelompok di atas isi.
 * butir: [{ label, pendek?, aktif?, href?, atr? }]
 */
export function tabGaris({ label, butir, kelas = '', atr = {} }) {
    return `<nav class="min-w-0 border-b border-gray-200 ${kelas}" aria-label="${esc(label)}"${atribut(atr)}><ul class="-mb-px flex gap-5 overflow-x-auto sm:gap-6">`
        + butir.map((t) => `<li class="relative shrink-0"><a href="${esc(t.href ?? '#')}" class="inline-flex min-h-11 items-center gap-2 border-b-2 px-0.5 text-sm font-semibold whitespace-nowrap focus:outline-none focus-visible:bg-gray-100 ${t.aktif ? 'border-primary-900 text-gray-900' : 'border-transparent text-gray-600 hover:border-gray-300 hover:text-gray-900'}"${t.aktif ? ' aria-current="page"' : ''}${atribut(t.atr)}>`
            + (t.pendek ? `<span class="max-sm:sr-only">${esc(t.label)}</span><span class="sm:hidden" aria-hidden="true">${esc(t.pendek)}</span>` : esc(t.label))
            + (t.isi ?? '') + '</a></li>').join('')
        + '</ul></nav>';
}

/** Pil tingkat 2 (gaya tab panel sekarang, K247), untuk anak halaman di dalam isi. */
export function pil({ label, butir }) {
    return `<nav aria-label="${esc(label)}"><ul class="flex flex-wrap gap-1">`
        + butir.map((t) => `<li><a href="#" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold lg:min-h-9 ${t.aktif ? 'bg-primary-700 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-700'}"${t.aktif ? ' aria-current="page"' : ''} data-contoh-tautan>${esc(t.label)}</a></li>`).join('')
        + '</ul></nav>';
}

/** Tombol segmen tingkat 3 (K389 butir 3): menyaring isi di baris saringan. */
export function segmen({ label, butir, atr = {} }) {
    return `<div class="inline-flex max-w-full shrink-0 flex-wrap rounded-lg border border-gray-200 bg-gray-100 p-0.5" role="group" aria-label="${esc(label)}"${atribut(atr)}>`
        + butir.map((t) => `<button type="button" class="inline-flex min-h-10 items-center gap-1 rounded-md px-2.5 text-sm sm:px-3 font-semibold whitespace-nowrap focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 lg:min-h-8 aria-pressed:bg-white aria-pressed:text-gray-900 aria-pressed:shadow-xs aria-pressed:ring-1 aria-pressed:ring-gray-200 text-gray-600 hover:text-gray-900" aria-pressed="${t.aktif ? 'true' : 'false'}"${atribut(t.atr)}>${esc(t.label)}${t.angka !== undefined ? `<span class="text-xs font-medium text-gray-500 tabular-nums">${t.angka}</span>` : ''}</button>`).join('')
        + '</div>';
}

const kartu = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
export const KARTU = kartu;
export const LABEL = 'mb-1.5 block text-sm font-semibold text-gray-900';
export const ISIAN = 'block min-h-11 w-full rounded-lg border p-2.5 text-base focus:ring-4 sm:text-sm border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100';
export const BANTUAN = 'mt-1.5 text-sm text-gray-600';

/* ---------- Sidebar dan menu bawah (MenuAdmin setelah K390) ---------- */

const MENU = [
    ['Dasbor', [['Dasbor', 'layout-dashboard', 'dasbor']]],
    ['Hari lomba', [
        ['Jadwal pertandingan', 'calendar-clock', 'jadwal'],
        ['Heat dan lintasan', 'list-ordered', 'heat'],
        ['Juri dan wasit', 'clipboard-pen', 'juri'],
        ['Daftar ulang', 'check', 'daftar-ulang'],
        ['BIB', 'tag', 'bib'],
    ]],
    ['Hasil', [
        ['Hasil lomba', 'trophy', 'hasil'],
        ['Rekap juara', 'medal', 'rekap-juara'],
        ['Rekap UPP', 'award', 'rekap-upp'],
        ['Dokumen & Cetak', 'printer', 'dokumen'],
        ['Videotron', 'monitor-play', 'videotron'],
        ['Laporan akhir', 'file-text', 'laporan'],
    ]],
    ['Pendaftaran', [
        ['Pendaftaran', 'inbox', 'pendaftaran', '3'],
        ['Atlet', 'users', 'atlet'],
        ['Sekolah', 'landmark', 'sekolah'],
        ['Rekap', 'chart-column', 'rekap'],
    ]],
    ['Situs', [['Konten halaman publik', 'globe', 'konten']]],
];

const HALAMAN_CONTOH = { jadwal: 'jadwal-pertandingan.html', rekap: 'rekap.html', hasil: 'isi-hasil.html', pengaturan: 'pengaturan-aturan-klasemen.html' };

function butirSamping([label, namaIkon, kunci, angka], aktif) {
    const kini = kunci === aktif;
    const href = HALAMAN_CONTOH[kunci] ?? '#';
    return `<li data-menu-butir><a href="${href}"${kini ? ' aria-current="page"' : ''}${href === '#' ? ' data-contoh-tautan' : ''} title="${esc(label)}" class="menu-admin-butir group${kini ? ' menu-admin-butir-kini' : ''}">`
        + ikon(namaIkon, 'menu-admin-ikon') + `<span class="menu-admin-label">${esc(label)}</span>`
        + (angka ? `<span class="menu-admin-angka" title="Menunggu verifikasi">${angka}</span>` : '')
        + '</a></li>';
}

function sidebar(aktif) {
    const kelompok = MENU.map(([nama, daftar]) => {
        const berlabel = !(daftar.length === 1 && daftar[0][0] === nama);
        const id = 'menu-kelompok-' + nama.toLowerCase().replace(/[^a-z0-9]+/g, '-');
        return `<div class="menu-admin-kelompok">${berlabel ? `<p class="menu-admin-judul" id="${id}">${esc(nama)}</p>` : ''}<ul class="space-y-px"${berlabel ? ` aria-labelledby="${id}"` : ''}>${daftar.map((b) => butirSamping(b, aktif)).join('')}</ul></div>`;
    }).join('');
    const bawah = `<div class="menu-admin-kelompok"><ul class="space-y-px">${butirSamping(['Pengaturan', 'settings', 'pengaturan'], aktif)}</ul></div>`;

    return `<aside id="menu-laci" class="menu-admin fixed start-0 top-0 z-40 flex h-dvh w-64 -translate-x-full flex-col transition-[transform,width] lg:z-30 lg:translate-x-0" tabindex="-1" aria-label="Menu panel admin" data-menu-kiri>
        <div class="flex h-14 shrink-0 items-center gap-2 ps-4 pe-1" data-pojok-admin>
            <a href="index.html" class="flex min-w-0 flex-1 items-center gap-2.5 rounded-lg" data-merek-admin>
                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary-900 text-white">${ikon('zap', 'size-4')}</span>
                <span class="min-w-0 leading-tight" data-merek-teks><span class="block truncate text-sm font-bold text-slate-900">MilkLife Athletics Challenge</span> <span class="block truncate text-xs text-gray-500">Seri 2 · Panel admin</span></span>
            </a>
            <button type="button" class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 lg:hidden" data-tutup-menu>${ikon('x', 'size-5', 'Tutup menu')}</button>
        </div>
        <nav aria-label="Menu admin" class="flex min-h-0 flex-1 flex-col">
            <div class="menu-admin-gulir">${kelompok}</div>
            <div class="menu-admin-bawah">${bawah}</div>
        </nav>
        <div class="menu-admin-akun" data-akun-admin>
            <span class="menu-admin-inisial" aria-hidden="true">AC</span>
            <a href="#" class="min-w-0 flex-1 rounded-lg leading-tight" data-akun-teks data-contoh-tautan><span class="sr-only">Masuk sebagai</span><span class="block truncate text-sm font-semibold text-slate-900">Admin Contoh</span><span class="block truncate text-xs text-gray-500">admin</span></a>
            <span class="flex shrink-0 items-center" data-akun-aksi>
                <a href="#" class="inline-flex size-9 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-200 hover:text-slate-900" title="Lihat halaman depan" data-contoh-tautan>${ikon('external-link', 'size-4', 'Lihat halaman depan (tab baru)')}</a>
                <button type="button" class="inline-flex size-9 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-200 hover:text-slate-900" title="Keluar" data-contoh-tautan>${ikon('log-out', 'size-4')}<span class="sr-only">Keluar</span></button>
            </span>
        </div>
    </aside>`;
}

function menuBawah(aktif) {
    const butir = [['Dasbor', 'layout-dashboard', 'dasbor'], ['Pendaftaran', 'inbox', 'pendaftaran'], ['Atlet', 'users', 'atlet'], ['Rekap', 'chart-column', 'rekap'], ['Pengaturan', 'settings', 'pengaturan']];
    return `<nav class="fixed inset-x-0 bottom-0 z-30 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Menu bawah"><ul class="mx-auto grid max-w-xl grid-cols-5">`
        + butir.map(([label, namaIkon, kunci]) => {
            const kini = kunci === aktif;
            const href = HALAMAN_CONTOH[kunci] ?? '#';
            return `<li class="min-w-0"><a href="${href}"${kini ? ' aria-current="page"' : ''}${href === '#' ? ' data-contoh-tautan' : ''} class="flex min-h-14 flex-col items-center justify-center gap-0.5 px-0.5 text-[11px] min-[380px]:text-xs ${kini ? 'font-bold text-oranye-600' : 'font-semibold text-gray-700'}">${ikon(namaIkon, kini ? 'size-6 text-oranye-500' : 'size-6 text-gray-500')}<span class="max-w-full truncate">${label}</span></a></li>`;
        }).join('')
        + '</ul></nav>';
}

/* ---------- Kolom kanan (K388) ---------- */

/**
 * Empat slot berurutan; slot kosong tidak tampil. Tiap slot bisa dilipat
 * sendiri (`<details open>`), supaya Panduan tetap terjangkau di bawah Sub menu
 * yang panjang.
 */
export function kolomKanan({ submenu = null, panduan = null, ringkasan = null, tautan = null }) {
    const slot = [
        ['submenu', 'Menu bagian ini', 'list', submenu],
        ['panduan', 'Panduan', 'book-open-text', panduan],
        ['ringkasan', 'Ringkasan dan keadaan', 'gauge', ringkasan],
        ['tautan', 'Tautan terkait dan unduhan', 'link', tautan],
    ].filter((s) => s[3]);

    return `<aside id="kolom-kanan" class="kolom-kanan" aria-labelledby="judul-kolom-kanan" tabindex="-1" data-kolom-kanan>
        <div class="kolom-kanan-kepala">
            <p id="judul-kolom-kanan" class="flex items-center gap-2 text-sm font-semibold text-slate-900">${ikon('panel-right', 'size-4 text-gray-500')}Bagian ini</p>
            <button type="button" class="inline-flex size-11 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 xl:size-8" data-tutup-kanan>${ikon('x', 'size-5 xl:size-4', 'Tutup kolom kanan')}</button>
        </div>
        <div class="divide-y divide-gray-200 px-3 pb-6">`
        + slot.map(([kunci, judul, namaIkon, isi]) => `<details open class="group/slot py-2" id="kanan-${kunci}" data-slot-kanan="${kunci}">
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-lg px-2 text-[13px] font-semibold text-slate-900 hover:bg-[#eef0f3] xl:min-h-8 [&::-webkit-details-marker]:hidden">${ikon(namaIkon, 'size-4 shrink-0 text-gray-500')}<span class="flex-1">${judul}</span>${ikon('chevron-down', 'size-4 shrink-0 text-gray-400 transition-transform group-open/slot:rotate-180')}</summary>
                <div class="pt-1">${isi}</div>
            </details>`).join('')
        + `</div>
    </aside>`;
}

/** Sub menu berkelompok di kolom kanan, memakai gaya butir sidebar. */
export function submenu(kelompok, catatan = '') {
    return kelompok.map(([nama, daftar]) => `<div>${nama ? `<p class="menu-admin-judul !px-2 !pt-2">${esc(nama)}</p>` : ''}<ul class="space-y-px">`
        + daftar.map((b) => `<li><a href="#" class="menu-admin-butir !px-2${b.aktif ? ' menu-admin-butir-kini' : ''}"${b.aktif ? ' aria-current="page"' : ''} data-contoh-tautan>${b.ikon ? ikon(b.ikon, 'menu-admin-ikon') : ''}<span class="menu-admin-label">${esc(b.label)}</span>${b.angka ? `<span class="menu-admin-angka">${esc(b.angka)}</span>` : ''}</a></li>`).join('')
        + '</ul></div>').join('')
        + (catatan ? `<p class="mx-2 mt-3 rounded-lg border border-gray-200 bg-white p-2.5 text-xs text-gray-600">${catatan}</p>` : '');
}

/** Isi Panduan: paragraf dan judul kecil. */
export function panduan(bagian) {
    return `<div class="space-y-3 px-2 text-sm text-gray-700">` + bagian.map(([judul, isi]) => `<div>${judul ? `<h3 class="mb-1 text-[13px] font-semibold text-slate-900">${esc(judul)}</h3>` : ''}${isi}</div>`).join('') + '</div>';
}

/** Tautan terkait: daftar tautan berikon. */
export function daftarTautan(butir) {
    return '<ul class="space-y-px">' + butir.map((b) => b.html ? `<li class="px-2 py-1">${b.html}</li>` : `<li><a href="#" class="flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm text-slate-700 hover:bg-[#eef0f3] hover:text-slate-900 xl:min-h-8" data-contoh-tautan>${ikon(b.ikon, 'size-4 shrink-0 text-gray-500')}<span class="flex-1">${esc(b.label)}</span>${b.luar ? ikon('external-link', 'size-3.5 text-gray-400') : ''}</a></li>`).join('') + '</ul>';
}

/* ---------- Laci umum (F18-05 `komponen('laci')`) ---------- */

export function laci({ id, judul, isi, kaki = '' }) {
    return `<div id="${id}" class="laci" role="dialog" aria-modal="true" aria-labelledby="${id}-judul" tabindex="-1" hidden data-laci>
        <div class="flex h-14 shrink-0 items-center justify-between gap-2 border-b border-gray-200 ps-4 pe-2 sm:ps-5">
            <h2 id="${id}-judul" class="text-base font-bold text-gray-900">${esc(judul)}</h2>
            <button type="button" class="inline-flex size-11 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100" data-tutup-laci>${ikon('x', 'size-5', 'Tutup ' + judul)}</button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto">${isi}</div>
        ${kaki ? `<div class="shrink-0 border-t border-gray-200 bg-white p-4 sm:px-5">${kaki}</div>` : ''}
    </div>`;
}

/* ---------- Kerangka halaman ---------- */

function jejakHtml(jejak) {
    const induk = jejak.length > 1 ? jejak[jejak.length - 2] : null;
    return `<nav class="min-w-0 text-sm" aria-label="Jejak navigasi">`
        + (induk ? `<a class="inline-flex min-h-11 max-w-full items-center gap-1 font-medium text-slate-700 hover:text-slate-900 md:hidden" href="#" data-contoh-tautan>${ikon('chevron-left', 'size-4 shrink-0')}<span class="truncate">${esc(induk)}</span></a>` : '')
        + `<ol class="${induk ? 'hidden md:flex' : 'flex'} min-w-0 items-center gap-x-2 text-gray-500">`
        + jejak.map((b, i) => {
            const akhir = i === jejak.length - 1;
            return `<li class="flex min-w-0 items-center gap-2${i > 0 ? " before:text-gray-300 before:content-['/']" : ''}${akhir ? '' : ' shrink-0'}">`
                + (akhir
                    ? `<span class="inline-flex min-h-11 min-w-0 items-center font-medium text-slate-900" aria-current="page"><span class="truncate">${esc(b)}</span></span>`
                    : `<a class="inline-flex min-h-11 items-center whitespace-nowrap text-gray-500 hover:text-slate-900 hover:underline" href="#" data-contoh-tautan>${esc(b)}</a>`)
                + '</li>';
        }).join('')
        + '</ol></nav>';
}

/**
 * Halaman panel lengkap.
 * - `bukaKanan`: tombol kepala halaman di bawah 1280 px yang membuka kolom
 *   kanan sebagai laci, [{ slot, label, ikon }].
 */
export function halaman({ judul, jejak, aktif, isi, kanan = '', bukaKanan = [], tabAtas = '', laciLain = '', bilahSimpan = false, dialog = '' }) {
    const tombolKanan = bukaKanan.map((b) => `<button type="button" class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-800 hover:bg-gray-50 max-sm:size-11 max-sm:justify-center max-sm:px-0 lg:min-h-9 xl:hidden" aria-controls="kolom-kanan" aria-expanded="false" data-buka-kanan="${b.slot}">${ikon(b.ikon, 'size-4 shrink-0')}<span class="max-sm:sr-only">${esc(b.label)}</span></button>`).join('');
    const lipatKanan = kanan
        ? `<button type="button" class="hidden size-9 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 xl:inline-flex" aria-controls="kolom-kanan" aria-pressed="false" title="Lipat atau buka kolom kanan" data-lipat-kanan>${ikon('panel-right', 'size-5', 'Lipat kolom kanan')}</button>`
        : '';

    return `<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light">
    <title>${esc(judul)} – Contoh panel admin</title>
    <link rel="stylesheet" href="aset/panel.css">
    <script src="aset/contoh.js"></script>
</head>
<body class="panel-admin bg-white" data-tata="tw">
    <a href="#isi" class="sr-only z-50 rounded-lg bg-white px-4 py-3 font-semibold text-primary-800 shadow-angkat focus:not-sr-only focus:fixed focus:start-4 focus:top-4">Lompat ke isi</a>

    <header data-kepala-admin class="fixed inset-x-0 top-0 z-30 flex h-14 items-center gap-2 border-b border-gray-200 bg-white px-2 sm:px-4 lg:start-64 lg:px-6">
        <button type="button" aria-controls="menu-laci" aria-expanded="false" class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 lg:hidden" data-buka-menu>${ikon('menu', 'size-5', 'Buka menu')}</button>
        <button type="button" data-lipat-sidebar aria-controls="menu-laci" aria-pressed="false" class="-ms-2 hidden size-9 shrink-0 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 lg:inline-flex" title="Lipat atau buka menu samping">${ikon('panel-left', 'size-5', 'Lipat menu samping')}</button>
        <span class="mx-1 hidden h-5 w-px shrink-0 bg-gray-200 lg:block" aria-hidden="true"></span>
        <h1 class="sr-only">${esc(judul)}</h1>
        <div class="min-w-0 flex-1">${jejakHtml(jejak)}</div>
        <div class="flex shrink-0 items-center">
            <div class="relative hidden sm:block sm:w-56 lg:w-64 xl:w-80" role="search" aria-label="Cari menu">
                <label for="cari-menu" class="sr-only">Cari menu</label>
                <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-gray-500">${ikon('search', 'size-4')}</span>
                <input id="cari-menu" type="search" autocomplete="off" placeholder="Cari menu…" class="block min-h-11 w-full rounded-lg border border-gray-200 bg-white ps-9 pe-16 text-sm text-gray-900 placeholder:text-gray-500 focus:border-primary-500 focus:ring-primary-500 sm:min-h-9">
                <kbd class="pointer-events-none absolute inset-y-0 end-2 my-auto hidden h-5 items-center rounded border border-gray-200 bg-gray-50 px-1.5 font-mono text-[11px] text-gray-500 sm:inline-flex" aria-hidden="true">Ctrl K</kbd>
            </div>
            <button type="button" class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-700 hover:bg-gray-100 sm:hidden" data-contoh-tautan>${ikon('search', 'size-5', 'Cari menu')}</button>
        </div>
        ${tombolKanan ? `<div class="flex shrink-0 items-center gap-1.5 xl:hidden">${tombolKanan}</div>` : ''}
        ${lipatKanan}
    </header>

    ${sidebar(aktif)}
    <div class="latar-laci" hidden data-latar></div>

    <div class="pt-14 pb-20 lg:ps-64 lg:pb-0" data-isi-admin>
        <div class="xl:flex xl:items-start" data-tiga-kolom>
            <main id="isi" class="min-w-0 flex-1">
                ${tabAtas ? `<div class="px-4 pt-3 sm:px-6">${tabAtas}</div>` : ''}
                ${isi}
                <p class="flex items-center gap-1.5 px-4 pb-6 text-xs text-gray-500 sm:px-6" role="note">${ikon('flask-conical', 'size-3.5 shrink-0')}<span>Contoh tampilan F18-04 · data rekaan, tidak ada yang tersimpan · <a href="index.html" class="font-semibold underline">Daftar contoh</a></span></p>
            </main>
            ${kanan}
        </div>
    </div>

    ${bilahSimpan ? `<div class="bilah-simpan" role="region" aria-label="Perubahan belum disimpan" hidden data-bilah-simpan>
        <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white p-2 ps-4 shadow-lg">
            <span class="size-2 shrink-0 rounded-full bg-yellow-400" aria-hidden="true"></span>
            <p class="min-w-0 flex-1 text-sm font-semibold text-gray-900"><span data-bilah-teks>Ada perubahan belum disimpan</span></p>
            ${tombol({ label: 'Simpan', ikon: 'check', atr: { 'data-bilah-simpan-tombol': true } })}
        </div>
    </div>` : ''}

    ${laciLain}
    ${menuBawah(aktif)}
    ${dialogKonfirmasi()}
    ${dialog}
    <div class="pesan-singkat" role="status" aria-live="polite" hidden data-pesan-singkat></div>
</body>
</html>
`;
}

/** Jendela konfirmasi (gaya `konfirmasi.js`), dengan isian "ketik HAPUS" bila diminta. */
function dialogKonfirmasi() {
    return `<dialog id="jendela-konfirmasi" class="jendela-konfirmasi" aria-labelledby="jendela-konfirmasi-judul">
        <form method="dialog" class="relative rounded-2xl bg-white shadow-angkat" data-konfirmasi-formulir>
            <div class="border-b border-gray-200 p-4 sm:px-6"><h2 class="text-lg font-bold text-gray-900" id="jendela-konfirmasi-judul">Lanjutkan?</h2></div>
            <div class="space-y-3 p-4 text-gray-700 sm:p-6">
                <p id="jendela-konfirmasi-isi"></p>
                <div hidden data-konfirmasi-ketik-wadah>
                    <label for="konfirmasi-ketik" class="${LABEL}">Ketik <strong data-konfirmasi-kata>HAPUS</strong> untuk melanjutkan</label>
                    <input id="konfirmasi-ketik" type="text" autocomplete="off" spellcheck="false" class="${ISIAN}" data-konfirmasi-ketik>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-200 p-4 sm:px-6">
                <button type="submit" value="batal" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-900 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100">Batal</button>
                <button type="submit" value="ya" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-red-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-800 focus:outline-none focus:ring-4 focus:ring-red-300 disabled:cursor-not-allowed disabled:opacity-50" data-konfirmasi-setuju>Lanjutkan</button>
            </div>
        </form>
    </dialog>`;
}
