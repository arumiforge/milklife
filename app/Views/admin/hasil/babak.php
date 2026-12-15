<?php
/**
 * Isi hasil satu babak (F8-04, K124), tata letak Tailwind `admin_tw`:
 * hasil lapangan apa adanya (K197): peringkat, lintasan, urutan tiba,
 * prestasi, dan keterangan DNS/DNF/DQ (NM dan r untuk lompat dan lempar,
 * pasal untuk DQ, F11-05) per baris, urut seri lalu lintasan; atur
 * peserta; jadwal babak; ubah nama atau tanda Final; hapus babak. Data dari
 * `HasilController::babak()`.
 *
 * F13-05 (K224 butir 2): kotak "Alur isian" di atas (buat babak, bagi seri
 * dan kunci, cetak dan foto lembar juri, isian wasit `admin/wasit/babak/<id>`
 * dari F13-02, periksa, Terbitkan, susun babak berikut) dengan keadaan tiap
 * langkah dan langkah berikutnya; langkah Cetak lembar juri bermenu kertas
 * A4 atau F4 (`komponen('tombol_pdf')`, K287). Tombol Hapus babak di tindakan
 * kepala halaman (`#tindakan-babak`, K396 butir 3), dialognya dari
 * `HasilLomba::pesanHapus()`; babak yang sudah punya hasil meminta admin
 * mengetik HAPUS (`data-konfirmasi-ketik`, `konfirmasi.js`). Cara mengisi, Peserta, Jadwal,
 * dan Ubah babak dilipat (`<details>`) supaya halaman tetap pendek; bagian
 * yang punya galat atau belum berisi peserta terbuka sendiri.
 *
 * Tanggal jadwal memakai pilihan Tanggal, Bulan, Tahun (`aset/js/pilih-tanggal.js`,
 * K89) seperti halaman Jadwal pertandingan; nilainya `YYYY-MM-DD`, dan
 * `JadwalPertandingan::periksa()` juga menerima `05/12/2026`. Jam mulai memakai
 * `komponen('isian_jam')` (24 jam `07.00`, `aset/js/isian-jam.js`, K217).
 *
 * F17-11: komponen Trilomba jarak menampilkan percobaan dari Isian wasit di
 * bawah kotak komponennya, seperti nomor jarak; prestasi komponen boleh
 * diubah di sini.
 *
 * F15-14: angin per heat di samping nama heat, angin tiap lompatan dan
 * tanda O/X/P Lompat Tinggi di bawah prestasi; diisi di Isian wasit, di sini
 * hanya ditampilkan. Lompat Tinggi bertanda (K377): kotak prestasinya hanya
 * dibaca (best dari tanda) dan baris membawa `data-ketinggian` untuk hitung
 * mundur di Isi peringkat dari prestasi.
 *
 * F15-27 (K299): tombol Isi peringkat dari prestasi di atas tabel
 * (`[data-isi-peringkat]`, tersembunyi tanpa skrip; hanya babak yang tidak
 * berperingkat gabungan), tanda prestasi sama per baris
 * (`[data-tanda-sama]`), dan dialog peringkat berbeda sebelum simpan
 * (`admin/_dialog_peringkat`, `aset/js/admin-hasil-babak.js`). Tanpa skrip,
 * pemberitahuan yang sama tampil sesudah simpan (`pesan_peringatan`).
 *
 * F17-07 (K336): babak beberapa heat atau kelompok satu tabel dengan kolom
 * Heat; peringkatnya dihitung sistem dari prestasi semua heat (kotak hanya
 * dibaca), tombol Semua hasil urut terbaik ke `admin/hasil/babak/<id>/semua`,
 * dan tombol Kosongkan di kepala kolom Rank, Lint., dan Tiba yang
 * mengosongkan kolom itu di semua heat sekaligus (Rank hanya bila tidak
 * gabungan).
 *
 * F17-15 (K341): di bagian Peserta babak, tombol Centang semua dan Kosongkan
 * centang beserta hitungan yang dicentang (F17-17, `admin-hasil-babak.js`,
 * tersembunyi tanpa skrip), lalu Isi ulang dari babak sebelumnya (babak asal
 * dan berapa peringkat teratas, peringkat gabungan semua heat) dan
 * Kosongkan babak; keduanya menghapus peserta lama beserta prestasi dan
 * heat-nya setelah konfirmasi.
 *
 * F15-22 (K273): judul kolom (Per., Lint./Urut, Prestasi), nama babak, tanda
 * Final, kode keterangan, dan nama heat memakai label web Pengaturan >
 * Istilah; nilai tersimpan dan teks penjelasan tetap (K273 butir 5).
 *
 * @var CodeIgniter\View\View      $this
 * @var array<string, mixed>       $babak      `HasilLomba::babak()`
 * @var list<array<string, mixed>> $hasil      `HasilLomba::hasilBabak()`
 * @var array<string, array<string, mixed>> $calon `HasilLomba::calon()`
 * @var array<int|string, string>  $galat      id hasil => pesan
 * @var array<int|string, mixed>   $isian      isian yang dikembalikan saat ada galat
 * @var array<string, string>      $galatBabak galat ubah babak
 * @var array{tanggal: string|null, jam: string|null, lokasi: string}|null $jadwal `JadwalPertandingan::babak()` (F9-07)
 * @var array<string, mixed>|null $ikutKomponen Trilomba gabungan: baris `JadwalPertandingan::semua(true)` berhari dan berjam komponen terakhir (F17-21, K346)
 * @var array<string, string>      $galatJadwal galat jadwal babak
 * @var array<string, mixed>       $isianJadwal isian jadwal yang dikembalikan saat ada galat
 * @var array{peserta: int, berhasil: int, berikut: array{nama: string, peserta: int}|null} $infoHapus `HasilLomba::infoHapus()` babak ini
 * @var list<array{id: int, nama: string, peserta: int}> $sebelum `HasilLomba::babakSebelum()` (F17-15)
 * @var array<string, string>      $galatIsiUlang galat Isi ulang dari babak sebelumnya
 * @var array<string, string>      $isianIsiUlang isian Isi ulang yang dikembalikan saat ada galat
 * @var array<int, array<string, mixed>> $aturanIsiUlang id babak asal => aturan lolos ke jenis babak ini (`HasilLomba::aturanLolos()`, F17-58, K407)
 */

use App\Libraries\Hasil\AturanLolos;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\IsianWasit;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\LompatTinggi;
use App\Libraries\Hasil\Percobaan;
use App\Libraries\Hasil\Peringkat;
use App\Libraries\Hasil\Prestasi;
use App\Libraries\Hasil\PeringkatGabungan;
use App\Libraries\Hasil\UrutPeringkat;
use App\Libraries\Istilah;

// ikon-sprite: arrow-down-wide-narrow triangle-alert eraser list-restart list-checks square

$nomor  = $babak['nomor'];
$beregu = $nomor['jenis'] === 'beregu';
$final  = $babak['final'];
// Lompat Tinggi (K377): prestasi dari tanda O/X; hitung mundur di Isi peringkat dari prestasi.
$tinggi = LompatTinggi::adalah($nomor);
// Lintasan hanya untuk Heat dan lintasan; start bersama dan lapangan memakai urutan (F15-10, K272).
$pakaiLintasan = CaraStart::pakaiLintasan($nomor['cara_start'] ?? null, $nomor['jenis_hasil']);
$satuDaftar    = LembarJuri::satuDaftar($babak);
// Kolom Heat di tabel isian bila babak dibagi beberapa heat atau kelompok (F17-07).
$kolomHeat     = ! $satuDaftar && CaraStart::jumlahSeri($hasil) > 0;
$bagianSeri    = LembarJuri::sebutanSeri($babak);
// Final beberapa heat atau start bersama beberapa kelompok: peringkat gabungan (F15-09, K272).
$gabungan = CaraStart::peringkatGabungan($nomor['cara_start'] ?? null, $final, (int) ($babak['jumlah_seri'] ?? 0));
// Babak lebih dari satu heat atau kelompok: halaman Semua hasil urut terbaik (F17-07, K336).
$semuaHeat = PeringkatGabungan::berlaku($nomor['cara_start'] ?? null, CaraStart::jumlahSeri($hasil));
$sebutanGabungan = mb_strtolower(CaraStart::label(($nomor['cara_start'] ?? null) === CaraStart::BERSAMA ? 'Kelompok' : 'Heat'));
// Contoh isian mengikuti format nomornya (K296, K398 butir 4): 7,30, 01'09"71 bila bermenit, 12,4 waktu tangan.
$contoh = Prestasi::contoh($nomor['jenis_hasil'], (string) $nomor['nama'], ! empty($nomor['waktu_tangan']));
$nilai  = static fn (array $h, string $kotak, string $asal): string => (string) ($isian[$h['id']][$kotak] ?? $asal);

