<?php

namespace App\Libraries\Hasil;

use App\Libraries\Istilah;
use App\Libraries\Pendaftaran\Regu;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Rekap juara per UPP untuk panitia dan pembawa acara (F15-17, K276, K278).
 *
 * Untuk satu butir UPP (`ButirJadwal`, jenis `upp`), setiap nomor di daftar
 * UPP itu (urut daftar) → babak **Final** → peserta berperingkat 1–3 dari
 * isian juri, **walau hasilnya belum terbit** (panel saja). Peringkat diambil
 * apa adanya (K197): peringkat sama tampil semua, urut peringkat.
 *
 * - Nomor individu: Juara, BIB, Nama, Sekolah, Prestasi (dengan kode DNS,
 *   DNF, DQ, NM, r bila ada, K298); CR di kolom sendiri (`rekor`, F15-25, K297).
 * - Nomor `multi` (Trilomba) dan `poin`: prestasi = total poin.
 * - Nomor beregu: nama sekolah (+ regu bila sekolah itu punya lebih dari satu
 *   regu, `HasilLomba::namaRegu()`), lalu anggota regu: inti dulu, cadangan
 *   bertanda.
 * - Nomor tanpa Final, Final tanpa peserta, Final yang masih ada baris tanpa
 *   prestasi atau keterangan, atau Final tanpa juara 1: tanda
 *   `RekapUpp::BELUM_LENGKAP`.
 * - Juara umum (juara 1–3 sekolah per klasemen KU, `HasilLomba::klasemen()`
 *   dengan metode di Pengaturan > Hasil) dimuat bila teks UPP menyebut
 *   "juara umum", atau UPP itu UPP terakhir di hari terakhir.
 *
 * - Nomor komponen Trilomba (`nomor_lomba.gabung_ke`, F17-01) diganti nomor
 *   gabungannya (sekali per UPP, `dari_komponen` = nama komponennya), karena
 *   juara resmi diambil dari total poin gabungan (F17-07).
 * - Nomor tidak dilombakan tanpa juara, dengan alasannya (`dilombakan`,
 *   `keterangan`), bukan tanda belum lengkap.
 * - Juara diambil dari peringkat Final tersimpan; Final beberapa heat
 *   berperingkat gabungan semua heat yang dihitung sistem (K336).
 *
 * Tidak memuat NISN atau data pribadi lain selain nama, BIB, dan sekolah.
 *
 *     $rekap = new RekapUpp();
 *     $rekap->perHari();      // ['2026-12-09' => [butir UPP, …], …]
 *     $rekap->rekap(12);      // ['butir' => …, 'judul' => 'REKAP JUARA UPP — Rabu, 9 Desember 2026 pukul 11.30', 'nomor' => […], 'juara_umum' => […]|null]
 */
final class RekapUpp
{
    public const BELUM_LENGKAP = 'Hasil belum lengkap';

    /**
     * Peringkat paling besar yang masuk rekap.
     */
    public const JUARA_SAMPAI = 3;

    private BaseConnection $db;

    private ?HasilLomba $hasil = null;

    /**
     * @var list<array<string, mixed>>|null
     */
    private ?array $upp = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Semua butir UPP, urut tanggal lalu jam (`ButirJadwal::semua()`).
     *
     * @return list<array<string, mixed>>
     */
    public function semua(): array
    {
        return $this->upp ??= array_values(array_filter((new ButirJadwal($this->db))->semua(), static fn (array $b): bool => $b['jenis'] === 'upp'));
    }

    /**
     * Butir UPP per tanggal.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function perHari(): array
    {
        $hari = [];

        foreach ($this->semua() as $b) {
            $hari[$b['tanggal']][] = $b;
        }

        return $hari;
    }

    /**
     * Satu butir UPP, atau `null`.
     *
     * @return array<string, mixed>|null
     */
    public function satu(int $id): ?array
    {
        foreach ($this->semua() as $b) {
            if ($b['id'] === $id) {
                return $b;
            }
        }

        return null;
    }

