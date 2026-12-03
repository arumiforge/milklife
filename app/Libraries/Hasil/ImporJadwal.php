<?php

namespace App\Libraries\Hasil;

use App\Models\NomorLombaModel;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

/**
 * Unggah jadwal dari Excel panitia (F12-11, K208): cocokkan baris
 * `JadwalExcel` dengan data web, tampilkan rencananya, lalu simpan.
 *
 * - Kelompok umur, putra/putri, dan nomor lomba dicocokkan tanpa memandang
 *   huruf besar, spasi, dan tanda baca. "40 m" cocok dengan "Lari 40 m",
 *   "8 x 50 m" dengan "Estafet 8 × 50 m", "Lempar Turbo" dengan "Turbo
 *   Throw", dan nama yang hanya cocok sebagian dipakai bila tidak ada nomor
 *   lain yang juga cocok.
 * - Babak dicari menurut jenisnya (`HasilLomba::jenisBabak()`, nama lama
 *   seperti "Semifinal" ikut terbaca). Babak yang belum ada dibuat; babak
 *   pertama sebuah nomor langsung berisi semua peserta Lunas, babak lanjutan
 *   kosong dan diisi lewat Susun babak berikut.
 * - Yang diubah hanya tanggal, jam mulai babak (jam seri paling awal), dan
 *   jam per seri (`babak.jam_seri`). Hasil yang sudah diisi juri, lokasi,
 *   nomor acara, dan pembagian seri tidak disentuh. Baris yang tidak ada di
 *   berkas tidak dihapus.
 * - Status tiap baris: `baru` (babak baru atau belum berjadwal), `ubah`
 *   (tanggal atau jam berbeda), `sama`, atau `masalah` (dilewati saat
 *   disimpan, dengan alasannya).
 *
 *     $impor   = new ImporJadwal();
 *     $rencana = $impor->rencana($baca['baris']);   // ['baris' => […], 'ringkasan' => ['baru' => 3, …]]
 *     $impor->simpan($baca['baris']);               // ['babak_baru' => 1, 'babak_diubah' => 2, 'baris' => 5, 'dilewati' => 1]
 */
final class ImporJadwal
{
    /**
     * Sebutan lain nama nomor lomba (bentuk rapat `rapatNomor()`).
     *
     * @var array<string, string>
     */
    private const SEBUTAN = [
        'lemparturbo'    => 'turbothrow',
        'turbo'          => 'turbothrow',
        'lompatkatak'    => 'frogjump',
        'kangaescape'    => 'kangasescape',
        'kangarooescape' => 'kangasescape',
        'f1'             => 'formula1',
        'formulasatu'    => 'formula1',
    ];

    private const URUTAN_JENIS = ['Penyisihan' => 1, 'Semi final' => 2, 'Final' => 3];

    private BaseConnection $db;

    /**
     * @var list<array{id: int, nama: string}>|null
     */
    private ?array $ku = null;

    /**
     * @var list<array{id: int, nama: string, kategori: string, kelompok_umur_id: int, tidak_dilombakan: bool}>|null
     */
    private ?array $nomor = null;

