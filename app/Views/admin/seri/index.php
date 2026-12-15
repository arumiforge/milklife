<?php
/**
 * Seri dan lintasan di panel admin (F9-08; ringkas F13-07, K224 butir 3),
 * tata letak Tailwind `admin_tw`. Data dari `Admin\SeriController::index()`.
 *
 * - Ringkasan keadaan semua babak dan langkah berikutnya, sakelar tampil
 *   untuk umum, dan unduhan daftar seri per hari (tombol berlabel PDF/Excel).
 * - Satu tabel semua babak urut jadwal (`data-tabel-klien`, `tabel-admin.js`):
 *   kolom No (nomor urut otomatis, ditulis ulang setelah saring dan urut,
 *   F13-12), saringan Kelompok umur, Hari, dan Status, kotak cari, urut per
 *   kolom, dan tombol langkah berikutnya per babak (`SeriLintasan::keadaan()`).
 *   Saringan (`?ku=`, `?hari=`, `?keadaan=`), cari, dan halaman diingat di
 *   alamat (`data-ingat-alamat`, F15-34, K304 butir 2), jadi kembali dari
 *   satu babak tidak mengulang dari halaman 1.
 * - Nomor tanpa babak dan nomor yang tidak dilombakan dikelompokkan sekali
 *   per kelompok umur di bagian yang bisa dibuka-tutup.
 * - Cara start (F15-09, K272) tertulis di bawah nama nomor; nomor tanpa cara
 *   start hanya bertanda lencana Status "Cara start belum diatur"
 *   (`data-tanpa-cara-start`) dan langkahnya Atur cara start ke Pengaturan >
 *   Nomor lomba. Satu keadaan per baris (K305 butir 6, F15-38): jumlahnya
 *   diringkas sekali di kotak `#ringkas-cara-start` di atas tabel dengan satu
 *   tombol Atur sekarang. Rincian babak menyebut heat, kelompok, atau satu
 *   daftar, dan babak berperingkat gabungan diberi tanda.
 * - Babak Trilomba gabungan (F18-19, K397, `ikut_komponen`) berstatus
 *   "Hasil dari komponen" dengan langkah Isi hasil, tidak dihitung di
 *   Belum dibagi dan kalimat Langkah berikutnya; kolom Jadwal memakai hari
 *   dan jam komponen terakhirnya (K346), bukan "Belum terjadwal".
 * - Judul KU, nama nomor, KU, nama babak, dan sebutan heat atau kelompok
 *   memakai label web Pengaturan > Istilah (F15-22, K273).
 *
 * @var CodeIgniter\View\View $this
 * @var list<array{ku: string, nomor: array<string, mixed>, babak: array<string, mixed>, keadaan: array<string, string>, sebelum: array<string, mixed>|null}> $baris urut jadwal
 * @var array<string, list<array<string, mixed>>> $tanpaBabak KU => nomor dilombakan tanpa babak
 * @var array<string, list<array<string, mixed>>> $tidak      KU => nomor tidak dilombakan (F11-03)
 * @var bool               $adaNomor   sudah ada nomor lomba
 * @var array<int, string> $peringatan id nomor => peringatan batas peserta (F11-03)
 * @var array<int, int>    $tertinggal id babak pertama => atlet Lunas yang belum masuk heat (F17-03, K332)
 * @var bool               $tampil     sakelar `HalamanDepan.tampil_seri`
 * @var list<string>       $hari       'Y-m-d' yang punya babak sudah dibagi
 */

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Istilah;

// ikon-sprite: lock lock-open list-ordered circle-dashed circle-alert download triangle-alert chevron-down check
$namaHari   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulan      = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$hariPendek = static function (?string $tanggal) use ($namaHari, $bulan): array {
    $w = $tanggal === null ? false : DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);

    // [tampil, saringan]: saringan diawali tanggal supaya pilihan Hari urut.
    if ($w === false) {
        return ['Belum terjadwal', 'Belum terjadwal'];
    }

    $hari = $namaHari[(int) $w->format('w')];
    $tgl  = $w->format('j') . ' ' . $bulan[(int) $w->format('n')];

    return [$hari . ', ' . $tgl, $tgl . ' (' . $hari . ')'];
};

$jumlah = ['Belum dibagi' => 0, 'Belum dikunci' => 0, 'Dikunci' => 0, 'Menunggu babak sebelumnya' => 0, SeriLintasan::HASIL_KOMPONEN => 0];

