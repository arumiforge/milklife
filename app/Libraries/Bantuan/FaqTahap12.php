<?php

namespace App\Libraries\Bantuan;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Pembaruan tanya-jawab bawaan Tahap 12 untuk server yang sudah berjalan
 * (F12-04, K199 butir 5, K200), dijalankan `php spark data:sesuaikan`.
 *
 * Tanya-jawab di server tersimpan di tabel `faq` dan mungkin sudah disunting
 * admin, jadi tidak pernah ditimpa begitu saja:
 *
 * 1. Jawaban bawaan yang berubah di Tahap 12 diganti **hanya bila isinya masih
 *    persis jawaban bawaan lama** (`LAMA`). Jawaban yang sudah diubah admin
 *    dilewati dan disebut di ringkasan, supaya admin bisa menyesuaikannya
 *    sendiri di Pengaturan > Bantuan. Pertanyaan yang ganti kalimat
 *    (`GANTI_PERTANYAAN`) ikut diganti bila pertanyaannya juga masih bawaan.
 * 2. Tanya-jawab baru (`BARU`) ditambahkan **sekali** di akhir kategorinya
 *    bila pertanyaannya belum ada. Penanda `Bantuan.faqTahap12` mencegahnya
 *    ditambah lagi setelah dihapus admin. Tabel kosong dilewati, karena
 *    `faq:awal` memasang semuanya.
 *
 * Aman dijalankan berkali-kali: jawaban yang sudah baru tidak sama dengan
 * jawaban lama, jadi tidak diganti lagi.
 */
final class FaqTahap12
{
    /**
     * Pertanyaan bawaan => jawaban bawaan sebelum Tahap 12 (Markdown, tanpa jorok).
     * Teks lama ini hanya pembanding dan sengaja dibiarkan apa adanya
     * (termasuk tulisan "WIB" sebelum K217).
     *
     * @var array<string, string>
     */
    public const LAMA = [
        'Kapan pendaftaran dibuka dan ditutup?' => <<<'MD'
            Pendaftaran dibuka **{buka_pendaftaran}** dan ditutup otomatis **{tutup_pendaftaran}** WIB.

            Setelah ditutup, formulir pendaftaran tidak bisa dipakai lagi. Kirim pendaftaran beserta bukti transfer sebelum batas itu.
            MD,
        'Sudah mendaftar, ternyata ada atlet yang belum ikut. Bagaimana menambahnya?' => <<<'MD'
            Daftar lagi lewat tombol **Daftar** dengan NPSN sekolah yang sama, lalu isi hanya atlet tambahan itu. Atlet yang sudah terdaftar tidak perlu diisi lagi (NISN-nya akan ditolak).

            Bila atlet tambahan masuk ke regu yang sudah terdaftar, formulir meminta Anda mencentang konfirmasi, dan tidak ada biaya regu lagi. Pendaftaran tambahan dibayar terpisah sesuai rinciannya.
            MD,
        'Bukti pendaftaran (PDF) hilang atau belum dicetak' => <<<'MD'
            Buka **Cek Pendaftaran**, cari dengan NPSN atau ID pendaftaran, lalu tekan **Cetak bukti** di kartu pendaftaran. Bukti bisa diunduh lagi kapan saja, tidak terbatas.
            MD,
        'Apa itu pertemuan teknik (technical meeting), wajib hadir?' => <<<'MD'
            Pertemuan teknik membahas pelaksanaan lomba bersama ofisial sekolah dan dilaksanakan secara daring. **Setiap sekolah yang mendaftarkan siswanya wajib hadir, minimal satu penanggung jawab.** Sekolah yang tidak hadir wajib menerima keputusan pertemuan itu.

            Waktu dan tempatnya ada di bagian **Agenda** halaman depan.
            MD,
        'Apa yang dibawa saat mengambil nomor atlet (BIB)?' => <<<'MD'
            1. **Bukti pendaftaran** berstatus Lunas, dicetak atau di HP.
            2. **Surat keterangan dari sekolah** berpas foto dan berstempel untuk setiap atlet.

            Panitia memeriksa keabsahan peserta saat pengambilan nomor atlet. Templat surat keterangan ada di halaman **Unduhan**.
            MD,
        'Kapan nomor atlet (BIB) dibagikan dan bagaimana memakainya?' => <<<'MD'
            Nomor atlet diambil ofisial sekolah di tempat lomba sebelum lomba dimulai. Waktu dan tempatnya ada di bagian **Agenda** halaman depan. Setiap atlet wajib memasang nomor atletnya di **dada** saat berlomba.
            MD,
        'Jam berapa lomba dimulai?' => <<<'MD'
            Lomba berlangsung pagi pukul 06.30–10.00 dan sore pukul 14.30–17.00 WIB, **{tanggal_lomba}**. Jadwal per nomor lomba diumumkan saat pertemuan teknik.
            MD,
        'Bolehkah mengganti atau menambah atlet setelah terdaftar di nomor lomba?' => <<<'MD'
            Atlet **tidak dapat ditambah** setelah pendaftaran ditutup. Pastikan data atlet dan nomor lombanya benar sebelum batas pendaftaran.

            Bila atlet berhalangan, sekolah bisa meminta panitia **mengganti** atlet itu dengan siswa lain dari sekolah yang sama. Syaratnya:

            - pendaftaran sudah Lunas;
            - hasil atlet lama di nomor itu belum diisi;
            - kelompok umur dan jenis kelamin atlet pengganti sama dengan nomor lombanya, dan atlet pengganti belum terdaftar.

            Atlet pengganti memakai nomor lomba dan tempat atlet lama di seri, lalu mendapat nomor atlet (BIB) baru. Biaya tidak berubah.

            Sampaikan permintaan saat pertemuan teknik, saat mengambil nomor atlet, atau di hari lomba sebelum atlet itu berlomba. Siapkan nama atlet lama serta nama, NISN, dan tanggal lahir atlet pengganti. Permintaan juga bisa dikirim ke panitia lewat WA.
            MD,
    ];

