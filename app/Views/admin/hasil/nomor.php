<?php
/**
 * Hasil satu nomor lomba di panel admin (F8-04, K124), tata letak Tailwind
 * `admin_tw`: semua babak dan hasilnya, tambah babak, Terbitkan/Tarik
 * kembali, unduh PDF dan Excel, dan flyer JPG hasil final bila nomor sudah
 * terbit dan Final punya babak (F14-07, K242). Data dari `HasilController::nomor()`.
 *
 * Tabel tiap babak dari `hasil/_tabel_tw.php` (sama dengan halaman publik),
 * urut peringkat isian juri apa adanya (K197).
 *
 * @var CodeIgniter\View\View      $this
 * @var array<string, mixed>       $nomor `HasilLomba::nomor()`
 * @var list<array<string, mixed>> $babak `HasilLomba::semuaBabak()`
 * @var int                        $calon banyak calon peserta (atlet atau regu Lunas)
 * @var string|null                $peringatan batas peserta (F11-03)
 * @var array<string, string>      $galat galat formulir tambah babak
 * @var array<string, mixed>       $isian isian formulir tambah babak yang dikembalikan
 * @var array<int, array<string, mixed>> $infoHapus `HasilLomba::infoHapus()` per id babak
 * @var array<string, mixed>|null  $induk nomor gabungan bila nomor ini komponennya (F17-01)
 * @var array<string, mixed>|null  $gabungan calon komponen dan keadaannya (F17-01, `admin/hasil/_gabungan.php`)
 *
 * Tiap babak punya ACC panitia untuk videotron (F17-42, K368): lencana Belum
 * ACC atau ACC panitia dengan tombol ACC panitia / Batalkan ACC; nomor terbit
 * cukup lencana "ACC panitia · terbit".
 *
 * Tiap babak punya tombol Hapus (F13-05, K224 butir 2) dengan dialog dari
 * `HasilLomba::pesanHapus()`: menyebut babaknya dan memperingatkan bila hasil
 * sudah terbit atau babak sudah dipakai menyusun babak berikut.
 *
 * Jenis babak dipilih dari Penyisihan, Semi final, dan Final (K208,
 * `HasilLomba::JENIS_BABAK`); Final menjadi babak penentu juara. Jenis yang
 * sudah ada di nomor ini tidak bisa dipilih lagi.
 *
 * Isian peserta Menurut aturan lolos dari babak lain (F17-58, K407) hanya
 * tampil bila ada aturan lolos dari babak berpeserta nomor ini
 * (`$aturanTambah`, `HasilController::aturanTambah()`), dan menjadi pilihan
 * awal.
 */

use App\Libraries\Hasil\AturanLolos;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\UnduhanHasil;

// ikon-sprite: image-down chevrons-up-down chevrons-down-up badge-check monitor-x

$beregu   = $nomor['jenis'] === 'beregu';
$adaFinal = in_array(true, array_column($babak, 'final'), true);
$aturanTambah ??= [];
$isi      = (string) ($isian['isi'] ?? ($babak === [] ? 'semua' : ($aturanTambah === [] ? 'lolos' : 'aturan')));
$kelas    = static fn (string $kotak): string => kelas_isian(isset($galat[$kotak]));
$tanda    = static fn (string $kotak, string $bantuan = ''): string => isset($galat[$kotak])
    ? ' aria-invalid="true" aria-describedby="' . trim($bantuan . ' ' . $kotak . '-galat') . '"'
    : ($bantuan === '' ? '' : ' aria-describedby="' . $bantuan . '"');
