<?php
/**
 * Halaman Bantuan (`/bantuan`, F9-04), tata letak baru Tailwind (`publik_tw`).
 *
 * Urutan: judul dan kotak cari, kartu kategori, panduan bergambar langkah
 * pendaftaran, tanya-jawab per kategori (akordeon Flowbite), lalu tombol WA
 * panitia. Pencarian langsung tanpa muat ulang di `aset/js/bantuan.js`: setiap
 * butir membawa `data-cari` (pertanyaan + jawaban polos, huruf kecil).
 * Alamat `/bantuan#faq-<id>` membuka tanya-jawab itu.
 *
 * Gambar G9-07 (kategori, kepala, tanya panitia) dan G9-03 (panduan) hanya
 * tampil bila berkasnya ada; selain itu ikon Lucide. Kepala G10-07 hanya di
 * separuh kanan dengan tepi kiri memudar, teks judul di separuh kiri (F10-10).
 *
 * @var CodeIgniter\View\View $this
 * @var string                $namaAcara
 * @var list<array<string, mixed>> $kategori lihat `IsiBantuan::kategori()`
 * @var list<array<string, mixed>> $panduan  lihat `IsiBantuan::panduan()`
 * @var array{wa_tanya: string|null, narahubung: list<array{nama: string, nomor: string, alamat: string}>} $kontak
 * @var string|null           $kepala   gambar kepala G9-07
 * @var string|null           $gambarWa gambar tanya panitia G9-07
 * @var App\Libraries\BukaTutupPendaftaran|null $bukaTutup keadaan pendaftaran
 * @var string|null           $waPanitia alamat WA panitia (K200)
 *
 * F12-04: bagian "Informasi terbaru" (`data-info-terbaru`) di bawah kepala:
 * keadaan pendaftaran ditutup dengan tautan ke tahap berikutnya (hanya
 * setelah ditutup), pengingat bukti cetak, dan keputusan resmi panitia tanpa
 * pengembalian uang (K200; judul dan isi diatur admin, K235, `JendelaKeputusan`,
 * tetap tampil walau jendelanya dinonaktifkan). Langkah panduan "Daftar ulang"
 * menyebut bukti cetak.
 *
 * K302 butir 4: setelah pendaftaran ditutup (juga mode arsip) panduan "Cara
 * mendaftar" tidak ditulis, dan kartu kategori serta daftar tanya-jawab
 * mendahulukan Hari lomba lalu Hasil dan juara, baru kategori pendaftaran
 * (urutan sisanya tetap). Pencarian tetap mencari semua tanya-jawab.
 */

$keputusan = App\Libraries\Pengumuman\JendelaKeputusan::isi();

// Ikon pengganti ditulis langsung supaya terbawa ke sprite Lucide (`npm run ikon`).
$ikonKategori = [
    'sebelum'    => ikon('clipboard-check', 'size-7'),
    'mengisi'    => ikon('smartphone', 'size-7'),
    'pembayaran' => ikon('landmark', 'size-7'),
    'cek'        => ikon('file-search', 'size-7'),
    'hari_lomba' => ikon('flag', 'size-7'),
    'hasil'      => ikon('trophy', 'size-7'),
];
$ikonPanduan = [
    ikon('school', 'size-8'), ikon('user-round', 'size-8'), ikon('users', 'size-8'), ikon('calculator', 'size-8'),
    ikon('upload', 'size-8'), ikon('file-check', 'size-8'), ikon('qr-code', 'size-8'),
];
$jumlah = array_sum(array_map(static fn (array $k): int => count($k['butir']), $kategori));
$adaWa  = $kontak['wa_tanya'] !== null || $kontak['narahubung'] !== [];
$bukaTutup ??= null;
$waPanitia ??= null;
$ditutup   = $bukaTutup !== null && $bukaTutup->keadaan() === App\Libraries\BukaTutupPendaftaran::DITUTUP;

// Setelah ditutup, kategori hari lomba dan hasil lebih dulu (K302 butir 4); `usort` stabil, urutan lain tetap.
if ($ditutup) {
    $urutDulu = ['hari_lomba' => 0, 'hasil' => 1];
    usort($kategori, static fn (array $a, array $b): int => ($urutDulu[$a['kunci']] ?? 2) <=> ($urutDulu[$b['kunci']] ?? 2));
}
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?>Bantuan – <?= esc($namaAcara) ?><?= $this->endSection() ?>

