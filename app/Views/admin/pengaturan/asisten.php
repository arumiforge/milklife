<?php
/**
 * Pengaturan > Asisten AI (F14-16, K255, `Admin\Pengaturan\AsistenController`):
 * sakelar Sobat MilkLife, penyedia API kompatibel OpenAI, batas pemakaian,
 * sapaan, dan saran pertanyaan. Kunci API tidak pernah ditulis ulang ke HTML.
 * Tata letak `admin_tw`.
 *
 * @var CodeIgniter\View\View $this
 * @var array<string, mixed>  $isian
 * @var array<string, string> $galat
 * @var bool                  $adaKunci
 * @var bool                  $siapAi
 * @var array{sapaan: string, saran: list<string>} $bawaan
 * @var array{pesan: int, pesan_ai: int, token: int} $hariIni
 */

// ikon-sprite: bot key-round plug-zap chart-column trash-2 gauge message-square-text

$kartu = 'rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5';
$angka = static fn (string $kunci, string $label, string $bantuan): string => komponen('isian', [
    'label'   => $label,
    'nama'    => $kunci,
    'nilai'   => (string) ($isian[$kunci] ?? ''),
    'bantuan' => $bantuan,
    'galat'   => $galat[$kunci] ?? null,
    'atribut' => ['inputmode' => 'numeric', 'autocomplete' => 'off'],
]);
?>
<?= $this->extend('tata_letak/admin_tw') ?>

