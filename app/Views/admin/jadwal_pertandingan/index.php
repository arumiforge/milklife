<?php
/**
 * Jadwal pertandingan di panel admin (F9-07), tata letak Tailwind `admin_tw`.
 * Data dari `Admin\JadwalPertandinganController::index()`.
 *
 * Ringkas sejak F13-04 (K218–K222):
 * - Kotak "Langkah berikutnya" di atas (`JadwalPertandingan::petunjuk()`):
 *   babak tanpa hari atau jam, hari tanpa sesi, jam tidak urut, kode
 *   kembar, UPP tanpa isi; tiap butir bertautan ke barisnya.
 * - Kartu Tampil untuk umum dan unduhan: sakelar, tombol PDF dan flyer JPG
 *   (F14-07, K242) per hari
 *   berlabel nama hari, Excel jadwal.
 * - Alat yang jarang dipakai (Excel panitia, Beri kode) dilipat
 *   dalam `<details>`.
 * - Sesi lomba (K219): tiap sesi satu baris formulir; nomor Sesi 1, 2, …
 *   diberi sendiri menurut hari lalu jam mulai. Tambah sesi di baris akhir.
 * - UPP, ISHOMA, komponen Trilomba (K220, K221): tombol tambah; isinya
 *   diubah di `butir.php`, jam dan harinya di tabel.
 * - Tab hari (F15-36, K304 butir 5): `komponen('tab')` di kepala tabel,
 *   satu tab per hari yang punya baris ditambah "Belum dijadwalkan"; alamat
 *   `?hari=<Y-m-d>` atau `?hari=belum`. Formulir dan tombol Simpan jadwal
 *   hanya berisi baris tab yang tampil, ditambah isian tersembunyi `hari`,
 *   `versi` (penjaga versi per hari, `JadwalPertandingan::versiHari()`),
 *   dan `dibuka` (jam halaman dibuka, untuk nama admin di pesan penolakan).
 * - Tabel jadwal: satu formulir untuk satu tab hari, per sesi,
 *   urut jam (`barisHari()` tanpa memecah babak Trilomba). Satu baris kisi
 *   per babak di layar lebar, kartu ringkas di ponsel (`_baris.php`). Hari
 *   berupa pilihan hari lomba bila tanggal acara diatur di Pengaturan >
 *   Acara; selain itu pilihan Tanggal, Bulan, Tahun (`pilih-tanggal.js`,
 *   K89). Jam 24 jam (`komponen('isian_jam')`, K217).
 * - "Isi berurutan" (`aset/js/admin-jadwal-pertandingan.js`): kotak centang
 *   per baris, per sesi, per hari, dan "Centang semua"; jumlah yang dicentang
 *   tampil di tombol; tombol nonaktif dengan alasan selama belum ada yang
 *   dicentang. Mengisi jam baris yang dicentang mulai jam tertentu dengan
 *   jeda tetap, tanpa menyimpan.
 *
 * @var CodeIgniter\View\View                     $this
 * @var list<array<string, mixed>>                $babak      `JadwalPertandingan::semua()`
 * @var list<array<string, mixed>>                $butir      `ButirJadwal::semua()`
 * @var list<array<string, mixed>>                $sesi       `SesiLomba::semua()`
 * @var array<string, list<array<string, mixed>>> $sesiHari   `SesiLomba::perHari()`
 * @var list<string>                              $hariLomba  hari lomba dari Pengaturan > Acara
 * @var array<string, mixed>                      $petunjuk   `JadwalPertandingan::petunjuk()`
 * @var list<string>                              $hari       'Y-m-d' yang punya babak atau butir
 * @var string|null                               $tab        tab hari yang tampil: 'Y-m-d' atau `JadwalPertandingan::HARI_BELUM`
 * @var string                                    $versi      sidik jadwal tab itu (F15-36)
 * @var string                                    $dibuka     'Y-m-d H:i:s' saat halaman dibuka
 * @var bool                                      $tampil     sakelar `HalamanDepan.tampil_jadwal`
 * @var DateTimeInterface                         $kini
 * @var array<int|string, array<string, string>>  $galat      id babak => kotak => pesan
 * @var array<int|string, array<string, string>>  $galatButir id butir => kotak => pesan
 * @var array<int|string, mixed>                  $isian      isian babak yang dikembalikan saat ada galat
 * @var array<int|string, mixed>                  $isianButir
 * @var string                                    $acaraAwal  kode awal isian Beri kode
 * @var array<string, array<string, string>>      $galatSesi  'baru' atau id sesi => kotak => pesan
 * @var array<string, array<string, string>>      $isianSesi
 * @var bool                                      $adaImpor   ada berkas Excel yang menunggu disimpan
 */

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\SesiLomba;

$kelasLabelKecil = 'mb-0.5 block text-xs font-semibold text-gray-700';
$kelasCentang    = 'invisible size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300';

