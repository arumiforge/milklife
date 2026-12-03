<?php
/**
 * Panel Bagikan halaman publik (F13-10, K230), dibuka tombol
 * `[data-buka-bagikan]` di menu bawah ponsel dan bilah atas layar lebar.
 *
 * Markah modal Flowbite (seperti jendela petunjuk iPhone di
 * `_aplikasi_publik`), dibuka dan ditutup `aset/js/bagikan.js`:
 * - "Bagikan lewat aplikasi" (`[data-bagikan-aplikasi]`) memanggil
 *   `navigator.share` (judul dan alamat); tersembunyi sampai skrip memastikan
 *   peramban mendukungnya. Di HP inilah jalan ke WhatsApp, Instagram, dan
 *   aplikasi lain.
 * - Tautan WhatsApp, Facebook, X, dan Telegram (`Bagikan::tautan()`), dibuka di tab baru.
 * - Salin tautan (`[data-salin-tautan]`) dengan pesan "Tautan disalin".
 * - Kode QR halaman (`bagikan/qr`, PNG) dan tombol Unduh kode QR.
 * - Catatan Instagram: tidak ada alamat bagikan Instagram untuk web.
 *
 * Alamat yang dibagikan selalu alamat publik tanpa kueri atau kode
 * (`Bagikan::jalurHalaman()`): hasil Cek Pendaftaran dan bukti dibagikan
 * sebagai halaman Cek Pendaftaran.
 *
 * @var string $judul judul halaman (teks biasa)
 * @var string $jalur jalur halaman dari `Bagikan::jalurHalaman()`
 */

use App\Libraries\Bagikan;

$alamat = Bagikan::alamat($jalur);
$kelasTautan = 'flex min-h-12 items-center gap-3 rounded-lg border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-900 hover:bg-gray-50 hover:text-primary-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300';
?>
<div id="jendela-bagikan" tabindex="-1" aria-hidden="true" aria-labelledby="jendela-bagikan-judul" role="dialog" aria-modal="true" class="fixed inset-x-0 top-0 z-[70] hidden h-full max-h-full w-full items-center justify-center overflow-y-auto overflow-x-hidden p-4" data-jendela-bagikan data-judul="<?= esc($judul, 'attr') ?>" data-alamat="<?= esc($alamat, 'attr') ?>">
    <div class="relative max-h-full w-full max-w-md">
        <div class="relative rounded-2xl bg-white shadow-angkat">
            <div class="flex items-center justify-between gap-4 border-b border-gray-200 p-4 sm:px-6">
                <h2 id="jendela-bagikan-judul" class="flex items-center gap-2 text-lg font-bold text-gray-900"><?= ikon('share-2', 'size-5 text-primary-700') ?>Bagikan halaman ini</h2>
                <button type="button" class="-me-2 inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300" data-tutup-bagikan>
                    <?= ikon('x', '', 'Tutup') ?>
                </button>
            </div>
            <div class="space-y-5 p-4 text-gray-700 sm:p-6">
                <p class="text-sm">Kirim tautan <strong class="font-semibold text-gray-900" data-bagikan-judul><?= esc($judul) ?></strong> ke teman, guru, atau grup sekolah.</p>

                <button type="button" class="flex min-h-14 w-full items-center gap-3 rounded-lg bg-primary-700 px-4 py-2 text-start text-white hover:bg-primary-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300" hidden data-bagikan-aplikasi>
                    <?= ikon('share-2', 'size-6 shrink-0') ?>
                    <span class="flex flex-col leading-snug">
                        <span class="font-bold">Bagikan lewat aplikasi</span>
                        <span class="text-sm text-primary-100">WhatsApp, Instagram, dan aplikasi lain di HP Anda</span>
                    </span>
                </button>

                <ul class="grid grid-cols-2 gap-2" aria-label="Bagikan ke" data-bagikan-tautan>
                    <?php foreach (Bagikan::tautan($judul, $alamat) as $t) : ?>
                        <li>
                            <a href="<?= esc($t['alamat'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="<?= $kelasTautan ?>" data-bagikan-ke="<?= esc($t['kunci'], 'attr') ?>">
                                <?= ikon($t['ikon'], 'size-5 shrink-0 text-primary-700') ?><?= esc($t['label']) ?><span class="sr-only"> (di tab baru)</span>
                            </a>
                        </li>
                    <?php endforeach ?>
                </ul>

                <div>
                    <label for="bagikan-alamat" class="mb-1.5 block text-sm font-semibold text-gray-900">Tautan halaman</label>
                    <div class="flex gap-2">
                        <input type="text" id="bagikan-alamat" class="min-h-11 min-w-0 flex-1 rounded-lg border border-gray-300 bg-gray-50 px-3 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500" value="<?= esc($alamat, 'attr') ?>" readonly data-bagikan-alamat>
                        <button type="button" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-3 text-sm font-semibold text-gray-900 hover:bg-gray-50 hover:text-primary-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300" data-salin-tautan>
                            <?= ikon('copy', 'size-4') ?>Salin tautan
                        </button>
                    </div>
                    <p class="mt-1.5 min-h-5 text-sm font-semibold text-green-800" role="status" aria-live="polite" data-bagikan-pesan></p>
                </div>

                <div class="flex flex-col items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 text-center" data-bagikan-qr>
                    <h3 class="flex items-center gap-2 font-bold text-gray-900"><?= ikon('qr-code', 'size-5 text-primary-700') ?>Kode QR halaman ini</h3>
                    <img src="<?= esc(Bagikan::alamatQr($jalur), 'attr') ?>" width="444" height="444" loading="lazy" class="size-44 rounded-lg bg-white sm:size-48" alt="<?= esc('Kode QR menuju ' . $alamat, 'attr') ?>" data-bagikan-gambar-qr>
                    <p class="text-sm text-gray-600">Pindai dengan kamera HP untuk membuka halaman ini, atau cetak untuk ditempel di sekolah.</p>
                    <a href="<?= esc(Bagikan::alamatQr($jalur), 'attr') ?>" download="<?= esc(Bagikan::namaBerkasQr($jalur), 'attr') ?>" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-900 hover:bg-gray-100 hover:text-primary-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300" data-unduh-qr>
                        <?= ikon('download', 'size-4') ?>Unduh kode QR
                    </a>
                </div>

                <p class="flex items-start gap-2 text-sm text-gray-600" data-catatan-instagram>
                    <?= ikon('instagram', 'mt-0.5 size-4 shrink-0 text-primary-700') ?>
                    <span>
                        <span hidden data-instagram-aplikasi>Untuk Instagram, tekan Bagikan lewat aplikasi, lalu pilih Instagram. Bisa juga unduh kode QR atau salin tautan, lalu tempel di Instagram.</span>
                        <span data-instagram-lain>Instagram tidak bisa dibagikan langsung dari situs web. Unduh kode QR atau salin tautan, lalu tempel di Instagram.</span>
                    </span>
                </p>
            </div>
        </div>
    </div>
</div>
