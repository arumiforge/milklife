<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Asisten AI "Sobat MilkLife" (F14-16, K255), diatur di Pengaturan > Asisten AI.
 *
 * Nilai di sini hanya nilai awal; baca lewat
 * `App\Libraries\Asisten\PengaturanAsisten::semua()` yang sudah merapikannya,
 * dan tulis lewat `setting('Asisten.<kunci>', …)`. Kunci API disimpan
 * terenkripsi (`PengaturanAsisten::simpanKunci()`), tidak pernah di sini.
 */
class Asisten extends BaseConfig
{
    /**
     * Tampilkan tombol Sobat MilkLife di halaman publik. Mati = tombol tidak
     * dirender dan `asisten/*` menjawab 404.
     */
    public bool $tampil = false;

    /**
     * Pakai AI. Mati = asisten hanya menunjukkan tautan (mode arahan).
     */
    public bool $pakai_ai = false;

    /**
     * Alamat dasar API kompatibel OpenAI, misalnya `https://api.openai.com/v1`.
     */
    public string $alamat_dasar = '';

    public string $model = '';

    /**
     * Model untuk Pindai lembar wasit (F17-08), harus bisa membaca gambar.
     * Kosong = memakai `$model`.
     */
    public string $model_pindai = '';

    /**
     * Kunci API terenkripsi (base64 dari `service('encrypter')`), kosong = belum diisi.
     */
    public string $kunci_api = '';

    /**
     * Suhu 0–2 dalam teks, misalnya `0.3`.
     */
    public string $suhu = '0.3';

    /**
     * Panjang jawaban paling banyak (token keluaran).
     */
    public int $token_jawaban = 400;

    /**
     * Batas waktu panggilan API (detik).
     */
    public int $batas_waktu = 20;

    // Batas pemakaian; 0 = tanpa batas.
    public int $batas_jam = 10;

    public int $batas_hari = 30;

    public int $batas_situs_hari = 2000;

    public int $token_hari = 300000;

    public int $token_bulan = 3000000;

    public int $panjang_tanya = 300;

    /**
     * Pesan sapaan di panel obrolan; kosong = sapaan bawaan.
     */
    public string $sapaan = '';

    /**
     * Saran pertanyaan, satu per baris (3–5); kosong = saran bawaan.
     */
    public string $saran = '';
}