<?= $this->section('keterangan') ?>Jawaban untuk pertanyaan yang sering ditanyakan sekolah, dari mendaftar sampai hasil lomba.<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?php // Pita judul bersama (K247 butir 3, F14-10); kepala G10-07 di separuh kanan (F10-10), kotak cari di bawah keterangan. ?>
<?php $cariBantuan = null; ?>
<?php if ($jumlah > 0) : ?>
<?php ob_start() ?>
    <form role="search" data-cari-bantuan>
        <label for="cari-bantuan" class="mb-2 block font-semibold text-gray-900">Cari pertanyaan</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-4 text-gray-500"><?= ikon('search', 'size-5') ?></span>
            <input type="search" id="cari-bantuan" class="block min-h-12 w-full rounded-xl border border-gray-300 bg-white ps-12 pe-4 text-base text-gray-900 shadow-lembut focus:border-primary-600 focus:ring-4 focus:ring-primary-100" placeholder="Contoh: bukti transfer, foto ofisial, KU 10" autocomplete="off" aria-describedby="hasil-cari-bantuan">
        </div>
        <p id="hasil-cari-bantuan" class="mt-2 min-h-6 text-sm text-gray-600" aria-live="polite"></p>
    </form>
<?php $cariBantuan = ob_get_clean(); ?>
<?php endif ?>
<?= view('tata_letak/_judul_halaman_tw', [
    'inggris' => 'Need Help?',
    'judul'   => 'Bantuan',
    'ikon'    => 'life-buoy',
    'id'      => 'judul-bantuan',
    'kepala'  => $kepala,
    'gambar'  => 'judul/bantuan.webp',
    'teks'    => 'Jawaban untuk pertanyaan yang sering ditanyakan sekolah, dari mendaftar sampai hasil lomba.',
    'isi'     => $cariBantuan,
], ['saveData' => false]) ?>

