<?php
/**
 * Rekap panitia (F6-06): tab jenis rekap, saringan status (K60), tabel, dan
 * tombol unduh Excel dan PDF yang membawa saringan yang sama. Data dari
 * `RekapController::index()`; angkanya dari `Rekap::susun()`. Rekap keuangan
 * ditambah tabel tim tanpa pembayar biaya tim (K68). Tata letak `admin_tw`.
 *
 * F12-07 (K203):
 * - Kartu atlet unik `#ringkasan-atlet` (`Rekap::ringkasanAtlet()`, ikut
 *   saringan status): satu atlet dihitung sekali walau ikut beberapa nomor,
 *   dibedakan dari entri nomor lomba.
 * - Tabel `#tabel-rekap` sisi server (`data-tabel-admin`, JSON dari
 *   `…/tabel/data`): halaman, pencarian, urut per kolom, dan saringan
 *   `#saringan-rekap` (status ikut sebagai isian tersembunyi). Baris jumlah
 *   (`tfoot`) dan alamat PDF diperbarui `aset/js/tabel-unduhan.js`; alamat
 *   Excel diperbarui `tabel-admin.js`. Excel dan PDF memuat semua baris yang
 *   cocok, tanpa batas halaman.
 *
 * @var CodeIgniter\View\View                                                                                                                         $this
 * @var string                                                                                                                                        $jenis
 * @var string|null                                                                                                                                   $status
 * @var array{kolom: array<string, array{judul: string, jenis: string}>, baris: list<array<string, mixed>>, jumlah: array<string, mixed>|null} $rekap
 * @var array<string, array<string, string>>                                                                                                          $pilihan  `Rekap::pilihanSaringan()`
 * @var array<string, string>                                                                                                                         $saringan saringan dari alamat
 * @var array{atlet: int, putra: int, putri: int, entri: int, per_ku: list<array{nama: string, putra: int, putri: int, atlet: int, entri: int}>}     $atlet
 */

use App\Libraries\Panel\Rekap;

$alamat   = 'admin/rekap/' . $jenis;
$kueri    = $status === null ? '' : '?status=' . $status;
$keuangan = $jenis === 'keuangan';
$angka    = static fn (int $n): string => number_format($n, 0, ',', '.');
$sel      = static function (array $kolom, mixed $nilai): string {
    if ($nilai === null || $nilai === '') {
        return '<td class="px-4 py-3"></td>';
    }

    return match ($kolom['jenis']) {
        'rupiah' => '<td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">' . esc(rupiah((int) $nilai)) . '</td>',
        'angka'  => '<td class="px-4 py-3 text-right tabular-nums">' . (int) $nilai . '</td>',
        default  => '<td class="px-4 py-3">' . esc((string) $nilai) . '</td>',
    };
};
// Tabel kecil yang ditulis server (regu tanpa pembayar), dibagi per halaman di peramban.
$tabelKecil = static function (array $bagian, string $id, string $keterangan) use ($sel): string {
    $html = '<div class="relative overflow-x-auto rounded-2xl border border-gray-200 bg-white"><table class="w-full text-left text-sm text-gray-700" id="' . esc($id, 'attr') . '" data-tabel-klien>'
        . '<caption class="sr-only">' . esc($keterangan) . '</caption>'
        . '<thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700"><tr><th scope="col" class="px-4 py-3 text-right">No</th>';

    foreach ($bagian['kolom'] as $kunci => $kolom) {
        $html .= '<th scope="col" data-kolom="' . esc($kunci, 'attr') . '" class="whitespace-nowrap px-4 py-3' . ($kolom['jenis'] === 'teks' ? '' : ' text-right') . '">' . esc($kolom['judul']) . '</th>';
    }

    $html .= '</tr></thead><tbody>';

    foreach ($bagian['baris'] as $no => $baris) {
        $html .= '<tr class="border-t border-gray-100 hover:bg-gray-50"><td class="px-4 py-3 text-right text-gray-500">' . ($no + 1) . '</td>';

        foreach ($bagian['kolom'] as $kunci => $kolom) {
            $html .= $sel($kolom, $baris[$kunci] ?? null);
        }

        $html .= '</tr>';
    }

    return $html . '</tbody></table></div>';
};
$kartu      = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
$labelIsian = 'mb-1.5 block text-sm font-semibold text-gray-900';
$kotakPilih = 'block min-h-11 w-full rounded-lg border border-gray-300 bg-white p-2.5 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:text-sm';
$judulSaring = [
    'kabupaten'     => ['Kabupaten/Kota', 'Semua kabupaten'],
    'jenjang'       => ['Jenjang', 'Semua jenjang'],
    'ku'            => ['Kelompok umur', 'Semua kelompok umur'],
    'nomor'         => ['Nomor lomba', 'Semua nomor lomba'],
    'jenis_kelamin' => ['Jenis kelamin', 'Putra dan putri'],
];
$denganJumlah = in_array($jenis, ['atlet-unik', 'sekolah', 'kelompok-umur', 'keuangan'], true);
$labelStatus  = $keuangan ? 'semua status' : 'status ' . (Rekap::STATUS[$status] ?? 'Semua');
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('tabel') ?>ya<?= $this->endSection() ?>

