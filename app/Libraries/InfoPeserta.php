<?php

namespace App\Libraries;

/**
 * Teks informasi untuk peserta setelah pendaftaran ditutup (F12-04), satu
 * sumber untuk halaman depan, Cek Pendaftaran, Bantuan, wizard, dan bukti PDF.
 *
 * - Pengingat bukti cetak (K199 butir 4): bukti pendaftaran dicetak dan dibawa
 *   saat daftar ulang, karena panitia memindai kode QR-nya untuk mencatat
 *   kehadiran dan menyerahkan nomor atlet (BIB).
 * - Keputusan resmi panitia tanpa pengembalian uang (K200), dari pesan pemilik
 *   1 Desember 2026 yang ditulis ulang dengan bahasa polos.
 */
final class InfoPeserta
{
    public const CETAK_JUDUL = 'Bawa bukti pendaftaran yang sudah dicetak';

    public const CETAK_TEKS = 'Panitia memindai kode QR di bukti itu untuk mencatat kehadiran saat daftar ulang dan menyerahkan nomor atlet (BIB).';

    /**
     * Satu kalimat untuk bukti PDF, ditulis di samping kode QR.
     */
    public const CETAK_PDF = 'Cetak bukti ini dan bawa saat daftar ulang. Panitia memindai kode QR ini untuk mencatat kehadiran dan menyerahkan nomor atlet (BIB).';

    public const KEPUTUSAN_JUDUL = 'Keputusan resmi panitia';

    /**
     * Isi jendela dan teks tetap keputusan K200, satu kalimat per paragraf.
     *
     * @var list<string>
     */
    public const KEPUTUSAN = [
        'Pendaftaran yang sudah dikirim dan pembayaran yang sudah diterima dan dikonfirmasi panitia tidak bisa dikembalikan (refund).',
        'Atlet yang sudah didaftarkan bisa digantikan atlet lain.',
        'Untuk mengganti atlet atau bertanya lebih lanjut, hubungi panitia.',
    ];

    public const TUTUP_JUDUL = 'Pendaftaran sudah ditutup';
}
