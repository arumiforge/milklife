<?php

namespace App\Libraries\Panel;

use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Pengunjung;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\I18n\Time;
use Throwable;

/**
 * Angka tambahan dasbor admin (K102), di samping `Rekap::ringkasan()`.
 * Grafik pindah ke halaman Analitik (F13-13, `Analitik`); dasbor hanya
 * berisi kartu ringkasan.
 *
 *     $r = new RingkasanDasbor();
 *     $r->angka();      // kartu ringkasan tambahan, lihat bentuknya di bawah
 *     $r->persiapan();  // angka persiapan lomba
 *
 * Semua angka dibaca langsung dari tabel saat dasbor dibuka; tidak ada yang
 * disimpan terpisah. `$hariIni` (bawaan: hari ini WIB) bisa diganti di uji.
 */
final class RingkasanDasbor
{
    private BaseConnection $db;

    private string $hariIni;

    public function __construct(?BaseConnection $db = null, ?string $hariIni = null)
    {
        $this->db      = $db ?? db_connect();
        $this->hariIni = Pengunjung::tanggalSah($hariIni, Time::now(config('App')->appTimezone)->format('Y-m-d'));
    }

    /**
     * Angka kartu tambahan.
     *
     * @return array{
     *     pendaftaran_lunas: int, pendaftaran_menunggu: int, perlu_diperiksa: int, bukti_baru: int,
     *     atlet_putra: int, atlet_putri: int, nomor_dada: int, kabupaten: int,
     *     pendaftaran_hari_ini: int, atlet_hari_ini: int, rata_atlet: float,
     *     pengunjung_hari_ini: int, kunjungan_hari_ini: int
     * }
     */
    public function angka(): array
    {
        $p = $this->baca(
            "SELECT SUM(status = 'lunas') AS lunas, SUM(status = 'menunggu') AS menunggu, COUNT(DISTINCT NULLIF(kabupaten, '')) AS kabupaten,"
            . ' SUM(dibuat_pada >= ? AND dibuat_pada < ?) AS hari_ini, COUNT(*) AS semua FROM {pendaftaran}',
            [$this->hariIni . ' 00:00:00', Pengunjung::geser($this->hariIni, 1) . ' 00:00:00'],
        )[0];

        $a = $this->baca(
            "SELECT COUNT(*) AS semua, SUM(a.jenis_kelamin = 'L') AS putra, SUM(a.jenis_kelamin = 'P') AS putri,"
            . " SUM(a.nomor_dada IS NOT NULL AND a.nomor_dada <> '') AS nomor_dada,"
            . ' SUM(a.dibuat_pada >= ? AND a.dibuat_pada < ?) AS hari_ini FROM {atlet} a',
            [$this->hariIni . ' 00:00:00', Pengunjung::geser($this->hariIni, 1) . ' 00:00:00'],
        )[0];

        // "Menunggu, bukti sudah ada": Menunggu dan sudah punya bukti bayar (sudah
        // ditandai diperiksa atau belum), tinggal diperiksa lalu ditandai Lunas.
        // Pendaftaran "Semua atlet ditolak" (K117) tidak perlu diperiksa. Sama
        // dengan daftar `admin/pendaftaran?status=menunggu&bukti=ada` (F10-04).
        $periksa = $this->baca(
            "SELECT COUNT(*) AS n FROM {pendaftaran} p WHERE p.status = 'menunggu' AND " . BuktiDiperiksa::SQL_ADA_BUKTI
            . ' AND ' . BuktiDiperiksa::SQL_BUKAN_DITOLAK_SEMUA,
        )[0]['n'];

        // F8-02 "Bukti bayar baru belum diperiksa": pendaftaran berstatus apa pun
        // (juga Lunas) dengan bukti yang belum ditandai diperiksa, tanpa
        // pendaftaran "Semua atlet ditolak" (K117). Beda dengan angka di atas:
        // bukti Menunggu yang sudah ditandai "Sudah diperiksa" tidak dihitung,
        // bukti tambahan di pendaftaran Lunas dihitung (F10-04).
        $buktiBaru = $this->baca(
            'SELECT COUNT(*) AS n FROM {pendaftaran} p WHERE ' . BuktiDiperiksa::SQL_ADA_BUKTI_BARU . ' AND ' . BuktiDiperiksa::SQL_BUKAN_DITOLAK_SEMUA,
        )[0]['n'];

        $pengunjung = $this->pengunjungHariIni();

        return [
            'pendaftaran_lunas'    => (int) $p['lunas'],
            'pendaftaran_menunggu' => (int) $p['menunggu'],
            'perlu_diperiksa'      => (int) $periksa,
            'bukti_baru'           => (int) $buktiBaru,
            'atlet_putra'          => (int) $a['putra'],
            'atlet_putri'          => (int) $a['putri'],
            'nomor_dada'           => (int) $a['nomor_dada'],
            'kabupaten'            => (int) $p['kabupaten'],
            'pendaftaran_hari_ini' => (int) $p['hari_ini'],
            'atlet_hari_ini'       => (int) $a['hari_ini'],
            'rata_atlet'           => (int) $p['semua'] > 0 ? round((int) $a['semua'] / (int) $p['semua'], 1) : 0.0,
            'pengunjung_hari_ini'  => $pengunjung['unik'],
            'kunjungan_hari_ini'   => $pengunjung['kunjungan'],
        ];
    }

