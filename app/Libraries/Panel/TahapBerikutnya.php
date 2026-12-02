<?php

namespace App\Libraries\Panel;

use App\Models\JadwalModel;
use CodeIgniter\I18n\Time;
use DateTimeImmutable;
use Throwable;

/**
 * Kartu "Tahap berikutnya" di dasbor setelah pendaftaran tutup (F12-07,
 * K203): langkah panitia dari pemeriksaan bukti bayar sampai klasemen,
 * masing-masing dengan tautan ke menunya, keadaan singkat dari angka
 * `RingkasanDasbor::persiapan()`, dan tanggal yang dibaca dari data.
 *
 * Tanggal tidak ditulis mati: pertemuan teknik dan pengambilan BIB dicari di
 * Agenda (`jadwal`) menurut judulnya, tanggal lomba dari Pengaturan > Acara
 * (`Acara.tanggal_mulai`, `Acara.tanggal_selesai`). Bila tidak ketemu,
 * langkahnya tampil tanpa tanggal.
 *
 *     $langkah = (new TahapBerikutnya())->langkah($persiapan, $buktiBaru);
 *
 * Statistik daftar ulang (ikut/tidak ikut) tidak dibaca di sini; langkahnya
 * cukup menautkan menu Daftar ulang.
 *
 * ikon-sprite: file-search printer video scan-qr-code list-ordered clipboard-pen trophy medal
 */
final class TahapBerikutnya
{
    /**
     * Pola judul agenda untuk tiap langkah bertanggal.
     */
    public const POLA_TEKNIK = '/teknik|technical/i';

    public const POLA_BIB = '/\bBIB\b|nomor atlet|nomor dada|daftar ulang|pengambilan/i';

    public const POLA_LOMBA = '/pelaksanaan lomba|hari lomba/i';

    private string $hariIni;

    /**
     * @param list<array<string, mixed>>|null $jadwal  Baris agenda (`JadwalModel::daftar()`); bawaan dibaca dari basis data.
     * @param string|null                     $hariIni `Y-m-d`; bawaan hari ini WIB (untuk uji).
     */
    public function __construct(private ?array $jadwal = null, ?string $hariIni = null)
    {
        $this->hariIni = $hariIni ?? Time::now(config('App')->appTimezone)->format('Y-m-d');
    }

    /**
     * Langkah berurutan.
     *
     * @param array<string, int> $persiapan `RingkasanDasbor::persiapan()`
     * @param int                $buktiBaru  bukti bayar baru yang belum diperiksa
     *
     * @return list<array{kunci: string, judul: string, ikon: string, tautan: list<array{label: string, alamat: string}>, keadaan: string, selesai: bool, tanggal: string|null, jarak: string|null}>
     */
    public function langkah(array $persiapan, int $buktiBaru): array
    {
        $teknik = $this->cariAgenda(self::POLA_TEKNIK);
        $bib    = $this->cariAgenda(self::POLA_BIB, self::POLA_TEKNIK);
        $lomba  = $this->tanggalLomba();

        $atletLunas = $persiapan['atlet_lunas'] ?? 0;
        $bibLunas   = $persiapan['bib_lunas'] ?? 0;
        $babak      = $persiapan['babak'] ?? 0;
        $dikunci    = $persiapan['babak_dikunci'] ?? 0;
        $dilombakan = $persiapan['nomor_dilombakan'] ?? 0;
        $terbit     = $persiapan['hasil_terbit'] ?? 0;

        $daftar = [
            self::satu('bukti', 'Periksa bukti bayar yang tersisa', 'file-search',
                [['label' => 'Buka bukti baru', 'alamat' => 'admin/pendaftaran?bukti=baru']],
                $buktiBaru > 0 ? $buktiBaru . ' bukti bayar baru belum diperiksa.' : 'Semua bukti bayar sudah diperiksa.',
                $buktiBaru === 0),
            self::satu('bib', 'Urutkan dan cetak nomor atlet (BIB)', 'printer',
                [['label' => 'Urutkan BIB', 'alamat' => 'admin/atlet/nomor-dada'], ['label' => 'Cetak BIB', 'alamat' => 'admin/nomor-atlet/cetak']],
                $atletLunas === 0 ? 'Belum ada atlet Lunas.' : $bibLunas . ' dari ' . $atletLunas . ' atlet Lunas sudah punya BIB.',
                $atletLunas > 0 && $bibLunas >= $atletLunas),
            self::satu('teknik', 'Pertemuan teknik (technical meeting)', 'video',
                [['label' => 'Lihat agenda', 'alamat' => 'admin/pengaturan/jadwal']],
                $teknik === null ? 'Belum ada di Agenda.' : ($teknik['tempat'] !== '' ? $teknik['tempat'] . '.' : ''),
                false) + $this->tanggal($teknik['waktu'] ?? null, true),
            self::satu('daftar_ulang', 'Daftar ulang dan pengambilan BIB', 'scan-qr-code',
                [['label' => 'Buka Daftar ulang', 'alamat' => 'admin/daftar-ulang']],
                $bib === null ? 'Belum ada di Agenda.' : ($bib['tempat'] !== '' ? $bib['tempat'] . '.' : ''),
                false) + $this->tanggal($bib['waktu'] ?? null, true),
            self::satu('seri', 'Susun seri dan lintasan', 'list-ordered',
                [['label' => 'Seri dan lintasan', 'alamat' => 'admin/seri'], ['label' => 'Jadwal pertandingan', 'alamat' => 'admin/jadwal-pertandingan']],
                $babak === 0 ? 'Belum ada babak di jadwal pertandingan.' : $dikunci . ' dari ' . $babak . ' babak sudah dikunci.',
                $babak > 0 && $dikunci >= $babak),
            self::satu('juri', 'Siapkan lembar juri', 'clipboard-pen',
                [['label' => 'Lembar juri', 'alamat' => 'admin/juri']],
                'Cetak atau bagikan lembar juri per babak.', false),
            self::satu('hasil', 'Isi dan terbitkan hasil lomba', 'trophy',
                [['label' => 'Hasil lomba', 'alamat' => 'admin/hasil']],
                $dilombakan === 0 ? 'Belum ada nomor lomba aktif.' : $terbit . ' dari ' . $dilombakan . ' nomor lomba sudah terbit.',
                $dilombakan > 0 && $terbit >= $dilombakan) + $this->tanggalRentang($lomba),
            self::satu('klasemen', 'Periksa klasemen', 'medal',
                [['label' => 'Klasemen', 'alamat' => 'admin/klasemen']],
                'Klasemen terisi dari hasil yang sudah terbit.', false),
        ];

        return array_map(static fn (array $l): array => $l + ['tanggal' => null, 'jarak' => null], $daftar);
    }

