<?php

namespace App\Libraries\Hasil;

use App\Libraries\Istilah;
use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Butir jadwal yang bukan babak (F13-04, K220, K221): tabel `butir_jadwal`.
 *
 * - **UPP** (upacara penyerahan piala): jam wajib; isinya daftar bebas nomor
 *   lomba dari hari mana pun (`nomor`, id nomor lomba) dan teks bebas
 *   (`teks`, misalnya "Juara Umum KU10,12,15,18"). Paling sedikit salah satu
 *   harus diisi. Menggantikan blok UPP otomatis K209.
 * - **ISHOMA** (Istirahat, Sholat, dan Makan; K252): jam boleh kosong (tampil di akhir
 *   sesi pertama hari itu, `SesiLomba::kelompokkan()`), teks boleh kosong.
 * - **Komponen Trilomba**: satu komponen (`komponen`, misalnya "60 m") milik
 *   babak nomor multi-lomba (`babak_id`), dengan jam dan nomor acara sendiri.
 *   Hasil dan poin tetap satu babak (K140 butir 7b); di jadwal publik, PDF,
 *   dan Excel babak itu diganti baris komponennya.
 *
 *     $butir = new ButirJadwal();
 *     $butir->simpan(null, ['jenis' => 'upp', 'tanggal' => '2026-12-09', 'jam' => '11.30', 'nomor' => [12, 13], 'teks' => '']);
 *     $butir->perHari();                 // ['2026-12-09' => [[…, 'judul' => 'UPP (upacara penyerahan piala)', 'isi' => 'Lari 1000 m Putra dan Putri KU 12'], …]]
 *
 * UPP ditolak bila memuat nomor yang lombanya belum selesai (K289) atau nomor
 * yang sudah masuk UPP lain (K293, `nomorGanda()`); data lama yang begitu
 * ditandai di Langkah berikutnya Jadwal pertandingan dan di Rekap UPP.
 *
 * Sebutan UPP dan ISHOMA (singkatan dan kepanjangan) dari Pengaturan >
 * Istilah kelompok Jadwal (F16-05, K321): `judul()`, `sebutan()`,
 * `labelUpp()`, dan pesan yang menyebut UPP. Kode jenis `upp`/`ishoma` di
 * basis data dan isian bebas UPP tidak berubah.
 */
final class ButirJadwal
{
    /**
     * Kode jenis => sebutan bawaan. Tampilan memakai `sebutan()`, yang
     * mengikuti Pengaturan > Istilah (K321).
     *
     * @var array<string, string>
     */
    public const JENIS = [
        'upp'      => 'UPP (upacara penyerahan piala)',
        'ishoma'   => 'ISHOMA — Istirahat, Sholat, dan Makan',
        'komponen' => 'Komponen Trilomba',
    ];

    public const TEKS_MAKSIMAL = 255;

    public const KOMPONEN_MAKSIMAL = 60;

    private BaseConnection $db;

    /**
     * @var array<int, array{id: int, nama: string, kategori: string, kelompok_umur: string, urutan_ku: int, urutan: int}>|null
     */
    private ?array $nomor = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Semua butir, urut tanggal, jam (kosong di akhir), lalu id.
     *
     * @return list<array{id: int, jenis: string, tanggal: string, jam: string|null, nomor_acara: int|null, babak_id: int|null, komponen: string, teks: string, nomor: list<int>, judul: string, judul_laporan: string, isi: string, babak: string}>
     */
    public function semua(): array
    {
        $babak = [];

        foreach ($this->db->table('babak b')
            ->select('b.id, b.nama AS babak, nl.nama, nl.kategori, ku.nama AS kelompok_umur')
            ->join('nomor_lomba nl', 'nl.id = b.nomor_lomba_id')
            ->join('kelompok_umur ku', 'ku.id = nl.kelompok_umur_id')
            ->whereIn('b.id', $this->db->table('butir_jadwal')->select('babak_id')->where('babak_id IS NOT NULL', null, false))
            ->get()->getResultArray() as $b) {
            $babak[(int) $b['id']] = $b;
        }

        $hasil = [];

        foreach ($this->db->table('butir_jadwal')
            ->orderBy('tanggal')->orderBy('jam IS NULL', '', false)->orderBy('jam')->orderBy('nomor_acara IS NULL', '', false)->orderBy('nomor_acara')->orderBy('id')
            ->get()->getResultArray() as $b) {
            $hasil[] = $this->bentuk($b, $babak[(int) $b['babak_id']] ?? null);
        }

        return $hasil;
    }

