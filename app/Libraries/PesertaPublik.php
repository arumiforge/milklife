<?php

namespace App\Libraries;

use App\Libraries\HariLomba\DaftarPeserta;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Pendaftaran\Regu;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

/**
 * Data halaman Peserta publik (`/peserta`, F9-12, K140 butir 10).
 *
 * Hanya atlet dari pendaftaran **Lunas**. Isi tiap baris dibatasi ke daftar
 * kunci tetap: nama, sekolah, nomor atlet (BIB), kelompok umur, putra/putri,
 * dan nomor lombanya. Tanpa avatar sejak K244. NISN, tanggal lahir, foto, dan
 * data ofisial **tidak pernah** dibaca dari basis data di sini, jadi tidak
 * mungkin ikut keluar di HTML.
 *
 * Nomor beregu ditulis dengan nama regunya hanya bila sekolah itu punya lebih
 * dari satu regu di nomor tersebut (K108); sekolah dihitung per NPSN, atau per
 * pendaftaran bila tanpa NPSN.
 *
 * Lencana nomor lomba bertautan (F15-33, K303 butir 7): tiap nomor membawa
 * `alamat` ke hasil nomornya bila sudah terbit, selain itu ke halaman babak
 * terakhir yang daftar heat-nya sudah dikunci (selama halaman daftar heat
 * menyala), atau `null`. Paginasi bernomor dari `halamanTombol()`.
 *
 * Alamat bersih (F15-41, K307 butir 4): saringan ditulis sebagai segmen jalur
 * (`peta()`, `jalur()`, `alamat()`, `dariSegmen()`), misalnya
 * `/peserta/ku-10/putri/2`; teks cari `?cari=` hanya bila diisi.
 *
 *     $peserta = new PesertaPublik();
 *     $saring  = PesertaPublik::saringan(['cari' => 'budi', 'jk' => 'L']);
 *     $hasil   = $peserta->cari($saring);
 *     // ['baris' => [['nama' => 'Budi', 'sekolah' => 'SD …', 'nomor_atlet' => '1001',
 *     //               'kelompok_umur' => 'KU 10', 'jenis_kelamin' => 'Putra',
 *     //               'nomor' => [['nama' => 'Lari 60 m putra', 'alamat' => 'https://…/hasil/3'],
 *     //                           ['nama' => "Kanga's Escape putra Regu B", 'alamat' => null]]]],
 *     //  'total' => 1480, 'halaman' => 1, 'jumlah_halaman' => 74, 'per_halaman' => 20]
 */
final class PesertaPublik
{
    /**
     * Banyak atlet per halaman.
     */
    public const PER_HALAMAN = 20;

    /**
     * Panjang kata pencarian paling banyak, dan banyak kata yang dipakai.
     */
    public const PANJANG_CARI = 60;

    public const KATA_CARI = 5;

    /**
     * Kunci yang boleh keluar per baris. Uji memastikan tidak ada kunci lain.
     */
    public const KUNCI_BARIS = ['nama', 'sekolah', 'nomor_atlet', 'kelompok_umur', 'jenis_kelamin', 'nomor'];

    public const JENIS_KELAMIN = ['L' => 'Putra', 'P' => 'Putri'];

