<?php
/**
 * Lembar juri satu babak (F9-09; foto lembar juri F13-02, K223), tata letak
 * Tailwind `admin_tw`, ponsel lebih dulu. Data dari `Admin\JuriController::babak()`.
 *
 * - Cetak lembar juri (PDF daftar seri dengan kolom prestasi kosong).
 * - Tiap heat satu blok yang bisa dibuka-tutup (Buka semua, Tutup semua):
 *   jam, foto lembar juri (lihat, ganti, hapus), unggah foto (boleh beberapa
 *   sekaligus; `aset/js/admin-juri.js` mengecilkan foto ponsel sebelum
 *   dikirim), dan daftar peserta bernomor urut otomatis: 3 kolom di desktop,
 *   2 di tablet, 1 di ponsel (F13-12, K232).
 * - Juri tidak mengisi hasil di sini; hasil diisi di Isian wasit (K223).
 * - Cara start (F15-10, K272): blok per heat (Heat dan lintasan), per
 *   kelompok (start bersama beberapa kelompok), atau satu daftar tanpa
 *   judul (lapangan, start bersama satu kelompok); foto tetap per blok.
 * - Istilah (F15-22, K273): nama nomor, KU, babak, nama heat, dan Lint./Urut
 *   memakai label web Pengaturan > Istilah.
 * - Navigasi (F15-34, `admin/juri/_navigasi_babak`): Kembali ke daftar
 *   dengan saringan yang dipakai dan Babak berikutnya di sesi yang sama;
 *   unggah foto membawa saringan itu (`kembali`).
 *
 * @var CodeIgniter\View\View $this
 * @var array<string, mixed>  $babak   `SeriLintasan::babak()`
 * @var array<int, array{peserta: list<array<string, mixed>>, foto: list<array<string, mixed>>, jam: string|null}> $seri `LembarJuri::heat()`
 * @var int|null              $buka    seri yang dibuka (`?seri=`)
 * @var string                $peran   peran akun sesi
 * @var int|null              $adminId akun sesi
 * @var string                $alamatDaftar daftar Lembar juri dengan saringan (F15-34)
 * @var string                $kueriDaftar  kueri saringan daftar, boleh kosong
 * @var array<string, mixed>|null $berikutnya babak berikutnya di sesi yang sama
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\FotoLembarJuri;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\UnduhanSeri;
use App\Libraries\Istilah;
use App\Models\AdminModel;

// ikon-sprite: printer image-plus chevron-down chevrons-up-down chevrons-down-up users notebook-pen trophy image list-ordered
$nomor    = $babak['nomor'];
$beregu   = $nomor['jenis'] === 'beregu';
$lintasan = $babak['aturan']['lintasan'];
$jadwal   = UnduhanSeri::jadwal($babak);
$admin    = $peran === AdminModel::PERAN_ADMIN;
$ubah     = static fn (array $f): bool => FotoLembarJuri::bolehUbah($f, $peran, $adminId);
$pertama  = array_key_first($seri);
// Satu daftar tanpa judul pembungkus; selain itu "heat" atau "kelompok" (F15-10).
$satu     = LembarJuri::satuDaftar($babak);
$bagian   = LembarJuri::sebutanSeri($babak);
// Nama nomor, KU, dan babak dengan label web Istilah (F15-22).
$istilah  = ['babak' => Istilah::babak($babak['nama'])] + Istilah::nomor($nomor);
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Juri <?= esc($istilah['babak']) ?> <?= esc($istilah['nama']) ?> <?= esc($istilah['kelompok_umur']) ?><?= $this->endSection() ?>
<?php // Tindakan berulang hari lomba: galat tetap kotak di atas isi, bukan jendela (F16-06, K322). ?>
<?= $this->section('pesan_singkat') ?>1<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Lembar juri', 'alamat' => 'admin/juri'], ['label' => $istilah['nama'] . ' ' . $istilah['kelompok_umur']], ['label' => $istilah['babak']]]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4" data-lembar-juri>

    <?= view('admin/juri/_navigasi_babak', ['alamat' => 'admin/juri', 'alamatDaftar' => $alamatDaftar ?? site_url('admin/juri'), 'kueriDaftar' => $kueriDaftar ?? '', 'berikutnya' => $berikutnya ?? null], ['saveData' => false]) ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-babak-juri">
        <h2 id="judul-babak-juri" class="text-lg font-bold break-words text-gray-900"><?= esc(JadwalPertandingan::awalanAcara($babak['nomor_acara'])) ?><?= esc($istilah['nama']) ?> <?= esc($istilah['kelompok_umur']) ?> · <?= esc($istilah['babak']) ?></h2>
        <p class="text-sm text-gray-600"><?= $jadwal === '' ? 'Jadwal menyusul' : esc($jadwal) ?> · <?= $babak['peserta'] ?> <?= $beregu ? 'regu' : 'peserta' ?></p>
        <p class="mt-2 text-sm text-gray-700" data-petunjuk-juri>
            <?php if ($satu) : ?>
                Setelah lomba selesai, pilih atau ambil foto lembar juri di bawah, lalu tekan <span class="font-semibold">Unggah foto</span>.
                Pastikan seluruh lembar terlihat jelas. Boleh lebih dari satu foto, misalnya bila lembarnya lebih dari satu halaman.
            <?php else : ?>
                Setelah <?= esc($bagian) ?> selesai, buka <?= esc($bagian) ?>-nya di bawah, pilih atau ambil foto lembar juri, lalu tekan <span class="font-semibold">Unggah foto</span>.
                Pastikan seluruh lembar terlihat jelas. Boleh lebih dari satu foto per <?= esc($bagian) ?>.
            <?php endif ?>
        </p>
        <div class="mt-3 flex flex-wrap gap-2">
            <?php if ($babak['dibagi'] > 0) : ?>
                <?= komponen('tombol_pdf', ['href' => site_url('admin/juri/babak/' . $babak['id'] . '/pdf'), 'tombol' => ['label' => 'Cetak lembar juri', 'varian' => 'kedua', 'ikon' => 'printer', 'atribut' => ['target' => '_blank', 'rel' => 'noopener', 'data-cetak-lembar' => '1']]]) ?>
            <?php else : ?>
                <p class="text-sm text-gray-600" data-belum-dibagi>Lembar juri bisa dicetak setelah admin panitia membagi peserta ke heat.</p>
            <?php endif ?>
            <?php if ($admin) : ?>
                <?= komponen('tombol', ['label' => 'Isi hasil babak ini', 'href' => site_url('admin/wasit/babak/' . $babak['id']), 'varian' => 'kedua', 'ikon' => 'notebook-pen']) ?>
            <?php endif ?>
        </div>
    </section>

    <?php if ($seri === []) : ?>
        <?php if ($admin) : ?>
            <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'users', 'judul' => 'Belum ada peserta', 'teks' => 'Babak ini belum punya peserta. Atur pesertanya di halaman hasil babak atau di Heat dan lintasan.', 'aksi' => komponen('tombol', ['label' => 'Buka heat dan lintasan', 'href' => site_url('admin/seri/babak/' . $babak['id']), 'ikon' => 'list-ordered'])]) ?>
        <?php else : ?>
            <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'users', 'judul' => 'Belum ada peserta', 'teks' => 'Babak ini belum punya peserta. Minta admin panitia mengatur pesertanya, lalu muat ulang halaman ini.']) ?>
        <?php endif ?>
    <?php else : ?>
        <div class="flex flex-wrap gap-2" data-tombol-blok hidden>
            <?= komponen('tombol', ['label' => 'Buka semua', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'chevrons-up-down', 'atribut' => ['data-buka-semua' => '1']]) ?>
            <?= komponen('tombol', ['label' => 'Tutup semua', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'chevrons-down-up', 'atribut' => ['data-tutup-semua' => '1']]) ?>
        </div>

        <?php foreach ($seri as $n => $s) : ?>
            <?php
            $nama    = LembarJuri::namaSeri($babak, $n);
            $terbuka = $buka === null ? $n === $pertama : $buka === $n;
            // Satu daftar: tanpa judul pembungkus, kepala blok berisi jumlah peserta.
            $judulBlok = $n !== 0 && $satu ? null : $nama;
            ?>
            <details id="seri-<?= $n ?>" class="group scroll-mt-20 rounded-2xl border border-gray-200 bg-white shadow-lembut" data-blok-seri="<?= $n ?>"<?= $terbuka ? ' open' : '' ?>>
                <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2.5 sm:px-5">
                    <span class="min-w-0">
                        <span class="block text-lg font-bold text-gray-900" data-judul-blok="<?= $judulBlok === null ? '' : esc($judulBlok, 'attr') ?>"><?= $judulBlok === null ? 'Foto lembar juri' : esc($judulBlok) ?><?= $s['jam'] === null ? '' : ' · ' . esc(jam_id($s['jam'])) ?></span>
                        <span class="block text-sm text-gray-600"><?= count($s['peserta']) ?> <?= $beregu ? 'regu' : 'peserta' ?> · <?= count($s['foto']) ?> foto</span>
                    </span>
                    <span class="ms-auto shrink-0"><?= $s['foto'] === []
                        ? komponen('lencana', ['label' => 'Belum ada foto', 'warna' => 'kuning'])
                        : komponen('lencana', ['label' => 'Ada foto', 'warna' => 'hijau', 'ikon' => 'image']) ?></span>
                    <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open:rotate-180') ?>
                </summary>
                <div class="space-y-4 border-t border-gray-100 p-4 sm:p-5">
                    <div>
                        <h3 class="mb-2 text-sm font-bold tracking-wide text-gray-700 uppercase">Foto lembar juri</h3>
                        <?= view('admin/juri/_foto_seri', ['foto' => $s['foto'], 'judul' => $nama, 'galeri' => 'seri-' . $n, 'ubah' => $ubah], ['saveData' => false]) ?>
                    </div>

                    <form action="<?= site_url('admin/juri/babak/' . $babak['id'] . '/foto') ?>" method="post" enctype="multipart/form-data" class="space-y-2 rounded-xl border border-gray-200 bg-gray-50 p-3" data-unggah-foto>
                        <?= csrf_field() ?>
                        <input type="hidden" name="seri" value="<?= $n ?>">
                        <?php if (($kueriDaftar ?? '') !== '') : ?><input type="hidden" name="kembali" value="<?= esc('admin/juri?' . $kueriDaftar, 'attr') ?>"><?php endif ?>
                        <label for="foto-<?= $n ?>" class="block text-sm font-semibold text-gray-900">Pilih atau ambil foto <?= $judulBlok === null ? 'lembar juri' : esc(mb_strtolower($nama)) ?></label>
                        <input type="file" id="foto-<?= $n ?>" name="foto[]" multiple accept="image/*,.heic,.heif" required data-ukuran-maksimal="<?= FotoLembarJuri::BATAS_BITA ?>" aria-describedby="foto-<?= $n ?>-bantuan"
                            class="block w-full rounded-lg border border-gray-300 bg-white text-base text-gray-900 file:me-3 file:min-h-11 file:border-0 file:bg-primary-700 file:px-4 file:font-semibold file:text-white">
                        <p id="foto-<?= $n ?>-bantuan" class="text-sm text-gray-600">JPG, PNG, atau WEBP, paling besar <?= FotoLembarJuri::BATAS_BITA / 1024 / 1024 ?> MB per foto, paling banyak <?= FotoLembarJuri::SEKALI_UNGGAH ?> foto sekali unggah. Foto besar dikecilkan otomatis.</p>
                        <p class="text-sm font-semibold text-primary-800" role="status" aria-live="polite" data-status-unggah></p>
                        <?= komponen('tombol', ['label' => 'Unggah foto', 'tipe' => 'submit', 'ikon' => 'image-plus', 'kelas' => 'w-full sm:w-auto']) ?>
                    </form>

                    <?php if ($s['peserta'] !== []) : ?>
                        <div>
                            <h3 class="mb-2 text-sm font-bold tracking-wide text-gray-700 uppercase"><?= $beregu ? 'Regu' : 'Peserta' ?></h3>
                            <ol class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3" aria-label="Peserta <?= esc($nama, 'attr') ?>">
                                <?php foreach (array_values($s['peserta']) as $urut => $p) : ?>
                                    <li class="flex items-center gap-2 rounded-xl border border-gray-200 p-2" data-peserta-seri>
                                        <span class="w-6 shrink-0 text-end text-sm font-bold text-gray-500 tabular-nums" data-nomor-urut><?= $urut + 1 ?>.</span>
                                        <span class="flex w-10 shrink-0 flex-col items-center rounded-lg bg-gray-100 py-0.5 text-gray-900" title="<?= esc($lintasan ? Istilah::web('lintasan') : Istilah::web('urutan_tampil'), 'attr') ?>">
                                            <span class="text-[10px] font-semibold uppercase"><?= esc(CaraStart::singkat($lintasan ? 'Lintasan' : 'Urutan')) ?></span>
                                            <span class="text-lg leading-tight font-extrabold tabular-nums"><?= $p['lintasan'] ?? '–' ?></span>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-semibold break-words text-gray-900"><?php if (! $beregu && ($p['nomor_dada'] ?? '') !== '') : ?><span class="tabular-nums"><?= esc((string) $p['nomor_dada']) ?></span> · <?php endif ?><?= esc($p['nama']) ?></span>
                                            <?php if (! $beregu) : ?><span class="block truncate text-xs text-gray-600" title="<?= esc($p['sekolah'], 'attr') ?>"><?= esc($p['sekolah']) ?></span><?php endif ?>
                                        </span>
                                    </li>
                                <?php endforeach ?>
                            </ol>
                        </div>
                    <?php endif ?>
                </div>
            </details>
        <?php endforeach ?>
    <?php endif ?>
</div>
<?= view('admin/juri/_penampil_foto', [], ['saveData' => false]) ?>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/admin-juri.js') ?>"></script>
<?= $this->endSection() ?>
