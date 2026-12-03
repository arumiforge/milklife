<?php
/**
 * Isian wasit satu babak (F13-02, K223), tata letak Tailwind `admin_tw`,
 * untuk admin dan akun wasit. Data dari `Admin\WasitController::babak()`.
 *
 * - Tiap heat satu blok yang bisa dibuka-tutup (Buka semua, Tutup semua,
 *   `aset/js/admin-juri.js`), berisi foto lembar juri heat itu (penampil
 *   foto di samping pada layar lebar) dan satu formulir.
 * - Tiap atlet kartu ringkas: lintasan, BIB, nama, sekolah; isian lintasan,
 *   peringkat, urutan tiba, prestasi (waktu, poin, percobaan lompat/lempar
 *   dengan tombol X, atau komponen multi-lomba), keterangan, dan pasal DQ.
 *   Kartu bernomor urut otomatis per heat (F13-12, K232).
 *   3 kartu per baris di layar lebar (`lg`), 1 di ponsel; selama panel foto
 *   terbuka di samping, kartu bergeser ke sisi lain (`data-panel-foto`).
 * - Simpan per heat (`IsianWasit::simpanSeri()`): `aset/js/admin-wasit.js`
 *   mengirimnya tanpa memuat ulang halaman, jadi isian heat lain tetap di
 *   layar; tanpa skrip formulir dikirim biasa. Hasil apa adanya (K197).
 *
 * @var CodeIgniter\View\View $this
 * @var array<string, mixed>  $babak  `SeriLintasan::babak()`
 * @var array<int, array{peserta: list<array<string, mixed>>, foto: list<array<string, mixed>>, jam: string|null}> $seri `LembarJuri::heat()`
 * @var int|null              $buka    seri yang dibuka (`?seri=`)
 * @var array{seri: int, isian: array<int|string, mixed>, galat: array<int, string>}|null $kembali isian yang ditolak (tanpa skrip)
 * @var bool                  $admin   akun admin (tautan ke hasil nomor untuk Terbitkan, dan ke foto lembar juri)
 */

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\JenisHasil;
use App\Libraries\Hasil\LembarJuri;
use App\Libraries\Hasil\Peringkat;
use App\Libraries\Hasil\UnduhanSeri;

// ikon-sprite: chevron-down chevrons-up-down chevrons-down-up save trophy clipboard-pen users list-ordered
$nomor    = $babak['nomor'];
$jenis    = $nomor['jenis_hasil'];
$beregu   = $nomor['jenis'] === 'beregu';
$lintasan = $babak['aturan']['lintasan'];
$jadwal   = UnduhanSeri::jadwal($babak);
$komponen = $jenis === JenisHasil::MULTI ? $nomor['komponen'] : [];
$bisaIsi  = $jenis !== JenisHasil::MULTI || $komponen !== [];
$tangan   = $jenis === JenisHasil::WAKTU && ! empty($nomor['waktu_tangan']);
$pertama  = null;

foreach ($seri as $n => $s) {
    $kosong = array_filter($s['peserta'], static fn (array $p): bool => $p['prestasi'] === null && $p['keterangan'] === null);
    if ($s['peserta'] !== [] && $kosong !== []) {
        $pertama = $n;
        break;
    }
}
$pertama ??= array_key_first($seri);

$petunjuk = match (true) {
    $tangan                       => 'Waktu tangan: tulis waktu stopwatch seperti 12,34 atau 12,4; dibulatkan ke atas ke 0,1 detik saat tersimpan.',
    $jenis === JenisHasil::WAKTU => 'Tulis waktu seperti 12,34, atau 2:05,10 untuk lari jauh. Waktu foto finis boleh sampai seperseribu detik, misalnya 12,345.',
    $jenis === JenisHasil::JARAK => 'Tulis jarak tiap percobaan dalam meter, misalnya 3,45. Tekan X untuk percobaan gagal; kosongkan percobaan yang tidak dilakukan. Prestasinya jarak sah terjauh; bila semua X, keterangan NM terisi sendiri.',
    $jenis === JenisHasil::POIN  => 'Tulis poin akhir berupa angka bulat, misalnya 1250.',
    default                       => 'Tulis prestasi tiap komponen: waktu lari seperti 7,00 dan jarak dalam meter seperti 4,25. Poinnya dihitung dari tabel skor saat tersimpan.',
};

