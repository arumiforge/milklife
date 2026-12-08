<?php
/**
 * Pengaturan > Pengumuman (`/admin/pengaturan/pengumuman`, F12-06, K202,
 * `Admin\Pengaturan\PengumumanController`), tata letak `admin_tw`: satu
 * formulir untuk jendela pengumuman di tengah halaman publik, lalu tombol
 * Pratinjau yang membuka jendela dengan isi yang sudah tersimpan.
 *
 * Bagian isian media (`data-media-bagian`) disembunyikan
 * `admin-pengaturan-pengumuman.js` sesuai jenis media yang dipilih; tanpa
 * JavaScript semuanya tampil.
 *
 * Pil (F16-09, K325, `PengumumanController::PIL`): Jendela untuk pengunjung
 * (`jendela`), Jendela pengumuman (`pengumuman`, formulir), dan Pratinjau
 * (`pratinjau`); hanya pil yang dibuka yang dirender.
 *
 * @var CodeIgniter\View\View     $this
 * @var App\Libraries\Panel\PilPengaturan $pil
 * @var string                    $pilAktif
 * @var array<string, mixed>      $isian      nilai formulir
 * @var array<string, string>     $galat      pesan per kotak
 * @var bool                      $pilihUlang berkas yang dipilih sah, tetapi belum disimpan karena isian lain salah
 * @var array{media: string, jalur: string, jenis: string} $tersimpan media yang sudah tersimpan
 * @var array<string, int>        $batas      batas unggah per jenis media (bita)
 * @var array<string, mixed>|null $pratinjau  `JendelaPengumuman::data(true)`
 * @var list<array<string, mixed>> $jendela   daftar jendela pengunjung (`PengumumanController::daftarJendela()`, F13-14, K235)
 * @var list<array<string, mixed>> $riwayat   riwayat jendela terbaru (`RiwayatAdmin::untukJendela()`)
 *
 * Daftar jendela pengunjung (`#jendela-pengunjung`) di atas formulir: tiap
 * jendela dengan lencana Aktif/Nonaktif, tombol Ubah, dan tombol Aktifkan
 * atau Nonaktifkan (formulir POST; menonaktifkan memakai `konfirmasi.js`).
 * Teksnya pendek, jadi tidak dipotong `panel-ringkas.js` (`data-tanpa-ringkas`).
 *
 * ikon-sprite: megaphone message-square-text pencil eye-off eye history
 */

use App\Libraries\Pengumuman\JendelaPengumuman;
use App\Libraries\Unggahan;

$kartu      = kelas_kartu();
$label      = kelas_label();
$bantuan    = kelas_bantuan();
$uraian = static fn (string $kotak): string => ' aria-describedby="' . $kotak . '-bantuan' . (isset($galat[$kotak]) ? ' ' . $kotak . '-galat' : '') . '"'
    . (isset($galat[$kotak]) ? ' aria-invalid="true"' : '');
$pesan = static fn (string $kotak): string => isset($galat[$kotak])
    ? '<p id="' . $kotak . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>'
    : '';
