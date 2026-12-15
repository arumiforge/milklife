<?php
/**
 * Hasil gabungan di halaman hasil satu nomor (F17-01, K330).
 *
 * - Nomor komponen (`$induk`): keterangan bahwa juaranya tidak dihitung di
 *   klasemen, dengan tautan ke nomor gabungannya.
 * - Nomor yang bisa menjadi nomor gabungan (`$gabungan`): pilih nomor
 *   komponennya, keadaan hasil tiap komponen, dan tombol Gabungkan hasil.
 *
 * @var array<string, mixed>                                                 $nomor    `HasilLomba::nomor()`
 * @var array<string, mixed>|null                                            $induk    nomor gabungan pemilik nomor ini
 * @var array{calon: list<array<string, mixed>>, keadaan: array<string, mixed>}|null $gabungan `GabunganNomor::calon()` dan `keadaan()`
 */

// ikon-sprite: merge save
?>
<?php if ($induk !== null) : ?>
    <div id="gabungan" data-komponen-dari="<?= (int) $induk['id'] ?>">
        <?= komponen('peringatan', ['jenis' => 'info', 'judul' => 'Komponen ' . $induk['nama'] . ' ' . $induk['kelompok_umur'], 'isi' => 'Hasil nomor ini digabung ke <a class="font-semibold underline" href="' . site_url('admin/hasil/nomor/' . $induk['id']) . '#gabungan">' . esc($induk['nama'] . ' ' . $induk['kelompok_umur']) . '</a>. Juaranya tidak dihitung di klasemen; juara diambil dari total poin nomor gabungan.']) ?>
    </div>
<?php elseif ($gabungan !== null) : ?>
    <?php
    $keadaan = $gabungan['keadaan'];
    $siap    = $keadaan['komponen'] !== [] && array_filter($keadaan['komponen'], static fn (array $k): bool => $k['babak_id'] === null || $k['terisi'] === 0) === [];
    ?>
    <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5" id="gabungan" aria-labelledby="judul-gabungan" data-gabungan>
        <h2 class="text-lg font-bold text-gray-900" id="judul-gabungan">Hasil gabungan dari nomor komponen</h2>
        <p class="mt-1 text-sm text-gray-700">Pakai bila tiap komponen <?= esc($nomor['nama_kalimat']) ?> dilombakan sebagai nomor sendiri. Atlet tidak perlu didaftarkan ke nomor ini. Juara hanya dihitung dari total poin nomor ini; nomor komponen tidak masuk klasemen.</p>
        <?php // Nomor gabungan jangan Tidak dilombakan: totalnya hilang dari hasil dan klasemen (F17-07). ?>
        <?php if (! ($nomor['dilombakan'] ?? true)) : ?>
            <div class="mt-3" data-gabungan-tidak-dilombakan><?= komponen('peringatan', ['jenis' => 'peringatan', 'judul' => 'Nomor ini bertanda Tidak dilombakan', 'isi' => 'Selama tanda itu menyala, total poin nomor ini tidak tampil di halaman Hasil dan juaranya tidak dihitung di klasemen. Bila nomor ini nomor gabungan, matikan Tidak dilombakan di <a class="font-semibold underline" href="' . site_url('admin/pengaturan/nomor-lomba/' . $nomor['id'] . '/ubah') . '">Pengaturan &gt; Nomor lomba</a>.']) ?></div>
        <?php endif ?>

        <form action="<?= site_url('admin/hasil/nomor/' . $nomor['id'] . '/komponen') ?>" method="post" class="mt-4">
            <?= csrf_field() ?>
            <fieldset>
                <legend class="<?= kelas_label() ?>">Nomor komponen</legend>
                <ul class="mt-2 space-y-2">
                    <?php foreach ($gabungan['calon'] as $c) : ?>
                        <li class="flex items-start gap-2">
                            <input class="mt-0.5 size-4 shrink-0 rounded border-gray-300 text-primary-700 focus:ring-primary-300" type="checkbox" name="komponen[]" id="komponen-<?= $c['id'] ?>" value="<?= $c['id'] ?>"<?= $c['dipilih'] ? ' checked' : '' ?><?= $c['milik_lain'] !== null ? ' disabled' : '' ?> data-calon-komponen="<?= $c['id'] ?>">
                            <label for="komponen-<?= $c['id'] ?>" class="text-sm text-gray-800">
                                <span class="font-semibold"><?= esc($c['nama']) ?></span>
                                <span class="text-gray-600">· <?= esc(implode(', ', array_column($c['komponen'], 'nama'))) ?></span>
                                <?php if ($c['milik_lain'] !== null) : ?><span class="text-gray-600">· sudah komponen <?= esc($c['milik_lain']) ?></span><?php endif ?>
                            </label>
                        </li>
                    <?php endforeach ?>
                </ul>
            </fieldset>
            <div class="mt-3"><?= komponen('tombol', ['label' => 'Simpan komponen', 'tipe' => 'submit', 'varian' => 'kedua', 'ukuran' => 'kecil', 'ikon' => 'save']) ?></div>
        </form>

        <?php if ($keadaan['komponen'] !== []) : ?>
            <ul class="mt-5 divide-y divide-gray-100 border-y border-gray-100 text-sm" data-keadaan-komponen>
                <?php foreach ($keadaan['komponen'] as $k) : ?>
                    <li class="flex flex-wrap items-center gap-2 py-2">
                        <a class="me-auto font-semibold text-primary-800 underline" href="<?= site_url('admin/hasil/nomor/' . $k['id']) ?>"><?= esc($k['nama']) ?></a>
                        <?php if ($k['babak_id'] === null) : ?>
                            <?= komponen('lencana', ['label' => 'Belum ada Final', 'warna' => 'kuning']) ?>
                        <?php else : ?>
                            <?= komponen('lencana', ['label' => $k['terisi'] . ' dari ' . $k['peserta'] . ' berhasil', 'warna' => $k['peserta'] > 0 && $k['terisi'] === $k['peserta'] ? 'hijau' : 'kuning']) ?>
                        <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
            <?php if ($keadaan['kurang'] !== []) : ?>
                <p class="mt-2 text-sm text-gray-700">Belum ada nomor untuk komponen <?= esc(implode(', ', $keadaan['kurang'])) ?>; komponen itu dihitung 0 poin.</p>
            <?php endif ?>
            <form action="<?= site_url('admin/hasil/nomor/' . $nomor['id'] . '/gabungkan') ?>" method="post" class="mt-4"
                data-konfirmasi="<?= esc('Prestasi semua komponen disalin ke babak Final ' . $nomor['nama_kalimat'] . ' ' . $nomor['kelompok_umur'] . ' dan poinnya dihitung ulang. Peringkat yang sudah diisi tidak diubah. Ulangi setiap kali hasil komponen berubah.', 'attr') ?>"
                data-konfirmasi-judul="Gabungkan hasil?" data-konfirmasi-tombol="Gabungkan" data-konfirmasi-jenis="utama">
                <?= csrf_field() ?>
                <?= komponen('tombol', ['label' => 'Gabungkan hasil', 'tipe' => 'submit', 'ikon' => 'merge', 'atribut' => $siap ? [] : ['disabled' => true]]) ?>
                <p class="mt-1.5 text-sm text-gray-600"><?= $siap ? 'Hasil masuk ke babak Final nomor ini. Setelah itu isi peringkatnya, lalu terbitkan.' : 'Bisa ditekan setelah setiap komponen punya babak Final yang sudah diisi hasilnya.' ?></p>
            </form>
        <?php endif ?>
    </section>
<?php endif ?>