// Poin multi-lomba (F9-10): satu kotak prestasi per komponen, poin dihitung saat disimpan.
$komponen    = $nomor['jenis_hasil'] === JenisHasil::MULTI ? $nomor['komponen'] : [];
$multi       = $nomor['jenis_hasil'] === JenisHasil::MULTI;
$nilaiK      = static fn (array $h, string $kode): string => (string) ($isian[$h['id']]['komponen'][$kode] ?? $h['rincian_isian'][$kode] ?? '');
$kelasKotak  = static fn (bool $salah, bool $luar = false): string => 'block w-full min-w-20 rounded-lg border p-2 text-base sm:text-sm focus:ring-4 '
    . ($salah
        ? 'border-red-500 bg-red-50 text-red-900 focus:border-red-500 focus:ring-red-100'
        : ($luar ? 'border-yellow-500 bg-yellow-50 text-gray-900 focus:border-yellow-500 focus:ring-yellow-100' : 'border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100'));
$luarTabel   = 0;
foreach ($hasil as $h) {
    foreach ($h['rincian'] as $r) {
        $luarTabel += $r['luar'] !== null ? 1 : 0;
    }
}

// Peserta sekarang ditambah calon yang belum ikut.
$pilihan = [];
foreach ($hasil as $h) {
    $pilihan[$h['kunci']] = ['nama' => $h['nama'], 'sekolah' => $h['sekolah'], 'nomor_dada' => $h['nomor_dada'], 'ikut' => true];
}
foreach ($calon as $kunci => $c) {
    $pilihan[$kunci] ??= ['nama' => $c['nama'], 'sekolah' => $c['sekolah'], 'nomor_dada' => $c['nomor_dada'], 'ikut' => false];
}