$panjang = JendelaPengumuman::PANJANG;
$ukuran  = static fn (string $media): string => Unggahan::ukuranTeks($batas[$media]);
$terima  = [
    'gambar' => 'image/jpeg,image/png,image/webp',
    'berkas' => 'application/pdf,image/jpeg,image/png',
    'video'  => 'video/mp4,video/webm',
];
$mediaKini = (string) $isian['media'];
$adaSimpan = $tersimpan['jalur'] !== '' && $tersimpan['media'] === $mediaKini;
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Pengumuman<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Pengumuman<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <?= view('admin/pengaturan/_pil', ['pil' => $pil, 'pilAktif' => $pilAktif, 'labelPil' => 'Bagian pengaturan pengumuman'], ['saveData' => false]) ?>

    <?php if ($pilAktif === 'jendela') : ?>
    <section id="jendela-pengunjung" class="<?= $kartu ?>" aria-labelledby="judul-jendela-pengunjung" data-tanpa-ringkas>
        <h2 id="judul-jendela-pengunjung" class="text-lg font-bold text-gray-900">Jendela untuk pengunjung</h2>
        <p class="mt-1 text-sm text-gray-600">Jendela yang aktif muncul di tengah halaman publik. Dua jendela tidak pernah muncul bersamaan.</p>
        <ul class="mt-3 divide-y divide-gray-200 border-y border-gray-200">
            <?php foreach ($jendela as $j) : ?>
                <li class="flex flex-col gap-3 py-4 md:flex-row md:items-center md:justify-between" data-jendela-pengunjung="<?= esc($j['kunci'], 'attr') ?>">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="inline-flex shrink-0 pt-0.5 text-gray-700" aria-hidden="true"><?= ikon($j['kunci'] === 'keputusan' ? 'megaphone' : 'message-square-text', 'size-5') ?></span>
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-gray-900"><?= esc($j['nama']) ?></span>
                                <?php if ($j['aktif']) : ?>
                                    <?= komponen('lencana', ['label' => 'Aktif', 'warna' => 'hijau', 'atribut' => ['data-status-jendela' => 'aktif']]) ?>
                                <?php else : ?>
                                    <?= komponen('lencana', ['label' => 'Nonaktif', 'warna' => 'abu', 'atribut' => ['data-status-jendela' => 'nonaktif']]) ?>
                                <?php endif ?>
                            </p>
                            <?php if ($j['judul'] !== '') : ?>
                                <p class="mt-0.5 break-words text-sm text-gray-900">Judul: "<?= esc($j['judul']) ?>"</p>
                            <?php endif ?>
                            <p class="mt-0.5 text-sm text-gray-600"><?= esc($j['aturan']) ?></p>
                            <?php if ($j['catatan'] !== '') : ?>
                                <p class="mt-0.5 text-sm text-gray-600"><?= esc($j['catatan']) ?></p>
                            <?php endif ?>
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2 md:justify-end">
                        <?= komponen('tombol', ['label' => 'Ubah', 'href' => $j['ubah'], 'varian' => 'kedua', 'ikon' => 'pencil', 'atribut' => ['aria-label' => 'Ubah jendela ' . $j['nama'], 'data-ubah-jendela' => $j['kunci']]]) ?>
                        <?php if ($j['aktif']) : ?>
                            <form action="<?= esc($j['sakelar'], 'attr') ?>" method="post"
                                data-konfirmasi="<?= esc('Jendela "' . $j['nama'] . '" tidak akan muncul lagi untuk pengunjung sampai Anda mengaktifkannya lagi.' . ($j['kunci'] === 'keputusan' ? ' Teks tetapnya masih tampil di Cek Pendaftaran dan Bantuan.' : ' Isinya tetap tersimpan.'), 'attr') ?>"
                                data-konfirmasi-judul="Nonaktifkan jendela?"
                                data-konfirmasi-tombol="Nonaktifkan">
                                <?= csrf_field() ?>
                                <input type="hidden" name="tampil" value="0">
                                <?= komponen('tombol', ['label' => 'Nonaktifkan', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'eye-off', 'atribut' => ['aria-label' => 'Nonaktifkan jendela ' . $j['nama'], 'data-sakelar-jendela' => $j['kunci']]]) ?>
                            </form>
                        <?php elseif ($j['bisa_aktif']) : ?>
                            <form action="<?= esc($j['sakelar'], 'attr') ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="tampil" value="1">
                                <?= komponen('tombol', ['label' => 'Aktifkan', 'tipe' => 'submit', 'ikon' => 'eye', 'atribut' => ['aria-label' => 'Aktifkan jendela ' . $j['nama'], 'data-sakelar-jendela' => $j['kunci']]]) ?>
                            </form>
                        <?php endif ?>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>

        <?php if ($riwayat !== []) : ?>
            <div class="mt-4" data-riwayat-jendela>
                <h3 class="flex items-center gap-2 text-sm font-bold text-gray-900"><?= ikon('history', 'size-4') ?>Perubahan terakhir</h3>
                <ul class="mt-2 space-y-1 text-sm text-gray-700">
                    <?php foreach ($riwayat as $r) : ?>
                        <li class="break-words"><span class="text-gray-500"><?= esc(tanggal_id((string) $r['dibuat_pada'], true)) ?></span> · <?= esc($r['nama_admin']) ?>: <?= esc($r['ringkasan']) ?></li>
                    <?php endforeach ?>
                </ul>
                <a class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-primary-700 hover:underline" href="<?= site_url('admin/riwayat') ?>">Lihat semua di Riwayat</a>
            </div>
        <?php endif ?>
    </section>
    <?php endif ?>

    <?php if ($pilAktif === 'pratinjau') : ?>
        <?php if ($pratinjau !== null) : ?>
            <section id="pratinjau-pengumuman" class="<?= $kartu ?> flex flex-wrap items-center justify-between gap-3" aria-labelledby="judul-pratinjau-pengumuman">
                <div class="min-w-0">
                    <h2 id="judul-pratinjau-pengumuman" class="text-lg font-bold text-gray-900">Pratinjau</h2>
                    <p class="mt-1 text-sm text-gray-600">Lihat jendela seperti yang tampil untuk pengunjung, dengan isi yang sudah tersimpan. Tekan Buka pratinjau.</p>
                </div>
                <?= komponen('tombol', ['label' => 'Buka pratinjau', 'ikon' => 'eye', 'varian' => 'kedua', 'atribut' => ['hidden' => 'hidden', 'data-buka-pratinjau-pengumuman' => '1']]) ?>
            </section>
            <?= view('tata_letak/_jendela_pengumuman', ['data' => $pratinjau, 'pratinjau' => true], ['saveData' => false]) ?>
        <?php else : ?>
            <?= komponen('kosong', [
                'padat'    => true,
                'ikon'     => 'eye',
                'judul'    => 'Belum ada pengumuman untuk dilihat',
                'teksHtml' => 'Isi dan simpan dulu judul pengumuman di pil <a class="font-semibold text-primary-700 underline" href="' . esc($pil->alamat('pengumuman'), 'attr') . '">Jendela pengumuman</a>.',
                'atribut'  => ['id' => 'pratinjau-pengumuman', 'data-pratinjau-kosong' => true],
            ]) ?>
        <?php endif ?>
    <?php endif ?>

    <?php if ($pilAktif === 'pengumuman') : ?>
    <h2 id="formulir-pengumuman" class="scroll-mt-20 text-xl font-bold text-gray-900">Jendela pengumuman</h2>
    <p class="text-gray-700">
        Jendela di tengah halaman publik untuk kabar penting. Setiap pengunjung melihatnya sekali.
        Setelah isinya diubah, pengunjung melihatnya sekali lagi. Lihat hasilnya di pil <a class="font-semibold text-primary-700 underline" href="<?= esc($pil->alamat('pratinjau'), 'attr') ?>">Pratinjau</a> setelah disimpan.
    </p>

    <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

    <form action="<?= site_url('admin/pengaturan/pengumuman') ?>" method="post" enctype="multipart/form-data" novalidate class="space-y-4" data-formulir-pengumuman>
        <?= csrf_field() ?>
        <input type="hidden" name="tab" value="pengumuman">

        <section class="<?= $kartu ?>" aria-labelledby="judul-tampil-pengumuman">
            <h2 id="judul-tampil-pengumuman" class="mb-3 text-lg font-bold text-gray-900">Tampilkan pengumuman</h2>
            <?= komponen('sakelar', ['label' => 'Tampilkan jendela pengumuman', 'nama' => 'tampil', 'centang' => (bool) $isian['tampil'], 'bantuan' => 'Bila dimatikan, jendela tidak tampil. Isinya tetap tersimpan.']) ?>

            <fieldset class="mt-4">
                <legend class="text-sm font-semibold text-gray-900">Tampil di</legend>
                <div class="mt-1 flex flex-wrap gap-x-6 gap-y-1">
                    <?php foreach (JendelaPengumuman::HALAMAN as $kode => $teks) : ?>
                        <label class="inline-flex min-h-11 items-center gap-2" for="halaman-<?= esc($kode, 'attr') ?>">
                            <input class="size-4 border-gray-300 text-primary-700 focus:ring-primary-300" type="radio" id="halaman-<?= esc($kode, 'attr') ?>" name="halaman" value="<?= esc($kode, 'attr') ?>"<?= $isian['halaman'] === $kode ? ' checked' : '' ?>>
                            <span class="text-sm text-gray-900"><?= esc($teks) ?></span>
                        </label>
                    <?php endforeach ?>
                </div>
            </fieldset>
        </section>

        <section class="<?= $kartu ?> space-y-5" aria-labelledby="judul-isi-pengumuman">
            <h2 id="judul-isi-pengumuman" class="text-lg font-bold text-gray-900">Isi</h2>
            <div>
                <label for="judul" class="<?= $label ?>">Judul</label>
                <input type="text" class="<?= kelas_isian(isset($galat['judul'])) ?>" id="judul" name="judul" value="<?= esc($isian['judul'], 'attr') ?>" maxlength="<?= $panjang['judul'] ?>"<?= $uraian('judul') ?>>
                <p id="judul-bantuan" class="<?= $bantuan ?>">Wajib diisi. Singkat dan jelas, misalnya "Jadwal pengambilan nomor atlet (BIB)".</p>
                <?= $pesan('judul') ?>
            </div>
            <div>
                <label for="isi_teks" class="<?= $label ?>">Teks <span class="font-normal text-gray-500">(boleh kosong)</span></label>
                <textarea class="<?= kelas_isian(isset($galat['isi_teks'])) ?>" id="isi_teks" name="isi_teks" rows="6" maxlength="<?= $panjang['isi'] ?>"<?= $uraian('isi_teks') ?>><?= esc($isian['isi']) ?></textarea>
                <p id="isi_teks-bantuan" class="<?= $bantuan ?>">
                    Paling banyak <?= $panjang['isi'] ?> huruf. Pisahkan paragraf dengan satu baris kosong.
                    Bisa memakai <code>**tebal**</code>, <code>*miring*</code>, daftar berawalan <code>- </code>, dan tautan <code>[teks](/jadwal)</code>.
                </p>
                <?= $pesan('isi_teks') ?>
            </div>
        </section>

        <section class="<?= $kartu ?> space-y-5" aria-labelledby="judul-media-pengumuman">
            <h2 id="judul-media-pengumuman" class="text-lg font-bold text-gray-900">Media</h2>
            <fieldset>
                <legend class="sr-only">Jenis media</legend>
                <div class="grid gap-1 sm:grid-cols-2">
                    <?php foreach (JendelaPengumuman::MEDIA as $kode => $teks) : ?>
                        <label class="flex min-h-11 items-center gap-2" for="media-<?= esc($kode, 'attr') ?>">
                            <input class="size-4 border-gray-300 text-primary-700 focus:ring-primary-300" type="radio" id="media-<?= esc($kode, 'attr') ?>" name="media" value="<?= esc($kode, 'attr') ?>"<?= $mediaKini === $kode ? ' checked' : '' ?> data-pilih-media>
                            <span class="text-sm text-gray-900"><?= esc($teks) ?></span>
                        </label>
                    <?php endforeach ?>
                </div>
            </fieldset>

            <div class="space-y-2" data-media-bagian="gambar berkas video">
                <?php if ($tersimpan['jalur'] !== '') : ?>
                    <div class="flex flex-wrap items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm" data-media-tersimpan="<?= esc($tersimpan['media'], 'attr') ?>">
                        <?php if ($tersimpan['media'] === 'gambar') : ?>
                            <img src="<?= esc(base_url($tersimpan['jalur']), 'attr') ?>" alt="" class="h-16 w-auto max-w-32 rounded-lg border border-gray-200 object-cover">
                        <?php else : ?>
                            <?= ikon($tersimpan['media'] === 'video' ? 'video' : 'file-text', 'size-6 text-primary-700') ?>
                        <?php endif ?>
                        <span class="min-w-0 text-gray-700">
                            Tersimpan: <?= esc(mb_strtolower(JendelaPengumuman::MEDIA[$tersimpan['media']] ?? 'berkas')) ?>, <?= esc($tersimpan['jenis']) ?>.
                            <a href="<?= esc(base_url($tersimpan['jalur']), 'attr') ?>" target="_blank" rel="noopener" class="font-semibold text-primary-700 underline">Buka<span class="sr-only"> berkas tersimpan (di tab baru)</span></a>
                        </span>
                    </div>
                <?php endif ?>
                <label for="berkas_media" class="<?= $label ?>"><?= $adaSimpan ? 'Ganti berkas media' : 'Pilih berkas media' ?><?= $adaSimpan ? ' <span class="font-normal text-gray-500">(kosongkan bila tidak diganti)</span>' : '' ?></label>
                <input type="file" class="block w-full max-w-xl cursor-pointer rounded-lg border text-sm file:me-3 file:min-h-11 file:cursor-pointer file:border-0 file:bg-gray-100 file:px-4 file:font-semibold file:text-gray-900 hover:file:bg-gray-200 focus:outline-none focus:ring-4 focus:ring-primary-100 <?= isset($galat['berkas_media']) ? 'border-red-500 bg-red-50 text-red-900' : 'border-gray-300 bg-white text-gray-900' ?>" id="berkas_media" name="berkas_media"
                    accept="<?= esc($terima[$mediaKini] ?? implode(',', $terima), 'attr') ?>" data-ukuran-maksimal="<?= (int) ($batas[$mediaKini] ?? max($batas)) ?>"<?= $uraian('berkas_media') ?>
                    <?php foreach ($terima as $kode => $jenis) : ?> data-terima-<?= $kode ?>="<?= esc($jenis, 'attr') ?>" data-batas-<?= $kode ?>="<?= (int) $batas[$kode] ?>"<?php endforeach ?>>
                <div id="berkas_media-bantuan" class="<?= $bantuan ?>">
                    <p data-media-bagian="gambar">Gambar JPG, PNG, atau WEBP sampai <?= esc($ukuran('gambar')) ?>. Gambar dikecilkan otomatis menjadi paling besar <?= esc(Unggahan::ukuranTeks(Unggahan::BATAS_GAMBAR)) ?>.</p>
                    <p data-media-bagian="berkas">Berkas PDF, JPG, atau PNG sampai <?= esc($ukuran('berkas')) ?>. Pengunjung bisa melihat dan mengunduhnya.</p>
                    <p data-media-bagian="video">Video MP4 atau WEBM sampai <?= esc($ukuran('video')) ?>. Video besar memperlambat halaman di ponsel; untuk video panjang, unggah ke YouTube lalu pilih Video YouTube atau Vimeo.</p>
                    <p>Berkas lama dihapus setelah berkas baru tersimpan, atau bila jenis media diganti.</p>
                </div>
                <?= $pesan('berkas_media') ?>
                <?php if ($pilihUlang) : ?>
                    <?php ob_start() ?>
                        Berkas yang tadi dipilih belum tersimpan karena ada isian lain yang perlu diperbaiki. Pilih berkasnya lagi sebelum menyimpan.
                    <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => ob_get_clean(), 'atribut' => ['role' => 'status', 'data-pilih-ulang' => true]]) ?>
                <?php endif ?>
            </div>

            <div data-media-bagian="sematan">
                <label for="sematan" class="<?= $label ?>">Alamat video YouTube atau Vimeo</label>
                <input type="url" class="<?= kelas_isian(isset($galat['sematan'])) ?>" id="sematan" name="sematan" inputmode="url" autocomplete="off"
                    value="<?= esc($isian['sematan'], 'attr') ?>" maxlength="<?= $panjang['sematan'] ?>" placeholder="https://www.youtube.com/watch?v=…"<?= $uraian('sematan') ?>>
                <p id="sematan-bantuan" class="<?= $bantuan ?>">Salin alamat video dari kotak alamat peramban atau tombol Bagikan, diawali https://. Video YouTube diputar tanpa cookie pelacak.</p>
                <?= $pesan('sematan') ?>
            </div>

            <div data-media-bagian="gambar berkas video sematan">
                <label for="keterangan_media" class="<?= $label ?>">Keterangan media <span class="font-normal text-gray-500">(boleh kosong)</span></label>
                <input type="text" class="<?= kelas_isian(isset($galat['keterangan_media'])) ?>" id="keterangan_media" name="keterangan_media" value="<?= esc($isian['keterangan_media'], 'attr') ?>" maxlength="<?= $panjang['keterangan_media'] ?>"<?= $uraian('keterangan_media') ?>>
                <p id="keterangan_media-bantuan" class="<?= $bantuan ?>">
                    Untuk gambar: tulis isi gambarnya untuk pengunjung yang memakai pembaca layar, misalnya "Poster jadwal lomba hari Sabtu".
                    Untuk berkas: nama berkas, misalnya "Juknis Seri 2". Untuk video: judul video.
                </p>
                <?= $pesan('keterangan_media') ?>
            </div>
        </section>

        <section class="<?= $kartu ?>" aria-labelledby="judul-tombol-pengumuman">
            <h2 id="judul-tombol-pengumuman" class="text-lg font-bold text-gray-900">Tombol tindakan <span class="text-sm font-normal text-gray-500">(boleh kosong)</span></h2>
            <p class="mt-1 text-sm text-gray-600">Tombol oranye di bawah jendela, misalnya "Lihat jadwal". Isi keduanya, atau kosongkan keduanya.</p>
            <div class="mt-4 grid gap-5 lg:grid-cols-2 lg:items-start lg:gap-x-6">
                <div>
                    <label for="tombol_teks" class="<?= $label ?>">Teks tombol</label>
                    <input type="text" class="<?= kelas_isian(isset($galat['tombol_teks'])) ?>" id="tombol_teks" name="tombol_teks" value="<?= esc($isian['tombol_teks'], 'attr') ?>" maxlength="<?= $panjang['tombol_teks'] ?>"<?= $uraian('tombol_teks') ?>>
                    <p id="tombol_teks-bantuan" class="<?= $bantuan ?>">Paling banyak <?= $panjang['tombol_teks'] ?> huruf.</p>
                    <?= $pesan('tombol_teks') ?>
                </div>
                <div>
                    <label for="tombol_tautan" class="<?= $label ?>">Tautan tombol</label>
                    <input type="text" class="<?= kelas_isian(isset($galat['tombol_tautan'])) ?>" id="tombol_tautan" name="tombol_tautan" inputmode="url" autocomplete="off" value="<?= esc($isian['tombol_tautan'], 'attr') ?>" maxlength="<?= $panjang['tombol_tautan'] ?>" placeholder="/jadwal"<?= $uraian('tombol_tautan') ?>>
                    <p id="tombol_tautan-bantuan" class="<?= $bantuan ?>">Halaman di web ini, misalnya /jadwal, atau alamat lengkap yang diawali https://.</p>
                    <?= $pesan('tombol_tautan') ?>
                </div>
            </div>
        </section>

        <section class="<?= $kartu ?>" aria-labelledby="judul-tampil-lagi">
            <h2 id="judul-tampil-lagi" class="text-lg font-bold text-gray-900">Tampilkan lagi</h2>
            <label class="mt-2 flex min-h-11 items-start gap-2" for="tampilkan_lagi">
                <input class="mt-1 size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" value="1" id="tampilkan_lagi" name="tampilkan_lagi" aria-describedby="tampilkan_lagi-bantuan">
                <span class="text-sm text-gray-900">Tampilkan lagi untuk pengunjung yang sudah menutupnya</span>
            </label>
            <p id="tampilkan_lagi-bantuan" class="<?= $bantuan ?> ps-6">Centang bila isinya tidak berubah tetapi Anda ingin semua pengunjung melihatnya sekali lagi.</p>
        </section>

        <?= komponen('tombol', ['label' => 'Simpan pengumuman', 'tipe' => 'submit', 'ikon' => 'check']) ?>
    </form>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/admin-pengaturan-pengumuman.js') ?>"></script>
<?php if ($pilAktif === 'pratinjau' && $pratinjau !== null) : ?>
    <script src="<?= aset('js/jendela-pengumuman.js') ?>"></script>
<?php endif ?>
<?= $this->endSection() ?>
