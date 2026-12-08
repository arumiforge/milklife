<?php
/**
 * Formulir satu butir jadwal (F13-04, K220, K221): UPP (upacara penyerahan
 * piala), ISHOMA (Istirahat, Sholat, dan Makan, K252), atau komponen Trilomba.
 * Sebutan UPP dan ISHOMA dari Pengaturan > Istilah kelompok Jadwal (K321).
 * `admin/jadwal-pertandingan/butir/tambah?jenis=upp` dan
 * `admin/jadwal-pertandingan/butir/{id}`; data dari
 * `Admin\JadwalPertandinganController::formulirButir()`.
 *
 * Semua bagian tampil tanpa skrip; `aset/js/admin-jadwal-pertandingan.js`
 * menyembunyikan bagian yang bukan untuk jenis terpilih
 * (`data-bagian-jenis`). Server hanya membaca isian untuk jenisnya.
 *
 * @var CodeIgniter\View\View     $this
 * @var array<string, mixed>|null $butir      butir yang diubah (`ButirJadwal::satu()`), `null` untuk butir baru
 * @var array<string, mixed>      $isian      isian yang dikembalikan (atau jenis/tanggal awal dari alamat)
 * @var array<string, string>     $galat
 * @var list<string>              $hariLomba
 * @var list<string>              $hari       hari yang sudah punya jadwal
 * @var array<int, array<string, mixed>> $nomor `ButirJadwal::daftarNomor()`
 * @var array<int, array{id: int, tanggal: string, jam: string|null}> $pemilik UPP lain yang sudah memuat tiap nomor (`ButirJadwal::pemilikUpp()`)
 * @var array<int, string>        $babakMulti `ButirJadwal::pilihanBabakKomponen()`
 * @var DateTimeInterface         $kini
 */

use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Istilah;
use App\Models\NomorLombaModel;

$baru  = $butir === null;
$nilai = static function (string $kunci, string $asal = '') use ($isian): string {
    return is_string($isian[$kunci] ?? null) ? $isian[$kunci] : $asal;
};
$jenis = $nilai('jenis', (string) ($butir['jenis'] ?? 'upp'));
$jenis = isset(ButirJadwal::JENIS[$jenis]) ? $jenis : 'upp';
// Sebutan UPP dan ISHOMA dari Pengaturan > Istilah (K321).
$upp     = Istilah::web('upp');
$ishoma  = Istilah::web('ishoma');
$sebutan = ButirJadwal::sebutan();
$judul   = $baru ? 'Tambah ' . (['upp' => $upp, 'ishoma' => $ishoma, 'komponen' => 'komponen Trilomba'][$jenis]) : 'Ubah ' . $butir['judul'];
$aksi  = site_url('admin/jadwal-pertandingan/butir' . ($baru ? '' : '/' . $butir['id']));

$dipilih = array_key_exists('nomor', $isian) && is_array($isian['nomor'])
    ? array_map('intval', $isian['nomor'])
    : array_map('intval', (array) ($butir['nomor'] ?? []));

$kelasLabel = kelas_label();
$pesan      = static fn (string $kotak): string => isset($galat[$kotak]) ? '<p id="butir-' . $kotak . '-galat" class="mt-1 text-sm text-red-700">' . esc($galat[$kotak]) . '</p>' : '';
$tanda      = static fn (string $kotak, string $bantuan = ''): string => isset($galat[$kotak])
    ? ' aria-invalid="true" aria-describedby="' . trim($bantuan . ' butir-' . $kotak . '-galat') . '"'
    : ($bantuan === '' ? '' : ' aria-describedby="' . $bantuan . '"');

// Hari: pilihan hari lomba bila tanggal acara diatur, selain itu isian tanggal (pilih-tanggal.js).
$tanggal = $nilai('tanggal', (string) ($butir['tanggal'] ?? ''));

// Nomor lomba per kelompok umur untuk UPP.
$perKu = [];

foreach ($nomor as $n) {
    $perKu[$n['kelompok_umur']][] = $n;
}