    /**
     * Butir per tanggal.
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
     * Satu butir, atau `null`.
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
     * Judul butir di jadwal: "UPP (upacara penyerahan piala)", "ISHOMA —
     * Istirahat, Sholat, dan Makan" (K252), atau "Trilomba (60 m)".
     *
     * UPP dan ISHOMA dirangkai dari Pengaturan > Istilah (K321): label web
     * untuk halaman dan flyer, label laporan (`$jenisLabel` = 'laporan')
     * untuk PDF dan Excel. Selama kepanjangan UPP masih bawaan, ditulis huruf
     * kecil seperti sebelumnya. Kepanjangan yang sama dengan singkatannya
     * tidak ditulis dua kali.
     *
     * @param array{jenis: string, komponen?: string} $butir
     * @param string                                  $namaNomor nama nomor babak pemilik komponen
     */
    public static function judul(array $butir, string $namaNomor = '', string $jenisLabel = 'web'): string
    {
        if ($butir['jenis'] === 'komponen') {
            return trim(($namaNomor === '' ? 'Trilomba' : $namaNomor) . ' (' . ($butir['komponen'] ?? '') . ')');
        }

        if ($butir['jenis'] === 'upp') {
            $singkat = Istilah::label('upp', $jenisLabel);
            $panjang = Istilah::atau('upp_panjang', 'upacara penyerahan piala', $jenisLabel);

            return mb_strtolower($panjang) === mb_strtolower($singkat) ? $singkat : $singkat . ' (' . $panjang . ')';
        }

        if ($butir['jenis'] === 'ishoma') {
            $singkat = Istilah::label('ishoma', $jenisLabel);
            $panjang = Istilah::label('ishoma_panjang', $jenisLabel);

            return mb_strtolower($panjang) === mb_strtolower($singkat) ? $singkat : $singkat . ' — ' . $panjang;
        }

        return self::JENIS[$butir['jenis']] ?? $butir['jenis'];
    }

    /**
     * Kode jenis => sebutan sekarang (Istilah, K321), untuk pilihan jenis di
     * formulir butir dan kolom Jenis Excel jadwal.
     *
     * @return array<string, string>
     */
    public static function sebutan(string $jenisLabel = 'web'): array
    {
        $hasil = [];

        foreach (array_keys(self::JENIS) as $jenis) {
            $hasil[$jenis] = $jenis === 'komponen' ? self::JENIS[$jenis] : self::judul(['jenis' => $jenis], '', $jenisLabel);
        }

        return $hasil;
    }

    /**
     * Lomba terakhir tiap nomor (murni, K289): hari dan jam paling akhir dari
     * babak, heat (`jam_seri`), dan komponen Trilomba nomor itu.
     *
     * @param list<array{nomor_id: int, tanggal: string|null, jam: string|null}> $jadwal jam 'H:i' atau 'H:i:s'; baris tanpa hari atau jam dilewati
     *
     * @return array<int, array{tanggal: string, jam: string}> id nomor => lomba terakhir (jam 'H:i')
     */
    public static function lombaTerakhir(array $jadwal): array
    {
        $akhir = [];

        foreach ($jadwal as $j) {
            if ($j['tanggal'] === null || $j['jam'] === null || $j['jam'] === '') {
                continue;
            }

            $waktu = ['tanggal' => (string) $j['tanggal'], 'jam' => substr((string) $j['jam'], 0, 5)];
            $lama  = $akhir[(int) $j['nomor_id']] ?? null;

            if ($lama === null || $waktu['tanggal'] . ' ' . $waktu['jam'] > $lama['tanggal'] . ' ' . $lama['jam']) {
                $akhir[(int) $j['nomor_id']] = $waktu;
            }
        }

        return $akhir;
    }

