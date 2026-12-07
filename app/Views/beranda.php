<?php
/**
 * Halaman depan (tata letak baru `publik_tw`, F9-03). Hanya menyusun bagian;
 * isi tiap bagian ada di potongan `app/Views/beranda/`. Urutan bagian lama
 * mengikuti K42; bagian baru (angka acara, hasil) disisipkan sesudah jadwal.
 *
 * | Potongan       | Bagian                                                     | `id` jangkar |
 * |----------------|------------------------------------------------------------|--------------|
 * | `_kepala.php`  | Pembuka (K81): judul, info acara, keadaan, dua tombol,     | `pembuka`    |
 * |                | carousel foto, dan deret kartu kelompok umur               |              |
 * | `_tahap.php`   | Tahap berikutnya setelah pendaftaran ditutup (F12-04)      | `tahap-berikutnya` |
 * | `_lomba.php`   | Kelompok umur, nomor lomba, biaya                          | `lomba`      |
 * | `_tokoh.php`   | "Our Athletes": kartu atlet acak bergeser dua baris, angka | `atlet`      |
 * |                | ringkas, dan tokoh G10-01 (F13-09, F14-06, K245)           |              |
 * | `_jadwal.php`  | Jadwal                                                     | `jadwal`     |
 * | `_angka.php`   | Angka acara dari pendaftaran terverifikasi (bila sudah ada)| `angka`      |
 * | `_hasil.php`   | Hasil terbaru dan juara umum (bila sudah ada yang terbit)  | `hasil`      |
 * | `_unduhan.php` | Unduhan                                                    | `unduhan`    |
 * | `_lokasi.php`  | Alamat dan peta Google Maps (bila alamat embed diisi)      | `lokasi`     |
 * | `_kontak.php`  | Narahubung, media sosial, tombol WA                        | `kontak`     |
 *
 * Saat sakelar "Tampilkan hasil di atas (hari lomba)" menyala, `_hasil.php`
 * pindah tepat di bawah pembuka (K143). Sesudah hasil ada kartu ajakan pasang
 * aplikasi `tata_letak/_ajakan_aplikasi` (F13-09, K227).
 *
 * Mode arsip (F15-03, `$arsip`): pembuka berisi ucapan terima kasih dan
 * tautan besar ke Hasil, Klasemen, Galeri, dan Ringkasan; `_hasil.php`
 * (juara umum per jenjang) tepat di bawah pembuka; `_tahap.php`,
 * `_jadwal.php`, biaya di `_lomba.php`, dan jendela keputusan panitia tidak
 * ditulis. Mematikan sakelar mengembalikan susunan biasa.
 *
 * Footer ada di tata letak publik (`IsiHalamanDepan::kaki()`). Semua data
 * dari `BerandaController` (lihat `IsiHalamanDepan` untuk bentuk lariknya).
 *
 * @var CodeIgniter\View\View                       $this
 * @var array<string, string>                       $acara
 * @var array<string, mixed>                        $tampilan
 * @var App\Libraries\BukaTutupPendaftaran          $bukaTutup
 * @var list<array<string, mixed>>                  $tombol
 * @var list<array<string, mixed>>                  $kelompokUmur
 * @var bool                                        $tampilkanBiaya
 * @var list<array<string, mixed>>                  $jadwal
 * @var list<array<string, mixed>>                  $unduhan
 * @var list<array<string, string>>                 $narahubung
 * @var list<array<string, string>>                 $mediaSosial
 * @var string|null                                 $waTanya
 * @var string                                      $waBagikan
 * @var list<array<string, mixed>>                  $carousel
 * @var array<string, mixed>|null                   $angka
 * @var array<string, mixed>|null                   $atlet        "Our Athletes" (`IsiHalamanDepan::gelembungAtlet()`, F13-09, F14-06)
 * @var array<string, mixed>|null                   $hasilTerbaru
 * @var list<array<string, mixed>>                  $faq
 * @var bool                                        $hasilDiAtas  sakelar hari lomba: hasil tepat di bawah pembuka (K143)
 * @var list<array<string, mixed>>                  $tahap        tahap setelah pendaftaran ditutup (F12-04)
 * @var string|null                                 $waPanitia    alamat WA panitia untuk jendela keputusan K200
 * @var bool                                        $arsip        mode arsip menyala (F15-03)
 * @var string|null                                 $ucapanArsip  ucapan terima kasih (HTML aman), null bila mode arsip mati
 *
 * Jendela "Keputusan resmi panitia" (K200, `tata_letak/_jendela_keputusan`)
 * tampil sekali per jam per pengunjung (K226) selama pendaftaran tidak sedang
 * disiapkan dan jendelanya aktif di Pengaturan > Pengumuman (K235).
 */
?>
<?= $this->extend('tata_letak/publik_tw') ?>

<?= $this->section('judul') ?><?= esc(trim($acara['nama'] . ' ' . $acara['seri_tahun'])) ?><?= $this->endSection() ?>