    /**
     * @var array<int, list<array{id: int, nama: string, final: bool, tanggal: string|null, jam: string|null, jam_seri: array<int, string>}>>|null
     */
    private ?array $babak = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Rencana unggahan: status dan alasan tiap baris, ringkasan, dan
     * perubahan per babak.
     *
     * @param list<array<string, mixed>> $baris `JadwalExcel::bacaSel()['baris']`
     *
     * @return array{baris: list<array<string, mixed>>, ringkasan: array{baru: int, ubah: int, sama: int, masalah: int}, babak: array<string, array{babak_id: int|null, nomor_id: int, jenis: string, label: string, tanggal: string, jam_seri: array<int, string>, jam_lama: string|null, tanggal_lama: string|null, isi: string, ubah: bool}>}
     */
    public function rencana(array $baris): array
    {
        $this->muat();

        $hasil   = [];
        $babak   = [];
        $dipakai = [];

        foreach ($baris as $b) {
            $b += ['status' => 'masalah', 'alasan' => [], 'keterangan' => '', 'label' => '', 'kunci' => null];
            $alasan = array_values(array_map('strval', (array) ($b['galat'] ?? [])));

            $kuId = $b['ku'] === '' ? null : $this->cariKu((string) $b['ku']);

            if ($b['ku'] !== '' && $kuId === null) {
                $alasan[] = 'KU "' . $b['ku'] . '" tidak ada di web. KU yang ada: ' . implode(', ', array_column($this->ku ?? [], 'nama')) . '.';
            }

            $nomor = null;

            if ($kuId !== null && $b['kategori'] !== null && $b['nomor'] !== '') {
                $cari = $this->cariNomor((string) $b['nomor'], $kuId, (string) $b['kategori']);
                $nomor = $cari['nomor'];

                if ($cari['galat'] !== null) {
                    $alasan[] = $cari['galat'];
                }
            }

            if ($nomor !== null) {
                $b['label'] = $nomor['nama'] . ' ' . (NomorLombaModel::KATEGORI[$nomor['kategori']] ?? '') . ' ' . $this->namaKu($nomor['kelompok_umur_id']);
            }

            $target = null;

            if ($nomor !== null && $b['babak'] !== null) {
                $target = $this->cariBabak($nomor['id'], (string) $b['babak']);

                if (isset($target['galat'])) {
                    $alasan[] = $target['galat'];
                    $target   = null;
                }
            }

            if ($alasan === [] && $target !== null && $nomor !== null) {
                $kunci = $target['id'] !== null ? 'b' . $target['id'] : 'n' . $nomor['id'] . ':' . $b['babak'];

                if (isset($dipakai[$kunci][$b['seri']])) {
                    $alasan[] = 'Heat ' . $b['seri'] . ' babak ini sudah ada di baris ' . $dipakai[$kunci][$b['seri']] . '. Hapus salah satunya atau ganti nomor heat-nya.';
                } elseif (isset($babak[$kunci]) && $babak[$kunci]['tanggal'] !== $b['tanggal']) {
                    $alasan[] = 'Heat lain babak ini dijadwalkan ' . JadwalPertandingan::namaHari($babak[$kunci]['tanggal']) . '. Satu babak harus di satu tanggal; samakan tanggalnya.';
                }
            }

            if ($alasan !== [] || $target === null || $nomor === null) {
                $b['status'] = 'masalah';
                $b['alasan'] = $alasan === [] ? ['Baris ini belum bisa dicocokkan dengan jadwal web.'] : $alasan;
                $hasil[]     = $b;

                continue;
            }

            $kunci                         = $target['id'] !== null ? 'b' . $target['id'] : 'n' . $nomor['id'] . ':' . $b['babak'];
            $dipakai[$kunci][$b['seri']]   = (string) $b['baris'];
            $lama                          = $target['lama'];
            $babak[$kunci] ??= [
                'babak_id'     => $target['id'],
                'nomor_id'     => $nomor['id'],
                'jenis'        => (string) $b['babak'],
                'label'        => $b['label'] . ' · ' . ($lama['nama'] ?? $b['babak']),
                'tanggal'      => (string) $b['tanggal'],
                'jam_seri'     => $lama !== null && $lama['tanggal'] !== null ? $lama['jam_seri'] : [],
                'jam_lama'     => $lama['jam'] ?? null,
                'tanggal_lama' => $lama['tanggal'] ?? null,
                'isi'          => 'kosong',
                'ubah'         => false,
            ];
            $babak[$kunci]['jam_seri'][(int) $b['seri']] = (string) $b['jam'];
            $b['kunci'] = $kunci;

            if ($lama === null) {
                $b['status']     = 'baru';
                $b['keterangan'] = 'Babak ' . $b['babak'] . ' belum ada dan akan dibuat.';
            } elseif ($lama['tanggal'] === null) {
                $b['status']     = 'baru';
                $b['keterangan'] = 'Babak ' . $lama['nama'] . ' sudah ada, jadwalnya baru diisi.';
            } else {
                $jamLama = $lama['jam_seri'][(int) $b['seri']] ?? $lama['jam'];

                if ($lama['tanggal'] === $b['tanggal'] && $jamLama === $b['jam']) {
                    $b['status']     = 'sama';
                    $b['keterangan'] = 'Sama dengan jadwal web.';
                } else {
                    $b['status']     = 'ubah';
                    $b['keterangan'] = 'Sebelumnya ' . JadwalPertandingan::namaHari($lama['tanggal']) . ($jamLama === null ? ', jam menyusul.' : ' pukul ' . SesiLomba::tulisJam($jamLama) . '.');
                }
            }

            if ($b['status'] !== 'sama') {
                $babak[$kunci]['ubah'] = true;
            }

            $hasil[] = $b;
        }

        $this->tentukanIsi($babak);

        $ringkasan = ['baru' => 0, 'ubah' => 0, 'sama' => 0, 'masalah' => 0];

        foreach ($hasil as $b) {
            $ringkasan[$b['status']]++;
        }

        return ['baris' => $hasil, 'ringkasan' => $ringkasan, 'babak' => $babak];
    }