    /**
     * Nomor di UPP yang lombanya belum selesai (murni, K289): lomba terakhir
     * nomor itu di hari sesudah UPP, atau di hari yang sama pada jam UPP atau
     * sesudahnya. UPP tanpa jam dianggap di akhir hari.
     *
     * @param array{tanggal: string, jam: string|null, nomor: list<int>} $upp
     * @param array<int, array{tanggal: string, jam: string}>             $lomba `lombaTerakhir()`
     *
     * @return list<array{nomor_id: int, tanggal: string, jam: string}> lomba terakhir tiap nomor yang salah, urut daftar UPP
     */
    public static function nomorBelumDilombakan(array $upp, array $lomba): array
    {
        $waktuUpp = $upp['tanggal'] . ' ' . ($upp['jam'] === null || $upp['jam'] === '' ? '24:00' : substr((string) $upp['jam'], 0, 5));
        $salah    = [];

        foreach ($upp['nomor'] as $id) {
            $l = $lomba[(int) $id] ?? null;

            if ($l !== null && $l['tanggal'] . ' ' . $l['jam'] >= $waktuUpp) {
                $salah[] = ['nomor_id' => (int) $id] + $l;
            }
        }

        return $salah;
    }

    /**
     * "UPP Jumat, 11 Desember 2026 pukul 16.00 memuat Lari 400 m Putra KU 15,
     * padahal lombanya baru Sabtu, 12 Desember 2026 pukul 14.20. …" (K289).
     *
     * @param array{tanggal: string, jam: string|null}  $upp
     * @param array{tanggal: string, jam: string}       $lomba
     */
    public static function pesanBelumDilombakan(array $upp, string $namaNomor, array $lomba): string
    {
        $sebut = Istilah::web('upp');

        return self::labelUpp($upp)
            . ' memuat ' . $namaNomor . ', padahal lombanya baru ' . JadwalPertandingan::namaHari($lomba['tanggal']) . ' pukul ' . jam_id($lomba['jam'])
            . '. Pindahkan nomor itu ke ' . $sebut . ' sesudah lombanya, atau ubah jam ' . $sebut . '.';
    }

    /**
     * UPP pemilik tiap nomor lomba (murni): id nomor => UPP pertama (urut
     * masukan) yang memuatnya. UPP `$kecuali` (yang sedang diubah) dilewati.
     *
     * @param list<array{id: int, jenis?: string, tanggal: string, jam: string|null, nomor: list<int>}> $upp
     *
     * @return array<int, array{id: int, tanggal: string, jam: string|null}>
     */
    public static function pemilikUpp(array $upp, ?int $kecuali = null): array
    {
        $pemilik = [];

        foreach ($upp as $u) {
            if (($u['jenis'] ?? 'upp') !== 'upp' || $u['id'] === $kecuali) {
                continue;
            }

            foreach ($u['nomor'] as $id) {
                $pemilik[(int) $id] ??= ['id' => $u['id'], 'tanggal' => $u['tanggal'], 'jam' => $u['jam']];
            }
        }

        return $pemilik;
    }

    /**
     * Nomor UPP ini yang sudah masuk UPP lain (murni): satu nomor lomba hanya
     * menerima piala di satu UPP.
     *
     * @param array{nomor: list<int>}                                      $upp
     * @param array<int, array{id: int, tanggal: string, jam: string|null}> $pemilik `pemilikUpp()` tanpa UPP ini
     *
     * @return list<array{nomor_id: int, upp: array{id: int, tanggal: string, jam: string|null}}> urut daftar UPP
     */
    public static function nomorGanda(array $upp, array $pemilik): array
    {
        $ganda = [];

        foreach (array_unique(array_map('intval', $upp['nomor'])) as $id) {
            if (isset($pemilik[$id])) {
                $ganda[] = ['nomor_id' => $id, 'upp' => $pemilik[$id]];
            }
        }

        return $ganda;
    }

    /**
     * "UPP Rabu, 9 Desember 2026 pukul 11.30" (tanpa jam: hanya hari).
     *
     * @param array{tanggal: string, jam: string|null} $upp
     */
    public static function labelUpp(array $upp): string
    {
        return Istilah::web('upp') . ' ' . JadwalPertandingan::namaHari($upp['tanggal']) . ($upp['jam'] === null || $upp['jam'] === '' ? '' : ' pukul ' . jam_id(substr((string) $upp['jam'], 0, 5)));
    }