<?php // Huruf judul pembuka (Barlow Condensed 800 miring, F10-05) tampil di layar pertama. ?>
<?= $this->section('preload') ?>
<link rel="preload" href="<?= base_url('aset/vendor/barlow-condensed/barlow-condensed-latin-800-italic.woff2') ?>" as="font" type="font/woff2" crossorigin>
<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<?php $hasilDiAtas = $hasilDiAtas || $arsip; ?>
<?= view('beranda/_kepala', ['acara' => $acara, 'tampilan' => $tampilan, 'bukaTutup' => $bukaTutup, 'tombol' => $tombol, 'kelompokUmur' => $kelompokUmur, 'carousel' => $carousel, 'ucapanArsip' => $ucapanArsip], ['saveData' => false]) ?>
<?php if ($hasilDiAtas) : ?>
    <?= view('beranda/_hasil', ['hasilTerbaru' => $hasilTerbaru, 'arsip' => $arsip], ['saveData' => false]) ?>
<?php endif ?>
<?php if (! $arsip) : ?>
    <?= view('beranda/_tahap', ['bukaTutup' => $bukaTutup, 'tahap' => $tahap], ['saveData' => false]) ?>
<?php endif ?>
<?= view('beranda/_lomba', ['kelompokUmur' => $kelompokUmur, 'tampilkanBiaya' => $tampilkanBiaya, 'ditutup' => ! $arsip && $bukaTutup->keadaan() === App\Libraries\BukaTutupPendaftaran::DITUTUP, 'arsip' => $arsip], ['saveData' => false]) ?>
<?= view('beranda/_tokoh', ['atlet' => $atlet], ['saveData' => false]) ?>
<?php if (! $arsip) : ?>
    <?= view('beranda/_jadwal', ['jadwal' => $jadwal], ['saveData' => false]) ?>
<?php endif ?>
<?= view('beranda/_angka', ['angka' => $angka, 'acara' => $acara], ['saveData' => false]) ?>
<?php if (! $hasilDiAtas) : ?>
    <?= view('beranda/_hasil', ['hasilTerbaru' => $hasilTerbaru], ['saveData' => false]) ?>
<?php endif ?>
<?php // Kartu ajakan pasang aplikasi (F13-09, K227), tampil bila peramban bisa memasangnya. ?>
<?= view('tata_letak/_ajakan_aplikasi', ['bungkus' => true], ['saveData' => false]) ?>
<?= view('beranda/_pemisah', [], ['saveData' => false]) ?>
<?= view('beranda/_faq', ['faq' => $faq], ['saveData' => false]) ?>
<?= view('beranda/_pemisah', [], ['saveData' => false]) ?>
<?= view('beranda/_unduhan', ['unduhan' => $unduhan], ['saveData' => false]) ?>
<?= view('beranda/_lokasi', ['tempat' => $acara['tempat']], ['saveData' => false]) ?>
<?= view('beranda/_kontak', ['narahubung' => $narahubung, 'mediaSosial' => $mediaSosial, 'waTanya' => $waTanya, 'waBagikan' => $waBagikan], ['saveData' => false]) ?>
<?php if (! $arsip && $bukaTutup->keadaan() !== App\Libraries\BukaTutupPendaftaran::DISIAPKAN && App\Libraries\Pengumuman\JendelaKeputusan::aktif()) : ?>
    <?= view('tata_letak/_jendela_keputusan', ['mode' => 'jam', 'wa' => $waPanitia], ['saveData' => false]) ?>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<?php if ($hasilTerbaru !== null) : ?>
    <script src="<?= aset('js/deret-tombol.js') ?>" defer></script>
<?php endif ?>
<?php if (count($carousel) > 1) : ?>
    <script src="<?= aset('js/carousel-beranda.js') ?>"></script>
<?php endif ?>
<script type="module" src="<?= aset('js/adegan-merek.js') ?>"></script>
<?php // Kartu atlet bergeser hanya bila ada dua baris (6 atlet atau lebih, F14-06). ?>
<?php if (count($atlet['baris'] ?? []) > 1) : ?>
    <script src="<?= aset('js/atlet-berjalan.js') ?>" defer></script>
<?php endif ?>
<?php if (! $arsip && $bukaTutup->keadaan() !== App\Libraries\BukaTutupPendaftaran::DISIAPKAN && App\Libraries\Pengumuman\JendelaKeputusan::aktif()) : ?>
    <script src="<?= aset('js/jendela-keputusan.js') ?>" defer></script>
<?php endif ?>
<?php if (App\Libraries\PetaLokasi::embed() !== '') : ?>
    <script src="<?= aset('js/peta-lokasi.js') ?>" defer></script>
<?php endif ?>
<?php if (App\Libraries\BerkasUnduhan::adaPratinjau($unduhan)) : ?>
    <script src="<?= aset('js/unduhan-pratinjau.js') ?>" defer></script>
<?php endif ?>
<?= $this->endSection() ?>