<?= $this->section('judul') ?>Rekap <?= esc(Rekap::JENIS[$jenis]) ?><?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Rekap<?= $this->endSection() ?>

<?= $this->section('jejak') ?><?= view('admin/_jejak_tw', ['jejak' => [['label' => 'Rekap', 'alamat' => 'admin/rekap'], ['label' => Rekap::JENIS[$jenis]]]], ['saveData' => false]) ?><?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <section class="<?= $kartu ?> flex flex-wrap items-center justify-between gap-4" id="rekap-gabungan" aria-labelledby="judul-rekap-gabungan">
        <div class="min-w-0 flex-1 basis-64">
            <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900" id="judul-rekap-gabungan"><?= ikon('layers', 'size-5 text-primary-700') ?> Rekap gabungan</h2>
            <p class="mt-1 text-sm text-gray-600">Semua data dalam satu file Excel, dipisah per sheet: Pendaftaran, Atlet, dan semua rekap di bawah (termasuk Tim Tanpa Pembayar).</p>
        </div>
        <?= komponen('tombol', ['label' => 'Unduh rekap gabungan', 'href' => site_url('admin/rekap/gabungan/excel'), 'ikon' => 'file-spreadsheet', 'atribut' => ['id' => 'excel-gabungan']]) ?>
    </section>

    <section class="<?= $kartu ?>" id="ringkasan-atlet" aria-labelledby="judul-ringkasan-atlet">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h2 class="text-lg font-bold text-gray-900" id="judul-ringkasan-atlet">Atlet unik dan entri nomor lomba</h2>
            <p class="text-sm text-gray-500">Menurut <?= esc($labelStatus) ?></p>
        </div>
        <p class="mt-1 text-sm text-gray-600">Satu atlet dihitung sekali walau ikut beberapa nomor. Entri nomor lomba menghitung setiap nomor yang diikuti atlet.</p>
        <dl class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4">
            <?php foreach ([
                'atlet' => ['Atlet unik', 'user-round', 'bg-oranye-100 text-oranye-700'],
                'putra' => ['Putra', 'user', 'bg-primary-100 text-primary-700'],
                'putri' => ['Putri', 'user-round', 'bg-purple-100 text-purple-700'],
                'entri' => ['Entri nomor lomba', 'list-checks', 'bg-green-100 text-green-700'],
            ] as $kunci => [$label, $ikon, $warna]) : ?>
                <div class="flex items-center gap-3 rounded-xl border border-gray-200 p-3" data-atlet-unik="<?= $kunci ?>">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl <?= $warna ?>"><?= ikon($ikon) ?></span>
                    <div class="min-w-0">
                        <dt class="text-sm font-medium text-gray-500"><?= $label ?></dt>
                        <dd class="text-2xl font-extrabold tracking-tight text-gray-900 tabular-nums" data-nilai><?= $angka($atlet[$kunci]) ?></dd>
                    </div>
                </div>
            <?php endforeach; ?>
        </dl>
        <?php if ($atlet['per_ku'] !== []) : ?>
            <ul class="mt-3 flex flex-wrap gap-2" aria-label="Atlet unik per kelompok umur" id="atlet-unik-per-ku">
                <?php foreach ($atlet['per_ku'] as $ku) : ?>
                    <li class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-sm text-gray-700">
                        <span class="font-bold text-gray-900"><?= esc($ku['nama']) ?></span>
                        <?= $angka($ku['atlet']) ?> atlet <span class="text-gray-500">(<?= $angka($ku['putra']) ?> putra, <?= $angka($ku['putri']) ?> putri)</span> · <?= $angka($ku['entri']) ?> entri
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif ?>
    </section>

    <nav aria-label="Jenis rekap" class="min-w-0">
        <ul class="-mx-4 flex gap-1 overflow-x-auto border-b border-gray-200 px-4 sm:mx-0 sm:px-0" id="jenis-rekap">
            <?php foreach (Rekap::JENIS as $kode => $judul) : ?>
                <?php $kini = $kode === $jenis; ?>
                <li class="shrink-0">
                    <a class="-mb-px inline-flex min-h-11 items-center whitespace-nowrap border-b-2 px-3 text-sm font-semibold <?= $kini ? 'border-primary-700 text-primary-700' : 'border-transparent text-gray-600 hover:border-gray-300 hover:text-gray-900' ?>" href="<?= site_url('admin/rekap/' . $kode) . ($kode === 'keuangan' ? '' : $kueri) ?>"<?= $kini ? ' aria-current="page"' : '' ?>>
                        <?= esc($judul) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <section class="<?= $kartu ?> space-y-4" aria-label="<?= esc('Rekap ' . Rekap::JENIS[$jenis], 'attr') ?>">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <?php if ($keuangan) : ?>
                <p class="text-sm text-gray-600" id="keterangan-status">Rekap keuangan selalu memuat pendaftaran Lunas dan Menunggu.</p>
            <?php else : ?>
                <nav class="inline-flex flex-wrap rounded-lg border border-gray-300 bg-white p-0.5" id="saringan-status" aria-label="Saring menurut status pembayaran">
                    <?php foreach (['' => 'Semua'] + Rekap::STATUS as $kode => $label) : ?>
                        <?php $aktif = (string) $status === $kode ?>
                        <a class="inline-flex min-h-11 items-center rounded-md px-3 text-sm font-semibold <?= $aktif ? 'bg-primary-700 text-white' : 'text-gray-700 hover:bg-gray-100 hover:text-primary-700' ?>" href="<?= site_url($alamat) . ($kode === '' ? '' : '?status=' . $kode) ?>"<?= $aktif ? ' aria-current="page"' : '' ?>><?= $label ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif ?>
            <div class="flex flex-wrap gap-2">
                <?= komponen('tombol_unduh', ['jenis' => 'excel', 'href' => site_url($alamat . '/excel') . ($keuangan ? '' : $kueri), 'atribut' => ['id' => 'excel-rekap']]) ?>
                <?= komponen('tombol_unduh', ['jenis' => 'pdf', 'href' => site_url($alamat . '/pdf') . ($keuangan ? '' : $kueri), 'atribut' => ['id' => 'pdf-rekap']]) ?>
            </div>
        </div>

        <?php if ($jenis === 'atlet-unik') : ?>
            <p class="text-sm text-gray-600" id="keterangan-atlet-unik"><?= esc(Rekap::CATATAN_ATLET_UNIK) ?></p>
        <?php endif ?>

        <?php if ($rekap['baris'] === []) : ?>
            <p class="py-6 text-center text-gray-600" id="rekap-kosong">
                <?php if ($status !== null && ! $keuangan) : ?>
                    Belum ada data berstatus <?= esc(Rekap::STATUS[$status]) ?>. Pilih Semua untuk melihat seluruh pendaftaran.
                <?php else : ?>
                    Belum ada pendaftaran. Rekap terisi setelah sekolah mendaftar lewat halaman Pendaftaran.
                <?php endif ?>
            </p>
        <?php else : ?>
            <form id="saringan-rekap" class="grid grid-cols-2 items-end gap-3 lg:grid-cols-4" role="search" aria-label="Saring rekap" data-saringan-tabel>
                <?php if ($status !== null && ! $keuangan) : ?>
                    <input type="hidden" name="status" value="<?= esc($status, 'attr') ?>">
                <?php endif ?>
                <?php foreach ($pilihan as $nama => $daftar) : ?>
                    <div class="min-w-0<?= $nama === 'nomor' ? ' col-span-2' : '' ?>">
                        <label class="<?= $labelIsian ?>" for="saring-<?= $nama ?>"><?= $judulSaring[$nama][0] ?></label>
                        <select class="<?= $kotakPilih ?>" id="saring-<?= $nama ?>" name="<?= $nama ?>">
                            <option value=""><?= $judulSaring[$nama][1] ?></option>
                            <?php foreach ($daftar as $nilai => $labelPilihan) : ?>
                                <option value="<?= esc((string) $nilai, 'attr') ?>"<?= ($saringan[$nama] ?? null) === (string) $nilai ? ' selected' : '' ?>><?= esc($labelPilihan) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>
                <div class="col-span-full flex flex-wrap gap-2">
                    <?= komponen('tombol', ['label' => 'Kosongkan saringan', 'tipe' => 'reset', 'varian' => 'kedua', 'ikon' => 'circle-x']) ?>
                </div>
            </form>

            <table id="tabel-rekap" class="w-full" data-tabel-admin
                data-alamat="<?= site_url($alamat . '/tabel/data') ?>"
                data-saringan="#saringan-rekap" data-excel="#excel-rekap" data-pdf="#pdf-rekap"
                data-kosong="Belum ada data untuk rekap ini."
                data-kosong-saring="Tidak ada data yang cocok dengan pencarian atau saringan. Ubah atau kosongkan saringan.">
                <caption class="sr-only"><?= esc('Rekap ' . Rekap::JENIS[$jenis]) ?></caption>
                <thead>
                    <tr>
                        <th data-bentuk="nomor" class="text-end">No</th>
                        <?php foreach ($rekap['kolom'] as $kunci => $kolom) : ?>
                            <th data-kolom="<?= esc($kunci, 'attr') ?>"<?= match (true) {
                                $kunci === 'status'           => ' data-bentuk="statusRekap"',
                                $kolom['jenis'] === 'teks'    => '',
                                default                       => ' data-bentuk="' . $kolom['jenis'] . '" class="text-end"',
                            } ?>><?= esc($kolom['judul']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <?php if ($denganJumlah) : ?>
                    <tfoot class="font-semibold text-gray-900" data-jumlah>
                        <tr>
                            <td class="border-t-2 border-gray-200 bg-gray-50 px-4 py-3"></td>
                            <?php foreach ($rekap['kolom'] as $kunci => $kolom) : ?>
                                <td class="whitespace-nowrap border-t-2 border-gray-200 bg-gray-50 px-4 py-3<?= $kolom['jenis'] === 'teks' ? '' : ' text-end tabular-nums' ?>" data-kolom="<?= esc($kunci, 'attr') ?>" data-bentuk="<?= esc($kolom['jenis'], 'attr') ?>"></td>
                            <?php endforeach; ?>
                        </tr>
                    </tfoot>
                <?php endif ?>
            </table>
            <p class="text-sm text-gray-600">
                Klik judul kolom untuk mengurutkan. Pencarian mencocokkan semua kolom teks.
                Excel dan PDF memuat semua baris yang cocok dengan saringan dan pencarian, dengan urutan yang sama, tanpa batas halaman.
            </p>
        <?php endif ?>
    </section>

    <?php if (isset($rekap['tim_tanpa_pembayar'])) : ?>
        <section class="<?= $kartu ?>" aria-labelledby="judul-tim-tanpa-pembayar">
            <h2 id="judul-tim-tanpa-pembayar" class="text-lg font-bold text-gray-900">Regu tanpa pembayar biaya regu</h2>
            <?php if ($rekap['tim_tanpa_pembayar']['baris'] === []) : ?>
                <p class="mt-1 text-gray-600" id="tim-tanpa-pembayar-kosong">Semua regu beregu sudah punya pembayar biaya regu.</p>
            <?php else : ?>
                <p class="mb-4 mt-1 text-sm text-gray-600">
                    Pendaftaran yang membayar biaya regu ini sudah dihapus atau diubah. Biayanya tidak dipindah otomatis.
                    Tagihkan lewat Ubah di salah satu pendaftaran anggotanya dengan mencentang "Bebankan biaya regu ke pendaftaran ini".
                </p>
                <?= $tabelKecil($rekap['tim_tanpa_pembayar'], 'tabel-tim-tanpa-pembayar', 'Regu tanpa pembayar biaya regu') ?>
            <?php endif ?>
        </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/tabel-unduhan.js') ?>"></script>
<?= $this->endSection() ?>