foreach ($baris as $r) {
    $jumlah[$r['keadaan']['saring']]++;
}

// Nomor berbabak yang cara startnya belum diatur (F15-09, K272); babak Trilomba gabungan tidak dibagi (K397).
$tanpaCara = count(array_unique(array_map(static fn (array $r): int => $r['nomor']['id'], array_filter($baris, static fn (array $r): bool => $r['nomor']['cara_start'] === null && empty($r['babak']['ikut_komponen'])))));

$jumlahTanpa = array_sum(array_map('count', $tanpaBabak));
$jumlahTidak = array_sum(array_map('count', $tidak));

if ($baris === []) {
    $langkah = 'Tambahkan babak tiap nomor di Hasil lomba, lalu bagi heat-nya di sini.';
} elseif ($tanpaCara > 0) {
    $langkah = 'Atur dulu cara start ' . $tanpaCara . ' nomor di Pengaturan > Nomor lomba (Heat dan lintasan, Start bersama, atau Lapangan). Nomor tanpa cara start tidak bisa dibagi.';
} elseif ($jumlah['Belum dibagi'] > 0) {
    $langkah = 'Bagi heat ' . angka($jumlah['Belum dibagi']) . ' babak yang belum dibagi. Pilih Status "Belum dibagi" di tabel, lalu tekan Bagi heat.';
} elseif ($jumlah['Belum dikunci'] > 0) {
    $langkah = 'Periksa dan kunci ' . angka($jumlah['Belum dikunci']) . ' babak yang sudah dibagi. Pilih Status "Belum dikunci" di tabel.';
} elseif (! $tampil) {
    $langkah = 'Semua babak yang berpeserta sudah dikunci. Nyalakan Tampil untuk umum bila daftar heat siap dilihat umum.';
} else {
    $langkah = 'Semua babak yang berpeserta sudah dikunci dan tampil untuk umum. Setelah hasil babak diisi, buka babaknya, lalu pilih Susun babak berikut.';
}

