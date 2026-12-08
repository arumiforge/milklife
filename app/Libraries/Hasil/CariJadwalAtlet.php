<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\AtletIkut;
use App\Libraries\Pendaftaran\Regu;
use CodeIgniter\Database\BaseConnection;
use DateTimeInterface;

/**
 * Cek Jadwal (F16-03, K319 butir 1): cari atlet menurut nama, BIB, atau
 * nama sekolah, lalu susun acara atlet itu urut hari, jam, dan kode.
 *
 * - Hanya pendaftaran Lunas dan atlet yang tidak berstatus Tidak ikut (sama
 *   dengan Buku Acara, F15-18, K195). Tidak pernah membaca NISN atau tanggal
 *   lahir, dan tidak memuat status pendaftaran (K225).
 * - Acara satu atlet: babak tempat atlet (atau regunya) punya baris hasil,
 *   ditambah babak pertama nomornya selama babak itu belum dikunci (atlet
 *   belum dibagi ke heat). Babak berikutnya (misalnya Final) baru tampil
 *   setelah atlet masuk babak itu. Nomor yang tidak dilombakan tidak ikut
 *   (`JadwalPertandingan::semua()`).
 * - Babak Trilomba yang punya komponen di jadwal tampil per komponen dengan
 *   jam dan kode masing-masing, seperti di halaman Jadwal (K221).
 * - Nomor beregu tampil lewat anggotanya, inti dan cadangan, dengan nama regu.
 * - Heat dan lintasan hanya bila daftar heat babak itu sudah dikunci; selain
 *   itu `tempat` kosong dan halaman menulis "Heat belum dibagi". Jam heat dari
 *   Excel panitia (`jam_seri`) dipakai bila ada.
 *
 *     $cari  = new CariJadwalAtlet();
 *     CariJadwalAtlet::rapikan('  budi   santoso ');   // 'budi santoso'
 *     CariJadwalAtlet::cukup('bu');                     // false; '7' => true (BIB)
 *     $hasil = $cari->cari('budi', new DateTimeImmutable(), true);
 *     // ['atlet' => [...], 'lebih' => false]
 */
final class CariJadwalAtlet
{
    /**
     * Panjang teks cari paling banyak.
     */
    public const PANJANG_CARI = 60;

    /**
     * Huruf paling sedikit untuk cari nama atlet atau nama sekolah. BIB
     * (hanya angka) boleh berapa digit pun.
     */
    public const MINIMAL_HURUF = 3;

    /**
     * Kata cari paling banyak yang dipakai.
     */
    public const KATA_CARI = 5;

    /**
     * Atlet paling banyak dalam satu hasil; lebih dari itu pengguna diminta
     * mempersempit pencarian.
     */
    public const BATAS_ATLET = 30;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Teks cari yang rapi: spasi berlebih dipangkas, paling panjang
     * `PANJANG_CARI` huruf; selain teks menjadi kosong.
     */
    public static function rapikan(mixed $teks): string
    {
        if (! is_string($teks)) {
            return '';
        }

        return trim(mb_substr(trim((string) preg_replace('/\s+/u', ' ', $teks)), 0, self::PANJANG_CARI));
    }

    /**
     * Teks cari berupa BIB (hanya angka)?
     */
    public static function bib(string $teks): bool
    {
        return $teks !== '' && ctype_digit($teks);
    }

    /**
     * Teks cari cukup untuk dicari: BIB berapa digit pun, atau paling sedikit
     * `MINIMAL_HURUF` huruf.
     */
    public static function cukup(string $teks): bool
    {
        return self::bib($teks) || mb_strlen($teks) >= self::MINIMAL_HURUF;
    }

