<?php
/**
 * Navigasi halaman satu babak Lembar juri dan Isian wasit (F15-34, K304
 * butir 1): Kembali ke daftar (dengan saringan yang dipakai saat membuka) dan
 * Babak berikutnya di sesi yang sama (tidak tampil di babak terakhir sesi).
 * Isian yang belum tersimpan tetap dilindungi peringatan `beforeunload` dan
 * cadangan lokal Isian wasit (K237). Data dari `JuriController::dataNavigasi()`.
 *
 * @var string                    $alamat       halaman daftar, misalnya `admin/wasit`
 * @var string                    $alamatDaftar alamat lengkap daftar dengan saringan
 * @var string                    $kueriDaftar  kueri saringan daftar (boleh kosong)
 * @var array<string, mixed>|null $berikutnya   babak berikutnya (`LembarJuri::daftar()`)
 */

use App\Controllers\Admin\JuriController;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Istilah;

// ikon-sprite: arrow-left arrow-right
?>
<nav class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-stretch" aria-label="Pindah babak" data-navigasi-babak>
    <?= komponen('tombol', ['label' => 'Kembali ke daftar', 'href' => $alamatDaftar, 'varian' => 'kedua', 'ikon' => 'arrow-left', 'kelas' => 'w-full sm:w-auto', 'atribut' => ['data-kembali-daftar' => '1']]) ?>
    <?php if ($berikutnya !== null) : ?>
        <?php
        $namaBerikutnya = JadwalPertandingan::awalanAcara($berikutnya['nomor_acara']) . Istilah::namaNomor($berikutnya['nomor_lengkap'], $berikutnya['kategori']) . ' ' . Istilah::kelompokUmur($berikutnya['kelompok_umur']) . ' · ' . Istilah::babak($berikutnya['babak']);
        $jamBerikutnya  = $berikutnya['jam'] === null ? '' : jam_id($berikutnya['jam']) . ' · ';
        ?>
        <?= komponen('tombol', [
            'labelHtml' => '<span class="flex min-w-0 flex-col items-start text-start leading-tight"><span>Babak berikutnya</span><span class="max-w-full truncate text-xs font-normal opacity-90 max-sm:max-w-36">' . esc($jamBerikutnya . $namaBerikutnya) . '</span></span>',
            'href'      => JuriController::alamatBabak($alamat, $berikutnya['id'], $kueriDaftar),
            'ikon'      => 'arrow-right',
            'ikonKanan' => true,
            'kelas'     => 'w-full justify-between sm:w-auto',
            'atribut'   => ['data-babak-berikutnya' => (string) $berikutnya['id'], 'aria-label' => 'Babak berikutnya: ' . $jamBerikutnya . $namaBerikutnya],
        ]) ?>
    <?php endif ?>
</nav>
