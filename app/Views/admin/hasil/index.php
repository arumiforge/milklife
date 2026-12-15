<?php
/**
 * Daftar nomor lomba untuk hasil lomba (F8-04, K124), tata letak Tailwind
 * `admin_tw`. Data dari `HasilController::index()`.
 *
 * @var CodeIgniter\View\View $this
 * @var list<array{id: int, nama: string, nomor: list<array<string, mixed>>}> $kelompokUmur `HasilLomba::daftarNomor()`
 * @var array<int, string> $peringatan id nomor => peringatan batas peserta (F11-03)
 * @var list<string>       $hari       'Y-m-d' yang punya babak (tombol Buku Hasil per hari, F15-15)
 * @var bool               $adaTerbit  ada nomor yang hasilnya terbit
 * @var bool               $adaNomor   ada nomor lomba sebelum disaring
 * @var array{hari: string, sesi: string, keadaan: string, cari: string} $saringan `HasilController::saringanNomor()` (F15-34)
 * @var list<array{id: int, tanggal: string, keterangan: string, jam: string, nomor: int}> $sesi `SesiLomba::semua()` (F17-19)
 * @var array{semua: int, belum: int, diisi: int, terbit: int, peringkat: int} $jumlah jumlah nomor per keadaan setelah saringan hari dan cari
 *
 * Saringan (F15-34, K304 butir 3): formulir GET hari dan cari (kueri tetap di
 * alamat, jadi tetap sama setelah kembali dari satu nomor), dan tombol keadaan
 * berjumlah (Semua, Belum diisi, Diisi belum terbit, Terbit) yang membawa
 * saringan hari dan cari.
 *
 * Belum diperingkat (F17-30, K355): tombol keadaan tambahan dan lencana
 * oranye per nomor yang punya babak berprestasi tanpa peringkat.
 *
 * Saringan Sesi (F17-19, K344): sesi lomba Jadwal pertandingan (misalnya
 * Sesi 1 Pagi, Sesi 2 Sore); bila hari dipilih, hanya sesi hari itu. Tampil
 * bila ada sesi.
 */

use App\Controllers\Admin\HasilController;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\SesiLomba;

