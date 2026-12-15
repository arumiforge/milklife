<?php
/**
 * Isi slot Panduan di kolom kanan (F18-05, K388 butir 4): semua teks bantuan
 * halaman (paragraf penjelasan, aturan, format kolom Excel, kode DQ, cara
 * mengisi) ditulis di sini, dikelompokkan dengan judul kecil. Yang tetap di
 * tempat hanya peringatan penting sebagai satu baris berwarna
 * (`komponen('peringatan')`) dan satu baris keterangan isian di bawah label.
 *
 *     $this->section('kanan_panduan');
 *     echo komponen('panduan', ['bagian' => [
 *         ['judul' => 'Halaman ini', 'isi' => '<p>' . esc('Ganti nama dan kata sandi akun Anda.') . '</p>'],
 *         ['judul' => 'Kata sandi', 'isi' => '<p>…</p>'],
 *     ]]);
 *
 * `panel-ringkas.js` tidak memotong teks Panduan (Selengkapnya hanya untuk
 * sel tabel dan kartu data).
 *
 * @var list<array{judul?: string|null, isi: string}> $bagian `isi` HTML yang sudah di-escape
 */
?>
<div class="panduan space-y-3 px-2 text-sm text-gray-700" data-panduan>
    <?php foreach ($bagian as $b) : ?>
        <div>
            <?php if (! empty($b['judul'])) : ?>
                <h3 class="mb-1 text-[13px] font-semibold text-slate-900"><?= esc($b['judul']) ?></h3>
            <?php endif ?>
            <?= $b['isi'] ?>
        </div>
    <?php endforeach ?>
</div>