    /**
     * "Lari 60 m Putra KU 10 sudah masuk UPP Rabu, 9 Desember 2026 pukul
     * 11.30. Satu nomor hanya di satu UPP: hapus dari salah satunya."
     *
     * @param array{tanggal: string, jam: string|null} $lain UPP yang sudah memuat nomor itu
     */
    public static function pesanGanda(string $namaNomor, array $lain): string
    {
        return $namaNomor . ' sudah masuk ' . self::labelUpp($lain) . '. Satu nomor hanya di satu ' . Istilah::web('upp') . ': hapus dari salah satunya.';
    }

    /**
     * Jadwal lomba untuk `lombaTerakhir()` dari babak (`JadwalPertandingan::semua()`)
     * dan komponen Trilomba (`semua()`), dengan nama tiap nomor.
     *
     * @param list<array<string, mixed>> $babak
     * @param list<array<string, mixed>> $butir
     *
     * @return array{jadwal: list<array{nomor_id: int, tanggal: string|null, jam: string|null}>, nama: array<int, string>}
     */
    public static function jadwalLomba(array $babak, array $butir): array
    {
        $jadwal  = [];
        $nama    = [];
        $pemilik = [];

        foreach ($babak as $b) {
            $pemilik[$b['id']] = $b['nomor_id'];
            // Nama untuk kalimat pesan galat, putra/putri huruf kecil (K398 butir 8).
            $nama[$b['nomor_id']] = trim(NomorLombaModel::namaLengkap(['nama' => $b['nomor'], 'kategori' => $b['kategori']]) . ' ' . $b['kelompok_umur']);
            $jadwal[] = ['nomor_id' => $b['nomor_id'], 'tanggal' => $b['tanggal'], 'jam' => $b['jam']];

            foreach ($b['jam_seri'] ?? [] as $jam) {
                $jadwal[] = ['nomor_id' => $b['nomor_id'], 'tanggal' => $b['tanggal'], 'jam' => (string) $jam];
            }
        }

        foreach ($butir as $u) {
            if ($u['jenis'] === 'komponen' && isset($pemilik[$u['babak_id']])) {
                $jadwal[] = ['nomor_id' => $pemilik[$u['babak_id']], 'tanggal' => $u['tanggal'], 'jam' => $u['jam']];
            }
        }

        return ['jadwal' => $jadwal, 'nama' => $nama];
    }

    /**
     * Isi UPP dari daftar nomor (murni): nomor yang sama di kelompok umur yang
     * sama digabung, misalnya "Lari 1000 m Putra dan Putri KU 12", lalu teks
     * bebas di akhir.
     *
     * @param list<array{nama: string, kategori: string, kelompok_umur: string}> $nomor urut daftar UPP
     */
    public static function isiUpp(array $nomor, string $teks): string
    {
        $kelompok = [];

        foreach ($nomor as $n) {
            $kunci = $n['nama'] . '|' . $n['kelompok_umur'];
            $kelompok[$kunci] ??= ['nama' => $n['nama'], 'ku' => $n['kelompok_umur'], 'kategori' => []];
            $kelompok[$kunci]['kategori'][] = NomorLombaModel::KATEGORI[$n['kategori']] ?? $n['kategori'];
        }

        $bagian = array_map(static fn (array $k): string => trim($k['nama'] . ' ' . implode(' dan ', array_unique($k['kategori'])) . ' ' . $k['ku']), array_values($kelompok));

        if (trim($teks) !== '') {
            $bagian[] = trim($teks);
        }

        return implode(', ', $bagian);
    }