$kelasTh = 'border-b border-gray-200 bg-gray-50 px-3 py-2.5 text-xs font-bold uppercase tracking-wide whitespace-nowrap text-gray-600';
$kelasTd = 'px-3 py-2 align-top';
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('judul') ?>Heat dan lintasan<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="text-sm text-gray-700">
        Bagi peserta tiap babak ke heat dan lintasan, periksa, lalu kunci. Babak ditambah di
        <a href="<?= site_url('admin/hasil') ?>" class="font-semibold text-primary-700 underline">Hasil lomba</a>.
    </p>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="space-y-4">
            <section class="rounded-xl border border-gray-200 bg-white p-4 sm:p-5" aria-labelledby="judul-ringkas-seri" data-ringkas-seri>
                <h2 id="judul-ringkas-seri" class="text-lg font-bold text-gray-900">Langkah berikutnya</h2>
                <p class="mt-1 text-sm font-medium text-gray-800" data-langkah-seri data-tanpa-ringkas><?= esc($langkah) ?></p>
                <dl class="mt-3 grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                    <?php foreach (['Belum dibagi' => 'Belum dibagi', 'Belum dikunci' => 'Belum dikunci', 'Dikunci' => 'Dikunci', 'Menunggu babak sebelumnya' => 'Menunggu'] as $status => $label) : ?>
                        <div class="rounded-lg border border-gray-200 px-3 py-2" data-jumlah-status="<?= esc($status, 'attr') ?>">
                            <dt class="text-xs font-semibold text-gray-600"><?= esc($label) ?></dt>
                            <dd class="text-xl font-bold text-gray-900 tabular-nums"><?= angka($jumlah[$status]) ?></dd>
                        </div>
                    <?php endforeach ?>
                </dl>
                <?php if ($jumlah['Menunggu babak sebelumnya'] > 0) : ?>
                    <p class="mt-2 text-xs text-gray-600">Menunggu: pesertanya diisi lewat Susun babak berikut dari babak sebelumnya.</p>
                <?php endif ?>
                <?php if ($jumlah[SeriLintasan::HASIL_KOMPONEN] > 0) : ?>
                    <p class="mt-2 text-xs text-gray-600" data-jumlah-hasil-komponen="<?= $jumlah[SeriLintasan::HASIL_KOMPONEN] ?>"><?= angka($jumlah[SeriLintasan::HASIL_KOMPONEN]) ?> babak Trilomba gabungan tidak perlu dibagi heat. Hasilnya diambil dari nomor komponen lewat Gabungkan hasil di Isi hasil.</p>
                <?php endif ?>
            </section>

            <section id="sakelar-seri" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-sakelar-seri">
                <h2 id="judul-sakelar-seri" class="text-lg font-bold text-gray-900">Tampil untuk umum</h2>
                <p class="mt-1 text-sm text-gray-600">
                    <?= $tampil ? 'Daftar heat yang dikunci dan bagan alur babak tampil lewat tautan Daftar heat di halaman Jadwal.' : 'Masih tersembunyi. Nyalakan setelah daftar heat dikunci.' ?>
                    Hanya babak yang dikunci yang tampil.
                </p>
                <form action="<?= site_url('admin/seri/tampil') ?>" method="post" class="mt-3 flex flex-wrap items-center gap-3">
                    <?= csrf_field() ?>
                    <?= komponen('sakelar', ['label' => 'Tampilkan daftar heat dan bagan', 'nama' => 'tampil_seri', 'centang' => $tampil]) ?>
                    <?= komponen('tombol', ['label' => 'Simpan sakelar', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'check']) ?>
                </form>
            </section>
        </div>

        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-unduh-hari">
            <h2 id="judul-unduh-hari" class="text-lg font-bold text-gray-900">Unduh daftar heat per hari</h2>
            <?php if ($hari === []) : ?>
                <p class="mt-1 text-sm text-gray-600">Belum ada babak terjadwal yang sudah dibagi. Atur tanggalnya di Jadwal pertandingan, lalu bagi heat-nya.</p>
            <?php else : ?>
                <p class="mt-1 text-sm text-gray-600">Semua babak yang sudah dibagi di hari itu, urut jam. Untuk pertemuan teknik dan juri.</p>
                <ul class="mt-2 divide-y divide-gray-100" data-unduh-hari-seri>
                    <?php foreach ($hari as $h) : ?>
                        <?php $nama = JadwalPertandingan::namaHari($h); ?>
                        <li class="flex flex-wrap items-center gap-2 py-2">
                            <span class="min-w-0 flex-1 basis-40 font-semibold text-gray-900"><?= esc($nama) ?></span>
                            <?= komponen('menu_unduh', ['ukuran' => 'kecil', 'namaAksesibel' => 'Unduh daftar heat ' . $nama, 'butir' => [
                                ['jenis' => 'pdf', 'href' => site_url('admin/seri/hari/' . $h . '/pdf')],
                                ['jenis' => 'excel', 'href' => site_url('admin/seri/hari/' . $h . '/excel')],
                            ]]) ?>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    </div>

    <?php if (! $adaNomor) : ?>
        <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'list-ordered', 'judul' => 'Belum ada nomor lomba', 'teks' => 'Tambahkan nomor lomba di Pengaturan, lalu babaknya di Hasil lomba.']) ?>
    <?php elseif ($baris === []) : ?>
        <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'list-ordered', 'judul' => 'Belum ada babak', 'teks' => 'Tambahkan babak tiap nomor di Hasil lomba.']) ?>
    <?php else : ?>
        <section aria-labelledby="judul-semua-babak" class="space-y-2">
            <h2 id="judul-semua-babak" class="text-lg font-bold text-gray-900">Semua babak (<?= count($baris) ?>)</h2>
            <?php if ($tanpaCara > 0) : ?>
                <?php // Satu kotak ringkas untuk banyak baris (K305 butir 6), bukan teks merah di tiap baris. ?>
                <?= komponen('peringatan', [
                    'isi'     => '<strong class="font-semibold text-gray-900">' . $tanpaCara . ' nomor belum punya cara start.</strong> <span class="text-gray-600">Atur di Pengaturan › Nomor lomba sebelum membagi heat.</span>',
                    'aksi'    => komponen('tombol', ['label' => 'Atur sekarang', 'href' => site_url('admin/pengaturan/nomor-lomba'), 'varian' => 'kedua', 'ukuran' => 'kecil']),
                    'atribut' => ['id' => 'ringkas-cara-start'],
                ]) ?>
            <?php endif ?>
            <?php if ($tertinggal !== []) : ?>
                <?= komponen('peringatan', [
                    'jenis'   => 'peringatan',
                    'isi'     => '<strong class="font-semibold text-gray-900">' . count($tertinggal) . ' babak punya atlet Lunas yang belum masuk heat (' . array_sum($tertinggal) . ' atlet).</strong> <span class="text-gray-700">Babaknya bertanda "belum masuk heat" di kolom Status. Buka babaknya untuk melihat nama dan menambahkannya.</span>',
                    'atribut' => ['id' => 'ringkas-tertinggal'],
                ]) ?>
            <?php endif ?>
            <?php if ($peringatan !== []) : ?>
                <?= komponen('peringatan', [
                    'jenis'   => 'peringatan',
                    'isi'     => '<strong class="font-semibold text-gray-900">' . count($peringatan) . ' nomor pesertanya kurang dari batas.</strong> <span class="text-gray-700">Nomornya bertanda ' . ikon('triangle-alert', 'inline size-4 align-[-0.15em] text-yellow-600') . ' di tabel. Heat tetap bisa dibagi.</span>',
                    'aksi'    => komponen('tombol', ['label' => 'Atur batas', 'href' => site_url('admin/pengaturan/nomor-lomba'), 'varian' => 'kedua', 'ukuran' => 'kecil']),
                    'atribut' => ['id' => 'ringkas-peserta-kurang'],
                ]) ?>
            <?php endif ?>
            <div class="relative overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-lembut">
                <table class="w-full text-left text-sm text-gray-700 max-sm:block" id="tabel-seri" data-tabel-klien data-ingat-alamat>
                    <caption class="sr-only">Semua babak urut jadwal dengan keadaan heat dan langkah berikutnya</caption>
                    <thead class="max-sm:hidden">
                        <tr>
                            <th scope="col" class="<?= $kelasTh ?> w-px text-end" data-bentuk="nomor">No</th>
                            <th scope="col" class="<?= $kelasTh ?> w-px" data-saring-kolom="Kelompok umur" data-kunci-alamat="ku"><?= esc(Istilah::web('ku')) ?></th>
                            <th scope="col" class="<?= $kelasTh ?>">Nomor lomba</th>
                            <th scope="col" class="<?= $kelasTh ?>" data-jenis-urut="angka">Babak</th>
                            <th scope="col" class="<?= $kelasTh ?> w-px" data-saring-kolom="Hari" data-kunci-alamat="hari" data-jenis-urut="teks">Jadwal</th>
                            <th scope="col" class="<?= $kelasTh ?> w-px" data-saring-kolom="Status" data-kunci-alamat="keadaan">Status</th>
                            <th scope="col" class="<?= $kelasTh ?> w-px" data-tanpa-urut>Langkah</th>
                        </tr>
                    </thead>
                    <tbody class="max-sm:block">
                        <?php foreach ($baris as $urut => $r) : ?>
                            <?php
                            $n = $r['nomor'];
                            $b = $r['babak'];
                            $k = $r['keadaan'];
                            $ikutKomponen = ! empty($b['ikut_komponen']);
                            [$tampilHari, $saringHari] = $ikutKomponen && $b['tanggal'] === null ? ['Ikut jadwal komponen', 'Ikut jadwal komponen'] : $hariPendek($b['tanggal']);
                            // Babak Trilomba gabungan tidak dibagi heat: tautan ke Isi hasil (K397).
                            $alamatBabak = $ikutKomponen ? site_url('admin/hasil/babak/' . $b['id']) : site_url('admin/seri/babak/' . $b['id']);
                            $cara  = $n['cara_start'];
                            $kolom = CaraStart::kolom($cara, (int) $b['jumlah_seri'], (string) $n['jenis_hasil']);
                            $rinci = array_filter([
                                $b['nomor_acara'] === null ? '' : 'Kode ' . $b['nomor_acara'],
                                $b['peserta'] . ($n['jenis'] === 'beregu' ? ' regu' : ' peserta'),
                                $b['jumlah_seri'] === null ? '' : ($kolom['seri'] === null ? 'satu daftar' : $b['jumlah_seri'] . ' ' . mb_strtolower(CaraStart::label($kolom['seri']))),
                            ]);
                            $gabungan = CaraStart::peringkatGabungan($cara, $b['final'], (int) $b['jumlah_seri']);
                            ?>
                            <tr class="border-b border-gray-100 last:border-b-0 hover:bg-gray-50 max-sm:grid max-sm:grid-cols-[auto_auto_minmax(0,1fr)_auto] max-sm:items-start max-sm:gap-x-2 max-sm:px-1 max-sm:py-2 max-sm:[grid-template-areas:'no_ku_nomor_nomor'_'no_ku_status_langkah'_'no_ku_babak_langkah'_'no_ku_jadwal_langkah']" data-nomor-seri="<?= $n['id'] ?>" data-babak-seri="<?= $b['id'] ?>">
                                <td class="<?= $kelasTd ?> text-end text-gray-500 tabular-nums max-sm:min-w-6 max-sm:px-0 max-sm:[grid-area:no]" data-nomor-urut><?= $urut + 1 ?></td>
                                <td class="<?= $kelasTd ?> font-semibold whitespace-nowrap text-gray-900 max-sm:[grid-area:ku]"><?= esc(Istilah::kelompokUmur($r['ku'])) ?></td>
                                <td class="<?= $kelasTd ?> max-sm:[grid-area:nomor]" data-tanpa-ringkas>
                                    <a href="<?= site_url('admin/seri/nomor/' . $n['id']) ?>" class="font-semibold break-words text-primary-800 underline"><?= esc(Istilah::nomor($n)['nama']) ?></a><?php if (isset($peringatan[$n['id']])) : ?><span class="ms-1.5 inline-flex align-[-0.15em] text-yellow-600" title="Peserta kurang dari batas" data-peserta-kurang><?= ikon('triangle-alert', 'size-4') ?><span class="sr-only">Peserta kurang dari batas</span></span><?php endif ?>
                                    <?php if ($cara !== null) : ?>
                                        <span class="block text-xs text-gray-600" data-cara-start="<?= esc($cara, 'attr') ?>"><?= esc(CaraStart::LABEL[$cara]) ?></span>
                                    <?php endif ?>
                                </td>
                                <td class="<?= $kelasTd ?> max-sm:[grid-area:babak] max-sm:py-0.5" data-tanpa-ringkas data-order="<?= $b['nomor_acara'] ?? 99999 ?>">
                                    <a href="<?= $alamatBabak ?>" class="font-semibold break-words text-primary-800 underline"><?= esc(Istilah::babak($b['nama'])) ?></a>
                                    <span class="block text-xs text-gray-600 sm:whitespace-nowrap"><?= esc(implode(' · ', $rinci)) ?></span>
                                    <?php if ($gabungan) : ?>
                                        <span class="block text-xs text-gray-600" data-peringkat-gabungan>Peringkat gabungan semua <?= esc(mb_strtolower(CaraStart::label((string) $kolom['seri']))) ?></span>
                                    <?php endif ?>
                                </td>
                                <td class="<?= $kelasTd ?> whitespace-nowrap max-sm:[grid-area:jadwal] max-sm:py-0.5" data-tanpa-ringkas data-order="<?= esc(($b['tanggal'] ?? '9999-12-31') . ' ' . ($b['jam'] ?? '99:99'), 'attr') ?>" data-saring="<?= esc($saringHari, 'attr') ?>">
                                    <?= esc($tampilHari) ?><?php if ($b['jam'] !== null) : ?><span class="block text-xs text-gray-600 max-sm:ms-1 max-sm:inline"><?= esc(jam_id($b['jam'])) ?></span><?php endif ?>
                                    <?php if ($ikutKomponen && $b['tanggal'] !== null) : ?><span class="block text-xs text-gray-600 max-sm:ms-1 max-sm:inline" data-ikut-komponen>ikut komponen terakhir</span><?php endif ?>
                                </td>
                                <td class="<?= $kelasTd ?> max-sm:[grid-area:status] max-sm:py-0.5" data-tanpa-ringkas data-saring="<?= esc($k['saring'], 'attr') ?>" data-order="<?= esc($k['saring'], 'attr') ?>">
                                    <?= komponen('lencana', ['label' => $k['label'], 'warna' => $k['warna'], 'atribut' => ['data-tanpa-cara-start' => $cara === null && ! $ikutKomponen]]) ?>
                                    <?php if (isset($tertinggal[$b['id']])) : ?>
                                        <a href="<?= site_url('admin/seri/babak/' . $b['id']) ?>#tertinggal" class="mt-0.5 flex items-center gap-1 text-xs font-semibold text-yellow-800 underline" data-tertinggal-baris="<?= $tertinggal[$b['id']] ?>"><?= ikon('triangle-alert', 'size-3.5 shrink-0') ?><?= $tertinggal[$b['id']] ?> belum masuk heat</a>
                                    <?php endif ?>
                                    <?php if ($k['saring'] === 'Menunggu babak sebelumnya' && $r['sebelum'] !== null) : ?>
                                        <span class="mt-0.5 block text-xs text-gray-600">dari <?= esc(Istilah::babak($r['sebelum']['nama'])) ?></span>
                                    <?php endif ?>
                                </td>
                                <td class="<?= $kelasTd ?> max-sm:self-center max-sm:px-1 max-sm:[grid-area:langkah]">
                                    <?= komponen('tombol', [
                                        'label'   => $k['langkah'],
                                        'href'    => $cara === null && $k['langkah'] === 'Atur cara start' ? site_url('admin/pengaturan/nomor-lomba/' . $n['id'] . '/ubah') . '#bagian-cara-start' : $alamatBabak,
                                        'varian'  => $k['langkah'] === 'Lihat' ? 'hantu' : 'kedua',
                                        'ukuran'  => 'ringkas',
                                        'kelas'   => 'max-sm:max-w-28 max-sm:whitespace-normal',
                                        'atribut' => ['aria-label' => $k['langkah'] . ' ' . $b['nama'] . ' ' . $n['nama'] . ' ' . $r['ku'], 'data-langkah-babak' => $b['id']],
                                    ]) ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif ?>

    <?php foreach ([
        ['data' => $tanpaBabak, 'jumlah' => $jumlahTanpa, 'judul' => 'Nomor tanpa babak', 'teks' => 'Belum punya babak, jadi belum bisa dibagi ke heat. Tekan nama nomor untuk menambah babak di Hasil lomba.', 'alamat' => 'admin/hasil/nomor/', 'id' => 'tanpa-babak'],
        ['data' => $tidak, 'jumlah' => $jumlahTidak, 'judul' => 'Tidak dilombakan', 'teks' => 'Nomor ini tidak masuk daftar heat. Statusnya diubah di Pengaturan > Nomor lomba.', 'alamat' => 'admin/seri/nomor/', 'id' => 'tidak-dilombakan'],
    ] as $kelompok) : ?>
        <?php if ($kelompok['jumlah'] === 0) {
            continue;
        } ?>
        <details id="<?= $kelompok['id'] ?>" class="group rounded-2xl border border-gray-200 bg-white shadow-lembut" data-kelompok-nomor="<?= $kelompok['id'] ?>">
            <summary class="lipat flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 sm:px-5">
                <span class="font-bold text-gray-900"><?= esc($kelompok['judul']) ?> (<?= $kelompok['jumlah'] ?>)</span>
                <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-600 transition-transform group-open:rotate-180') ?>
            </summary>
            <div class="space-y-2 border-t border-gray-200 px-4 py-3 sm:px-5">
                <p class="text-sm text-gray-600"><?= esc($kelompok['teks']) ?></p>
                <dl class="divide-y divide-gray-100">
                    <?php foreach ($kelompok['data'] as $namaKu => $daftar) : ?>
                        <div class="grid gap-x-4 py-1 sm:grid-cols-[5rem_1fr]">
                            <dt class="pt-3 text-sm font-bold text-gray-900"><?= esc(Istilah::kelompokUmur((string) $namaKu)) ?></dt>
                            <dd>
                                <ul class="flex flex-wrap gap-x-4">
                                    <?php foreach ($daftar as $n) : ?>
                                        <li class="inline-flex min-h-11 flex-wrap items-center gap-x-1.5 text-sm" data-nomor-seri="<?= $n['id'] ?>">
                                            <a href="<?= site_url($kelompok['alamat'] . $n['id']) ?>" class="font-semibold text-primary-800 underline"><?= esc(Istilah::nomor($n)['nama']) ?></a>
                                            <?php if (! $n['dilombakan']) : ?>
                                                <span class="text-xs text-gray-600" data-tidak-dilombakan><?= esc($n['keterangan']) ?></span>
                                            <?php elseif (isset($peringatan[$n['id']])) : ?>
                                                <span class="inline-flex items-center gap-1 text-xs font-medium text-yellow-800" data-peserta-kurang><?= ikon('triangle-alert', 'size-3.5 shrink-0') ?>Peserta kurang</span>
                                            <?php endif ?>
                                        </li>
                                    <?php endforeach ?>
                                </ul>
                            </dd>
                        </div>
                    <?php endforeach ?>
                </dl>
            </div>
        </details>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
