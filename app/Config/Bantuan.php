<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Penanda tanya-jawab bawaan (F11-08).
 *
 * Nilai di sini hanya nilai awal; dibaca dan ditulis lewat
 * `setting('Bantuan.<kunci>')`.
 */
class Bantuan extends BaseConfig
{
    /**
     * Tanya-jawab bawaan Tahap 11 (Kode, kode hasil, waktu tangan,
     * tidak dilombakan, rekor) sudah ditambahkan ke server ini, oleh
     * `faq:awal`/`data:awal` atau sekali oleh `data:sesuaikan`. Setelah
     * menyala, `data:sesuaikan` tidak menambahkannya lagi, jadi tanya-jawab
     * yang dihapus admin tidak kembali.
     */
    public bool $faqTahap11 = false;

    /**
     * Tanya-jawab bawaan Tahap 12 (tahap berikutnya setelah pendaftaran
     * ditutup, tanpa pengembalian uang K200) sudah ditambahkan ke server ini,
     * oleh `faq:awal`/`data:awal` atau sekali oleh `data:sesuaikan` (F12-04).
     */
    public bool $faqTahap12 = false;

    /**
     * Kalimat bawaan tanya-jawab dengan kata "seri" (pembagian babak) sudah
     * diganti "heat" oleh `data:sesuaikan` sekali, atau tanya-jawab dipasang
     * `faq:awal` dengan kata heat (F13-11, `Bantuan\FaqHeat`).
     */
    public bool $faqHeat = false;

    /**
     * Tanya-jawab bawaan "nomor acara" sudah disebut "Kode" (K240) oleh
     * `data:sesuaikan` sekali, atau tanya-jawab dipasang `faq:awal` dengan
     * sebutan Kode (F14-02, `Bantuan\FaqKode`).
     */
    public bool $faqKode = false;
}
