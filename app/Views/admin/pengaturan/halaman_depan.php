<?php
/**
 * Formulir isi halaman depan (`HalamanDepanController`), tata letak `admin_tw`.
 *
 * Pil (F16-09, K325, `HalamanDepanController::PIL`): hanya pil yang dibuka
 * yang dirender. Gambar dan teks, Tombol dan menu (bagian F16-02 dan tombol
 * WA), Bagian lomba, dan Peta lokasi memakai formulir isi yang sama dengan
 * isian tersembunyi `tab`; Foto carousel dan Halaman Peserta dan Jadwal
 * berisi formulirnya sendiri.
 *
 * @var CodeIgniter\View\View                                                      $this
 * @var App\Libraries\Panel\PilPengaturan                                          $pil
 * @var string                                                                     $pilAktif kunci pil yang dibuka
 * @var array<string, string>                                                      $isian
 * @var array<string, string>                                                      $galat
 * @var array<string, array{label: string, rasio: string, saran: string, jalur: string}> $gambar kunci => keterangan dan jalur tersimpan ('' bila belum ada)
 * @var list<string>                                                               $gambarPerluDipilihLagi
 * @var bool                                                                       $tampilkanBiaya sakelar `HalamanDepan.tampilkan_biaya`
 * @var bool                                                                       $hasilDiAtas sakelar `HalamanDepan.hasil_di_atas` (K143)
 * @var array<string, mixed>                                                       $pilihanMenu pilihan bagian Tombol dan menu (F16-02, `MenuPublik::pilihan()`)
 * @var App\Libraries\TombolMenuPublik                                             $aturanMenu aturan untuk pilihan tersimpan dan keadaan saat ini
 * @var array{keadaan: string, kepala: list<string>, hero: list<string>, utama: list<string>, lainnya: list<string>, bawah: string} $ringkasanMenu "Yang tampil sekarang"
 * @var list<array{berkas: string, keterangan: string, ada: bool}>                  $carousel foto carousel pembuka berurutan (F9-03)
 */

use App\Libraries\CarouselHalamanDepan;
use App\Libraries\TombolMenuPublik;
use App\Libraries\Unggahan;

// ikon-sprite: arrow-up arrow-down

$kotak = static function (string $nama, string $label, string $bantuan, array $isian, array $galat, int $baris = 0, array $atribut = []): string {
    $salah    = isset($galat[$nama]);
    $jelaskan = trim(($bantuan !== '' ? $nama . '-bantuan ' : '') . ($salah ? $nama . '-galat' : ''));
    $tambahan = ($salah ? ' aria-invalid="true"' : '') . ($jelaskan !== '' ? ' aria-describedby="' . $jelaskan . '"' : '');
    foreach ($atribut as $kunci => $nilai) {
        $tambahan .= ' ' . $kunci . '="' . esc($nilai, 'attr') . '"';
    }
    $kelas = kelas_isian($salah);

    $masukan = $baris > 0
        ? '<textarea class="' . $kelas . '" id="' . $nama . '" name="' . $nama . '" rows="' . $baris . '"' . $tambahan . '>' . esc($isian[$nama] ?? '') . '</textarea>'
        : '<input type="text" class="' . $kelas . '" id="' . $nama . '" name="' . $nama . '" value="' . esc($isian[$nama] ?? '', 'attr') . '"' . $tambahan . '>';

    return '<div>'
        . '<label for="' . $nama . '" class="' . kelas_label() . '">' . esc($label) . '</label>'
        . $masukan
        . ($salah ? '<p id="' . $nama . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galat[$nama]) . '</p>' : '')
        . ($bantuan !== '' ? '<p id="' . $nama . '-bantuan" class="mt-1.5 text-sm text-gray-600">' . esc($bantuan) . '</p>' : '')
        . '</div>';
};

// Rasio kotak gambar (`1x1`, `4x3`, `16x9`, `21x9`) => kelas Tailwind.
$kelasRasio = static fn (string $rasio): string => [
    '1x1'  => 'aspect-square',
    '4x3'  => 'aspect-[4/3]',
    '16x9' => 'aspect-video',
    '21x9' => 'aspect-[21/9]',
][$rasio] ?? 'aspect-video';

