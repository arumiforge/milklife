<?php
/**
 * Isian wasit satu babak (F13-02, K223), tata letak Tailwind `admin_tw`,
 * untuk admin dan akun wasit. Data dari `Admin\WasitController::babak()`.
 *
 * - Tiap heat satu blok yang bisa dibuka-tutup (Buka semua, Tutup semua,
 *   `aset/js/admin-juri.js`), berisi Foto lembar hasil heat itu (penampil
 *   foto di samping pada layar lebar), Pindai lembar, dan satu formulir.
 * - Foto lembar hasil (F17-45, K373, `[data-foto-hasil-seri]`): foto lembar
 *   juri heat itu, unggah foto (`admin/juri/_unggah_foto`, Ambil foto dan
 *   Pilih dari galeri, boleh beberapa) ke `admin/wasit/babak/<id>/foto`,
 *   Ganti dan Hapus (`admin/wasit/foto/<id>/...`) untuk foto unggahan
 *   sendiri (admin semua). Tersimpan sebagai foto lembar juri, jadi tampil
 *   juga di halaman Juri. Konfirmasi Hapus dan batas ukuran:
 *   `aset/js/konfirmasi.js`.
 * - Tiap atlet kartu ringkas (K239): kepala berisi nama lengkap dan sekolah
 *   di kiri, BIB di kanan (regu: nama regu dan sekolah, tanpa BIB). Kotak
 *   sesuai jenis nomor (`IsianWasit::kotakLapangan()`): nomor waktu
 *   lintasan, peringkat, dan kedatangan, lalu waktu dan keterangan satu
 *   baris; nomor jarak percobaan (tombol X), lalu peringkat, terbaik, dan
 *   keterangan satu baris; nomor poin dan multi-lomba (komponen di atas)
 *   peringkat, poin atau total, dan keterangan satu baris. Komponen
 *   Trilomba jarak (F17-11): kotak percobaan dengan tombol X seperti nomor
 *   jarak, baris poin di bawahnya, lalu total. Pasal DQ tidak
 *   diisi di sini. Kartu bernomor urut otomatis per heat (F13-12, K232).
 *   1 kartu per baris di ponsel, 2 di tablet, tabel di layar lebar (`lg`,
 *   F17-34); selama panel foto terbuka di samping, isian bergeser ke sisi
 *   lain (`data-panel-foto`).
 * - Simpan per heat (`IsianWasit::simpanSeri()`): `aset/js/admin-wasit.js`
 *   mengirimnya tanpa memuat ulang halaman, jadi isian heat lain tetap di
 *   layar; tanpa skrip formulir dikirim biasa. Hasil apa adanya (K197).
 *   Kiriman berhenti setelah 20 detik; isian yang belum tersimpan disalin ke
 *   peramban dan bisa dipulihkan (`[data-draf-seri]`, K237 butir 1).
 * - Cara start (F15-10, K272): kotak Lintasan hanya untuk Heat dan
 *   lintasan; pembungkus disebut Heat n atau Kelompok n, dan satu daftar
 *   (lapangan, start bersama satu kelompok) tanpa judul. Babak berperingkat
 *   gabungan (F17-07, K336: babak Heat dan lintasan atau start bersama yang
 *   dibagi lebih dari satu heat atau kelompok, termasuk Penyisihan): kotak
 *   Peringkat hanya dibaca (`[data-peringkat-otomatis]`), sistem menghitung
 *   peringkat dari prestasi semua heat setiap kali disimpan, dan jawaban
 *   simpan (`peringkat_babak`) memperbarui kotak Peringkat di semua heat.
 * - Istilah (F15-22, K273): nama nomor, KU, babak, judul kotak (Lintasan,
 *   Peringkat, Waktu, Prestasi, Poin), tulisan BIB, nama heat, dan kode
 *   keterangan memakai label web Pengaturan > Istilah; teks bantuan tetap.
 * - Isian laporan (F15-14), tidak wajib: kotak Angin per heat untuk nomor
 *   waktu Heat dan lintasan (`Angin::perHeat()`), kotak angin di bawah tiap
 *   percobaan Lompat Jauh (`Angin::perLompatan()`), dan Lompat Tinggi
 *   (`LompatTinggi::adalah()`, F17-49, K377): kepala kolom ketinggian berupa
 *   kotak sentimeter (`ketinggian_babak[]`, sebanyak `jumlah_ketinggian`
 *   nomor, `[data-kepala-tinggi]`) yang ikut tersimpan bersama heat; di
 *   ponsel tampil sebagai baris Ketinggian (cm) di atas kartu. Tiap atlet
 *   punya `percobaan_ketinggian` kotak per ketinggian (`[data-sel-tinggi]`,
 *   `ketinggian_sel[kolom][percobaan]`): ketuk untuk O, ketuk lagi untuk X,
 *   ketuk lagi untuk kosong; O tampil ○ dan X tampil ✕. Terbaik dan
 *   peringkat terisi sendiri (hitung mundur); peringkat boleh diubah.
 *   Kolom **Tanding ulang** (K400, `[data-sel-tanding-ulang]`,
 *   `hasil[id][tanding_ulang]`) sesudah Peringkat hanya tampil bila heat itu
 *   punya prestasi sama di peringkat 1–3 (`UrutPeringkat::usul()['ulang']`)
 *   atau tanding ulang tersimpan; kotaknya hanya bisa diisi di kartu yang
 *   sama itu: urutan hasil tanding ulang, 1 = terbaik. Skrip menampilkan,
 *   menyembunyikan, dan mengosongkannya selagi tanda O/X berubah.
 * - Bantu urut peringkat (F15-27, K299): tombol Isi peringkat dari prestasi
 *   di bawah tiap heat (`[data-isi-peringkat]`, tersembunyi sampai skrip
 *   jalan; tidak ada di babak berperingkat gabungan), tanda
 *   prestasi sama di kartu (`[data-tanda-sama]`), dan dialog peringkat
 *   berbeda sebelum simpan (`admin/_dialog_peringkat`). Logika di
 *   `aset/js/urut-peringkat.js`, sama dengan `UrutPeringkat`.
 * - Pindai lembar (F17-08, `PindaiLembar`): panel per heat
 *   (`[data-pindai-seri]`, tersembunyi sampai skrip jalan) untuk memotret
 *   atau memilih foto lembar rekap, atau memindai foto lembar juri heat itu.
 *   Jawaban hanya mengisi kotak di layar (bertanda `data-terpindai`) dan
 *   mendaftar baris yang tidak cocok; Simpan tetap ditekan wasit. Foto
 *   pindai tidak disimpan (`[data-pindai-tidak-disimpan]`, K373). Bila
 *   sambungan Sobat MilkLife belum lengkap, panel berisi pesannya.
 * - Cari atlet (F17-08, `[data-cari-atlet]`): menyaring kartu semua heat
 *   menurut BIB, nama, atau sekolah (`data-cari` di kartu) dan membuka heat
 *   yang memuatnya. Baris Lompat ke heat (`[data-lompat-heat]`).
 * - Ponsel 360 px (F17-08): kotak angka lebih tinggi dengan papan ketik
 *   angka (`inputmode`), bilah Simpan heat menempel di bawah di atas menu
 *   bawah, dan tautan Heat berikutnya di bilah itu.
 * - Isian wasit cepat (F17-34, K360): di ponsel satu atlet satu kartu
 *   selebar layar, kotak paling kecil 44 px, tombol Berikutnya di papan
 *   ketik (`enterkeyhint`); mulai `lg` kartu menjadi baris tabel seperti
 *   Excel: kepala kolom `[data-kepala-tabel]`, lebar sel tetap `$sel` di
 *   kepala dan baris, pembungkus kartu `lg:contents`, judul kotak hanya
 *   untuk pembaca layar, kolom Lintasan di depan BIB (`lg:-order-*`), bisa
 *   digeser ke samping bila lebih lebar dari layar. Kotak bertanda
 *   `data-kolom` untuk panah dan Enter (`admin-wasit.js`). Tombol X
 *   percobaan tidak ikut Tab (cukup ketik X). Prestasi angka saja diformat
 *   otomatis (`Prestasi::formatAngka()`). Pindai lembar memakai tombol Ambil
 *   foto dan Pilih dari galeri (`admin/juri/_pilih_foto`).
 * - Cetak lembar (K382, `[data-cetak-lembar]`): lembar juri babak ini
 *   (A4 atau F4, `admin/wasit/babak/<id>/pdf`) untuk admin dan wasit,
 *   setelah peserta dibagi ke heat.
 * - Navigasi (F15-34, `admin/juri/_navigasi_babak`): Kembali ke daftar
 *   dengan saringan yang dipakai dan Babak berikutnya di sesi yang sama;
 *   saringan daftar ikut terkirim (`kembali`) supaya simpan tanpa skrip
 *   tidak menghilangkannya.
 *
 * @var CodeIgniter\View\View $this
 * @var array<string, mixed>  $babak  `SeriLintasan::babak()`
 * @var array<int, array{peserta: list<array<string, mixed>>, foto: list<array<string, mixed>>, jam: string|null}> $seri `LembarJuri::heat()`
 * @var int|null              $buka    seri yang dibuka (`?seri=`)
 * @var array{seri: int, isian: array<int|string, mixed>, galat: array<int, string>}|null $kembali isian yang ditolak (tanpa skrip)
 * @var bool                  $admin   akun admin (tautan ke hasil nomor untuk Terbitkan, dan ke foto lembar juri)
 * @var array<int, string>    $anginSeri  angin tersimpan per heat (F15-14)
 * @var list<int>             $ketinggian daftar ketinggian Lompat Tinggi (F15-14)
 * @var string                $alamatDaftar daftar Isian wasit dengan saringan (F15-34)
 * @var string                $kueriDaftar  kueri saringan daftar, boleh kosong
 * @var array<string, mixed>|null $berikutnya babak berikutnya di sesi yang sama
 * @var string|null           $pindaiBelumSiap pesan bila Pindai lembar belum bisa dipakai (F17-08)
 * @var string                $peran   peran akun sesi (Ganti dan Hapus foto, F17-45)
 * @var int|null              $adminId akun sesi
 */

