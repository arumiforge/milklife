<?php
/**
 * Kolom kanan panel admin (F18-05, K388, contoh F18-04 yang disetujui K415).
 * Dipasang tata letak `admin_tw` dari bagian `kanan_submenu`,
 * `kanan_panduan`, `kanan_ringkasan`, dan `kanan_tautan`; tampilan biasa
 * tidak perlu memanggilnya sendiri.
 *
 *     komponen('kolom_kanan', ['slot' => [
 *         'submenu'   => komponen('submenu', […]),
 *         'panduan'   => komponen('panduan', […]),
 *         'ringkasan' => '<dl>…</dl>',
 *         'tautan'    => komponen('daftar_tautan', […]),
 *     ]]);
 *
 * Empat slot berurutan dari atas: Menu bagian ini, Panduan, Ringkasan dan
 * keadaan, Tautan terkait dan unduhan (K388 butir 2). Slot kosong tidak
 * tampil. Setiap slot `<details open id="kanan-<slot>">` bisa dilipat
 * sendiri, supaya Panduan tetap terjangkau di bawah Sub menu yang panjang.
 *
 * Di layar ≥1280 px kolom menempel di samping isi (lebar 320 px) dan bisa
 * dilipat tombol `[data-lipat-kanan]` di kepala halaman; di bawah 1280 px
 * kolom menjadi laci dari kanan (`aset/js/kolom-kanan.js`, gaya blok F18-05
 * `masukan.css`). Tombol tutup `[data-tutup-kanan]` melipat kolom di layar
 * lebar dan menutup laci di layar kecil.
 *
 * @var array<string, string> $slot HTML tiap slot (sudah di-escape pemanggil): submenu | panduan | ringkasan | tautan
 */

// ikon-sprite: list book-open-text gauge link panel-right chevron-down x
$daftarSlot = [
    'submenu'   => ['Menu bagian ini', 'list'],
    'panduan'   => ['Panduan', 'book-open-text'],
    'ringkasan' => ['Ringkasan dan keadaan', 'gauge'],
    'tautan'    => ['Tautan terkait dan unduhan', 'link'],
];
$isiSlot = array_filter(
    array_intersect_key(array_map(static fn ($isi): string => trim((string) $isi), $slot ?? []), $daftarSlot),
    static fn (string $isi): bool => $isi !== '',
);

if ($isiSlot === []) {
    return;
}
?>
<aside id="kolom-kanan" class="kolom-kanan" aria-labelledby="judul-kolom-kanan" tabindex="-1" data-kolom-kanan>
    <div class="kolom-kanan-kepala">
        <p id="judul-kolom-kanan" class="flex items-center gap-2 text-sm font-semibold text-slate-900"><?= ikon('panel-right', 'size-4 text-gray-500') ?>Bagian ini</p>
        <button type="button" class="inline-flex size-11 items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-primary-600 xl:size-8" aria-controls="kolom-kanan" data-tutup-kanan>
            <?= ikon('x', 'size-5 xl:size-4', 'Tutup kolom kanan') ?>
        </button>
    </div>
    <div class="divide-y divide-gray-200 px-3 pb-6">
        <?php foreach ($daftarSlot as $kunci => [$judulSlot, $ikonSlot]) : ?>
            <?php if (isset($isiSlot[$kunci])) : ?>
                <details open class="group/slot py-2" id="kanan-<?= $kunci ?>" data-slot-kanan="<?= $kunci ?>">
                    <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-lg px-2 text-[13px] font-semibold text-slate-900 hover:bg-[#eef0f3] focus-visible:outline-2 focus-visible:outline-primary-600 xl:min-h-8 [&::-webkit-details-marker]:hidden">
                        <?= ikon($ikonSlot, 'size-4 shrink-0 text-gray-500') ?><span class="flex-1"><?= $judulSlot ?></span><?= ikon('chevron-down', 'size-4 shrink-0 text-gray-400 transition-transform group-open/slot:rotate-180') ?>
                    </summary>
                    <div class="pt-1"><?= $isiSlot[$kunci] ?></div>
                </details>
            <?php endif ?>
        <?php endforeach ?>
    </div>
</aside>