<div class="mx-auto max-w-screen-xl px-4">
    <section class="mt-8" aria-labelledby="judul-info-terbaru" data-info-terbaru>
        <h2 id="judul-info-terbaru" class="text-2xl font-bold text-primary-900">Informasi terbaru</h2>
        <div class="mt-4 grid gap-4 <?= $ditutup ? 'lg:grid-cols-3' : 'md:grid-cols-2' ?>">
            <?php if ($ditutup) : ?>
                <div class="flex flex-col gap-3 rounded-2xl border-2 border-primary-900 bg-primary-900 p-5 text-white shadow-lembut" data-sorot-tutup="bantuan">
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-oranye-600 px-3 py-1 text-xs font-bold uppercase tracking-wide"><?= ikon('lock', 'size-3.5') ?><?= esc($bukaTutup->label()) ?></span>
                    <?php if ($bukaTutup->arsip()) : ?>
                        <?php // Mode arsip (F15-03): tanpa tahap berikutnya, arahkan ke hasil. ?>
                        <h3 class="text-lg font-bold"><?= esc(App\Libraries\ModeArsip::judul()) ?></h3>
                        <p class="text-primary-100">Pendaftaran dan daftar ulang sudah ditutup. Terima kasih sudah ikut. Hasil lomba dan klasemen sekolah tetap bisa dilihat.</p>
                        <a class="mt-auto inline-flex min-h-11 items-center gap-1.5 font-semibold text-oranye-300 hover:underline" href="<?= site_url('hasil') ?>" data-tautan-arsip><?= ikon('trophy', 'size-4') ?>Lihat hasil lomba</a>
                    <?php else : ?>
                        <h3 class="text-lg font-bold"><?= esc(App\Libraries\InfoPeserta::TUTUP_JUDUL) ?></h3>
                        <p class="text-primary-100"><?= esc($bukaTutup->kalimat()) ?> Atlet tidak bisa ditambah lagi. Atlet yang berhalangan bisa digantikan lewat panitia.</p>
                        <a class="mt-auto inline-flex min-h-11 items-center gap-1.5 font-semibold text-oranye-300 hover:underline" href="<?= site_url('/') ?>#tahap-berikutnya"><?= ikon('calendar-days', 'size-4') ?>Lihat tahap berikutnya</a>
                    <?php endif ?>
                </div>
            <?php endif ?>
            <div class="flex flex-col gap-3 rounded-2xl border-2 border-oranye-300 bg-oranye-50 p-5 shadow-lembut" data-pengingat-cetak>
                <span class="inline-flex size-10 items-center justify-center rounded-full bg-oranye-500 text-white" aria-hidden="true"><?= ikon('printer', 'size-5') ?></span>
                <h3 class="text-lg font-bold text-gray-900"><?= esc(App\Libraries\InfoPeserta::CETAK_JUDUL) ?></h3>
                <p class="text-gray-700"><?= esc(App\Libraries\InfoPeserta::CETAK_TEKS) ?></p>
                <a class="mt-auto inline-flex min-h-11 items-center gap-1.5 font-semibold text-primary-700 hover:underline" href="<?= site_url('cek-pendaftaran') ?>"><?= ikon('search', 'size-4') ?>Cetak bukti di Cek Pendaftaran</a>
            </div>
            <div class="flex flex-col gap-3 rounded-2xl border border-primary-200 bg-white p-5 shadow-lembut" data-keputusan-tetap>
                <span class="inline-flex size-10 items-center justify-center rounded-full bg-primary-900 text-white" aria-hidden="true"><?= ikon('megaphone', 'size-5') ?></span>
                <h3 class="text-lg font-bold text-gray-900"><?= esc($keputusan['judul']) ?></h3>
                <p class="break-words text-gray-700"><?= esc($keputusan['ringkas']) ?></p>
                <?php if ($waPanitia !== null) : ?>
                    <a class="mt-auto inline-flex min-h-11 items-center gap-1.5 font-semibold text-green-800 hover:underline" href="<?= esc($waPanitia, 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= ikon('message-circle', 'size-4') ?>Hubungi panitia lewat WA<span class="sr-only"> (di tab baru)</span></a>
                <?php endif ?>
            </div>
        </div>
    </section>

    <?php if ($kategori !== []) : ?>
        <nav class="mt-8" aria-label="Kategori bantuan" data-bagian-kategori>
            <ul class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
                <?php foreach ($kategori as $k) : ?>
                    <li>
                        <a href="#<?= esc($k['id'], 'attr') ?>" class="flex h-full min-h-11 flex-col gap-2 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut transition hover:border-gray-300 hover:shadow-angkat focus:outline-none focus:ring-4 focus:ring-primary-200 sm:flex-row sm:items-center sm:gap-4">
                            <?php if ($k['gambar'] !== null) : ?>
                                <img src="<?= esc($k['gambar']) ?>" alt="" class="size-16 shrink-0 sm:size-20" width="480" height="480" loading="lazy">
                            <?php else : ?>
                                <span class="inline-flex shrink-0 text-primary-700 [&_.ikon]:size-10"><?= $ikonKategori[$k['kunci']] ?? ikon('circle-help', 'size-10') ?></span>
                            <?php endif ?>
                            <span>
                                <span class="block font-bold text-gray-900"><?= esc($k['label']) ?></span>
                                <span class="mt-0.5 hidden text-sm text-gray-600 sm:block"><?= esc($k['keterangan']) ?></span>
                                <span class="mt-0.5 block text-sm text-primary-700"><?= count($k['butir']) ?> pertanyaan</span>
                            </span>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        </nav>
    <?php endif ?>

    <?php // Panduan mendaftar hanya selama pendaftaran belum ditutup (K302 butir 4). ?>
    <?php if (! $ditutup) : ?>
        <section class="mt-12" aria-labelledby="judul-panduan" data-bagian-panduan>
            <h2 id="judul-panduan" class="text-2xl font-bold text-primary-900">Cara mendaftar</h2>
            <p class="mt-1 text-gray-600">Tidak perlu akun. Ikuti langkah ini dari HP atau komputer.</p>
            <ol class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($panduan as $i => $p) : ?>
                    <li class="flex flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lembut">
                        <?php if ($p['gambar'] !== null) : ?>
                            <img src="<?= esc($p['gambar']) ?>" alt="" class="aspect-[4/3] w-full bg-primary-50 object-cover" width="1200" height="900" loading="lazy">
                        <?php else : ?>
                            <span class="flex aspect-[4/3] w-full items-center justify-center bg-primary-50 text-primary-700"><?= $ikonPanduan[$i] ?? ikon('circle-help', 'size-8') ?></span>
                        <?php endif ?>
                        <div class="flex gap-3 p-4">
                            <span class="w-6 shrink-0 font-tampilan text-3xl font-extrabold leading-none text-oranye-600" aria-hidden="true"><?= (int) $p['nomor'] ?></span>
                            <div>
                                <h3 class="font-bold text-gray-900"><span class="sr-only">Langkah <?= (int) $p['nomor'] ?>: </span><?= esc($p['judul']) ?></h3>
                                <p class="mt-1 text-sm text-gray-700"><?= esc($p['keterangan']) ?></p>
                            </div>
                        </div>
                    </li>
                <?php endforeach ?>
            </ol>
        </section>
    <?php endif ?>

    <div class="mt-12 space-y-10" data-daftar-faq>
        <?php if ($kategori === []) : ?>
            <?= komponen('kosong', ['gambar' => 'gambar/bantuan/tanya-panitia.webp', 'ikon' => 'message-circle', 'judul' => 'Tanya-jawab belum tersedia', 'teks' => 'Panitia sedang menyiapkan jawaban. Untuk sementara, tanyakan langsung lewat WhatsApp di bawah.']) ?>
        <?php endif ?>

        <?php foreach ($kategori as $k) : ?>
            <section id="<?= esc($k['id'], 'attr') ?>" class="scroll-mt-24" aria-labelledby="judul-<?= esc($k['id'], 'attr') ?>" data-kategori-faq>
                <h2 id="judul-<?= esc($k['id'], 'attr') ?>" class="mb-4 flex items-center gap-3 text-xl font-bold text-primary-900">
                    <span class="inline-flex text-primary-700 [&_.ikon]:size-7"><?= $ikonKategori[$k['kunci']] ?? ikon('circle-help', 'size-7') ?></span>
                    <?= esc($k['label']) ?>
                </h2>
                <div id="akordeon-<?= esc($k['id'], 'attr') ?>" data-accordion="collapse" data-active-classes="bg-primary-50 text-primary-900" data-inactive-classes="text-gray-900" class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lembut">
                    <?php foreach ($k['butir'] as $b) : ?>
                        <?php $id = (int) $b['id']; ?>
                        <div id="faq-<?= $id ?>" class="scroll-mt-24 border-b border-gray-200 last:border-b-0" data-butir-faq data-cari="<?= esc($b['cari'], 'attr') ?>">
                            <h3 id="faq-kepala-<?= $id ?>">
                                <button type="button" class="flex min-h-14 w-full items-center justify-between gap-3 px-5 py-3 text-start font-semibold hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-inset focus:ring-primary-200" data-accordion-target="#faq-isi-<?= $id ?>" aria-expanded="false" aria-controls="faq-isi-<?= $id ?>">
                                    <span><?= esc($b['pertanyaan']) ?></span><?= ikon('chevron-down', 'size-5 shrink-0 transition-transform') ?>
                                </button>
                            </h3>
                            <div id="faq-isi-<?= $id ?>" class="hidden" aria-labelledby="faq-kepala-<?= $id ?>">
                                <div class="format max-w-none px-5 pt-1 pb-5 text-gray-700 format-primary">
                                    <?= $b['jawaban'] ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
            </section>
        <?php endforeach ?>

        <div class="hidden" data-cari-kosong>
            <?= komponen('kosong', ['gambar' => 'gambar/keadaan/tidak-ketemu.webp', 'ikon' => 'search', 'judul' => 'Belum ada jawaban yang cocok', 'teks' => 'Coba kata lain yang lebih pendek, misalnya "foto", "transfer", atau "NISN". Atau tanyakan langsung ke panitia lewat WhatsApp di bawah.']) ?>
        </div>
    </div>

    <section class="mt-12 flex flex-col items-center gap-6 rounded-2xl bg-green-50 p-6 text-center sm:flex-row sm:text-start" aria-labelledby="judul-tanya-panitia" id="tanya-panitia">
        <?php if ($gambarWa !== null) : ?>
            <img src="<?= esc($gambarWa) ?>" alt="" class="size-28 shrink-0" width="480" height="480" loading="lazy">
        <?php else : ?>
            <?= ikon('message-circle', 'size-14 shrink-0 text-green-700') ?>
        <?php endif ?>
        <div class="flex-1">
            <h2 id="judul-tanya-panitia" class="text-xl font-bold text-gray-900">Masih bingung? Tanya panitia</h2>
            <p class="mt-1 text-gray-700">
                <?= $adaWa ? 'Kirim pesan WhatsApp. Sebutkan nama sekolah, dan ID pendaftaran bila sudah mendaftar.' : 'Nomor WhatsApp panitia belum diumumkan. Lihat petunjuk teknis di halaman Unduhan.' ?>
            </p>
            <?php if ($adaWa) : ?>
                <div class="mt-4 flex flex-wrap justify-center gap-3 sm:justify-start">
                    <?php if ($kontak['wa_tanya'] !== null) : ?>
                        <a href="<?= esc($kontak['wa_tanya'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800 focus:outline-none focus:ring-4 focus:ring-green-300">
                            <?= ikon('message-circle') ?>Tanya lewat WA
                        </a>
                    <?php endif ?>
                    <?php foreach ($kontak['narahubung'] as $n) : ?>
                        <a href="<?= esc($n['alamat'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-green-300 bg-white px-5 py-2.5 text-sm font-semibold text-green-900 hover:bg-green-100 focus:outline-none focus:ring-4 focus:ring-green-200">
                            <?= ikon('phone') ?><?= esc($n['nama']) ?> (<?= esc($n['nomor']) ?>)
                        </a>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/bantuan.js') ?>"></script>
<?= $this->endSection() ?>