    /**
     * Nomor halaman di kiri dan kanan halaman aktif pada paginasi bernomor.
     */
    public const SEKITAR_HALAMAN = 1;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Saringan bersih dari isian: `cari` (juga `q`, nama lama), `ku`, `nomor`,
     * `jk`, `halaman`. Nilai yang tidak sah dibuang (dianggap tidak disaring).
     * Kunci hasil `q` tetap untuk teks cari.
     *
     * @param array<string, mixed> $masukan
     *
     * @return array{q: string, ku: int|null, nomor: int|null, jk: string|null, halaman: int}
     */
    public static function saringan(array $masukan): array
    {
        $teks = $masukan['cari'] ?? $masukan['q'] ?? null;
        $q    = is_string($teks) ? trim((string) preg_replace('/\s+/u', ' ', $teks)) : '';
        $q    = mb_substr($q, 0, self::PANJANG_CARI);

        $angka = static function (mixed $nilai): ?int {
            if (! is_string($nilai) && ! is_int($nilai)) {
                return null;
            }

            $nilai = (string) $nilai;

            return preg_match('/^[1-9]\d{0,8}$/', $nilai) === 1 ? (int) $nilai : null;
        };

        $jk = $masukan['jk'] ?? null;

        return [
            'q'       => $q,
            'ku'      => $angka($masukan['ku'] ?? null),
            'nomor'   => $angka($masukan['nomor'] ?? null),
            'jk'      => is_string($jk) && isset(self::JENIS_KELAMIN[$jk]) ? $jk : null,
            'halaman' => $angka($masukan['halaman'] ?? null) ?? 1,
        ];
    }

    /**
     * Ada saringan selain halaman (pencarian, kelompok umur, nomor lomba, putra/putri).
     *
     * @param array{q: string, ku: int|null, nomor: int|null, jk: string|null, halaman: int} $saring
     */
    public static function disaring(array $saring): bool
    {
        return $saring['q'] !== '' || $saring['ku'] !== null || $saring['nomor'] !== null || $saring['jk'] !== null;
    }

    /**
     * Peta penggal alamat bersih (F15-41, K307 butir 4) dari `pilihan()`:
     * kelompok umur `ku-10`, nomor lomba `lari-60-m-putri` (unik di dalam
     * kelompok umurnya; penggal kembar diberi akhiran id).
     *
     * @param list<array{id: int, nama: string, nomor: list<array{id: int, nama: string, kategori: string}>}> $pilihan
     *
     * @return array{ku: array<int, string>, nomor: array<int, array{ku: int, penggal: string}>}
     */
    public static function peta(array $pilihan): array
    {
        $peta  = ['ku' => [], 'nomor' => []];
        $pakai = [];

        foreach ($pilihan as $ku) {
            $penggal = AlamatBersih::kelompokUmur($ku['nama']);
            $penggal = in_array($penggal, $pakai, true) ? $penggal . '-' . $ku['id'] : $penggal;
            $pakai[] = $penggal;

            $peta['ku'][$ku['id']] = $penggal;
            $nomorKu               = [];

            foreach ($ku['nomor'] as $n) {
                $nomor = AlamatBersih::penggal($n['nama']);
                $nomor = $nomor === '' || isset($nomorKu[$nomor]) || AlamatBersih::kodeJenisKelamin($nomor) !== null || ctype_digit($nomor)
                    ? trim($nomor . '-' . $n['id'], '-')
                    : $nomor;
                $nomorKu[$nomor] = true;

                $peta['nomor'][$n['id']] = ['ku' => $ku['id'], 'penggal' => $nomor];
            }
        }

        return $peta;
    }

    /**
     * Jalur bersih halaman Peserta untuk saringan ini di halaman tertentu:
     * `peserta[/<ku>[/<nomor>]][/<putra|putri>][/<halaman>]`. Nomor lomba
     * selalu bersama kelompok umurnya; yang kosong dan halaman 1 tidak ditulis;
     * saringan yang tidak ada di peta dibuang. Teks cari tidak masuk jalur.
     *
     *     PesertaPublik::jalur(['q' => '', 'ku' => 2, 'nomor' => null, 'jk' => 'P', 'halaman' => 1], $peta, 2);
     *     // 'peserta/ku-10/putri/2'
     *
     * @param array{q: string, ku: int|null, nomor: int|null, jk: string|null, halaman: int} $saring
     * @param array{ku: array<int, string>, nomor: array<int, array{ku: int, penggal: string}>} $peta
     */
    public static function jalur(array $saring, array $peta, int $halaman): string
    {
        $segmen = ['peserta'];
        $nomor  = $saring['nomor'] === null ? null : ($peta['nomor'][$saring['nomor']] ?? null);
        $ku     = $nomor === null ? $saring['ku'] : $nomor['ku'];

        if ($ku !== null && isset($peta['ku'][$ku])) {
            $segmen[] = $peta['ku'][$ku];

            if ($nomor !== null) {
                $segmen[] = $nomor['penggal'];
            }
        }

        $jk = AlamatBersih::jenisKelamin($saring['jk']);

        if ($jk !== null) {
            $segmen[] = $jk;
        }

        if ($halaman > 1) {
            $segmen[] = (string) $halaman;
        }

        return implode('/', $segmen);
    }