    /**
     * Atlet yang cocok beserta acaranya. `lebih` benar bila atlet yang cocok
     * lebih dari `BATAS_ATLET` (hanya `BATAS_ATLET` pertama yang dikembalikan).
     *
     * @param bool $tautanHeat sakelar halaman daftar heat (`SeriLintasan::tampil()`)
     *
     * @return array{atlet: list<array{id: int, nama: string, bib: string|null, sekolah: string, kelompok_umur: string, jenis_kelamin: string, acara: list<array<string, mixed>>}>, lebih: bool}
     */
    public function cari(string $teks, DateTimeInterface $kini, bool $tautanHeat): array
    {
        $teks = self::rapikan($teks);

        if (! self::cukup($teks)) {
            return ['atlet' => [], 'lebih' => false];
        }

        $baris = $this->atlet($teks);
        $lebih = count($baris) > self::BATAS_ATLET;
        $baris = array_slice($baris, 0, self::BATAS_ATLET);
        $acara = $this->acara($baris, $kini, $tautanHeat);
        $hasil = [];

        foreach ($baris as $a) {
            $id      = (int) $a['id'];
            $hasil[] = [
                'id'            => $id,
                'nama'          => (string) $a['nama'],
                'bib'           => $a['nomor_dada'] === null || $a['nomor_dada'] === '' ? null : (string) $a['nomor_dada'],
                'sekolah'       => (string) $a['nama_sekolah'],
                'kelompok_umur' => (string) $a['kelompok_umur'],
                'jenis_kelamin' => (string) $a['jenis_kelamin'],
                'acara'         => $acara[$id] ?? [],
            ];
        }

        return ['atlet' => $hasil, 'lebih' => $lebih];
    }

    /**
     * Atlet Lunas yang bukan Tidak ikut dan cocok dengan teks cari, paling
     * banyak `BATAS_ATLET` + 1 baris (untuk tahu ada yang lebih).
     *
     * @return list<array<string, mixed>>
     */
    private function atlet(string $teks): array
    {
        $kueri = $this->db->table('atlet a')
            ->select('a.id, a.nama, a.nomor_dada, a.jenis_kelamin, p.nama_sekolah, ku.nama AS kelompok_umur')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->join('kelompok_umur ku', 'ku.id = a.kelompok_umur_id')
            ->where('p.status', 'lunas');
        AtletIkut::saring($kueri, 'a');

        if (self::bib($teks)) {
            $kueri->where('a.nomor_dada', $teks);
        } else {
            $kata = array_slice(array_values(array_filter(explode(' ', $teks), static fn (string $k): bool => $k !== '')), 0, self::KATA_CARI);

            foreach ($kata as $k) {
                $kueri->groupStart()->like('a.nama', $k)->orLike('p.nama_sekolah', $k)->groupEnd();
            }
        }

        return $kueri->orderBy('p.nama_sekolah')->orderBy('a.nama')->orderBy('a.id')
            ->limit(self::BATAS_ATLET + 1)
            ->get()->getResultArray();
    }