<?= $this->section('judul') ?>Pengaturan asisten AI<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Asisten AI<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <div class="flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-3xl text-gray-700">
            Sobat MilkLife adalah tombol tanya-jawab di kanan bawah halaman publik. Sobat hanya menjawab dari isi web ini dan selalu memberi tautan ke halamannya.
            Bila AI dimatikan, batas tercapai, atau layanan AI gagal, Sobat tetap menunjukkan halaman yang paling cocok tanpa AI.
        </p>
        <?= komponen('tombol', ['label' => 'Lihat pemakaian', 'href' => site_url('admin/pengaturan/asisten/pemakaian'), 'varian' => 'kedua', 'ikon' => 'chart-column', 'atribut' => ['data-tautan-pemakaian' => '']]) ?>
    </div>

    <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

    <form action="<?= site_url('admin/pengaturan/asisten') ?>" method="post" novalidate class="space-y-4" autocomplete="off" data-formulir-asisten>
        <?= csrf_field() ?>

        <section class="<?= $kartu ?>" aria-labelledby="judul-sakelar-asisten">
            <h2 id="judul-sakelar-asisten" class="mb-3 text-lg font-bold text-gray-900">Tampil di web</h2>
            <div class="space-y-2">
                <?= komponen('sakelar', ['label' => 'Tampilkan Sobat MilkLife di web', 'nama' => 'tampil', 'centang' => (bool) $isian['tampil'], 'bantuan' => 'Tombol tampil di semua halaman publik, kecuali Daftar, Cek Pendaftaran, bukti, dan videotron.']) ?>
                <?= komponen('sakelar', ['label' => 'Pakai AI', 'nama' => 'pakai_ai', 'centang' => (bool) $isian['pakai_ai'], 'bantuan' => 'Mati = Sobat hanya menunjukkan tautan halaman yang cocok (mode arahan), tanpa biaya API.']) ?>
            </div>
            <p class="mt-3 text-sm text-gray-600" data-keadaan-asisten>
                Hari ini: <?= number_format($hariIni['pesan'], 0, ',', '.') ?> pertanyaan, <?= number_format($hariIni['pesan_ai'], 0, ',', '.') ?> dijawab AI, <?= number_format($hariIni['token'], 0, ',', '.') ?> token.
                <?php if ($isian['pakai_ai'] && ! $siapAi) : ?>
                    <strong class="font-semibold text-red-700">AI belum siap: lengkapi alamat dasar, model, dan kunci API.</strong>
                <?php endif ?>
            </p>
        </section>

        <section id="penyedia" class="<?= $kartu ?> scroll-mt-24" aria-labelledby="judul-penyedia">
            <h2 id="judul-penyedia" class="mb-1 text-lg font-bold text-gray-900">Penyedia AI</h2>
            <p class="mb-4 text-sm text-gray-600">Layanan apa pun yang kompatibel dengan API OpenAI (chat/completions), misalnya OpenAI, OpenRouter, Groq, atau server sendiri.</p>
            <div class="grid gap-4 md:grid-cols-2">
                <?= komponen('isian', ['label' => 'Alamat dasar API', 'nama' => 'alamat_dasar', 'nilai' => (string) $isian['alamat_dasar'], 'bantuan' => 'Diawali https://, biasanya berakhiran /v1. Contoh: https://api.openai.com/v1', 'galat' => $galat['alamat_dasar'] ?? null, 'atribut' => ['inputmode' => 'url', 'spellcheck' => 'false', 'placeholder' => 'https://api.openai.com/v1']]) ?>
                <?= komponen('isian', ['label' => 'Model', 'nama' => 'model', 'nilai' => (string) $isian['model'], 'bantuan' => 'Nama model persis seperti di penyedia, misalnya gpt-4o-mini.', 'galat' => $galat['model'] ?? null, 'atribut' => ['spellcheck' => 'false', 'placeholder' => 'gpt-4o-mini']]) ?>
                <div>
                    <?= komponen('isian', [
                        'label'   => 'Kunci API',
                        'nama'    => 'kunci_api',
                        'tipe'    => 'password',
                        'nilai'   => '',
                        'bantuan' => $adaKunci ? 'Kunci tersimpan dan terenkripsi; tidak ditampilkan. Biarkan kosong untuk tetap memakai kunci lama.' : 'Belum ada kunci. Tempel kunci API dari halaman penyedia.',
                        'galat'   => $galat['kunci_api'] ?? null,
                        'atribut' => ['autocomplete' => 'new-password', 'spellcheck' => 'false', 'placeholder' => $adaKunci ? 'Kunci tersimpan (tidak ditampilkan)' : 'sk-…'],
                    ]) ?>
                    <p class="mt-1.5 inline-flex items-center gap-1.5 text-sm font-semibold <?= $adaKunci ? 'text-green-800' : 'text-gray-600' ?>" data-keadaan-kunci="<?= $adaKunci ? 'ada' : 'kosong' ?>">
                        <?= ikon('key-round', 'size-4') ?><?= $adaKunci ? 'Kunci API tersimpan' : 'Kunci API belum diisi' ?>
                    </p>
                </div>
                <?= komponen('isian', ['label' => 'Suhu', 'nama' => 'suhu', 'nilai' => (string) $isian['suhu'], 'bantuan' => 'Angka 0 sampai 2. Makin kecil, jawaban makin tetap dan hemat kata. Disarankan 0,3.', 'galat' => $galat['suhu'] ?? null, 'atribut' => ['inputmode' => 'decimal']]) ?>
                <?= $angka('token_jawaban', 'Panjang jawaban paling banyak (token)', 'Sekitar 4 huruf = 1 token. Disarankan 400.') ?>
                <?= $angka('batas_waktu', 'Batas waktu (detik)', 'Lewat dari ini, Sobat langsung menunjukkan tautan tanpa AI. Disarankan 20.') ?>
            </div>
        </section>

        <section class="<?= $kartu ?>" aria-labelledby="judul-batas-asisten">
            <h2 id="judul-batas-asisten" class="mb-1 text-lg font-bold text-gray-900">Batas pemakaian AI</h2>
            <p class="mb-4 text-sm text-gray-600">Isi 0 untuk tanpa batas. Bila batas tercapai, pengunjung tidak melihat galat: Sobat menunjukkan tautan halaman dengan catatan kecil bahwa batas tanya AI hari ini sudah habis.</p>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <?= $angka('batas_jam', 'Per pengunjung per jam', 'Bawaan 10 pertanyaan.') ?>
                <?= $angka('batas_hari', 'Per pengunjung per hari', 'Bawaan 30 pertanyaan.') ?>
                <?= $angka('batas_situs_hari', 'Seluruh web per hari', 'Bawaan 2.000 pertanyaan.') ?>
                <?= $angka('token_hari', 'Token per hari', 'Bawaan 300.000 token.') ?>
                <?= $angka('token_bulan', 'Token per bulan', 'Bawaan 3.000.000 token.') ?>
                <?= $angka('panjang_tanya', 'Panjang pertanyaan paling banyak (huruf)', 'Bawaan 300 huruf; berlaku juga tanpa AI.') ?>
            </div>
            <p class="mt-3 text-sm text-gray-600">Pengunjung dikenali dari sidik alamat IP yang disamarkan, hanya di tembolok server, dan tidak disimpan bersama pertanyaannya.</p>
        </section>

        <section class="<?= $kartu ?>" aria-labelledby="judul-obrolan-asisten">
            <h2 id="judul-obrolan-asisten" class="mb-4 text-lg font-bold text-gray-900">Panel obrolan</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <?= komponen('isian', ['label' => 'Pesan sapaan', 'nama' => 'sapaan', 'tipe' => 'textarea', 'nilai' => (string) $isian['sapaan'], 'bantuan' => 'Kosong = sapaan bawaan: "' . $bawaan['sapaan'] . '"', 'galat' => $galat['sapaan'] ?? null, 'atribut' => ['maxlength' => 400]]) ?>
                <?= komponen('isian', ['label' => 'Saran pertanyaan', 'nama' => 'saran', 'tipe' => 'textarea', 'nilai' => (string) $isian['saran'], 'bantuan' => '3 sampai 5 saran, satu per baris; tampil sebagai tombol. Kosong = saran bawaan: ' . implode(' / ', $bawaan['saran']), 'galat' => $galat['saran'] ?? null]) ?>
            </div>
        </section>

        <div class="flex flex-wrap gap-2">
            <?= komponen('tombol', ['label' => 'Simpan pengaturan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
        </div>
    </form>

    <section class="<?= $kartu ?>" aria-labelledby="judul-coba-asisten">
        <h2 id="judul-coba-asisten" class="mb-1 text-lg font-bold text-gray-900">Coba dan hapus kunci</h2>
        <p class="mb-3 text-sm text-gray-600">Coba sambungan mengirim satu pertanyaan uji dengan pengaturan yang sudah tersimpan. Simpan dulu bila Anda baru mengubahnya.</p>
        <div class="flex flex-wrap gap-2">
            <form action="<?= site_url('admin/pengaturan/asisten/coba') ?>" method="post" data-coba-sambungan>
                <?= csrf_field() ?>
                <?= komponen('tombol', ['label' => 'Coba sambungan', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'plug-zap']) ?>
            </form>
            <?php if ($adaKunci) : ?>
                <form action="<?= site_url('admin/pengaturan/asisten/hapus-kunci') ?>" method="post"
                    data-konfirmasi="Kunci API dihapus dari server. Selama belum diisi lagi, Sobat hanya menunjukkan tautan halaman tanpa AI."
                    data-konfirmasi-tombol="Hapus kunci" data-hapus-kunci>
                    <?= csrf_field() ?>
                    <?= komponen('tombol', ['label' => 'Hapus kunci API', 'tipe' => 'submit', 'varian' => 'bahaya', 'ikon' => 'trash-2']) ?>
                </form>
            <?php endif ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
