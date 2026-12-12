<?php
/**
 * Daftar semua halaman pengaturan dan halaman Akun, dikelompokkan, dalam
 * kartu berikon dan berketerangan singkat, tata letak `admin_tw`. Data dari
 * `BerandaPengaturanController::index()`.
 *
 * Tanda lengkap/belum (F2-09) dibaca dari `lengkap` tiap butir: `true` →
 * "Lengkap", `false` → "Belum lengkap" beserta `keterangan_kelengkapan`,
 * `null` → tanpa tanda.
 *
 * Gaya panel (K305 butir 3–4, F15-38): kartu bergaris abu-abu tanpa
 * bayangan, ikon polos 20 px abu-abu tua sebaris judul (tanpa kotak warna),
 * lencana keadaan netral bertitik (bukan ikon hijau/kuning).
 *
 * @var CodeIgniter\View\View                                   $this
 * @var array<string, list<array<string, mixed>>>               $kelompok judul kelompok => butir (lihat `BerandaPengaturanController::daftarHalaman()`)
 */

// Ikon dari `daftarHalaman()`; tulis juga di sini supaya masuk sprite.
// ikon-sprite: calendar-days door-open users trophy landmark app-window clock download phone circle-help images table award split list-filter monitor database-backup user-cog circle-check circle-alert
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Pengaturan<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Pengaturan<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <p class="text-gray-700">
        Pilih bagian yang ingin diisi atau diubah. Bagian pertama wajib lengkap sebelum pendaftaran bisa dibuka.
    </p>

    <?php foreach ($kelompok as $judulKelompok => $daftarButir) : ?>
        <?php $idKelompok = 'kelompok-' . url_title($judulKelompok, '-', true); ?>
        <section aria-labelledby="<?= esc($idKelompok, 'attr') ?>">
            <h2 id="<?= esc($idKelompok, 'attr') ?>" class="judul-kelompok-pengaturan mb-3 text-xs font-bold uppercase tracking-wide text-gray-600"><?= esc($judulKelompok) ?></h2>
            <ul class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
                <?php foreach ($daftarButir as $butir) : ?>
                    <li class="min-w-0">
                        <a class="kartu-pengaturan flex h-full items-start gap-3 rounded-xl border border-gray-200 bg-white p-4 transition-colors hover:border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100 sm:p-5" href="<?= site_url($butir['alamat']) ?>" data-kunci="<?= esc($butir['kunci'], 'attr') ?>">
                            <span class="kartu-pengaturan-ikon inline-flex shrink-0 pt-0.5 text-gray-700">
                                <?= ikon($butir['ikon'], 'size-5') ?>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="kartu-pengaturan-judul block text-base font-semibold text-gray-900"><?= esc($butir['label']) ?></span>
                                <span class="kartu-pengaturan-keterangan mt-1 block text-sm text-gray-600"><?= esc($butir['keterangan']) ?></span>
                                <?php if ($butir['lengkap'] === true) : ?>
                                    <?= komponen('lencana', ['label' => 'Lengkap', 'warna' => 'hijau', 'kelas' => 'tanda-kelengkapan mt-2', 'atribut' => ['data-lengkap' => '1']]) ?>
                                <?php elseif ($butir['lengkap'] === false) : ?>
                                    <?= komponen('lencana', ['label' => 'Belum lengkap', 'warna' => 'kuning', 'kelas' => 'tanda-kelengkapan mt-2', 'atribut' => ['data-lengkap' => '0']]) ?>
                                    <?php if (($butir['keterangan_kelengkapan'] ?? '') !== '') : ?>
                                        <span class="keterangan-kelengkapan mt-1 block text-sm text-gray-700"><?= esc($butir['keterangan_kelengkapan']) ?></span>
                                    <?php endif ?>
                                <?php endif ?>
                            </span>
                            <?= ikon('chevron-right', 'kartu-pengaturan-panah size-5 shrink-0 self-center text-gray-400') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