// Alur isian (F13-05): langkah, tautan, keadaan; `selesai` null = tidak bisa diperiksa sistem.
$infoHapus ??= ['peserta' => count($hasil), 'berhasil' => 0, 'berikut' => null];
$terbit    = $nomor['terbit_pada'] !== null;
$alur      = [
    ['label' => 'Buat babak', 'href' => site_url('admin/hasil/nomor/' . $nomor['id']) . '#tambah-babak', 'keadaan' => 'Sudah', 'selesai' => true, 'id' => null],
    ['label' => 'Bagi heat dan kunci', 'href' => site_url('admin/seri/babak/' . $babak['id']), 'id' => 'tautan-seri-babak',
        'keadaan' => ! empty($babak['seri_dikunci']) ? 'Sudah dikunci' : (($babak['jumlah_seri'] ?? null) !== null ? ($satuDaftar ? 'Satu daftar' : $babak['jumlah_seri'] . ' ' . $bagianSeri) . ', belum dikunci' : 'Belum dibagi'),
        'selesai' => ! empty($babak['seri_dikunci'])],
    ['label' => 'Cetak lembar juri', 'href' => site_url('admin/juri/babak/' . $babak['id'] . '/pdf'), 'id' => 'tautan-lembar-juri', 'keadaan' => 'Untuk juri di lapangan', 'selesai' => null, 'pdf' => true],
    ['label' => 'Foto lembar juri', 'href' => site_url('admin/juri/babak/' . $babak['id']), 'id' => 'tautan-foto-juri', 'keadaan' => $satuDaftar ? 'Unggah foto lembarnya' : 'Unggah per ' . $bagianSeri, 'selesai' => null],
    ['label' => 'Isian wasit', 'href' => site_url('admin/wasit/babak/' . $babak['id']), 'id' => 'tautan-isian-wasit',
        'keadaan' => $infoHapus['peserta'] === 0 ? 'Belum ada peserta' : $infoHapus['berhasil'] . ' dari ' . $infoHapus['peserta'] . ' terisi',
        'selesai' => $infoHapus['peserta'] > 0 && $infoHapus['berhasil'] >= $infoHapus['peserta']],
    ['label' => 'Periksa', 'href' => '#hasil-babak', 'id' => null, 'keadaan' => 'Tabel hasil di bawah', 'selesai' => null],
    ['label' => 'Terbitkan', 'href' => site_url('admin/hasil/nomor/' . $nomor['id']) . '#terbit', 'id' => 'tautan-terbitkan', 'keadaan' => $terbit ? 'Sudah terbit, isian langsung tampil' : 'Belum terbit', 'selesai' => $terbit],
    $final
        ? ['label' => 'Susun babak berikut', 'href' => null, 'id' => null, 'keadaan' => 'Final, babak terakhir', 'selesai' => true]
        : ['label' => 'Susun babak berikut', 'href' => site_url('admin/seri/babak/' . $babak['id'] . '/susun'), 'id' => 'tautan-susun-babak',
            'keadaan' => $infoHapus['berikut'] !== null ? 'Sudah: ' . $infoHapus['berikut']['nama'] : 'Centang yang lolos', 'selesai' => $infoHapus['berikut'] !== null],
];
$berikutnya = null;
foreach ($alur as $i => $langkah) {
    if ($langkah['selesai'] === false) {
        $berikutnya = $i;
        break;
    }
}
$dialogHapus = HasilLomba::pesanHapus($babak['nama'], $nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur'], $infoHapus, $terbit);
$ringkasJadwal = static function (array $j): string {
    $bagian = array_filter([
        $j['tanggal'] ? tanggal_id((string) $j['tanggal']) : '',
        $j['jam'] ? jam_id((string) $j['jam']) : '',
        ($j['nomor_acara'] ?? null) !== null ? 'Kode ' . $j['nomor_acara'] : '',
        (string) ($j['lokasi'] ?? ''),
    ]);

    return $bagian === [] ? 'belum diisi' : implode(' · ', $bagian);
};
$ringkasPanel = 'flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 [&::-webkit-details-marker]:hidden';
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?><?= esc($babak['nama']) ?> <?= esc($nomor['nama']) ?> <?= esc($nomor['kelompok_umur']) ?><?= $this->endSection() ?>
<?php // Tindakan berulang hari lomba: galat tetap kotak di atas isi, bukan jendela (F16-06, K322). ?>
<?= $this->section('pesan_singkat') ?>1<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [
    ['label' => 'Hasil lomba', 'alamat' => 'admin/hasil'],
    ['label' => $nomor['nama'] . ' ' . $nomor['kelompok_umur'], 'alamat' => 'admin/hasil/nomor/' . $nomor['id']],
    ['label' => $babak['nama']],
]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?php // Tindakan kepala halaman, jauh dari tabel hasil (K396 butir 3); pindah ke menu ⋮ di F18-11. ?>
    <div class="flex flex-wrap items-center justify-end gap-2" id="tindakan-babak">
        <?php // Hapus babak (F13-05, K224 butir 2): dialog menyebut babak, hasil terbit, dan babak berikut; babak berhasil wajib ketik HAPUS. ?>
        <form action="<?= site_url('admin/hasil/babak/' . $babak['id'] . '/hapus') ?>" method="post" id="hapus-babak" class="flex flex-wrap items-end gap-2" data-peringatan="<?= esc(implode(' ', $dialogHapus['peringatan']), 'attr') ?>"
            data-konfirmasi="<?= esc($dialogHapus['isi'], 'attr') ?>" data-konfirmasi-judul="<?= esc($dialogHapus['judul'], 'attr') ?>" data-konfirmasi-tombol="<?= esc($dialogHapus['tombol'], 'attr') ?>"<?= $dialogHapus['ketik'] !== null ? ' data-konfirmasi-ketik="' . esc($dialogHapus['ketik'], 'attr') . '"' : '' ?>>
            <?= csrf_field() ?>
            <?php if ($dialogHapus['ketik'] !== null) : ?>
                <noscript>
                    <label class="block text-xs font-semibold text-gray-700" for="ketik-hapus-babak">Ketik <?= esc($dialogHapus['ketik']) ?> untuk menghapus</label>
                    <input type="text" id="ketik-hapus-babak" name="ketik_konfirmasi" autocomplete="off" class="mt-1 block w-32 rounded-lg border border-gray-300 bg-white p-2 text-sm text-gray-900">
                </noscript>
            <?php endif ?>
            <?= komponen('tombol', ['label' => 'Hapus babak', 'tipe' => 'submit', 'varian' => 'bahaya', 'ukuran' => 'kecil', 'ikon' => 'trash-2']) ?>
        </form>
    </div>
    <?php if ($multi && $komponen === []) : ?>
        <div id="tabel-skor-belum">
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => 'Nomor ini memakai jenis hasil poin multi-lomba, tetapi belum punya tabel skor. Pilih tabel skor dan komponennya di '
                . '<a href="' . site_url('admin/pengaturan/nomor-lomba/' . $nomor['id'] . '/ubah') . '" class="font-semibold underline">Pengaturan &gt; Nomor lomba</a>.']) ?>
        </div>
    <?php endif ?>
    <?php if ($luarTabel > 0) : ?>
        <div id="peringatan-luar-tabel">
            <?= komponen('peringatan', ['jenis' => 'peringatan', 'isi' => $luarTabel . ' prestasi berada di luar tabel skor. Poinnya 0 dan ditandai kuning di bawah. Periksa lagi apakah ada salah ketik, misalnya 0,70 untuk 7,00.']) ?>
        </div>
    <?php endif ?>
    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="alur-isian" aria-labelledby="judul-alur-isian">
        <h2 class="text-base font-bold text-gray-900" id="judul-alur-isian">Alur isian</h2>
        <ol class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
            <?php foreach ($alur as $i => $langkah) : ?>
                <?php
                $kini  = $i === $berikutnya;
                $kotak = 'flex h-full min-h-11 items-start gap-2 rounded-lg border p-2 text-sm '
                    // Langkah kini berlatar abu-abu muda dan bergaris lebih gelap; selesai cukup centang (K305 butir 4).
                    . ($kini ? 'border-gray-400 bg-gray-50' : 'border-gray-200 bg-white');
                $isiLangkah = '<span class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold '
                    . ($langkah['selesai'] === true || $kini ? 'bg-primary-900 text-white' : 'bg-gray-100 text-gray-700') . '">'
                    . ($langkah['selesai'] === true ? ikon('check', 'size-3.5') : $i + 1) . '</span>'
                    . '<span class="min-w-0"><span class="block font-semibold text-gray-900' . ($langkah['href'] !== null ? ' underline-offset-2 group-hover:underline' : '') . '">' . esc($langkah['label']) . '</span>'
                    . '<span class="' . ($kini ? 'block' : 'hidden sm:block') . ' text-xs text-gray-600">' . ($kini ? '<strong class="text-gray-900">Berikutnya.</strong> ' : '') . esc($langkah['keadaan']) . '</span></span>';
                ?>
                <li<?= $kini ? ' aria-current="step"' : '' ?> data-langkah="<?= $i + 1 ?>">
                    <?php if ($langkah['href'] !== null) : ?>
                        <?php $tautan = '<a class="group ' . $kotak . ' w-full hover:border-gray-400 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100" href="' . esc($langkah['href'], 'attr') . '"' . ($langkah['id'] !== null ? ' id="' . $langkah['id'] . '"' : '') . '>' . $isiLangkah . '</a>' ?>
                        <?php // Lembar juri: menu kertas A4 atau F4 seperti tombol PDF lain (K241, K287). ?>
                        <?= ! empty($langkah['pdf']) ? komponen('tombol_pdf', ['href' => $langkah['href'], 'pemicu' => $tautan, 'wadah' => 'h-full w-full']) : $tautan ?>
                    <?php else : ?>
                        <div class="<?= $kotak ?>"><?= $isiLangkah ?></div>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ol>
        <?php if ($gabungan) : ?>
            <p class="mt-3 rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm text-gray-800" data-peringkat-gabungan>Peringkat gabungan semua <?= $sebutanGabungan ?>: babak ini dibagi <?= (int) $babak['jumlah_seri'] ?> <?= $sebutanGabungan ?>. Peringkat dihitung sistem dari prestasi semua <?= $sebutanGabungan ?> setiap kali hasil disimpan, jadi kotak <?= esc(Istilah::web('peringkat')) ?> hanya dibaca.</p>
        <?php endif ?>
        <?php // Semua hasil babak urut prestasi terbaik semua heat (F17-07, K336). ?>
        <?php if ($semuaHeat) : ?>
            <p class="mt-3"><?= komponen('tombol', ['label' => 'Semua hasil urut terbaik', 'href' => site_url('admin/hasil/babak/' . $babak['id'] . '/semua'), 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'list-ordered', 'atribut' => ['data-tautan-semua-hasil' => '']]) ?></p>
        <?php endif ?>
        <details class="group mt-3" id="cara-mengisi">
            <summary class="lipat <?= $ringkasPanel ?> text-sm font-semibold text-primary-700">
                Cara mengisi hasil di halaman ini
                <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open:rotate-180') ?>
            </summary>
            <p class="mt-2 text-sm text-gray-700">
                Prestasi <?= esc(JenisHasil::LABEL[$nomor['jenis_hasil']]) ?>: <?= esc(JenisHasil::KETERANGAN[$nomor['jenis_hasil']]) ?>.
                <?php if ($multi) : ?>Tulis waktu lari seperti 7,30 dan jarak dalam meter seperti 3,45. Poin tiap komponen dicari di tabel skor. Prestasi yang berada di antara dua baris memakai baris yang lebih buruk. Komponen kosong bernilai 0.<?php endif ?>
                Isi hasil dari rekap wasit: <?= $gabungan ? '' : 'peringkat, ' ?><?= $pakaiLintasan ? 'lintasan' : 'urutan tampil' ?>, urutan tiba, dan prestasi. Tombol Isi peringkat dari prestasi membantu mengurutkan peringkat dari prestasi yang sudah diisi; periksa hasilnya, karena peringkat yang disimpan adalah keputusan wasit dan boleh diubah. Peringkat yang sama boleh.<?php if ($multi) : ?> Total poin dihitung dari tabel skor saat disimpan; tombol memakai total yang sudah tersimpan.<?php endif ?><?php if ($nomor['jenis_hasil'] === JenisHasil::WAKTU && ! empty($nomor['waktu_tangan'])) : ?> Waktu tangan dibulatkan ke atas ke 0,1 detik saat disimpan (12,34 menjadi 12,4).<?php endif ?>
                Pilih DNS (tidak start), DNF (tidak finis), atau DQ (diskualifikasi) untuk peserta tanpa peringkat; peringkatnya dikosongkan saat disimpan. Untuk DQ, tulis pasalnya bila ada, misalnya TR16.8.
                <?php if (Percobaan::dipakai($nomor)) : ?>Pilih NM bila tidak ada lompatan atau lemparan sah; NM terisi sendiri bila semua percobaan di Isian wasit gagal (X). Pilih r bila peserta mundur: peringkatnya tetap boleh diisi.<?php endif ?>
                <?php if ($final) : ?>Peringkat 1 sampai 3 di Final menjadi juara dan dihitung di klasemen juara umum.<?php endif ?>
            </p>
        </details>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="hasil-babak" aria-labelledby="judul-hasil">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="me-auto flex min-w-0 flex-wrap items-center gap-2 text-lg font-bold break-words text-gray-900" id="judul-hasil"><?= esc(JadwalPertandingan::awalanAcara($babak['nomor_acara'])) ?><?= esc(Istilah::babak($babak['nama'])) ?><?php if ($final) : ?> <?= komponen('lencana', ['label' => Istilah::web('final'), 'warna' => 'abu']) ?><?php endif ?></h2>
        </div>
        <?php if ($hasil === []) : ?>
            <p class="mt-2 text-gray-600" id="peserta-kosong">Babak ini belum punya peserta. Pilih peserta di bagian bawah.</p>
        <?php else : ?>
            <form action="<?= site_url('admin/hasil/babak/' . $babak['id']) ?>" method="post" class="mt-4 space-y-4" novalidate
                data-form-hasil-babak data-jenis-hasil="<?= esc($nomor['jenis_hasil'], 'attr') ?>" data-waktu-tangan="<?= $nomor['jenis_hasil'] === JenisHasil::WAKTU && ! empty($nomor['waktu_tangan']) ? '1' : '0' ?>" data-gabungan="<?= $gabungan ? '1' : '0' ?>">
                <?= csrf_field() ?>
                <?php // Dijawab Tetap simpan di dialog peringkat (F15-27): pemberitahuan sesudah simpan tidak diulang. ?>
                <input type="hidden" name="tetap_simpan" value="0" data-tetap-simpan>
                <p class="text-sm font-semibold text-gray-700 empty:hidden" role="status" aria-live="polite" data-status-kosongkan></p>
                <?php if (! $gabungan) : ?>
                    <div class="flex flex-wrap items-center gap-3" data-bantu-peringkat hidden>
                        <?= komponen('tombol', ['label' => 'Isi peringkat dari prestasi', 'varian' => 'kedua', 'ikon' => 'arrow-down-wide-narrow', 'atribut' => ['data-isi-peringkat' => 'heat']]) ?>
                        <p class="min-w-0 flex-1 text-sm font-semibold text-gray-700 data-[keadaan=peringatan]:text-yellow-800" role="status" aria-live="polite" data-status-peringkat data-keadaan="awal"></p>
                    </div>
                <?php endif ?>
                <?php
                // Tanding ulang Lompat Tinggi (K400): baris yang sama di peringkat 1–3 per heat, atau yang sudah terisi.
                $ulangAdmin = [];
                if ($tinggi) {
                    $perHeat = [];
                    foreach ($hasil as $h) {
                        $perHeat[(int) ($h['seri'] ?? 0)][$h['id']] = $h;
                    }
                    foreach ($perHeat as $barisHeat) {
                        $ulangAdmin += array_flip(UrutPeringkat::usul($barisHeat, JenisHasil::JARAK)['ulang']);
                    }
                }
                ?>
                <div class="relative overflow-x-auto rounded-xl border border-gray-200">
                    <table class="w-full text-left text-sm text-gray-700">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700">
                            <tr>
                                <?php if ($kolomHeat) : ?>
                                    <th scope="col" class="w-px whitespace-nowrap px-3 py-3 text-center"><?= esc(CaraStart::label(($nomor['cara_start'] ?? null) === CaraStart::BERSAMA ? 'Kelompok' : 'Heat')) ?></th>
                                <?php endif ?>
                                <?php foreach (['peringkat' => Istilah::atau('peringkat', 'Per.'), 'lintasan' => CaraStart::singkat($pakaiLintasan ? 'Lintasan' : 'Urutan'), 'urutan_tiba' => 'Tiba'] as $kotak => $judulKolom) : ?>
                                    <th scope="col" class="w-px whitespace-nowrap px-3 py-3 text-center">
                                        <?= esc($judulKolom) ?>
                                        <?php // Kosongkan satu kolom di semua heat sekaligus; tersimpan setelah Simpan hasil (F17-07). Peringkat gabungan dihitung sistem, jadi tanpa tombol. ?>
                                        <?php if (! ($gabungan && $kotak === 'peringkat')) : ?>
                                            <button type="button" class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-1.5 py-0.5 text-[11px] font-semibold normal-case tracking-normal text-gray-700 hover:bg-gray-100 focus:ring-4 focus:ring-primary-100" data-kosongkan="<?= $kotak ?>" data-judul="<?= esc($judulKolom, 'attr') ?>" aria-label="Kosongkan kolom <?= esc($judulKolom, 'attr') ?> semua <?= esc($sebutanGabungan, 'attr') ?>" hidden>Kosongkan</button>
                                        <?php endif ?>
                                    </th>
                                <?php endforeach ?>
                                <th scope="col" class="px-3 py-3"><?= $beregu ? 'Regu' : 'Atlet' ?></th>
                                <?php if ($multi) : ?>
                                    <?php foreach ($komponen as $k) : ?><th scope="col" class="px-3 py-3"><?= esc($k['nama']) ?></th><?php endforeach ?>
                                    <th scope="col" class="px-3 py-3 text-end">Total poin</th>
                                <?php else : ?>
                                    <th scope="col" class="px-3 py-3"><?= esc(Istilah::web('prestasi')) ?></th>
                                <?php endif ?>
                                <th scope="col" class="px-3 py-3">Ket.</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hasil as $h) : ?>
                                <?php $id = 'hasil-' . $h['id']; $salah = isset($galat[$h['id']]); ?>
                                <tr class="border-t border-gray-100 align-top" data-baris-hasil="<?= $h['id'] ?>" data-seri="<?= (int) ($h['seri'] ?? 0) ?>" data-nama-baris="<?= esc(IsianWasit::namaBaris($h), 'attr') ?>"<?= $tinggi ? ' data-ketinggian="' . esc((string) json_encode($h['ketinggian']), 'attr') . '"' : '' ?>>
                                    <?php if ($kolomHeat) : ?>
                                        <td class="px-3 py-3 text-center font-semibold text-oranye-700 tabular-nums" data-heat-baris><?= $h['seri'] === null ? '–' : (int) $h['seri'] ?><?php if ($h['seri'] !== null && isset($babak['angin_seri'][(int) $h['seri']])) : ?><span class="block text-xs font-normal whitespace-nowrap text-gray-600" data-angin-seri>angin <?= esc($babak['angin_seri'][(int) $h['seri']]) ?></span><?php endif ?></td>
                                    <?php endif ?>
                                    <?php // Peringkat, lintasan, dan urutan tiba isian juri apa adanya (F12-02, K197). ?>
                                    <?php foreach (['peringkat' => Istilah::web('peringkat'), 'lintasan' => $pakaiLintasan ? Istilah::web('lintasan') : Istilah::web('urutan_tampil'), 'urutan_tiba' => 'Urutan tiba'] as $kotak => $judulKotak) : ?>
                                        <td class="px-2 py-3">
                                            <label class="sr-only" for="<?= $id ?>-<?= $kotak ?>"><?= esc($judulKotak) ?> <?= esc($h['nama']) ?></label>
                                            <?php $otomatis = $gabungan && $kotak === 'peringkat'; ?>
                                            <input type="text" inputmode="numeric" maxlength="3" autocomplete="off" class="kotak-angka-lapangan block w-14 rounded-lg border p-2 text-center text-base sm:text-sm focus:ring-4 <?= $salah ? 'border-red-500 bg-red-50 text-red-900 focus:border-red-500 focus:ring-red-100' : ($otomatis ? 'border-gray-200 bg-gray-100 text-gray-900' : 'border-gray-300 bg-white text-gray-900 focus:border-primary-600 focus:ring-primary-100') ?>" id="<?= $id ?>-<?= $kotak ?>" name="hasil[<?= $h['id'] ?>][<?= $kotak ?>]" data-kotak="<?= $kotak ?>"
                                                value="<?= esc($otomatis ? ($h['peringkat'] === null ? '' : (string) $h['peringkat']) : $nilai($h, $kotak, $h[$kotak] === null ? '' : (string) $h[$kotak]), 'attr') ?>"<?= $otomatis ? ' readonly tabindex="-1" title="Dihitung sistem dari prestasi semua ' . esc($sebutanGabungan, 'attr') . '" data-peringkat-otomatis' : '' ?>>
                                        </td>
                                    <?php endforeach ?>
                                    <td class="min-w-40 px-3 py-3">
                                        <?php if (! $beregu) : ?><span class="font-semibold text-gray-600"><?= esc((string) $h['nomor_dada']) ?></span><?php endif ?>
                                        <span class="font-semibold break-words text-gray-900"><?= esc($h['nama']) ?></span>
                                        <?php if (! $beregu) : ?><span class="block text-sm break-words text-gray-600"><?= esc($h['sekolah']) ?></span><?php endif ?>
                                        <?php // Versi baris (F9-09): simpanan ditolak bila baris ini sudah diubah di Isian wasit sejak halaman dibuka. ?>
                                        <input type="hidden" name="hasil[<?= $h['id'] ?>][versi]" value="<?= $h['versi'] ?>">
                                        <p class="mt-1 flex items-start gap-1 rounded bg-yellow-100 px-1.5 py-0.5 text-xs font-semibold text-yellow-900" data-tanda-sama hidden><?= ikon('triangle-alert', 'mt-px size-3.5 shrink-0') ?><span><?= esc(UrutPeringkat::TANDA_SAMA) ?></span></p>
                                        <?php if (isset($ulangAdmin[$h['id']]) || ($h['tanding_ulang'] ?? null) !== null) : ?>
                                            <?php // Tanding ulang (K400): urutan hasil tanding ulang, 1 = terbaik; peringkat yang sama dihitung ulang saat disimpan. ?>
                                            <div class="mt-2 flex items-center gap-2" data-tanding-ulang>
                                                <label class="text-xs font-semibold text-gray-700" for="<?= $id ?>-tanding_ulang">Tanding ulang</label>
                                                <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" class="kotak-angka-lapangan block w-12 rounded-lg border border-gray-300 bg-white p-1.5 text-center text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm" id="<?= $id ?>-tanding_ulang" name="hasil[<?= $h['id'] ?>][tanding_ulang]" data-kotak="tanding_ulang" placeholder="–"
                                                    value="<?= esc($nilai($h, 'tanding_ulang', ($h['tanding_ulang'] ?? null) === null ? '' : (string) $h['tanding_ulang']), 'attr') ?>" title="Urutan hasil tanding ulang di antara atlet yang sama di 3 besar: 1 untuk yang terbaik">
                                            </div>
                                        <?php endif ?>
                                    </td>
                                    <?php if ($multi) : ?>
                                        <?php foreach ($komponen as $i => $k) : ?>
                                            <?php $r = $h['rincian'][$i] ?? null; $idK = $id . '-' . $k['kode']; ?>
                                            <td class="px-3 py-3">
                                                <label class="sr-only" for="<?= esc($idK, 'attr') ?>"><?= esc($k['nama']) ?> <?= esc($h['nama']) ?></label>
                                                <input type="text" inputmode="decimal" class="kotak-prestasi <?= $kelasKotak($salah, $r !== null && $r['luar'] !== null) ?>" id="<?= esc($idK, 'attr') ?>"
                                                    name="hasil[<?= $h['id'] ?>][komponen][<?= esc($k['kode'], 'attr') ?>]" data-kotak="komponen" placeholder="<?= esc(Prestasi::contoh((string) $k['jenis'], (string) $k['nama']), 'attr') ?>" value="<?= esc($nilaiK($h, $k['kode']), 'attr') ?>"
                                                    <?= $salah ? 'aria-invalid="true" aria-describedby="' . $id . '-galat"' : '' ?>>
                                                <?php if ($r !== null && $r['prestasi'] === '') : ?>
                                                    <p class="mt-1 text-xs text-gray-600" data-poin-komponen>kosong, 0 poin</p>
                                                <?php endif ?>
                                                <?php if ($r !== null && $r['prestasi'] !== '') : ?>
                                                    <p class="mt-1 text-xs<?= $r['luar'] !== null ? ' font-semibold text-yellow-800' : ' text-gray-600' ?>" data-poin-komponen><?= $r['poin'] ?> poin<?= $r['luar'] !== null ? ', di luar tabel' : '' ?></p>
                                                <?php endif ?>
                                                <?php // Percobaan komponen Trilomba jarak dari Isian wasit (F17-11), hanya ditampilkan. ?>
                                                <?php if ($h['percobaan'] !== null) : ?>
                                                    <p class="mt-1 text-xs text-gray-600" data-percobaan>Percobaan: <?= esc(implode(' / ', array_map(static fn (string $p): string => $p === '' ? '–' : $p, $h['percobaan_teks']))) ?></p>
                                                <?php endif ?>
                                            </td>
                                        <?php endforeach ?>
                                        <td class="px-3 py-3 text-end font-semibold text-gray-900" data-total-poin data-nilai="<?= $h['prestasi'] === null ? '' : (int) $h['prestasi'] ?>">
                                            <?= esc($h['prestasi_teks']) ?>
                                            <?php if ($salah) : ?><p id="<?= $id ?>-galat" class="mt-1 text-start text-sm font-medium text-red-700"><?= esc($galat[$h['id']]) ?></p><?php endif ?>
                                        </td>
                                    <?php else : ?>
                                    <td class="px-3 py-3">
                                        <label class="sr-only" for="<?= $id ?>-prestasi"><?= esc(Istilah::web('prestasi')) ?> <?= esc($h['nama']) ?></label>
                                        <?php // Lompat Tinggi dengan tanda O/X (K377): prestasi = best dari tanda, hanya dibaca. ?>
                                        <?php $dariTanda = $tinggi && ($h['ketinggian'] ?? null) !== null && LompatTinggi::terbaik($h['ketinggian']) !== null; ?>
                                        <input type="text" inputmode="decimal" data-kotak="prestasi" class="kotak-prestasi <?= $kelasKotak($salah) ?><?= $dariTanda ? ' bg-gray-100' : '' ?>" id="<?= $id ?>-prestasi"
                                            name="hasil[<?= $h['id'] ?>][prestasi]" placeholder="<?= esc($contoh, 'attr') ?>" value="<?= esc($dariTanda ? $h['prestasi_isian'] : $nilai($h, 'prestasi', $h['prestasi_isian']), 'attr') ?>"
                                            <?= $dariTanda ? 'readonly title="Best dari tanda O/X di Isian wasit"' : '' ?>
                                            <?= $salah ? 'aria-invalid="true" aria-describedby="' . $id . '-galat"' : '' ?>>
                                        <?php if ($h['percobaan'] !== null) : ?>
                                            <p class="mt-1 text-xs text-gray-600" data-percobaan>Percobaan: <?= esc(implode(' / ', array_map(static fn (string $p): string => $p === '' ? '–' : $p, $h['percobaan_teks']))) ?></p>
                                        <?php endif ?>
                                        <?php // Isian laporan dari Isian wasit (F15-14), hanya ditampilkan. ?>
                                        <?php if (($h['angin_percobaan'] ?? null) !== null) : ?>
                                            <p class="mt-1 text-xs text-gray-600" data-angin-percobaan>Angin: <?= esc(implode(' / ', array_map(static fn (string $a): string => $a === '' ? '–' : $a, $h['angin_teks']))) ?></p>
                                        <?php endif ?>
                                        <?php if (($h['ketinggian'] ?? null) !== null) : ?>
                                            <p class="mt-1 text-xs text-gray-600" data-ketinggian>Ketinggian: <?= esc(LompatTinggi::ringkasan($h['ketinggian'])) ?></p>
                                        <?php endif ?>
                                        <?php if ($salah) : ?><p id="<?= $id ?>-galat" class="mt-1 text-sm font-medium text-red-700"><?= esc($galat[$h['id']]) ?></p><?php endif ?>
                                    </td>
                                    <?php endif ?>
                                    <td class="px-3 py-3">
                                        <label class="sr-only" for="<?= $id ?>-keterangan">Keterangan <?= esc($h['nama']) ?></label>
                                        <select class="<?= $kelasKotak(false) ?>" id="<?= $id ?>-keterangan" name="hasil[<?= $h['id'] ?>][keterangan]" data-kotak="keterangan">
                                            <option value="">–</option>
                                            <?php foreach (Peringkat::pilihan(Peringkat::jenisKeterangan($nomor)) as $kode => $arti) : ?>
                                                <option value="<?= $kode ?>" title="<?= esc($arti, 'attr') ?>"<?= $nilai($h, 'keterangan', (string) $h['keterangan']) === $kode ? ' selected' : '' ?>><?= esc(Istilah::kode($kode)) ?></option>
                                            <?php endforeach ?>
                                        </select>
                                        <?php // Pasal diskualifikasi (F11-05), disimpan bila keterangan DQ; skrip hanya menampilkannya saat Ket. = DQ atau sudah berisi (K391 butir 3). ?>
                                        <div data-pasal-dq>
                                            <label class="sr-only" for="<?= $id ?>-pasal">Pasal DQ <?= esc($h['nama']) ?></label>
                                            <input type="text" class="mt-1 <?= $kelasKotak(false) ?>" id="<?= $id ?>-pasal" name="hasil[<?= $h['id'] ?>][pasal]" maxlength="<?= Peringkat::PANJANG_PASAL ?>" placeholder="Pasal DQ" autocomplete="off"
                                                value="<?= esc($nilai($h, 'pasal', (string) $h['pasal']), 'attr') ?>">
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap gap-2">
                    <?= komponen('tombol', ['label' => 'Simpan hasil', 'tipe' => 'submit', 'ikon' => 'save']) ?>
                    <?= komponen('tombol', ['label' => 'Kembali ke ' . $nomor['nama'], 'href' => site_url('admin/hasil/nomor/' . $nomor['id']), 'varian' => 'hantu', 'ikon' => 'arrow-left']) ?>
                </div>
            </form>
        <?php endif ?>
    </section>

    <?php
    $sebelum       ??= [];
    $galatIsiUlang ??= [];
    $isianIsiUlang ??= [];
    $aturanIsiUlang ??= [];
    ?>
    <details class="group rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="peserta"<?= $hasil === [] || $galatIsiUlang !== [] ? ' open' : '' ?>>
        <summary class="lipat <?= $ringkasPanel ?>">
            <span><span class="block text-lg font-bold text-gray-900" id="judul-peserta">Peserta babak</span><span class="block text-sm text-gray-600"><?= count($hasil) ?> <?= $beregu ? 'regu' : 'atlet' ?> ikut babak ini</span></span>
            <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open:rotate-180') ?>
        </summary>
        <p class="mt-3 text-sm text-gray-600">Centang <?= $beregu ? 'regu' : 'atlet' ?> yang ikut babak ini. Calon peserta: <?= $beregu ? 'regu' : 'atlet' ?> dari pendaftaran Lunas di nomor ini. Peserta yang dikeluarkan kehilangan prestasinya di babak ini.</p>
        <?php if ($pilihan === []) : ?>
            <p class="mt-3 text-sm text-gray-600" id="calon-kosong">Belum ada <?= $beregu ? 'regu' : 'atlet' ?> dari pendaftaran Lunas di nomor ini.</p>
        <?php else : ?>
            <form action="<?= site_url('admin/hasil/babak/' . $babak['id'] . '/peserta') ?>" method="post" class="mt-4 space-y-4"<?= $hasil === [] ? '' : ' data-konfirmasi="Peserta yang tidak dicentang akan dikeluarkan dari babak ini. Prestasinya di babak ini ikut terhapus." data-konfirmasi-judul="Simpan peserta?" data-konfirmasi-tombol="Simpan peserta" data-konfirmasi-jenis="utama"' ?>>
                <?= csrf_field() ?>
                <?php // Pilih banyak sekaligus (F17-17): tampil bila skrip jalan. ?>
                <div class="flex flex-wrap items-center gap-2" data-pilih-peserta hidden>
                    <?= komponen('tombol', ['label' => 'Centang semua', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'list-checks', 'atribut' => ['data-centang-peserta' => 'semua']]) ?>
                    <?= komponen('tombol', ['label' => 'Kosongkan centang', 'varian' => 'hantu', 'ukuran' => 'kecil', 'ikon' => 'square', 'atribut' => ['data-centang-peserta' => 'kosong']]) ?>
                    <p class="text-sm font-semibold text-gray-700" role="status" aria-live="polite" data-hitung-peserta></p>
                </div>
                <div class="grid gap-x-4 sm:grid-cols-2">
                    <?php foreach ($pilihan as $kunci => $p) : ?>
                        <?php $idKotak = 'peserta-' . substr(md5($kunci), 0, 10); ?>
                        <label class="inline-flex min-h-11 min-w-0 items-center gap-2 text-sm text-gray-900" for="<?= $idKotak ?>">
                            <input class="size-4 shrink-0 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" name="peserta[]" id="<?= $idKotak ?>" value="<?= esc($kunci, 'attr') ?>"<?= $p['ikut'] ? ' checked' : '' ?>>
                            <span class="min-w-0 break-words">
                                <?php if ($p['nomor_dada'] !== null) : ?><span class="font-semibold"><?= esc((string) $p['nomor_dada']) ?></span><?php endif ?>
                                <?= esc($p['nama']) ?><?= $beregu ? '' : ' <span class="text-gray-600">' . esc($p['sekolah']) . '</span>' ?>
                            </span>
                        </label>
                    <?php endforeach ?>
                </div>
                <?= komponen('tombol', ['label' => 'Simpan peserta', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'users']) ?>
            </form>
        <?php endif ?>

        <?php if ($hasil !== [] || $sebelum !== []) : ?>
            <?php
            // Kosongkan atau isi ulang babak yang terlanjur terisi (F17-15, K341).
            $sebutanPeserta = $beregu ? 'regu' : 'atlet';
            $akibat         = ($hasil === [] ? '' : 'Ada ' . count($hasil) . ' ' . $sebutanPeserta . ' di babak ini. Semuanya dikeluarkan beserta prestasi, peringkat, heat, dan lintasannya; kunci daftar heat dibuka. ')
                . ($terbit ? 'Hasil nomor ini sudah terbit, jadi perubahan langsung tampil untuk umum. ' : '');
            $dariPilih      = (string) ($isianIsiUlang['dari_babak'] ?? ($sebelum === [] ? '' : $sebelum[array_key_last($sebelum)]['id']));
            // Cara lolos (K407): bawaan Menurut aturan lolos bila babak asal terpilih punya aturan.
            $caraIsiUlang   = (string) ($isianIsiUlang['cara'] ?? (isset($aturanIsiUlang[(int) $dariPilih]) ? 'aturan' : 'teratas'));
            $namaSebelum    = array_column($sebelum, 'nama', 'id');
            ?>
            <div class="mt-5 space-y-4 border-t border-gray-200 pt-4" id="isi-ulang" data-isi-ulang>
                <div>
                    <h3 class="text-base font-bold text-gray-900">Kosongkan atau isi ulang babak</h3>
                    <p class="mt-1 text-sm text-gray-600">Untuk babak yang terlanjur terisi peserta yang salah. Peserta lama dikeluarkan beserta prestasi dan heat-nya, lalu babak bisa diisi lagi dari peringkat terbaik babak sebelumnya. Peringkat babak yang dibagi beberapa heat dihitung dari prestasi semua heat. Foto lembar juri tetap tersimpan.</p>
                </div>
                <?php if ($sebelum !== []) : ?>
                    <form action="<?= site_url('admin/hasil/babak/' . $babak['id'] . '/isi-ulang') ?>" method="post" class="grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-3" novalidate
                        data-konfirmasi="<?= esc($akibat . 'Babak ' . $babak['nama'] . ' lalu diisi yang lolos dari babak asal yang dipilih.', 'attr') ?>" data-konfirmasi-judul="Isi ulang <?= esc($babak['nama'], 'attr') ?>?" data-konfirmasi-tombol="Isi ulang" data-konfirmasi-jenis="<?= $hasil === [] ? 'utama' : 'bahaya' ?>">
                        <?= csrf_field() ?>
                        <div>
                            <label for="isi-ulang-dari" class="<?= kelas_label() ?>">Lolos dari babak</label>
                            <select class="<?= kelas_isian(isset($galatIsiUlang['dari_babak'])) ?>" id="isi-ulang-dari" name="dari_babak"<?= isset($galatIsiUlang['dari_babak']) ? ' aria-invalid="true" aria-describedby="isi-ulang-dari-galat"' : '' ?>>
                                <?php foreach ($sebelum as $b) : ?>
                                    <option value="<?= $b['id'] ?>"<?= $dariPilih === (string) $b['id'] ? ' selected' : '' ?>><?= esc(Istilah::babak($b['nama'])) ?> (<?= $b['peserta'] ?> <?= $sebutanPeserta ?>)</option>
                                <?php endforeach ?>
                            </select>
                            <?php if (isset($galatIsiUlang['dari_babak'])) : ?><p id="isi-ulang-dari-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galatIsiUlang['dari_babak']) ?></p><?php endif ?>
                        </div>
                        <?php if ($aturanIsiUlang !== []) : ?>
                            <fieldset class="sm:col-span-2 lg:col-span-3" data-cara-isi-ulang>
                                <legend class="<?= kelas_label() ?>">Cara lolos</legend>
                                <div class="flex flex-col">
                                    <?php foreach (['aturan' => 'Menurut aturan lolos', 'teratas' => 'Peringkat teratas'] as $kode => $teks) : ?>
                                        <label class="inline-flex min-h-11 items-center gap-2 text-sm text-gray-900" for="isi-ulang-cara-<?= $kode ?>">
                                            <input class="size-4 border-gray-300 text-primary-700 focus:ring-primary-300" type="radio" name="cara" id="isi-ulang-cara-<?= $kode ?>" value="<?= $kode ?>"<?= $caraIsiUlang === $kode ? ' checked' : '' ?>>
                                            <?= $teks ?>
                                        </label>
                                    <?php endforeach ?>
                                </div>
                                <ul class="mt-1 list-disc space-y-1 ps-5 text-sm text-gray-600" data-aturan-isi-ulang>
                                    <?php foreach ($aturanIsiUlang as $asal => $a) : ?>
                                        <li>Dari <?= esc(Istilah::babak((string) ($namaSebelum[$asal] ?? ''))) ?> (<?= (int) $a['heat'] ?> heat): <?= esc(AturanLolos::teksLolos($a)) ?>.</li>
                                    <?php endforeach ?>
                                </ul>
                                <p class="mt-1 text-sm text-gray-600">Bila ada prestasi sama di batas, babak tidak diisi ulang; tentukan siapa yang lolos di Susun babak berikut. <a href="<?= site_url('admin/pengaturan/aturan-lolos') ?>" class="font-semibold text-primary-700 underline">Ubah aturan lolos</a></p>
                                <?php if (isset($galatIsiUlang['aturan'])) : ?><p class="mt-1.5 text-sm font-medium text-red-700" data-galat-aturan><?= esc($galatIsiUlang['aturan']) ?></p><?php endif ?>
                            </fieldset>
                        <?php elseif (isset($galatIsiUlang['aturan'])) : ?>
                            <p class="text-sm font-medium text-red-700 sm:col-span-2 lg:col-span-3" data-galat-aturan><?= esc($galatIsiUlang['aturan']) ?></p>
                        <?php endif ?>
                        <div>
                            <label for="isi-ulang-lolos" class="<?= kelas_label() ?>">Peringkat teratas yang lolos</label>
                            <input type="number" min="1" max="999" inputmode="numeric" class="<?= kelas_isian(isset($galatIsiUlang['jumlah_lolos'])) ?>" id="isi-ulang-lolos" name="jumlah_lolos" placeholder="Misalnya 8" value="<?= esc((string) ($isianIsiUlang['jumlah_lolos'] ?? ''), 'attr') ?>"<?= isset($galatIsiUlang['jumlah_lolos']) ? ' aria-invalid="true" aria-describedby="isi-ulang-lolos-galat"' : ' aria-describedby="isi-ulang-lolos-bantu"' ?>>
                            <?php if (isset($galatIsiUlang['jumlah_lolos'])) : ?>
                                <p id="isi-ulang-lolos-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galatIsiUlang['jumlah_lolos']) ?></p>
                            <?php else : ?>
                                <p id="isi-ulang-lolos-bantu" class="mt-1.5 text-sm text-gray-600">Peringkat sama di batas ikut lolos.<?= $aturanIsiUlang === [] ? '' : ' Hanya untuk Peringkat teratas.' ?></p>
                            <?php endif ?>
                        </div>
                        <div>
                            <?= komponen('tombol', ['label' => 'Isi ulang dari babak sebelumnya', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'list-restart']) ?>
                        </div>
                    </form>
                <?php endif ?>
                <?php if ($hasil !== []) : ?>
                    <form action="<?= site_url('admin/hasil/babak/' . $babak['id'] . '/kosongkan') ?>" method="post" data-kosongkan-babak
                        data-konfirmasi="<?= esc($akibat . 'Babak ' . $babak['nama'] . ' tetap ada tanpa peserta.', 'attr') ?>" data-konfirmasi-judul="Kosongkan <?= esc($babak['nama'], 'attr') ?>?" data-konfirmasi-tombol="Kosongkan babak" data-konfirmasi-jenis="bahaya">
                        <?= csrf_field() ?>
                        <?= komponen('tombol', ['label' => 'Kosongkan babak', 'tipe' => 'submit', 'varian' => 'bahaya-garis', 'ikon' => 'eraser']) ?>
                    </form>
                <?php endif ?>
            </div>
        <?php endif ?>
    </details>

    <?php
    // Jadwal babak (F9-07): sama dengan baris babak ini di Jadwal pertandingan.
    $jadwal      ??= ['tanggal' => null, 'jam' => null, 'lokasi' => ''];
    $galatJadwal ??= [];
    $isianJadwal ??= [];
    $nilaiJadwal = static fn (string $kotak, string $asal): string => is_string($isianJadwal[$kotak] ?? null) ? $isianJadwal[$kotak] : $asal;
    $tandaJadwal = static fn (string $kotak, string $id): string => isset($galatJadwal[$kotak]) ? ' aria-invalid="true" aria-describedby="' . $id . '-galat"' : '';
    $pesanJadwal = static fn (string $kotak, string $id): string => isset($galatJadwal[$kotak]) ? '<p id="' . $id . '-galat" class="mt-1.5 text-sm font-medium text-red-700">' . esc($galatJadwal[$kotak]) . '</p>' : '';
    ?>
    <?php if (($ikutKomponen ?? null) !== null) : ?>
    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="jadwal-babak" aria-labelledby="judul-jadwal-babak" data-jadwal-komponen>
        <h2 class="text-lg font-bold text-gray-900" id="judul-jadwal-babak">Jadwal babak</h2>
        <p class="mt-2 text-sm text-gray-600">
            Trilomba ini tidak punya jadwal sendiri karena yang dilombakan nomor komponennya. Babak ini tidak tampil di halaman Jadwal, dan untuk Buku Hasil per hari, videotron, serta saringan Hari dan Sesi ikut komponen terakhirnya:
            <strong class="font-semibold text-gray-900"><?= esc($ikutKomponen['tanggal'] === null ? 'komponennya belum dijadwalkan' : $ringkasJadwal(['tanggal' => $ikutKomponen['tanggal'], 'jam' => $ikutKomponen['jam'], 'lokasi' => ''])) ?></strong>.
            Ubah jadwalnya di nomor komponen.
        </p>
    </section>
    <?php else : ?>
    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="jadwal-babak" aria-labelledby="judul-jadwal-babak">
        <details class="group"<?= $galatJadwal !== [] ? ' open' : '' ?>>
        <summary class="lipat <?= $ringkasPanel ?>">
            <span><span class="block text-lg font-bold text-gray-900" id="judul-jadwal-babak">Jadwal babak</span><span class="block text-sm text-gray-600" data-ringkas-jadwal><?= esc($ringkasJadwal($jadwal)) ?></span></span>
            <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open:rotate-180') ?>
        </summary>
        <p class="mt-3 text-sm text-gray-600">
            Tanggal, jam mulai, lokasi, dan kode babak ini di halaman Jadwal. Semua babak bisa diisi sekaligus di
            <a href="<?= site_url('admin/jadwal-pertandingan') ?>" class="font-semibold text-primary-700 underline">Jadwal pertandingan</a>.
        </p>
        <form action="<?= site_url('admin/hasil/babak/' . $babak['id'] . '/jadwal') ?>" method="post" class="mt-4 space-y-4" novalidate>
            <?= csrf_field() ?>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
                <div class="sm:col-span-2 lg:col-span-5">
                    <label for="jadwal-tanggal" class="<?= kelas_label() ?>">Tanggal</label>
                    <input type="date" class="<?= kelas_isian(isset($galatJadwal['tanggal'])) ?>" id="jadwal-tanggal" name="tanggal" value="<?= esc($nilaiJadwal('tanggal', (string) $jadwal['tanggal']), 'attr') ?>"<?= JadwalPertandingan::rentangIsian() ?><?= $tandaJadwal('tanggal', 'jadwal-tanggal') ?>>
                    <?= $pesanJadwal('tanggal', 'jadwal-tanggal') ?>
                </div>
                <div class="lg:col-span-2">
                    <?= komponen('isian_jam', ['label' => 'Jam mulai', 'nama' => 'jam_mulai', 'id' => 'jadwal-jam', 'nilai' => $nilaiJadwal('jam_mulai', (string) $jadwal['jam']), 'galat' => $galatJadwal['jam_mulai'] ?? null]) ?>
                </div>
                <div class="lg:col-span-2">
                    <label for="jadwal-acara" class="<?= kelas_label() ?>">Kode</label>
                    <input type="text" class="<?= kelas_isian(isset($galatJadwal['nomor_acara'])) ?>" id="jadwal-acara" name="nomor_acara" inputmode="numeric" maxlength="4" placeholder="Boleh kosong" value="<?= esc($nilaiJadwal('nomor_acara', (string) $jadwal['nomor_acara']), 'attr') ?>"<?= $tandaJadwal('nomor_acara', 'jadwal-acara') ?>>
                    <?= $pesanJadwal('nomor_acara', 'jadwal-acara') ?>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="jadwal-lokasi" class="<?= kelas_label() ?>">Lokasi (boleh kosong)</label>
                    <input type="text" class="<?= kelas_isian(isset($galatJadwal['lokasi'])) ?>" id="jadwal-lokasi" name="lokasi" maxlength="<?= JadwalPertandingan::LOKASI_MAKSIMAL ?>" placeholder="Lintasan utama" value="<?= esc($nilaiJadwal('lokasi', $jadwal['lokasi']), 'attr') ?>"<?= $tandaJadwal('lokasi', 'jadwal-lokasi') ?>>
                    <?= $pesanJadwal('lokasi', 'jadwal-lokasi') ?>
                </div>
            </div>
            <?= komponen('tombol', ['label' => 'Simpan jadwal babak', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'calendar-check']) ?>
        </form>
        </details>
    </section>
    <?php endif ?>

    <details class="group rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="ubah-babak"<?= $galatBabak !== [] ? ' open' : '' ?>>
        <summary class="lipat <?= $ringkasPanel ?>">
            <span><span class="block text-lg font-bold text-gray-900" id="judul-ubah-babak">Ubah jenis babak</span><span class="block text-sm text-gray-600"><?= esc($babak['nama']) ?><?= in_array($babak['nama'], HasilLomba::JENIS_BABAK, true) ? '' : ' (nama lama)' ?><?= $final ? ', babak Final' : '' ?></span></span>
            <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open:rotate-180') ?>
        </summary>
        <form action="<?= site_url('admin/hasil/babak/' . $babak['id'] . '/ubah') ?>" method="post" class="mt-4 space-y-4" novalidate>
            <?= csrf_field() ?>
            <div class="grid items-end gap-4 sm:grid-cols-2">
                <div>
                    <?php $namaLama = in_array($babak['nama'], HasilLomba::JENIS_BABAK, true) ? null : $babak['nama']; ?>
                    <label for="nama" class="<?= kelas_label() ?>">Jenis babak</label>
                    <select class="<?= kelas_isian(isset($galatBabak['nama'])) ?>" id="nama" name="nama"<?= isset($galatBabak['nama']) || isset($galatBabak['final']) ? ' aria-invalid="true" aria-describedby="nama-galat"' : '' ?> data-jenis-babak>
                        <?php if ($namaLama !== null) : ?><option value="<?= esc($namaLama, 'attr') ?>" selected><?= esc($namaLama) ?> (nama lama)</option><?php endif ?>
                        <?php // Trilomba utuh terkunci Final (F17-21, K346). ?>
                        <?php foreach (HasilLomba::hanyaFinal($babak['nomor']) ? ['Final'] : HasilLomba::JENIS_BABAK as $jenis) : ?>
                            <option value="<?= esc($jenis, 'attr') ?>"<?= $babak['nama'] === $jenis ? ' selected' : '' ?>><?= esc(Istilah::babak($jenis)) ?></option>
                        <?php endforeach ?>
                    </select>
                    <?php if (isset($galatBabak['nama']) || isset($galatBabak['final'])) : ?><p id="nama-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc(implode(' ', array_filter([$galatBabak['nama'] ?? null, $galatBabak['final'] ?? null]))) ?></p><?php endif ?>
                </div>
                <p class="text-sm text-gray-600"><?= HasilLomba::hanyaFinal($babak['nomor']) ? 'Trilomba hanya punya satu babak, yaitu Final.' : ($final ? 'Babak ini babak Final: juara I–III diambil dari sini.' : 'Juara I–III diambil dari babak Final.') ?></p>
            </div>
            <?= komponen('tombol', ['label' => 'Simpan babak', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'save']) ?>
        </form>
    </details>
</div>
<?= view('admin/_dialog_peringkat', [], ['saveData' => false]) ?>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<script src="<?= aset('js/urut-peringkat.js') ?>"></script>
<script src="<?= aset('js/admin-hasil-babak.js') ?>"></script>
<script src="<?= aset('js/pilih-tanggal.js') ?>"></script>
<script src="<?= aset('js/isian-jam.js') ?>"></script>
<?= $this->endSection() ?>
