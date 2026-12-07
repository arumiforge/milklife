<?php
/**
 * Pengaturan > Videotron (F9-13, F11-09, `Admin\Pengaturan\VideotronController`):
 * sakelar semua alamat videotron (`/layar` dan turunannya), gambar latar,
 * rasio slide (K296 butir 5), lalu isi dan lama tiap tampilan papan putar
 * `/layar/putar`. Tata letak `admin_tw`. Pembagian babak selalu disebut Heat
 * (F13-11; pilihan Heat atau Seri K192 dihapus). Pilihan latar bawaan lama
 * (sapuan kuas, adegan 3D, biru polos, K192) dihapus F15-23: tanpa unggahan
 * videotron memakai gradien oranye atau biru seperti slide panitia (K296).
 *
 * @var CodeIgniter\View\View                                         $this
 * @var array{tampil: bool, lama: string, isi: list<string>, rasio: string} $isian
 * @var array<string, string>                                         $galat
 * @var array<string, string>                                         $pilihanIsi   kode => label (`PapanVideotron::ISI`)
 * @var string|null                                                   $latar        jalur gambar latar unggahan (`PapanVideotron::latar()`)
 * @var array<string, string>                                         $pilihanRasio kode => label (`PapanVideotron::RASIO`)
 */

use App\Libraries\Unggahan;