$pesan    = static fn (string $kotak): string => isset($galat[$kotak]) ? '<p id="' . $kotak . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>' : '';
// Jenis babak yang sudah dipakai nomor ini (nama lama ikut dikenali, F12-11).
$jenisAda = array_filter(array_map(static fn (array $b): ?string => $b['final'] ? 'Final' : HasilLomba::jenisBabak((string) $b['nama']), $babak));
// Trilomba utuh hanya punya satu babak Final (F17-21, K346).
$hanyaFinal = HasilLomba::hanyaFinal($nomor);
$jenisBisa = array_values(array_diff($hanyaFinal ? ['Final'] : HasilLomba::JENIS_BABAK, $jenisAda));
$jenisDipilih = (string) ($isian['nama'] ?? ($jenisBisa[0] ?? ''));
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Hasil <?= esc($nomor['nama']) ?> <?= esc($nomor['kelompok_umur']) ?><?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Hasil lomba', 'alamat' => 'admin/hasil'], ['label' => $nomor['nama'] . ' ' . $nomor['kelompok_umur']]]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <div class="flex flex-wrap items-start gap-4">
        <div class="min-w-0 flex-1 basis-72">
            <p class="text-gray-700">
                <?= esc($nomor['kelompok_umur']) ?> · <?= $beregu ? 'Beregu' : 'Individu' ?> · Jenis hasil <strong><?= esc(JenisHasil::LABEL[$nomor['jenis_hasil']]) ?></strong> (<?= esc(JenisHasil::KETERANGAN[$nomor['jenis_hasil']]) ?>)<?= ! empty($nomor['waktu_tangan']) ? ' · <strong data-waktu-tangan>Waktu tangan</strong>' : '' ?>
            </p>
            <p class="text-sm text-gray-600"><?= $calon ?> <?= $beregu ? 'regu' : 'atlet' ?> dari pendaftaran Lunas. Jenis hasil diubah di Pengaturan > Nomor lomba.</p>
        </div>
        <?php // Unduhan hanya hasil gabungan semua heat urut terbaik, bila ada babak beberapa heat (F17-18, K343). ?>
        <?php $adaGabungan = UnduhanHasil::adaGabungan($nomor, $babak); ?>
        <?php // Trilomba: satu tabel sebaris per atlet, poin tiap komponen (F17-21, K346). ?>
        <?php $adaSatuTabel = UnduhanHasil::adaSatuTabel($nomor); ?>
        <?php // Pilih babak dulu, lalu unduh: semua babak atau satu babak saja (F17-28, K353). ?>
        <div class="flex flex-wrap items-center gap-2" id="unduh-hasil-nomor">
        <?= view('hasil/_pilih_babak_unduh', ['babak' => $babak, 'sasaran' => 'unduh-hasil-nomor', 'id' => 'babak-unduh-hasil'], ['saveData' => false]) ?>
        <?php // PDF hanya hasil terbaik, tanpa seri percobaan (F17-31, K357). ?>
        <?php if (App\Libraries\Hasil\BukuHasil::adaPercobaan($nomor)) : ?>
            <?= view('hasil/_pilih_isi_unduh', ['sasaran' => 'unduh-hasil-nomor', 'id' => 'isi-unduh-hasil'], ['saveData' => false]) ?>
        <?php endif ?>
        <?= komponen('menu_unduh', ['namaAksesibel' => 'Unduh hasil ' . $nomor['nama'] . ' ' . $nomor['kelompok_umur'], 'butir' => array_merge([
            ['jenis' => 'pdf', 'href' => site_url('admin/hasil/nomor/' . $nomor['id'] . '/pdf'), 'teks' => $adaGabungan ? 'PDF semua heat dan gabungan' : 'PDF'],
            ['jenis' => 'excel', 'href' => site_url('admin/hasil/nomor/' . $nomor['id'] . '/excel'), 'teks' => $adaGabungan ? 'Excel semua heat dan gabungan' : 'Excel'],
        ], $adaGabungan ? [
            ['jenis' => 'pdf', 'href' => site_url('admin/hasil/nomor/' . $nomor['id'] . '/gabungan/pdf'), 'teks' => 'PDF gabungan urut terbaik', 'atribut' => ['data-unduh-gabungan' => 'pdf']],
            ['jenis' => 'excel', 'href' => site_url('admin/hasil/nomor/' . $nomor['id'] . '/gabungan/excel'), 'teks' => 'Excel gabungan urut terbaik', 'atribut' => ['data-unduh-gabungan' => 'excel']],
        ] : [], $adaSatuTabel ? [
            ['jenis' => 'pdf', 'href' => site_url('admin/hasil/nomor/' . $nomor['id'] . '/satu-tabel/pdf'), 'teks' => 'PDF satu tabel poin tiap komponen', 'atribut' => ['data-unduh-satu-tabel' => 'pdf']],
            ['jenis' => 'excel', 'href' => site_url('admin/hasil/nomor/' . $nomor['id'] . '/satu-tabel/excel'), 'teks' => 'Excel satu tabel poin tiap komponen', 'atribut' => ['data-unduh-satu-tabel' => 'excel']],
        ] : [], $nomor['terbit_pada'] !== null && $adaFinal ? [
            ['jenis' => 'jpg', 'href' => site_url('admin/hasil/nomor/' . $nomor['id'] . '/jpg'), 'teks' => 'Flyer hasil final', 'atribut' => ['data-flyer-jpg' => 'hasil']],
        ] : [])]) ?>
        </div>
    </div>

    <?= view('admin/hasil/_status_nomor', ['nomor' => $nomor, 'peringatan' => $peringatan], ['saveData' => false]) ?>

    <?php // Hasil gabungan dari nomor komponen, misalnya Trilomba (F17-01, K330). ?>
    <?= view('admin/hasil/_gabungan', ['nomor' => $nomor, 'induk' => $induk ?? null, 'gabungan' => $gabungan ?? null], ['saveData' => false]) ?>

    <section class="flex flex-wrap items-center gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="terbit" aria-labelledby="judul-terbit">
        <div class="min-w-0 flex-1 basis-64">
            <h2 class="text-lg font-bold text-gray-900" id="judul-terbit">Halaman publik</h2>
            <?php if ($nomor['terbit_pada'] !== null) : ?>
                <p class="mt-1 text-sm text-gray-700"><?= komponen('lencana', ['label' => 'Terbit', 'warna' => 'hijau']) ?> sejak <?= esc(tanggal_id($nomor['terbit_pada'], true)) ?>. Perubahan hasil langsung tampil di halaman publik.</p>
            <?php else : ?>
                <p class="mt-1 text-sm text-gray-700"><?= komponen('lencana', ['label' => 'Belum terbit', 'warna' => 'kuning']) ?> Hasil nomor ini belum tampil di halaman publik dan belum dihitung di klasemen publik.</p>
            <?php endif ?>
        </div>
        <?php if ($nomor['terbit_pada'] !== null) : ?>
            <form action="<?= site_url('admin/hasil/nomor/' . $nomor['id'] . '/tarik') ?>" method="post"
                data-konfirmasi="<?= esc('Hasil ' . $nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur'] . ' akan hilang dari halaman publik dan klasemen publik sampai diterbitkan lagi.', 'attr') ?>"
                data-konfirmasi-judul="Tarik kembali hasil?" data-konfirmasi-tombol="Tarik kembali">
                <?= csrf_field() ?>
                <?= komponen('tombol', ['label' => 'Tarik kembali', 'tipe' => 'submit', 'varian' => 'bahaya', 'ikon' => 'eye-off']) ?>
            </form>
        <?php else : ?>
            <form action="<?= site_url('admin/hasil/nomor/' . $nomor['id'] . '/terbitkan') ?>" method="post"
                data-konfirmasi="<?= esc('Hasil semua babak ' . $nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur'] . ' akan tampil di halaman publik dan juaranya dihitung di klasemen publik.' . ($adaFinal ? '' : ' Nomor ini belum punya babak Final.'), 'attr') ?>"
                data-konfirmasi-judul="Terbitkan hasil?" data-konfirmasi-tombol="Terbitkan" data-konfirmasi-jenis="utama">
                <?= csrf_field() ?>
                <?= komponen('tombol', ['label' => 'Terbitkan', 'tipe' => 'submit', 'ikon' => 'megaphone']) ?>
            </form>
        <?php endif ?>
    </section>

    <?php if ($babak === []) : ?>
        <p class="text-sm text-gray-600" id="babak-kosong">Belum ada babak. Tambahkan di bawah. Nomor yang langsung final cukup punya satu babak Final.</p>
    <?php endif ?>

    <?php if (count($babak) > 1) : ?>
        <?php // Babak bisa buka-tutup; babak terakhir terbuka (F17-28, K353). ?>
        <div class="flex flex-wrap items-center gap-2" data-alat-babak>
            <p class="me-auto text-sm text-gray-600">Tekan baris hasil tiap babak untuk membuka atau menutup tabelnya.</p>
            <?= komponen('tombol', ['label' => 'Buka semua', 'varian' => 'hantu', 'ukuran' => 'kecil', 'ikon' => 'chevrons-up-down', 'atribut' => ['data-babak-semua' => 'buka']]) ?>
            <?= komponen('tombol', ['label' => 'Tutup semua', 'varian' => 'hantu', 'ukuran' => 'kecil', 'ikon' => 'chevrons-down-up', 'atribut' => ['data-babak-semua' => 'tutup']]) ?>
        </div>
    <?php endif ?>

    <?php foreach ($babak as $iBabak => $b) : ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="babak-<?= $b['id'] ?>" aria-labelledby="judul-babak-<?= $b['id'] ?>">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="me-auto flex min-w-0 flex-wrap items-center gap-2 text-lg font-bold break-words text-gray-900" id="judul-babak-<?= $b['id'] ?>">
                    <?php if (($b['nomor_acara'] ?? null) !== null) : ?><span class="text-gray-600"><?= esc(JadwalPertandingan::labelAcara($b['nomor_acara'])) ?></span><?php endif ?>
                    <?= esc($b['nama']) ?>
                    <?php if ($b['final']) : ?><?= komponen('lencana', ['label' => 'Final', 'warna' => 'abu']) ?><?php endif ?>
                </h2>
                <?php // ACC panitia untuk videotron (F17-42, K368): terbit otomatis ACC; sebelum terbit per babak. ?>
                <div class="flex flex-wrap items-center gap-2" data-acc-babak="<?= $b['id'] ?>">
                    <?php if ($nomor['terbit_pada'] !== null) : ?>
                        <?= komponen('lencana', ['label' => 'ACC panitia · terbit', 'warna' => 'hijau']) ?>
                    <?php else : ?>
                        <?php $acc = ($b['acc_pada'] ?? null) !== null; ?>
                        <?= komponen('lencana', $acc ? ['label' => 'ACC panitia', 'warna' => 'hijau'] : ['label' => 'Belum ACC', 'warna' => 'kuning']) ?>
                        <form action="<?= site_url('admin/hasil/babak/' . $b['id'] . '/acc') ?>" method="post"
                            data-konfirmasi="<?= esc($acc
                                ? 'Hasil ' . $b['nama'] . ' tidak lagi tayang di videotron sampai di-ACC lagi atau nomornya terbit.'
                                : 'Hasil ' . $b['nama'] . ' langsung tayang di videotron dan bertanda ACC panitia di daftar videotron. Halaman Hasil publik dan klasemen tetap menunggu Terbitkan.', 'attr') ?>"
                            data-konfirmasi-judul="<?= $acc ? 'Batalkan ACC?' : 'ACC hasil untuk videotron?' ?>" data-konfirmasi-tombol="<?= $acc ? 'Batalkan ACC' : 'ACC panitia' ?>"<?= $acc ? '' : ' data-konfirmasi-jenis="utama"' ?>>
                            <?= csrf_field() ?>
                            <input type="hidden" name="acc" value="<?= $acc ? '0' : '1' ?>">
                            <?= komponen('tombol', $acc
                                ? ['label' => 'Batalkan ACC', 'tipe' => 'submit', 'varian' => 'hantu', 'ukuran' => 'kecil', 'ikon' => 'monitor-x', 'atribut' => ['aria-label' => 'Batalkan ACC panitia babak ' . $b['nama']]]
                                : ['label' => 'ACC panitia', 'tipe' => 'submit', 'ukuran' => 'kecil', 'ikon' => 'badge-check', 'atribut' => ['aria-label' => 'ACC panitia hasil babak ' . $b['nama'] . ' untuk videotron']]) ?>
                        </form>
                    <?php endif ?>
                </div>
                <?= komponen('tombol', ['label' => 'Isi hasil', 'href' => site_url('admin/hasil/babak/' . $b['id']), 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'square-pen']) ?>
                <?php if (! $b['final']) : ?>
                    <?php // Susun babak berikut (F12-02) langsung dari sini setelah Terbitkan (F13-05). ?>
                    <?= komponen('tombol', ['label' => 'Susun babak berikut', 'href' => site_url('admin/seri/babak/' . $b['id'] . '/susun'), 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'list-checks']) ?>
                <?php endif ?>
                <?php $dialog = HasilLomba::pesanHapus($b['nama'], $nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur'], $infoHapus[$b['id']] ?? ['peserta' => count($b['hasil']), 'berhasil' => 0, 'berikut' => null], $nomor['terbit_pada'] !== null); ?>
                <form action="<?= site_url('admin/hasil/babak/' . $b['id'] . '/hapus') ?>" method="post" data-hapus-babak="<?= $b['id'] ?>" data-peringatan="<?= esc(implode(' ', $dialog['peringatan']), 'attr') ?>"
                    data-konfirmasi="<?= esc($dialog['isi'], 'attr') ?>" data-konfirmasi-judul="<?= esc($dialog['judul'], 'attr') ?>" data-konfirmasi-tombol="<?= esc($dialog['tombol'], 'attr') ?>"<?= $dialog['ketik'] !== null ? ' data-konfirmasi-ketik="' . esc($dialog['ketik'], 'attr') . '"' : '' ?>>
                    <?= csrf_field() ?>
                    <?php // Babak yang sudah punya hasil: ketik HAPUS (K396 butir 3); tanpa skrip lewat isian ini. ?>
                    <?php if ($dialog['ketik'] !== null) : ?>
                        <noscript>
                            <label class="sr-only" for="ketik-hapus-<?= $b['id'] ?>">Ketik <?= esc($dialog['ketik']) ?> untuk menghapus babak <?= esc($b['nama']) ?></label>
                            <input type="text" id="ketik-hapus-<?= $b['id'] ?>" name="ketik_konfirmasi" autocomplete="off" placeholder="Ketik <?= esc($dialog['ketik'], 'attr') ?>" class="block w-28 rounded-lg border border-gray-300 bg-white p-2 text-sm text-gray-900">
                        </noscript>
                    <?php endif ?>
                    <?= komponen('tombol', ['label' => 'Hapus', 'tipe' => 'submit', 'varian' => 'bahaya', 'ukuran' => 'kecil', 'ikon' => 'trash-2', 'atribut' => ['aria-label' => 'Hapus babak ' . $b['nama']]]) ?>
                </form>
            </div>
            <?php $jumlahHasil = count($b['hasil']); $berprestasi = count(array_filter($b['hasil'], static fn (array $h): bool => $h['prestasi'] !== null || $h['keterangan'] !== null)); ?>
            <details class="group mt-3" data-isi-babak="<?= $b['id'] ?>"<?= $iBabak === count($babak) - 1 ? ' open' : '' ?>>
                <summary class="lipat flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-lg bg-gray-50 px-3 text-sm font-semibold text-gray-800 hover:bg-gray-100 [&::-webkit-details-marker]:hidden">
                    <?= ikon('chevron-right', 'size-4 shrink-0 transition-transform group-open:rotate-90') ?>
                    <span>Hasil <?= esc($b['nama']) ?></span>
                    <span class="font-normal text-gray-600">· <?= $jumlahHasil ?> <?= $beregu ? 'regu' : 'atlet' ?><?= $jumlahHasil > 0 ? ', hasil terisi ' . $berprestasi : '' ?></span>
                </summary>
                <div class="mt-3"><?= view('hasil/_tabel_tw', ['nomor' => $nomor, 'babak' => $b, 'admin' => true], ['saveData' => false]) ?></div>
            </details>
        </section>
    <?php endforeach ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="tambah-babak" aria-labelledby="judul-tambah-babak">
        <h2 class="text-lg font-bold text-gray-900" id="judul-tambah-babak">Tambah babak</h2>
        <?php if ($hanyaFinal && $adaFinal) : ?>
            <p class="mt-2 text-sm text-gray-600" data-hanya-final>Trilomba hanya punya satu babak, yaitu Final, dan babak itu sudah ada. Hasilnya diisi lewat Gabungkan hasil dari nomor komponennya.</p>
        <?php else : ?>
        <form action="<?= site_url('admin/hasil/nomor/' . $nomor['id'] . '/babak') ?>" method="post" class="mt-4 space-y-5" novalidate>
            <?= csrf_field() ?>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nama" class="<?= kelas_label() ?>">Jenis babak</label>
                    <select class="<?= $kelas('nama') ?> min-h-11" id="nama" name="nama"<?= $tanda('nama', 'nama-bantuan') ?> data-jenis-babak>
                        <?php foreach ($hanyaFinal ? ['Final'] : HasilLomba::JENIS_BABAK as $jenis) : ?>
                            <?php $sudah = in_array($jenis, $jenisAda, true); ?>
                            <option value="<?= esc($jenis, 'attr') ?>"<?= $jenisDipilih === $jenis ? ' selected' : '' ?><?= $sudah ? ' disabled' : '' ?>><?= esc($jenis) ?><?= $sudah ? ' (sudah ada)' : '' ?></option>
                        <?php endforeach ?>
                    </select>
                    <p id="nama-bantuan" class="mt-1.5 text-sm text-gray-600"><?= $hanyaFinal ? 'Trilomba hanya punya satu babak, yaitu Final. Babak ini juga dibuat sendiri saat Gabungkan hasil.' : 'Juara I–III diambil dari babak Final. Nomor yang langsung final cukup punya satu babak Final.' ?></p>
                    <?= $pesan('nama') ?>
                    <?= $pesan('final') ?>
                </div>
            </div>
            <fieldset>
                <legend class="<?= kelas_label() ?>">Peserta</legend>
                <div class="flex flex-col">
                    <?php foreach (HasilLomba::ISI_BABAK as $kode => $label) : ?>
                        <?php if (($kode === 'lolos' && $babak === []) || ($kode === 'aturan' && $aturanTambah === [])) {
                            continue;
                        } ?>
                        <label class="inline-flex min-h-11 items-center gap-2 text-sm text-gray-900" for="isi-<?= $kode ?>">
                            <input class="size-4 border-gray-300 text-primary-700 focus:ring-primary-300" type="radio" name="isi" id="isi-<?= $kode ?>" value="<?= $kode ?>"<?= $isi === $kode ? ' checked' : '' ?>>
                            <?= esc($label) ?><?= $kode === 'semua' ? ' (' . $calon . ($beregu ? ' regu' : ' atlet') . ')' : '' ?>
                        </label>
                    <?php endforeach ?>
                </div>
                <?php if ($aturanTambah !== []) : ?>
                    <ul class="mt-1 list-disc space-y-1 ps-5 text-sm text-gray-600" data-aturan-tambah>
                        <?php foreach ($aturanTambah as $a) : ?>
                            <li>Dari <?= esc($a['asal']) ?> (<?= (int) $a['aturan']['heat'] ?> heat) ke <?= esc($a['jenis']) ?>: <?= esc(AturanLolos::teksLolos($a['aturan'])) ?>.</li>
                        <?php endforeach ?>
                    </ul>
                    <p class="mt-1 text-sm text-gray-600">Aturan dipilih menurut jenis babak baru. Bila ada prestasi sama di batas, babak tidak ditambahkan; pakai Susun babak berikut. <a href="<?= site_url('admin/pengaturan/aturan-lolos') ?>" class="font-semibold text-primary-700 underline">Ubah aturan lolos</a></p>
                <?php endif ?>
                <?= $pesan('isi') ?>
                <?= $pesan('aturan') ?>
            </fieldset>
            <?php if ($babak !== []) : ?>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="dari_babak" class="<?= kelas_label() ?>">Lolos dari babak</label>
                        <select class="<?= $kelas('dari_babak') ?>" id="dari_babak" name="dari_babak"<?= $tanda('dari_babak') ?>>
                            <?php foreach ($babak as $b) : ?>
                                <option value="<?= $b['id'] ?>"<?= (string) ($isian['dari_babak'] ?? '') === (string) $b['id'] ? ' selected' : '' ?>><?= esc($b['nama']) ?></option>
                            <?php endforeach ?>
                        </select>
                        <?= $pesan('dari_babak') ?>
                    </div>
                    <div>
                        <label for="jumlah_lolos" class="<?= kelas_label() ?>">Peringkat teratas yang lolos<?= $aturanTambah === [] ? '' : ' (untuk Peringkat teratas)' ?></label>
                        <input type="text" inputmode="numeric" class="<?= $kelas('jumlah_lolos') ?>" id="jumlah_lolos" name="jumlah_lolos"
                            value="<?= esc((string) ($isian['jumlah_lolos'] ?? ''), 'attr') ?>"<?= $tanda('jumlah_lolos', 'jumlah_lolos-bantuan') ?>>
                        <p id="jumlah_lolos-bantuan" class="mt-1.5 text-sm text-gray-600">Misalnya 8: peringkat 1 sampai 8 ikut babak baru, termasuk peringkat sama di batas. Babak asal yang dibagi beberapa heat memakai peringkat gabungan semua heat. Peserta lain bisa ditambah sesudahnya.</p>
                        <?= $pesan('jumlah_lolos') ?>
                    </div>
                </div>
            <?php endif ?>
            <?= komponen('tombol', ['label' => 'Tambah babak', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'plus']) ?>
        </form>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/pilih-babak-unduh.js') ?>"></script>
<?php if (count($babak) > 1) : ?>
<script src="<?= aset('js/buka-tutup-babak.js') ?>"></script>
<?php endif ?>
<?= $this->endSection() ?>
