<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Tahap setelah pendaftaran ditutup (F12-04, K199 butir 3): pertemuan teknik,
 * daftar ulang dan pengambilan nomor atlet (BIB), lalu lomba. Isinya diambil
 * dari Agenda (Pengaturan > Jadwal, `IsiHalamanDepan::jadwal()`), bukan
 * ditulis mati: setiap jadwal bertanggal sesudah pendaftaran ditutup menjadi
 * satu tahap, berurutan menurut waktunya.
 *
 * Kelas murni: tidak membaca basis data, pengaturan, atau jam. Waktu sekarang
 * selalu diberikan pemanggil, supaya keadaannya bisa diuji pada tanggal tetap.
 *
 * ## Keadaan tiap tahap
 *
 * - `selesai`: waktunya sudah lewat;
 * - `berlangsung`: sudah dimulai dan belum selesai (hari ini);
 * - `berikutnya`: tahap pertama yang belum dimulai;
 * - `akan_datang`: tahap sesudahnya.
 *
 * Tahap selesai di akhir harinya (23.59.59). Tahap yang dimulai pada hari
 * pertama lomba (`Acara.tanggal_mulai`) berlangsung sampai akhir hari lomba
 * terakhir (`Acara.tanggal_selesai`), jadi jadwal "Pelaksanaan lomba 9 Desember
 * 06.30" tertulis "9–12 Desember 2026, mulai pukul 06.30 WIB". Tahap tidak
 * pernah berlangsung melewati awal tahap sesudahnya.
 *
 *     $tahap = TahapBerikutnya::susun($isi->jadwal(), $bukaTutup->batas(), '2026-12-09', '2026-12-12', $sekarang);
 *     // [['judul' => 'Pertemuan Teknik', 'waktu' => 'Sabtu, 5 Desember 2026, pukul 13.00 WIB', 'keadaan' => 'berikutnya', …], …]
 */
final class TahapBerikutnya
{
    public const SELESAI     = 'selesai';
    public const BERLANGSUNG = 'berlangsung';
    public const BERIKUTNYA  = 'berikutnya';
    public const AKAN_DATANG = 'akan_datang';

    /**
     * Label lencana tiap keadaan.
     */
    public const LABEL = [
        self::SELESAI     => 'Sudah lewat',
        self::BERLANGSUNG => 'Sedang berlangsung',
        self::BERIKUTNYA  => 'Berikutnya',
        self::AKAN_DATANG => 'Akan datang',
    ];

    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /**
     * Susun tahap dari jadwal Agenda.
     *
     * @param list<array{id: int, judul: string, keterangan: string, waktu: string|null, tempat: string, tautan: string}> $jadwal
     *                                                                                                                     Jadwal yang tampil (`IsiHalamanDepan::jadwal()`)
     * @param DateTimeInterface|null $tutup        Saat pendaftaran ditutup (`BukaTutupPendaftaran::batas()`); null = semua jadwal bertanggal
     * @param string|null            $lombaMulai   `Acara.tanggal_mulai` (`Y-m-d`)
     * @param string|null            $lombaSelesai `Acara.tanggal_selesai` (`Y-m-d`)
     *
     * @return list<array{id: int, judul: string, keterangan: string, tempat: string, tautan: string, mulai: DateTimeImmutable, selesai: DateTimeImmutable, waktu: string, keadaan: string, label: string}>
     */
    public static function susun(array $jadwal, ?DateTimeInterface $tutup, ?string $lombaMulai, ?string $lombaSelesai, DateTimeInterface $sekarang, string $zona = BukaTutupPendaftaran::ZONA): array
    {
        $zonaWaktu = new DateTimeZone($zona);
        $sekarang  = DateTimeImmutable::createFromInterface($sekarang)->setTimezone($zonaWaktu);
        $awalLomba = BukaTutupPendaftaran::bacaWaktu($lombaMulai, $zonaWaktu);
        $akhirLomba = BukaTutupPendaftaran::bacaWaktu($lombaSelesai, $zonaWaktu);
        $tahap     = [];

        foreach ($jadwal as $butir) {
            $mulai = BukaTutupPendaftaran::bacaWaktu($butir['waktu'], $zonaWaktu);

            if ($mulai === null || ($tutup !== null && $mulai <= $tutup)) {
                continue;
            }

            // Tahap yang dimulai di hari pertama lomba berlangsung sampai hari lomba terakhir.
            $hariLomba = $awalLomba !== null && $akhirLomba !== null && $akhirLomba > $awalLomba
                && $mulai->format('Y-m-d') === $awalLomba->format('Y-m-d');
            $selesai = ($hariLomba ? $akhirLomba : $mulai)->setTime(23, 59, 59);

            $tahap[] = [
                'id'         => $butir['id'],
                'judul'      => $butir['judul'],
                'keterangan' => $butir['keterangan'],
                'tempat'     => $butir['tempat'],
                'tautan'     => $butir['tautan'],
                'mulai'      => $mulai,
                'selesai'    => $selesai,
                'waktu'      => $hariLomba
                    ? rentang_tanggal_id($mulai, $akhirLomba) . ', mulai pukul ' . $mulai->format('H.i') . ' WIB'
                    : self::HARI[(int) $mulai->format('w')] . ', ' . tanggal_id($mulai) . ($mulai->format('H:i') === '00:00' ? '' : ', pukul ' . $mulai->format('H.i') . ' WIB'),
                'keadaan' => self::AKAN_DATANG,
                'label'   => '',
            ];
        }

        usort($tahap, static fn (array $a, array $b): int => [$a['mulai'], $a['id']] <=> [$b['mulai'], $b['id']]);

        $adaBerikutnya = false;

        foreach ($tahap as $i => &$t) {
            // Tahap berhenti saat tahap sesudahnya dimulai.
            $awalSesudah = $tahap[$i + 1]['mulai'] ?? null;
            $akhir       = $awalSesudah !== null && $awalSesudah <= $t['selesai'] ? $awalSesudah->modify('-1 second') : $t['selesai'];

            $t['keadaan'] = match (true) {
                $sekarang > $akhir       => self::SELESAI,
                $sekarang >= $t['mulai'] => self::BERLANGSUNG,
                ! $adaBerikutnya         => self::BERIKUTNYA,
                default                  => self::AKAN_DATANG,
            };
            $adaBerikutnya = $adaBerikutnya || $t['keadaan'] === self::BERIKUTNYA;
            $t['label']    = self::LABEL[$t['keadaan']];
        }
        unset($t);

        return $tahap;
    }

    /**
     * Apakah masih ada tahap yang belum selesai (kartu halaman depan hanya
     * tampil selama masih berguna).
     *
     * @param list<array{keadaan: string}> $tahap
     */
    public static function masihBerjalan(array $tahap): bool
    {
        foreach ($tahap as $t) {
            if ($t['keadaan'] !== self::SELESAI) {
                return true;
            }
        }

        return false;
    }

    /**
     * Daftar Markdown untuk isian FAQ `{tahap_berikutnya}`, satu baris per
     * tahap: judul tebal, waktu, dan tempat.
     *
     * @param list<array{judul: string, waktu: string, tempat: string}> $tahap
     */
    public static function markdown(array $tahap): string
    {
        return implode("\n", array_map(
            static fn (array $t): string => '- **' . $t['judul'] . '**: ' . $t['waktu'] . ($t['tempat'] !== '' ? ', ' . $t['tempat'] : '') . '.',
            $tahap,
        ));
    }
}