    /**
     * Alamat lengkap halaman Peserta: jalur bersih ditambah `?cari=` hanya
     * bila teks cari diisi. Dipakai paginasi, pengalihan alamat lama, dan
     * skrip (yang menyusun alamat yang sama di peramban).
     *
     *     PesertaPublik::alamat(['q' => 'budi', 'ku' => null, 'nomor' => null, 'jk' => 'L', 'halaman' => 1], $peta, 2);
     *     // 'https://…/peserta/putra/2?cari=budi'
     *
     * @param array{q: string, ku: int|null, nomor: int|null, jk: string|null, halaman: int} $saring
     * @param array{ku: array<int, string>, nomor: array<int, array{ku: int, penggal: string}>} $peta
     */
    public static function alamat(array $saring, array $peta, int $halaman): string
    {
        return site_url(self::jalur($saring, $peta, $halaman)) . ($saring['q'] === '' ? '' : '?' . http_build_query(['cari' => $saring['q']]));
    }

    /**
     * Saringan dari segmen jalur sesudah `peserta/` (huruf kecil), dengan
     * kunci seperti isian `saringan()`; `null` bila ada segmen yang tidak
     * dikenal atau urutannya salah (404).
     *
     *     PesertaPublik::dariSegmen(['ku-10', 'putri', '2'], $peta); // ['ku' => '2', 'jk' => 'P', 'halaman' => '2']
     *
     * @param list<string> $segmen
     * @param array{ku: array<int, string>, nomor: array<int, array{ku: int, penggal: string}>} $peta
     *
     * @return array<string, string>|null
     */
    public static function dariSegmen(array $segmen, array $peta): ?array
    {
        $hasil  = [];
        $segmen = array_values(array_filter($segmen, static fn (string $s): bool => $s !== ''));
        $i      = 0;

        if (isset($segmen[$i]) && ($ku = array_search($segmen[$i], $peta['ku'], true)) !== false) {
            $hasil['ku'] = (string) $ku;
            $i++;

            foreach ($peta['nomor'] as $id => $n) {
                if (isset($segmen[$i]) && $n['ku'] === $ku && $n['penggal'] === $segmen[$i]) {
                    $hasil['nomor'] = (string) $id;
                    $i++;
                    break;
                }
            }
        }

        if (isset($segmen[$i]) && ($jk = AlamatBersih::kodeJenisKelamin($segmen[$i])) !== null) {
            $hasil['jk'] = $jk;
            $i++;
        }

        if (isset($segmen[$i]) && preg_match('/^[1-9]\d{0,8}$/', $segmen[$i]) === 1) {
            $hasil['halaman'] = $segmen[$i];
            $i++;
        }

        return $i === count($segmen) ? $hasil : null;
    }