use App\Libraries\Hasil\Angin;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\FotoLembarJuri;
use App\Libraries\Hasil\IsianWasit;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\LompatTinggi;
use App\Libraries\Hasil\Percobaan;
use App\Libraries\Hasil\Peringkat;
use App\Libraries\Hasil\Prestasi;
use App\Libraries\Hasil\UnduhanSeri;
use App\Libraries\Hasil\UrutPeringkat;
use App\Libraries\Istilah;
use App\Libraries\Pendaftaran\Regu;

// ikon-sprite: printer chevron-down chevrons-up-down chevrons-down-up save trophy clipboard-pen users list-ordered rotate-ccw trash-2 arrow-down-wide-narrow triangle-alert scan-text camera search arrow-down
$nomor    = $babak['nomor'];
$jenis    = $nomor['jenis_hasil'];
$beregu   = $nomor['jenis'] === 'beregu';
$lintasan = $babak['aturan']['lintasan'];
$jadwal   = UnduhanSeri::jadwal($babak);
// Nama nomor, KU, dan babak dengan label web Istilah (F15-22).
$istilah  = ['babak' => Istilah::babak($babak['nama'])] + Istilah::nomor($nomor);
$komponen = $jenis === JenisHasil::MULTI ? $nomor['komponen'] : [];
// Komponen Trilomba jarak (F17-11): diisi per percobaan seperti nomor jarak, poinnya dari tabel skor.
$kJarak   = Percobaan::komponenJarak($nomor);
$bisaIsi  = $jenis !== JenisHasil::MULTI || $komponen !== [];
$tangan   = $jenis === JenisHasil::WAKTU && ! empty($nomor['waktu_tangan']);
// Kotak angka lapangan menurut jenis nomor (K239). Bila hanya peringkat, kotaknya ikut baris prestasi dan keterangan.
$cara     = $babak['aturan']['cara_start'] ?? null;
$lapangan = IsianWasit::kotakLapangan($jenis, $cara);
// Satu daftar tanpa judul pembungkus; selain itu "heat" atau "kelompok" (F15-10).
$satu     = LembarJuri::satuDaftar($babak);
$sebutanBagian = LembarJuri::sebutanSeri($babak);
$gabungan = (bool) ($babak['peringkat_gabungan'] ?? false);
$sebaris  = $lapangan === ['peringkat'];
// Isian laporan (F15-14).
$anginHeat  = Angin::perHeat($nomor);
$anginCoba  = Angin::perLompatan($nomor);
$tinggi     = LompatTinggi::adalah($nomor);
$anginSeri  ??= [];
$ketinggian ??= [];
// Format Lompat Tinggi (F17-49, K377): banyak kolom ketinggian dan kotak percobaan tiap ketinggian.
$cobaTinggi  = $tinggi ? LompatTinggi::percobaanKetinggian($nomor) : 0;
$jumlahKolom = $tinggi ? max(LompatTinggi::jumlahKetinggian($nomor), count($ketinggian)) : 0;
$tandaTampil = ['O' => '○', 'X' => '✕'];
$pertama  = null;

foreach ($seri as $n => $s) {
    $kosong = array_filter($s['peserta'], static fn (array $p): bool => $p['prestasi'] === null && $p['keterangan'] === null);
    if ($s['peserta'] !== [] && $kosong !== []) {
        $pertama = $n;
        break;
    }
}
$pertama ??= array_key_first($seri);
// Foto lembar hasil (F17-45, K373): admin semua foto, wasit foto unggahannya sendiri.
$ubahFoto = static fn (array $f): bool => FotoLembarJuri::bolehUbah($f, $peran ?? '', $adminId ?? null);

$petunjuk = match (true) {
    $tinggi                       => 'Lompat Tinggi: tulis ketinggian di kepala kolom dalam sentimeter, misalnya 110, dari yang terendah. Ketuk kotak percobaan: sekali O (berhasil), dua kali X (gagal), tiga kali kosong. Di papan ketik: O atau 0, X, dan Hapus untuk mengosongkan. Kosongkan ketinggian yang dilewati. Terbaik dan peringkat terisi sendiri; peringkat boleh diubah. Bila gagal ' . $cobaTinggi . ' kali tanpa berhasil, keterangan NM terisi sendiri saat disimpan.',
    $tangan                       => 'Waktu tangan: cukup ketik angkanya, angka terakhir persepuluh detik: 124 menjadi 12,4 dan 01051 menjadi 01\'05"1. Boleh juga diketik lengkap seperti 12,34; dibulatkan ke atas ke 0,1 detik saat tersimpan.',
    $jenis === JenisHasil::WAKTU => 'Cukup ketik angkanya, tanda dipasang sendiri: 1234 menjadi 12,34 dan 010510 menjadi 01\'05"10 (5 atau 6 angka dibaca menit). Boleh juga diketik lengkap seperti 12,34 atau 1:05,10. Waktu foto finis boleh sampai seperseribu detik, misalnya 12,345.',
    $jenis === JenisHasil::JARAK => 'Tulis jarak tiap percobaan dalam meter, misalnya 3,45, atau cukup 345. Tekan X untuk percobaan gagal; kosongkan percobaan yang tidak dilakukan. Prestasinya jarak sah terjauh; bila semua X, keterangan NM terisi sendiri.',
    $kJarak !== null              => 'Tulis jarak tiap percobaan dalam meter, misalnya 3,45, atau cukup 345. Tekan X untuk percobaan gagal; kosongkan percobaan yang tidak dilakukan. Jarak sah terjauh menjadi prestasi ' . $kJarak['nama'] . ', lalu poinnya dihitung dari tabel skor saat tersimpan. Bila semua X, keterangan NM terisi sendiri.',
    $jenis === JenisHasil::POIN  => 'Tulis poin akhir berupa angka bulat, misalnya 1250.',
    default                       => 'Tulis prestasi tiap komponen: waktu lari seperti 7,00 dan jarak dalam meter seperti 4,25. Poinnya dihitung dari tabel skor saat tersimpan.',
};
$isiApa = match ($jenis) {
    JenisHasil::WAKTU => in_array('lintasan', $lapangan, true) ? 'lintasan, peringkat, kedatangan, dan waktu' : 'peringkat, kedatangan, dan waktu',
    JenisHasil::JARAK => $tinggi ? 'ketinggian, O atau X tiap percobaan, dan peringkat' : 'tiap percobaan dan peringkat',
    JenisHasil::POIN  => 'peringkat dan poin',
    default           => $kJarak !== null ? 'tiap percobaan dan peringkat' : 'prestasi tiap komponen dan peringkat',
};

