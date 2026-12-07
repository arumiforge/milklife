<?php
/**
 * Satu atlet sebagai kartu (ponsel) dan baris tabel (layar lebar), F9-12.
 * Tanpa avatar sejak K244 (avatar tetap di panel admin dan Our Athletes).
 * Nomor atlet berjudul "BIB" (K248); nomor lomba berupa `lencana` (K247).
 * Istilah (F15-13): BIB, kelompok umur (KU), Putra/Putri, dan kata kategori
 * di nama nomor memakai label web Pengaturan > Istilah.
 *
 * @var array{nama: string, sekolah: string, nomor_atlet: string|null, kelompok_umur: string, jenis_kelamin: string, nomor: list<string>} $p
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
    <ul class="mt-3 flex flex-wrap gap-1.5" aria-label="Nomor lomba" data-isi="nomor">
        <?php foreach ($p['nomor'] as $n) : ?>
            <li><?= komponen('lencana', ['label' => $namaNomor($n)]) ?></li>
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
        <ul class="flex flex-wrap gap-1.5" aria-label="Nomor lomba" data-isi="nomor">
            <?php foreach ($p['nomor'] as $n) : ?>
                <li><?= komponen('lencana', ['label' => $namaNomor($n)]) ?></li>
            <?php endforeach ?>
        </ul>
    </td>
</tr>
<?php endif ?>
