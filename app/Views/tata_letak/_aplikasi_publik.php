<?php
/**
 * Pasang aplikasi dan notifikasi di tata letak publik (F12-05, K201), untuk
 * `aset/js/aplikasi.js`:
 *
 * - `[data-aplikasi]`: alamat service worker (`sw.js`), cakupannya, kunci
 *   publik VAPID (kosong = fitur notifikasi mati), dan alamat langganan.
 * - Jendela petunjuk iPhone dan iPad (`[data-modal-iphone]`): Bagikan, lalu
 *   Tambah ke Layar Utama. Notifikasi di iPhone hanya jalan dari aplikasi
 *   yang sudah dipasang, jadi tombol Aktifkan notifikasi di Safari yang belum
 *   dipasang membuka jendela ini juga (`[data-catatan-notifikasi]` tampil).
 * - Pesan singkat hasil tindakan (`[data-pesan-aplikasi]`).
 *
 * Tombol Pasang aplikasi dan Aktifkan notifikasi ada di bilah atas
 * (`publik_tw`) dan laci ponsel (`_laci_publik`), tersembunyi sampai skrip
 * memastikan peramban mendukungnya.
 *
 * @var string|null $vapid kunci publik VAPID, atau null bila notifikasi mati
 */

$cakupan = (string) (parse_url(rtrim(base_url('/'), '/') . '/', PHP_URL_PATH) ?: '/');
// ikon-sprite: share square-plus
?>
<div hidden data-aplikasi
    data-sw="<?= esc(base_url('sw.js'), 'attr') ?>"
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