    /**
     * Periksa isian satu butir (murni).
     *
     * @param array<string, mixed> $isian         ['jenis', 'tanggal', 'jam', 'nomor_acara', 'babak_id', 'komponen', 'teks', 'nomor' => list<id>]
     * @param list<string>         $hariLomba     'Y-m-d'
     * @param list<int>            $nomorSah      id nomor lomba yang boleh masuk UPP
     * @param list<int>            $babakKomponen id babak multi-lomba yang boleh punya komponen
     *
     * @return array{data: array<string, mixed>, galat: array<string, string>}
     */
    public static function periksa(array $isian, array $hariLomba, array $nomorSah, array $babakKomponen): array
    {
        $teks  = static fn (string $kunci): string => is_scalar($isian[$kunci] ?? null) ? trim((string) preg_replace('/\s+/u', ' ', (string) $isian[$kunci])) : '';
        $jenis = $teks('jenis');
        $galat = [];
        $data  = ['jenis' => $jenis, 'tanggal' => null, 'jam' => null, 'nomor_acara' => null, 'babak_id' => null, 'komponen' => null, 'teks' => null, 'nomor' => null];

        if (! isset(self::JENIS[$jenis])) {
            return ['data' => $data, 'galat' => ['jenis' => 'Pilih jenis butir: ' . Istilah::web('upp') . ', ' . Istilah::web('ishoma') . ', atau komponen Trilomba.']];
        }

        $tanggal         = JadwalPertandingan::periksaTanggal($teks('tanggal'), $hariLomba, true);
        $data['tanggal'] = $tanggal['tanggal'];

        if ($tanggal['galat'] !== null) {
            $galat['tanggal'] = $tanggal['galat'];
        }

        $jam = $teks('jam');

        if ($jam === '') {
            if ($jenis !== 'ishoma') {
                $galat['jam'] = 'Jam belum diisi. Tulis jamnya, misalnya 11.30.';
            }
        } elseif (($urai = urai_jam($jam)) === null) {
            $galat['jam'] = pesan_jam_salah('Jam', $jam);
        } else {
            $data['jam'] = $urai . ':00';
        }

        if ($jenis === 'komponen') {
            $babakId = (int) $teks('babak_id');

            if (! in_array($babakId, $babakKomponen, true)) {
                $galat['babak_id'] = 'Pilih babak Trilomba pemilik komponen ini.';
            } else {
                $data['babak_id'] = $babakId;
            }

            $komponen = $teks('komponen');

            if ($komponen === '') {
                $galat['komponen'] = 'Nama komponen belum diisi, misalnya 60 m, Lompat Jauh, atau Tolak Peluru.';
            } elseif (mb_strlen($komponen) > self::KOMPONEN_MAKSIMAL) {
                $galat['komponen'] = 'Nama komponen terlalu panjang. Persingkat menjadi paling banyak ' . self::KOMPONEN_MAKSIMAL . ' huruf.';
            } else {
                $data['komponen'] = $komponen;
            }

            $acara = JadwalPertandingan::periksaNomorAcara($teks('nomor_acara'));
            $data['nomor_acara'] = $acara['nomor'];

            if ($acara['galat'] !== null) {
                $galat['nomor_acara'] = $acara['galat'];
            }

            return ['data' => $data, 'galat' => $galat];
        }

        $bebas = $teks('teks');

        if (mb_strlen($bebas) > self::TEKS_MAKSIMAL) {
            $galat['teks'] = 'Teks terlalu panjang. Persingkat menjadi paling banyak ' . self::TEKS_MAKSIMAL . ' huruf.';
        } else {
            $data['teks'] = $bebas === '' ? null : $bebas;
        }

        if ($jenis === 'upp') {
            $dipilih = [];

            foreach (is_array($isian['nomor'] ?? null) ? $isian['nomor'] : [] as $id) {
                if (is_scalar($id) && in_array((int) $id, $nomorSah, true) && ! in_array((int) $id, $dipilih, true)) {
                    $dipilih[] = (int) $id;
                }
            }

            $data['nomor'] = $dipilih === [] ? null : json_encode($dipilih, JSON_THROW_ON_ERROR);

            if ($dipilih === [] && $bebas === '') {
                $galat['nomor'] = Istilah::web('upp') . ' belum berisi. Centang nomor lomba yang menerima piala, atau tulis isinya di Teks tambahan.';
            }
        }

        return ['data' => $data, 'galat' => $galat];
    }