    /**
     * Simpan baris yang sah (baru dan berubah); baris bermasalah dilewati.
     * Semua perubahan dalam satu transaksi.
     *
     * @param list<array<string, mixed>> $baris `JadwalExcel::bacaSel()['baris']`
     *
     * @return array{babak_baru: int, babak_diubah: int, baris: int, dilewati: int}
     *
     * @throws RuntimeException bila babak gagal dibuat atau disimpan; tidak ada yang berubah
     */
    public function simpan(array $baris): array
    {
        $rencana = $this->rencana($baris);
        $ubah    = array_filter($rencana['babak'], static fn (array $b): bool => $b['ubah']);
        $jumlah  = ['babak_baru' => 0, 'babak_diubah' => 0, 'baris' => $rencana['ringkasan']['baru'] + $rencana['ringkasan']['ubah'], 'dilewati' => $rencana['ringkasan']['masalah']];

        if ($ubah === []) {
            return $jumlah;
        }

        $hasilLomba = new HasilLomba($this->db);
        $sekarang   = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            foreach ($ubah as $b) {
                $id = $b['babak_id'];

                if ($id === null) {
                    $tambah = $hasilLomba->tambahBabak($b['nomor_id'], $b['jenis'], $b['jenis'] === 'Final', $b['isi']);

                    if (! isset($tambah['id'])) {
                        throw new RuntimeException('Babak ' . $b['label'] . ' belum bisa dibuat: ' . implode(' ', $tambah['galat'] ?? []));
                    }

                    $id = $tambah['id'];
                    $jumlah['babak_baru']++;
                } else {
                    $jumlah['babak_diubah']++;
                }

                if (! $this->db->table('babak')->where('id', $id)->update([
                    'tanggal'     => $b['tanggal'],
                    'jam_mulai'   => self::jamBabak($b) . ':00',
                    'jam_seri'    => JadwalPertandingan::tulisJamSeri($b['jam_seri']),
                    'diubah_pada' => $sekarang,
                ])) {
                    throw new RuntimeException('Jadwal babak ' . $b['label'] . ' gagal disimpan.');
                }
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        $this->ku = $this->nomor = $this->babak = null;

        return $jumlah;
    }

    /**
     * Cocokkan satu nomor lomba dan babak dengan data web, seperti baris Excel
     * (dipakai `jadwal:awal`, F13-04): KU, nama nomor (alias Lempar Turbo,
     * Kanga Escape), kategori `putra`/`putri`/`mix`, dan jenis babak
     * (`Penyisihan`, `Semi final`, `Final`). `babak` = `['id' => …]` (id null
     * bila belum ada) atau `null` bila `$jenis` kosong.
     *
     * @return array{nomor: array{id: int, nama: string, kategori: string, kelompok_umur_id: int, tidak_dilombakan: bool}|null, babak: array{id: int|null, lama: array<string, mixed>|null}|null, galat: string|null}
     */
    public function cocokkan(string $ku, string $nomor, string $kategori, string $jenis = ''): array
    {
        $this->muat();
        $kuId = $this->cariKu($ku);

        if ($kuId === null) {
            return ['nomor' => null, 'babak' => null, 'galat' => 'Kelompok umur "' . $ku . '" tidak ada.'];
        }

        $cari = $this->cariNomor($nomor, $kuId, $kategori);

        if ($cari['nomor'] === null) {
            return ['nomor' => null, 'babak' => null, 'galat' => $cari['galat']];
        }

        if ($jenis === '') {
            return ['nomor' => $cari['nomor'], 'babak' => null, 'galat' => null];
        }

        $babak = $this->cariBabak($cari['nomor']['id'], $jenis);

        return isset($babak['galat'])
            ? ['nomor' => $cari['nomor'], 'babak' => null, 'galat' => $babak['galat']]
            : ['nomor' => $cari['nomor'], 'babak' => $babak, 'galat' => null];
    }

    /**
     * Lupakan data yang sudah dimuat (setelah babak baru dibuat).
     */
    public function segarkan(): void
    {
        $this->ku = $this->nomor = $this->babak = null;
    }

    /**
     * Bentuk rapat nama nomor lomba untuk dicocokkan (murni): huruf kecil dan
     * angka saja, tanpa awalan "Lari"/"Beregu", "×" = "x", "meter" = "m".
     */
    public static function rapatNomor(string $nama): string
    {
        $t = mb_strtolower($nama);
        $t = str_replace(['×', '✕'], 'x', $t);
        $t = (string) preg_replace('/(\d)\s*meter\b/u', '$1m', $t);
        $t = (string) preg_replace('/[^a-z0-9]/', '', $t);
        $t = (string) preg_replace('/^(lari|beregu|nomor|lomba)(?=[a-z0-9])/', '', $t);

        return self::SEBUTAN[$t] ?? $t;
    }

    /**
     * Angka KU atau bentuk rapat nama kelompok umur (murni): "KU 8", "ku8",
     * dan "8" sama-sama "8".
     */
    public static function rapatKu(string $nama): string
    {
        if (preg_match('/\d+/', $nama, $c) === 1) {
            return (string) (int) $c[0];
        }

        return (string) preg_replace('/[^a-z0-9]/', '', mb_strtolower($nama));
    }

    /**
     * Jam mulai babak: jam seri paling awal, atau jam lama babak bila seri 1
     * tidak ada di berkas dan tanggalnya tetap.
     *
     * @param array{jam_seri: array<int, string>, jam_lama: string|null, tanggal: string, tanggal_lama: string|null} $b
     */
    private static function jamBabak(array $b): string
    {
        $jam = array_values($b['jam_seri']);

        if (! isset($b['jam_seri'][1]) && $b['jam_lama'] !== null && $b['tanggal_lama'] === $b['tanggal']) {
            $jam[] = $b['jam_lama'];
        }

        return min($jam);
    }

    /**
     * Babak baru yang menjadi babak pertama nomornya langsung berisi semua
     * peserta, seperti babak pertama yang ditambah di Hasil lomba.
     *
     * @param array<string, array<string, mixed>> $babak
     */
    private function tentukanIsi(array &$babak): void
    {
        $pertama = [];

        foreach ($babak as $kunci => $b) {
            if ($b['babak_id'] !== null || ($this->babak[$b['nomor_id']] ?? []) !== []) {
                continue;
            }

            $urut = self::URUTAN_JENIS[$b['jenis']] ?? 9;

            if (! isset($pertama[$b['nomor_id']]) || $urut < $pertama[$b['nomor_id']][1]) {
                $pertama[$b['nomor_id']] = [$kunci, $urut];
            }
        }

        foreach ($pertama as [$kunci]) {
            $babak[$kunci]['isi'] = 'semua';
        }
    }

    private function muat(): void
    {
        if ($this->ku !== null) {
            return;
        }

        $this->ku = array_map(static fn (array $k): array => ['id' => (int) $k['id'], 'nama' => (string) $k['nama']], $this->db->table('kelompok_umur')->select('id, nama')->orderBy('urutan')->orderBy('id')->get()->getResultArray());

        $this->nomor = array_map(static fn (array $n): array => [
            'id'               => (int) $n['id'],
            'nama'             => (string) $n['nama'],
            'kategori'         => (string) $n['kategori'],
            'kelompok_umur_id' => (int) $n['kelompok_umur_id'],
            'tidak_dilombakan' => (int) $n['tidak_dilombakan'] === 1,
        ], $this->db->table('nomor_lomba')->select('id, nama, kategori, kelompok_umur_id, tidak_dilombakan')->orderBy('urutan')->orderBy('id')->get()->getResultArray());

        $this->babak = [];

        foreach ($this->db->table('babak')->select('id, nomor_lomba_id, nama, final, tanggal, jam_mulai, jam_seri')->orderBy('urutan')->orderBy('id')->get()->getResultArray() as $b) {
            $this->babak[(int) $b['nomor_lomba_id']][] = [
                'id'       => (int) $b['id'],
                'nama'     => (string) $b['nama'],
                'final'    => (int) $b['final'] === 1,
                'tanggal'  => $b['tanggal'] === null ? null : (string) $b['tanggal'],
                'jam'      => $b['jam_mulai'] === null ? null : substr((string) $b['jam_mulai'], 0, 5),
                'jam_seri' => JadwalPertandingan::bacaJamSeri($b['jam_seri']),
            ];
        }
    }

    private function cariKu(string $isian): ?int
    {
        $rapat = self::rapatKu($isian);

        foreach ($this->ku ?? [] as $k) {
            if (self::rapatKu($k['nama']) === $rapat) {
                return $k['id'];
            }
        }

        return null;
    }

    private function namaKu(int $id): string
    {
        foreach ($this->ku ?? [] as $k) {
            if ($k['id'] === $id) {
                return $k['nama'];
            }
        }

        return '';
    }

    /**
     * @return array{nomor: array{id: int, nama: string, kategori: string, kelompok_umur_id: int, tidak_dilombakan: bool}|null, galat: string|null}
     */
    private function cariNomor(string $isian, int $kuId, string $kategori): array
    {
        $calon = array_values(array_filter($this->nomor ?? [], static fn (array $n): bool => $n['kelompok_umur_id'] === $kuId && $n['kategori'] === $kategori));
        $sebut = (NomorLombaModel::KATEGORI[$kategori] ?? $kategori) . ' ' . $this->namaKu($kuId);

        if ($calon === []) {
            return ['nomor' => null, 'galat' => $this->namaKu($kuId) . ' tidak punya nomor ' . (NomorLombaModel::KATEGORI[$kategori] ?? $kategori) . '. Periksa kolom Putra/Putri dan KU.'];
        }

        $rapat = self::rapatNomor($isian);
        $cocok = array_values(array_filter($calon, static fn (array $n): bool => self::rapatNomor($n['nama']) === $rapat));

        if ($cocok === [] && strlen($rapat) >= 3) {
            $cocok = array_values(array_filter($calon, static function (array $n) use ($rapat): bool {
                $nama = self::rapatNomor($n['nama']);

                return str_contains($nama, $rapat) || str_contains($rapat, $nama);
            }));
        }

        if (count($cocok) !== 1) {
            $daftar = implode(', ', array_column($calon, 'nama'));

            return ['nomor' => null, 'galat' => $cocok === []
                ? 'Nomor lomba "' . $isian . '" tidak ada di ' . $sebut . '. Nomor yang ada: ' . $daftar . '.'
                : 'Nomor lomba "' . $isian . '" cocok dengan lebih dari satu nomor di ' . $sebut . ' (' . implode(', ', array_column($cocok, 'nama')) . '). Tulis nama lengkapnya.'];
        }

        if ($cocok[0]['tidak_dilombakan']) {
            return ['nomor' => null, 'galat' => $cocok[0]['nama'] . ' ' . $sebut . ' ditandai tidak dilombakan. Ubah dulu di Pengaturan > Nomor lomba bila ternyata dilombakan.'];
        }

        return ['nomor' => $cocok[0], 'galat' => null];
    }

    /**
     * Babak berjenis `$jenis` di nomor itu: `id` dan data lamanya, `id` null
     * bila belum ada (akan dibuat), atau `galat` bila ada lebih dari satu.
     *
     * @return array{id: int|null, lama: array{id: int, nama: string, final: bool, tanggal: string|null, jam: string|null, jam_seri: array<int, string>}|null}|array{galat: string}
     */
    private function cariBabak(int $nomorId, string $jenis): array
    {
        $daftar = $this->babak[$nomorId] ?? [];
        $rapat  = static fn (string $nama): string => (string) preg_replace('/[^a-z]/', '', mb_strtolower($nama));
        $tepat  = array_values(array_filter($daftar, static fn (array $b): bool => $rapat($b['nama']) === $rapat($jenis)));

        if (count($tepat) === 1) {
            return ['id' => $tepat[0]['id'], 'lama' => $tepat[0]];
        }

        $sejenis = array_values(array_filter($daftar, static fn (array $b): bool => HasilLomba::jenisBabak($b['nama']) === $jenis || ($jenis === 'Final' && $b['final'])));

        if (count($sejenis) === 1) {
            return ['id' => $sejenis[0]['id'], 'lama' => $sejenis[0]];
        }

        if ($sejenis === []) {
            return ['id' => null, 'lama' => null];
        }

        return ['galat' => 'Nomor ini punya beberapa babak ' . $jenis . ' (' . implode(', ', array_column($sejenis, 'nama')) . '). Isi jadwalnya satu per satu di halaman Jadwal pertandingan.'];
    }
}