    /**
     * Rekap satu UPP, atau `null` bila butir UPP itu tidak ada.
     *
     * @return array{butir: array<string, mixed>, judul: string, waktu: string, nomor: list<array<string, mixed>>, juara_umum: array{metode: string, klasemen: list<array<string, mixed>>}|null}|null
     */
    public function rekap(int $id): ?array
    {
        $butir = $this->satu($id);

        if ($butir === null) {
            return null;
        }

        $nomor = [];
        $dari  = [];

        // Nomor komponen Trilomba (F17-01, K330) diganti nomor gabungannya: juara
        // resmi dari total poin, komponen tidak memberi juara (F17-07).
        foreach ($this->gantiKomponen(array_map('intval', $butir['nomor'])) as $nomorId => $komponen) {
            $acara = $this->acara($nomorId, count($nomor) + 1);

            if ($acara !== null) {
                $nomor[] = $acara + ['dari_komponen' => $komponen];
            }
        }

        // Urut ulang nomor 1, 2, … setelah nomor yang hilang dilewati, dan
        // tandai nomor yang juga masuk UPP lain (satu nomor satu UPP).
        foreach ($nomor as $i => $n) {
            $nomor[$i]['urut']     = $i + 1;
            $nomor[$i]['upp_lain'] = self::uppLain((int) $n['nomor_id'], $id, $this->semua());
        }

        return [
            'butir'      => $butir,
            'judul'      => self::judul($butir),
            'waktu'      => self::waktu($butir),
            'nomor'      => $nomor,
            'juara_umum' => self::perluJuaraUmum($butir, $this->semua(), JadwalPertandingan::hariLomba()) ? $this->juaraUmum() : null,
        ];
    }

    /**
     * Label UPP lain yang juga memuat nomor ini (murni), mis.
     * ["UPP Jumat, 11 Desember 2026 pukul 10.30"]. Seharusnya kosong: simpan
     * butir UPP menolak nomor ganda, tetapi data lama bisa masih begitu.
     *
     * @param list<array<string, mixed>> $semua `semua()`
     *
     * @return list<string>
     */
    public static function uppLain(int $nomorId, int $uppId, array $semua): array
    {
        $lain = [];

        foreach ($semua as $u) {
            if ((int) $u['id'] !== $uppId && in_array($nomorId, array_map('intval', (array) $u['nomor']), true)) {
                $lain[] = ButirJadwal::labelUpp($u);
            }
        }

        return $lain;
    }

    /**
     * Rekap semua UPP satu hari, urut jam.
     *
     * @return list<array<string, mixed>>
     */
    public function rekapHari(string $tanggal): array
    {
        $hasil = [];

        foreach ($this->perHari()[$tanggal] ?? [] as $b) {
            $rekap = $this->rekap($b['id']);

            if ($rekap !== null) {
                $hasil[] = $rekap;
            }
        }

        return $hasil;
    }

    /**
     * "REKAP JUARA UPP — Rabu, 9 Desember 2026 pukul 11.30"; UPP dari
     * Istilah (`$jenis` web atau laporan, K321).
     *
     * @param array{tanggal: string, jam: string|null} $butir
     */
    public static function judul(array $butir, string $jenis = 'web'): string
    {
        return self::kepala($jenis) . ' — ' . self::waktu($butir);
    }

    /**
     * "REKAP JUARA UPP" dengan singkatan UPP dari Istilah (K321).
     */
    public static function kepala(string $jenis = 'web'): string
    {
        return 'REKAP JUARA ' . mb_strtoupper(Istilah::label('upp', $jenis));
    }

    /**
     * "Rabu, 9 Desember 2026 pukul 11.30" (tanpa jam: hanya hari).
     *
     * @param array{tanggal: string, jam: string|null} $butir
     */
    public static function waktu(array $butir): string
    {
        $hari = JadwalPertandingan::namaHari($butir['tanggal']);

        return $butir['jam'] === null || $butir['jam'] === '' ? $hari : $hari . ' pukul ' . SesiLomba::tulisJam($butir['jam']);
    }

    /**
     * Juara umum dimuat di UPP ini? Ya bila teksnya menyebut "juara umum",
     * atau UPP ini UPP terakhir (urut jam) di hari terakhir: hari lomba
     * terakhir dari Pengaturan > Acara, atau tanggal UPP paling akhir bila
     * hari lomba belum diatur. Murni.
     *
     * @param array{id: int, tanggal: string, teks?: string}       $butir
     * @param list<array{id: int, tanggal: string}>                $semua     semua UPP, urut tanggal dan jam
     * @param list<string>                                         $hariLomba 'Y-m-d' urut
     */
    public static function perluJuaraUmum(array $butir, array $semua, array $hariLomba = []): bool
    {
        if (preg_match('/juara\s+umum/iu', (string) ($butir['teks'] ?? '')) === 1) {
            return true;
        }

        if ($semua === []) {
            return false;
        }

        $terakhir = $semua[count($semua) - 1];
        $hariAkhir = $hariLomba === [] ? $terakhir['tanggal'] : $hariLomba[count($hariLomba) - 1];

        return $terakhir['id'] === $butir['id'] && $butir['tanggal'] === $hariAkhir;
    }

