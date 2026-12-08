<?php
/**
 * Satu atlet sebagai kartu (ponsel) dan baris tabel (layar lebar), F9-12.
 * Tanpa avatar sejak K244 (avatar tetap di panel admin dan Our Athletes).
 * Nomor atlet berjudul "BIB" (K248); nomor lomba berupa `lencana` (K247).
 * Istilah (F15-13): BIB, kelompok umur (KU), Putra/Putri, dan kata kategori
 * di nama nomor memakai label web Pengaturan > Istilah.
 * Lencana nomor lomba menaut ke hasil nomor itu atau halaman babaknya bila
 * ada alamatnya (F15-33, K303 butir 7, `PesertaPublik`), ditandai
 * `data-tautan-nomor`; tanpa alamat tetap lencana biasa.
 *
 * @var array{nama: string, sekolah: string, nomor_atlet: string|null, kelompok_umur: string, jenis_kelamin: string, nomor: list<array{nama: string, alamat: string|null}>} $p
 * @var string $bentuk kartu | baris
 */

use App\Libraries\Istilah;

$nomorAtlet = $p['nomor_atlet'] ?? null;
// Istilah (F15-13): nilai tersimpan "Putra"/"Putri" dan "KU 10" hanya diganti di tampilan.
$jenisKelamin = match ($p['jenis_kelamin']) {
    'Putra' => Istilah::web('putra'),
    'Putri' => Istilah::web('putri'),
    default => $p['jenis_kelamin'],
};
$kelompokUmur = Istilah::kelompokUmur($p['kelompok_umur']);
// Nama nomor "Lari 60 m putra" atau "Kanga's Escape mixed Regu B": kata kategori pertama memakai istilah.
$namaNomor = static fn (string $nama): string => (string) preg_replace_callback(
    '/(?<=\s)(putra|putri|mixed)(?=\s|$)/iu',
    static fn (array $m): string => Istilah::atau(['putra' => 'putra', 'putri' => 'putri', 'mixed' => 'mix'][mb_strtolower($m[0])], $m[0]),
    $nama,
    1,
);
// Lencana nomor lomba, bertautan bila ada alamat; target sentuh 44 piksel tanpa membesarkan lencananya.
$lencanaNomor = static function (array $n) use ($namaNomor): string {
    $label = $namaNomor($n['nama']);

    if ($n['alamat'] === null) {
        return komponen('lencana', ['label' => $label]);
    }

    return '<a href="' . esc($n['alamat'], 'attr') . '" class="group inline-flex min-h-11 items-center rounded-md focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300" data-tautan-nomor>'
        . komponen('lencana', ['label' => $label, 'kelas' => 'underline decoration-primary-300 underline-offset-2 group-hover:bg-primary-200 group-hover:decoration-primary-800'])
        . '</a>';
};
?>
<?php if ($bentuk === 'kartu') : ?>
<li class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut" data-peserta>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-base font-bold break-words text-gray-900" data-isi="nama"><?= esc($p['nama']) ?></p>
            <p class="mt-0.5 text-sm break-words text-gray-700" data-isi="sekolah"><?= esc($p['sekolah']) ?></p>
            <p class="mt-1 text-sm text-gray-600"><span data-isi="kelompok_umur"><?= esc($kelompokUmur) ?></span> · <span data-isi="jenis_kelamin"><?= esc($jenisKelamin) ?></span></p>
        </div>
        <div class="shrink-0 rounded-xl bg-primary-800 px-3 py-2 text-center text-white">
            <span class="block text-xs font-semibold tracking-wide text-primary-100 uppercase"><?= esc(Istilah::web('bib')) ?></span>
            <span class="block text-xl leading-tight font-extrabold tabular-nums" data-isi="nomor_atlet"><?= esc($nomorAtlet ?? '–') ?></span>
        </div>
    </div>
    <ul class="mt-2 flex flex-wrap items-center gap-x-1.5 gap-y-1" aria-label="Nomor lomba" data-isi="nomor">
        <?php foreach ($p['nomor'] as $n) : ?>
            <li><?= $lencanaNomor($n) ?></li>
        <?php endforeach ?>
    </ul>
</li>
<?php else : ?>
<tr class="border-t border-gray-100 align-top hover:bg-gray-50" data-peserta>
    <td class="px-4 py-3 text-base font-extrabold text-primary-800 tabular-nums" data-isi="nomor_atlet"><?= esc($nomorAtlet ?? '–') ?></td>
    <th scope="row" class="min-w-32 px-4 py-3 font-semibold text-gray-900" data-isi="nama"><?= esc($p['nama']) ?></th>
    <td class="px-4 py-3" data-isi="sekolah"><?= esc($p['sekolah']) ?></td>
    <td class="px-4 py-3 whitespace-nowrap"><span data-isi="kelompok_umur"><?= esc($kelompokUmur) ?></span> · <span data-isi="jenis_kelamin"><?= esc($jenisKelamin) ?></span></td>
    <td class="px-4 py-3">
        <ul class="flex flex-wrap items-center gap-x-1.5 gap-y-1" aria-label="Nomor lomba" data-isi="nomor">
            <?php foreach ($p['nomor'] as $n) : ?>
                <li><?= $lencanaNomor($n) ?></li>
            <?php endforeach ?>
        </ul>
    </td>
</tr>
<?php endif ?>