    /**
     * Tombol paginasi bernomor (K303 butir 7): halaman pertama, terakhir, dan
     * sekitar halaman aktif; `null` = elipsis. Celah satu halaman ditulis
     * angkanya, bukan elipsis.
     *
     *     PesertaPublik::halamanTombol(1, 83);  // [1, 2, null, 83]
     *     PesertaPublik::halamanTombol(5, 83);  // [1, null, 4, 5, 6, null, 83]
     *     PesertaPublik::halamanTombol(3, 5);   // [1, 2, 3, 4, 5]
     *
     * @return list<int|null>
     */
    public static function halamanTombol(int $halaman, int $jumlah): array
    {
        $jumlah  = max(1, $jumlah);
        $halaman = min(max(1, $halaman), $jumlah);
        $pilih   = [1, $jumlah];

        for ($i = $halaman - self::SEKITAR_HALAMAN; $i <= $halaman + self::SEKITAR_HALAMAN; $i++) {
            $pilih[] = $i;
        }

        $pilih = array_values(array_unique(array_filter($pilih, static fn (int $i): bool => $i >= 1 && $i <= $jumlah)));
        sort($pilih);

        $hasil = [];
        $lalu  = 0;

        foreach ($pilih as $i) {
            if ($i - $lalu === 2) {
                $hasil[] = $i - 1;
            } elseif ($i - $lalu > 2) {
                $hasil[] = null;
            }

            $hasil[] = $i;
            $lalu    = $i;
        }

        return $hasil;
    }

    /**
     * Kalimat jumlah hasil di atas daftar (dibacakan pembaca layar lewat `aria-live`).
     *
     * @param array{baris: list<array<string, mixed>>, total: int, halaman: int, per_halaman: int}|null $hasil null bila pembatas laju menolak
     */
    public static function keterangan(?array $hasil, bool $disaring): string
    {
        if ($hasil === null) {
            return '';
        }

        if ($hasil['total'] === 0) {
            return $disaring ? 'Tidak ada atlet yang cocok.' : 'Belum ada atlet.';
        }

        $awal  = ($hasil['halaman'] - 1) * $hasil['per_halaman'] + 1;
        $akhir = $awal + count($hasil['baris']) - 1;

        return 'Menampilkan ' . number_format($awal, 0, ',', '.') . '–' . number_format($akhir, 0, ',', '.')
            . ' dari ' . number_format($hasil['total'], 0, ',', '.') . ' atlet';
    }

    /**
     * Satu halaman atlet yang cocok dengan saringan, urut nomor atlet.
     *
     * @param array{q: string, ku: int|null, nomor: int|null, jk: string|null, halaman: int} $saring
     *
     * @return array{baris: list<array{nama: string, sekolah: string, nomor_atlet: string|null, kelompok_umur: string, jenis_kelamin: string, nomor: list<array{nama: string, alamat: string|null}>}>, total: int, halaman: int, jumlah_halaman: int, per_halaman: int}
     */
    public function cari(array $saring): array
    {
        $total         = $this->dasar($saring)->countAllResults();
        $jumlahHalaman = max(1, (int) ceil($total / self::PER_HALAMAN));
        $halaman       = min(max(1, $saring['halaman']), $jumlahHalaman);

        $atlet = $total === 0 ? [] : $this->dasar($saring)
            ->select('a.id, a.nama, a.nomor_dada, a.jenis_kelamin, p.id AS pendaftaran_id, p.npsn, p.nama_sekolah, ku.nama AS kelompok_umur')
            ->orderBy('a.nomor_dada IS NULL', '', false)
            ->orderBy('a.nomor_dada')
            ->orderBy('a.nama')
            ->orderBy('a.id')
            ->limit(self::PER_HALAMAN, ($halaman - 1) * self::PER_HALAMAN)
            ->get()->getResultArray();

        $nomor = $this->nomorAtlet($atlet);
        $baris = [];

        foreach ($atlet as $a) {
            $baris[] = [
                'nama'          => (string) $a['nama'],
                'sekolah'       => (string) $a['nama_sekolah'],
                'nomor_atlet'   => $a['nomor_dada'] === null ? null : (string) $a['nomor_dada'],
                'kelompok_umur' => (string) $a['kelompok_umur'],
                'jenis_kelamin' => self::JENIS_KELAMIN[$a['jenis_kelamin']] ?? '',
                'nomor'         => $nomor[(int) $a['id']] ?? [],
            ];
        }

        return [
            'baris'          => $baris,
            'total'          => $total,
            'halaman'        => $halaman,
            'jumlah_halaman' => $jumlahHalaman,
            'per_halaman'    => self::PER_HALAMAN,
        ];
    }

