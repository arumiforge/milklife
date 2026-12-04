<?php

namespace App\Libraries\Panel;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\I18n\Time;
use Throwable;

/**
 * BIB khusus (K268): BIB bernama untuk permintaan khusus panitia, di luar
 * sistem pendaftaran.
 *
 * Berbeda dari pendaftaran susulan (K258), yang tetap masuk sistem tanpa
 * biaya: BIB khusus **hanya BIB**. Tidak ada pendaftaran atau atlet, jadi
 * tidak ikut biaya, rekap, dasbor, analitik, heat, daftar peserta, hasil,
 * klasemen, daftar ulang, atau halaman Peserta.
 *
 * - `buat()`: beberapa nama sekaligus, masing-masing dengan sekolah dan
 *   kelompok umur. Nomornya melanjutkan nomor terakhir KU itu (setelah
 *   atlet dan BIB cadangan) dengan kunci awalan yang sama seperti Lunas dan
 *   BIB cadangan (`StatusPembayaran::kunciMilik()`), lalu `nomor_terakhir`
 *   naik. Satu KU tidak cukup = tidak ada yang dibuat.
 * - `ubah()`: nama dan sekolah diperbaiki di tempat; KU yang berubah
 *   mendapat nomor baru di KU itu, dan nomor lama dilepas.
 * - `hapus()`: `nomor_terakhir` hanya turun bila nomor yang dihapus memang
 *   nomor teratas awalannya (`NomorDada::turunkan()`, aturan yang sama
 *   dengan melepas BIB cadangan), jadi nomor yang mungkin sudah dicetak
 *   tidak dipakai atlet lain.
 *
 * Semua tindakan dicatat di Riwayat admin (`RiwayatAdmin::BIB_KHUSUS`).
 *
 *     $bib = new BibKhusus();
 *     $bib->buat([['nama' => 'Nama Satu', 'sekolah' => 'SD Contoh', 'ku' => 2]]);
 *     // ['berhasil' => true, 'pesan' => '1 BIB khusus dibuat: 2046 Nama Satu (KU 10).', 'id' => [1], 'nomor' => ['2046'], 'galat' => []]
 *     $bib->ubah(1, ['nama' => 'Nama Satu', 'sekolah' => 'SD Contoh', 'ku' => 3]);
 *     $bib->hapus([1]);
 *     $bib->daftar();   // [['id' => 1, 'nomor_dada' => '3012', 'nama' => …, 'sekolah' => …, 'kelompok_umur' => 'KU 12', …]]
 */
final class BibKhusus
{
    /**
     * Paling banyak nama sekali buat.
     */
    public const BARIS_MAKS = 50;

    public const NAMA_MAKS = 100;

    public const SEKOLAH_MAKS = 150;

    private const BARU_DIUBAH = 'BIB khusus ini baru saja diubah di tab lain. Muat ulang halaman, lalu coba lagi.';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Isian satu baris dirapikan: spasi berlebih dibuang.
     *
     * @param array<string, mixed> $isian `nama`, `sekolah`, `ku`
     *
     * @return array{nama: string, sekolah: string, ku: int}
     */
    public static function rapikan(array $isian): array
    {
        $teks = static fn (mixed $n): string => trim((string) preg_replace('/\s+/u', ' ', is_scalar($n) ? (string) $n : ''));

        return [
            'nama'    => $teks($isian['nama'] ?? ''),
            'sekolah' => $teks($isian['sekolah'] ?? ''),
            'ku'      => is_numeric($isian['ku'] ?? null) ? (int) $isian['ku'] : 0,
        ];
    }