    /**
     * Acara tiap atlet, urut hari (belum dijadwalkan di akhir), jam, lalu kode.
     *
     * @param list<array<string, mixed>> $atlet
     *
     * @return array<int, list<array<string, mixed>>> id atlet => acara
     */
    private function acara(array $atlet, DateTimeInterface $kini, bool $tautanHeat): array
    {
        if ($atlet === []) {
            return [];
        }

        $idAtlet = array_map(static fn (array $a): int => (int) $a['id'], $atlet);

        // Nomor tiap atlet: individu dengan kunci `a:<id>`, beregu `r:<pendaftaran>:<regu>` (kunci `HasilLomba::calon()`).
        $ikut = [];

        foreach ($this->db->table('atlet_nomor an')
            ->select('an.atlet_id, an.nomor_lomba_id, an.regu, an.peran, a.pendaftaran_id, nl.jenis')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->join('nomor_lomba nl', 'nl.id = an.nomor_lomba_id')
            ->whereIn('an.atlet_id', $idAtlet)
            ->get()->getResultArray() as $r) {
            $beregu = $r['jenis'] === 'beregu';
            $regu   = $beregu ? (Regu::sah($r['regu']) ? (string) $r['regu'] : 'A') : null;
            $ikut[] = [
                'atlet'    => (int) $r['atlet_id'],
                'nomor'    => (int) $r['nomor_lomba_id'],
                'kunci'    => $beregu ? 'r:' . $r['pendaftaran_id'] . ':' . $regu : 'a:' . $r['atlet_id'],
                'regu'     => $regu === null ? null : ['nama' => $regu, 'cadangan' => $r['peran'] !== Regu::INTI],
            ];
        }

        if ($ikut === []) {
            return [];
        }

        $idNomor = array_values(array_unique(array_column($ikut, 'nomor')));

        // Babak terjadwal (nomor yang dilombakan) dan babak pertama tiap nomor (urut final, urutan, id).
        $babak = [];

        foreach ((new JadwalPertandingan($this->db))->semua() as $b) {
            if (in_array($b['nomor_id'], $idNomor, true)) {
                $babak[$b['id']] = $b;
            }
        }

        if ($babak === []) {
            return [];
        }

        $pertama = [];

        foreach ($this->db->table('babak')->select('id, nomor_lomba_id')->whereIn('nomor_lomba_id', $idNomor)
            ->orderBy('nomor_lomba_id')->orderBy('final')->orderBy('urutan')->orderBy('id')
            ->get()->getResultArray() as $b) {
            $pertama[(int) $b['nomor_lomba_id']] ??= (int) $b['id'];
        }

        // Baris hasil (heat dan lintasan) untuk kunci para atlet ini.
        $tempat = [];
        $kunci  = array_flip(array_column($ikut, 'kunci'));
        $idDaftar = array_values(array_unique(array_map(static fn (string $k): int => (int) explode(':', $k)[1], array_filter(array_keys($kunci), static fn (string $k): bool => str_starts_with($k, 'r:')))));

        $kueri = $this->db->table('hasil')->select('babak_id, atlet_id, pendaftaran_id, regu, seri, lintasan')
            ->whereIn('babak_id', array_keys($babak))
            ->groupStart()->whereIn('atlet_id', $idAtlet);

        if ($idDaftar !== []) {
            $kueri->orWhereIn('pendaftaran_id', $idDaftar);
        }

        foreach ($kueri->groupEnd()->get()->getResultArray() as $h) {
            $k = $h['atlet_id'] !== null ? 'a:' . $h['atlet_id'] : 'r:' . $h['pendaftaran_id'] . ':' . $h['regu'];

            if (isset($kunci[$k])) {
                $tempat[$k][(int) $h['babak_id']] = [
                    'seri'     => $h['seri'] === null ? null : (int) $h['seri'],
                    'lintasan' => $h['lintasan'] === null ? null : (int) $h['lintasan'],
                ];
            }
        }

        $baris  = $this->barisBabak($babak);
        $aturan = $this->aturanNomor($idNomor);
        $hasil  = [];

        foreach ($ikut as $i) {
            foreach ($babak as $id => $b) {
                if ($b['nomor_id'] !== $i['nomor']) {
                    continue;
                }

                $di = $tempat[$i['kunci']][$id] ?? null;

                // Babak tanpa baris hasil atlet hanya tampil bila babak pertama yang belum dikunci.
                if ($di === null && ($pertama[$i['nomor']] ?? null) !== $id) {
                    continue;
                }

                if ($di === null && $b['seri_dikunci']) {
                    continue;
                }

                foreach ($baris[$id] as $r) {
                    $hasil[$i['atlet']][] = $this->satuAcara($r, $b, $di, $i['regu'], $aturan[$i['nomor']] ?? [], $kini, $tautanHeat);
                }
            }
        }

        foreach ($hasil as &$daftar) {
            usort($daftar, static fn (array $a, array $c): int => [$a['tanggal'] === null, $a['tanggal'] ?? '', $a['jam'] ?? '99:99', $a['kode'] ?? 99999, $a['kunci']]
                <=> [$c['tanggal'] === null, $c['tanggal'] ?? '', $c['jam'] ?? '99:99', $c['kode'] ?? 99999, $c['kunci']]);
        }
        unset($daftar);

        return $hasil;
    }

    /**
     * Baris jadwal tiap babak: babaknya sendiri, atau komponen Trilomba yang
     * terjadwal (K221), seperti `JadwalPertandingan::barisHari()`.
     *
     * @param array<int, array<string, mixed>> $babak `JadwalPertandingan::semua()` per id
     *
     * @return array<int, list<array{kunci: string, tanggal: string|null, jam: string|null, kode: int|null, komponen: string|null}>>
     */
    private function barisBabak(array $babak): array
    {
        $baris = [];

        foreach ((new ButirJadwal($this->db))->semua() as $u) {
            if ($u['jenis'] === 'komponen' && $u['babak_id'] !== null && isset($babak[$u['babak_id']])) {
                $baris[$u['babak_id']][] = ['kunci' => 'butir-' . $u['id'], 'tanggal' => $u['tanggal'], 'jam' => $u['jam'], 'kode' => $u['nomor_acara'], 'komponen' => (string) $u['komponen']];
            }
        }

        foreach ($babak as $id => $b) {
            $baris[$id] ??= [['kunci' => 'babak-' . $id, 'tanggal' => $b['tanggal'], 'jam' => $b['jam'], 'kode' => $b['nomor_acara'], 'komponen' => null]];
        }

        return $baris;
    }

