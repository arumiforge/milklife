<?php
/**
 * Pengaturan > Asisten AI (F14-16, K255, `Admin\Pengaturan\AsistenController`):
 * sakelar Sobat MilkLife, penyedia API kompatibel OpenAI, batas pemakaian,
 * sapaan, dan saran pertanyaan. Kunci API tidak pernah ditulis ulang ke HTML.
 * Tata letak `admin_tw`.
 *
 * Pil (F16-09, K325, `AsistenController::PIL`): Tampil dan batas (`tampil`),
 * Panel obrolan (`obrolan`), Sambungan (`sambungan`: pengaturan lanjutan dan
 * Coba sambungan); hanya pil yang dibuka yang dirender, formulir membawa
 * isian tersembunyi `tab`.
 *
 * @var CodeIgniter\View\View $this
 * @var App\Libraries\Panel\PilPengaturan $pil
 * @var string                $pilAktif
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

<?= $this->section('judul') ?>Pengaturan Sobat<?= $this->endSection() ?>

<?= $this->section('judul_halaman') ?>Sobat MilkLife<?= $this->endSection() ?>

<?= $this->section('isi') ?>
<div class="space-y-4 p-4 sm:px-6 sm:py-4">
    <?= $this->include('admin/pengaturan/_navigasi') ?>

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="max-w-3xl space-y-2">
            <p class="text-gray-700">
                Sobat MilkLife adalah tombol tanya-jawab di kanan bawah halaman publik. Sobat menjawab dari isi web ini dan memberi tautan ke halamannya bila halaman itu menyala.
                Bila jawaban lengkap dimatikan, batas tercapai, atau sambungan gagal, Sobat tetap menunjukkan halaman dan data yang paling cocok.
            </p>
            <p class="text-sm text-gray-600" data-cakupan-asisten>
                Selain isi halaman, Sobat juga membaca data peserta (nama, sekolah, BIB, KU, tahun lahir, putra/putri, nomor lomba), heat dan lintasan yang sudah dikunci, hasil yang sudah terbit, klasemen, rekor,
                keadaan pendaftaran tiap sekolah (Lunas, menunggu, atau ditolak, jumlah atlet, sudah atau belum daftar ulang), dan nama ofisial sekolah, walau halaman Peserta, Rekor, atau Jadwal dimatikan.
                Sobat tidak pernah membaca NISN, nomor WA, tanggal lahir lengkap, foto, alamat, nominal dan bukti bayar, ID pendaftaran, kode bukti, atau catatan admin.
            </p>
        </div>
        <?= komponen('tombol', ['label' => 'Lihat pemakaian', 'href' => site_url('admin/pengaturan/asisten/pemakaian'), 'varian' => 'kedua', 'ikon' => 'chart-column', 'atribut' => ['data-tautan-pemakaian' => '']]) ?>
    </div>

    <?= view('admin/pengaturan/_pil', ['pil' => $pil, 'pilAktif' => $pilAktif, 'labelPil' => 'Bagian pengaturan Sobat MilkLife'], ['saveData' => false]) ?>

    <?= view('admin/_galat_isian_tw', ['galat' => $galat], ['saveData' => false]) ?>

    <form action="<?= site_url('admin/pengaturan/asisten') ?>" method="post" novalidate class="space-y-4" autocomplete="off" data-formulir-asisten>
        <?= csrf_field() ?>
        <input type="hidden" name="tab" value="<?= esc($pilAktif, 'attr') ?>">

        <?php if ($pilAktif === 'tampil') : ?>
        <section id="tampil-asisten" class="<?= $kartu ?>" aria-labelledby="judul-sakelar-asisten">
            <h2 id="judul-sakelar-asisten" class="mb-3 text-lg font-bold text-gray-900">Tampil di web</h2>
            <div class="space-y-2">
                <?= komponen('sakelar', ['label' => 'Tampilkan Sobat MilkLife di web', 'nama' => 'tampil', 'centang' => (bool) $isian['tampil'], 'bantuan' => 'Tombol tampil di semua halaman publik, kecuali Daftar, Cek Pendaftaran, bukti, dan videotron.']) ?>
                <?= komponen('sakelar', ['label' => 'Jawaban lengkap', 'nama' => 'pakai_ai', 'centang' => (bool) $isian['pakai_ai'], 'bantuan' => 'Nyala = Sobat menjawab dengan kalimat sendiri. Mati = Sobat hanya menunjukkan tautan halaman yang cocok (arahan), tanpa biaya.']) ?>
                <?php if (isset($galat['pakai_ai'])) : ?>
                    <p id="pakai_ai-galat" class="ms-14 text-sm font-medium text-red-700"><?= esc($galat['pakai_ai']) ?></p>
                <?php endif ?>
            </div>
            <p class="mt-3 text-sm text-gray-600" data-keadaan-asisten>
                Hari ini: <?= number_format($hariIni['pesan'], 0, ',', '.') ?> pertanyaan, <?= number_format($hariIni['pesan_ai'], 0, ',', '.') ?> dijawab lengkap.
                <?php if ($isian['pakai_ai'] && ! $siapAi) : ?>
                    <strong class="font-semibold text-red-700">Jawaban lengkap belum siap: lengkapi sambungan di pil <a class="underline" href="<?= esc($pil->alamat('sambungan'), 'attr') ?>">Sambungan</a>.</strong>
                <?php endif ?>
            </p>
        </section>

        <section id="batas-asisten" class="<?= $kartu ?>" aria-labelledby="judul-batas-asisten">
            <h2 id="judul-batas-asisten" class="mb-1 text-lg font-bold text-gray-900">Batas pertanyaan</h2>
            <p class="mb-4 text-sm text-gray-600">Isi 0 untuk tanpa batas. Bila batas tercapai, pengunjung tidak melihat galat: Sobat menunjukkan tautan halaman dengan catatan kecil bahwa batas tanya hari ini sudah habis.</p>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <?= $angka('batas_jam', 'Per pengunjung per jam', 'Bawaan 10 pertanyaan.') ?>
                <?= $angka('batas_hari', 'Per pengunjung per hari', 'Bawaan 30 pertanyaan.') ?>
                <?= $angka('batas_situs_hari', 'Seluruh web per hari', 'Bawaan 2.000 pertanyaan.') ?>
                <?= $angka('panjang_tanya', 'Panjang pertanyaan paling banyak (huruf)', 'Bawaan 300 huruf; berlaku juga untuk arahan.') ?>
            </div>
            <p class="mt-3 text-sm text-gray-600">Pengunjung dikenali dari tanda sementara yang disamarkan, tidak disimpan bersama pertanyaannya.</p>
        </section>
        <?php elseif ($pilAktif === 'obrolan') : ?>

        <section id="obrolan-asisten" class="<?= $kartu ?>" aria-labelledby="judul-obrolan-asisten">
            <h2 id="judul-obrolan-asisten" class="mb-4 text-lg font-bold text-gray-900">Panel obrolan</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <?= komponen('isian', ['label' => 'Pesan sapaan', 'nama' => 'sapaan', 'tipe' => 'textarea', 'nilai' => (string) $isian['sapaan'], 'bantuan' => 'Kosong = sapaan bawaan: "' . $bawaan['sapaan'] . '"', 'galat' => $galat['sapaan'] ?? null, 'atribut' => ['maxlength' => 400]]) ?>
                <?= komponen('isian', ['label' => 'Saran pertanyaan', 'nama' => 'saran', 'tipe' => 'textarea', 'nilai' => (string) $isian['saran'], 'bantuan' => '3 sampai 5 saran, satu per baris; tampil sebagai tombol. Kosong = saran bawaan: ' . implode(' / ', $bawaan['saran']), 'galat' => $galat['saran'] ?? null]) ?>
            </div>
        </section>
        <?php else : ?>

        <section id="penyedia" class="<?= $kartu ?> scroll-mt-24" aria-labelledby="judul-penyedia-asisten" data-lanjutan-asisten>
            <h2 id="judul-penyedia-asisten" class="text-lg font-bold text-gray-900">Pengaturan lanjutan <span class="text-sm font-normal text-gray-600">(untuk pengelola teknis)</span></h2>
            <p class="mt-1 mb-4 text-sm text-gray-600">Sambungan ke layanan penjawab. Cukup diisi sekali oleh pengelola teknis; tidak perlu diubah saat lomba.</p>
            <div class="grid gap-4 md:grid-cols-2">
                <?= komponen('isian', ['label' => 'Alamat layanan', 'nama' => 'alamat_dasar', 'nilai' => (string) $isian['alamat_dasar'], 'bantuan' => 'Diawali https://, biasanya berakhiran /v1. Contoh: https://api.openai.com/v1', 'galat' => $galat['alamat_dasar'] ?? null, 'atribut' => ['inputmode' => 'url', 'spellcheck' => 'false', 'placeholder' => 'https://api.openai.com/v1']]) ?>
                <?= komponen('isian', ['label' => 'Nama model', 'nama' => 'model', 'nilai' => (string) $isian['model'], 'bantuan' => 'Nama model persis seperti di penyedia, misalnya gpt-4o-mini.', 'galat' => $galat['model'] ?? null, 'atribut' => ['spellcheck' => 'false', 'placeholder' => 'gpt-4o-mini']]) ?>
                <?= komponen('isian', ['label' => 'Model pindai lembar wasit', 'nama' => 'model_pindai', 'nilai' => (string) ($isian['model_pindai'] ?? ''), 'bantuan' => 'Untuk tombol Pindai lembar di Isian wasit. Model harus bisa membaca gambar, misalnya gpt-4o-mini. Kosong = memakai Nama model di atas. Alamat dan kunci layanan sama.', 'galat' => $galat['model_pindai'] ?? null, 'atribut' => ['spellcheck' => 'false', 'placeholder' => 'Sama dengan Nama model']]) ?>
                <div>
                    <?= komponen('isian', [
                        'label'   => 'Kunci layanan',
                        'nama'    => 'kunci_api',
                        'tipe'    => 'password',
                        'nilai'   => '',
                        'bantuan' => $adaKunci ? 'Kunci tersimpan dan terenkripsi; tidak ditampilkan. Biarkan kosong untuk tetap memakai kunci lama.' : 'Belum ada kunci. Tempel kunci dari halaman penyedia layanan.',
                        'galat'   => $galat['kunci_api'] ?? null,
                        'atribut' => ['autocomplete' => 'new-password', 'spellcheck' => 'false', 'placeholder' => $adaKunci ? 'Kunci tersimpan (tidak ditampilkan)' : 'sk-…'],
                    ]) ?>
                    <p class="mt-1.5 inline-flex items-center gap-1.5 text-sm font-semibold <?= $adaKunci ? 'text-green-800' : 'text-gray-600' ?>" data-keadaan-kunci="<?= $adaKunci ? 'ada' : 'kosong' ?>">
                        <?= ikon('key-round', 'size-4') ?><?= $adaKunci ? 'Kunci tersimpan' : 'Kunci belum diisi' ?>
                    </p>
                </div>
                <?= komponen('isian', ['label' => 'Suhu', 'nama' => 'suhu', 'nilai' => (string) $isian['suhu'], 'bantuan' => 'Angka 0 sampai 2. Makin kecil, jawaban makin tetap dan hemat kata. Disarankan 0,3.', 'galat' => $galat['suhu'] ?? null, 'atribut' => ['inputmode' => 'decimal']]) ?>
                <?= $angka('token_jawaban', 'Panjang jawaban paling banyak (token)', 'Sekitar 4 huruf = 1 token. Disarankan 400.') ?>
                <?= $angka('batas_waktu', 'Batas waktu (detik)', 'Lewat dari ini, Sobat langsung menunjukkan tautan. Disarankan 20.') ?>
                <?= $angka('token_hari', 'Kuota per hari', 'Dalam token. Bawaan 300.000.') ?>
                <?= $angka('token_bulan', 'Kuota per bulan', 'Dalam token. Bawaan 3.000.000.') ?>
            </div>
        </section>
        <?php endif ?>

        <div class="flex flex-wrap gap-2">
            <?= komponen('tombol', ['label' => ['tampil' => 'Simpan tampilan dan batas', 'obrolan' => 'Simpan panel obrolan'][$pilAktif] ?? 'Simpan sambungan', 'tipe' => 'submit', 'ikon' => 'check']) ?>
        </div>
    </form>

    <?php if ($pilAktif === 'sambungan') : ?>
    <section id="coba-asisten" class="<?= $kartu ?>" aria-labelledby="judul-coba-asisten">
        <h2 id="judul-coba-asisten" class="mb-1 text-lg font-bold text-gray-900">Coba sambungan</h2>
        <p class="mb-3 text-sm text-gray-600">Coba sambungan mengirim satu pertanyaan uji dengan pengaturan yang sudah tersimpan. Simpan dulu bila Anda baru mengubahnya.</p>
        <div class="flex flex-wrap gap-2">
            <form action="<?= site_url('admin/pengaturan/asisten/coba') ?>" method="post" data-coba-sambungan>
                <?= csrf_field() ?>
                <?= komponen('tombol', ['label' => 'Coba sambungan', 'tipe' => 'submit', 'varian' => 'kedua', 'ikon' => 'plug-zap']) ?>
            </form>
            <?php if ($adaKunci) : ?>
                <form action="<?= site_url('admin/pengaturan/asisten/hapus-kunci') ?>" method="post"
                    data-konfirmasi="Kunci layanan dihapus. Selama belum diisi lagi, Sobat hanya menunjukkan tautan halaman."
                    data-konfirmasi-tombol="Hapus kunci" data-hapus-kunci>
                    <?= csrf_field() ?>
                    <?= komponen('tombol', ['label' => 'Hapus kunci', 'tipe' => 'submit', 'varian' => 'bahaya', 'ikon' => 'trash-2']) ?>
                </form>
            <?php endif ?>
        </div>
    </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('skrip') ?>
<script src="<?= aset('js/konfirmasi.js') ?>"></script>
<?= $this->endSection() ?>