// ikon-sprite: save check download trophy external-link list-ordered calendar-x upload file-spreadsheet award utensils plus trash-2 triangle-alert book-open printer
$terjadwal      = count(array_filter($babak, static fn (array $b): bool => $b['tanggal'] !== null));
$rentangTanggal = JadwalPertandingan::rentangIsian($kini);

// "Rabu, 9 Des" dari 'Y-m-d'.
$hariPendek = static function (string $tanggal): string {
    [$namaHari, $sisa] = explode(', ', JadwalPertandingan::namaHari($tanggal), 2) + [1 => ''];
    $bagian            = explode(' ', $sisa);

    return $namaHari . ', ' . ($bagian[0] ?? '') . ' ' . mb_substr($bagian[1] ?? '', 0, 3);
};

// Isian hari: pilihan hari lomba bila tanggal acara diatur; selain itu isian tanggal (pilih-tanggal.js).
$isianHari = static function (?string $nama, string $id, string $nilai, bool $salah, bool $bolehKosong = true) use ($hariLomba, $rentangTanggal, $hariPendek): string {
    $galat = $salah ? ' aria-invalid="true" aria-describedby="' . $id . '-galat"' : '';
    $name  = $nama === null ? '' : ' name="' . esc($nama, 'attr') . '"';

    if ($hariLomba === []) {
        return '<input type="date" id="' . $id . '"' . $name . ' class="' . kelas_isian($salah) . '" value="' . esc($nilai, 'attr') . '"' . $rentangTanggal . ' data-kotak="tanggal"' . $galat . '>';
    }

    $pilihan = $bolehKosong ? '<option value="">Belum dijadwalkan</option>' : ($nilai === '' ? '<option value="" selected>Pilih hari</option>' : '');

    if ($nilai !== '' && ! in_array($nilai, $hariLomba, true)) {
        $pilihan .= '<option value="' . esc($nilai, 'attr') . '" selected>' . esc($nilai) . ' (di luar hari lomba)</option>';
    }

    foreach ($hariLomba as $h) {
        $pilihan .= '<option value="' . $h . '"' . ($h === $nilai ? ' selected' : '') . '>' . esc($hariPendek($h)) . '</option>';
    }

    return '<select id="' . $id . '"' . $name . ' class="' . kelas_isian($salah) . '" data-kotak="tanggal"' . $galat . '>' . $pilihan . '</select>';
};

$baris = static fn (array $r): string => view('admin/jadwal_pertandingan/_baris', [
    'r'          => $r,
    'g'          => $r['jenis'] === 'babak' ? ($galat[$r['babak']['id']] ?? []) : ($galatButir[$r['butir']['id']] ?? []),
    'isianBaris' => $r['jenis'] === 'babak' ? (array) ($isian[$r['babak']['id']] ?? []) : (array) ($isianButir[$r['butir']['id']] ?? []),
    'tanda'      => $petunjuk['baris'][$r['kunci']] ?? [],
    'kini'       => $kini,
    'isianHari'  => $isianHari,
], ['saveData' => false]);

$tanpaTanggal = array_values(array_filter($babak, static fn (array $b): bool => $b['tanggal'] === null));
$tabHari      = array_map(static fn (string $h): array => ['label' => $hariPendek($h), 'href' => JadwalPertandingan::tautanTab($h), 'aktif' => $h === $tab, 'atribut' => ['data-hari' => $h]], $hari);

if ($tanpaTanggal !== []) {
    $tabHari[] = ['label' => 'Belum dijadwalkan', 'href' => JadwalPertandingan::tautanTab(JadwalPertandingan::HARI_BELUM), 'aktif' => $tab === JadwalPertandingan::HARI_BELUM, 'atribut' => ['data-hari' => JadwalPertandingan::HARI_BELUM], 'isi' => '<span class="rounded-full bg-gray-200 px-1.5 text-xs font-bold text-gray-800">' . count($tanpaTanggal) . '</span>'];
}
$jumlahButir  = array_count_values(array_column($butir, 'jenis'));
$nilaiSesi    = static fn (string $kunci, string $kotak, string $asal): string => is_string($isianSesi[$kunci][$kotak] ?? null) ? $isianSesi[$kunci][$kotak] : $asal;
$pesanSesi    = static fn (string $kunci, string $kotak): string => isset($galatSesi[$kunci][$kotak]) ? '<p id="sesi-' . $kunci . '-' . $kotak . '-galat" class="mt-1 text-sm text-red-700">' . esc($galatSesi[$kunci][$kotak]) . '</p>' : '';
$tandaSesi    = static fn (string $kunci, string $kotak): string => isset($galatSesi[$kunci][$kotak]) ? ' aria-invalid="true" aria-describedby="sesi-' . $kunci . '-' . $kotak . '-galat"' : '';