    /**
     * Pertanyaan bawaan lama => pertanyaan bawaan baru.
     *
     * @var array<string, string>
     */
    public const GANTI_PERTANYAAN = [
        'Apa yang dibawa saat mengambil nomor atlet (BIB)?' => 'Apa yang dibawa saat daftar ulang dan mengambil nomor atlet (BIB)?',
    ];

    /**
     * Pertanyaan bawaan baru Tahap 12 yang ditambahkan sekali ke server lama.
     *
     * @var list<string>
     */
    public const BARU = [
        'Pendaftaran sudah ditutup. Apa tahap berikutnya?',
        'Apakah biaya pendaftaran bisa dikembalikan (refund)?',
    ];

    /**
     * Terapkan kedua langkah. Dengan `$ubah` false tidak ada yang ditulis;
     * `diubah` lalu berisi apa yang akan diubah (dipakai `pembaruan:periksa`).
     *
     * @param array{diubah: list<string>, dilewati: list<string>} $hasil
     *
     * @throws RuntimeException Bila tanya-jawab baru gagal disimpan.
     */
    public static function terapkan(BaseConnection $db, string $waktu, array &$hasil, bool $ubah = true): void
    {
        self::gantiJawaban($db, $waktu, $hasil, $ubah);
        self::tambahBaru($db, $waktu, $hasil, $ubah);
    }