    /**
     * Cara start, jenis hasil, dan komponen lapangan Trilomba tiap nomor.
     *
     * @param list<int> $idNomor
     *
     * @return array<int, array{cara_start: string|null, jenis_hasil: string, lapangan: list<string>}>
     */
    private function aturanNomor(array $idNomor): array
    {
        $hasilLomba = new HasilLomba($this->db);
        $aturan     = [];

        foreach ($this->db->table('nomor_lomba')->select('id, cara_start, jenis_hasil')->whereIn('id', $idNomor)->get()->getResultArray() as $n) {
            $id        = (int) $n['id'];
            $cara      = CaraStart::dari($n['cara_start']);
            $jenis     = (string) $n['jenis_hasil'];
            $lapangan  = [];

            if ($jenis === JenisHasil::MULTI && $cara === CaraStart::LINTASAN) {
                $lapangan = SeriLintasan::komponenLapangan(['aturan' => ['cara_start' => $cara], 'nomor' => $hasilLomba->nomor($id) ?? []]);
            }

            $aturan[$id] = ['cara_start' => $cara, 'jenis_hasil' => $jenis, 'lapangan' => $lapangan];
        }

        return $aturan;
    }

    /**
     * Satu acara atlet.
     *
     * @param array{kunci: string, tanggal: string|null, jam: string|null, kode: int|null, komponen: string|null} $r
     * @param array<string, mixed>                                                                                 $b      `JadwalPertandingan::semua()`
     * @param array{seri: int|null, lintasan: int|null}|null                                                       $di     baris hasil atlet di babak ini
     * @param array{nama: string, cadangan: bool}|null                                                             $regu
     * @param array{cara_start?: string|null, jenis_hasil?: string, lapangan?: list<string>}                      $aturan
     *
     * @return array<string, mixed>
     */
    private function satuAcara(array $r, array $b, ?array $di, ?array $regu, array $aturan, DateTimeInterface $kini, bool $tautanHeat): array
    {
        $dikunci  = (bool) $b['seri_dikunci'];
        $seri     = $dikunci ? ($di['seri'] ?? null) : null;
        $lapangan = $r['komponen'] !== null && in_array($r['komponen'], $aturan['lapangan'] ?? [], true);
        $jam      = $r['jam'];

        // Jam heat dari Excel panitia (F12-11) bila heat atlet sudah pasti.
        if ($r['komponen'] === null && $seri !== null && isset($b['jam_seri'][$seri])) {
            $jam = $b['jam_seri'][$seri];
        }

        $tempat = null;

        if ($seri !== null && ! $lapangan) {
            $kolom  = CaraStart::kolom($aturan['cara_start'] ?? null, (int) ($b['jumlah_seri'] ?? 0), (string) ($aturan['jenis_hasil'] ?? JenisHasil::WAKTU));
            $tempat = implode(' · ', array_filter([
                $kolom['seri'] === null ? '' : CaraStart::label($kolom['seri']) . ' ' . $seri,
                $di['lintasan'] === null ? '' : CaraStart::label($kolom['tempat']) . ' ' . $di['lintasan'],
            ])) ?: null;
        }

        $status = JadwalPertandingan::status(['tanggal' => $r['tanggal'], 'jam' => $jam, 'terbit' => $b['terbit'], 'ada_hasil' => $b['ada_hasil']], $kini);

        return [
            'kunci'         => $r['kunci'],
            'babak_id'      => (int) $b['id'],
            'nomor_id'      => (int) $b['nomor_id'],
            'tanggal'       => $r['tanggal'],
            'jam'           => $jam,
            'kode'          => $r['kode'],
            'nomor'         => (string) $b['nomor'],
            'nomor_lengkap' => (string) $b['nomor_lengkap'],
            'komponen'      => $r['komponen'],
            'kategori'      => (string) $b['kategori'],
            'jenis_kelamin' => (string) $b['jenis_kelamin'],
            'kelompok_umur' => (string) $b['kelompok_umur'],
            'babak'         => (string) $b['babak'],
            'lokasi'        => (string) $b['lokasi'],
            'regu'          => $regu,
            'dikunci'       => $dikunci,
            'lapangan'      => $lapangan && $dikunci,
            'seri'          => $seri,
            'lintasan'      => $seri === null || $lapangan ? null : $di['lintasan'],
            'tempat'        => $tempat,
            'status'        => $status,
            'alamat_heat'   => $tautanHeat && $dikunci ? site_url('jadwal/' . $b['id']) : null,
            'alamat_hasil'  => $b['terbit'] ? site_url('hasil/' . $b['nomor_id']) : null,
        ];
    }
}