    /**
     * Tambah (`$id` null) atau ubah satu butir. Nomor acara komponen tidak
     * boleh dipakai babak atau komponen lain, kecuali babak pemiliknya.
     *
     * @param array<string, mixed> $isian
     *
     * @return array{galat: array<string, string>, id: int|null}
     *
     * @throws RuntimeException bila basis data gagal menyimpan
     */
    public function simpan(?int $id, array $isian): array
    {
        $periksa = self::periksa($isian, [], array_keys($this->daftarNomor()), array_keys($this->pilihanBabakKomponen()));
        $lama    = $id === null ? null : $this->db->table('butir_jadwal')->select('tanggal')->where('id', $id)->get()->getRowArray();

        // Hari lomba hanya diperiksa bila hari diubah (butir lama di luar hari lomba tetap bisa diubah isinya).
        if (($lama['tanggal'] ?? null) !== $periksa['data']['tanggal'] && ($luar = JadwalPertandingan::pesanLuarHariLomba($periksa['data']['tanggal'], JadwalPertandingan::hariLomba())) !== null) {
            $periksa['galat']['tanggal'] ??= $luar;
        }

        if ($periksa['galat'] !== []) {
            return ['galat' => $periksa['galat'], 'id' => $id];
        }

        $data = $periksa['data'];

        // UPP hanya untuk nomor yang lombanya sudah selesai (K289).
        if ($data['jenis'] === 'upp' && $data['nomor'] !== null) {
            // Trilomba gabungan memakai jadwal komponen terakhirnya (F17-21, K346).
            $babak = (new JadwalPertandingan($this->db))->semua(true);
            $lomba = self::jadwalLomba($babak, $this->semua());
            $upp   = ['tanggal' => (string) $data['tanggal'], 'jam' => $data['jam'], 'nomor' => json_decode((string) $data['nomor'], true)];
            $salah = array_map(static fn (array $l): string => self::pesanBelumDilombakan($upp, $lomba['nama'][$l['nomor_id']] ?? 'nomor ini', $l), self::nomorBelumDilombakan($upp, self::lombaTerakhir($lomba['jadwal'])));

            // Satu nomor hanya di satu UPP (K293).
            foreach (self::nomorGanda($upp, self::pemilikUpp($this->semua(), $id)) as $g) {
                $n       = $this->daftarNomor()[$g['nomor_id']] ?? null;
                $nama    = $lomba['nama'][$g['nomor_id']] ?? ($n === null ? 'Nomor ini' : NomorLombaModel::namaLengkap($n) . ' ' . $n['kelompok_umur']);
                $salah[] = self::pesanGanda($nama, $g['upp']);
            }

            if ($salah !== []) {
                return ['galat' => ['nomor' => implode(' ', $salah)], 'id' => $id];
            }
        }

        if ($data['nomor_acara'] !== null) {
            $pemakai = (new JadwalPertandingan($this->db))->pemakaiNomorAcara((int) $data['nomor_acara'], $id === null ? [] : ['butir' => [$id]], (int) $data['babak_id']);

            if ($pemakai !== null) {
                return ['galat' => ['nomor_acara' => 'Kode ' . $data['nomor_acara'] . ' sudah dipakai ' . $pemakai . '. Pilih kode lain.'], 'id' => $id];
            }
        }

        $sekarang = date('Y-m-d H:i:s');

        if ($id === null) {
            if (! $this->db->table('butir_jadwal')->insert($data + ['dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang])) {
                throw new RuntimeException('Butir jadwal gagal disimpan.');
            }

            return ['galat' => [], 'id' => (int) $this->db->insertID()];
        }

        if (! $this->db->table('butir_jadwal')->where('id', $id)->update($data + ['diubah_pada' => $sekarang])) {
            throw new RuntimeException('Butir jadwal gagal disimpan.');
        }

        return ['galat' => [], 'id' => $id];
    }

    public function hapus(int $id): bool
    {
        return $this->db->table('butir_jadwal')->where('id', $id)->delete() !== false && $this->db->affectedRows() > 0;
    }

    /**
     * Nomor lomba yang dilombakan untuk pilihan UPP, urut kelompok umur.
     *
     * @return array<int, array{id: int, nama: string, kategori: string, kelompok_umur: string, urutan_ku: int, urutan: int}>
     */
    public function daftarNomor(): array
    {
        if ($this->nomor !== null) {
            return $this->nomor;
        }

        $this->nomor = [];

        foreach ($this->db->table('nomor_lomba nl')
            ->select('nl.id, nl.nama, nl.kategori, nl.urutan, ku.nama AS kelompok_umur, ku.urutan AS urutan_ku')
            ->join('kelompok_umur ku', 'ku.id = nl.kelompok_umur_id')
            ->where('nl.tidak_dilombakan', 0)
            ->orderBy('ku.urutan')->orderBy('ku.id')->orderBy('nl.urutan')->orderBy('nl.id')
            ->get()->getResultArray() as $n) {
            $this->nomor[(int) $n['id']] = [
                'id'            => (int) $n['id'],
                'nama'          => (string) $n['nama'],
                'kategori'      => (string) $n['kategori'],
                'kelompok_umur' => (string) $n['kelompok_umur'],
                'urutan_ku'     => (int) $n['urutan_ku'],
                'urutan'        => (int) $n['urutan'],
            ];
        }

        return $this->nomor;
    }

    /**
     * Babak nomor multi-lomba (Trilomba) yang boleh punya komponen: id => label.
     *
     * @return array<int, string>
     */
    public function pilihanBabakKomponen(): array
    {
        $pilihan = [];

        foreach ($this->db->table('babak b')
            ->select('b.id, b.nama AS babak, nl.nama, nl.kategori, ku.nama AS kelompok_umur')
            ->join('nomor_lomba nl', 'nl.id = b.nomor_lomba_id')
            ->join('kelompok_umur ku', 'ku.id = nl.kelompok_umur_id')
            ->where('nl.jenis_hasil', JenisHasil::MULTI)
            ->orderBy('ku.urutan')->orderBy('nl.urutan')->orderBy('nl.id')->orderBy('b.urutan')->orderBy('b.id')
            ->get()->getResultArray() as $b) {
            $pilihan[(int) $b['id']] = $b['nama'] . ' ' . (NomorLombaModel::KATEGORI[$b['kategori']] ?? '') . ' ' . $b['kelompok_umur'] . ' · ' . $b['babak'];
        }

        return $pilihan;
    }

    /**
     * @param array<string, mixed>      $b
     * @param array<string, mixed>|null $babak
     *
     * @return array<string, mixed>
     */
    private function bentuk(array $b, ?array $babak): array
    {
        $idNomor = [];
        $json    = is_string($b['nomor']) && $b['nomor'] !== '' ? json_decode($b['nomor'], true) : null;

        foreach (is_array($json) ? $json : [] as $id) {
            if (is_int($id) && isset($this->daftarNomor()[$id])) {
                $idNomor[] = $id;
            }
        }

        $butir = [
            'id'          => (int) $b['id'],
            'jenis'       => (string) $b['jenis'],
            'tanggal'     => (string) $b['tanggal'],
            'jam'         => $b['jam'] === null ? null : substr((string) $b['jam'], 0, 5),
            'nomor_acara' => $b['nomor_acara'] === null ? null : (int) $b['nomor_acara'],
            'babak_id'    => $b['babak_id'] === null ? null : (int) $b['babak_id'],
            'komponen'    => (string) ($b['komponen'] ?? ''),
            'teks'        => (string) ($b['teks'] ?? ''),
            'nomor'       => $idNomor,
            'babak'       => $babak === null ? '' : $babak['nama'] . ' ' . (NomorLombaModel::KATEGORI[$babak['kategori']] ?? '') . ' ' . $babak['kelompok_umur'] . ' · ' . $babak['babak'],
        ];

        $butir['judul']         = self::judul($butir, (string) ($babak['nama'] ?? ''));
        $butir['judul_laporan'] = self::judul($butir, (string) ($babak['nama'] ?? ''), 'laporan');
        $butir['isi']   = match ($butir['jenis']) {
            'upp'      => self::isiUpp(array_map(fn (int $id): array => $this->daftarNomor()[$id], $idNomor), $butir['teks']),
            'komponen' => $babak === null ? '' : trim((NomorLombaModel::KATEGORI[$babak['kategori']] ?? '') . ' · ' . $babak['kelompok_umur'] . ' · ' . $babak['babak']),
            default    => $butir['teks'],
        };

        return $butir;
    }
}
