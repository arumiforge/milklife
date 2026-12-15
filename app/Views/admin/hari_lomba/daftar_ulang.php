<?php
/**
 * Daftar ulang seperti daftar hadir (F8-03, F12-01; K195), tata letak
 * `admin_tw`. Data dari `DaftarUlangController::index()`.
 *
 * Bagian atas tetap ada untuk pindai berikutnya:
 * - `#pemindai`: tombol kamera, tampil bila peramban bisa membuka kamera.
 *   Kamera terbuka di lapisan penuh `#lapisan-kamera`; kode QR dibaca
 *   `BarcodeDetector` atau jsQR lokal (`data-jsqr`), lalu formulir dikirim.
 * - `#formulir-cari` / `#isian-id` (`data-isian-pindai`): untuk alat pindai
 *   USB/Bluetooth (mengetik lalu Enter) dan ketik ID. Di perangkat bertetikus
 *   isian ini selalu siap menerima ketikan (`aset/js/daftar-ulang.js`).
 *   Isian yang sama menerima nama sekolah (F15-35, K304 butir 6); bila cocok
 *   lebih dari satu pendaftaran tampil `#pilihan-sekolah` (sekolah, ID, jumlah
 *   atlet, keadaan daftar ulang, `[data-pilihan]`) untuk dipilih satu.
 *   Placeholder singkat (K308): "ID atau nama sekolah", catatan BIB "Diwakili guru".
 *
 * Kartu hasil `#hasil-daftar-ulang`: data sekolah, `#kartu-bib` (Ofisial
 * hadir, BIB diambil / batal), lalu `#daftar-atlet` dengan Ikut / Tidak ikut
 * per atlet (`#atlet-<id>`, `data-keadaan`), Semua ikut, dan batal.
 * Pendaftaran belum Lunas hanya ditampilkan dengan peringatan.
 *
 * ikon-sprite: camera camera-off ticket-check user-check user-x undo-2 check-check circle-dashed
 *
 * @var CodeIgniter\View\View $this
 * @var string                $masukan isian sebelumnya bila tidak ditemukan
 * @var string|null           $galat
 * @var list<array{id: int, id_pendaftaran: string, nama_sekolah: string, kabupaten: string, jumlah_atlet: int, keadaan: string}>|null $pilihan `DaftarUlangController::cariSekolah()`, bila cocok lebih dari satu
 * @var array{pendaftaran: array<string, mixed>, id: int, daftar_ulang: array<string, mixed>|null, atlet: list<array<string, mixed>>, digabung_dari: string|null}|null $hasil
 */

use App\Controllers\Admin\DaftarUlangController;
use App\Libraries\DataPendaftaran;
use App\Libraries\HariLomba\AtletIkut;
use App\Libraries\PesertaPublik;