$kelasAngka = 'block h-11 w-full min-w-0 rounded-lg border border-gray-300 bg-white px-1 text-center text-lg font-bold text-gray-900 tabular-nums placeholder:font-normal placeholder:text-gray-400 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 aria-[invalid=true]:border-red-500 aria-[invalid=true]:bg-red-50';
$kelasTeks  = 'block h-11 w-full min-w-0 rounded-lg border border-gray-300 bg-white px-2 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm';
$label      = 'block text-xs font-semibold text-gray-600';
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Wasit <?= esc($babak['nama']) ?> <?= esc($nomor['nama']) ?> <?= esc($nomor['kelompok_umur']) ?><?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Isian wasit', 'alamat' => 'admin/wasit'], ['label' => $nomor['nama'] . ' ' . $nomor['kelompok_umur']], ['label' => $babak['nama']]]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="group/wasit space-y-4 p-4 sm:px-6 sm:py-4 lg:data-[panel-foto=kanan]:pe-[calc(42vw+2rem)] lg:data-[panel-foto=kiri]:ps-[calc(42vw-16rem)]" data-halaman-wasit data-ruang-penampil data-panel-foto="tutup">

    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" aria-labelledby="judul-babak-wasit">
        <h2 id="judul-babak-wasit" class="text-lg font-bold break-words text-gray-900"><?= esc(JadwalPertandingan::awalanAcara($babak['nomor_acara'])) ?><?= esc($nomor['nama']) ?> <?= esc($nomor['kelompok_umur']) ?> · <?= esc($babak['nama']) ?></h2>
        <p class="text-sm text-gray-600"><?= $jadwal === '' ? 'Jadwal menyusul' : esc($jadwal) ?> · <?= $babak['peserta'] ?> <?= $beregu ? 'regu' : 'peserta' ?></p>
        <p class="mt-2 text-sm text-gray-700">
            Isi tiap heat dari lembar wasit: <?= $lintasan ? 'lintasan' : 'urutan tampil' ?>, peringkat, urutan tiba, dan prestasi, lalu tekan Simpan di bawah heat itu.
            Sistem menyimpan persis seperti yang diisi dan tidak menghitung peringkat. Peringkat yang sama boleh. <?= esc($petunjuk) ?>
            Pilih DNS, DNF, atau DQ untuk peserta yang tidak start, tidak finis, atau didiskualifikasi; untuk DQ tulis pasalnya bila ada, misalnya TR16.8.
            <?php if ($jenis === JenisHasil::JARAK) : ?>Pilih r bila peserta mundur: prestasi sebelum mundur tetap dinilai.<?php endif ?>
        </p>
        <?php if ($admin) : ?>
            <div class="mt-3 flex flex-wrap gap-2">
                <?= komponen('tombol', ['label' => 'Hasil dan Terbitkan', 'href' => site_url('admin/hasil/nomor/' . $nomor['id']), 'varian' => 'kedua', 'ikon' => 'trophy']) ?>
                <?= komponen('tombol', ['label' => 'Foto lembar juri', 'href' => site_url('admin/juri/babak/' . $babak['id']), 'varian' => 'kedua', 'ikon' => 'clipboard-pen']) ?>
            </div>
        <?php endif ?>
        <?php if (! $bisaIsi) : ?>
            <div class="mt-3"><?= komponen('peringatan', ['jenis' => 'peringatan', 'judul' => 'Tabel skor belum dipilih', 'isi' => 'Nomor ini belum punya tabel skor, jadi hasilnya belum bisa diisi. ' . ($admin ? 'Pilih tabel skor dan komponennya di Pengaturan &gt; Nomor lomba.' : 'Minta admin panitia memilih tabel skornya.')]) ?></div>
        <?php endif ?>
    </section>

    <?php if ($seri === []) : ?>
        <?= komponen('kosong', ['padat' => true, 'gambar' => ['gambar/admin/kosong-admin.webp', 'gambar/keadaan/kosong-data.webp'], 'ikon' => 'users', 'judul' => 'Belum ada peserta', 'teks' => $admin ? 'Babak ini belum punya peserta. Atur pesertanya di halaman hasil babak atau di Heat dan lintasan.' : 'Babak ini belum punya peserta. Minta admin panitia mengatur pesertanya, lalu muat ulang halaman ini.']) ?>
    <?php else : ?>
        <div class="flex flex-wrap gap-2" data-tombol-blok hidden>
            <?= komponen('tombol', ['label' => 'Buka semua', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'chevrons-up-down', 'kelas' => 'min-h-11', 'atribut' => ['data-buka-semua' => '1']]) ?>
            <?= komponen('tombol', ['label' => 'Tutup semua', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'chevrons-down-up', 'kelas' => 'min-h-11', 'atribut' => ['data-tutup-semua' => '1']]) ?>
        </div>

        <?php foreach ($seri as $n => $s) : ?>
            <?php
            $nama    = LembarJuri::namaSeri($babak, $n);
            $ulang   = $kembali !== null && $kembali['seri'] === $n ? $kembali : null;
            $terbuka = $ulang !== null || ($buka === null ? $n === $pertama : $buka === $n);
            $terisi  = count(array_filter($s['peserta'], static fn (array $p): bool => $p['prestasi'] !== null || $p['keterangan'] !== null));
            ?>
            <details id="seri-<?= $n ?>" class="group/seri scroll-mt-20 rounded-2xl border border-gray-200 bg-white shadow-lembut" data-blok-seri="<?= $n ?>"<?= $terbuka ? ' open' : '' ?>>
                <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 py-2.5 sm:px-5">
                    <span>
                        <span class="block text-lg font-bold text-gray-900"><?= esc($nama) ?><?= $s['jam'] === null ? '' : ' · ' . esc(jam_id($s['jam'])) ?></span>
                        <span class="block text-sm text-gray-600"><span data-terisi-seri><?= $terisi ?>/<?= count($s['peserta']) ?> terisi</span> · <?= count($s['foto']) ?> foto lembar juri</span>
                    </span>
                    <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open/seri:rotate-180') ?>
                </summary>
                <div class="space-y-4 border-t border-gray-100 p-3 sm:p-4">
                    <div>
                        <h3 class="mb-2 text-sm font-bold tracking-wide text-gray-700 uppercase">Foto lembar juri</h3>
                        <?= view('admin/juri/_foto_seri', ['foto' => $s['foto'], 'judul' => $nama, 'galeri' => 'seri-' . $n, 'ubah' => null], ['saveData' => false]) ?>
                    </div>

                    <?php if ($s['peserta'] !== [] && $bisaIsi) : ?>
                        <form action="<?= site_url('admin/wasit/babak/' . $babak['id']) ?>" method="post" novalidate class="space-y-3" data-form-seri="<?= $n ?>" aria-label="Isian <?= esc($nama, 'attr') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="seri" value="<?= $n ?>">
                            <ol class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3 lg:group-data-[panel-foto=kanan]/wasit:grid-cols-1 lg:group-data-[panel-foto=kiri]/wasit:grid-cols-1 2xl:group-data-[panel-foto=kanan]/wasit:grid-cols-2 2xl:group-data-[panel-foto=kiri]/wasit:grid-cols-2" aria-label="<?= $beregu ? 'Regu' : 'Atlet' ?> <?= esc($nama, 'attr') ?>">
                                <?php foreach (array_values($s['peserta']) as $urut => $p) : ?>
                                    <?php
                                    $id     = $p['id'];
                                    $awal   = 'w-' . $id;
                                    $dasar  = 'hasil[' . $id . ']';
                                    $isi    = is_array($ulang['isian'][$id] ?? null) ? $ulang['isian'][$id] : null;
                                    $nilai  = static fn (string $k, string $asal): string => is_string($isi[$k] ?? null) ? $isi[$k] : $asal;
                                    $salah  = $ulang['galat'][$id] ?? null;
                                    $tanpaCoba = $jenis === JenisHasil::JARAK && $p['percobaan'] === null && $p['prestasi'] !== null;
                                    ?>
                                    <li id="kartu-<?= $id ?>" class="rounded-xl border-2 border-gray-200 bg-white p-2.5 data-[keadaan=berubah]:border-oranye-300 data-[keadaan=galat]:border-red-500 data-[keadaan=tersimpan]:border-green-300"
                                        data-kartu-wasit="<?= $id ?>" data-keadaan="<?= $salah === null ? 'awal' : 'galat' ?>" aria-labelledby="<?= $awal ?>-nama">
                                        <input type="hidden" name="<?= $dasar ?>[versi]" value="<?= $p['versi'] ?>" data-versi>
                                        <div class="flex items-start gap-2">
                                            <span class="w-6 shrink-0 pt-2 text-end text-sm font-bold text-gray-500 tabular-nums" data-nomor-urut><?= $urut + 1 ?>.</span>
                                            <span class="flex w-10 shrink-0 flex-col items-center rounded-lg bg-primary-50 py-0.5 text-primary-900" title="<?= $lintasan ? 'Lintasan' : 'Urutan tampil' ?> dari daftar heat">
                                                <span class="text-[10px] font-semibold uppercase"><?= $lintasan ? 'Lint.' : 'Urut' ?></span>
                                                <span class="text-lg leading-tight font-extrabold tabular-nums"><?= $p['lintasan'] ?? '–' ?></span>
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <p id="<?= $awal ?>-nama" class="font-bold break-words text-gray-900"><?php if (! $beregu && ($p['nomor_dada'] ?? '') !== '') : ?><span class="tabular-nums" data-bib><?= esc((string) $p['nomor_dada']) ?></span> · <?php endif ?><?= esc($p['nama']) ?></p>
                                                <?php if (! $beregu) : ?><p class="truncate text-sm text-gray-600" title="<?= esc($p['sekolah'], 'attr') ?>"><?= esc($p['sekolah']) ?></p><?php endif ?>
                                            </div>
                                        </div>

                                        <div class="mt-2 grid grid-cols-3 gap-2">
                                            <?php foreach (['lintasan' => $lintasan ? 'Lintasan' : 'Urutan', 'peringkat' => 'Peringkat', 'urutan_tiba' => 'Tiba ke-'] as $kotak => $judul) : ?>
                                                <div class="min-w-0">
                                                    <label for="<?= $awal ?>-<?= $kotak ?>" class="<?= $label ?> text-center"><?= $judul ?></label>
                                                    <input type="text" id="<?= $awal ?>-<?= $kotak ?>" name="<?= $dasar ?>[<?= $kotak ?>]" value="<?= esc($nilai($kotak, $p[$kotak] === null ? '' : (string) $p[$kotak]), 'attr') ?>" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="3" placeholder="–" class="<?= $kelasAngka ?>" data-isian-wasit="<?= $kotak ?>">
                                                </div>
                                            <?php endforeach ?>
                                        </div>

                                        <?php if ($jenis === JenisHasil::JARAK) : ?>
                                            <fieldset class="mt-2">
                                                <legend class="<?= $label ?>">Percobaan (meter)</legend>
                                                <div class="grid grid-cols-3 gap-2">
                                                    <?php foreach ($p['percobaan_teks'] as $i => $teks) : ?>
                                                        <?php $teks = is_array($isi['percobaan'] ?? null) && is_string($isi['percobaan'][$i] ?? null) ? $isi['percobaan'][$i] : $teks; ?>
                                                        <div class="flex min-w-0 gap-1">
                                                            <label for="<?= $awal ?>-p<?= $i ?>" class="sr-only">Percobaan <?= $i + 1 ?></label>
                                                            <input type="text" id="<?= $awal ?>-p<?= $i ?>" name="<?= $dasar ?>[percobaan][]" value="<?= esc($teks, 'attr') ?>" inputmode="decimal" autocomplete="off" maxlength="6" placeholder="<?= $i + 1 ?>" class="<?= $kelasAngka ?> text-base" data-isian-wasit="percobaan" data-percobaan="<?= $i ?>">
                                                            <button type="button" hidden class="h-11 w-8 shrink-0 rounded-lg border border-gray-300 bg-white text-sm font-bold text-gray-700 hover:bg-gray-50 aria-pressed:border-red-600 aria-pressed:bg-red-600 aria-pressed:text-white" data-tombol-gagal="<?= $awal ?>-p<?= $i ?>" aria-pressed="<?= strtoupper($teks) === 'X' ? 'true' : 'false' ?>" aria-label="Percobaan <?= $i + 1 ?> gagal">X</button>
                                                        </div>
                                                    <?php endforeach ?>
                                                </div>
                                                <?php if ($tanpaCoba) : ?>
                                                    <label for="<?= $awal ?>-prestasi" class="<?= $label ?> mt-2">Prestasi tanpa percobaan (meter)</label>
                                                    <input type="text" id="<?= $awal ?>-prestasi" name="<?= $dasar ?>[prestasi]" value="<?= esc($nilai('prestasi', $p['prestasi_isian']), 'attr') ?>" inputmode="decimal" autocomplete="off" maxlength="8" class="<?= $kelasAngka ?>" data-isian-wasit="prestasi">
                                                    <p class="mt-1 text-xs text-gray-600">Diisi di halaman hasil tanpa percobaan. Bila percobaan diisi, prestasinya dihitung dari percobaan.</p>
                                                <?php else : ?>
                                                    <p class="mt-1 text-sm text-gray-700">Terbaik: <span class="font-semibold" data-terbaik><?= $p['prestasi'] === null ? '–' : esc($p['prestasi_teks']) ?></span></p>
                                                <?php endif ?>
                                            </fieldset>
                                        <?php elseif ($jenis === JenisHasil::MULTI) : ?>
                                            <div class="mt-2 grid grid-cols-2 gap-2">
                                                <?php foreach ($komponen as $i => $k) : ?>
                                                    <?php $r = $p['rincian'][$i] ?? null; ?>
                                                    <div class="min-w-0">
                                                        <label for="<?= $awal ?>-<?= esc($k['kode'], 'attr') ?>" class="<?= $label ?> truncate"><?= esc($k['nama']) ?></label>
                                                        <input type="text" id="<?= $awal ?>-<?= esc($k['kode'], 'attr') ?>" name="<?= $dasar ?>[komponen][<?= esc($k['kode'], 'attr') ?>]" value="<?= esc(is_string($isi['komponen'][$k['kode']] ?? null) ? $isi['komponen'][$k['kode']] : ($p['rincian_isian'][$k['kode']] ?? ''), 'attr') ?>" inputmode="decimal" autocomplete="off" maxlength="8" placeholder="<?= $k['jenis'] === JenisHasil::WAKTU ? '7,00' : '4,25' ?>" class="<?= $kelasAngka ?> text-base" data-isian-wasit="komponen">
                                                        <p class="text-xs text-gray-600" data-poin-komponen="<?= $i ?>"><?= $r === null || $r['prestasi'] === '' ? '' : esc($r['poin'] . ' poin' . ($r['luar'] !== null ? ', di luar tabel' : '')) ?></p>
                                                    </div>
                                                <?php endforeach ?>
                                            </div>
                                            <p class="mt-1 text-sm text-gray-700">Total: <span class="font-semibold" data-terbaik><?= $p['prestasi'] === null ? '–' : esc($p['prestasi_teks']) . ' poin' ?></span></p>
                                        <?php else : ?>
                                            <div class="mt-2">
                                                <label for="<?= $awal ?>-prestasi" class="<?= $label ?>"><?= $jenis === JenisHasil::WAKTU ? 'Waktu (detik)' : 'Poin' ?></label>
                                                <input type="text" id="<?= $awal ?>-prestasi" name="<?= $dasar ?>[prestasi]" value="<?= esc($nilai('prestasi', $p['prestasi_isian']), 'attr') ?>" inputmode="<?= $jenis === JenisHasil::POIN ? 'numeric' : 'decimal' ?>" autocomplete="off" maxlength="10" placeholder="<?= $jenis === JenisHasil::WAKTU ? ($tangan ? '12,4' : '12,34') : '1250' ?>" class="<?= $kelasAngka ?>" data-isian-wasit="prestasi">
                                            </div>
                                        <?php endif ?>

                                        <div class="mt-2 grid grid-cols-2 gap-2">
                                            <div class="min-w-0">
                                                <label for="<?= $awal ?>-keterangan" class="<?= $label ?>">Keterangan</label>
                                                <select id="<?= $awal ?>-keterangan" name="<?= $dasar ?>[keterangan]" class="<?= $kelasTeks ?>" data-isian-wasit="keterangan">
                                                    <option value="">Ada prestasi</option>
                                                    <?php foreach (Peringkat::pilihan($jenis) as $kode => $arti) : ?>
                                                        <option value="<?= $kode ?>"<?= $nilai('keterangan', (string) $p['keterangan']) === $kode ? ' selected' : '' ?>><?= $kode ?> – <?= esc($arti) ?></option>
                                                    <?php endforeach ?>
                                                </select>
                                            </div>
                                            <div class="min-w-0">
                                                <label for="<?= $awal ?>-pasal" class="<?= $label ?>">Pasal DQ</label>
                                                <input type="text" id="<?= $awal ?>-pasal" name="<?= $dasar ?>[pasal]" value="<?= esc($nilai('pasal', (string) $p['pasal']), 'attr') ?>" maxlength="<?= Peringkat::PANJANG_PASAL ?>" autocomplete="off" placeholder="TR16.8" class="<?= $kelasTeks ?>" data-isian-wasit="pasal">
                                            </div>
                                        </div>

                                        <p class="mt-2 min-h-5 text-sm font-medium text-red-700" data-galat-kartu<?= $salah === null ? ' hidden' : '' ?>><?= $salah === null ? '' : esc($salah) ?></p>
                                    </li>
                                <?php endforeach ?>
                            </ol>
                            <div class="flex flex-wrap items-center gap-3 rounded-xl bg-gray-50 p-3">
                                <?= komponen('tombol', ['label' => 'Simpan ' . mb_strtolower($nama), 'tipe' => 'submit', 'ikon' => 'save', 'atribut' => ['data-tombol-simpan-seri' => (string) $n]]) ?>
                                <p class="min-w-0 flex-1 text-sm font-semibold text-gray-700 data-[keadaan=galat]:text-red-700 data-[keadaan=tersimpan]:text-green-800" role="status" aria-live="polite" data-status-seri data-keadaan="<?= $ulang === null ? 'awal' : 'galat' ?>"><?= $ulang === null ? '' : 'Belum tersimpan. Betulkan kartu yang bertanda merah, lalu simpan lagi.' ?></p>
                            </div>
                        </form>
                    <?php elseif ($s['peserta'] === []) : ?>
                        <p class="text-sm text-gray-600">Heat ini tidak punya peserta lagi. Foto di atas tetap tersimpan.</p>
                    <?php endif ?>
                </div>
            </details>
        <?php endforeach ?>
    <?php endif ?>
</div>
<?= view('admin/juri/_penampil_foto', [], ['saveData' => false]) ?>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/admin-juri.js') ?>"></script>
<script src="<?= aset('js/admin-wasit.js') ?>"></script>
<?= $this->endSection() ?>