// Satu baris sesi: formulir ubah (atau tambah untuk sesi baru) dan tombol hapus.
$barisSesi = static function (?array $s) use ($isianHari, $kelasLabelKecil, $nilaiSesi, $pesanSesi, $tandaSesi, $galatSesi): string {
    $kunci = $s === null ? 'baru' : (string) $s['id'];
    $aksi  = site_url('admin/jadwal-pertandingan/sesi' . ($s === null ? '' : '/' . $s['id']));
    $judul = $s === null ? 'Sesi baru' : SesiLomba::nama($s);

    $html = '<li id="sesi-' . $kunci . '" class="px-4 py-3 sm:px-5" data-sesi-baris="' . $kunci . '">'
        . '<div class="flex flex-wrap items-end gap-2">'
        . '<form action="' . $aksi . '" method="post" class="grid flex-1 grid-cols-2 gap-2 sm:grid-cols-[4rem_minmax(8.5rem,11rem)_minmax(5rem,9rem)_5.5rem_auto] sm:items-end" novalidate>' . csrf_field()
        . '<p class="col-span-2 font-bold text-gray-900 sm:col-span-1 sm:pb-3">' . esc($judul) . '</p>'
        . '<div class="col-span-2 sm:col-span-1"><label for="sesi-' . $kunci . '-tanggal" class="' . $kelasLabelKecil . '">Hari<span class="sr-only"> ' . esc($judul) . '</span></label>'
        . $isianHari('tanggal', 'sesi-' . $kunci . '-tanggal', $nilaiSesi($kunci, 'tanggal', (string) ($s['tanggal'] ?? '')), isset($galatSesi[$kunci]['tanggal']), false) . '</div>'
        . '<div><label for="sesi-' . $kunci . '-keterangan" class="' . $kelasLabelKecil . '">Keterangan<span class="sr-only"> ' . esc($judul) . '</span></label>'
        . '<input type="text" id="sesi-' . $kunci . '-keterangan" name="keterangan" class="' . kelas_isian(isset($galatSesi[$kunci]['keterangan'])) . '" value="' . esc($nilaiSesi($kunci, 'keterangan', (string) ($s['keterangan'] ?? '')), 'attr') . '" maxlength="' . SesiLomba::KETERANGAN_MAKSIMAL . '" placeholder="Pagi"' . $tandaSesi($kunci, 'keterangan') . '></div>'
        . komponen('isian_jam', ['label' => 'Jam mulai', 'nama' => 'jam_mulai', 'id' => 'sesi-' . $kunci . '-jam_mulai', 'nilai' => $nilaiSesi($kunci, 'jam_mulai', (string) ($s['jam'] ?? '')), 'bantuan' => false, 'galat' => $galatSesi[$kunci]['jam_mulai'] ?? null, 'pesanGalat' => false, 'kelasLabel' => $kelasLabelKecil, 'atribut' => ['title' => 'Jam mulai ' . $judul]])
        . '<div class="col-span-2 sm:col-span-1">' . komponen('tombol', ['label' => $s === null ? 'Tambah sesi' : 'Simpan', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => $s === null ? 'plus' : 'check', 'atribut' => $s === null ? [] : ['aria-label' => 'Simpan ' . $judul]]) . '</div>'
        . '</form>';

    if ($s !== null) {
        $html .= '<form action="' . $aksi . '/hapus" method="post" data-konfirmasi="' . esc($judul . ' ' . JadwalPertandingan::namaHari($s['tanggal']) . ' akan dihapus. Babak di sesi ini tidak terhapus; babak itu pindah ke sesi sebelumnya.', 'attr') . '" data-konfirmasi-judul="Hapus sesi?" data-konfirmasi-tombol="Hapus sesi">'
            . csrf_field() . '<button type="submit" class="inline-flex size-11 items-center justify-center rounded-lg text-primary-700 hover:bg-primary-100 focus:ring-4 focus:ring-primary-100 focus:outline-none" aria-label="' . esc('Hapus ' . $judul, 'attr') . '" title="' . esc('Hapus ' . $judul, 'attr') . '">' . ikon('trash-2', 'size-5') . '</button></form>';
    }

    $html .= '</div>';

    foreach (['tanggal', 'keterangan', 'jam_mulai'] as $kotak) {
        $html .= $pesanSesi($kunci, $kotak);
    }

    return $html . '</li>';
};
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Jadwal pertandingan<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="text-gray-700">
        Satu baris berisi satu babak di <a href="<?= site_url('admin/hasil') ?>" class="font-semibold text-primary-700 underline">Hasil lomba</a>, ditambah UPP, ISHOMA, dan komponen Trilomba.
        Babak tanpa hari belum tampil di halaman Jadwal. Status Selesai muncul sendiri setelah hasil nomornya diterbitkan.
    </p>

    <?php if ($petunjuk['daftar'] !== []) : ?>
        <section id="langkah-berikutnya" class="rounded-2xl border border-yellow-300 bg-yellow-50 p-4 sm:p-5" aria-labelledby="judul-langkah-berikutnya" data-langkah-berikutnya>
            <h2 id="judul-langkah-berikutnya" class="flex items-center gap-2 text-lg font-bold text-yellow-900"><?= ikon('triangle-alert', 'size-5 shrink-0') ?>Langkah berikutnya</h2>
            <ul class="mt-2 list-disc space-y-1 ps-5 text-sm text-gray-900">
                <?php foreach (array_slice($petunjuk['daftar'], 0, 5) as $p) : ?>
                    <li><?= esc($p['pesan']) ?><?php if ($p['tautan'] !== null) : ?> <a href="<?= esc($p['tautan'], 'attr') ?>" class="font-semibold text-primary-700 underline">Buka</a><?php endif ?></li>
                <?php endforeach ?>
            </ul>
            <?php if (count($petunjuk['daftar']) > 5) : ?>
                <details class="mt-1 text-sm">
                    <summary class="inline-flex min-h-11 cursor-pointer items-center font-semibold text-primary-700">Lihat <?= count($petunjuk['daftar']) - 5 ?> petunjuk lain</summary>
                    <ul class="list-disc space-y-1 ps-5 text-gray-900">
                        <?php foreach (array_slice($petunjuk['daftar'], 5) as $p) : ?>
                            <li><?= esc($p['pesan']) ?><?php if ($p['tautan'] !== null) : ?> <a href="<?= esc($p['tautan'], 'attr') ?>" class="font-semibold text-primary-700 underline">Buka</a><?php endif ?></li>
                        <?php endforeach ?>
                    </ul>
                </details>
            <?php endif ?>
        </section>
    <?php endif ?>

    <section id="sakelar-jadwal" class="grid gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5 lg:grid-cols-2" aria-labelledby="judul-sakelar-jadwal">
        <div>
            <h2 id="judul-sakelar-jadwal" class="text-lg font-bold text-gray-900">Tampil untuk umum</h2>
            <p class="mt-1 text-sm text-gray-600">
                <?php if ($tampil) : ?>
                    Halaman <a href="<?= site_url('jadwal') ?>" target="_blank" rel="noopener" class="font-semibold text-primary-700 underline">Jadwal</a> sedang terbuka dan ada di menu halaman depan.
                <?php else : ?>
                    Halaman Jadwal masih tersembunyi. Isi dan periksa jadwalnya dulu, lalu nyalakan sakelar ini.
                <?php endif ?>
                Denah venue diganti di <a href="<?= site_url('admin/pengaturan/halaman-depan') ?>#halaman-jadwal" class="font-semibold text-primary-700 underline">Pengaturan &gt; Halaman depan</a>.
            </p>
            <form action="<?= site_url('admin/pengaturan/halaman-depan/jadwal') ?>" method="post" class="mt-3 flex flex-wrap items-center gap-3">
                <?= csrf_field() ?>
                <input type="hidden" name="kembali" value="jadwal-pertandingan">
                <?= komponen('sakelar', ['label' => 'Tampilkan halaman Jadwal pertandingan', 'nama' => 'tampil_jadwal', 'centang' => $tampil]) ?>
                <?= komponen('tombol', ['label' => 'Simpan sakelar', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'check']) ?>
            </form>
        </div>
        <?php if ($hari !== []) : ?>
            <div>
                <h2 class="text-lg font-bold text-gray-900">Unduh jadwal</h2>
                <p class="mt-1 text-sm text-gray-600">PDF per hari untuk dicetak atau dibagikan ke grup ofisial. Flyer JPG per hari untuk media sosial (1080 × 1350; ZIP bila lebih dari satu gambar). Simpan jadwal dulu supaya perubahan ikut tercetak.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <div class="contents" data-unduh-hari>
                        <?php foreach ($hari as $h) : ?>
                            <?= komponen('tombol_pdf', ['href' => site_url('admin/jadwal-pertandingan/' . $h . '/pdf'), 'tombol' => ['label' => 'PDF ' . $hariPendek($h), 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'download', 'atribut' => ['aria-label' => 'Unduh PDF jadwal ' . JadwalPertandingan::namaHari($h)]]]) ?>
                            <?= komponen('tombol_unduh', ['jenis' => 'jpg', 'href' => site_url('admin/jadwal-pertandingan/' . $h . '/jpg'), 'label' => 'Unduh flyer JPG jadwal ' . JadwalPertandingan::namaHari($h), 'teks' => 'Flyer JPG ' . $hariPendek($h), 'tambat' => 'awal', 'atribut' => ['data-flyer-jpg' => 'jadwal']]) ?>
                        <?php endforeach ?>
                    </div>
                    <?php if ($terjadwal > 0) : ?>
                        <?= komponen('tombol_unduh', ['jenis' => 'excel', 'href' => site_url('admin/jadwal-pertandingan/excel'), 'label' => 'Unduh Excel jadwal semua hari', 'teks' => 'Excel semua hari', 'atribut' => ['data-unduh-excel-jadwal' => '']]) ?>
                    <?php endif ?>
                </div>
            </div>
            <?php if ($terjadwal > 0) : ?>
                <div data-unduh-buku-acara>
                    <h2 class="text-lg font-bold text-gray-900">Buku Acara, Buku Hasil, dan jadwal cetak</h2>
                    <p class="mt-1 text-sm text-gray-600">Untuk petugas lomba, huruf ketik seperti buku panitia. Buku Acara berisi jadwal dengan nomor halaman, lalu daftar start tiap acara. Buku Hasil berisi hasil yang sudah terbit, per nomor. Hanya atlet lunas yang tercetak. Buku semua hari bisa makan waktu sampai setengah menit. Sampul dan kaki halaman diatur di <a href="<?= site_url('admin/pengaturan/buku') ?>" class="font-semibold text-primary-700 underline">Pengaturan Buku</a>.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <?= komponen('tombol_pdf', ['href' => site_url('admin/buku-acara/pdf'), 'tombol' => ['label' => 'Unduh Buku Acara', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'book-open', 'atribut' => ['aria-label' => 'Unduh Buku Acara semua hari']]]) ?>
                        <?php foreach ($hari as $h) : ?>
                            <?= komponen('tombol_pdf', ['href' => site_url('admin/buku-acara/pdf?hari=' . $h), 'tombol' => ['label' => 'Buku ' . $hariPendek($h), 'varian' => 'hantu', 'ukuran' => 'kecil', 'ikon' => 'download', 'atribut' => ['aria-label' => 'Unduh Buku Acara ' . JadwalPertandingan::namaHari($h)]]]) ?>
                        <?php endforeach ?>
                        <?= komponen('tombol_pdf', ['href' => site_url('admin/hasil/buku/pdf'), 'tombol' => ['label' => 'Unduh Buku Hasil', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'book-open', 'atribut' => ['aria-label' => 'Unduh Buku Hasil semua hari', 'data-unduh-buku-hasil' => '']]]) ?>
                        <?= komponen('tombol_pdf', ['href' => site_url('admin/jadwal-cetak/pdf'), 'tombol' => ['label' => 'Unduh jadwal cetak', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'printer', 'atribut' => ['aria-label' => 'Unduh jadwal cetak semua hari']]]) ?>
                        <?php foreach ($hari as $h) : ?>
                            <?= komponen('tombol_pdf', ['href' => site_url('admin/jadwal-cetak/pdf?hari=' . $h), 'tombol' => ['label' => 'Jadwal ' . $hariPendek($h), 'varian' => 'hantu', 'ukuran' => 'kecil', 'ikon' => 'download', 'atribut' => ['aria-label' => 'Unduh jadwal cetak ' . JadwalPertandingan::namaHari($h)]]]) ?>
                        <?php endforeach ?>
                    </div>
                </div>
            <?php endif ?>
        <?php endif ?>
    </section>

    <div class="grid gap-4 xl:grid-cols-[minmax(0,7fr)_minmax(0,4fr)] xl:items-start">
        <section id="sesi-lomba" class="rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-sesi-lomba">
            <header class="border-b border-gray-200 p-4 sm:px-5">
                <h2 id="judul-sesi-lomba" class="text-lg font-bold text-gray-900">Sesi lomba</h2>
                <p class="mt-1 text-sm text-gray-600">Tiap hari boleh punya sesi berapa saja. Nomor sesi diberi sendiri menurut hari lalu jam mulai, berlanjut ke hari berikutnya (Sesi 1, Sesi 2, Sesi 3, dan seterusnya). Babak masuk sesi menurut jam mulainya.</p>
            </header>
            <ol class="divide-y divide-gray-100">
                <?php foreach ($sesi as $s) : ?><?= $barisSesi($s) ?><?php endforeach ?>
                <?= $barisSesi(null) ?>
            </ol>
        </section>

        <div class="space-y-4">
            <section id="butir-jadwal" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-butir-jadwal">
                <h2 id="judul-butir-jadwal" class="text-lg font-bold text-gray-900">UPP, ISHOMA, dan komponen Trilomba</h2>
                <p class="mt-1 text-sm text-gray-600">Tampil di jadwal menurut jamnya. UPP (upacara penyerahan piala) berisi nomor lomba dari hari mana pun dan teks bebas. Komponen Trilomba punya kode dan jam sendiri; hasilnya tetap satu babak Final.</p>
                <p class="mt-2 text-sm text-gray-800">Sekarang ada <?= (int) ($jumlahButir['upp'] ?? 0) ?> UPP, <?= (int) ($jumlahButir['ishoma'] ?? 0) ?> ISHOMA, dan <?= (int) ($jumlahButir['komponen'] ?? 0) ?> komponen.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <?php foreach (['upp' => ['Tambah UPP', 'award'], 'ishoma' => ['Tambah ISHOMA', 'utensils'], 'komponen' => ['Tambah komponen', 'plus']] as $jenis => [$label, $ikon]) : ?>
                        <?= komponen('tombol', ['label' => $label, 'href' => site_url('admin/jadwal-pertandingan/butir/tambah') . '?jenis=' . $jenis, 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => $ikon]) ?>
                    <?php endforeach ?>
                </div>
            </section>

            <details id="excel-jadwal" class="rounded-2xl border border-gray-200 bg-white shadow-lembut"<?= $adaImpor ? ' open' : '' ?>>
                <summary class="flex min-h-11 cursor-pointer items-center p-4 text-lg font-bold text-gray-900 sm:px-5">Excel jadwal panitia</summary>
                <div class="border-t border-gray-200 p-4 sm:p-5">
                    <p class="text-sm text-gray-600">Satu baris untuk satu heat: tanggal, nomor heat, waktu mulai, nomor lomba, putra/putri, KU, dan babak. Anda melihat pratinjaunya dulu sebelum disimpan. Hasil yang sudah diisi juri tidak berubah. Sesi, UPP, dan ISHOMA tidak dibaca dari Excel; aturlah di halaman ini.</p>
                    <div class="mt-3">
                        <?= komponen('tombol_unduh', ['jenis' => 'excel', 'href' => site_url('admin/jadwal-pertandingan/contoh'), 'label' => 'Unduh contoh Excel jadwal panitia (kosong)', 'teks' => 'Unduh contoh kosong', 'tambat' => 'awal', 'atribut' => ['data-unduh-contoh-jadwal' => '']]) ?>
                    </div>
                    <form action="<?= site_url('admin/jadwal-pertandingan/impor') ?>" method="post" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-end gap-3" data-formulir-impor-jadwal>
                        <?= csrf_field() ?>
                        <div class="w-full">
                            <label for="berkas-jadwal" class="<?= kelas_label() ?>">Berkas Excel jadwal</label>
                            <input type="file" class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 file:me-3 file:min-h-11 file:cursor-pointer file:border-0 file:bg-gray-800 file:px-4 file:font-semibold file:text-white hover:file:bg-gray-700 focus:outline-none focus:ring-4 focus:ring-primary-100" id="berkas-jadwal" name="berkas" accept=".xlsx,.xls,.csv" aria-describedby="berkas-jadwal-bantuan" required>
                            <p id="berkas-jadwal-bantuan" class="mt-1 text-sm text-gray-600">Excel (.xlsx, .xls) atau .csv, paling besar 2 MB.</p>
                        </div>
                        <?= komponen('tombol', ['label' => 'Unggah dan periksa', 'tipe' => 'submit', 'ikon' => 'upload']) ?>
                    </form>
                    <?php if ($adaImpor) : ?>
                        <p class="mt-3 text-sm text-gray-700">Ada berkas yang belum disimpan. <a href="<?= site_url('admin/jadwal-pertandingan/impor') ?>" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline" data-lanjut-impor>Lanjutkan pratinjau</a></p>
                    <?php endif ?>
                </div>
            </details>

            <?php if ($babak !== []) : ?>
                <details id="nomor-acara" class="rounded-2xl border border-gray-200 bg-white shadow-lembut">
                    <summary class="flex min-h-11 cursor-pointer items-center p-4 text-lg font-bold text-gray-900 sm:px-5">Beri kode berurutan</summary>
                    <div class="border-t border-gray-200 p-4 sm:p-5">
                        <p class="text-sm text-gray-600">Kode dipakai pembawa acara, juri, dan lembar hasil, misalnya Kode 101. Kode diberi berurutan menurut hari dan jam di tabel. Babak putra dan putri dengan nomor lomba, KU, babak, dan jam yang sama mendapat satu kode. Komponen Trilomba mendapat kode sendiri. Baris tanpa hari tidak diberi kode. Kode yang sudah ada diganti; setelah itu Anda masih bisa mengubah kode tiap baris.</p>
                        <form action="<?= site_url('admin/jadwal-pertandingan/nomor-acara') ?>" method="post" class="mt-3 flex flex-wrap items-end gap-3"
                            data-konfirmasi="<?= esc('Semua baris yang punya hari akan diberi kode baru berurutan menurut jadwal. Kode yang sudah ada diganti.', 'attr') ?>" data-konfirmasi-judul="Beri kode?" data-konfirmasi-tombol="Beri kode" data-konfirmasi-jenis="utama">
                            <?= csrf_field() ?>
                            <div class="w-40">
                                <label for="acara-awal" class="<?= kelas_label() ?>">Kode awal</label>
                                <input type="number" id="acara-awal" name="awal" class="<?= kelas_isian(false) ?>" value="<?= esc($acaraAwal, 'attr') ?>" min="1" max="<?= JadwalPertandingan::NOMOR_ACARA_MAKSIMAL ?>" inputmode="numeric" required>
                            </div>
                            <?= komponen('tombol', ['label' => 'Beri kode', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'list-ordered']) ?>
                        </form>
                    </div>
                </details>
            <?php endif ?>
        </div>
    </div>

    <?php if ($babak === [] && $butir === []) : ?>
        <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'calendar-x', 'judul' => 'Belum ada babak', 'teks' => 'Jadwal disusun dari babak tiap nomor lomba. Tambahkan babak (misalnya Penyisihan dan Final) di Hasil lomba, atau unggah Excel jadwal panitia, lalu kembali ke sini untuk mengisi hari dan jamnya.', 'aksi' => komponen('tombol', ['label' => 'Buka hasil lomba', 'href' => site_url('admin/hasil'), 'ikon' => 'trophy'])]) ?>
    <?php else : ?>
        <form action="<?= site_url('admin/jadwal-pertandingan') ?>" method="post" novalidate data-formulir-jadwal>
            <?= csrf_field() ?>
            <input type="hidden" name="hari" value="<?= esc((string) $tab, 'attr') ?>">
            <input type="hidden" name="<?= JadwalPertandingan::KUNCI_VERSI ?>" value="<?= esc($versi, 'attr') ?>" data-versi-jadwal>
            <input type="hidden" name="dibuka" value="<?= esc($dibuka, 'attr') ?>">
            <section class="rounded-2xl border border-gray-200 bg-white shadow-lembut" aria-labelledby="judul-semua-babak">
                <header class="border-b border-gray-200 p-4 sm:px-6">
                    <h2 id="judul-semua-babak" class="text-lg font-bold text-gray-900">Tabel jadwal</h2>
                    <p class="text-sm text-gray-600"><?= $terjadwal ?> dari <?= count($babak) ?> babak sudah punya hari. Pilih harinya, ubah barisnya, lalu tekan Simpan jadwal. Yang tersimpan hanya hari yang tampil. Jam ditulis 24 jam, misalnya 07.00 atau 13.30. Baris urut jam.</p>
                    <?= komponen('tab', ['label' => 'Hari jadwal', 'butir' => $tabHari, 'kelas' => 'mt-3', 'atribut' => ['data-tab-hari-jadwal' => true]]) ?>

                    <div class="mt-3 rounded-xl border border-gray-200 bg-gray-50 p-3" aria-labelledby="judul-isi-berurutan" role="group" data-isi-berurutan hidden>
                        <h3 id="judul-isi-berurutan" class="text-sm font-bold text-gray-900">Isi berurutan</h3>
                        <p class="text-sm text-gray-600">Centang baris, satu sesi, satu hari, atau semua. Isi jam mulai pertama dan jedanya, lalu tekan tombolnya. Jam diisi dari atas ke bawah; hari dan lokasi ikut diisi bila Anda memilihnya. Periksa hasilnya, lalu tekan Simpan jadwal.</p>
                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-[11rem_7rem_6rem_minmax(0,12rem)_auto_auto] lg:items-end">
                            <div class="col-span-2 sm:col-span-1">
                                <label for="urut-tanggal" class="<?= $kelasLabelKecil ?>">Hari</label>
                                <?= str_replace('>Belum dijadwalkan</option>', '>Hari tidak diubah</option>', $isianHari(null, 'urut-tanggal', '', false)) ?>
                            </div>
                            <?= komponen('isian_jam', ['label' => 'Jam mulai pertama', 'id' => 'urut-jam', 'nilai' => '07:00', 'bantuan' => false, 'kelasLabel' => $kelasLabelKecil]) ?>
                            <div>
                                <label for="urut-jeda" class="<?= $kelasLabelKecil ?>">Jeda (menit)</label>
                                <input type="number" id="urut-jeda" class="<?= kelas_isian(false) ?>" value="15" min="0" max="600" step="5" inputmode="numeric">
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label for="urut-lokasi" class="<?= $kelasLabelKecil ?>">Lokasi</label>
                                <input type="text" id="urut-lokasi" class="<?= kelas_isian(false) ?>" maxlength="<?= JadwalPertandingan::LOKASI_MAKSIMAL ?>" placeholder="Boleh kosong">
                            </div>
                            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-gray-900">
                                <input type="checkbox" class="size-5 rounded border-gray-300 text-primary-700 focus:ring-primary-300" data-centang-semua>
                                Centang semua
                            </label>
                            <div>
                                <?= komponen('tombol', ['labelHtml' => 'Isi yang dicentang <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-primary-700 px-1.5 text-xs font-bold text-white" data-jumlah-centang>0</span>', 'ikon' => 'list-ordered', 'varian' => 'kedua', 'blok' => true, 'kelas' => 'disabled:cursor-not-allowed disabled:opacity-60', 'atribut' => ['aria-describedby' => 'alasan-isi-berurutan', 'data-tombol-isi-berurutan' => true, 'disabled' => true]]) ?>
                            </div>
                        </div>
                        <p id="alasan-isi-berurutan" class="mt-2 text-sm text-gray-600" data-alasan-isi-berurutan>Belum ada baris yang dicentang. Centang baris di tabel dulu.</p>
                        <p class="min-h-5 text-sm font-semibold text-primary-800" aria-live="polite" data-pesan-isi-berurutan></p>
                    </div>
                </header>

                <div class="hidden gap-x-3 px-4 py-2 text-xs font-bold tracking-wide text-gray-600 uppercase sm:px-6 lg:grid lg:grid-cols-[1.25rem_5rem_6rem_minmax(0,1fr)_10rem_11rem]" aria-hidden="true">
                    <span></span><span>Kode</span><span>Jam</span><span>Nomor lomba dan babak</span><span>Hari</span><span>Lokasi</span>
                </div>

                <?php foreach (array_values(array_filter($hari, static fn (string $h): bool => $h === $tab)) as $tanggal) : ?>
                    <?php $grupHari = SesiLomba::kelompokkan(JadwalPertandingan::barisHari($tanggal, $babak, $butir, false), $sesiHari[$tanggal] ?? []); ?>
                    <section class="border-t border-gray-200" aria-labelledby="judul-hari-<?= $tanggal ?>" data-kelompok="hari" data-kelompok-hari="<?= esc($tanggal, 'attr') ?>">
                        <div class="flex flex-wrap items-center gap-x-3 bg-primary-50 px-4 py-1.5 sm:px-6">
                            <input type="checkbox" class="<?= $kelasCentang ?>" aria-label="<?= esc('Centang semua baris ' . JadwalPertandingan::namaHari($tanggal), 'attr') ?>" data-centang-kelompok>
                            <h3 id="judul-hari-<?= $tanggal ?>" class="flex-1 text-base font-bold text-primary-900"><?= esc(JadwalPertandingan::namaHari($tanggal)) ?></h3>
                            <?= komponen('tombol_pdf', ['href' => site_url('admin/jadwal-pertandingan/' . $tanggal . '/pdf'), 'pemicu' => '<a href="' . site_url('admin/jadwal-pertandingan/' . $tanggal . '/pdf') . '" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-primary-700 underline">' . ikon('download', 'size-4') . 'PDF ' . esc($hariPendek($tanggal)) . '</a>']) ?>
                        </div>
                        <?php foreach ($grupHari as $g) : ?>
                            <div data-kelompok="sesi" data-kelompok-sesi="<?= esc($g['kunci'], 'attr') ?>">
                                <?php if ($g['nama'] !== '') : ?>
                                    <div class="flex items-center gap-3 border-b border-gray-100 px-4 pt-2 pb-1 sm:px-6">
                                        <input type="checkbox" class="<?= $kelasCentang ?>" aria-label="<?= esc('Centang semua baris ' . $g['nama'] . ', ' . JadwalPertandingan::namaHari($tanggal), 'attr') ?>" data-centang-kelompok>
                                        <p class="text-sm font-bold text-gray-700"><?= esc(SesiLomba::judul($g)) ?></p>
                                    </div>
                                <?php endif ?>
                                <ol class="divide-y divide-gray-100">
                                    <?php foreach ($g['baris'] as $r) : ?><?= $baris($r) ?><?php endforeach ?>
                                </ol>
                            </div>
                        <?php endforeach ?>
                    </section>
                <?php endforeach ?>

                <?php if ($tanpaTanggal !== [] && $tab === JadwalPertandingan::HARI_BELUM) : ?>
                    <section id="belum-dijadwalkan" class="border-t border-gray-200" aria-labelledby="judul-belum-dijadwalkan" data-kelompok="hari" data-kelompok-hari="kosong">
                        <div class="flex items-center gap-3 bg-gray-100 px-4 py-2 sm:px-6">
                            <input type="checkbox" class="<?= $kelasCentang ?>" aria-label="Centang semua babak yang belum dijadwalkan" data-centang-kelompok>
                            <h3 id="judul-belum-dijadwalkan" class="text-base font-bold text-gray-800">Belum dijadwalkan</h3>
                        </div>
                        <ol class="divide-y divide-gray-100">
                            <?php foreach ($tanpaTanggal as $b) : ?><?= $baris(['jenis' => 'babak', 'kunci' => 'babak-' . $b['id'], 'jam' => $b['jam'], 'nomor_acara' => $b['nomor_acara'], 'babak' => $b, 'butir' => null]) ?><?php endforeach ?>
                        </ol>
                    </section>
                <?php endif ?>

                <footer class="sticky bottom-16 flex flex-wrap gap-2 border-t border-gray-200 bg-white/95 p-4 backdrop-blur sm:px-6 lg:bottom-0">
                    <?= komponen('tombol', ['label' => 'Simpan jadwal', 'tipe' => 'submit', 'ikon' => 'save', 'atribut' => ['aria-label' => 'Simpan jadwal ' . JadwalPertandingan::sebutanHari((string) $tab), 'data-simpan-jadwal' => true]]) ?>
                    <?php if ($tampil) : ?>
                        <?= komponen('tombol', ['label' => 'Lihat halaman Jadwal', 'href' => site_url('jadwal'), 'varian' => 'kedua', 'ikon' => 'external-link', 'atribut' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                    <?php endif ?>
                </footer>
            </section>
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