$kartu = kelas_kartu();

$pilFormulir = in_array($pilAktif, ['gambar', 'tombol', 'lomba', 'peta'], true);
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Halaman depan<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Halaman depan<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <p class="text-gray-700">
        Isi yang tampil di halaman depan web pendaftaran. Semua boleh diisi bertahap.
        Nama, seri, tahun, tempat, dan tanggal acara diatur di <a href="<?= site_url('admin/pengaturan/acara') ?>" class="font-semibold text-primary-700 underline">Data acara</a>.
    </p>

    <?= view('admin/pengaturan/_pil', ['pil' => $pil, 'pilAktif' => $pilAktif, 'labelPil' => 'Bagian pengaturan halaman depan'], ['saveData' => false]) ?>

    <?php if ($pilFormulir) : ?>
    <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

    <?php if ($gambarPerluDipilihLagi !== []) : ?>
        <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => esc(implode(', ', $gambarPerluDipilihLagi)) . ' yang tadi dipilih belum tersimpan karena ada isian yang perlu diperbaiki. Pilih gambarnya lagi sebelum menyimpan.']) ?>
    <?php endif ?>

    <form action="<?= site_url('admin/pengaturan/halaman-depan') ?>" method="post" enctype="multipart/form-data" novalidate class="space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="tab" value="<?= esc($pilAktif, 'attr') ?>">

        <?php if ($pilAktif === 'gambar') : ?>
        <section id="gambar-logo" class="<?= $kartu ?>" aria-labelledby="judul-gambar">
            <h2 id="judul-gambar" class="text-lg font-bold text-gray-900">Gambar dan logo</h2>
            <p class="mb-4 mt-1 text-sm text-gray-600">
                JPG, PNG, atau WEBP, paling besar <?= Unggahan::ukuranTeks(Unggahan::BATAS_GAMBAR) ?> per gambar.
                Biarkan kotak unggah kosong bila gambarnya tidak ingin diganti.
            </p>

            <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                <?php foreach ($gambar as $nama => $butir) : ?>
                    <?php $salah = isset($galat[$nama]); ?>
                    <div class="min-w-0 <?= $nama === 'gambar_kepala' ? 'md:col-span-2 2xl:col-span-3' : '' ?>">
                        <fieldset class="h-full rounded-xl border border-gray-200 p-4" data-kotak-gambar="<?= esc($nama, 'attr') ?>">
                            <legend class="px-1 text-sm font-semibold text-gray-900"><?= esc($butir['label']) ?></legend>

                            <div class="mb-3 <?= $nama === 'gambar_kepala' ? 'max-w-2xl' : ($butir['rasio'] === '1x1' ? 'max-w-48' : 'max-w-xs') ?>" data-pratinjau="<?= esc($nama, 'attr') ?>" data-rasio="<?= esc($butir['rasio'], 'attr') ?>">
                                <?php if ($butir['jalur'] !== '') : ?>
                                    <div class="<?= $kelasRasio($butir['rasio']) ?> overflow-hidden rounded-lg border border-gray-200 bg-white">
                                        <img src="<?= esc(base_url($butir['jalur']), 'attr') ?>" alt="<?= esc($butir['label'] . ' saat ini', 'attr') ?>"
                                            class="<?= $nama === 'gambar_kepala' ? 'size-full object-cover' : 'size-full object-contain p-2' ?>">
                                    </div>
                                <?php else : ?>
                                    <?= view('tata_letak/_tanpa_gambar_tw', ['rasio' => $butir['rasio'], 'label' => $butir['label']], ['saveData' => false]) ?>
                                <?php endif ?>
                            </div>

                            <label for="<?= esc($nama, 'attr') ?>" class="mb-1 block text-sm text-gray-700"><?= $butir['jalur'] === '' ? 'Unggah gambar' : 'Ganti gambar' ?></label>
                            <input type="file" class="block w-full cursor-pointer rounded-lg border text-sm file:me-3 file:min-h-11 file:border-0 file:bg-gray-100 file:px-4 file:font-semibold file:text-gray-900 hover:file:bg-gray-200 <?= $salah ? 'border-red-500 bg-red-50 text-red-900' : 'border-gray-300 bg-white text-gray-900' ?>" id="<?= esc($nama, 'attr') ?>" name="<?= esc($nama, 'attr') ?>"
                                accept="image/jpeg,image/png,image/webp" data-ukuran-maksimal="<?= Unggahan::BATAS_GAMBAR ?>"<?= $salah ? ' aria-invalid="true"' : '' ?>
                                aria-describedby="<?= esc($nama, 'attr') ?>-bantuan<?= $salah ? ' ' . esc($nama, 'attr') . '-galat' : '' ?>">
                            <?php if ($salah) : ?>
                                <p id="<?= esc($nama, 'attr') ?>-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galat[$nama]) ?></p>
                            <?php endif ?>
                            <p id="<?= esc($nama, 'attr') ?>-bantuan" class="mt-1.5 text-sm text-gray-600"><?= esc($butir['saran']) ?></p>

                            <?php if ($butir['jalur'] !== '') : ?>
                                <label class="mt-2 inline-flex min-h-11 items-center gap-2" for="hapus_<?= esc($nama, 'attr') ?>">
                                    <input class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" value="1" id="hapus_<?= esc($nama, 'attr') ?>" name="hapus_<?= esc($nama, 'attr') ?>"
                                        data-konfirmasi-centang="Gambar ini dihapus dari server saat pengaturan disimpan, dan tidak bisa dikembalikan." data-konfirmasi-tombol="Hapus gambar">
                                    <span class="text-sm text-gray-900">Hapus gambar ini</span>
                                </label>
                            <?php endif ?>
                        </fieldset>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="<?= $kartu ?> min-w-0" aria-labelledby="judul-teks">
                <h2 id="judul-teks" class="mb-4 text-lg font-bold text-gray-900">Teks</h2>
                <div class="max-w-4xl space-y-4">
                    <?= $kotak('judul', 'Judul', 'Judul besar di bagian atas, tampil dengan huruf besar. Judul pendek (paling banyak 4 kata) tampil satu kata per baris dengan kata terakhir oranye, misalnya "MilkLife Athletics Challenge". Bila judul berisi beberapa kalimat bertitik, tiap kalimat menjadi satu baris. Judul satu kalimat yang lebih panjang mengalir biasa.', $isian, $galat, 0, ['maxlength' => '150']) ?>
                    <?= $kotak('teks', 'Teks pengantar', 'Beberapa kalimat di bawah judul. Tekan Enter dua kali untuk membuat paragraf baru.', $isian, $galat, 6, ['maxlength' => '2000']) ?>
                    <?= $kotak('footer', 'Teks kaki halaman', 'Tampil di bagian paling bawah, misalnya nama penyelenggara dan tahun.', $isian, $galat, 3, ['maxlength' => '500']) ?>
                </div>
        </section>
        <?php endif ?>

        <?php if ($pilAktif === 'peta') : ?>
        <?php // Peta lokasi (F10-02): bagian Lokasi di halaman depan, dekat Kontak. ?>
        <section id="peta-lokasi" class="<?= $kartu ?>" aria-labelledby="judul-peta" data-pengaturan-peta>
            <h2 id="judul-peta" class="text-lg font-bold text-gray-900">Peta lokasi</h2>
            <p class="mb-4 mt-1 text-sm text-gray-600">
                Peta tampil di bagian Lokasi halaman depan, di atas Kontak, dengan alamat dari Tempat di Data acara.
                Kosongkan alamat peta bila bagian Lokasi tidak ingin ditampilkan.
            </p>
            <div class="grid gap-4 xl:grid-cols-2">
                <?= $kotak('peta_embed', 'Alamat peta (embed Google Maps)', 'Di Google Maps buka tempatnya, pilih Bagikan > Sematkan peta, lalu salin kodenya ke sini. Kode <iframe> utuh juga boleh. Yang disimpan hanya alamat yang diawali https://www.google.com/maps/embed?.', $isian, $galat, 4, ['maxlength' => '2000', 'spellcheck' => 'false', 'autocomplete' => 'off']) ?>
                <?= $kotak('peta_tautan', 'Tautan buka peta', 'Tautan tombol "Buka di Google Maps", misalnya https://maps.google.com/?q=Supersoccer+Arena+Kudus. Kosongkan bila tombolnya tidak perlu.', $isian, $galat, 0, ['maxlength' => '2000', 'inputmode' => 'url', 'spellcheck' => 'false', 'autocomplete' => 'off']) ?>
            </div>
        </section>
        <?php endif ?>

        <?php if ($pilAktif === 'lomba') : ?>
        <section id="bagian-lomba" class="<?= $kartu ?> space-y-4" aria-labelledby="judul-lomba">
            <h2 id="judul-lomba" class="text-lg font-bold text-gray-900">Bagian lomba</h2>
            <div>
                <label for="tampilkan_biaya" class="inline-flex min-h-11 cursor-pointer items-center gap-3">
                    <input type="checkbox" role="switch" id="tampilkan_biaya" name="tampilkan_biaya" value="1" class="peer sr-only"
                        aria-describedby="tampilkan_biaya-bantuan"<?= $tampilkanBiaya ? ' checked' : '' ?>>
                    <span class="relative h-6 w-11 shrink-0 rounded-full bg-gray-300 transition-colors after:absolute after:start-[2px] after:top-[2px] after:size-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-primary-700 peer-checked:after:translate-x-full peer-focus-visible:ring-4 peer-focus-visible:ring-primary-300 rtl:peer-checked:after:-translate-x-full" aria-hidden="true"></span>
                    <span class="text-sm font-semibold text-gray-900">Tampilkan biaya di halaman depan</span>
                </label>
                <p id="tampilkan_biaya-bantuan" class="text-sm text-gray-600">
                    Biaya individu tiap kelompok umur dan biaya tiap tim beregu. Bila dimatikan, biaya tidak tampil di halaman depan. Rinciannya tetap muncul di bagian pembayaran saat sekolah mendaftar.
                </p>
            </div>
            <div>
                <label for="hasil_di_atas" class="inline-flex min-h-11 cursor-pointer items-center gap-3">
                    <input type="checkbox" role="switch" id="hasil_di_atas" name="hasil_di_atas" value="1" class="peer sr-only"
                        aria-describedby="hasil_di_atas-bantuan"<?= $hasilDiAtas ? ' checked' : '' ?>>
                    <span class="relative h-6 w-11 shrink-0 rounded-full bg-gray-300 transition-colors after:absolute after:start-[2px] after:top-[2px] after:size-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-primary-700 peer-checked:after:translate-x-full peer-focus-visible:ring-4 peer-focus-visible:ring-primary-300 rtl:peer-checked:after:-translate-x-full" aria-hidden="true"></span>
                    <span class="text-sm font-semibold text-gray-900">Tampilkan hasil di atas (hari lomba)</span>
                </label>
                <p id="hasil_di_atas-bantuan" class="text-sm text-gray-600">
                    Bila dinyalakan, bagian hasil dan juara umum pindah tepat di bawah bagian pembuka halaman depan, supaya mudah dilihat selama lomba. Hanya berlaku setelah ada nomor yang hasilnya diterbitkan.
                </p>
            </div>
        </section>
        <?php endif ?>

        <?php if ($pilAktif === 'tombol') : ?>
        <?php // ---------- Tombol dan menu (F16-02, K319; menggantikan Menu Lainnya F10-07, K154), pil sendiri (F16-09). ---------- ?>
        <?php
        $pilihanTombol = static function (string $nama, string $judul, string $bantuan) use ($pilihanMenu, $aturanMenu): string {
            $sekarang = (string) ($pilihanMenu[$nama] ?? TombolMenuPublik::OTOMATIS);
            $opsi     = '<option value="' . TombolMenuPublik::OTOMATIS . '"' . ($sekarang === TombolMenuPublik::OTOMATIS ? ' selected' : '') . '>Otomatis (menurut keadaan)</option>';

            foreach (TombolMenuPublik::TOMBOL as $kode => $data) {
                $mati  = ! $aturanMenu->hidup($kode) && $data['mati'] !== '' ? ' (sekarang tidak tampil: ' . $data['mati'] . ')' : '';
                $opsi .= '<option value="' . $kode . '"' . ($sekarang === $kode ? ' selected' : '') . '>' . esc($data['pilihan'] . $mati) . '</option>';
            }

            $opsi .= '<option value="' . TombolMenuPublik::TANPA . '"' . ($sekarang === TombolMenuPublik::TANPA ? ' selected' : '') . '>Tanpa tombol</option>';

            return '<div>'
                . '<label for="' . $nama . '" class="' . kelas_label() . '">' . esc($judul) . '</label>'
                . '<select class="' . kelas_isian() . '" id="' . $nama . '" name="' . $nama . '" aria-describedby="' . $nama . '-bantuan">' . $opsi . '</select>'
                . '<p id="' . $nama . '-bantuan" class="mt-1.5 text-sm text-gray-600">' . esc($bantuan) . '</p>'
                . '</div>';
        };
        $kodeKepala = array_column($aturanMenu->tombolKepala(), 'kode');
        $daftarTeks = static fn (array $daftar): string => $daftar === [] ? '<span class="text-gray-600">Tidak ada</span>' : esc(implode(', ', $daftar));
        ?>
        <section id="tombol-menu" class="<?= $kartu ?> space-y-6" aria-labelledby="judul-tombol-menu" data-pengaturan-tombol-menu>
            <div>
                <h2 id="judul-tombol-menu" class="text-lg font-bold text-gray-900">Tombol dan menu</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Atur tombol di kanan kepala halaman, tombol di bagian pembuka halaman depan, dan letak tiap butir menu.
                    Pilih Otomatis supaya situs memilih sendiri menurut keadaan: selama pendaftaran dibuka tampil Cek Pendaftaran dan Daftar,
                    lalu pada masa lomba (pendaftaran ditutup dan halaman Jadwal menyala) tampil Cek Jadwal.
                </p>
            </div>

            <div class="rounded-xl border border-primary-100 bg-primary-50 p-4" data-ringkasan-tombol-menu>
                <h3 class="text-base font-bold text-primary-900">Yang tampil sekarang</h3>
                <p class="mt-1 text-sm text-gray-700">Keadaan: <strong class="text-gray-900" data-keadaan-menu="<?= esc($aturanMenu->keadaan(), 'attr') ?>"><?= esc($ringkasanMenu['keadaan']) ?></strong>. Dihitung dari pilihan yang sudah tersimpan.</p>
                <dl class="mt-3 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[auto_1fr]">
                    <dt class="font-semibold text-gray-900">Tombol kepala</dt>
                    <dd class="text-gray-800" data-ringkasan="kepala"><?= $daftarTeks($ringkasanMenu['kepala']) ?></dd>
                    <dt class="font-semibold text-gray-900">Tombol pembuka</dt>
                    <dd class="text-gray-800" data-ringkasan="hero"><?= $daftarTeks($ringkasanMenu['hero']) ?></dd>
                    <dt class="font-semibold text-gray-900">Menu utama</dt>
                    <dd class="text-gray-800" data-ringkasan="utama"><?= $daftarTeks($ringkasanMenu['utama']) ?></dd>
                    <dt class="font-semibold text-gray-900">Lainnya</dt>
                    <dd class="text-gray-800" data-ringkasan="lainnya"><?= $daftarTeks($ringkasanMenu['lainnya']) ?></dd>
                    <dt class="font-semibold text-gray-900">Menu bawah ponsel</dt>
                    <dd class="text-gray-800" data-ringkasan="bawah">Butir Cek menuju <?= esc($ringkasanMenu['bawah']) ?></dd>
                </dl>
            </div>

            <fieldset class="min-w-0">
                <legend class="text-base font-bold text-gray-900">Tombol</legend>
                <p class="mb-4 mt-1 text-sm text-gray-600">
                    Tombol yang halamannya belum dinyalakan tidak tampil di situs. Label pengganti hanya dipakai bila tombolnya dipilih, bukan Otomatis.
                    Kosongkan label untuk memakai label bawaan.
                </p>
                <div class="grid gap-6 lg:grid-cols-3">
                    <div class="space-y-3">
                        <?= $pilihanTombol('tombol_kepala', 'Tombol kanan kepala', 'Tampil di kanan kepala halaman dan di menu samping ponsel. Selama pendaftaran dibuka, tombol Daftar tetap ada di sebelahnya.') ?>
                        <?= $kotak('label_tombol_kepala', 'Label tombol kepala', '', ['label_tombol_kepala' => $pilihanMenu['label_kepala']], $galat, 0, ['maxlength' => (string) TombolMenuPublik::BATAS_LABEL]) ?>
                    </div>
                    <div class="space-y-3">
                        <?= $pilihanTombol('tombol_hero', 'Tombol utama pembuka', 'Tombol oranye bergaya sapuan kuas di bagian pembuka halaman depan.') ?>
                        <?= $kotak('label_tombol_hero', 'Label tombol utama pembuka', '', ['label_tombol_hero' => $pilihanMenu['label_hero']], $galat, 0, ['maxlength' => (string) TombolMenuPublik::BATAS_LABEL]) ?>
                    </div>
                    <div class="space-y-3">
                        <?= $pilihanTombol('tombol_hero_kedua', 'Tombol kedua pembuka', 'Tombol putih di sebelah tombol utama. Bila sama dengan tombol utama, tidak ditulis dua kali.') ?>
                        <?= $kotak('label_tombol_hero_kedua', 'Label tombol kedua pembuka', '', ['label_tombol_hero_kedua' => $pilihanMenu['label_hero_kedua']], $galat, 0, ['maxlength' => (string) TombolMenuPublik::BATAS_LABEL]) ?>
                    </div>
                </div>
                <p class="mt-3 text-sm text-gray-600">Saat mode arsip menyala, bagian pembuka tetap memakai tombol arsip: Hasil lomba, Klasemen sekolah, Galeri, dan Ringkasan.</p>
            </fieldset>

            <fieldset class="min-w-0">
                <legend class="text-base font-bold text-gray-900">Butir menu</legend>
                <p class="mb-4 mt-1 text-sm text-gray-600">
                    Menu utama tampil di kiri kepala halaman pada layar komputer, paling banyak <?= TombolMenuPublik::BATAS_UTAMA ?> butir termasuk Beranda; selebihnya pindah ke Lainnya.
                    Di ponsel, semua butir ada di menu samping. Bagikan, notifikasi, dan Pasang aplikasi berupa tombol, jadi hanya bisa di Lainnya.
                    Bagikan di menu bawah ponsel, Masuk panitia, dan media sosial di kaki halaman tetap ada.
                </p>
                <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                    <table class="w-full text-start text-sm" data-tabel-butir-menu>
                        <thead class="bg-gray-50 text-gray-700">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-start font-semibold">Butir</th>
                                <th scope="col" class="px-4 py-3 text-start font-semibold">Tempat</th>
                                <th scope="col" class="px-4 py-3 text-start font-semibold">Sekarang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach (TombolMenuPublik::MENU as $kunciMenu => $dataMenu) : ?>
                                <?php
                                $tempatDipilih  = $pilihanMenu['menu'][$kunciMenu] ?? TombolMenuPublik::OTOMATIS;
                                $tempatSekarang = $aturanMenu->tempat()[$kunciMenu];
                                $hidupMenu      = $aturanMenu->hidup($kunciMenu);
                                ?>
                                <tr data-butir-menu="<?= esc($kunciMenu, 'attr') ?>">
                                    <th scope="row" class="px-4 py-2 text-start font-semibold text-gray-900">
                                        <label for="menu_<?= esc($kunciMenu, 'attr') ?>"><?= esc($dataMenu['label']) ?></label>
                                    </th>
                                    <td class="min-w-44 px-4 py-2">
                                        <select class="<?= kelas_isian() ?>" id="menu_<?= esc($kunciMenu, 'attr') ?>" name="menu_<?= esc($kunciMenu, 'attr') ?>">
                                            <?php foreach (TombolMenuPublik::TEMPAT as $kodeTempat => $labelTempat) : ?>
                                                <?php if ($kodeTempat === TombolMenuPublik::UTAMA && $dataMenu['tombol']) : ?>
                                                    <?php continue ?>
                                                <?php endif ?>
                                                <option value="<?= esc($kodeTempat, 'attr') ?>"<?= $tempatDipilih === $kodeTempat ? ' selected' : '' ?>><?= esc($labelTempat) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                    </td>
                                    <td class="px-4 py-2 text-gray-700" data-tempat-sekarang="<?= esc($tempatSekarang, 'attr') ?>">
                                        <?= esc(TombolMenuPublik::TEMPAT[$tempatSekarang]) ?>
                                        <?php if (! $hidupMenu && $dataMenu['mati'] !== '') : ?>
                                            <span class="block text-xs text-gray-600">Tidak tampil: <?= esc($dataMenu['mati']) ?></span>
                                        <?php elseif ($tempatDipilih === TombolMenuPublik::OTOMATIS && in_array($kunciMenu, $kodeKepala, true)) : ?>
                                            <span class="block text-xs text-gray-600">Sudah tampil sebagai tombol kepala</span>
                                        <?php endif ?>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </fieldset>
        </section>
        <?php // ---------- Akhir tombol dan menu ---------- ?>

        <section id="tombol-wa" class="<?= $kartu ?> min-w-0" aria-labelledby="judul-wa">
            <h2 id="judul-wa" class="mb-4 text-lg font-bold text-gray-900">Tombol WA</h2>
            <div class="grid gap-4 xl:grid-cols-3">
                <?= $kotak('nomor_wa_tanya', 'Nomor WA tanya admin', 'Nomor yang dihubungi lewat tombol "Tanya admin", misalnya 0812-3456-7890.', $isian, $galat, 0, ['inputmode' => 'tel', 'autocomplete' => 'off']) ?>
                <?= $kotak('pesan_tanya', 'Pesan tanya admin', 'Pesan yang sudah terketik saat pengunjung menekan "Tanya admin". Pengunjung masih bisa mengubahnya sebelum dikirim.', $isian, $galat, 4, ['maxlength' => '1000']) ?>
                <?= $kotak('pesan_bagikan', 'Pesan bagikan', 'Pesan yang dibagikan lewat tombol "Bagikan ke WA". Tulis juga alamat web pendaftaran supaya penerima bisa langsung membukanya.', $isian, $galat, 4, ['maxlength' => '1000']) ?>
            </div>
        </section>
        <?php endif ?>

        <div class="flex flex-wrap gap-2">
            <?= komponen('tombol', ['label' => 'Simpan ' . mb_strtolower($pil->label($pilAktif)), 'tipe' => 'submit', 'ikon' => 'check']) ?>
        </div>
    </form>
    <?php endif ?>

    <?php if ($pilAktif === 'halaman') : ?>
        <?= $this->include('admin/pengaturan/_halaman_peserta') ?>
        <?= $this->include('admin/pengaturan/_halaman_jadwal') ?>
    <?php endif ?>

    <?php if ($pilAktif === 'carousel') : ?>
    <?php // Foto carousel pembuka (F9-03): tiap tindakan formulir sendiri, langsung tersimpan. ?>
    <section id="carousel" class="<?= $kartu ?>" aria-labelledby="judul-carousel">
        <h2 id="judul-carousel" class="text-lg font-bold text-gray-900">Foto carousel</h2>
        <p class="mb-4 mt-1 text-sm text-gray-600">
            Foto yang bergeser otomatis di bagian pembuka halaman depan, berurutan dari atas.
            Pilih foto mendatar tanpa tulisan. Format JPG, PNG, atau WEBP, paling besar <?= Unggahan::ukuranTeks(Unggahan::BATAS_GAMBAR) ?>.
            Paling banyak <?= CarouselHalamanDepan::BATAS ?> foto. Bila carousel kosong, gambar kepala yang tampil.
        </p>

        <?php if ($carousel === []) : ?>
            <p class="mb-4 text-sm text-gray-600" data-carousel-kosong>Belum ada foto di carousel.</p>
        <?php else : ?>
            <ol class="mb-6 grid gap-2" data-daftar-carousel>
                <?php foreach ($carousel as $i => $foto) : ?>
                    <?php $urutan = $i + 1; $alamatFoto = site_url('admin/pengaturan/halaman-depan/carousel/' . $urutan); ?>
                    <li class="flex flex-wrap items-center gap-3 rounded-xl border border-gray-200 p-2" data-foto-carousel="<?= $urutan ?>">
                        <span class="w-8 text-center font-semibold text-gray-600"><?= $urutan ?></span>
                        <?php if ($foto['ada']) : ?>
                            <img src="<?= esc(base_url($foto['berkas']), 'attr') ?>" alt="" class="h-[85px] w-32 rounded-lg object-cover" width="128" height="85" loading="lazy">
                        <?php else : ?>
                            <?= komponen('lencana', ['label' => 'Berkas hilang', 'warna' => 'kuning', 'ikon' => 'triangle-alert']) ?>
                        <?php endif ?>
                        <span class="min-w-0 flex-1 break-words text-sm text-gray-900"><?= $foto['keterangan'] !== '' ? esc($foto['keterangan']) : '<span class="text-gray-600">Tanpa keterangan</span>' ?></span>
                        <span class="flex flex-wrap gap-1">
                            <?php foreach (['naik' => ['arrow-up', 'Naikkan'], 'turun' => ['arrow-down', 'Turunkan']] as $arah => [$ikonArah, $labelArah]) : ?>
                                <?php if (($arah === 'naik' && $i > 0) || ($arah === 'turun' && $i < count($carousel) - 1)) : ?>
                                    <form action="<?= $alamatFoto . '/' . $arah ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="berkas" value="<?= esc($foto['berkas'], 'attr') ?>">
                                        <?= komponen('tombol', ['labelHtml' => '<span class="sr-only">' . $labelArah . ' foto ' . $urutan . '</span>', 'ikon' => $ikonArah, 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'kelas' => 'min-w-11']) ?>
                                    </form>
                                <?php endif ?>
                            <?php endforeach ?>
                            <form action="<?= $alamatFoto ?>/hapus" method="post"
                                data-konfirmasi="Foto ini dihapus dari carousel dan dari server, dan tidak bisa dikembalikan."
                                data-konfirmasi-judul="Hapus foto?" data-konfirmasi-tombol="Hapus foto">
                                <?= csrf_field() ?>
                                <input type="hidden" name="berkas" value="<?= esc($foto['berkas'], 'attr') ?>">
                                <?= komponen('tombol', ['labelHtml' => 'Hapus<span class="sr-only"> foto ' . $urutan . '</span>', 'ikon' => 'trash-2', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ukuran' => 'kecil']) ?>
                            </form>
                        </span>
                    </li>
                <?php endforeach ?>
            </ol>
        <?php endif ?>

        <?php if (count($carousel) < CarouselHalamanDepan::BATAS) : ?>
            <form action="<?= site_url('admin/pengaturan/halaman-depan/carousel') ?>" method="post" enctype="multipart/form-data" class="grid items-start gap-4 md:grid-cols-12" data-tambah-carousel>
                <?= csrf_field() ?>
                <div class="min-w-0 md:col-span-5">
                    <label for="foto-carousel" class="<?= kelas_label() ?>">Foto baru</label>
                    <input type="file" class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-white text-sm text-gray-900 file:me-3 file:min-h-11 file:border-0 file:bg-gray-100 file:px-4 file:font-semibold file:text-gray-900 hover:file:bg-gray-200" id="foto-carousel" name="foto" accept="image/jpeg,image/png,image/webp" data-ukuran-maksimal="<?= Unggahan::BATAS_GAMBAR ?>" required>
                </div>
                <div class="min-w-0 md:col-span-5">
                    <label for="keterangan-carousel" class="<?= kelas_label() ?>">Keterangan foto</label>
                    <input type="text" class="<?= kelas_isian() ?>" id="keterangan-carousel" name="keterangan" maxlength="<?= CarouselHalamanDepan::BATAS_KETERANGAN ?>" aria-describedby="keterangan-carousel-bantuan">
                    <p id="keterangan-carousel-bantuan" class="mt-1.5 text-sm text-gray-600">Gambarkan isi foto dalam kalimat singkat untuk pembaca layar, misalnya "Atlet melempar lembing".</p>
                </div>
                <div class="md:col-span-2 md:pt-7">
                    <?= komponen('tombol', ['label' => 'Tambah foto', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'plus', 'blok' => true]) ?>
                </div>
            </form>
        <?php endif ?>
    </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/admin-pengaturan-halaman-depan.js') ?>"></script>
<?= $this->endSection() ?>