    /**
     * Angka persiapan lomba untuk dasbor setelah pendaftaran tutup (F12-07,
     * K203). "Lunas" mengikuti status pendaftaran (K60). Daftar ulang
     * (F12-01, K195): pendaftaran yang BIB-nya sudah diambil, serta atlet
     * Lunas yang sudah diverifikasi Ikut atau Tidak ikut (`atlet.ikut`), dan
     * yang belum diverifikasi (`ikut` kosong), jadi Ikut + Tidak ikut + Belum
     * diverifikasi = atlet Lunas (K398 butir 7).
     *
     * Babak dihitung sama dengan Jadwal pertandingan (K397): tanpa babak nomor
     * Tidak dilombakan dan tanpa babak nomor gabungan Trilomba, yang hasilnya
     * dari nomor komponen (`JadwalPertandingan::sqlNomorGabungan()`).
     *
     * @return array{
     *     sekolah_lunas: int, atlet_lunas: int, bib_lunas: int, ofisial: int, ofisial_lunas: int,
     *     entri: int, entri_lunas: int, nomor_aktif: int, nomor_berpeserta: int,
     *     babak: int, babak_dikunci: int, nomor_dilombakan: int, hasil_terbit: int, atlet_ditolak: int,
     *     daftar_ulang: int, atlet_ikut: int, atlet_tidak_ikut: int, atlet_belum: int
     * }
     */
    public function persiapan(): array
    {
        $sekolah = "COALESCE(NULLIF(p.npsn, ''), CONCAT('#', p.id))";

        $a = $this->baca(
            "SELECT COUNT(DISTINCT CASE WHEN p.status = 'lunas' THEN {$sekolah} END) AS sekolah_lunas,"
            . " SUM(p.status = 'lunas') AS atlet_lunas,"
            . " SUM(p.status = 'lunas' AND a.nomor_dada IS NOT NULL AND a.nomor_dada <> '') AS bib_lunas,"
            . " SUM(p.status = 'lunas' AND a.ikut = 1) AS ikut, SUM(p.status = 'lunas' AND a.ikut = 0) AS tidak_ikut,"
            . " SUM(p.status = 'lunas' AND a.ikut IS NULL) AS belum"
            . ' FROM {atlet} a JOIN {pendaftaran} p ON p.id = a.pendaftaran_id',
        )[0];

        $o = $this->baca("SELECT COUNT(*) AS semua, SUM(p.status = 'lunas') AS lunas FROM {penanggung_jawab} pj JOIN {pendaftaran} p ON p.id = pj.pendaftaran_id")[0];
        $e = $this->baca(
            "SELECT COUNT(*) AS semua, SUM(p.status = 'lunas') AS lunas FROM {atlet_nomor} an"
            . ' JOIN {atlet} a ON a.id = an.atlet_id JOIN {pendaftaran} p ON p.id = a.pendaftaran_id',
        )[0];
        $n = $this->baca(
            'SELECT SUM(nl.aktif = 1) AS aktif, SUM(nl.aktif = 1 AND EXISTS (SELECT 1 FROM {atlet_nomor} an WHERE an.nomor_lomba_id = nl.id)) AS berpeserta,'
            . ' SUM(nl.aktif = 1 AND nl.tidak_dilombakan = 0) AS dilombakan, SUM(nl.hasil_terbit_pada IS NOT NULL) AS terbit FROM {nomor_lomba} nl',
        )[0];
        $b = $this->baca(
            'SELECT COUNT(*) AS semua, SUM(b.seri_dikunci_pada IS NOT NULL) AS dikunci FROM {babak} b JOIN {nomor_lomba} nl ON nl.id = b.nomor_lomba_id'
            . ' WHERE nl.tidak_dilombakan = 0 AND NOT ' . JadwalPertandingan::sqlNomorGabungan($this->db, 'nl'),
        )[0];

        try {
            $ditolak = (int) $this->baca('SELECT COUNT(*) AS n FROM {atlet_ditolak}')[0]['n'];
        } catch (Throwable) {
            $ditolak = 0;
        }

        $daftarUlang = (int) $this->baca(
            "SELECT COUNT(DISTINCT du.pendaftaran_id) AS n FROM {daftar_ulang} du JOIN {pendaftaran} p ON p.id = du.pendaftaran_id"
            . " WHERE du.bib_diambil_pada IS NOT NULL AND p.status = 'lunas'",
        )[0]['n'];

        return [
            'sekolah_lunas'    => (int) $a['sekolah_lunas'],
            'atlet_lunas'      => (int) $a['atlet_lunas'],
            'bib_lunas'        => (int) $a['bib_lunas'],
            'ofisial'          => (int) $o['semua'],
            'ofisial_lunas'    => (int) $o['lunas'],
            'entri'            => (int) $e['semua'],
            'entri_lunas'      => (int) $e['lunas'],
            'nomor_aktif'      => (int) $n['aktif'],
            'nomor_berpeserta' => (int) $n['berpeserta'],
            'babak'            => (int) $b['semua'],
            'babak_dikunci'    => (int) $b['dikunci'],
            'nomor_dilombakan' => (int) $n['dilombakan'],
            'hasil_terbit'     => (int) $n['terbit'],
            'atlet_ditolak'    => $ditolak,
            'daftar_ulang'     => $daftarUlang,
            'atlet_ikut'       => (int) $a['ikut'],
            'atlet_tidak_ikut' => (int) $a['tidak_ikut'],
            'atlet_belum'      => (int) $a['belum'],
        ];
    }

    /**
     * @return array{kunjungan: int, unik: int}
     */
    private function pengunjungHariIni(): array
    {
        try {
            $hari = (new Pengunjung($this->db))->perHari($this->hariIni, $this->hariIni)[0];

            return ['kunjungan' => $hari['kunjungan'], 'unik' => $hari['unik']];
        } catch (Throwable) {
            return ['kunjungan' => 0, 'unik' => 0];
        }
    }

    /**
     * @param list<mixed> $ikat
     *
     * @return list<array<string, mixed>>
     */
    private function baca(string $sql, array $ikat = []): array
    {
        $sql = (string) preg_replace_callback('/\{(\w+)\}/', fn (array $m): string => $this->db->prefixTable($m[1]), $sql);

        return $this->db->query($sql, $ikat)->getResultArray();
    }
}