    /**
     * Hasil Final sudah lengkap? Ada peserta, setiap baris berisi prestasi atau
     * keterangan (DNS, DNF, DQ, …), dan ada juara 1. Murni.
     *
     * @param list<array{prestasi: int|null, keterangan: string|null, peringkat: int|null}> $hasil
     */
    public static function lengkap(array $hasil): bool
    {
        if ($hasil === []) {
            return false;
        }

        $juara1 = false;

        foreach ($hasil as $h) {
            if ($h['prestasi'] === null && ($h['keterangan'] ?? null) === null) {
                return false;
            }

            $juara1 = $juara1 || $h['peringkat'] === 1;
        }

        return $juara1;
    }

    /**
     * Teks prestasi untuk rekap: "12,34", "3,45", "2345 poin", lalu kode
     * keterangan bila ada, dalam satu sel (K298): "DNS", "DQ (TR16.8)",
     * "3,45 r". CR tidak ditempel di sini, tetapi di kolom sendiri
     * (F15-25, K297). Kode memakai label Istilah `$label` (F15-22). Murni.
     *
     * @param array{prestasi_teks: string, keterangan?: string|null, pasal?: string|null} $hasil
     */
    public static function prestasi(array $hasil, string $jenisHasil, string $label = 'web'): string
    {
        $teks = $hasil['prestasi_teks'];

        if ($teks !== '' && ($jenisHasil === JenisHasil::MULTI || $jenisHasil === JenisHasil::POIN)) {
            $teks .= ' poin';
        }

        $asli  = (string) ($hasil['keterangan'] ?? '');
        $kode  = Istilah::kode($asli, $label);
        $pasal = (string) ($hasil['pasal'] ?? '');

        if ($asli === 'DQ' && $pasal !== '') {
            $kode .= ' (' . $pasal . ')';
        }

        return trim($teks . ' ' . $kode);
    }

    /**
     * Judul nomor: "Lari 1000 m Putri · KU 12 (Kode 101)"; putra/putri dan
     * KU memakai label Istilah `$label` (F15-22).
     *
     * @param array{nama: string, kategori: string, kelompok_umur: string, kode: list<int>} $acara
     */
    public static function judulNomor(array $acara, string $label = 'web'): string
    {
        $kategori = Istilah::jenisKelamin(mb_strtolower($acara['kategori']), $acara['kategori'], $label);
        $judul    = trim($acara['nama'] . ' ' . $kategori) . ' · ' . Istilah::kelompokUmur($acara['kelompok_umur'], $label);

        return $acara['kode'] === [] ? $judul : $judul . ' (Kode ' . implode(', ', $acara['kode']) . ')';
    }

    /**
     * Satu nomor di rekap, atau `null` bila nomornya sudah tidak ada.
     *
     * @return array<string, mixed>|null
     */
    private function acara(int $nomorId, int $urut): ?array
    {
        $this->hasil ??= new HasilLomba($this->db);
        $nomor = $this->hasil->nomor($nomorId);

        if ($nomor === null) {
            return null;
        }

        $final = $this->db->table('babak')->select('id, nomor_acara')->where('nomor_lomba_id', $nomorId)->where('final', 1)->get()->getRowArray();
        $hasil = $final === null ? [] : $this->hasil->hasilBabak((int) $final['id'], $nomor);
        $beregu = $nomor['jenis'] === 'beregu';
        $kode   = [];

        if ($final !== null) {
            $kode = $final['nomor_acara'] !== null ? [(int) $final['nomor_acara']] : $this->kodeKomponen((int) $final['id']);
        }

        $juara   = [];
        $anggota = $beregu ? $this->anggota($nomorId) : [];

        // Nomor tidak dilombakan tanpa juara (F11-03); alasannya ditulis.
        $hasil = $nomor['dilombakan'] ? $hasil : [];

        foreach ($hasil as $h) {
            if ($h['peringkat'] === null || $h['peringkat'] < 1 || $h['peringkat'] > self::JUARA_SAMPAI) {
                continue;
            }

            // Prestasi dengan kode berlabel web (panel) dan laporan (PDF; F15-22).
            $juara[] = [
                'peringkat'        => $h['peringkat'],
                'bib'              => $beregu ? '' : (string) ($h['nomor_dada'] ?? ''),
                'nama'             => $h['nama'],
                'sekolah'          => $h['sekolah'],
                'prestasi'         => self::prestasi($h, (string) $nomor['jenis_hasil']),
                'prestasi_laporan' => self::prestasi($h, (string) $nomor['jenis_hasil'], 'laporan'),
                'rekor'            => ! empty($h['rekor']) && $h['prestasi_teks'] !== '',
                'anggota'          => $beregu ? ($anggota[$h['kunci']] ?? []) : [],
            ];
        }

        $acara = [
            'urut'          => $urut,
            'nomor_id'      => $nomorId,
            'nama'          => (string) $nomor['nama'],
            'kategori'      => NomorLombaModel::KATEGORI[$nomor['kategori']] ?? (string) $nomor['kategori'],
            'kelompok_umur' => (string) $nomor['kelompok_umur'],
            'kode'          => $kode,
            'beregu'        => $beregu,
            'jenis_hasil'   => (string) $nomor['jenis_hasil'],
            'final'         => $final !== null,
            'lengkap'       => ! $nomor['dilombakan'] || ($final !== null && self::lengkap($hasil)),
            'dilombakan'    => $nomor['dilombakan'],
            'keterangan'    => $nomor['keterangan'],
            'terbit'        => $nomor['terbit_pada'] !== null,
            'juara'         => $juara,
        ];
        $acara['judul']         = self::judulNomor($acara);
        $acara['judul_laporan'] = self::judulNomor($acara, 'laporan');

        return $acara;
    }