// ikon-sprite: check trash-2 arrow-left
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?><?= esc($judul) ?><?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Jadwal pertandingan<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Jadwal pertandingan', 'alamat' => 'admin/jadwal-pertandingan'], ['label' => $judul]]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <form action="<?= $aksi ?>" method="post" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" novalidate data-formulir-butir>
        <?= csrf_field() ?>

        <?php if ($baru) : ?>
            <fieldset>
                <legend class="<?= $kelasLabel ?>">Jenis</legend>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($sebutan as $kode => $label) : ?>
                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-gray-300 px-3 text-sm font-semibold text-gray-900 has-checked:border-gray-900 has-checked:bg-gray-50">
                            <input type="radio" name="jenis" value="<?= $kode ?>" class="size-4 border-gray-300 text-primary-700 focus:ring-primary-300"<?= $kode === $jenis ? ' checked' : '' ?> data-pilih-jenis>
                            <?= esc($label) ?>
                        </label>
                    <?php endforeach ?>
                </div>
                <?= $pesan('jenis') ?>
            </fieldset>
        <?php else : ?>
            <input type="hidden" name="jenis" value="<?= esc($jenis, 'attr') ?>" data-pilih-jenis>
            <p class="text-sm text-gray-700">Jenis: <span class="font-semibold text-gray-900"><?= esc($sebutan[$jenis]) ?></span></p>
        <?php endif ?>

        <div class="grid gap-4 sm:grid-cols-2 lg:max-w-xl">
            <div>
                <label for="butir-tanggal" class="<?= $kelasLabel ?>">Hari <span class="text-red-700" aria-hidden="true">*</span></label>
                <?php if ($hariLomba !== []) : ?>
                    <select id="butir-tanggal" name="tanggal" class="<?= kelas_isian(isset($galat['tanggal'])) ?>"<?= $tanda('tanggal') ?> required>
                        <option value=""<?= $tanggal === '' ? ' selected' : '' ?>>Pilih hari</option>
                        <?php if ($tanggal !== '' && ! in_array($tanggal, $hariLomba, true)) : ?>
                            <option value="<?= esc($tanggal, 'attr') ?>" selected><?= esc($tanggal) ?> (di luar hari lomba)</option>
                        <?php endif ?>
                        <?php foreach ($hariLomba as $h) : ?>
                            <option value="<?= $h ?>"<?= $h === $tanggal ? ' selected' : '' ?>><?= esc(JadwalPertandingan::namaHari($h)) ?></option>
                        <?php endforeach ?>
                    </select>
                <?php else : ?>
                    <input type="date" id="butir-tanggal" name="tanggal" class="<?= kelas_isian(isset($galat['tanggal'])) ?>" value="<?= esc($tanggal, 'attr') ?>"<?= JadwalPertandingan::rentangIsian($kini) ?><?= $tanda('tanggal') ?> required>
                <?php endif ?>
                <?= $pesan('tanggal') ?>
            </div>
            <div>
                <?= komponen('isian_jam', [
                    'label'   => 'Jam',
                    'nama'    => 'jam',
                    'id'      => 'butir-jam',
                    'nilai'   => $nilai('jam', (string) ($butir['jam'] ?? '')),
                    'bantuan' => 'Contoh: 11.30. ' . $ishoma . ' boleh tanpa jam; tampil di akhir sesi pertama hari itu.',
                    'galat'   => $galat['jam'] ?? null,
                ]) ?>
            </div>
        </div>

        <div class="space-y-4" data-bagian-jenis="komponen">
            <h2 class="text-base font-bold text-gray-900">Komponen Trilomba</h2>
            <?php if ($babakMulti === []) : ?>
                <p class="text-sm text-gray-700">Belum ada babak Trilomba. Tambahkan babak Final Trilomba di <a href="<?= site_url('admin/hasil') ?>" class="font-semibold text-primary-700 underline">Hasil lomba</a> dulu.</p>
            <?php endif ?>
            <div class="grid gap-4 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_8rem] lg:max-w-3xl">
                <div>
                    <label for="butir-babak_id" class="<?= $kelasLabel ?>">Babak Trilomba</label>
                    <select id="butir-babak_id" name="babak_id" class="<?= kelas_isian(isset($galat['babak_id'])) ?>"<?= $tanda('babak_id') ?>>
                        <option value="">Pilih babak</option>
                        <?php foreach ($babakMulti as $id => $label) : ?>
                            <option value="<?= $id ?>"<?= (string) $id === $nilai('babak_id', (string) ($butir['babak_id'] ?? '')) ? ' selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach ?>
                    </select>
                    <?= $pesan('babak_id') ?>
                </div>
                <div>
                    <label for="butir-komponen" class="<?= $kelasLabel ?>">Nama komponen</label>
                    <input type="text" id="butir-komponen" name="komponen" class="<?= kelas_isian(isset($galat['komponen'])) ?>" value="<?= esc($nilai('komponen', (string) ($butir['komponen'] ?? '')), 'attr') ?>" maxlength="<?= ButirJadwal::KOMPONEN_MAKSIMAL ?>" list="daftar-komponen" placeholder="60 m"<?= $tanda('komponen') ?>>
                    <datalist id="daftar-komponen"><option value="60 m"><option value="Lompat Jauh"><option value="Tolak Peluru"></datalist>
                    <?= $pesan('komponen') ?>
                </div>
                <div>
                    <label for="butir-nomor_acara" class="<?= $kelasLabel ?>">Kode</label>
                    <input type="text" id="butir-nomor_acara" name="nomor_acara" class="<?= kelas_isian(isset($galat['nomor_acara'])) ?>" value="<?= esc($nilai('nomor_acara', (string) ($butir['nomor_acara'] ?? '')), 'attr') ?>" inputmode="numeric" maxlength="4" placeholder="Boleh kosong"<?= $tanda('nomor_acara') ?>>
                    <?= $pesan('nomor_acara') ?>
                </div>
            </div>
            <p class="text-sm text-gray-600">Hasil dan poin Trilomba tetap diisi di satu babak Final. Komponen hanya menampilkan jam dan kode tiap bagian di jadwal.</p>
        </div>

        <div class="space-y-4" data-bagian-jenis="upp">
            <fieldset>
                <legend class="<?= $kelasLabel ?>">Nomor lomba yang menerima piala</legend>
                <p id="butir-nomor-bantuan" class="mb-2 text-sm text-gray-600">Centang nomor dari hari mana pun. Di jadwal, nomor putra dan putri yang sama digabung, misalnya "Lari 1000 m Putra dan Putri KU 12". Satu nomor hanya di satu <?= esc($upp) ?>: nomor yang sudah masuk <?= esc($upp) ?> lain diberi keterangan.</p>
                <?= $pesan('nomor') ?>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <?php foreach ($perKu as $ku => $daftar) : ?>
                        <div class="rounded-xl border border-gray-200 p-3">
                            <p class="mb-1 text-sm font-bold text-gray-900"><?= esc($ku) ?></p>
                            <ul class="space-y-0.5">
                                <?php foreach ($daftar as $n) : ?>
                                    <li>
                                        <label class="flex min-h-9 cursor-pointer items-center gap-2 text-sm text-gray-900">
                                            <input type="checkbox" name="nomor[]" value="<?= $n['id'] ?>" class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300"<?= in_array($n['id'], $dipilih, true) ? ' checked' : '' ?><?= $tanda('nomor', 'butir-nomor-bantuan') ?>>
                                            <span>
                                                <?= esc($n['nama'] . ' ' . (NomorLombaModel::KATEGORI[$n['kategori']] ?? $n['kategori'])) ?>
                                                <?php if (isset($pemilik[$n['id']])) : ?>
                                                    <span class="block text-xs text-yellow-800" data-upp-lain="<?= (int) $pemilik[$n['id']]['id'] ?>">Sudah di <?= esc(ButirJadwal::labelUpp($pemilik[$n['id']])) ?></span>
                                                <?php endif ?>
                                            </span>
                                        </label>
                                    </li>
                                <?php endforeach ?>
                            </ul>
                        </div>
                    <?php endforeach ?>
                </div>
            </fieldset>
        </div>

        <div class="lg:max-w-3xl" data-bagian-jenis="upp ishoma">
            <label for="butir-teks" class="<?= $kelasLabel ?>">Teks tambahan</label>
            <input type="text" id="butir-teks" name="teks" class="<?= kelas_isian(isset($galat['teks'])) ?>" value="<?= esc($nilai('teks', (string) ($butir['teks'] ?? '')), 'attr') ?>" maxlength="<?= ButirJadwal::TEKS_MAKSIMAL ?>" placeholder="Boleh kosong"<?= $tanda('teks', 'butir-teks-bantuan') ?>>
            <p id="butir-teks-bantuan" class="mt-1 text-sm text-gray-600">Misalnya "Juara Umum KU 10, 12, 15, 18" untuk <?= esc($upp) ?>, atau tempat makan untuk <?= esc($ishoma) ?>.</p>
            <?= $pesan('teks') ?>
        </div>

        <div class="flex flex-wrap gap-2 border-t border-gray-200 pt-4">
            <?= komponen('tombol', ['label' => $baru ? 'Tambahkan' : 'Simpan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
            <?= komponen('tombol', ['label' => 'Kembali ke jadwal', 'href' => site_url('admin/jadwal-pertandingan') . ($baru ? '#butir-jadwal' : '#jadwal-butir-' . $butir['id']), 'varian' => 'kedua', 'ikon' => 'arrow-left']) ?>
        </div>
    </form>

    <?php if (! $baru) : ?>
        <form action="<?= $aksi ?>/hapus" method="post" data-konfirmasi="<?= esc($butir['judul'] . ' ' . JadwalPertandingan::namaHari($butir['tanggal']) . ' akan dihapus dari jadwal.', 'attr') ?>" data-konfirmasi-judul="Hapus dari jadwal?" data-konfirmasi-tombol="Hapus">
            <?= csrf_field() ?>
            <?= komponen('tombol', ['label' => 'Hapus dari jadwal', 'tipe' => 'submit', 'varian' => 'bahaya', 'ikon' => 'trash-2']) ?>
        </form>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/pilih-tanggal.js') ?>"></script>
<script src="<?= aset('js/isian-jam.js') ?>"></script>
<script src="<?= aset('js/admin-jadwal-pertandingan.js') ?>"></script>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