// ikon-sprite: trophy chevron-right triangle-alert settings book-open download search filter-x
$adaNomor ??= $kelompokUmur !== [];
$saringan ??= ['hari' => '', 'sesi' => '', 'keadaan' => '', 'cari' => ''];
$saringan += ['sesi' => ''];
$sesi     ??= [];
$tersaring = $saringan['hari'] !== '' || $saringan['sesi'] !== '' || $saringan['keadaan'] !== '' || $saringan['cari'] !== '';
// Pilihan Sesi: sesi hari terpilih, atau semua sesi dengan nama harinya.
$pilihSesi = array_values(array_filter($sesi, static fn (array $s): bool => $saringan['hari'] === '' || $s['tanggal'] === $saringan['hari']));
// Alamat saringan dengan keadaan tertentu; hari, sesi, dan cari tetap.
$alamatKeadaan = static function (string $keadaan) use ($saringan): string {
    $kueri = array_filter(['hari' => $saringan['hari'], 'sesi' => $saringan['sesi'], 'keadaan' => $keadaan, 'cari' => $saringan['cari']], static fn (string $v): bool => $v !== '');

    return site_url('admin/hasil') . ($kueri === [] ? '' : '?' . http_build_query($kueri, '', '&', PHP_QUERY_RFC3986)) . '#saring-hasil';
};
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Hasil lomba<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <div class="flex items-center gap-4">
        <p class="flex-1 text-sm text-gray-700">
            Pilih nomor lomba untuk menambah babak, memeriksa hasil, dan menerbitkannya. Juara I–III diambil dari babak Final.
            Hasil baru tampil untuk umum setelah Anda menekan <strong>Terbitkan</strong> di halaman nomornya.
        </p>
        <?= gambar_opsional('admin/hasil-lomba.webp', ['class' => 'hidden h-20 w-auto shrink-0 sm:block', 'data-gambar-admin' => 'hasil-lomba']) ?>
    </div>

    <?php if ($hari !== []) : ?>
        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:px-5" data-unduh-buku-hasil aria-labelledby="judul-buku-hasil">
            <h2 class="text-lg font-bold text-gray-900" id="judul-buku-hasil">Buku Hasil dan Buku Acara</h2>
            <p class="mt-1 text-sm text-gray-600">
                Buku Hasil berisi hasil semua nomor yang sudah terbit, urut per nomor, dengan daftar isi dan perolehan medali per KU di akhir. Babak yang belum terbit ditandai di daftar isi.
                <?= $adaTerbit ? '' : '<strong>Belum ada hasil yang terbit.</strong>' ?>
                Sampul, logo, kaki halaman, dan penanda tangan diatur di <a href="<?= site_url('admin/pengaturan/buku') ?>" class="font-semibold text-primary-700 underline">Pengaturan Buku</a>.
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                <?php
                // Buku Hasil semua hari dan per hari dalam satu menu Unduh (K305 butir 5).
                $butirBuku = [['jenis' => 'pdf', 'href' => site_url('admin/hasil/buku/pdf'), 'teks' => 'Semua hari']];

                foreach ($hari as $h) {
                    $butirBuku[] = ['jenis' => 'pdf', 'href' => site_url('admin/hasil/buku/pdf?hari=' . $h), 'teks' => JadwalPertandingan::namaHari($h)];
                }
                ?>
                <?php // Isi PDF: dengan percobaan atau hanya hasil terbaik (F17-31, K357); pilihan tampilan (F17-35, K361). ?>
                <div class="w-full space-y-3" id="unduh-buku-hasil">
                    <?= view('hasil/_pilih_tampilan_unduh', ['sasaran' => 'unduh-buku-hasil', 'id' => 'tampilan-buku'], ['saveData' => false]) ?>
                    <div class="flex flex-wrap items-center gap-2">
                        <?= view('hasil/_pilih_isi_unduh', ['sasaran' => 'unduh-buku-hasil', 'id' => 'isi-unduh-buku'], ['saveData' => false]) ?>
                        <?= komponen('menu_unduh', ['butir' => $butirBuku, 'label' => 'Unduh Buku Hasil', 'ikon' => 'book-open', 'ukuran' => 'kecil']) ?>
                    </div>
                </div>
                <?= komponen('tombol_pdf', ['href' => site_url('admin/buku-acara/pdf'), 'tombol' => ['label' => 'Unduh Buku Acara', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'book-open', 'atribut' => ['aria-label' => 'Unduh Buku Acara semua hari']]]) ?>
            </div>
        </section>
    <?php endif ?>

    <?php if ($adaNomor) : ?>
        <section id="saring-hasil" class="scroll-mt-20 space-y-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:px-5" aria-label="Saring nomor lomba" data-saring-hasil>
            <?php // Saringan langsung berlaku saat pilihan diganti (K398 butir 6, `saring-langsung.js`); tombol Saring tetap untuk tanpa skrip. ?>
            <form method="get" action="<?= site_url('admin/hasil') ?>#saring-hasil" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end" role="search" aria-label="Saring nomor lomba" data-saring-langsung>
                <?php if ($saringan['keadaan'] !== '') : ?>
                    <input type="hidden" name="keadaan" value="<?= esc($saringan['keadaan'], 'attr') ?>">
                <?php endif ?>
                <div class="<?= $sesi === [] ? 'lg:col-span-4' : 'lg:col-span-2' ?>">
                    <label for="saring-hasil-hari" class="<?= kelas_label() ?>">Hari</label>
                    <select id="saring-hasil-hari" name="hari" class="<?= kelas_isian() ?>">
                        <option value="">Semua hari</option>
                        <?php foreach ($hari as $h) : ?>
                            <option value="<?= esc($h, 'attr') ?>"<?= $saringan['hari'] === $h ? ' selected' : '' ?>><?= esc(JadwalPertandingan::namaHari($h)) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <?php if ($sesi !== []) : ?>
                    <div class="lg:col-span-2">
                        <label for="saring-hasil-sesi" class="<?= kelas_label() ?>">Sesi</label>
                        <select id="saring-hasil-sesi" name="sesi" class="<?= kelas_isian() ?>" data-saring-sesi>
                            <option value="">Semua sesi</option>
                            <?php foreach ($pilihSesi as $s) : ?>
                                <?php $kunciSesi = 'sesi-' . $s['nomor']; ?>
                                <option value="<?= esc($kunciSesi, 'attr') ?>"<?= $saringan['sesi'] === $kunciSesi ? ' selected' : '' ?>><?= esc(($s['keterangan'] !== '' ? $s['keterangan'] : SesiLomba::nama($s)) . ($saringan['hari'] === '' ? ' · ' . JadwalPertandingan::namaHari($s['tanggal']) : ' · mulai ' . SesiLomba::tulisJam($s['jam']))) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                <?php endif ?>
                <div class="lg:col-span-5">
                    <label for="saring-hasil-cari" class="<?= kelas_label() ?>">Cari nomor atau kode</label>
                    <input type="search" id="saring-hasil-cari" name="cari" value="<?= esc($saringan['cari'], 'attr') ?>" maxlength="60" placeholder="Misalnya lari 60, KU 10, atau 112" class="<?= kelas_isian() ?>">
                </div>
                <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-3">
                    <?= komponen('tombol', ['label' => 'Saring', 'tipe' => 'submit', 'ikon' => 'search', 'varian' => 'kedua']) ?>
                    <?php if ($tersaring) : ?>
                        <?= komponen('tombol', ['label' => 'Hapus saringan', 'href' => site_url('admin/hasil'), 'ikon' => 'filter-x', 'varian' => 'hantu']) ?>
                    <?php endif ?>
                </div>
            </form>
            <nav aria-label="Saring menurut keadaan hasil" data-keadaan-hasil>
                <ul class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                    <?php foreach (['' => 'Semua'] + HasilController::KEADAAN_NOMOR as $kunci => $label) : ?>
                        <?php $aktif = $saringan['keadaan'] === $kunci; ?>
                        <li>
                            <a href="<?= esc($alamatKeadaan($kunci), 'attr') ?>" class="flex min-h-11 w-full items-center justify-between gap-2 rounded-lg border px-3 py-2 text-sm font-semibold sm:w-auto <?= $aktif ? 'border-transparent bg-primary-700 text-white' : 'border-gray-200 bg-white text-gray-900 hover:bg-gray-50' ?> focus:outline-none focus:ring-4 focus:ring-primary-100"<?= $aktif ? ' aria-current="true"' : '' ?> data-keadaan="<?= esc($kunci === '' ? 'semua' : $kunci, 'attr') ?>">
                                <span><?= esc($label) ?></span>
                                <span class="rounded-full px-2 text-sm tabular-nums <?= $aktif ? 'bg-white/20' : 'bg-gray-100 text-gray-700' ?>" data-jumlah-keadaan><?= $jumlah[$kunci === '' ? 'semua' : $kunci] ?></span>
                            </a>
                        </li>
                    <?php endforeach ?>
                </ul>
            </nav>
        </section>
    <?php endif ?>

    <?php if ($adaNomor && $kelompokUmur === []) : ?>
        <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'search', 'judul' => 'Tidak ada nomor yang cocok', 'teks' => 'Ubah saringan di atas, atau tekan Hapus saringan untuk melihat semua nomor.']) ?>
    <?php endif ?>

    <?php if (! $adaNomor) : ?>
        <div id="hasil-kosong">
            <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'trophy', 'judul' => 'Belum ada nomor lomba', 'teks' => 'Hasil diisi per nomor lomba. Tambahkan nomor lombanya di Pengaturan > Nomor lomba.', 'aksi' => komponen('tombol', ['label' => 'Buka nomor lomba', 'href' => site_url('admin/pengaturan/nomor-lomba'), 'ikon' => 'settings'])]) ?>
        </div>
    <?php endif ?>

    <?php if ($peringatan !== []) : ?>
        <?php // Satu kotak ringkas untuk banyak baris (K305 butir 6, F15-38); tiap baris hanya bertanda ikon. ?>
        <?= komponen('peringatan', [
            'jenis'   => 'peringatan',
            'isi'     => '<strong class="font-semibold text-gray-900">' . count($peringatan) . ' nomor pesertanya kurang dari batas.</strong> <span class="text-gray-700">Nomornya bertanda ' . ikon('triangle-alert', 'inline size-4 align-[-0.15em] text-yellow-600') . ' di daftar. Hasil tetap bisa diisi dan diterbitkan.</span>',
            'aksi'    => komponen('tombol', ['label' => 'Atur batas', 'href' => site_url('admin/pengaturan/nomor-lomba'), 'varian' => 'kedua', 'ukuran' => 'kecil']),
            'atribut' => ['id' => 'ringkas-peserta-kurang'],
        ]) ?>
    <?php endif ?>

    <?php foreach ($kelompokUmur as $ku) : ?>
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-ku-<?= $ku['id'] ?>">
            <?php $terbit = count(array_filter($ku['nomor'], static fn (array $n): bool => $n['dilombakan'] && $n['terbit_pada'] !== null)); ?>
            <h2 class="border-b border-gray-100 px-4 py-3 text-lg font-bold text-gray-900 sm:px-5" id="judul-ku-<?= $ku['id'] ?>"><?= esc($ku['nama']) ?> <span class="text-sm font-semibold text-gray-600">· <?= count($ku['nomor']) ?> nomor, <?= $terbit ?> terbit</span></h2>
            <ul class="-mt-px grid lg:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($ku['nomor'] as $n) : ?>
                    <li class="border-t border-gray-100">
                        <a href="<?= site_url('admin/hasil/nomor/' . $n['id']) ?>" class="flex min-h-14 items-center gap-3 px-4 py-2.5 hover:bg-gray-50 focus:bg-gray-50 sm:px-5">
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold break-words text-primary-700"><?= esc($n['nama']) ?><?php if (isset($peringatan[$n['id']])) : ?><span class="ms-1.5 inline-flex align-[-0.15em] text-yellow-600" title="Peserta kurang dari batas" data-peserta-kurang><?= ikon('triangle-alert', 'size-4') ?><span class="sr-only">Peserta kurang dari batas</span></span><?php endif ?></span>
                                <span class="block text-sm text-gray-600">
                                    <?= esc(JenisHasil::LABEL[$n['jenis_hasil']] ?? $n['jenis_hasil']) ?><?= $n['jenis'] === 'beregu' ? ' · beregu' : '' ?>
                                    · <?= $n['babak'] ?> babak<?= $n['final'] ? ' · Final ' . $n['peserta'] . ' peserta' : '' ?>
                                </span>
                            </span>
                            <?php if (! empty($n['tanpa_peringkat'])) : ?>
                                <span data-lencana-tanpa-peringkat><?= komponen('lencana', ['label' => 'Belum diperingkat', 'warna' => 'oranye']) ?></span>
                            <?php endif ?>
                            <?php if (! $n['dilombakan']) : ?>
                                <?= komponen('lencana', ['label' => 'Tidak dilombakan', 'warna' => 'merah']) ?>
                            <?php elseif ($n['terbit_pada'] !== null) : ?>
                                <?= komponen('lencana', ['label' => 'Terbit', 'warna' => 'hijau']) ?>
                            <?php elseif ($n['final']) : ?>
                                <?= komponen('lencana', ['label' => 'Belum terbit', 'warna' => 'kuning']) ?>
                            <?php elseif ($n['babak'] === 0) : ?>
                                <?= komponen('lencana', ['label' => 'Belum ada babak', 'warna' => 'abu']) ?>
                            <?php endif ?>
                            <?= ikon('chevron-right', 'size-5 shrink-0 text-gray-400') ?>
                        </a>
                    </li>
                <?php endforeach ?>
            </ul>
        </section>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/pilih-babak-unduh.js') ?>"></script>
<script src="<?= aset('js/saring-langsung.js') ?>"></script>
<?= $this->endSection() ?>