    /**
     * @param array{diubah: list<string>, dilewati: list<string>} $hasil
     */
    private static function gantiJawaban(BaseConnection $db, string $waktu, array &$hasil, bool $ubah): void
    {
        $baru = [];

        foreach (FaqBawaan::baris($waktu) as $b) {
            $baru[$b['pertanyaan']] = $b['jawaban'];
        }

        $lama     = array_map(static fn (string $j): string => self::rapikan($j), self::LAMA);
        $diganti  = [];
        $disunting = [];

        foreach ($db->table('faq')->select('id, pertanyaan, jawaban')->orderBy('id')->get()->getResultArray() as $b) {
            $pertanyaan = trim((string) $b['pertanyaan']);
            $jawaban    = self::rapikan((string) $b['jawaban']);
            $kunci      = array_search($jawaban, $lama, true);

            if ($kunci === false) {
                // Pertanyaan bawaan yang jawabannya sudah diubah admin (dan belum jawaban baru).
                // Jawaban bawaan Tahap 12 yang masih menyebut "WIB" atau seri dirapikan `FaqTanpaWib`
                // dan `FaqHeat` sesudahnya.
                $bawaan = array_search($pertanyaan, self::GANTI_PERTANYAAN, true) ?: $pertanyaan;

                if (isset($lama[$bawaan]) && FaqHeat::bersihkan(FaqTanpaWib::bersihkan($jawaban)) !== self::rapikan($baru[self::GANTI_PERTANYAAN[$bawaan] ?? $bawaan] ?? '')) {
                    $disunting[] = $pertanyaan;
                }

                continue;
            }

            $pertanyaanBaru = $pertanyaan === $kunci ? (self::GANTI_PERTANYAAN[$kunci] ?? $kunci) : $pertanyaan;
            $jawabanBaru    = $baru[self::GANTI_PERTANYAAN[$kunci] ?? $kunci] ?? null;

            if ($jawabanBaru === null) {
                continue;
            }

            if ($ubah) {
                $db->table('faq')->where('id', (int) $b['id'])->update(['pertanyaan' => $pertanyaanBaru, 'jawaban' => $jawabanBaru, 'diubah_pada' => $waktu]);
            }

            $diganti[] = $pertanyaanBaru;
        }

        if ($diganti !== []) {
            $hasil['diubah'][] = 'Tanya-jawab Tahap 12: jawaban bawaan diperbarui (' . count($diganti) . '): ' . implode(' ', $diganti);
        } else {
            $hasil['dilewati'][] = 'Tanya-jawab Tahap 12: tidak ada jawaban bawaan lama yang perlu diperbarui.';
        }

        if ($disunting !== []) {
            $hasil['dilewati'][] = 'Tanya-jawab Tahap 12: jawaban yang sudah diubah admin tidak ditimpa; sesuaikan sendiri di Pengaturan > Bantuan bila perlu: ' . implode(' ', $disunting);
        }
    }

    /**
     * @param array{diubah: list<string>, dilewati: list<string>} $hasil
     */
    private static function tambahBaru(BaseConnection $db, string $waktu, array &$hasil, bool $ubah): void
    {
        if ((bool) setting('Bantuan.faqTahap12')) {
            $hasil['dilewati'][] = 'Tanya-jawab baru Tahap 12: sudah pernah ditambahkan.';

            return;
        }

        if ($db->table('faq')->countAllResults() === 0) {
            $hasil['dilewati'][] = 'Tanya-jawab baru Tahap 12: tanya-jawab belum dipasang; jalankan "php spark faq:awal".';

            return;
        }

        $ada = array_map(
            static fn ($p): string => mb_strtolower(trim((string) $p)),
            array_column($db->table('faq')->select('pertanyaan')->get()->getResultArray(), 'pertanyaan'),
        );

        $urutan = [];

        foreach ($db->table('faq')->select('kategori, MAX(urutan) AS urutan')->groupBy('kategori')->get()->getResultArray() as $b) {
            $urutan[(string) $b['kategori']] = (int) $b['urutan'];
        }

        $tambah = [];

        foreach (FaqBawaan::baris($waktu) as $b) {
            if (! in_array($b['pertanyaan'], self::BARU, true) || in_array(mb_strtolower($b['pertanyaan']), $ada, true)) {
                continue;
            }

            $urutan[$b['kategori']] = ($urutan[$b['kategori']] ?? 0) + 1;
            $b['urutan']            = $urutan[$b['kategori']];
            $tambah[]               = $b;
        }

        if ($ubah) {
            if ($tambah !== [] && $db->table('faq')->insertBatch($tambah) !== count($tambah)) {
                throw new RuntimeException('Tanya-jawab baru Tahap 12 gagal disimpan.');
            }

            setting('Bantuan.faqTahap12', true);
        }

        if ($tambah === []) {
            $hasil['dilewati'][] = 'Tanya-jawab baru Tahap 12: semua pertanyaannya sudah ada.';

            return;
        }

        $hasil['diubah'][] = 'Tanya-jawab baru Tahap 12 ditambahkan (' . count($tambah) . '): ' . implode(' ', array_column($tambah, 'pertanyaan'));
    }

    /**
     * Jawaban untuk dibandingkan: baris baru Windows disamakan, spasi di ujung dibuang.
     */
    private static function rapikan(string $jawaban): string
    {
        return trim(str_replace("\r\n", "\n", $jawaban));
    }
}