$p        = $hasil['pendaftaran'] ?? null;
$atlet    = $hasil['atlet'] ?? [];
$bib      = $hasil['daftar_ulang'] ?? null;
$lunas    = $p !== null && $p['status'] === 'lunas';
$jumlah   = array_count_values(array_column($atlet, 'keadaan')) + [AtletIkut::IKUT => 0, AtletIkut::TIDAK_IKUT => 0, AtletIkut::BELUM => 0];
$tautan   = 'font-semibold text-primary-700 underline';
$isian    = 'block min-h-12 w-full min-w-0 rounded-lg border border-gray-300 bg-white p-2.5 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100';
$label    = kelas_label();
$ofisial  = array_values(array_unique(array_filter(array_map(static fn (array $o): string => trim((string) ($o['nama'] ?? '')), $p['penanggung_jawab'] ?? []))));
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Daftar ulang<?= $this->endSection() ?>
<?php // Tindakan berulang hari lomba: galat tetap kotak di atas isi, bukan jendela (F16-06, K322). ?>
<?= $this->section('pesan_singkat') ?>1<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-cari" id="kotak-pindai">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-gray-900" id="judul-cari">Pindai kode QR bukti pendaftaran</h2>
                <p class="mt-1 text-sm text-gray-600">Ofisial menunjukkan bukti pendaftaran yang dicetak atau di ponsel. Setelah satu sekolah selesai, pindai sekolah berikutnya di sini.</p>
            </div>
            <?= gambar_opsional('admin/daftar-ulang.webp', ['class' => 'hidden h-20 w-auto shrink-0 sm:block', 'data-gambar-admin' => 'daftar-ulang']) ?>
        </div>

        <div id="pemindai" class="mt-3" hidden>
            <?= komponen('tombol', ['label' => $p === null ? 'Pindai dengan kamera' : 'Pindai sekolah berikutnya', 'ikon' => 'camera', 'ukuran' => 'besar', 'blok' => true, 'atribut' => ['id' => 'tombol-pindai']]) ?>
        </div>

        <form action="<?= site_url('admin/daftar-ulang') ?>" method="get" id="formulir-cari" class="mt-3">
            <label class="<?= $label ?>" for="isian-id">Alat pindai, ID pendaftaran, atau nama sekolah</label>
            <div class="flex gap-2">
                <input class="<?= $isian ?> flex-1 sm:text-sm" type="text" id="isian-id" name="id" value="<?= esc($masukan, 'attr') ?>" placeholder="ID atau nama sekolah"
                    autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="search" required data-isian-pindai aria-describedby="keterangan-pindai">
                <?= komponen('tombol', ['label' => 'Cari', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'search', 'kelas' => 'min-h-12 shrink-0']) ?>
            </div>
            <p class="mt-1.5 text-sm text-gray-600" id="keterangan-pindai">
                Alat pindai USB atau Bluetooth: arahkan ke kode QR, hasilnya terkirim sendiri. Bisa juga ketik ID pendaftaran (misalnya MAC2A0000126) atau paling sedikit 3 huruf nama sekolah, lalu tekan Cari.
            </p>
        </form>

        <p class="mt-2 text-sm text-gray-600" id="tanpa-pemindai" hidden>
            Kamera tidak bisa dipakai di peramban ini. Pakai alat pindai, ketik ID pendaftaran, atau buka halaman ini di Chrome pada ponsel.
        </p>
    </section>

    <?php // Lapisan kamera: menutupi layar selama memindai, ditutup otomatis setelah kode QR terbaca. ?>
    <div id="lapisan-kamera" class="fixed inset-0 z-50 flex flex-col items-center justify-center gap-4 bg-gray-950/95 p-4" role="dialog" aria-modal="true" aria-labelledby="judul-kamera" hidden
        data-jsqr="<?= aset('vendor/jsqr/jsQR.js') ?>">
        <h2 class="text-lg font-bold text-white" id="judul-kamera">Arahkan kamera ke kode QR</h2>
        <div class="relative aspect-square w-full max-w-md overflow-hidden rounded-2xl bg-black">
            <video id="video-pindai" muted playsinline class="size-full object-cover"></video>
            <div class="pointer-events-none absolute inset-[12%] rounded-xl border-4 border-white/80" aria-hidden="true"></div>
        </div>
        <p class="min-h-6 text-center text-white" id="status-pindai" role="status" aria-live="polite"></p>
        <?= komponen('tombol', ['label' => 'Tutup kamera', 'varian' => 'kedua', 'ikon' => 'camera-off', 'ukuran' => 'besar', 'kelas' => 'w-full max-w-md', 'atribut' => ['id' => 'tombol-berhenti']]) ?>
    </div>

    <?php if ($galat !== null) : ?>
        <?php ob_start() ?>
            <p><?= esc($galat) ?></p>
        <?= komponen('peringatan', ['jenis' => 'bahaya', 'isi' => ob_get_clean(), 'atribut' => ['role' => 'alert', 'id' => 'galat-cari']]) ?>
    <?php endif ?>

    <?php if ($pilihan !== null) : ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-pilihan-sekolah" id="pilihan-sekolah">
            <h2 class="text-lg font-bold text-gray-900" id="judul-pilihan-sekolah"><?= count($pilihan) ?> pendaftaran cocok dengan "<?= esc($masukan) ?>"</h2>
            <p class="mt-1 text-sm text-gray-600">Pilih pendaftaran sekolah yang datang.<?= count($pilihan) >= DaftarUlangController::BATAS_PILIHAN ? ' Hanya ' . DaftarUlangController::BATAS_PILIHAN . ' yang pertama ditampilkan. Ketik nama yang lebih lengkap bila sekolahnya belum ada.' : '' ?></p>
            <ul class="mt-3 divide-y divide-gray-200 rounded-xl border border-gray-200">
                <?php foreach ($pilihan as $pil) : ?>
                    <?php $warnaPil = ['sudah' => 'hijau', 'belum' => 'kuning', 'menunggu' => 'abu'][$pil['keadaan']] ?? 'abu'; ?>
                    <li class="relative flex flex-wrap items-center gap-x-4 gap-y-1 px-3 py-2 hover:bg-gray-50" data-pilihan="<?= esc($pil['id_pendaftaran'], 'attr') ?>" data-keadaan-pilihan="<?= esc($pil['keadaan'], 'attr') ?>">
                        <div class="min-w-0 flex-1 basis-56">
                            <a class="font-semibold break-words text-primary-800 underline after:absolute after:inset-0 hover:no-underline" href="<?= site_url('admin/daftar-ulang') . '?id=' . rawurlencode($pil['id_pendaftaran']) ?>"><?= esc($pil['nama_sekolah']) ?></a>
                            <p class="text-sm text-gray-600"><?= esc($pil['id_pendaftaran']) ?><?= $pil['kabupaten'] !== '' ? ' · ' . esc($pil['kabupaten']) : '' ?></p>
                        </div>
                        <p class="text-sm whitespace-nowrap text-gray-700 tabular-nums" data-jumlah-atlet><?= (int) $pil['jumlah_atlet'] ?> atlet</p>
                        <?= komponen('lencana', ['label' => DaftarUlangController::KEADAAN_PILIHAN[$pil['keadaan']] ?? $pil['keadaan'], 'warna' => $warnaPil]) ?>
                    </li>
                <?php endforeach ?>
            </ul>
        </section>
    <?php endif ?>

    <?php if ($p !== null) : ?>
        <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-sekolah" id="hasil-daftar-ulang" data-pendaftaran="<?= esc($p['id_pendaftaran'], 'attr') ?>">
            <?php if ($hasil['digabung_dari'] !== null) : ?>
                <?php ob_start() ?>
                    ID <?= esc($hasil['digabung_dari']) ?> sudah digabung ke <?= esc($p['id_pendaftaran']) ?> (pendaftaran sekolah yang sama). Yang tampil di bawah ini pendaftaran gabungannya.
                <?= komponen('peringatan', ['jenis' => 'info', 'isi' => ob_get_clean(), 'atribut' => ['id' => 'keterangan-gabung']]) ?>
            <?php endif ?>

            <div>
                <h2 class="text-xl font-bold break-words text-gray-900" id="judul-sekolah"><?= esc($p['nama_sekolah']) ?></h2>
                <p class="mt-1 text-gray-600">
                    <a href="<?= site_url('admin/pendaftaran/' . $hasil['id']) ?>" class="<?= $tautan ?>"><?= esc($p['id_pendaftaran']) ?></a>
                    <?php if ($p['npsn'] !== null) : ?> · NPSN <?= esc($p['npsn']) ?><?php endif ?>
                    <?php if ($p['kabupaten'] !== null && $p['kabupaten'] !== '') : ?> · <?= esc($p['kabupaten']) ?><?php endif ?>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2" id="status-pendaftaran">
                <?php if ($p['ditolak_semua']) : ?>
                    <?= komponen('lencana', ['label' => DataPendaftaran::LABEL_DITOLAK_SEMUA, 'warna' => 'merah', 'ikon' => 'user-x']) ?>
                <?php elseif ($lunas) : ?>
                    <?= komponen('lencana', ['label' => 'Lunas', 'warna' => 'hijau', 'ikon' => 'circle-check']) ?>
                <?php else : ?>
                    <?= komponen('lencana', ['label' => 'Menunggu', 'warna' => 'kuning', 'ikon' => 'hourglass']) ?>
                <?php endif ?>
                <?php if ($lunas) : ?>
                    <?= $bib !== null
                        ? komponen('lencana', ['label' => 'BIB sudah diambil', 'warna' => 'hijau', 'ikon' => 'ticket-check'])
                        : komponen('lencana', ['label' => 'BIB belum diambil', 'warna' => 'kuning', 'ikon' => 'circle-dashed']) ?>
                <?php endif ?>
            </div>

            <?php if ($atlet !== []) : ?>
                <dl class="grid grid-cols-2 gap-2 sm:grid-cols-4" id="jumlah-atlet">
                    <?php foreach ([
                        'atlet'               => ['Atlet', count($atlet), ''],
                        AtletIkut::IKUT       => ['Ikut', $jumlah[AtletIkut::IKUT], 'bg-green-600'],
                        AtletIkut::TIDAK_IKUT => ['Tidak ikut', $jumlah[AtletIkut::TIDAK_IKUT], 'bg-red-600'],
                        AtletIkut::BELUM      => ['Belum diverifikasi', $jumlah[AtletIkut::BELUM], 'bg-yellow-400'],
                    ] as $kunci => [$labelAngka, $nilai, $titik]) : ?>
                        <?php // Kartu angka netral; warna hanya pada titik kecil (F15-38, K305 butir 4). ?>
                        <div class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-gray-900" data-jumlah="<?= $kunci ?>">
                            <dt class="flex items-center gap-1.5 text-sm font-medium text-gray-600"><?php if ($titik !== '') : ?><span class="size-1.5 shrink-0 rounded-full <?= $titik ?>" aria-hidden="true"></span><?php endif ?><?= esc($labelAngka) ?></dt>
                            <dd class="text-2xl font-bold tabular-nums" data-nilai><?= $nilai ?></dd>
                        </div>
                    <?php endforeach ?>
                </dl>
            <?php endif ?>

            <?php if (! $lunas && ! $p['ditolak_semua']) : ?>
                <?php ob_start() ?>
                    <strong>Pendaftaran ini belum Lunas.</strong> Atletnya belum punya nomor atlet (BIB), dan daftar ulang belum bisa dicatat.
                    Bila sekolah membayar di tempat, tandai Lunas dulu di <a href="<?= site_url('admin/pendaftaran/' . $hasil['id']) ?>" class="font-semibold underline">rincian pendaftaran</a>, lalu pindai lagi.
                <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => ob_get_clean(), 'atribut' => ['role' => 'alert', 'id' => 'peringatan-menunggu']]) ?>
            <?php elseif ($p['ditolak_semua']) : ?>
                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm text-gray-800" id="peringatan-ditolak">Semua atlet pendaftaran ini ditolak panitia. Tidak ada atlet yang ikut lomba.</div>
            <?php endif ?>

            <?php if ($lunas && $atlet !== []) : ?>
                <div id="kartu-bib" class="scroll-mt-24 rounded-xl border border-gray-200 bg-white p-4">
                    <h3 class="flex flex-wrap items-center gap-2 text-base font-bold text-gray-900">Ofisial dan BIB <?= komponen('lencana', ['label' => $bib !== null ? 'BIB diambil' : 'Belum diambil', 'warna' => $bib !== null ? 'hijau' : 'kuning']) ?></h3>
                    <?php if ($bib !== null) : ?>
                        <p class="mt-1 flex items-start gap-2 text-gray-800" id="bib-tercatat">
                            <?= ikon('ticket-check', 'mt-0.5 shrink-0 text-green-600') ?>
                            <span>
                                Ofisial hadir, BIB diambil <?= esc(tanggal_id($bib['bib_diambil_pada'], true)) ?>, dicatat <?= esc($bib['petugas']) ?>.
                                <?php if ($bib['nama_pengambil'] !== null) : ?><br>Pengambil: <strong><?= esc($bib['nama_pengambil']) ?></strong>.<?php endif ?>
                                <?php if ($bib['catatan'] !== null) : ?><br>Catatan: <?= esc($bib['catatan']) ?><?php endif ?>
                            </span>
                        </p>
                        <form action="<?= site_url('admin/daftar-ulang/' . $hasil['id'] . '/batal-bib') ?>" method="post" class="mt-2" id="formulir-batal-bib"
                            data-konfirmasi="<?= esc('Catatan BIB diambil untuk ' . $p['nama_sekolah'] . ' akan dihapus. Verifikasi atlet tidak berubah.', 'attr') ?>" data-konfirmasi-judul="Batalkan BIB diambil?" data-konfirmasi-tombol="Batalkan">
                            <?= csrf_field() ?>
                            <?= komponen('tombol', ['label' => 'Batalkan', 'tipe' => 'submit', 'varian' => 'hantu', 'ikon' => 'undo-2', 'ukuran' => 'kecil']) ?>
                        </form>
                    <?php else : ?>
                        <form action="<?= site_url('admin/daftar-ulang/' . $hasil['id'] . '/bib') ?>" method="post" class="mt-2 space-y-3" id="formulir-bib">
                            <?= csrf_field() ?>
                            <div>
                                <label class="<?= $label ?>" for="nama-pengambil">Nama ofisial yang mengambil <span class="font-normal text-gray-600">(boleh kosong)</span></label>
                                <input class="<?= $isian ?> sm:text-sm" type="text" id="nama-pengambil" name="nama_pengambil" maxlength="100" autocomplete="off"<?= $ofisial !== [] ? ' list="daftar-ofisial"' : '' ?>>
                                <?php if ($ofisial !== []) : ?>
                                    <datalist id="daftar-ofisial">
                                        <?php foreach ($ofisial as $nama) : ?><option value="<?= esc($nama, 'attr') ?>"></option><?php endforeach ?>
                                    </datalist>
                                <?php endif ?>
                            </div>
                            <details class="text-sm">
                                <summary class="lipat min-h-11 cursor-pointer py-2 font-semibold text-primary-700">Tambah catatan</summary>
                                <label class="<?= $label ?>" for="catatan-bib">Catatan</label>
                                <input class="<?= $isian ?> sm:text-sm" type="text" id="catatan-bib" name="catatan" maxlength="255" autocomplete="off" placeholder="Diwakili guru">
                            </details>
                            <?= komponen('tombol', ['label' => 'Ofisial hadir, BIB diambil', 'tipe' => 'submit', 'varian' => 'oranye', 'ukuran' => 'besar', 'blok' => true, 'ikon' => 'ticket-check', 'atribut' => ['id' => 'tombol-bib']]) ?>
                        </form>
                    <?php endif ?>
                </div>
            <?php endif ?>

            <div id="daftar-atlet" class="scroll-mt-24 space-y-3">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <h3 class="text-base font-bold text-gray-900">Verifikasi atlet</h3>
                    <?php if ($lunas && $atlet !== []) : ?>
                        <p class="text-sm text-gray-600">Tanyakan ke ofisial: atlet mana yang ikut lomba?</p>
                    <?php endif ?>
                </div>

                <?php if ($lunas && $jumlah[AtletIkut::BELUM] > 0) : ?>
                    <form action="<?= site_url('admin/daftar-ulang/' . $hasil['id'] . '/ikut') ?>" method="post" id="formulir-ikut-semua">
                        <?= csrf_field() ?>
                        <input type="hidden" name="semua" value="1">
                        <input type="hidden" name="nilai" value="<?= AtletIkut::IKUT ?>">
                        <?= komponen('tombol', ['label' => ($jumlah[AtletIkut::BELUM] === count($atlet) ? 'Semua ikut' : 'Sisanya ikut') . ' (' . $jumlah[AtletIkut::BELUM] . ' atlet)', 'tipe' => 'submit', 'ukuran' => 'besar', 'blok' => true, 'ikon' => 'check-check']) ?>
                    </form>
                <?php endif ?>

                <ul class="divide-y divide-gray-100 overflow-hidden rounded-xl border border-gray-200">
                    <?php foreach ($atlet as $a) : ?>
                        <?php
                        $keadaan = $a['keadaan'];
                        $latar   = '';
                        $alamat  = site_url('admin/daftar-ulang/' . $hasil['id'] . '/ikut');
                        $tombol  = static function (string $nilai, string $teks, string $ikonTombol, bool $tekan, string $warnaTekan) use ($alamat, $a): string {
                            // Ponsel: dua tombol besar 48 px berbagi lebar; layar lebar: ringkas
                            // berdampingan, 36 px dengan tetikus (K324 butir 1, F16-08).
                            return '<form action="' . esc($alamat, 'attr') . '" method="post" class="min-w-0 flex-1 sm:flex-none">' . csrf_field()
                                . '<input type="hidden" name="atlet[]" value="' . $a['id'] . '">'
                                . '<input type="hidden" name="nilai" value="' . $nilai . '">'
                                . '<button type="submit" aria-pressed="' . ($tekan ? 'true' : 'false') . '" data-tombol-ikut="' . $nilai . '" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg border px-4 text-sm font-semibold whitespace-nowrap focus:outline-none focus:ring-4 sm:min-h-11 sm:w-auto sm:px-3 lg:pointer-fine:min-h-9 '
                                . ($tekan ? $warnaTekan : 'border-gray-300 bg-white text-gray-900 hover:bg-gray-50 focus:ring-gray-100') . '">'
                                . ikon($ikonTombol, 'size-4') . esc($teks) . '</button></form>';
                        };
                        ?>
                        <li id="atlet-<?= $a['id'] ?>" class="scroll-mt-24 px-3 py-2 sm:px-4 target:ring-4 target:ring-primary-200 target:ring-inset <?= $latar ?>" data-atlet="<?= $a['id'] ?>" data-keadaan="<?= $keadaan ?>">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 sm:flex-nowrap">
                                <div class="min-w-16 shrink-0 font-mono text-xl font-bold text-gray-900 tabular-nums"><?= $a['nomor_dada'] !== null ? esc($a['nomor_dada']) : '<span class="font-sans text-sm font-normal text-gray-500">Belum ada</span>' ?></div>
                                <div class="min-w-0 flex-1 basis-48">
                                    <div class="font-semibold break-words text-gray-900"><?= esc($a['nama']) ?></div>
                                    <div class="text-sm text-gray-600"><?= esc($a['kelompok_umur']) ?> · <?= esc(PesertaPublik::JENIS_KELAMIN[$a['jenis_kelamin']] ?? $a['jenis_kelamin']) ?> · <?= esc(implode(', ', $a['nomor_lomba'])) ?></div>
                                    <?php if ($keadaan !== AtletIkut::BELUM) : ?>
                                        <div class="flex items-center gap-1 text-xs font-medium text-gray-700" data-keterangan-ikut>
                                            <?= ikon($keadaan === AtletIkut::IKUT ? 'circle-check' : 'user-x', 'size-4 shrink-0 ' . ($keadaan === AtletIkut::IKUT ? 'text-green-600' : 'text-red-600')) ?>
                                            <?= esc(AtletIkut::LABEL[$keadaan]) ?> · <?= esc(tanggal_id($a['ikut_pada'], true)) ?><?= $a['ikut_oleh'] !== null ? ' oleh ' . esc($a['ikut_oleh']) : '' ?>
                                        </div>
                                    <?php endif ?>
                                </div>
                                <?php if ($lunas) : ?>
                                    <div class="flex w-full flex-wrap items-center gap-2 sm:ms-auto sm:w-auto sm:shrink-0 sm:flex-nowrap">
                                        <?= $tombol(AtletIkut::IKUT, 'Ikut', 'check', $keadaan === AtletIkut::IKUT, 'border-primary-900 bg-primary-900 text-white hover:bg-primary-800 focus:ring-primary-300') ?>
                                        <?= $tombol(AtletIkut::TIDAK_IKUT, 'Tidak ikut', 'x', $keadaan === AtletIkut::TIDAK_IKUT, 'border-red-700 bg-red-700 text-white hover:bg-red-800 focus:ring-red-300') ?>
                                        <?php if ($keadaan !== AtletIkut::BELUM) : ?>
                                            <form action="<?= site_url('admin/daftar-ulang/' . $hasil['id'] . '/batal-ikut') ?>" method="post" class="w-full sm:w-auto" data-form-batal-ikut>
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="atlet" value="<?= $a['id'] ?>">
                                                <?= komponen('tombol', ['label' => 'Batal', 'tipe' => 'submit', 'varian' => 'hantu', 'ikon' => 'undo-2', 'ukuran' => 'ringkas', 'kelas' => 'w-full sm:w-auto']) ?>
                                            </form>
                                        <?php endif ?>
                                    </div>
                                <?php endif ?>
                            </div>
                        </li>
                    <?php endforeach ?>
                    <?php if ($atlet === []) : ?>
                        <li class="px-4 py-3 text-gray-600">Pendaftaran ini tidak punya atlet.</li>
                    <?php endif ?>
                </ul>
            </div>
        </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/daftar-ulang.js') ?>"></script>
<?= $this->endSection() ?>