    /**
     * Daftar nomor UPP dengan nomor komponen diganti nomor gabungannya
     * (urut kemunculan pertama, tanpa ganda): id nomor => nama komponen yang
     * digantikan (kosong bila nomor itu sendiri).
     *
     * @param list<int> $nomor
     *
     * @return array<int, list<string>>
     */
    private function gantiKomponen(array $nomor): array
    {
        $induk = [];

        if ($nomor !== []) {
            foreach ($this->db->table('nomor_lomba')->select('id, nama, gabung_ke')->whereIn('id', $nomor)->get()->getResultArray() as $n) {
                if ($n['gabung_ke'] !== null) {
                    $induk[(int) $n['id']] = [(int) $n['gabung_ke'], (string) $n['nama']];
                }
            }
        }

        $hasil = [];

        foreach ($nomor as $id) {
            [$tujuan, $nama] = $induk[$id] ?? [$id, null];
            $hasil[$tujuan] ??= [];

            if ($nama !== null) {
                $hasil[$tujuan][] = $nama;
            }
        }

        return $hasil;
    }

    /**
     * Kode komponen Trilomba babak itu (babak multi-lomba tanpa kode sendiri).
     *
     * @return list<int>
     */
    private function kodeKomponen(int $babakId): array
    {
        return array_map('intval', array_column($this->db->table('butir_jadwal')
            ->select('nomor_acara')
            ->where('jenis', 'komponen')->where('babak_id', $babakId)->where('nomor_acara IS NOT NULL', null, false)
            ->orderBy('nomor_acara')
            ->get()->getResultArray(), 'nomor_acara'));
    }

    /**
     * Anggota tiap regu satu nomor: inti dulu, lalu cadangan; urut BIB lalu nama.
     *
     * @return array<string, list<array{nama: string, bib: string, cadangan: bool}>> kunci peserta `r:<pendaftaran>:<regu>` => anggota
     */
    private function anggota(int $nomorId): array
    {
        $anggota = [];

        foreach ($this->db->table('atlet_nomor an')
            ->select('a.pendaftaran_id, a.nama, a.nomor_dada, an.regu, an.peran')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->where('an.nomor_lomba_id', $nomorId)
            ->where('an.regu IS NOT NULL', null, false)
            ->orderBy('an.peran = ' . $this->db->escape(Regu::INTI) . ' DESC', '', false)
            ->orderBy('a.nomor_dada IS NULL', '', false)->orderBy('a.nomor_dada')->orderBy('a.nama')
            ->get()->getResultArray() as $a) {
            $anggota['r:' . $a['pendaftaran_id'] . ':' . $a['regu']][] = [
                'nama'     => (string) $a['nama'],
                'bib'      => (string) ($a['nomor_dada'] ?? ''),
                'cadangan' => $a['peran'] !== Regu::INTI,
            ];
        }

        return $anggota;
    }

    /**
     * Juara umum 1–3 per klasemen kelompok umur, termasuk hasil yang belum terbit.
     *
     * @return array{metode: string, klasemen: list<array{label: string, baris: list<array<string, mixed>>}>}
     */
    private function juaraUmum(): array
    {
        $this->hasil ??= new HasilLomba($this->db);
        $klasemen = [];

        foreach ($this->hasil->klasemen() as $k) {
            $baris = array_values(array_filter($k['baris'], static fn (array $b): bool => $b['juara_umum'] !== null));

            if ($baris !== []) {
                $klasemen[] = ['label' => (string) $k['label'], 'baris' => $baris];
            }
        }

        return ['metode' => MetodeKlasemen::metode(), 'klasemen' => $klasemen];
    }
}