$kartu = kelas_kartu();
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Pengaturan videotron<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Videotron<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <p class="text-gray-700">
        Tampilan untuk videotron di arena. Operator videotron membuka daftar tampilan di /layar, mencari acaranya, lalu memilih satu tautan bernomor:
        Daftar atlet sebelum lomba atau Hasil setelah lomba. Satu tautan satu tampilan, paling banyak 8 baris, dan tidak berganti sendiri.
        Hanya daftar heat yang sudah dikunci dan hasil yang sudah diterbitkan yang tampil.
    </p>

    <div class="space-y-4">
        <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

        <form action="<?= site_url('admin/pengaturan/videotron') ?>" method="post" enctype="multipart/form-data" novalidate class="space-y-4">
            <?= csrf_field() ?>

            <section class="<?= $kartu ?>" aria-labelledby="judul-tampil-papan">
                <h2 id="judul-tampil-papan" class="mb-3 text-lg font-bold text-gray-900">Tampilkan videotron</h2>
                <label for="tampil" class="inline-flex min-h-11 cursor-pointer items-center gap-3">
                    <input type="checkbox" role="switch" id="tampil" name="tampil" value="1" class="peer sr-only"
                        aria-describedby="tampil-keterangan"<?= $isian['tampil'] ? ' checked' : '' ?>>
                    <span class="relative h-6 w-11 shrink-0 rounded-full bg-gray-300 transition-colors after:absolute after:start-[2px] after:top-[2px] after:size-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-primary-700 peer-checked:after:translate-x-full peer-focus-visible:ring-4 peer-focus-visible:ring-primary-300 rtl:peer-checked:after:-translate-x-full" aria-hidden="true"></span>
                    <span class="text-sm font-semibold text-gray-900">Tampilkan videotron di /layar</span>
                </label>
                <p id="tampil-keterangan" class="mt-1 break-words text-sm text-gray-600">
                    Bila dimatikan, daftar /layar dan semua tampilannya tidak bisa dibuka.
                    <?php if ($isian['tampil']) : ?>
                        Kirim alamat daftar ini ke operator videotron: <strong class="font-semibold text-gray-900"><?= esc(site_url('layar')) ?></strong>.
                    <?php endif ?>
                </p>
                <?php if ($isian['tampil']) : ?>
                    <div class="mt-3"><?= komponen('tombol', ['label' => 'Buka daftar tampilan', 'href' => site_url('layar'), 'varian' => 'kedua', 'ikon' => 'monitor', 'ukuran' => 'kecil', 'atribut' => ['target' => '_blank', 'rel' => 'noopener', 'data-buka-layar' => '']]) ?></div>
                <?php endif ?>
            </section>

            <div class="grid items-start gap-4 lg:grid-cols-2">
            <section class="<?= $kartu ?>" aria-labelledby="judul-latar-videotron" data-latar-videotron>
                <h2 id="judul-latar-videotron" class="mb-1 text-lg font-bold text-gray-900">Gambar latar</h2>
                <p class="mb-3 text-sm text-gray-600">Dipakai semua slide videotron. Bila kosong, videotron memakai latar bawaan seperti slide panitia: oranye untuk hasil dan klasemen, biru untuk daftar atlet dan hasil per sesi.</p>
                <?php if ($latar !== null) : ?>
                    <div class="mb-3 aspect-video w-full max-w-sm overflow-hidden rounded-lg border border-gray-200 bg-primary-950">
                        <img src="<?= esc(base_url($latar), 'attr') ?>" alt="Gambar latar videotron saat ini" class="size-full object-cover">
                    </div>
                <?php endif ?>
                <label for="latar" class="<?= kelas_label() ?>"><?= $latar === null ? 'Unggah gambar latar' : 'Ganti gambar latar' ?></label>
                <input type="file" class="block w-full max-w-md cursor-pointer rounded-lg border text-sm file:me-3 file:min-h-11 file:border-0 file:bg-gray-100 file:px-4 file:font-semibold file:text-gray-900 hover:file:bg-gray-200 <?= isset($galat['latar']) ? 'border-red-500 bg-red-50 text-red-900' : 'border-gray-300 bg-white text-gray-900' ?>" id="latar" name="latar"
                    accept="image/jpeg,image/png,image/webp" data-ukuran-maksimal="<?= Unggahan::BATAS_GAMBAR ?>"<?= isset($galat['latar']) ? ' aria-invalid="true"' : '' ?>
                    aria-describedby="latar-bantuan<?= isset($galat['latar']) ? ' latar-galat' : '' ?>">
                <?php if (isset($galat['latar'])) : ?>
                    <p id="latar-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galat['latar']) ?></p>
                <?php endif ?>
                <p id="latar-bantuan" class="mt-1.5 text-sm text-gray-600">JPG, PNG, atau WEBP, paling besar <?= esc(Unggahan::ukuranTeks(Unggahan::BATAS_GAMBAR)) ?>. Ukuran sebaiknya sama dengan rasio slide, misalnya 1920 × 1080 piksel untuk 16:9. Bagian atas gambar ditimpa judul putih dan sisanya ditutup 8 bilah biru tua, jadi pilih gambar yang tenang. Gambar tampil tanpa gerakan dan dipakai untuk semua slide.</p>
                <?php if ($latar !== null) : ?>
                    <label class="mt-2 inline-flex min-h-11 items-center gap-2" for="hapus_latar">
                        <input class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" value="1" id="hapus_latar" name="hapus_latar"
                            data-konfirmasi-centang="Gambar latar dihapus dari server saat pengaturan disimpan, dan videotron kembali memakai latar bawaan oranye dan biru." data-konfirmasi-tombol="Hapus gambar">
                        <span class="text-sm text-gray-900">Hapus gambar latar, kembali ke latar bawaan oranye dan biru</span>
                    </label>
                <?php endif ?>
            </section>

            <section class="<?= $kartu ?>" data-rasio-videotron>
                <fieldset aria-describedby="rasio-keterangan">
                    <legend class="text-lg font-bold text-gray-900">Rasio slide</legend>
                    <p id="rasio-keterangan" class="mb-3 mt-1 text-sm text-gray-600">Bentuk slide di semua tautan videotron. Slide selalu di tengah layar; sisa layar hitam. Pilih yang sama dengan bentuk videotron di arena. Satu tautan bisa diubah sendiri dengan <code>?rasio=4:3</code> di belakang alamatnya.</p>
                    <div class="grid gap-x-4 sm:grid-cols-2">
                        <?php foreach ($pilihanRasio as $kode => $label) : ?>
                            <label class="flex min-h-11 items-center gap-2" for="rasio-<?= esc(str_replace(':', '-', $kode), 'attr') ?>">
                                <input class="size-4 border-gray-300 text-primary-700 focus:ring-primary-300" type="radio" id="rasio-<?= esc(str_replace(':', '-', $kode), 'attr') ?>" name="rasio" value="<?= esc($kode, 'attr') ?>"<?= $isian['rasio'] === $kode ? ' checked' : '' ?>>
                                <span class="text-sm text-gray-900"><?= esc($label) ?></span>
                            </label>
                        <?php endforeach ?>
                    </div>
                </fieldset>
            </section>

            </div>

            <h2 class="pt-2 text-lg font-bold text-gray-900">Papan putar</h2>
            <p class="text-sm text-gray-700">
                Papan yang berganti sendiri di <?php if ($isian['tampil']) : ?><a href="<?= site_url('layar/putar') ?>" target="_blank" rel="noopener" class="font-semibold text-primary-700 underline">/layar/putar</a><?php else : ?>/layar/putar<?php endif ?>.
                Hanya dipakai bila panitia ingin videotron berjalan tanpa operator.
            </p>

            <div class="grid items-start gap-4 lg:grid-cols-2">
            <section class="<?= $kartu ?>">
                <fieldset aria-describedby="isi-keterangan<?= isset($galat['isi']) ? ' isi-galat' : '' ?>">
                    <legend class="text-lg font-bold text-gray-900">Isi papan putar</legend>
                    <p id="isi-keterangan" class="mb-3 mt-1 text-sm text-gray-600">
                        Berganti sendiri dengan urutan ini. Isi yang belum punya data dilewati.
                    </p>
                    <div class="space-y-1">
                        <?php foreach ($pilihanIsi as $kode => $label) : ?>
                            <div>
                                <label class="inline-flex min-h-11 items-center gap-2" for="isi-<?= esc($kode, 'attr') ?>">
                                    <input class="size-4 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" id="isi-<?= esc($kode, 'attr') ?>" name="isi[]" value="<?= esc($kode, 'attr') ?>"<?= isset($galat['isi']) ? ' aria-invalid="true"' : '' ?><?= in_array($kode, $isian['isi'], true) ? ' checked' : '' ?>>
                                    <span class="text-sm text-gray-900"><?= esc($label) ?></span>
                                </label>
                                <?php if (in_array($kode, ['jadwal', 'berlangsung'], true)) : ?>
                                    <span class="-mt-2 block ps-6 text-sm text-gray-600">Dari tanggal dan jam mulai babak di <a href="<?= site_url('admin/jadwal-pertandingan') ?>" class="font-semibold text-primary-700 underline">Jadwal pertandingan</a>.</span>
                                <?php endif ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($galat['isi'])) : ?>
                        <p id="isi-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galat['isi']) ?></p>
                    <?php endif ?>
                </fieldset>
            </section>

            <section class="<?= $kartu ?>" aria-labelledby="judul-lama-tampilan">
                <h2 id="judul-lama-tampilan" class="mb-4 text-lg font-bold text-gray-900">Lama tiap tampilan</h2>
                <label for="lama" class="<?= kelas_label() ?>">Lama (detik)</label>
                <input type="number" class="<?= kelas_isian(isset($galat['lama']), 'max-w-40') ?>" id="lama" name="lama"
                    value="<?= esc($isian['lama'], 'attr') ?>" min="5" max="120" step="1" inputmode="numeric"<?= isset($galat['lama']) ? ' aria-invalid="true"' : '' ?>
                    aria-describedby="lama-keterangan<?= isset($galat['lama']) ? ' lama-galat' : '' ?>">
                <?php if (isset($galat['lama'])) : ?>
                    <p id="lama-galat" class="mt-1.5 text-sm font-medium text-red-700"><?= esc($galat['lama']) ?></p>
                <?php endif ?>
                <p id="lama-keterangan" class="mt-1.5 text-sm text-gray-600">5 sampai 120 detik. Tabel yang panjang dibagi beberapa halaman. Tiap halaman tampil selama ini.</p>
            </section>

            </div>

            <?= komponen('tombol', ['label' => 'Simpan pengaturan videotron', 'tipe' => 'submit', 'ikon' => 'check']) ?>
        </form>

        <details class="group rounded-2xl border border-gray-200 bg-white shadow-lembut">
            <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 p-5 font-semibold text-gray-900 sm:px-6 [&::-webkit-details-marker]:hidden">
                Bila tulisan di videotron terlalu besar atau terlalu kecil
                <?= ikon('chevron-down', 'size-5 shrink-0 text-gray-500 transition-transform group-open:rotate-180') ?>
            </summary>
            <div class="space-y-2 px-4 pb-4 text-sm text-gray-700 sm:px-5">
                <p>Slide selalu 8 baris dan hurufnya mengecil sendiri bila nama atau sekolah panjang. Bila perlu, tambahkan pengaturan di belakang alamat slide, misalnya <code>/layar/nomor/12/1</code>:</p>
                <ul class="list-disc space-y-1 ps-5 break-words">
                    <li><code>?skala=1.2</code>: huruf 20% lebih besar (0.5 sampai 3). Huruf yang tidak muat tetap mengecil.</li>
                    <li><code>?rasio=32:9</code>: bentuk slide untuk tautan itu saja: <code>16:9</code>, <code>4:3</code>, <code>21:9</code>, <code>32:9</code>, <code>9:16</code>, atau <code>penuh</code>.</li>
                    <li>Bisa digabung: <code>?skala=1.2&amp;rasio=32:9</code>.</li>
                </ul>
            </div>
        </details>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