    /**
     * @param list<array{label: string, alamat: string}> $tautan
     *
     * @return array{kunci: string, judul: string, ikon: string, tautan: list<array{label: string, alamat: string}>, keadaan: string, selesai: bool}
     */
    private static function satu(string $kunci, string $judul, string $ikon, array $tautan, string $keadaan, bool $selesai): array
    {
        return ['kunci' => $kunci, 'judul' => $judul, 'ikon' => $ikon, 'tautan' => $tautan, 'keadaan' => $keadaan, 'selesai' => $selesai];
    }

    /**
     * Agenda pertama (menurut urutan tampil) yang judulnya cocok dengan pola
     * dan tidak cocok dengan `$kecuali`.
     *
     * @return array{waktu: string|null, tempat: string}|null
     */
    private function cariAgenda(string $pola, ?string $kecuali = null): ?array
    {
        foreach ($this->jadwal() as $j) {
            $judul = (string) ($j['judul'] ?? '');

            if (preg_match($pola, $judul) === 1 && ($kecuali === null || preg_match($kecuali, $judul) !== 1)) {
                $waktu = trim((string) ($j['waktu'] ?? ''));

                return ['waktu' => $waktu === '' ? null : $waktu, 'tempat' => trim((string) ($j['tempat'] ?? ''))];
            }
        }

        return null;
    }

    /**
     * Rentang tanggal lomba dari Pengaturan > Acara, atau agenda pelaksanaan lomba.
     *
     * @return array{0: string, 1: string}|null
     */
    private function tanggalLomba(): ?array
    {
        $mulai   = trim((string) setting('Acara.tanggal_mulai'));
        $selesai = trim((string) setting('Acara.tanggal_selesai'));

        if (self::hari($mulai) !== null) {
            return [$mulai, self::hari($selesai) !== null ? $selesai : $mulai];
        }

        $agenda = $this->cariAgenda(self::POLA_LOMBA);

        return $agenda === null || $agenda['waktu'] === null ? null : [$agenda['waktu'], $agenda['waktu']];
    }

    /**
     * @return array{tanggal?: string, jarak?: string}
     */
    private function tanggal(?string $waktu, bool $denganJam): array
    {
        $hari = self::hari($waktu);

        if ($hari === null) {
            return [];
        }

        $jam = $denganJam && ! str_ends_with((string) $waktu, '00:00:00');

        return ['tanggal' => tanggal_id((string) $waktu, $jam), 'jarak' => $this->jarak($hari, $hari)];
    }

    /**
     * @param array{0: string, 1: string}|null $rentang
     *
     * @return array{tanggal?: string, jarak?: string}
     */
    private function tanggalRentang(?array $rentang): array
    {
        if ($rentang === null) {
            return [];
        }

        return ['tanggal' => 'Lomba ' . rentang_tanggal_id($rentang[0], $rentang[1]), 'jarak' => $this->jarak((string) self::hari($rentang[0]), (string) self::hari($rentang[1]))];
    }

    /**
     * "Hari ini", "Besok", "5 hari lagi", "Sedang berlangsung", atau "Sudah lewat".
     */
    private function jarak(string $mulai, string $selesai): string
    {
        if ($this->hariIni > $selesai) {
            return 'Sudah lewat';
        }

        if ($this->hariIni >= $mulai) {
            return $mulai === $selesai ? 'Hari ini' : 'Sedang berlangsung';
        }

        $selisih = (int) (new DateTimeImmutable($this->hariIni))->diff(new DateTimeImmutable($mulai))->days;

        return $selisih === 1 ? 'Besok' : $selisih . ' hari lagi';
    }

    /**
     * Bagian tanggal `Y-m-d` dari isian, atau null bila tidak sah.
     */
    private static function hari(?string $waktu): ?string
    {
        $hari = substr(trim((string) $waktu), 0, 10);
        $t    = DateTimeImmutable::createFromFormat('!Y-m-d', $hari);

        return $t !== false && $t->format('Y-m-d') === $hari ? $hari : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function jadwal(): array
    {
        if ($this->jadwal === null) {
            try {
                $this->jadwal = model(JadwalModel::class)->daftar();
            } catch (Throwable) {
                $this->jadwal = [];
            }
        }

        return $this->jadwal;
    }
}
