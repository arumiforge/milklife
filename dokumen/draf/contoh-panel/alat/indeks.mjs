// Halaman daftar contoh F18-04.
import { tabGaris, pil, segmen, menuAksi, ikon, KARTU } from './bantu.mjs';

const contoh = [
    ['pengaturan-aturan-klasemen.html', 'Pengaturan › Aturan klasemen', 'settings', 'K388, K389, K390 butir 1, K391 butir 1', [
        'Tanpa 21 pil di atas halaman: daftar halaman Pengaturan ada di <strong>Menu bagian ini</strong> di kolom kanan, berkelompok, termasuk kelompok baru <strong>Sistem & akun</strong>.',
        'Teks penjelasan pindah ke <strong>Panduan</strong>. Di isi hanya satu baris keterangan di bawah label dan satu baris peringatan kuning.',
        'Ubah salah satu isian: <strong>bilah simpan</strong> muncul di bawah layar, kartu yang berubah diberi tanda <em>Diubah</em>, dan peramban memperingatkan bila Anda meninggalkan halaman.',
    ]],
    ['jadwal-pertandingan.html', 'Jadwal pertandingan', 'calendar-clock', 'K388, K389, K392 butir 1', [
        'Tabel jadwal langsung di atas. Tab hari bergaris bawah.',
        'Tombol <strong>Sesi & UPP</strong>, <strong>Impor Excel</strong>, dan <strong>Beri kode</strong> membuka laci dari kanan.',
        'Kolom kanan: sakelar Tampil untuk umum, Langkah berikutnya, Unduh jadwal, dan Panduan.',
    ]],
    ['rekap.html', 'Rekap', 'chart-column', 'K388, K389, K391 butir 4, K398 butir 5', [
        'Tab tingkat 1 bergaris bawah: Rekap / Sekolah per KU / Analitik.',
        'Enam jenis rekap pindah ke <strong>Menu bagian ini</strong> di kanan; angka atlet unik ke Ringkasan.',
        'Semua / Lunas / Menunggu menjadi <strong>tombol segmen</strong> di baris saringan (coba klik: baris tabel ikut tersaring). Saringan jarang pakai masuk <strong>Saringan lanjutan</strong>.',
    ]],
    ['isi-hasil.html', 'Isi hasil satu babak', 'trophy', 'K391 butir 2 dan 3, K396 butir 3', [
        'Kotak <strong>Pasal DQ</strong> hanya tampil bila Ket. = DQ. Coba ganti Ket. salah satu atlet.',
        '<strong>Kosongkan</strong> pindah ke menu ⋮ di judul kolom Per., Lint., dan Tiba, dengan jendela konfirmasi.',
        'Hapus babak ada di menu ⋮ kepala halaman, paling bawah dan merah; harus mengetik HAPUS karena babak sudah punya hasil.',
    ]],
];