    /**
     * Buat BIB khusus untuk beberapa nama. Baris yang kosong semua dilewati
     * pemanggil; di sini setiap baris wajib nama dan kelompok umur.
     *
     * @param list<array<string, mixed>> $baris
     *
     * @return array{berhasil: bool, pesan: string, id: list<int>, nomor: list<string>, galat: array<int, array<string, string>>}
     *         `galat`: indeks baris => kolom => pesan
     */
    public function buat(array $baris): array
    {
        if ($baris === []) {
            return self::gagal('Isi paling sedikit satu nama.');
        }

        if (count($baris) > self::BARIS_MAKS) {
            return self::gagal('Paling banyak ' . self::BARIS_MAKS . ' nama sekali buat. Bagi menjadi beberapa kali.');
        }

        $namaKu = $this->namaSemuaKu();
        $rapi   = array_map(self::rapikan(...), $baris);
        $galat  = [];

        foreach ($rapi as $i => $r) {
            $g = $this->periksa($r, $namaKu);

            if ($g !== []) {
                $galat[$i] = $g;
            }
        }

        if ($galat !== []) {
            return self::gagal('Belum ada BIB khusus yang dibuat. Periksa isian yang ditandai.', $galat);
        }

        $perKu = [];

        foreach ($rapi as $i => $r) {
            $perKu[$r['ku']][] = $i;
        }

        $this->mulai();

        try {
            [$awalan, $milik] = (new StatusPembayaran($this->db))->kunciMilik(array_keys($perKu));
            $nomor            = [];
            $terakhir         = [];

            foreach ($perKu as $ku => $indeks) {
                $hasil = ($milik[$ku] ?? []) === [] ? null : NomorDada::bagikan($milik[$ku], count($indeks));

                if ($hasil === null) {
                    $this->db->transRollback();

                    return self::gagal($this->kalimatPenuh($namaKu[$ku], $awalan[$ku] ?? [], $milik[$ku] ?? [], count($indeks)));
                }

                foreach ($indeks as $ke => $i) {
                    $nomor[$i] = $hasil['nomor'][$ke];
                }

                $terakhir += $hasil['nomor_terakhir'];
            }

            ksort($nomor);
            $sekarang = self::sekarang();
            $oleh     = mb_substr(RiwayatAdmin::pelakuSesi()['nama'], 0, 100);
            $id       = [];
            $rincian  = [];

            foreach ($nomor as $i => $n) {
                $r = $rapi[$i];
                $this->pastikan($this->db->table('bib_khusus')->insert([
                    'kelompok_umur_id' => $r['ku'],
                    'nomor_dada'       => $n,
                    'nama'             => $r['nama'],
                    'sekolah'          => $r['sekolah'],
                    'dibuat_pada'      => $sekarang,
                    'dibuat_oleh'      => $oleh,
                ]));
                $id[]      = (int) $this->db->insertID();
                $rincian[] = self::kalimatBib($n, $r['nama'], $namaKu[$r['ku']]);
            }

            $this->naikkan($terakhir, $sekarang);

            $pesan = count($id) . ' BIB khusus dibuat: ' . implode('; ', $rincian) . '.';
            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::BIB_KHUSUS, $pesan);

            $this->selesai();

            return ['berhasil' => true, 'pesan' => $pesan, 'id' => $id, 'nomor' => array_values($nomor), 'galat' => []];
        } catch (Throwable $e) {
            $this->batal();

            throw $e;
        }
    }

    /**
     * Ubah nama, sekolah, atau kelompok umur satu BIB khusus.
     *
     * @param array<string, mixed> $isian `nama`, `sekolah`, `ku`
     *
     * @return array{berhasil: bool, pesan: string, id: list<int>, nomor: list<string>, galat: array<int, array<string, string>>}
     *         `galat[0]`: kolom => pesan
     */
    public function ubah(int $id, array $isian): array
    {
        $r      = self::rapikan($isian);
        $namaKu = $this->namaSemuaKu();
        $galat  = $this->periksa($r, $namaKu);

        if ($galat !== []) {
            return self::gagal('BIB khusus belum diubah. Periksa isian yang ditandai.', [0 => $galat]);
        }

        $kuLama = $this->baca('SELECT kelompok_umur_id FROM bib_khusus WHERE id = ?', [$id]);

        if ($kuLama === []) {
            return self::gagal('BIB khusus ini tidak ditemukan. Mungkin sudah dihapus.');
        }

        $kuLama = (int) $kuLama[0]['kelompok_umur_id'];

        $this->mulai();

        try {
            // Kunci awalan dulu, baru baris BIB khusus (urutan kunci sama dengan buat() dan Lunas).
            [$awalan, $milik] = $r['ku'] === $kuLama ? [[], []] : (new StatusPembayaran($this->db))->kunciMilik([$kuLama, $r['ku']]);
            $lama             = $this->kunciBaris([$id]);

            if ($lama === [] || (int) $lama[0]['kelompok_umur_id'] !== $kuLama) {
                $this->db->transRollback();

                return self::gagal($lama === [] ? 'BIB khusus ini tidak ditemukan. Mungkin sudah dihapus.' : self::BARU_DIUBAH);
            }

            $lama     = $lama[0];
            $sekarang = self::sekarang();
            $data     = ['nama' => $r['nama'], 'sekolah' => $r['sekolah'], 'diubah_pada' => $sekarang];
            $nomor    = (string) $lama['nomor_dada'];
            $catatan  = [];

            if ($r['nama'] !== (string) $lama['nama']) {
                $catatan[] = 'nama "' . $lama['nama'] . '" menjadi "' . $r['nama'] . '"';
            }

            if ($r['sekolah'] !== (string) $lama['sekolah']) {
                $catatan[] = 'sekolah "' . $lama['sekolah'] . '" menjadi "' . $r['sekolah'] . '"';
            }

            if ($r['ku'] !== $kuLama) {
                $hasil = ($milik[$r['ku']] ?? []) === [] ? null : NomorDada::bagikan($milik[$r['ku']], 1);

                if ($hasil === null) {
                    $this->db->transRollback();

                    return self::gagal($this->kalimatPenuh($namaKu[$r['ku']], $awalan[$r['ku']] ?? [], $milik[$r['ku']] ?? [], 1));
                }

                $nomor                    = $hasil['nomor'][0];
                $data['kelompok_umur_id'] = $r['ku'];
                $data['nomor_dada']       = $nomor;
                $this->pastikan($this->db->table('bib_khusus')->where('id', $id)->update($data));
                $this->naikkan($hasil['nomor_terakhir'], $sekarang);
                $turun     = $this->turunkan($awalan[$kuLama] ?? [], [(string) $lama['nomor_dada']], $sekarang);
                $catatan[] = 'kelompok umur ' . ($namaKu[$kuLama] ?? '?') . ' menjadi ' . $namaKu[$r['ku']] . ', BIB ' . $lama['nomor_dada'] . ' menjadi ' . $nomor
                    . ($turun === [] ? ' (nomor lama tidak dipakai lagi)' : ' (' . implode('; ', $turun) . ')');
            } else {
                $this->pastikan($this->db->table('bib_khusus')->where('id', $id)->update($data));
            }

            if ($catatan === []) {
                $this->db->transRollback();

                return ['berhasil' => true, 'pesan' => 'Tidak ada yang berubah pada BIB khusus ' . $nomor . '.', 'id' => [$id], 'nomor' => [$nomor], 'galat' => []];
            }

            $pesan = 'BIB khusus ' . $lama['nomor_dada'] . ' diubah: ' . implode('; ', $catatan) . '.';
            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::BIB_KHUSUS, $pesan);

            $this->selesai();

            return ['berhasil' => true, 'pesan' => $pesan, 'id' => [$id], 'nomor' => [$nomor], 'galat' => []];
        } catch (Throwable $e) {
            $this->batal();

            throw $e;
        }
    }

    /**
     * Hapus BIB khusus. Nomor teratas awalan yang ikut terhapus kembali
     * bisa dipakai; nomor di bawahnya tidak.
     *
     * @param list<int> $id
     *
     * @return array{berhasil: bool, pesan: string, id: list<int>, nomor: list<string>, galat: array<int, array<string, string>>}
     */
    public function hapus(array $id): array
    {
        $id = array_values(array_unique(array_filter(array_map('intval', $id), static fn (int $n): bool => $n > 0)));

        if ($id === []) {
            return self::gagal('Pilih BIB khusus yang akan dihapus.');
        }

        $tanda = implode(', ', array_fill(0, count($id), '?'));
        $ku    = array_map(intval(...), array_column($this->baca("SELECT DISTINCT kelompok_umur_id FROM bib_khusus WHERE id IN ({$tanda})", $id), 'kelompok_umur_id'));

        if ($ku === []) {
            return self::gagal('BIB khusus yang dipilih tidak ditemukan. Mungkin sudah dihapus.');
        }

        $this->mulai();

        try {
            // Kunci awalan dulu, baru baris BIB khusus (urutan kunci sama dengan buat() dan Lunas).
            [$awalan] = (new StatusPembayaran($this->db))->kunciMilik($ku);
            $baris    = $this->kunciBaris($id);

            foreach ($baris as $b) {
                if (! in_array((int) $b['kelompok_umur_id'], $ku, true)) {
                    $this->db->transRollback();

                    return self::gagal(self::BARU_DIUBAH);
                }
            }

            if ($baris === []) {
                $this->db->transRollback();

                return self::gagal('BIB khusus yang dipilih tidak ditemukan. Mungkin sudah dihapus.');
            }

            $nomor    = array_map(static fn (array $b): string => (string) $b['nomor_dada'], $baris);
            $sekarang = self::sekarang();

            $this->pastikan($this->db->table('bib_khusus')->whereIn('id', array_column($baris, 'id'))->delete());

            $turun = [];

            foreach ($ku as $k) {
                $turun = [...$turun, ...$this->turunkan($awalan[$k] ?? [], $nomor, $sekarang)];
            }

            $pesan = count($baris) . ' BIB khusus dihapus: '
                . implode('; ', array_map(static fn (array $b): string => $b['nomor_dada'] . ' ' . $b['nama'], $baris)) . '.'
                . ($turun === [] ? ' Nomornya tidak dipakai lagi.' : ' ' . ucfirst(implode('; ', $turun)) . '.');
            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::BIB_KHUSUS, $pesan);

            $this->selesai();

            return ['berhasil' => true, 'pesan' => $pesan, 'id' => array_map(static fn (array $b): int => (int) $b['id'], $baris), 'nomor' => $nomor, 'galat' => []];
        } catch (Throwable $e) {
            $this->batal();

            throw $e;
        }
    }

    /**
     * BIB khusus urut kelompok umur lalu nomor; `$id` membatasi ke BIB itu.
     *
     * @param list<int>|null $id
     *
     * @return list<array{id: int, nomor_dada: string, nama: string, sekolah: string, kelompok_umur_id: int, kelompok_umur: string, dibuat_pada: string, dibuat_oleh: string, diubah_pada: string}>
     */
    public function daftar(?array $id = null): array
    {
        $kueri = $this->db->table('bib_khusus bk')
            ->select('bk.id, bk.nomor_dada, bk.nama, bk.sekolah, bk.kelompok_umur_id, ku.nama AS kelompok_umur, bk.dibuat_pada, bk.dibuat_oleh, bk.diubah_pada')
            ->join('kelompok_umur ku', 'ku.id = bk.kelompok_umur_id')
            ->orderBy('ku.urutan')->orderBy('ku.id')->orderBy('bk.nomor_dada');

        if ($id !== null) {
            if ($id === []) {
                return [];
            }

            $kueri->whereIn('bk.id', $id);
        }

        return array_map(static fn (array $b): array => [
            'id'               => (int) $b['id'],
            'nomor_dada'       => (string) $b['nomor_dada'],
            'nama'             => (string) $b['nama'],
            'sekolah'          => (string) $b['sekolah'],
            'kelompok_umur_id' => (int) $b['kelompok_umur_id'],
            'kelompok_umur'    => (string) $b['kelompok_umur'],
            'dibuat_pada'      => (string) $b['dibuat_pada'],
            'dibuat_oleh'      => (string) $b['dibuat_oleh'],
            'diubah_pada'      => (string) ($b['diubah_pada'] ?? ''),
        ], $kueri->get()->getResultArray());
    }

    /**
     * Satu baris untuk ditulis di Riwayat, misalnya "2046 Nama Satu (KU 10)".
     */
    private static function kalimatBib(string $nomor, string $nama, string $ku): string
    {
        return $nomor . ' ' . $nama . ' (' . $ku . ')';
    }

    /**
     * @param array{nama: string, sekolah: string, ku: int} $r
     * @param array<int, string>                             $namaKu
     *
     * @return array<string, string> kolom => pesan
     */
    private function periksa(array $r, array $namaKu): array
    {
        $galat = [];

        if ($r['nama'] === '') {
            $galat['nama'] = 'Isi nama.';
        } elseif (mb_strlen($r['nama']) > self::NAMA_MAKS) {
            $galat['nama'] = 'Nama paling panjang ' . self::NAMA_MAKS . ' huruf.';
        }

        if (mb_strlen($r['sekolah']) > self::SEKOLAH_MAKS) {
            $galat['sekolah'] = 'Sekolah paling panjang ' . self::SEKOLAH_MAKS . ' huruf.';
        }

        if (! isset($namaKu[$r['ku']])) {
            $galat['ku'] = 'Pilih kelompok umur.';
        }

        return $galat;
    }

    /**
     * @param list<array<string, mixed>>                          $awalan
     * @param list<array{awalan: string, nomor_terakhir: int}> $milik
     */
    private function kalimatPenuh(string $namaKu, array $awalan, array $milik, int $jumlah): string
    {
        if ($awalan === []) {
            return 'Belum ada BIB khusus yang dibuat karena ' . $namaKu . ' belum punya awalan nomor atlet (BIB). Tambahkan awalan di Pengaturan > Kelompok umur, lalu coba lagi.';
        }

        $sisa = NomorDada::sisa($milik);

        return 'Belum ada BIB khusus yang dibuat karena awalan nomor atlet (BIB) ' . $namaKu
            . ' (' . implode(', ', array_column($awalan, 'awalan')) . ') '
            . ($sisa === 0 ? 'sudah penuh' : 'hanya cukup untuk ' . $sisa . ' nomor lagi, padahal perlu ' . $jumlah)
            . '. Tambahkan awalan baru di Pengaturan > Kelompok umur.';
    }

    /**
     * @param array<string, int> $terakhir awalan => nomor terakhir baru
     */
    private function naikkan(array $terakhir, string $sekarang): void
    {
        foreach ($terakhir as $kode => $urut) {
            $this->pastikan($this->db->table('awalan_nomor_dada')->where('awalan', (string) $kode)->update([
                'nomor_terakhir' => $urut,
                'diubah_pada'    => $sekarang,
            ]));
        }
    }

    /**
     * Turunkan `nomor_terakhir` awalan bila nomor teratasnya ikut dilepas.
     *
     * @param list<array<string, mixed>> $awalan baris awalan terkunci satu KU
     * @param list<string>               $nomor
     *
     * @return list<string> kalimat perubahan untuk Riwayat
     */
    private function turunkan(array $awalan, array $nomor, string $sekarang): array
    {
        $kalimat = [];

        if ($awalan === []) {
            return $kalimat;
        }

        $daftar = array_map(static fn (array $a): array => ['awalan' => (string) $a['awalan'], 'nomor_terakhir' => (int) $a['nomor_terakhir']], $awalan);

        foreach (NomorDada::turunkan($daftar, $nomor) as $kode => $akhir) {
            $this->pastikan($this->db->table('awalan_nomor_dada')->where('awalan', (string) $kode)->update([
                'nomor_terakhir' => $akhir,
                'diubah_pada'    => $sekarang,
            ]));
            $kalimat[] = BibCadangan::kalimatTurun((string) $kode, $akhir);
        }

        return $kalimat;
    }

    /**
     * @param list<int> $id
     *
     * @return list<array<string, mixed>>
     */
    private function kunciBaris(array $id): array
    {
        $tanda = implode(', ', array_fill(0, count($id), '?'));

        return $this->baca("SELECT id, kelompok_umur_id, nomor_dada, nama, sekolah FROM bib_khusus WHERE id IN ({$tanda}) ORDER BY nomor_dada FOR UPDATE", $id);
    }

    /**
     * @return array<int, string>
     */
    private function namaSemuaKu(): array
    {
        $hasil = [];

        foreach ($this->baca('SELECT id, nama FROM kelompok_umur ORDER BY urutan, id', []) as $ku) {
            $hasil[(int) $ku['id']] = (string) $ku['nama'];
        }

        return $hasil;
    }

    /**
     * @param array<int, array<string, string>> $galat
     *
     * @return array{berhasil: false, pesan: string, id: list<int>, nomor: list<string>, galat: array<int, array<string, string>>}
     */
    private static function gagal(string $pesan, array $galat = []): array
    {
        return ['berhasil' => false, 'pesan' => $pesan, 'id' => [], 'nomor' => [], 'galat' => $galat];
    }

    private function mulai(): void
    {
        if ($this->db->transDepth === 0) {
            $this->db->resetTransStatus();
        }

        if (! $this->db->transBegin()) {
            throw $this->galat('Transaksi BIB khusus tidak bisa dimulai');
        }
    }

    private function selesai(): void
    {
        if ($this->db->transStatus() === false) {
            throw $this->galat('Transaksi BIB khusus gagal');
        }

        $this->db->transCommit();
    }

    private function batal(): void
    {
        if ($this->db->transDepth > 0) {
            $this->db->transRollback();
        }
    }

    /**
     * @param list<int|string> $ikat
     *
     * @return list<array<string, mixed>>
     */
    private function baca(string $sql, array $ikat): array
    {
        $hasil = $this->db->query($sql, $ikat);

        if (! is_object($hasil)) {
            throw $this->galat('Data BIB khusus gagal dibaca');
        }

        return $hasil->getResultArray();
    }

    private function pastikan(mixed $hasil): void
    {
        if ($hasil === false) {
            throw $this->galat('Data BIB khusus gagal ditulis');
        }
    }

    private function galat(string $awal): DatabaseException
    {
        $galat = $this->db->error();

        return new DatabaseException($awal . ': ' . (string) ($galat['message'] ?? 'tanpa keterangan') . '.', (int) ($galat['code'] ?? 0));
    }

    private static function sekarang(): string
    {
        return Time::now(config('App')->appTimezone)->format('Y-m-d H:i:s');
    }
}
