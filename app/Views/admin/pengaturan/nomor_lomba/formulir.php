<?php
/**
 * Formulir tambah dan ubah nomor lomba, tata letak Tailwind `admin_tw`. Data
 * dari `NomorLombaController`.
 *
 * Isian tim (jumlah inti, batas anggota, biaya beregu) hanya tampil untuk
 * nomor beregu; jumlah putra dan putri minimal hanya untuk nomor mix. Pilihan
 * mix dimatikan untuk nomor individu. Semua aturan itu diperiksa lagi di
 * server; skrip di bawah hanya untuk kenyamanan.
 *
 * Nomor yang sudah dipakai atlet atau tim: kelompok umur, jenis, dan
 * kategorinya ditampilkan terkunci (nilainya tetap dikirim lewat isian
 * tersembunyi), isian tim yang sudah terisi hanya-baca, dan tombol hapus
 * tidak tampil (F6-07).
 *
 * Cara start (F15-09, K272): tiga pilihan dengan penjelasan dan contoh;
 * kosong = belum diatur (nomor tidak bisa dibagi ke heat). Bila heat sudah
 * dibagi, kotak centang "Hapus pembagian heat lama" wajib dicentang untuk
 * menggantinya; bila ada daftar dikunci atau hasil, cara start tidak bisa
 * diganti (diperiksa di server).
 *
 * Banyak percobaan (F9-09) tampil untuk jenis hasil jarak dan untuk poin
 * multi-lomba dengan tepat satu komponen jarak (komponen Trilomba Lompat
 * Jauh atau Tolak Peluru, F17-11); tiap kotak komponen membawa jenisnya
 * (`data-jenis`) untuk skrip.
 *
 * @var CodeIgniter\View\View                                 $this
 * @var array<string, string>                                 $isian
 * @var array<string, mixed>|null                             $nomor        baris yang diubah; null untuk nomor baru
 * @var bool                                                  $dipakai
 * @var list<string>                                          $kekurangan   isian tim yang belum diisi (nomor yang diubah)
 * @var array<int, array{id: int, nama: string, aktif: bool}> $kelompokUmur
 * @var array<int, array{nama: string, komponen: list<array{kode: string, nama: string, jenis: string}>}> $tabelSkor pilihan tabel skor (F9-10)
 * @var array{dikunci: bool, ada_hasil: bool, dibagi: bool}   $pembagian    keadaan heat nomor ini (F15-09)
 * @var array<string, string>                                 $galat
 * @var list<string>|null                                     $komponenGabungan nama nomor komponen bila nomor ini nomor gabungan Trilomba (F17-01, F17-07)
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\JenisHasil;
use App\Models\NomorLombaModel;

$alamat  = 'admin/pengaturan/nomor-lomba';
// Percobaan: nomor jarak dan komponen Trilomba jarak (F17-11).
$pakaiCoba = NomorLombaModel::pakaiPercobaan($isian, array_map(static fn (array $t): array => $t['komponen'], $tabelSkor));
// Bawaan bila kosong (K376): komponen Trilomba jarak 3, selain itu 4; skrip mengganti placeholder bila jenis hasil diubah.
$bawaanCoba = ($isian['jenis_hasil'] ?? '') === JenisHasil::MULTI ? App\Libraries\Hasil\Percobaan::BAWAAN_TRILOMBA : App\Libraries\Hasil\Percobaan::BAWAAN;
$baru    = $nomor === null;
$aksi    = $baru ? site_url($alamat) : site_url($alamat . '/' . (int) $nomor['id']);
$kembali = site_url($alamat) . ($isian['kelompok_umur_id'] !== '' ? '?kelompok-umur=' . (int) $isian['kelompok_umur_id'] : '');

$beregu = $isian['jenis'] === 'beregu';
$mix    = $beregu && $isian['kategori'] === 'mix';

// Kotak yang salah ditandai merah dan `aria-invalid="true"`.
// `$bulat` mengganti sudut bulat untuk kotak yang bersambung dengan satuan (`rounded-s-lg`, `rounded-e-lg`).
$kotak = static fn (string $nama, string $tambah = '', string $bulat = 'rounded-lg'): string => 'class="' . trim(str_replace('rounded-lg', $bulat, kelas_isian(isset($galat[$nama]), 'disabled:cursor-not-allowed disabled:bg-gray-100 [&[readonly]]:bg-gray-100')) . ' ' . $tambah) . '"'
    . (isset($galat[$nama]) ? ' aria-invalid="true"' : '');
$pilihan = static fn (string $nama): string => 'class="size-4 ' . (isset($galat[$nama]) ? 'border-red-500' : 'border-gray-300') . ' text-primary-700 focus:ring-primary-300 disabled:cursor-not-allowed disabled:opacity-50"'
    . (isset($galat[$nama]) ? ' aria-invalid="true"' : '');
$jelas = static fn (string $kotak, string $bantuan = ''): string => trim(
    ($bantuan !== '' ? $bantuan . ' ' : '') . (isset($galat[$kotak]) ? $kotak . '-galat' : ''),
);
$pesan = static fn (string $kotak): string => isset($galat[$kotak])
    ? '<p id="' . $kotak . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$kotak]) . '</p>'
    : '';
$satuan = static fn (string $teks, string $sisi = 'e'): string => '<span class="inline-flex items-center border border-gray-300 bg-gray-100 px-3 text-sm text-gray-700 '
    . ($sisi === 'e' ? 'rounded-e-lg border-s-0' : 'rounded-s-lg border-e-0') . '">' . $teks . '</span>';
$kunci = $dipakai ? ' disabled' : '';
// Isian tim yang sudah terisi ikut terkunci; yang masih kosong (data awal) boleh dilengkapi.
$tetap = static fn (string $kotak): string => $dipakai && (string) ($nomor[$kotak] ?? '') !== '' ? ' readonly' : '';
$label   = kelas_label();
$legenda = 'mb-2 text-sm font-semibold text-gray-900';
$bantuan = kelas_bantuan();
$opsi    = 'inline-flex min-h-11 items-center gap-2 text-sm text-gray-900';
$bagian  = 'rounded-xl border border-gray-200 p-4 sm:p-5';
$judulBagian = 'px-1 text-sm font-bold text-gray-900';
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?><?= $baru ? 'Tambah nomor lomba' : 'Ubah nomor lomba' ?><?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Nomor lomba<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <div class="space-y-4">
        <section class="space-y-5 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5">
            <div>
                <h2 class="text-lg font-bold break-words text-gray-900"><?= $baru ? 'Tambah nomor lomba' : 'Ubah ' . esc(NomorLombaModel::namaLengkap($nomor)) ?></h2>
            </div>

            <?php if ($dipakai) : ?>
                <?php ob_start() ?>
                        Nomor ini sudah dipakai atlet atau tim, jadi tidak bisa dihapus. Kelompok umur, jenis, kategori, jumlah inti, batas anggota, dan jumlah putra/putri minimalnya juga dikunci.
                        Nama, biaya beregu, urutan, dan aktif tetap bisa diubah. Biaya baru hanya berlaku untuk pendaftaran berikutnya.
                        Bila tidak dipakai lagi, matikan saja supaya tidak muncul di pendaftaran.
                <?= komponen('peringatan', ['jenis' => 'info', 'isi' => ob_get_clean(), 'atribut' => ['role' => 'note', 'id' => 'keterangan-dipakai']]) ?>
            <?php endif ?>

            <?php if ($kekurangan !== [] && $galat === []) : ?>
                <?php ob_start() ?>
                        Nomor beregu ini belum lengkap: <?= esc(implode(', ', $kekurangan)) ?> belum diisi.
                        Lengkapi isian tim di bawah, lalu simpan.
                <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => ob_get_clean(), 'atribut' => ['role' => 'status', 'id' => 'keterangan-belum-lengkap']]) ?>
            <?php endif ?>

            <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

            <form action="<?= $aksi ?>" method="post" novalidate id="formulir-nomor-lomba" class="space-y-5" data-terkunci="<?= $dipakai ? '1' : '0' ?>">
                <?= csrf_field() ?>

                <div class="grid gap-5 lg:grid-cols-2">
                <div>
                    <label for="kelompok_umur_id" class="<?= $label ?>">Kelompok umur</label>
                    <select <?= $kotak('kelompok_umur_id', 'min-h-11') ?> id="kelompok_umur_id" name="kelompok_umur_id"<?= $kunci ?>
                        <?= $jelas('kelompok_umur_id') !== '' ? 'aria-describedby="' . $jelas('kelompok_umur_id') . '"' : '' ?>>
                        <option value="">Pilih kelompok umur</option>
                        <?php foreach ($kelompokUmur as $id => $ku) : ?>
                            <option value="<?= $id ?>"<?= $isian['kelompok_umur_id'] === (string) $id ? ' selected' : '' ?>>
                                <?= esc($ku['nama']) ?><?= $ku['aktif'] ? '' : ' (tidak aktif)' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($dipakai) : ?>
                        <input type="hidden" name="kelompok_umur_id" value="<?= esc($isian['kelompok_umur_id'], 'attr') ?>">
                    <?php endif ?>
                    <?= $pesan('kelompok_umur_id') ?>
                </div>

                <div>
                    <label for="nama" class="<?= $label ?>">Nama nomor</label>
                    <input type="text" <?= $kotak('nama') ?> id="nama" name="nama" maxlength="<?= NomorLombaModel::NAMA_MAKSIMAL ?>"
                        value="<?= esc($isian['nama'], 'attr') ?>" aria-describedby="<?= $jelas('nama', 'nama-bantuan') ?>">
                    <p id="nama-bantuan" class="<?= $bantuan ?>">Tulis tanpa putra/putri karena kategorinya dipilih di bawah. Contoh: Lari 60 m.</p>
                    <?= $pesan('nama') ?>
                </div>
                </div>

                <div class="grid gap-5 lg:grid-cols-2">
                <fieldset id="jenis" tabindex="-1"<?= $jelas('jenis') !== '' ? ' aria-describedby="' . $jelas('jenis') . '"' : '' ?>>
                    <legend class="<?= $legenda ?>">Jenis</legend>
                    <div class="flex flex-wrap gap-x-6">
                        <?php foreach (NomorLombaModel::JENIS as $kode => $teks) : ?>
                            <label class="<?= $opsi ?>" for="jenis-<?= $kode ?>">
                                <input <?= $pilihan('jenis') ?> type="radio" name="jenis" id="jenis-<?= $kode ?>" value="<?= $kode ?>"
                                    <?= $isian['jenis'] === $kode ? 'checked' : '' ?><?= $kunci ?>>
                                <?= $teks ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($dipakai) : ?>
                        <input type="hidden" name="jenis" value="<?= esc($isian['jenis'], 'attr') ?>">
                    <?php endif ?>
                    <?= $pesan('jenis') ?>
                </fieldset>

                <fieldset id="kategori" tabindex="-1" aria-describedby="<?= $jelas('kategori', 'kategori-bantuan') ?>">
                    <legend class="<?= $legenda ?>">Kategori</legend>
                    <div class="flex flex-wrap gap-x-6">
                        <?php foreach (NomorLombaModel::KATEGORI as $kode => $teks) : ?>
                            <label class="<?= $opsi ?>" for="kategori-<?= $kode ?>">
                                <input <?= $pilihan('kategori') ?> type="radio" name="kategori" id="kategori-<?= $kode ?>" value="<?= $kode ?>"
                                    <?= $isian['kategori'] === $kode ? 'checked' : '' ?><?= $kunci !== '' || ($kode === 'mix' && $isian['jenis'] === 'individu') ? ' disabled' : '' ?>>
                                <?= $teks ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($dipakai) : ?>
                        <input type="hidden" name="kategori" value="<?= esc($isian['kategori'], 'attr') ?>">
                    <?php endif ?>
                    <p id="kategori-bantuan" class="<?= $bantuan ?>">Mixed hanya untuk nomor beregu: satu tim berisi putra dan putri.</p>
                    <?= $pesan('kategori') ?>
                </fieldset>
                </div>

                <fieldset id="jenis_hasil" tabindex="-1" aria-describedby="<?= $jelas('jenis_hasil', 'jenis_hasil-bantuan') ?>">
                    <legend class="<?= $legenda ?>">Jenis hasil</legend>
                    <div class="flex flex-wrap gap-x-6">
                        <?php foreach (JenisHasil::LABEL as $kode => $teks) : ?>
                            <label class="<?= $opsi ?>" for="jenis_hasil-<?= $kode ?>">
                                <input <?= $pilihan('jenis_hasil') ?> type="radio" name="jenis_hasil" id="jenis_hasil-<?= $kode ?>" value="<?= $kode ?>"
                                    <?= ($isian['jenis_hasil'] ?? '') === $kode ? 'checked' : '' ?>>
                                <?= $teks ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p id="jenis_hasil-bantuan" class="<?= $bantuan ?>">Cara hasil lomba diisi. Waktu untuk lari, jalan cepat, dan estafet (makin kecil makin baik). Jarak untuk lompat, lempar, dan tolak. Poin bila poin akhir ditulis langsung. Poin multi-lomba untuk Trilomba: prestasi tiap komponen diisi, lalu poinnya dihitung dari tabel skor.</p>
                    <?= $pesan('jenis_hasil') ?>
                </fieldset>

                <?php // Cara start (F15-09, K272): admin mengisi sendiri, tanpa tebakan dari nama. ?>
                <?php $caraIsian = (string) ($isian['cara_start'] ?? ''); ?>
                <fieldset class="<?= $bagian ?>" id="bagian-cara-start" tabindex="-1" aria-describedby="<?= $jelas('cara_start', 'cara_start-bantuan') ?>">
                    <legend class="<?= $judulBagian ?>">Cara start</legend>
                    <?php if ($caraIsian === '') : ?>
                        <p class="mb-3 flex items-start gap-1 text-sm font-medium text-yellow-800" data-cara-start-belum>
                            <?= ikon('circle-alert', 'mt-0.5 size-4 shrink-0') ?>
                            <span>Cara start belum diatur. Nomor ini belum bisa dibagi ke heat sampai cara start dipilih.</span>
                        </p>
                    <?php endif ?>
                    <div class="grid gap-3 md:grid-cols-3">
                        <?php foreach (CaraStart::LABEL as $kode => $teks) : ?>
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 has-checked:border-gray-900 has-checked:bg-gray-50 <?= isset($galat['cara_start']) ? 'border-red-500' : 'border-gray-200' ?>" for="cara_start-<?= $kode ?>">
                                <input <?= str_replace('class="size-4 ', 'class="mt-0.5 size-4 shrink-0 ', $pilihan('cara_start')) ?> type="radio" name="cara_start" id="cara_start-<?= $kode ?>" value="<?= $kode ?>"
                                    <?= $caraIsian === $kode ? 'checked' : '' ?>>
                                <span class="min-w-0 text-sm">
                                    <span class="block font-semibold text-gray-900"><?= esc($teks) ?></span>
                                    <span class="mt-0.5 block text-gray-700"><?= esc(CaraStart::KETERANGAN[$kode]) ?></span>
                                    <span class="mt-1 block text-gray-600">Contoh: <?= esc(CaraStart::CONTOH[$kode]) ?>.</span>
                                </span>
                            </label>
                        <?php endforeach ?>
                    </div>
                    <p id="cara_start-bantuan" class="<?= $bantuan ?>">Dipakai saat membagi heat, di lembar juri, dan di daftar start. Trilomba memakai Heat dan lintasan untuk 60 m; Lompat Jauh dan Tolak Peluru-nya mengikuti satu urutan tampil.</p>
                    <?php if ($pembagian['dikunci'] || $pembagian['ada_hasil']) : ?>
                        <p class="mt-2 text-sm text-gray-700" data-cara-start-terkunci>Cara start tidak bisa diganti karena <?= $pembagian['ada_hasil'] ? 'nomor ini sudah punya hasil' : 'ada daftar heat yang sudah dikunci' ?>.</p>
                    <?php elseif ($pembagian['dibagi']) : ?>
                        <label class="mt-3 flex min-h-11 items-start gap-2 text-sm text-gray-900" for="hapus_pembagian">
                            <input class="mt-0.5 size-4 shrink-0 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" id="hapus_pembagian" name="hapus_pembagian" value="1">
                            <span><strong>Hapus pembagian heat lama</strong> bila cara start diganti. Nomor ini sudah dibagi ke heat; pembagiannya dihapus dan perlu dibagi lagi di menu Heat dan lintasan.</span>
                        </label>
                    <?php endif ?>
                    <?= $pesan('cara_start') ?>
                </fieldset>

                <?php $multi = ($isian['jenis_hasil'] ?? '') === JenisHasil::MULTI; ?>
                <fieldset class="<?= $bagian ?>" id="bagian-multi"<?= $multi ? '' : ' hidden' ?>>
                    <legend class="<?= $judulBagian ?>">Tabel skor poin multi-lomba</legend>
                    <?php if ($tabelSkor === []) : ?>
                        <p class="text-sm text-gray-600" id="tabel-skor-kosong">Belum ada tabel skor. Pasang tabel bawaan panitia di <a class="font-semibold text-primary-700 underline" href="<?= site_url('admin/pengaturan/tabel-skor') ?>">Pengaturan &gt; Tabel skor</a>, lalu kembali ke sini.</p>
                    <?php else : ?>
                        <div class="mb-3">
                            <label for="tabel_skor_id" class="<?= $label ?>">Tabel skor</label>
                            <select <?= $kotak('tabel_skor_id', 'min-h-11') ?> id="tabel_skor_id" name="tabel_skor_id" aria-describedby="<?= $jelas('tabel_skor_id') ?>">
                                <option value="">Pilih tabel skor</option>
                                <?php foreach ($tabelSkor as $idTabel => $t) : ?>
                                    <option value="<?= $idTabel ?>"<?= (string) $idTabel === ($isian['tabel_skor_id'] ?? '') ? ' selected' : '' ?>><?= esc($t['nama']) ?></option>
                                <?php endforeach ?>
                            </select>
                            <?= $pesan('tabel_skor_id') ?>
                        </div>
                        <?php $dicentang = array_filter(explode(',', (string) ($isian['komponen_skor'] ?? ''))); ?>
                        <?php foreach ($tabelSkor as $idTabel => $t) : ?>
                            <fieldset class="komponen-skor mb-2" id="komponen-skor-<?= $idTabel ?>" data-tabel="<?= $idTabel ?>"<?= (string) $idTabel === ($isian['tabel_skor_id'] ?? '') ? '' : ' hidden' ?>>
                                <legend class="mb-1 text-sm font-semibold text-gray-900">Komponen <?= esc($t['nama']) ?></legend>
                                <div class="flex flex-wrap gap-x-6">
                                    <?php foreach ($t['komponen'] as $k) : ?>
                                        <?php $idKotak = 'komponen-' . $idTabel . '-' . $k['kode']; ?>
                                        <label class="<?= $opsi ?>" for="<?= esc($idKotak, 'attr') ?>">
                                            <input <?= str_replace('class="size-4 ', 'class="size-4 rounded ', $pilihan('komponen_skor')) ?> type="checkbox" name="komponen_skor[<?= $idTabel ?>][]" id="<?= esc($idKotak, 'attr') ?>" value="<?= esc($k['kode'], 'attr') ?>" data-jenis="<?= esc($k['jenis'], 'attr') ?>"
                                                <?= (string) $idTabel === ($isian['tabel_skor_id'] ?? '') && in_array($k['kode'], $dicentang, true) ? 'checked' : '' ?>>
                                            <?= esc($k['nama']) ?>
                                        </label>
                                    <?php endforeach ?>
                                </div>
                            </fieldset>
                        <?php endforeach ?>
                        <p class="<?= $bantuan ?>">Bila tidak ada yang dicentang, semua komponen tabel dipakai. Poin dicari di baris <?= esc($isian['kategori'] === 'putri' ? 'putri' : 'putra') ?> sesuai kategori nomor ini.</p>
                        <?= $pesan('komponen_skor') ?>
                    <?php endif ?>
                </fieldset>

                <?php // Cara pencatatan waktu (F11-04, K172 butir 5). ?>
                <fieldset class="<?= $bagian ?>" id="bagian-cara-waktu"<?= ($isian['jenis_hasil'] ?? '') === JenisHasil::WAKTU ? '' : ' hidden' ?> aria-describedby="cara_waktu-bantuan">
                    <legend class="<?= $judulBagian ?>">Cara pencatatan waktu</legend>
                    <div class="flex flex-wrap gap-x-6">
                        <?php foreach (App\Models\NomorLombaModel::CARA_WAKTU as $kode => $teks) : ?>
                            <label class="<?= $opsi ?>" for="cara_waktu-<?= $kode ?>">
                                <input <?= $pilihan('cara_waktu') ?> type="radio" name="cara_waktu" id="cara_waktu-<?= $kode ?>" value="<?= $kode ?>"
                                    <?= ($isian['cara_waktu'] ?? 'elektronik') === $kode ? 'checked' : '' ?>>
                                <?= $teks ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p id="cara_waktu-bantuan" class="<?= $bantuan ?>">Elektronik bila waktu diambil dari foto finis atau alat elektronik. Tangan bila juri memakai stopwatch: waktunya dibulatkan ke atas ke 0,1 detik saat disimpan (12,34 menjadi 12,4) dan hasilnya ditandai waktu tangan. Prestasi yang sudah tersimpan tidak diubah.</p>
                </fieldset>

                <?php // Aturan nomor lompat/lempar (F9-09): percobaan dan pemecah seri; juga komponen Trilomba jarak (F17-11). ?>
                <fieldset class="<?= $bagian ?>" id="bagian-percobaan"<?= $pakaiCoba ? '' : ' hidden' ?>>
                    <legend class="<?= $judulBagian ?>">Percobaan lompat/lempar</legend>
                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label for="jumlah_percobaan" class="<?= $label ?>">Banyak percobaan</label>
                            <input type="number" <?= $kotak('jumlah_percobaan') ?> id="jumlah_percobaan" name="jumlah_percobaan" min="1" max="<?= App\Libraries\Hasil\Percobaan::MAKSIMAL ?>" inputmode="numeric" placeholder="<?= $bawaanCoba ?>"
                                data-bawaan-jarak="<?= App\Libraries\Hasil\Percobaan::BAWAAN ?>" data-bawaan-trilomba="<?= App\Libraries\Hasil\Percobaan::BAWAAN_TRILOMBA ?>"
                                value="<?= esc($isian['jumlah_percobaan'] ?? '', 'attr') ?>" aria-describedby="<?= $jelas('jumlah_percobaan', 'jumlah_percobaan-bantuan') ?>">
                            <p id="jumlah_percobaan-bantuan" class="<?= $bantuan ?>">Angka 1 sampai <?= App\Libraries\Hasil\Percobaan::MAKSIMAL ?>. Bila kosong, dipakai <?= App\Libraries\Hasil\Percobaan::BAWAAN ?> untuk nomor lompat dan lempar, dan <?= App\Libraries\Hasil\Percobaan::BAWAAN_TRILOMBA ?> untuk komponen Trilomba. Jarak tiap percobaan diisi di Isian wasit. Prestasinya adalah jarak sah terjauh.</p>
                            <?= $pesan('jumlah_percobaan') ?>
                        </div>
                        <?php // Sakelar pemecah seri disembunyikan sejak K197: peringkat diisi juri, kolomnya dibiarkan. ?>
                    </div>
                </fieldset>

                <?php // Format Lompat Tinggi (F17-49, K377): banyak ketinggian dan percobaan tiap ketinggian. ?>
                <fieldset class="<?= $bagian ?>" id="bagian-lompat-tinggi"<?= NomorLombaModel::lompatTinggi($isian) ? '' : ' hidden' ?>>
                    <legend class="<?= $judulBagian ?>">Format Lompat Tinggi</legend>
                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label for="jumlah_ketinggian" class="<?= $label ?>">Banyak ketinggian</label>
                            <input type="number" <?= $kotak('jumlah_ketinggian') ?> id="jumlah_ketinggian" name="jumlah_ketinggian" min="<?= App\Libraries\Hasil\LompatTinggi::KOLOM_MINIMAL ?>" max="<?= App\Libraries\Hasil\LompatTinggi::KOLOM_MAKSIMAL ?>" inputmode="numeric" placeholder="<?= App\Libraries\Hasil\LompatTinggi::KOLOM_BAWAAN ?>"
                                value="<?= esc($isian['jumlah_ketinggian'] ?? '', 'attr') ?>" aria-describedby="<?= $jelas('jumlah_ketinggian', 'jumlah_ketinggian-bantuan') ?>">
                            <p id="jumlah_ketinggian-bantuan" class="<?= $bantuan ?>">Angka <?= App\Libraries\Hasil\LompatTinggi::KOLOM_MINIMAL ?> sampai <?= App\Libraries\Hasil\LompatTinggi::KOLOM_MAKSIMAL ?>. Bila kosong, dipakai <?= App\Libraries\Hasil\LompatTinggi::KOLOM_BAWAAN ?>. Ini banyak kolom ketinggian di Isian wasit dan laporan hasil.</p>
                            <?= $pesan('jumlah_ketinggian') ?>
                        </div>
                        <div>
                            <label for="percobaan_ketinggian" class="<?= $label ?>">Percobaan tiap ketinggian</label>
                            <input type="number" <?= $kotak('percobaan_ketinggian') ?> id="percobaan_ketinggian" name="percobaan_ketinggian" min="1" max="<?= App\Libraries\Hasil\LompatTinggi::PERCOBAAN_MAKSIMAL ?>" inputmode="numeric" placeholder="<?= App\Libraries\Hasil\LompatTinggi::PERCOBAAN_BAWAAN ?>"
                                value="<?= esc($isian['percobaan_ketinggian'] ?? '', 'attr') ?>" aria-describedby="<?= $jelas('percobaan_ketinggian', 'percobaan_ketinggian-bantuan') ?>">
                            <p id="percobaan_ketinggian-bantuan" class="<?= $bantuan ?>">Angka 1 sampai <?= App\Libraries\Hasil\LompatTinggi::PERCOBAAN_MAKSIMAL ?>. Bila kosong, dipakai <?= App\Libraries\Hasil\LompatTinggi::PERCOBAAN_BAWAAN ?>. Peserta yang gagal sebanyak ini di satu ketinggian selesai lombanya.</p>
                            <?= $pesan('percobaan_ketinggian') ?>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="<?= $bagian ?>" id="bagian-tim"<?= $beregu ? '' : ' hidden' ?>>
                    <legend class="<?= $judulBagian ?>">Tim beregu</legend>
                    <p class="mb-4 text-sm text-gray-600">Wajib diisi untuk nomor beregu. Satu sekolah boleh mendaftarkan beberapa regu (Regu A, B, C, …). Setiap regu berisi tepat sejumlah anggota inti, ditambah cadangan sampai batas anggota.</p>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="jumlah_inti" class="<?= $label ?>">Jumlah anggota inti</label>
                            <div class="flex">
                                <input type="text" inputmode="numeric" <?= $kotak('jumlah_inti', '', 'rounded-s-lg') ?> id="jumlah_inti" name="jumlah_inti"
                                    value="<?= esc($isian['jumlah_inti'], 'attr') ?>"<?= $tetap('jumlah_inti') ?><?= $jelas('jumlah_inti') !== '' ? ' aria-describedby="' . $jelas('jumlah_inti') . '"' : '' ?>>
                                <?= $satuan('orang') ?>
                            </div>
                            <?= $pesan('jumlah_inti') ?>
                        </div>
                        <div>
                            <label for="batas_anggota" class="<?= $label ?>">Batas anggota</label>
                            <div class="flex">
                                <input type="text" inputmode="numeric" <?= $kotak('batas_anggota', '', 'rounded-s-lg') ?> id="batas_anggota" name="batas_anggota"
                                    value="<?= esc($isian['batas_anggota'], 'attr') ?>"<?= $tetap('batas_anggota') ?> aria-describedby="<?= $jelas('batas_anggota', 'batas_anggota-bantuan') ?>">
                                <?= $satuan('orang') ?>
                            </div>
                            <p id="batas_anggota-bantuan" class="<?= $bantuan ?>">Paling banyak per regu, termasuk cadangan. Sama dengan jumlah inti bila tanpa cadangan.</p>
                            <?= $pesan('batas_anggota') ?>
                        </div>
                        <div>
                            <label for="regu_maksimal" class="<?= $label ?>">Regu per sekolah paling banyak</label>
                            <div class="flex">
                                <input type="text" inputmode="numeric" <?= $kotak('regu_maksimal', '', 'rounded-s-lg') ?> id="regu_maksimal" name="regu_maksimal"
                                    value="<?= esc($isian['regu_maksimal'] ?? '', 'attr') ?>" aria-describedby="<?= $jelas('regu_maksimal', 'regu_maksimal-bantuan') ?>">
                                <?= $satuan('regu') ?>
                            </div>
                            <p id="regu_maksimal-bantuan" class="<?= $bantuan ?>">Contoh: 3 berarti paling banyak tiga regu per sekolah. Nama regunya diatur di Pengaturan > Pendaftaran. Kosongkan bila tidak dibatasi.</p>
                            <?= $pesan('regu_maksimal') ?>
                        </div>
                        <div>
                            <label for="biaya_beregu" class="<?= $label ?>">Biaya beregu</label>
                            <div class="flex">
                                <?= $satuan('Rp', 's') ?>
                                <input type="text" inputmode="numeric" <?= $kotak('biaya_beregu', '', 'rounded-e-lg') ?> id="biaya_beregu" name="biaya_beregu"
                                    value="<?= esc($isian['biaya_beregu'], 'attr') ?>" aria-describedby="<?= $jelas('biaya_beregu', 'biaya_beregu-bantuan') ?>">
                            </div>
                            <p id="biaya_beregu-bantuan" class="<?= $bantuan ?>">Per regu, tanpa titik. Contoh: 100000.</p>
                            <?= $pesan('biaya_beregu') ?>
                        </div>
                    </div>

                    <div id="bagian-mix" class="mt-5"<?= $mix ? '' : ' hidden' ?>>
                        <p class="mb-1 text-sm font-semibold text-gray-900">Nomor mixed</p>
                        <p class="mb-3 text-sm text-gray-600">Jumlah putra dan putri paling sedikit di antara anggota inti satu regu. Jumlah keduanya tidak boleh lebih dari jumlah inti.</p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="jumlah_putra" class="<?= $label ?>">Putra minimal</label>
                                <div class="flex">
                                    <input type="text" inputmode="numeric" <?= $kotak('jumlah_putra', '', 'rounded-s-lg') ?> id="jumlah_putra" name="jumlah_putra"
                                        value="<?= esc($isian['jumlah_putra'], 'attr') ?>"<?= $tetap('jumlah_putra') ?><?= $jelas('jumlah_putra') !== '' ? ' aria-describedby="' . $jelas('jumlah_putra') . '"' : '' ?>>
                                    <?= $satuan('orang') ?>
                                </div>
                                <?= $pesan('jumlah_putra') ?>
                            </div>
                            <div>
                                <label for="jumlah_putri" class="<?= $label ?>">Putri minimal</label>
                                <div class="flex">
                                    <input type="text" inputmode="numeric" <?= $kotak('jumlah_putri', '', 'rounded-s-lg') ?> id="jumlah_putri" name="jumlah_putri"
                                        value="<?= esc($isian['jumlah_putri'], 'attr') ?>"<?= $tetap('jumlah_putri') ?><?= $jelas('jumlah_putri') !== '' ? ' aria-describedby="' . $jelas('jumlah_putri') . '"' : '' ?>>
                                    <?= $satuan('orang') ?>
                                </div>
                                <?= $pesan('jumlah_putri') ?>
                            </div>
                        </div>
                    </div>
                </fieldset>

                <?php // Status nomor dan batas peserta (F11-03, K172 butir 4). ?>
                <fieldset class="<?= $bagian ?>" id="bagian-pelaksanaan">
                    <legend class="<?= $judulBagian ?>">Pelaksanaan lomba</legend>
                    <div class="grid gap-4 sm:grid-cols-2 sm:items-start">
                        <div>
                            <label for="peserta_minimal" class="<?= $label ?>">Batas peserta minimal</label>
                            <div class="flex">
                                <input type="text" inputmode="numeric" <?= $kotak('peserta_minimal', '', 'rounded-s-lg') ?> id="peserta_minimal" name="peserta_minimal"
                                    value="<?= esc($isian['peserta_minimal'] ?? '', 'attr') ?>" aria-describedby="<?= $jelas('peserta_minimal', 'peserta_minimal-bantuan') ?>">
                                <?= $satuan($beregu ? 'regu' : 'atlet') ?>
                            </div>
                            <p id="peserta_minimal-bantuan" class="<?= $bantuan ?>">Bila peserta Lunas atau hadir kurang dari angka ini, halaman Hasil dan Heat memberi peringatan. Medali tidak dikurangi otomatis. Kosongkan bila tanpa batas.</p>
                            <?= $pesan('peserta_minimal') ?>
                        </div>
                        <div class="space-y-3">
                            <?= komponen('sakelar', [
                                'label'   => 'Tidak dilombakan',
                                'nama'    => 'tidak_dilombakan',
                                'centang' => ($isian['tidak_dilombakan'] ?? '0') === '1',
                                'bantuan' => 'Nomor ini keluar dari jadwal, heat, klasemen, dan videotron. Halaman hasil menulis alasannya.' . (($isian['jenis_hasil'] ?? '') === 'multi' ? ' Jangan nyalakan untuk Trilomba gabungan dari nomor komponen: totalnya tidak tampil dan juaranya tidak dihitung di klasemen.' : ''),
                            ]) ?>
                            <?php // Nomor gabungan Trilomba bertanda Tidak dilombakan (F17-07). ?>
                            <?php if (($komponenGabungan ?? []) !== [] && ($isian['tidak_dilombakan'] ?? '0') === '1') : ?>
                                <?= komponen('peringatan', ['jenis' => 'peringatan', 'judul' => 'Ini nomor gabungan', 'isi' => esc('Hasil ' . implode(', ', $komponenGabungan) . ' digabung ke nomor ini. Selama Tidak dilombakan menyala, total poinnya tidak tampil di halaman Hasil dan juaranya tidak dihitung di klasemen. Matikan Tidak dilombakan lalu simpan.')]) ?>
                            <?php endif ?>
                            <div>
                                <label for="alasan_tidak_dilombakan" class="<?= $label ?>">Alasan</label>
                                <input type="text" <?= $kotak('alasan_tidak_dilombakan') ?> id="alasan_tidak_dilombakan" name="alasan_tidak_dilombakan" maxlength="<?= App\Libraries\Hasil\StatusNomor::ALASAN_MAKSIMAL ?>"
                                    value="<?= esc($isian['alasan_tidak_dilombakan'] ?? '', 'attr') ?>" aria-describedby="<?= $jelas('alasan_tidak_dilombakan', 'alasan_tidak_dilombakan-bantuan') ?>">
                                <p id="alasan_tidak_dilombakan-bantuan" class="<?= $bantuan ?>">Wajib bila tidak dilombakan. Contoh: Peserta kurang dari 3.</p>
                                <?= $pesan('alasan_tidak_dilombakan') ?>
                            </div>
                        </div>
                        <?php // Spesifikasi alat untuk rekor kejuaraan (F11-06, CR 25.2). ?>
                        <div>
                            <label for="berat_alat" class="<?= $label ?>">Spesifikasi alat</label>
                            <input type="text" <?= $kotak('berat_alat') ?> id="berat_alat" name="berat_alat" maxlength="<?= App\Models\NomorLombaModel::ALAT_MAKSIMAL ?>" placeholder="Contoh: Peluru 3 kg"
                                value="<?= esc($isian['berat_alat'] ?? '', 'attr') ?>" aria-describedby="<?= $jelas('berat_alat', 'berat_alat-bantuan') ?>">
                            <p id="berat_alat-bantuan" class="<?= $bantuan ?>">Boleh kosong. Rekor kejuaraan dicatat per spesifikasi alat: rekor dengan alat berbeda tidak saling memecahkan.</p>
                            <?= $pesan('berat_alat') ?>
                        </div>
                    </div>
                </fieldset>

                <div class="grid gap-4 sm:grid-cols-2 sm:items-start">
                    <div>
                        <label for="urutan" class="<?= $label ?>">Urutan</label>
                        <input type="text" inputmode="numeric" <?= $kotak('urutan') ?> id="urutan" name="urutan"
                            value="<?= esc($isian['urutan'], 'attr') ?>" aria-describedby="<?= $jelas('urutan', 'urutan-bantuan') ?>">
                        <p id="urutan-bantuan" class="<?= $bantuan ?>">Angka kecil tampil lebih dulu. Kosongkan untuk menaruhnya paling akhir di kelompok umurnya.</p>
                        <?= $pesan('urutan') ?>
                    </div>
                    <div class="sm:pt-6">
                        <?= komponen('sakelar', ['label' => 'Aktif: muncul di pendaftaran', 'nama' => 'aktif', 'centang' => $isian['aktif'] === '1']) ?>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <?= komponen('tombol', ['label' => 'Simpan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
                    <?= komponen('tombol', ['label' => 'Batal', 'href' => $kembali, 'varian' => 'kedua', 'ikon' => 'x']) ?>
                </div>
            </form>
        </section>

        <?php if (! $baru && ! $dipakai) : ?>
            <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-red-200 bg-white p-4 shadow-lembut sm:p-5" id="bagian-hapus" aria-labelledby="judul-bagian-hapus">
                <div>
                    <h2 id="judul-bagian-hapus" class="text-base font-bold text-gray-900">Hapus nomor ini</h2>
                    <p class="mt-0.5 text-sm text-gray-600">Bisa dihapus karena belum dipakai atlet atau tim.</p>
                </div>
                <form method="post" action="<?= site_url($alamat . '/' . (int) $nomor['id'] . '/hapus') ?>"
                    data-konfirmasi="Nomor <?= esc(NomorLombaModel::namaLengkap($nomor) . ' di ' . ($kelompokUmur[(int) $nomor['kelompok_umur_id']]['nama'] ?? ''), 'attr') ?> akan dihapus dan tidak bisa dikembalikan."
                    data-konfirmasi-tombol="Hapus nomor">
                    <?= csrf_field() ?>
                    <?= komponen('tombol', ['label' => 'Hapus', 'tipe' => 'submit', 'varian' => 'bahaya', 'ikon' => 'trash-2']) ?>
                </form>
            </section>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/admin-nomor-lomba-formulir.js') ?>"></script>
<?= $this->endSection() ?>