export default `<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light">
    <title>Contoh tata letak panel admin</title>
    <link rel="stylesheet" href="aset/panel.css">
    <script src="aset/contoh.js"></script>
</head>
<body class="panel-admin bg-gray-50">
    <main id="isi" class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6">
        <header class="space-y-2">
            <p class="text-sm font-semibold text-oranye-700">Tahap 18 · F18-04 · untuk ditinjau pemilik</p>
            <h1 class="text-2xl font-bold text-gray-900 sm:text-3xl">Contoh tata letak panel admin</h1>
            <p class="max-w-3xl text-gray-700">Empat halaman contoh yang bisa diklik, sebelum tata letak baru dikerjakan di panel (gelombang 3). Semua data rekaan dan tidak ada yang tersimpan. Tombol yang belum punya contoh hanya memunculkan pesan singkat.</p>
        </header>

        <section class="${KARTU}" aria-labelledby="judul-ukuran">
            <h2 id="judul-ukuran" class="text-lg font-bold text-gray-900">Cara melihat</h2>
            <ul class="mt-2 space-y-2 text-sm text-gray-700">
                <li class="flex gap-2">${ikon('monitor', 'mt-0.5 size-4 shrink-0 text-gray-500')}<span><strong>Layar lebar (1280 px ke atas)</strong>: tiga kolom. Menu kiri dilipat dengan tombol ${ikon('panel-left', 'size-4')} di kiri atas, kolom kanan dengan tombol ${ikon('panel-right', 'size-4')} di kanan atas. Pilihan diingat peramban.</span></li>
                <li class="flex gap-2">${ikon('tablet', 'mt-0.5 size-4 shrink-0 text-gray-500')}<span><strong>Laptop kecil dan tablet (di bawah 1280 px)</strong>: kolom kanan menjadi laci. Buka dengan tombol <em>Menu bagian ini</em>, <em>Panduan</em>, atau <em>Ringkasan</em> di kepala halaman; tutup dengan Esc, tombol ×, atau klik di luar laci. Perkecil jendela peramban untuk mencobanya.</span></li>
                <li class="flex gap-2">${ikon('smartphone', 'mt-0.5 size-4 shrink-0 text-gray-500')}<span><strong>Ponsel (360 px)</strong>: menu kiri dari tombol ${ikon('menu', 'size-4')}, kolom kanan dari tombol ikon di kanan atas, menu bawah tetap.</span></li>
            </ul>
        </section>

        <section aria-labelledby="judul-daftar">
            <h2 id="judul-daftar" class="sr-only">Daftar contoh</h2>
            <ol class="grid gap-4 md:grid-cols-2">
                ${contoh.map(([href, judul, namaIkon, k, poin], i) => `<li class="${KARTU} flex flex-col">
                    <p class="text-xs font-semibold text-gray-500">Contoh ${i + 1} · ${k}</p>
                    <h3 class="mt-1 flex items-center gap-2 text-lg font-bold text-gray-900">${ikon(namaIkon, 'size-5 text-gray-500')}<a href="${href}" class="hover:underline">${judul}</a></h3>
                    <ul class="mt-2 flex-1 list-disc space-y-1 ps-5 text-sm text-gray-700">${poin.map((p) => `<li>${p}</li>`).join('')}</ul>
                    <p class="mt-3"><a href="${href}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-primary-900 px-3.5 text-sm font-semibold text-white hover:bg-primary-800 lg:min-h-9">Buka contoh${ikon('arrow-right', 'size-4')}</a></p>
                </li>`).join('')}
            </ol>
        </section>

        <section class="${KARTU} space-y-4" aria-labelledby="judul-navigasi">
            <div>
                <h2 id="judul-navigasi" class="text-lg font-bold text-gray-900">Tiga tingkat navigasi (K389)</h2>
                <p class="mt-1 text-sm text-gray-600">Tiap tingkat punya gaya sendiri, jadi admin tahu mana pindah halaman dan mana menyaring isi.</p>
            </div>
            <div class="grid gap-4 lg:grid-cols-3">
                <div><p class="mb-2 text-sm font-semibold text-gray-900">1. Tab bergaris bawah</p><p class="mb-2 text-xs text-gray-600">2–5 halaman sekelompok, di atas isi.</p>${tabGaris({ label: 'Contoh tab', butir: [{ label: 'Rekap', aktif: true }, { label: 'Sekolah per KU' }, { label: 'Analitik' }] })}</div>
                <div><p class="mb-2 text-sm font-semibold text-gray-900">2. Pil atau Menu bagian ini</p><p class="mb-2 text-xs text-gray-600">Daftar panjang di kolom kanan; pil untuk anak halaman yang pendek.</p>${pil({ label: 'Contoh pil', butir: [{ label: 'Pendaftaran', aktif: true }, { label: 'Keuangan' }, { label: 'Sekolah' }] })}</div>
                <div><p class="mb-2 text-sm font-semibold text-gray-900">3. Tombol segmen</p><p class="mb-2 text-xs text-gray-600">Menyaring isi di baris saringan.</p>${segmen({ label: 'Contoh segmen', butir: [{ label: 'Semua', aktif: true }, { label: 'Lunas' }, { label: 'Menunggu' }] })}</div>
            </div>
            <div class="flex flex-wrap items-center gap-3 border-t border-gray-200 pt-4">
                <p class="text-sm text-gray-700"><strong>Menu aksi ⋮</strong> (K391 butir 2): paling banyak 1–2 tombol tampil, sisanya di sini. Hapus selalu paling bawah dan merah.</p>
                ${menuAksi({ nama: 'Contoh menu aksi', butir: [{ label: 'Ubah', ikon: 'pencil' }, { label: 'Sembunyikan', ikon: 'eye-off' }, { label: 'Hapus', ikon: 'trash-2', bahaya: true, atr: { 'data-konfirmasi': 'Butir contoh ini akan dihapus. Ini hanya contoh, jadi tidak ada yang terhapus.', 'data-konfirmasi-judul': 'Hapus butir?', 'data-konfirmasi-tombol': 'Hapus' } }] })}
            </div>
        </section>

        <section class="${KARTU}" aria-labelledby="judul-tinjau">
            <h2 id="judul-tinjau" class="text-lg font-bold text-gray-900">Yang perlu Anda putuskan</h2>
            <ul class="mt-2 list-disc space-y-1 ps-5 text-sm text-gray-700">
                <li>Apakah urutan dan isi kolom kanan (Menu bagian ini, Panduan, Ringkasan dan keadaan, Tautan terkait dan unduhan) sudah pas.</li>
                <li>Apakah tombol pembuka laci di bawah 1280 px cukup jelas namanya.</li>
                <li>Apakah bilah simpan cukup dengan tombol Simpan saja, atau perlu tombol Batalkan perubahan.</li>
                <li>Menu samping contoh sudah memakai susunan K390 (Dokumen & Cetak dan Rekap UPP di kelompok Hasil), yang baru dikerjakan di gelombang 4.</li>
            </ul>
            <p class="mt-3 text-sm text-gray-600">Masukan Anda dicatat sebagai keputusan baru dan, bila perlu, mengubah tugas F18-05 sampai F18-07 sebelum gelombang 3 mulai.</p>
        </section>

        <p class="text-xs text-gray-500">CSS contoh ini dibangun dari CSS panel yang sama (<code>public/aset/tailwind/masukan.css</code>) ditambah gaya contoh di <code>aset/sumber.css</code>. Bangun ulang: <code>node dokumen/draf/contoh-panel/alat/bangun.mjs</code>.</p>
    </main>
    <div class="pesan-singkat" role="status" aria-live="polite" hidden data-pesan-singkat></div>
    <dialog id="jendela-konfirmasi" class="jendela-konfirmasi" aria-labelledby="jendela-konfirmasi-judul">
        <form method="dialog" class="relative rounded-2xl bg-white shadow-angkat" data-konfirmasi-formulir>
            <div class="border-b border-gray-200 p-4 sm:px-6"><h2 class="text-lg font-bold text-gray-900" id="jendela-konfirmasi-judul">Lanjutkan?</h2></div>
            <div class="space-y-3 p-4 text-gray-700 sm:p-6"><p id="jendela-konfirmasi-isi"></p><div hidden data-konfirmasi-ketik-wadah><input type="text" data-konfirmasi-ketik aria-label="Ketik kata konfirmasi"><strong data-konfirmasi-kata></strong></div></div>
            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-200 p-4 sm:px-6">
                <button type="submit" value="batal" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-900 hover:bg-gray-50">Batal</button>
                <button type="submit" value="ya" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-red-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-800" data-konfirmasi-setuju>Lanjutkan</button>
            </div>
        </form>
    </dialog>
</body>
</html>
`;
