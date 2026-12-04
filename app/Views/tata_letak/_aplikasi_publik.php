<?php
/**
 * Pasang aplikasi dan notifikasi di tata letak publik (F12-05, K201), untuk
 * `aset/js/aplikasi.js`:
 *
 * - `[data-aplikasi]`: alamat service worker (`sw.js?v=<sidik>`, K253),
 *   cakupannya, kunci publik VAPID (kosong = fitur notifikasi mati), dan
 *   alamat langganan.
 * - Jendela petunjuk iPhone dan iPad (`[data-modal-iphone]`): Bagikan, lalu
 *   Tambah ke Layar Utama. Notifikasi di iPhone hanya jalan dari aplikasi
 *   yang sudah dipasang, jadi tombol Aktifkan notifikasi di Safari yang belum
 *   dipasang membuka jendela ini juga (`[data-catatan-notifikasi]` tampil).
 * - Pesan singkat hasil tindakan (`[data-pesan-aplikasi]`).
 *
 * - Banner kecil di bawah layar (`[data-banner-aplikasi]`, F13-09, K227):
 *   "Pasang" dan "Nanti" (disembunyikan 3 hari). Muncul setelah jendela
 *   keputusan atau pengumuman ditutup, atau tak lama setelah halaman dimuat
 *   bila tidak ada jendela; tidak muncul bila web sudah dipasang atau peramban
 *   tidak menawarkan pemasangan. Tidak ditulis di wizard (`$banner` false)
 *   supaya tombol langkah tidak tertutup.
 *
 * Tombol Pasang aplikasi dan Aktifkan notifikasi ada di bilah atas
 * (`publik_tw`) dan laci ponsel (`_laci_publik`), tersembunyi sampai skrip
 * memastikan peramban mendukungnya. Kartu ajakan di halaman tertentu:
 * `tata_letak/_ajakan_aplikasi`.
 *
 * @var string|null $vapid  kunci publik VAPID, atau null bila notifikasi mati
 * @var bool|null   $banner tulis banner pasang aplikasi (bawaan true)
 */

$cakupan = (string) (parse_url(rtrim(base_url('/'), '/') . '/', PHP_URL_PATH) ?: '/');
// ikon-sprite: share square-plus
$banner ??= true;
?>
<div hidden data-aplikasi
    data-sw="<?= esc(alamat_service_worker(), 'attr') ?>"
    data-cakupan="<?= esc($cakupan, 'attr') ?>"
    data-vapid="<?= esc($vapid ?? '', 'attr') ?>"
    data-alamat-token="<?= esc(site_url('notifikasi/token'), 'attr') ?>"
    data-alamat-langganan="<?= esc(site_url('notifikasi/langganan'), 'attr') ?>"
    data-alamat-berhenti="<?= esc(site_url('notifikasi/berhenti'), 'attr') ?>"></div>

<div id="modal-pasang-iphone" tabindex="-1" aria-hidden="true" aria-labelledby="modal-pasang-iphone-judul" role="dialog" aria-modal="true" class="fixed inset-x-0 top-0 z-[70] hidden h-full max-h-full w-full items-center justify-center overflow-y-auto overflow-x-hidden p-4" data-modal-iphone>
    <div class="relative max-h-full w-full max-w-md">
        <div class="relative rounded-2xl bg-white shadow-angkat">
            <div class="flex items-center justify-between gap-4 border-b border-gray-200 p-4 sm:px-6">
                <h2 id="modal-pasang-iphone-judul" class="text-lg font-bold text-gray-900">Pasang di iPhone atau iPad</h2>
                <button type="button" class="inline-flex size-11 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-900" data-tutup-modal-iphone>
                    <?= ikon('x', '', 'Tutup') ?>
                </button>
            </div>
            <div class="space-y-4 p-4 text-gray-700 sm:p-6">
                <p class="hidden rounded-xl border border-primary-200 bg-primary-100 p-3 text-sm text-primary-900" data-catatan-notifikasi>
                    Di iPhone dan iPad, notifikasi hanya bisa diaktifkan dari aplikasi yang sudah dipasang. Pasang dulu dengan langkah di bawah, buka dari layar utama, lalu tekan Aktifkan notifikasi di menu.
                </p>
                <ol class="space-y-3">
                    <li class="flex items-start gap-3">
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-100 font-bold text-primary-800">1</span>
                        <span>Buka halaman ini di <strong class="font-semibold text-gray-900">Safari</strong>, lalu tekan tombol <strong class="font-semibold text-gray-900">Bagikan</strong> <?= ikon('share', 'inline size-5 align-text-bottom text-primary-700') ?> di bawah atau di atas layar.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-100 font-bold text-primary-800">2</span>
                        <span>Geser daftar ke bawah, lalu pilih <strong class="font-semibold text-gray-900">Tambah ke Layar Utama</strong> <?= ikon('square-plus', 'inline size-5 align-text-bottom text-primary-700') ?>.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-100 font-bold text-primary-800">3</span>
                        <span>Tekan <strong class="font-semibold text-gray-900">Tambah</strong>. Ikon aplikasi muncul di layar utama dan bisa dibuka seperti aplikasi lain.</span>
                    </li>
                </ol>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-200 p-4 sm:px-6">
                <?= komponen('tombol', ['label' => 'Mengerti', 'atribut' => ['data-tutup-modal-iphone' => '']]) ?>
            </div>
        </div>
    </div>
</div>

<div class="fixed inset-x-0 bottom-24 z-[60] mx-auto w-fit max-w-[calc(100vw-2rem)] rounded-lg bg-primary-900 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-angkat lg:bottom-8" role="status" aria-live="polite" hidden data-pesan-aplikasi></div>

<?php if ($banner) : ?>
    <div class="banner-aplikasi fixed inset-x-3 z-[45] mx-auto max-w-md lg:inset-x-auto lg:end-6" role="region" aria-labelledby="banner-aplikasi-judul" hidden data-banner-aplikasi>
        <div class="flex items-start gap-3 rounded-2xl border border-gray-200 bg-white p-3 shadow-angkat sm:p-4">
            <?php if (ada_gambar('ikon-aplikasi/ikon-192.png')) : ?>
                <?= gambar_opsional('ikon-aplikasi/ikon-192.png', ['class' => 'size-11 shrink-0 rounded-xl', 'alt' => '', 'loading' => 'eager']) ?>
            <?php else : ?>
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary-900 text-white" aria-hidden="true"><?= ikon('smartphone', 'size-5') ?></span>
            <?php endif ?>
            <div class="min-w-0 flex-1">
                <p id="banner-aplikasi-judul" class="font-bold leading-snug text-gray-900">Pasang aplikasi di HP Anda</p>
                <p class="mt-0.5 text-sm leading-snug text-gray-600">Jadwal dan hasil lomba terbuka langsung dari layar utama.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button type="button" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white hover:bg-primary-800 focus:outline-none focus:ring-4 focus:ring-primary-300" data-pasang-aplikasi data-banner-pasang>
                        <?= ikon('download', 'size-4') ?>Pasang
                    </button>
                    <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 hover:text-primary-800 focus:outline-none focus:ring-4 focus:ring-gray-200" data-banner-nanti>
                        Nanti
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php endif ?>