    /**
     * Pilihan saringan: kelompok umur dan nomor lombanya yang punya peserta Lunas.
     * `kategori` (`putra`, `putri`, `mix`) memilih ilustrasi nomor (K243).
     *
     * @return list<array{id: int, nama: string, nomor: list<array{id: int, nama: string, kategori: string}>}>
     */
    public function pilihan(): array
    {
        $hasil = [];

        foreach ((new DaftarPeserta($this->db))->kelompokUmur() as $ku) {
            $nomor = array_values(array_map(
                static fn (array $n): array => ['id' => $n['id'], 'nama' => $n['nama'], 'kategori' => $n['kategori']],
                array_filter($ku['nomor'], static fn (array $n): bool => $n['peserta'] > 0),
            ));

            if ($nomor !== []) {
                $hasil[] = ['id' => $ku['id'], 'nama' => $ku['nama'], 'nomor' => $nomor];
            }
        }

        return $hasil;
    }

    /**
     * Pembangun kueri atlet Lunas dengan saringan, tanpa kolom pilihan.
     *
     * @param array{q: string, ku: int|null, nomor: int|null, jk: string|null, halaman: int} $saring
     */
    private function dasar(array $saring): BaseBuilder
    {
        $kueri = $this->db->table('atlet a')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->join('kelompok_umur ku', 'ku.id = a.kelompok_umur_id')
            ->where('p.status', 'lunas');

        if ($saring['ku'] !== null) {
            $kueri->where('a.kelompok_umur_id', $saring['ku']);
        }

        if ($saring['jk'] !== null) {
            $kueri->where('a.jenis_kelamin', $saring['jk']);
        }

        if ($saring['nomor'] !== null) {
            $kueri->whereIn('a.id', static fn (BaseBuilder $sub): BaseBuilder => $sub->select('atlet_id')->from('atlet_nomor')->where('nomor_lomba_id', $saring['nomor']));
        }

        $kata = array_slice(array_values(array_filter(explode(' ', $saring['q']), static fn (string $k): bool => $k !== '')), 0, self::KATA_CARI);

        foreach ($kata as $k) {
            $kueri->groupStart()
                ->like('a.nama', $k)
                ->orLike('p.nama_sekolah', $k)
                ->orLike('a.nomor_dada', $k, 'after')
                ->groupEnd();
        }

        return $kueri;
    }

    /**
     * Nama nomor lomba tiap atlet dan alamat tautannya (`alamatNomor()`),
     * urut seperti pengaturan nomor lomba.
     *
     * @param list<array<string, mixed>> $atlet
     *
     * @return array<int, list<array{nama: string, alamat: string|null}>> id atlet => nomor
     */
    private function nomorAtlet(array $atlet): array
    {
        if ($atlet === []) {
            return [];
        }

        $sekolah = [];

        foreach ($atlet as $a) {
            $sekolah[(int) $a['id']] = self::kunciSekolah($a['npsn'], (int) $a['pendaftaran_id']);
        }

        $baris = $this->db->table('atlet_nomor an')
            ->select('an.atlet_id, an.nomor_lomba_id, an.regu, nl.nama, nl.kategori, nl.jenis, nl.hasil_terbit_pada, nl.tidak_dilombakan')
            ->join('nomor_lomba nl', 'nl.id = an.nomor_lomba_id')
            ->join('kelompok_umur ku', 'ku.id = nl.kelompok_umur_id')
            ->whereIn('an.atlet_id', array_keys($sekolah))
            ->orderBy('ku.urutan')->orderBy('nl.urutan')->orderBy('nl.id')
            ->get()->getResultArray();

        $beregu = array_values(array_unique(array_map(
            static fn (array $b): int => (int) $b['nomor_lomba_id'],
            array_filter($baris, static fn (array $b): bool => $b['jenis'] === 'beregu'),
        )));
        $banyakRegu = $this->banyakRegu($beregu);
        $alamat     = $this->alamatNomor($baris);
        $hasil      = [];

        foreach ($baris as $b) {
            $nama = NomorLombaModel::namaLengkap($b);

            if ($b['jenis'] === 'beregu') {
                $regu    = Regu::sah($b['regu']) ? (string) $b['regu'] : 'A';
                $tunggal = ($banyakRegu[(int) $b['nomor_lomba_id'] . '|' . $sekolah[(int) $b['atlet_id']]] ?? 1) <= 1;
                $nama    = Regu::nama($nama, $regu, $tunggal);
            }

            $hasil[(int) $b['atlet_id']][] = ['nama' => $nama, 'alamat' => $alamat[(int) $b['nomor_lomba_id']] ?? null];
        }

        return $hasil;
    }