// Ponsel (F17-08): kotak angka lebih tinggi dan huruf lebih besar; `$kelasAngkaDasar` tanpa tinggi untuk kotak kecil.
$kelasAngkaDasar = 'block min-w-0 rounded-lg border border-gray-300 bg-white px-1 text-center font-bold text-gray-900 tabular-nums placeholder:font-normal placeholder:text-gray-400 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 aria-[invalid=true]:border-red-500 aria-[invalid=true]:bg-red-50 data-terpindai:border-primary-500 data-terpindai:bg-primary-50 data-terpindai:ring-2 data-terpindai:ring-primary-200';
$kelasAngka = 'h-12 w-full text-xl sm:h-11 sm:text-lg lg:h-9 lg:text-base ' . $kelasAngkaDasar;
$kelasTeks  = 'block h-12 w-full min-w-0 rounded-lg border border-gray-300 bg-white ps-2 pe-7 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 data-terpindai:border-primary-500 data-terpindai:bg-primary-50 data-terpindai:ring-2 data-terpindai:ring-primary-200 sm:h-11 sm:text-sm';
// Pilihan Keterangan di kartu; di tabel laptop lebih pendek (F17-34).
$kelasPilih = $kelasTeks . ' lg:h-9';
$kelasTampil = 'flex h-11 items-center justify-center rounded-lg bg-gray-100 px-1 text-base font-bold text-gray-900 tabular-nums lg:h-9';
// Judul kotak di kartu; di tabel laptop judulnya di kepala kolom, jadi hanya untuk pembaca layar.
$label      = 'block truncate text-xs font-semibold text-gray-600 lg:sr-only';
$judulKotak = ['lintasan' => CaraStart::label($lintasan ? 'Lintasan' : 'Urutan'), 'peringkat' => Istilah::web('peringkat'), 'urutan_tiba' => 'Kedatangan'];
$judulPrestasi = match (true) {
    $jenis === JenisHasil::WAKTU                    => Istilah::web('waktu') . ' (detik)',
    $jenis === JenisHasil::JARAK                    => 'Terbaik (m)',
    $jenis === JenisHasil::MULTI                    => 'Total',
    default                                         => Istilah::web('poin'),
};
// Lebar sel tabel laptop (F17-34, K360 butir 4): sama di kepala dan semua baris supaya kolomnya sejajar.
$sel = [
    'no'           => 'lg:w-8 lg:shrink-0',
    'lintasan'     => 'lg:w-16 lg:shrink-0',
    'bib'          => 'lg:w-16 lg:shrink-0',
    'nama'         => 'lg:w-0 lg:min-w-40 lg:flex-1',
    'peringkat'    => 'lg:w-16 lg:shrink-0',
    'tanding_ulang' => 'lg:w-20 lg:shrink-0',
    'urutan_tiba'  => 'lg:w-20 lg:shrink-0',
    'prestasi'     => 'lg:w-28 lg:shrink-0',
    'keterangan'   => 'lg:w-44 lg:shrink-0',
    'percobaan'    => 'lg:w-28 lg:shrink-0',
    // Satu kolom ketinggian selebar kotak percobaannya (K377).
    'tinggi'       => match ($cobaTinggi) {
        1       => 'lg:w-12 lg:shrink-0',
        2       => 'lg:w-20 lg:shrink-0',
        4       => 'lg:w-36 lg:shrink-0',
        5       => 'lg:w-44 lg:shrink-0',
        default => 'lg:w-28 lg:shrink-0',
    },
    'komponen'     => 'lg:w-28 lg:shrink-0',
];
// Satu kotak angka lapangan (lintasan, peringkat, kedatangan) di kartu.
// Babak berperingkat gabungan (F17-07, K336): peringkat dihitung sistem, kotaknya hanya dibaca.
// Di tabel laptop kolom Lintasan di depan BIB dan nama (`lg:-order-3`).
$kotakAngka = static fn (string $kotak, string $awal, string $dasar, string $isi): string => '<div class="min-w-0 ' . $sel[$kotak] . ($kotak === 'lintasan' ? ' lg:-order-3' : '') . '">'
    . '<label for="' . $awal . '-' . $kotak . '" class="' . $label . ' text-center">' . $judulKotak[$kotak] . '</label>'
    . '<input type="text" id="' . $awal . '-' . $kotak . '" name="' . $dasar . '[' . $kotak . ']" value="' . esc($isi, 'attr') . '" inputmode="numeric" pattern="[0-9]*" autocomplete="off" enterkeyhint="next" maxlength="3" placeholder="–" class="' . $kelasAngka . ($gabungan && $kotak === 'peringkat' ? ' bg-gray-100 read-only:bg-gray-100' : '') . '" data-isian-wasit="' . $kotak . '" data-kolom="' . $kotak . '"' . ($gabungan && $kotak === 'peringkat' ? ' readonly tabindex="-1" title="Dihitung sistem dari prestasi semua heat" data-peringkat-otomatis' : '') . '>'
    . '</div>';
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Wasit <?= esc($istilah['babak']) ?> <?= esc($istilah['nama']) ?> <?= esc($istilah['kelompok_umur']) ?><?= $this->endSection() ?>
<?php // Tindakan berulang hari lomba: galat tetap kotak di atas isi, bukan jendela (F16-06, K322). ?>
<?= $this->section('pesan_singkat') ?>1<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Isian wasit', 'alamat' => 'admin/wasit'], ['label' => $istilah['nama'] . ' ' . $istilah['kelompok_umur']], ['label' => $istilah['babak']]]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?php // Teks bantuan di Panduan kolom kanan (F18-05, K388 butir 5). Kolom kanan terlipat bawaan karena tabel isian lebar; tombol Panduan di kepala membukanya. ?>
<?= $this->section('kanan_lipat') ?>1<?= $this->endSection() ?>
<?= $this->section('kanan_panduan') ?>
<?= komponen('panduan', ['bagian' => array_values(array_filter([
    ['judul' => 'Cara mengisi', 'isi' => '<p>' . esc($satu
        ? 'Isi hasil dari lembar wasit: ' . $isiApa . ', lalu tekan Simpan isian di bawah daftar.'
        : 'Isi tiap ' . $sebutanBagian . ' dari lembar wasit: ' . $isiApa . ', lalu tekan Simpan di bawah ' . $sebutanBagian . ' itu.') . '</p>'],
    ['judul' => 'Mengetik prestasi', 'isi' => '<p>' . esc($petunjuk) . '</p>'],
    $gabungan ? null : ['judul' => 'Peringkat', 'isi' => '<p>' . esc('Tombol Isi peringkat dari prestasi membantu mengurutkan peringkat dari ' . ($jenis === JenisHasil::WAKTU ? 'waktu' : 'prestasi') . ' yang sudah diisi. Periksa hasilnya: peringkat yang disimpan adalah keputusan wasit dan boleh diubah.') . '</p>'],
    ['judul' => 'Keterangan', 'isi' => '<p>' . esc(implode(' ', array_filter([
        'Pilih DNS, DNF, atau DQ untuk peserta yang tidak start, tidak finis, atau didiskualifikasi.',
        Percobaan::dipakai($nomor) ? 'Pilih r bila peserta mundur: prestasi sebelum mundur tetap dinilai.' : '',
        $anginHeat ? 'Angin tiap heat boleh diisi untuk laporan, misalnya +1,2 atau -0,7, atau NWI bila tidak terukur.' : '',
        $anginCoba ? 'Angin tiap lompatan boleh diisi di bawah percobaannya, misalnya +1,2 atau -0,7, atau NWI.' : '',
    ]))) . '</p>'],
]))]) ?>
<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="group/wasit space-y-4 p-4 sm:px-6 sm:py-4 lg:data-[panel-foto=kanan]:pe-[calc(42vw+2rem)] lg:data-[panel-foto=kiri]:ps-[calc(42vw-16rem)]" data-halaman-wasit data-ruang-penampil data-panel-foto="tutup" data-jenis-hasil="<?= esc($jenis, 'attr') ?>" data-waktu-tangan="<?= $tangan ? '1' : '0' ?>" data-gabungan="<?= $gabungan ? '1' : '0' ?>">

    <?= view('admin/juri/_navigasi_babak', ['alamat' => 'admin/wasit', 'alamatDaftar' => $alamatDaftar ?? site_url('admin/wasit'), 'kueriDaftar' => $kueriDaftar ?? '', 'berikutnya' => $berikutnya ?? null], ['saveData' => false]) ?>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-babak-wasit">
        <h2 id="judul-babak-wasit" class="text-lg font-bold break-words text-gray-900"><?= esc(JadwalPertandingan::awalanAcara($babak['nomor_acara'])) ?><?= esc($istilah['nama']) ?> <?= esc($istilah['kelompok_umur']) ?> · <?= esc($istilah['babak']) ?></h2>
        <p class="text-sm text-gray-600"><?= $jadwal === '' ? 'Jadwal menyusul' : esc($jadwal) ?> · <?= $babak['peserta'] ?> <?= $beregu ? 'regu' : 'peserta' ?></p>
        <?php if ($gabungan) : ?>
            <p class="mt-3 flex items-start gap-1.5 rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm text-gray-800" data-peringkat-gabungan>
                <?= ikon('list-ordered', 'mt-0.5 size-4 shrink-0') ?>
                <span>Peringkat gabungan semua <?= esc($sebutanBagian) ?>: babak ini dibagi <?= (int) $babak['jumlah_seri'] ?> <?= esc($sebutanBagian) ?>. Peringkat dihitung sistem dari <?= $jenis === JenisHasil::WAKTU ? 'waktu' : 'prestasi' ?> semua <?= esc($sebutanBagian) ?> setiap kali disimpan, bukan per <?= esc($sebutanBagian) ?>, jadi kotak <?= esc(Istilah::web('peringkat')) ?> hanya dibaca. Isi <?= $jenis === JenisHasil::WAKTU ? 'waktu, kedatangan,' : 'prestasi' ?> dan keterangan saja.<?php if ($admin) : ?> <a href="<?= site_url('admin/hasil/babak/' . $babak['id'] . '/semua') ?>" class="font-semibold text-primary-700 underline">Lihat semua hasil urut terbaik</a>.<?php endif ?></span>
            </p>
        <?php endif ?>
        <?php if ($admin || $babak['dibagi'] > 0) : ?>
            <div class="mt-3 flex flex-wrap gap-2">
                <?php // Cetak lembar juri langsung dari sini, tanpa lewat halaman Juri (K382). ?>
                <?php if ($babak['dibagi'] > 0) : ?>
                    <?= komponen('tombol_pdf', ['href' => site_url('admin/wasit/babak/' . $babak['id'] . '/pdf'), 'tombol' => ['label' => 'Cetak lembar', 'varian' => 'kedua', 'ikon' => 'printer', 'atribut' => ['target' => '_blank', 'rel' => 'noopener', 'data-cetak-lembar' => '1']]]) ?>
                <?php endif ?>
                <?php if ($admin) : ?>
                    <?= komponen('tombol', ['label' => 'Hasil dan Terbitkan', 'href' => site_url('admin/hasil/nomor/' . $nomor['id']), 'varian' => 'kedua', 'ikon' => 'trophy']) ?>
                    <?= komponen('tombol', ['label' => 'Foto lembar juri', 'href' => site_url('admin/juri/babak/' . $babak['id']), 'varian' => 'kedua', 'ikon' => 'clipboard-pen']) ?>
                <?php endif ?>
            </div>
        <?php endif ?>
        <?php if (! $bisaIsi) : ?>
            <div class="mt-3"><?= komponen('peringatan', ['jenis' => 'peringatan', 'judul' => 'Tabel skor belum dipilih', 'isi' => 'Nomor ini belum punya tabel skor, jadi hasilnya belum bisa diisi. ' . ($admin ? 'Pilih tabel skor dan komponennya di Pengaturan &gt; Nomor lomba.' : 'Minta admin panitia memilih tabel skornya.')]) ?></div>
        <?php endif ?>
    </section>

    <?php if ($seri === []) : ?>
        <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'users', 'judul' => 'Belum ada peserta', 'teks' => $admin ? 'Babak ini belum punya peserta. Atur pesertanya di halaman hasil babak atau di Heat dan lintasan.' : 'Babak ini belum punya peserta. Minta admin panitia mengatur pesertanya, lalu muat ulang halaman ini.']) ?>
    <?php else : ?>
        <?php if (count($seri) > 0) : ?>
            <section class="space-y-3 rounded-2xl border border-gray-200 bg-white p-3 shadow-lembut sm:p-4" aria-label="Cari atlet dan lompat ke heat" data-cari-atlet-blok hidden>
                <div>
                    <label for="cari-atlet" class="block text-sm font-semibold text-gray-700">Cari atlet</label>
                    <div class="relative mt-1">
                        <?= ikon('search', 'pointer-events-none absolute start-3 top-1/2 size-5 -translate-y-1/2 text-gray-400') ?>
                        <input type="search" id="cari-atlet" autocomplete="off" enterkeyhint="search" placeholder="BIB, nama, atau sekolah" class="block h-12 w-full rounded-lg border border-gray-300 bg-white ps-10 pe-3 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:h-11 sm:text-sm" data-cari-atlet aria-describedby="cari-atlet-hasil">
                    </div>
                    <p id="cari-atlet-hasil" class="mt-1 text-sm text-gray-600" role="status" aria-live="polite" data-cari-atlet-hasil>Menyaring kartu di semua <?= esc($sebutanBagian) ?> dan membuka <?= esc($sebutanBagian) ?> yang memuatnya.</p>
                </div>
                <?php if (count($seri) > 1) : ?>
                    <nav aria-label="Lompat ke <?= esc($sebutanBagian, 'attr') ?>">
                        <ul class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1" data-lompat-heat>
                            <?php foreach (array_keys($seri) as $n) : ?>
                                <li class="shrink-0"><a href="#seri-<?= $n ?>" class="inline-flex min-h-11 items-center rounded-full border border-gray-300 bg-white px-3 text-sm font-semibold whitespace-nowrap text-gray-800 hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600" data-lompat-ke="<?= $n ?>"><?= esc($n === 0 ? 'Belum dibagi' : LembarJuri::namaSeri($babak, $n)) ?></a></li>
                            <?php endforeach ?>
                        </ul>
                    </nav>
                <?php endif ?>
            </section>
        <?php endif ?>

        <div class="flex flex-wrap gap-2" data-tombol-blok hidden>
            <?= komponen('tombol', ['label' => 'Buka semua', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'chevrons-up-down', 'atribut' => ['data-buka-semua' => '1']]) ?>
            <?= komponen('tombol', ['label' => 'Tutup semua', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'chevrons-down-up', 'atribut' => ['data-tutup-semua' => '1']]) ?>
        </div>

        <?php foreach ($seri as $n => $s) : ?>
            <?php
            $nama    = LembarJuri::namaSeri($babak, $n);
            $sebutan = match (true) {
                $n === 0 => 'peserta yang belum dibagi ke heat',
                $satu    => 'babak ini',
                default  => mb_strtolower($nama),
            };
            // Satu daftar: tanpa judul pembungkus, kepala blok berisi jumlah peserta.
            $judulBlok = $n !== 0 && $satu ? null : $nama;
            $ulang   = $kembali !== null && $kembali['seri'] === $n ? $kembali : null;
            $terbuka = $ulang !== null || ($buka === null ? $n === $pertama : $buka === $n);
            $terisi  = count(array_filter($s['peserta'], static fn (array $p): bool => $p['prestasi'] !== null || $p['keterangan'] !== null));
            ?>
            <details id="seri-<?= $n ?>" class="group/seri scroll-mt-20 rounded-2xl border border-gray-200 bg-white shadow-lembut" data-blok-seri="<?= $n ?>"<?= $terbuka ? ' open' : '' ?>>
                <summary class="lipat flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2.5 sm:px-5">
                    <span>
                        <span class="block text-lg font-bold text-gray-900" data-judul-blok="<?= $judulBlok === null ? '' : esc($judulBlok, 'attr') ?>"><?= $judulBlok === null ? count($s['peserta']) . ' ' . ($beregu ? 'regu' : 'peserta') : esc($judulBlok) ?><?= $s['jam'] === null ? '' : ' · ' . esc(jam_id($s['jam'])) ?></span>
                        <span class="block text-sm text-gray-600"><span data-terisi-seri><?= $terisi ?>/<?= count($s['peserta']) ?> terisi</span> · <?= count($s['foto']) ?> foto lembar</span>
                    </span>
                    <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open/seri:rotate-180') ?>
                </summary>
                <div class="space-y-4 border-t border-gray-100 p-3 sm:p-4">
                    <?php // Foto lembar hasil (F17-45, K373): disimpan sebagai foto lembar juri heat ini, terpisah dari Pindai lembar. ?>
                    <section class="space-y-3" aria-labelledby="foto-hasil-<?= $n ?>-judul" data-foto-hasil-seri="<?= $n ?>">
                        <div>
                            <h3 id="foto-hasil-<?= $n ?>-judul" class="flex items-center gap-1.5 text-sm font-bold tracking-wide text-gray-700 uppercase"><?= ikon('image', 'size-4 shrink-0') ?>Foto lembar hasil</h3>
                            <p class="mt-1 text-sm text-gray-600">Foto lembar <?= esc($sebutan) ?> yang disimpan, tampil juga di halaman Juri.</p>
                        </div>
                        <?= view('admin/juri/_foto_seri', ['foto' => $s['foto'], 'judul' => $nama, 'galeri' => 'seri-' . $n, 'ubah' => $ubahFoto, 'alamat' => 'admin/wasit'], ['saveData' => false]) ?>
                        <?= view('admin/juri/_unggah_foto', [
                            'alamat'      => 'admin/wasit',
                            'babakId'     => $babak['id'],
                            'seri'        => $n,
                            'judul'       => 'Ambil atau pilih foto lembar hasil ' . $sebutan,
                            'label'       => $judulBlok === null ? 'lembar hasil' : mb_strtolower($nama),
                            'kueriDaftar' => $kueriDaftar ?? '',
                        ], ['saveData' => false]) ?>
                    </section>

                    <?php if ($s['peserta'] !== [] && $bisaIsi) : ?>
                        <?php // Pindai lembar (F17-08): tersembunyi tanpa skrip. ?>
                        <div class="rounded-xl border border-primary-200 bg-primary-50 p-3" role="region" aria-labelledby="pindai-<?= $n ?>-judul" data-pindai-seri="<?= $n ?>" hidden>
                            <h3 id="pindai-<?= $n ?>-judul" class="flex items-center gap-1.5 text-sm font-bold text-gray-900"><?= ikon('scan-text', 'size-4 shrink-0 text-primary-700') ?>Pindai lembar</h3>
                            <?php if (($pindaiBelumSiap ?? null) !== null) : ?>
                                <p class="mt-1 text-sm text-gray-700" data-pindai-belum-siap><?= esc($pindaiBelumSiap) ?></p>
                            <?php else : ?>
                                <p class="mt-1 text-sm text-gray-700">Ambil foto atau pilih foto lembar rekap <?= esc($sebutan) ?><?= $s['foto'] === [] ? '' : ', atau pindai foto lembar hasil di atas' ?>. Hasilnya hanya mengisi kotak di layar; periksa dengan lembarnya, lalu tekan Simpan.</p>
                                <p class="mt-1 text-sm font-semibold text-gray-800" data-pindai-tidak-disimpan data-tanpa-ringkas>Foto pindai tidak disimpan. Untuk menyimpan foto, pakai Foto lembar hasil di atas.</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <?= view('admin/juri/_pilih_foto', ['id' => 'pindai-' . $n, 'atribut' => ['data-pindai-berkas' => ''], 'label' => 'untuk dipindai'], ['saveData' => false]) ?>
                                    <?php foreach ($s['foto'] as $i => $f) : ?>
                                        <?= komponen('tombol', ['label' => 'Pindai foto ' . ($i + 1), 'varian' => 'kedua', 'ikon' => 'scan-text', 'atribut' => ['data-pindai-foto' => (string) $f['id']]]) ?>
                                    <?php endforeach ?>
                                </div>
                                <p class="mt-2 text-sm font-semibold text-gray-700 empty:hidden data-[keadaan=galat]:text-red-700 data-[keadaan=terbaca]:text-primary-900" role="status" aria-live="polite" data-pindai-status></p>
                                <div class="mt-2 rounded-lg border border-yellow-200 bg-yellow-50 p-2 text-sm text-gray-800" data-pindai-tidak-cocok hidden>
                                    <p class="font-semibold">Baris lembar yang tidak cocok dengan kartu mana pun:</p>
                                    <ul class="mt-1 list-disc ps-5" data-pindai-daftar></ul>
                                    <p class="mt-1 text-xs text-gray-600">Isi kartunya sendiri dari lembar bila memang peserta <?= esc($sebutan) ?>.</p>
                                </div>
                            <?php endif ?>
                        </div>
                        <form action="<?= site_url('admin/wasit/babak/' . $babak['id']) ?>" method="post" novalidate class="space-y-3" data-form-seri="<?= $n ?>" data-babak="<?= $babak['id'] ?>" aria-label="Isian <?= esc($nama, 'attr') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="seri" value="<?= $n ?>">
                            <?php if (($kueriDaftar ?? '') !== '') : ?><input type="hidden" name="kembali" value="<?= esc('admin/wasit?' . $kueriDaftar, 'attr') ?>"><?php endif ?>
                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-yellow-200 bg-yellow-50 p-3" role="region" aria-labelledby="draf-<?= $n ?>-judul" data-draf-seri="<?= esc($sebutan, 'attr') ?>" hidden>
                                <p class="min-w-0 flex-1 basis-60 text-sm text-gray-800">
                                    <span id="draf-<?= $n ?>-judul" class="block font-bold text-gray-900">Ada isian yang belum tersimpan</span>
                                    <span data-draf-teks>Isian <?= esc($sebutan) ?> di perangkat ini belum terkirim ke server.</span>
                                </p>
                                <div class="flex flex-wrap gap-2">
                                    <?= komponen('tombol', ['label' => 'Pulihkan', 'ikon' => 'rotate-ccw', 'atribut' => ['data-draf-pulihkan' => '1']]) ?>
                                    <?= komponen('tombol', ['label' => 'Buang', 'varian' => 'kedua', 'ikon' => 'trash-2', 'atribut' => ['data-draf-buang' => '1']]) ?>
                                </div>
                            </div>
                            <?php if ($anginHeat && $n !== 0) : ?>
                                <?php $nilaiAngin = is_string($ulang['angin'] ?? null) ? $ulang['angin'] : ($anginSeri[$n] ?? ''); ?>
                                <div class="flex flex-wrap items-center gap-2">
                                    <label for="angin-<?= $n ?>" class="text-sm font-semibold text-gray-700">Angin <?= esc(mb_strtolower($nama)) ?> (m/s)</label>
                                    <input type="text" id="angin-<?= $n ?>" name="angin" value="<?= esc($nilaiAngin, 'attr') ?>" autocomplete="off" maxlength="5" placeholder="+1,2" class="<?= $kelasAngkaDasar ?> h-12 w-24 text-base sm:h-11" data-angin-seri aria-describedby="angin-<?= $n ?>-bantu">
                                    <span id="angin-<?= $n ?>-bantu" class="text-xs text-gray-600">Tidak wajib. Contoh +1,2, -0,7, atau NWI.</span>
                                </div>
                            <?php endif ?>
                            <?php
                            // Tabel di laptop (F17-34, K360 butir 4): kepala kolom selebar sel baris.
                            $jumlahCoba = max([0, ...array_map(static fn (array $p): int => count($p['percobaan_teks']), $s['peserta'])]);
                            $kolom      = [['No', 'no', '']];
                            if (in_array('lintasan', $lapangan, true)) {
                                $kolom[] = [$judulKotak['lintasan'], 'lintasan', 'lintasan'];
                            }
                            if (! $beregu) {
                                $kolom[] = [Istilah::web('bib'), 'bib', ''];
                            }
                            $kolom[] = [$beregu ? 'Regu' : 'Nama dan sekolah', 'nama', ''];
                            if (! $sebaris) {
                                foreach (array_diff($lapangan, ['lintasan']) as $k) {
                                    $kolom[] = [$judulKotak[$k], $k, $k];
                                }
                            }
                            // Kepala kolom Lompat Tinggi (K377): isian sentimeter; isian yang ditolak tampil lagi.
                            $kepalaTinggi = [];
                            for ($c = 0; $c < $jumlahKolom; $c++) {
                                $kepalaTinggi[$c] = is_array($ulang['ketinggian'] ?? null) ? (string) ($ulang['ketinggian'][$c] ?? '') : (isset($ketinggian[$c]) ? (string) $ketinggian[$c] : '');
                                $kolom[]          = ['Ketinggian ' . ($c + 1), 'tinggi', 't' . $c];
                            }
                            if (! $tinggi && ($jenis === JenisHasil::JARAK || $kJarak !== null)) {
                                for ($i = 0; $i < $jumlahCoba; $i++) {
                                    $kolom[] = ['P' . ($i + 1) . ($anginCoba ? ' · angin' : ''), 'percobaan', 'p' . $i];
                                }
                                if ($kJarak !== null) {
                                    $kolom[] = ['Poin', 'komponen', 'k-' . $kJarak['kode']];
                                }
                            } elseif ($jenis === JenisHasil::MULTI) {
                                foreach ($komponen as $k) {
                                    $kolom[] = [$k['nama'], 'komponen', 'k-' . $k['kode']];
                                }
                            }
                            if ($sebaris) {
                                $kolom[] = [$judulKotak['peringkat'], 'peringkat', 'peringkat'];
                            }
                            // Tanding ulang Lompat Tinggi (K400): tampil bila ada prestasi sama di peringkat 1–3.
                            $ulangSeri = $tinggi ? array_flip(UrutPeringkat::usul(array_column($s['peserta'], null, 'id'), JenisHasil::JARAK)['ulang']) : [];
                            $adaUlang  = $tinggi && ($ulangSeri !== [] || array_filter(array_column($s['peserta'], 'tanding_ulang')) !== []);
                            if ($tinggi) {
                                $kolom[] = ['Tanding ulang', 'tanding_ulang', 'tanding_ulang'];
                            }
                            $kolom[] = [$judulPrestasi, 'prestasi', 'prestasi'];
                            $kolom[] = ['Keterangan', 'keterangan', 'keterangan'];
                            ?>
                            <div class="lg:overflow-x-auto lg:rounded-xl lg:border lg:border-gray-200" data-tabel-wasit>
                                <div class="lg:min-w-max">
                                    <?php if ($tinggi) : ?>
                                        <?php // Lompat Tinggi (K377): kepala kolom berisi kotak ketinggian, juga tampil di ponsel sebagai satu baris di atas kartu. ?>
                                        <div class="mb-3 flex flex-wrap items-end gap-2 rounded-xl border border-gray-200 bg-gray-50 p-2 text-xs font-semibold text-gray-600 lg:mb-0 lg:flex-nowrap lg:rounded-none lg:border-0 lg:border-b lg:py-1.5 lg:ps-3 lg:pe-2" role="group" aria-labelledby="kepala-tinggi-<?= $n ?>" data-kepala-tabel>
                                            <p id="kepala-tinggi-<?= $n ?>" class="basis-full text-sm text-gray-700 lg:sr-only">Ketinggian (cm), dari yang terendah</p>
                                            <?php foreach ($kolom as [$teks, $lebar, $kunci]) : ?>
                                                <?php if ($lebar === 'tinggi') : ?>
                                                    <?php $c = (int) substr($kunci, 1); ?>
                                                    <div class="w-16 <?= $sel['tinggi'] ?> rounded px-0.5 data-sorot:bg-primary-100" data-kolom-judul="<?= esc($kunci, 'attr') ?>">
                                                        <label for="tinggi-<?= $n ?>-<?= $c ?>" class="sr-only">Ketinggian kolom <?= $c + 1 ?> (cm)</label>
                                                        <input type="text" id="tinggi-<?= $n ?>-<?= $c ?>" name="ketinggian_babak[]" value="<?= esc($kepalaTinggi[$c], 'attr') ?>" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="4" placeholder="cm" class="<?= $kelasAngkaDasar ?> h-11 w-full text-base lg:h-8 lg:text-sm" data-kepala-tinggi="<?= $c ?>">
                                                    </div>
                                                <?php else : ?>
                                                    <span class="hidden <?= $sel[$lebar] ?> truncate rounded px-0.5 data-sorot:bg-primary-100 data-sorot:text-primary-900 lg:block <?= $lebar === 'nama' ? '' : 'text-center' ?>" aria-hidden="true"<?= $kunci === '' ? '' : ' data-kolom-judul="' . esc($kunci, 'attr') . '"' ?><?= $lebar === 'tanding_ulang' ? ' data-sel-tanding-ulang' . ($adaUlang ? '' : ' hidden') : '' ?> title="<?= esc($teks, 'attr') ?>"><?= esc($teks) ?></span>
                                                <?php endif ?>
                                            <?php endforeach ?>
                                        </div>
                                    <?php else : ?>
                                    <div class="hidden border-b border-gray-200 bg-gray-50 py-1.5 ps-3 pe-2 text-xs font-semibold text-gray-600 lg:flex lg:items-end lg:gap-2" aria-hidden="true" data-kepala-tabel>
                                        <?php foreach ($kolom as [$teks, $lebar, $kunci]) : ?>
                                            <span class="<?= $sel[$lebar] ?> truncate rounded px-0.5 data-sorot:bg-primary-100 data-sorot:text-primary-900 <?= $lebar === 'nama' ? '' : 'text-center' ?>"<?= $kunci === '' ? '' : ' data-kolom-judul="' . esc($kunci, 'attr') . '"' ?> title="<?= esc($teks, 'attr') ?>"><?= esc($teks) ?></span>
                                        <?php endforeach ?>
                                    </div>
                                    <?php endif ?>
                            <ol class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-2 lg:block lg:divide-y lg:divide-gray-200" aria-label="<?= $beregu ? 'Regu' : 'Atlet' ?> <?= esc($nama, 'attr') ?>">
                                <?php foreach (array_values($s['peserta']) as $urut => $p) : ?>
                                    <?php
                                    $id     = $p['id'];
                                    $awal   = 'w-' . $id;
                                    $dasar  = 'hasil[' . $id . ']';
                                    $isi    = is_array($ulang['isian'][$id] ?? null) ? $ulang['isian'][$id] : null;
                                    $nilai  = static fn (string $k, string $asal): string => is_string($isi[$k] ?? null) ? $isi[$k] : $asal;
                                    $angka  = static fn (string $k): string => $nilai($k, $p[$k] === null ? '' : (string) $p[$k]);
                                    $salah  = $ulang['galat'][$id] ?? null;
                                    $tanpaCoba = ! $tinggi && $jenis === JenisHasil::JARAK && $p['percobaan'] === null && $p['prestasi'] !== null;
                                    // Komponen Trilomba jarak (F17-11) yang prestasinya diisi tanpa percobaan di halaman hasil.
                                    $tanpaCoba = $tanpaCoba || ($kJarak !== null && $p['percobaan'] === null && ($p['rincian_isian'][$kJarak['kode']] ?? '') !== '');
                                    // Regu: nama regu dari kunci `r:<pendaftaran>:<regu>`; sekolah di baris kedua.
                                    $judul  = $beregu ? Regu::label(explode(':', (string) $p['kunci'], 3)[2] ?? '') : $p['nama'];
                                    $bib    = $beregu ? '' : (string) ($p['nomor_dada'] ?? '');
                                    ?>
                                    <li id="kartu-<?= $id ?>" class="rounded-xl border-2 border-gray-200 bg-white p-3 data-[keadaan=berubah]:border-oranye-300 data-[keadaan=galat]:border-red-500 data-[keadaan=tersimpan]:border-green-300 sm:p-2.5 lg:rounded-none lg:border-0 lg:border-s-4 lg:p-0 lg:focus-within:bg-primary-50/60"
                                        data-kartu-wasit="<?= $id ?>"<?= $tinggi ? ' data-prestasi-lama="' . ($p['ketinggian'] === null && $p['prestasi'] !== null ? (int) $p['prestasi'] : '') . '"' : '' ?> data-cari="<?= esc(mb_strtolower(trim($bib . ' ' . $judul . ' ' . $p['sekolah'])), 'attr') ?>" data-keadaan="<?= $salah === null ? 'awal' : 'galat' ?>" aria-labelledby="<?= $awal ?>-nama">
                                        <input type="hidden" name="<?= $dasar ?>[versi]" value="<?= $p['versi'] ?>" data-versi>
                                        <div class="lg:flex lg:items-center lg:gap-2 lg:py-1 lg:ps-2 lg:pe-2" data-baris-tabel>
                                        <div class="flex items-start gap-2 lg:contents">
                                            <span class="w-6 shrink-0 pt-0.5 text-end text-sm font-bold text-gray-500 tabular-nums <?= $sel['no'] ?> lg:-order-4 lg:pt-0 lg:text-center" data-nomor-urut><?= $urut + 1 ?>.</span>
                                            <div class="min-w-0 flex-1 <?= $sel['nama'] ?> lg:-order-1">
                                                <p id="<?= $awal ?>-nama" class="text-lg leading-snug font-bold break-words text-gray-900 sm:text-base lg:text-sm"><?= esc($judul) ?></p>
                                                <p class="truncate text-sm text-gray-600 lg:text-xs" title="<?= esc($p['sekolah'], 'attr') ?>"><?= esc($p['sekolah']) ?></p>
                                            </div>
                                            <?php if (! $beregu) : ?>
                                                <p class="shrink-0 text-end leading-tight <?= $sel['bib'] ?> lg:-order-2 lg:text-center<?= $bib === '' ? ' hidden lg:block' : '' ?>"><span class="block text-[10px] font-semibold text-gray-500 uppercase lg:sr-only"><?= esc(Istilah::web('bib')) ?></span><span class="block text-lg font-extrabold text-primary-900 tabular-nums lg:text-base" data-bib><?= esc($bib) ?></span></p>
                                            <?php endif ?>
                                        </div>

                                        <?php if (! $sebaris) : ?>
                                            <div class="mt-2 grid <?= count($lapangan) === 3 ? 'grid-cols-3' : 'grid-cols-2' ?> gap-2 lg:contents">
                                                <?php foreach ($lapangan as $kotak) : ?>
                                                    <?= $kotakAngka($kotak, $awal, $dasar, $angka($kotak)) ?>
                                                <?php endforeach ?>
                                            </div>
                                        <?php endif ?>

                                        <?php if ($tinggi) : ?>
                                            <div class="mt-2 lg:contents" role="group" aria-labelledby="<?= $awal ?>-judul-tinggi">
                                                <p id="<?= $awal ?>-judul-tinggi" class="<?= $label ?>">Ketinggian: O berhasil, X gagal</p>
                                                <div class="grid grid-cols-2 gap-x-3 gap-y-2 sm:grid-cols-2 lg:contents">
                                                    <?php for ($c = 0; $c < $jumlahKolom; $c++) : ?>
                                                        <?php
                                                        // Isian yang ditolak (tanpa skrip) tampil lagi; selain itu tanda tersimpan di ketinggian kolom ini.
                                                        $cmKolom = $ketinggian[$c] ?? null;
                                                        $kotakSel = is_array($isi['ketinggian_sel'][$c] ?? null)
                                                            ? array_pad(array_map(static fn ($t): string => is_string($t) ? $t : '', array_values($isi['ketinggian_sel'][$c])), $cobaTinggi, '')
                                                            : LompatTinggi::sel($cmKolom === null ? null : ($p['ketinggian'][$cmKolom] ?? null), $cobaTinggi);
                                                        $judulKolom = $kepalaTinggi[$c] === '' ? 'Kolom ' . ($c + 1) : $kepalaTinggi[$c] . ' cm';
                                                        ?>
                                                        <div class="min-w-0 <?= $sel['tinggi'] ?>" role="group" aria-labelledby="<?= $awal ?>-tk<?= $c ?>">
                                                            <p id="<?= $awal ?>-tk<?= $c ?>" class="block truncate text-xs font-semibold text-gray-600 tabular-nums lg:sr-only" data-judul-tinggi="<?= $c ?>"><?= esc($judulKolom) ?></p>
                                                            <div class="flex gap-1">
                                                                <?php foreach ($kotakSel as $k => $t) : ?>
                                                                    <?php $t = strtoupper(trim($t)); ?>
                                                                    <input type="text" id="<?= $awal ?>-t<?= $c ?>-<?= $k ?>" name="<?= $dasar ?>[ketinggian_sel][<?= $c ?>][<?= $k ?>]" value="<?= esc($tandaTampil[$t] ?? $t, 'attr') ?>" autocomplete="off" autocapitalize="characters" maxlength="1" aria-label="Percobaan <?= $k + 1 ?>" class="<?= $kelasAngkaDasar ?> h-11 w-full cursor-pointer px-0 text-lg caret-transparent select-none lg:h-9 lg:text-base data-[tanda=O]:border-green-600 data-[tanda=O]:bg-green-50 data-[tanda=O]:text-green-800 data-[tanda=X]:border-red-600 data-[tanda=X]:bg-red-50 data-[tanda=X]:text-red-700" data-isian-wasit="sel-tinggi" data-sel-tinggi="<?= $c ?>" data-tanda="<?= isset($tandaTampil[$t]) ? $t : '' ?>" data-kolom="t<?= $c ?>-<?= $k ?>">
                                                                <?php endforeach ?>
                                                            </div>
                                                        </div>
                                                    <?php endfor ?>
                                                </div>
                                            </div>
                                        <?php elseif ($jenis === JenisHasil::JARAK || $kJarak !== null) : ?>
                                            <div class="mt-2 lg:contents" role="group" aria-labelledby="<?= $awal ?>-judul-coba">
                                                <p id="<?= $awal ?>-judul-coba" class="<?= $label ?>"><?= $kJarak === null ? '' : esc($kJarak['nama']) . ': ' ?>Percobaan (meter)</p>
                                                <div class="grid grid-cols-3 gap-2 lg:contents">
                                                    <?php foreach ($p['percobaan_teks'] as $i => $teks) : ?>
                                                        <?php $teks = is_array($isi['percobaan'] ?? null) && is_string($isi['percobaan'][$i] ?? null) ? $isi['percobaan'][$i] : $teks; ?>
                                                        <div class="min-w-0 <?= $sel['percobaan'] ?>">
                                                            <div class="flex min-w-0 gap-1">
                                                                <label for="<?= $awal ?>-p<?= $i ?>" class="sr-only">Percobaan <?= $i + 1 ?></label>
                                                                <input type="text" id="<?= $awal ?>-p<?= $i ?>" name="<?= $dasar ?>[percobaan][]" value="<?= esc($teks, 'attr') ?>" inputmode="decimal" autocomplete="off" enterkeyhint="next" maxlength="6" placeholder="<?= $i + 1 ?>" class="<?= $kelasAngkaDasar ?> h-12 w-full text-base sm:h-11 lg:h-9" data-isian-wasit="percobaan" data-percobaan="<?= $i ?>" data-kolom="p<?= $i ?>">
                                                                <?php // Di papan ketik cukup ketik X, jadi tombolnya tidak ikut Tab (F17-34). ?>
                                                                <button type="button" hidden tabindex="-1" class="h-12 w-11 shrink-0 rounded-lg border border-gray-300 bg-white text-sm font-bold text-gray-700 hover:bg-gray-50 aria-pressed:border-red-600 aria-pressed:bg-red-600 aria-pressed:text-white sm:h-11 sm:w-8 lg:h-9" data-tombol-gagal="<?= $awal ?>-p<?= $i ?>" aria-pressed="<?= strtoupper($teks) === 'X' ? 'true' : 'false' ?>" aria-label="Percobaan <?= $i + 1 ?> gagal">X</button>
                                                            </div>
                                                            <?php if ($anginCoba && array_key_exists($i, $p['angin_teks'])) : ?>
                                                                <?php $teksAngin = is_array($isi['angin'] ?? null) && is_string($isi['angin'][$i] ?? null) ? $isi['angin'][$i] : $p['angin_teks'][$i]; ?>
                                                                <label for="<?= $awal ?>-a<?= $i ?>" class="mt-1 block truncate text-center text-[11px] font-semibold text-gray-600 lg:sr-only">Angin <?= $i + 1 ?></label>
                                                                <input type="text" id="<?= $awal ?>-a<?= $i ?>" name="<?= $dasar ?>[angin][]" value="<?= esc($teksAngin, 'attr') ?>" autocomplete="off" enterkeyhint="next" maxlength="5" placeholder="+1,2" class="<?= $kelasAngkaDasar ?> h-11 w-full text-sm sm:h-9 lg:mt-1 lg:h-8 lg:text-xs" data-isian-wasit="angin" data-angin="<?= $i ?>" data-kolom="a<?= $i ?>">
                                                            <?php endif ?>
                                                        </div>
                                                    <?php endforeach ?>
                                                    <?php for ($i = count($p['percobaan_teks']); $i < $jumlahCoba; $i++) : ?>
                                                        <div class="hidden <?= $sel['percobaan'] ?> lg:block" aria-hidden="true"></div>
                                                    <?php endfor ?>
                                                </div>
                                                <?php if ($kJarak !== null) : ?>
                                                    <?php $r = $p['rincian'][0] ?? null; ?>
                                                    <div class="min-w-0 <?= $sel['komponen'] ?>">
                                                        <?php if ($tanpaCoba) : ?>
                                                            <label for="<?= $awal ?>-<?= esc($kJarak['kode'], 'attr') ?>" class="<?= $label ?> mt-2"><?= esc($kJarak['nama']) ?> tanpa percobaan (m)</label>
                                                            <input type="text" id="<?= $awal ?>-<?= esc($kJarak['kode'], 'attr') ?>" name="<?= $dasar ?>[komponen][<?= esc($kJarak['kode'], 'attr') ?>]" value="<?= esc(is_string($isi['komponen'][$kJarak['kode']] ?? null) ? $isi['komponen'][$kJarak['kode']] : ($p['rincian_isian'][$kJarak['kode']] ?? ''), 'attr') ?>" inputmode="decimal" autocomplete="off" enterkeyhint="next" maxlength="8" placeholder="<?= esc(Prestasi::contoh(JenisHasil::JARAK), 'attr') ?>" class="<?= $kelasAngkaDasar ?> h-12 w-full text-base sm:h-11 lg:h-9" data-isian-wasit="komponen" data-jenis-komponen="jarak" data-kolom="k-<?= esc($kJarak['kode'], 'attr') ?>">
                                                        <?php endif ?>
                                                        <p class="mt-1 text-xs text-gray-600 lg:text-center" data-poin-komponen="0"><?= $r === null || $r['prestasi'] === '' ? '' : esc($r['poin'] . ' poin' . ($r['luar'] !== null ? ', di luar tabel' : '')) ?></p>
                                                    </div>
                                                <?php endif ?>
                                            </div>
                                        <?php elseif ($jenis === JenisHasil::MULTI) : ?>
                                            <div class="mt-2 grid grid-cols-2 gap-2 lg:contents">
                                                <?php foreach ($komponen as $i => $k) : ?>
                                                    <?php $r = $p['rincian'][$i] ?? null; ?>
                                                    <div class="min-w-0 <?= $sel['komponen'] ?>">
                                                        <label for="<?= $awal ?>-<?= esc($k['kode'], 'attr') ?>" class="<?= $label ?>"><?= esc($k['nama']) ?></label>
                                                        <input type="text" id="<?= $awal ?>-<?= esc($k['kode'], 'attr') ?>" name="<?= $dasar ?>[komponen][<?= esc($k['kode'], 'attr') ?>]" value="<?= esc(is_string($isi['komponen'][$k['kode']] ?? null) ? $isi['komponen'][$k['kode']] : ($p['rincian_isian'][$k['kode']] ?? ''), 'attr') ?>" inputmode="decimal" autocomplete="off" enterkeyhint="next" maxlength="8" placeholder="<?= esc(Prestasi::contoh((string) $k['jenis'], (string) $k['nama']), 'attr') ?>" class="<?= $kelasAngkaDasar ?> h-12 w-full text-base sm:h-11 lg:h-9" data-isian-wasit="komponen" data-jenis-komponen="<?= esc((string) $k['jenis'], 'attr') ?>" data-kolom="k-<?= esc($k['kode'], 'attr') ?>">
                                                        <p class="text-xs text-gray-600 lg:text-center" data-poin-komponen="<?= $i ?>"><?= $r === null || $r['prestasi'] === '' ? '' : esc($r['poin'] . ' poin' . ($r['luar'] !== null ? ', di luar tabel' : '')) ?></p>
                                                    </div>
                                                <?php endforeach ?>
                                            </div>
                                        <?php endif ?>

                                        <div class="mt-2 grid gap-2 <?= $tinggi ? 'grid-cols-3' : ($sebaris ? 'grid-cols-[3.75rem_minmax(0,1fr)_minmax(0,1.4fr)]' : 'grid-cols-2') ?> lg:contents">
                                            <?php if ($sebaris) : ?>
                                                <?= $kotakAngka('peringkat', $awal, $dasar, $angka('peringkat')) ?>
                                            <?php endif ?>
                                            <?php if ($tinggi) : ?>
                                                <?php
                                                // Tanding ulang (K400): hanya kartu yang sama di peringkat 1–3 yang bisa mengisi.
                                                $bolehUlang = isset($ulangSeri[$id]);
                                                $isiUlang   = $nilai('tanding_ulang', $p['tanding_ulang'] === null ? '' : (string) $p['tanding_ulang']);
                                                ?>
                                                <div class="min-w-0 <?= $sel['tanding_ulang'] ?>" data-sel-tanding-ulang<?= $adaUlang ? '' : ' hidden' ?>>
                                                    <label for="<?= $awal ?>-tanding_ulang" class="<?= $label ?> text-center">Tanding ulang</label>
                                                    <input type="text" id="<?= $awal ?>-tanding_ulang" name="<?= $dasar ?>[tanding_ulang]" value="<?= esc($isiUlang, 'attr') ?>" inputmode="numeric" pattern="[1-9]" autocomplete="off" enterkeyhint="next" maxlength="1" placeholder="–" title="Urutan hasil tanding ulang di antara atlet yang sama: 1 untuk yang terbaik" class="<?= $kelasAngka ?> read-only:bg-gray-100" data-isian-wasit="tanding_ulang" data-kolom="tanding_ulang"<?= $bolehUlang ? '' : ' readonly tabindex="-1"' ?>>
                                                </div>
                                            <?php endif ?>
                                            <div class="min-w-0 <?= $sel['prestasi'] ?>">
                                                <?php if ($jenis === JenisHasil::JARAK && ! $tanpaCoba) : ?>
                                                    <span class="<?= $label ?> text-center" id="<?= $awal ?>-terbaik">Terbaik (m)</span>
                                                    <p class="<?= $kelasTampil ?>" aria-labelledby="<?= $awal ?>-terbaik" data-terbaik><?= $p['prestasi'] === null ? '–' : esc($p['prestasi_teks']) ?></p>
                                                <?php elseif ($jenis === JenisHasil::MULTI) : ?>
                                                    <span class="<?= $label ?> text-center" id="<?= $awal ?>-terbaik">Total</span>
                                                    <p class="<?= $kelasTampil ?>" aria-labelledby="<?= $awal ?>-terbaik" data-terbaik data-nilai="<?= $p['prestasi'] === null ? '' : (int) $p['prestasi'] ?>"><?= $p['prestasi'] === null ? '–' : esc($p['prestasi_teks']) . ' poin' ?></p>
                                                <?php else : ?>
                                                    <label for="<?= $awal ?>-prestasi" class="<?= $label ?> text-center"><?= esc($jenis === JenisHasil::JARAK ? Istilah::web('prestasi') . ' (m)' : $judulPrestasi) ?></label>
                                                    <input type="text" id="<?= $awal ?>-prestasi" name="<?= $dasar ?>[prestasi]" value="<?= esc($nilai('prestasi', $p['prestasi_isian']), 'attr') ?>" inputmode="<?= $jenis === JenisHasil::POIN ? 'numeric' : 'decimal' ?>" autocomplete="off" enterkeyhint="next" maxlength="10" placeholder="<?= esc(Prestasi::contoh($jenis, (string) $nomor['nama'], $tangan), 'attr') ?>" class="<?= $kelasAngka ?>" data-isian-wasit="prestasi" data-kolom="prestasi">
                                                <?php endif ?>
                                            </div>
                                            <div class="min-w-0 <?= $sel['keterangan'] ?><?= $tinggi ? ' col-span-full' : '' ?>">
                                                <label for="<?= $awal ?>-keterangan" class="<?= $label ?>">Keterangan</label>
                                                <select id="<?= $awal ?>-keterangan" name="<?= $dasar ?>[keterangan]" class="<?= $kelasPilih ?>" data-isian-wasit="keterangan" data-kolom="keterangan">
                                                    <option value="">Ada prestasi</option>
                                                    <?php foreach (Peringkat::pilihan(Peringkat::jenisKeterangan($nomor)) as $kode => $arti) : ?>
                                                        <option value="<?= $kode ?>"<?= $nilai('keterangan', (string) $p['keterangan']) === $kode ? ' selected' : '' ?>><?= esc(Istilah::kode($kode)) ?> – <?= esc($arti) ?></option>
                                                    <?php endforeach ?>
                                                </select>
                                            </div>
                                        </div>
                                        </div>
                                        <?php if ($tanpaCoba) : ?>
                                            <p class="mt-1 text-xs text-gray-600 lg:mx-2 lg:mb-1 lg:max-w-3xl">Prestasi ini diisi di halaman hasil tanpa percobaan. Bila percobaan diisi, prestasinya dihitung dari percobaan.</p>
                                        <?php endif ?>

                                        <p class="mt-2 flex items-start gap-1.5 rounded-lg bg-yellow-100 px-2 py-1 text-sm font-semibold text-yellow-900 lg:mx-2 lg:mt-0 lg:mb-1 lg:max-w-3xl" data-tanda-sama<?= $tinggi ? ' data-teks-sama="' . esc(UrutPeringkat::TANDA_SAMA, 'attr') . '" data-teks-ulang="' . esc(UrutPeringkat::TANDA_ULANG, 'attr') . '"' : '' ?> hidden><?= ikon('triangle-alert', 'mt-0.5 size-4 shrink-0') ?><span data-teks-tanda><?= esc(UrutPeringkat::TANDA_SAMA) ?></span></p>
                                        <p class="mt-2 min-h-5 text-sm font-medium text-red-700 lg:mx-2 lg:mt-0 lg:mb-1 lg:max-w-3xl" data-galat-kartu<?= $salah === null ? ' hidden' : '' ?>><?= $salah === null ? '' : esc($salah) ?></p>
                                    </li>
                                <?php endforeach ?>
                            </ol>
                                </div>
                            </div>
                            <?php // Ponsel (F17-08): bilah Simpan menempel di atas menu bawah selama heat ini di layar. ?>
                            <div class="sticky bottom-[calc(3.5rem+1px+env(safe-area-inset-bottom))] z-20 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl border border-gray-200 bg-gray-50/95 p-2 shadow-angkat sm:gap-y-2 sm:p-3 backdrop-blur-sm lg:bottom-2" data-bilah-simpan>
                                <?php // Bantu urut peringkat (F15-27): tersembunyi tanpa skrip. ?>
                                <?php if (! $gabungan) : ?>
                                    <?= komponen('tombol', ['label' => 'Isi peringkat dari prestasi', 'varian' => 'kedua', 'ikon' => 'arrow-down-wide-narrow', 'atribut' => ['data-isi-peringkat' => 'heat', 'hidden' => true]]) ?>
                                <?php endif ?>
                                <?= komponen('tombol', ['label' => $judulBlok === null ? 'Simpan isian' : 'Simpan ' . mb_strtolower($nama), 'tipe' => 'submit', 'ikon' => 'save', 'atribut' => ['data-tombol-simpan-seri' => (string) $n]]) ?>
                                <?php $sesudah = array_keys($seri)[array_search($n, array_keys($seri), true) + 1] ?? null; ?>
                                <?php if ($sesudah !== null) : ?>
                                    <a href="#seri-<?= $sesudah ?>" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-primary-700 underline-offset-2 hover:underline" data-lompat-ke="<?= $sesudah ?>"><?= ikon('arrow-down', 'size-4 shrink-0') ?><?= esc($sesudah === 0 ? 'Belum dibagi' : LembarJuri::namaSeri($babak, $sesudah)) ?></a>
                                <?php endif ?>
                                <p class="min-w-0 basis-full text-xs font-semibold text-gray-700 empty:hidden sm:basis-0 sm:text-sm sm:flex-1 data-[keadaan=galat]:text-red-700 data-[keadaan=peringatan]:text-yellow-800 data-[keadaan=tersimpan]:text-green-800" role="status" aria-live="polite" data-status-seri data-keadaan="<?= $ulang === null ? 'awal' : 'galat' ?>"><?= $ulang === null ? '' : 'Belum tersimpan. Betulkan kartu yang bertanda merah, lalu simpan lagi.' ?></p>
                            </div>
                        </form>
                    <?php elseif ($s['peserta'] === []) : ?>
                        <p class="text-sm text-gray-600"><?= esc($judulBlok ?? 'Daftar ini') ?> tidak punya peserta lagi. Foto di atas tetap tersimpan.</p>
                    <?php endif ?>
                </div>
            </details>
        <?php endforeach ?>
    <?php endif ?>
</div>
<?= view('admin/juri/_penampil_foto', [], ['saveData' => false]) ?>
<?= view('admin/_dialog_peringkat', [], ['saveData' => false]) ?>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/admin-juri.js') ?>"></script>
<script src="<?= aset('js/urut-peringkat.js') ?>"></script>
<script src="<?= aset('js/admin-wasit.js') ?>"></script>
<?= $this->endSection() ?>