    /**
     * Alamat tautan lencana nomor lomba (F15-33, K303 butir 7): hasil nomor
     * bila sudah terbit; selain itu halaman babak terakhir (urutan babak)
     * yang daftar heat-nya sudah dikunci, selama sakelar halaman daftar heat
     * menyala dan nomornya dilombakan. Nomor tanpa keduanya tidak bertautan.
     *
     * @param list<array<string, mixed>> $baris baris `atlet_nomor` dengan kolom nomor lomba
     *
     * @return array<int, string> id nomor lomba => alamat
     */
    private function alamatNomor(array $baris): array
    {
        $alamat = [];
        $cari   = [];

        foreach ($baris as $b) {
            $id = (int) $b['nomor_lomba_id'];

            if ($b['hasil_terbit_pada'] !== null) {
                $alamat[$id] = site_url('hasil/' . $id);
            } elseif (! (bool) $b['tidak_dilombakan']) {
                $cari[$id] = $id;
            }
        }

        if ($cari === [] || ! SeriLintasan::tampil()) {
            return $alamat;
        }

        $babak = $this->db->table('babak')
            ->select('id, nomor_lomba_id')
            ->whereIn('nomor_lomba_id', array_values($cari))
            ->where('seri_dikunci_pada IS NOT NULL')
            ->orderBy('urutan')->orderBy('id')
            ->get()->getResultArray();

        foreach ($babak as $b) {
            // Urut naik: babak terakhir yang dikunci menimpa yang sebelumnya.
            $alamat[(int) $b['nomor_lomba_id']] = site_url('jadwal/' . (int) $b['id']);
        }

        return $alamat;
    }

    /**
     * Banyak regu berbeda tiap sekolah di nomor beregu, dari pendaftaran Lunas (K108).
     *
     * @param list<int> $nomorId
     *
     * @return array<string, int> "<nomor>|<kunci sekolah>" => banyak regu
     */
    private function banyakRegu(array $nomorId): array
    {
        if ($nomorId === []) {
            return [];
        }

        $baris = $this->db->table('atlet_nomor an')
            ->select('an.nomor_lomba_id, an.regu, p.id AS pendaftaran_id, p.npsn')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->where('p.status', 'lunas')
            ->whereIn('an.nomor_lomba_id', $nomorId)
            ->distinct()
            ->get()->getResultArray();

        $regu = [];

        foreach ($baris as $b) {
            $kunci = (int) $b['nomor_lomba_id'] . '|' . self::kunciSekolah($b['npsn'], (int) $b['pendaftaran_id']);

            $regu[$kunci][Regu::sah($b['regu']) ? (string) $b['regu'] : 'A'] = true;
        }

        return array_map('count', $regu);
    }

    private static function kunciSekolah(mixed $npsn, int $pendaftaranId): string
    {
        return is_string($npsn) && $npsn !== '' ? 'n' . $npsn : 'p' . $pendaftaranId;
    }
}
