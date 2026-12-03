<?php

namespace App\Libraries\Hasil;

use CodeIgniter\Database\BaseConnection;
use JsonException;
use RuntimeException;
use Throwable;

/**
 * Jadwal bawaan Seri 2 dari `data/jadwal/jadwal-seri-2.json` (F13-04,
 * K218–K221), dipasang `php spark jadwal:awal`.
 *
 * Isi berkas: per hari `tanggal`, `sesi` (keterangan, jam), dan `baris`
 * berurutan seperti gambar panitia:
 *
 * - babak: `acara`, `jam`, `ku`, `nomor`, `kategori` (daftar; dua untuk
 *   baris Pa/Pi = dua babak bernomor acara dan jam sama), `babak`;
 *   `seri: 2` = jam seri 2 babak yang sama (nomor acaranya tidak dipakai);
 * - komponen Trilomba: seperti babak ditambah `komponen` (60 m, Lompat Jauh,
 *   Tolak Peluru); babak Final Trilomba memakai hari, jam, dan nomor acara
 *   komponen pertamanya;
 * - `{"jenis": "upp", "jam", "nomor": [{ku, nomor, kategori}], "teks"}` dan
 *   `{"jenis": "ishoma", "jam": null}`.
 *
 * Aman diulang: babak dicocokkan seperti Excel panitia
 * (`ImporJadwal::cocokkan()`), yang belum ada dibuat, yang sudah ada diubah
 * hari, jam, jam seri, dan nomor acaranya (lokasi tetap). Babak yang sudah
 * punya hasil atau daftar serinya dikunci tidak diubah dan dilaporkan.
 * Nomor acara 101–184 yang dipakai babak atau komponen lain dilepas dan
 * dilaporkan. Sesi dan butir di hari-hari berkas diganti isi berkas.
 * Semua dalam satu transaksi.
 *
 *     $bawaan  = new JadwalBawaan();
 *     $rencana = $bawaan->rencana();   // ringkasan sebelum dipasang
 *     $hasil   = $bawaan->pasang();
 */
final class JadwalBawaan
{
    public const BERKAS = 'data/jadwal/jadwal-seri-2.json';

    private BaseConnection $db;

    private ?array $data = null;

    public function __construct(?BaseConnection $db = null, private readonly ?string $berkas = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Isi berkas yang sudah dibaca.
     *
     * @return array{hari: list<array{tanggal: string, sesi: list<array{keterangan: string, jam: string}>, baris: list<array<string, mixed>>}>}
     *
     * @throws RuntimeException bila berkas tidak ada atau rusak
     */
    public function data(): array
    {
        if ($this->data !== null) {
            return $this->data;
        }

        $jalur = $this->berkas ?? ROOTPATH . self::BERKAS;
        $teks  = is_file($jalur) ? file_get_contents($jalur) : false;

        if ($teks === false) {
            throw new RuntimeException('Berkas jadwal bawaan ' . $jalur . ' tidak ada.');
        }

        try {
            $data = json_decode($teks, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Berkas jadwal bawaan rusak: ' . $e->getMessage(), 0, $e);
        }

        if (! is_array($data) || ! is_array($data['hari'] ?? null)) {
            throw new RuntimeException('Berkas jadwal bawaan tidak berisi daftar hari.');
        }

        return $this->data = $data;
    }

    /**
     * Rencana pemasangan tanpa mengubah apa pun.
     *
     * @return array{baris: int, acara: int, babak: array<int|string, array<string, mixed>>, butir: list<array<string, mixed>>, sesi: list<array<string, mixed>>, dilewati: list<string>, peringatan: list<string>, acara_dilepas: list<string>, babak_baru: int, babak_diubah: int, babak_sama: int}
     */
    public function rencana(): array
    {
        $impor    = new ImporJadwal($this->db);
        $semua    = [];
        $babak    = [];
        $komponen = [];
        $butir    = [];
        $sesi     = [];
        $lewati   = [];
        $awas     = [];
        $baris    = 0;
        $acara    = 0;

        foreach ((new JadwalPertandingan($this->db))->semua() as $b) {
            $semua[$b['id']] = $b;
        }

        foreach ($this->data()['hari'] as $hari) {
            $tanggal = (string) $hari['tanggal'];

            foreach ($hari['sesi'] ?? [] as $s) {
                $sesi[] = ['tanggal' => $tanggal, 'keterangan' => (string) ($s['keterangan'] ?? ''), 'jam_mulai' => $s['jam'] . ':00'];
            }

            foreach ($hari['baris'] as $r) {
                $baris++;
                $jenis = (string) ($r['jenis'] ?? 'babak');
                $acara += isset($r['acara']) ? 1 : 0;

                if ($jenis === 'upp' || $jenis === 'ishoma') {
                    $nomor = [];

                    foreach ($r['nomor'] ?? [] as $n) {
                        foreach ((array) $n['kategori'] as $kategori) {
                            $cocok = $impor->cocokkan((string) $n['ku'], (string) $n['nomor'], (string) $kategori);

                            if ($cocok['nomor'] === null) {
                                $awas[] = 'UPP ' . $tanggal . ' ' . $r['jam'] . ': ' . $cocok['galat'];
                            } else {
                                $nomor[] = $cocok['nomor']['id'];
                            }
                        }
                    }

                    $butir[] = [
                        'jenis'   => $jenis,
                        'tanggal' => $tanggal,
                        'jam'     => $r['jam'] === null ? null : $r['jam'] . ':00',
                        'teks'    => trim((string) ($r['teks'] ?? '')) === '' ? null : trim((string) $r['teks']),
                        'nomor'   => $nomor === [] ? null : json_encode(array_values(array_unique($nomor)), JSON_THROW_ON_ERROR),
                    ];

                    continue;
                }

                foreach ((array) $r['kategori'] as $kategori) {
                    $label = $r['nomor'] . ' ' . $kategori . ' ' . $r['ku'] . ' ' . $r['babak'] . ' (Acara ' . $r['acara'] . ')';
                    $cocok = $impor->cocokkan((string) $r['ku'], (string) $r['nomor'], (string) $kategori, (string) $r['babak']);

                    if ($cocok['galat'] !== null) {
                        $lewati[] = $label . ': ' . $cocok['galat'];

                        continue;
                    }

                    $kunci = $cocok['nomor']['id'] . '|' . $r['babak'];
                    $babak[$kunci] ??= [
                        'kunci'    => $kunci,
                        'id'       => $cocok['babak']['id'],
                        'nomor_id' => $cocok['nomor']['id'],
                        'jenis'    => (string) $r['babak'],
                        'label'    => $r['nomor'] . ' ' . $kategori . ' ' . $r['ku'] . ' ' . $r['babak'],
                        'tanggal'  => null,
                        'jam'      => null,
                        'acara'    => null,
                        'jam_seri' => [],
                    ];

                    if (isset($r['komponen'])) {
                        $komponen[$kunci][] = ['tanggal' => $tanggal, 'jam' => $r['jam'] . ':00', 'nomor_acara' => (int) $r['acara'], 'komponen' => (string) $r['komponen']];

                        continue;
                    }

                    if ((int) ($r['seri'] ?? 1) > 1) {
                        $babak[$kunci]['jam_seri'][(int) $r['seri']] = (string) $r['jam'];
                        $awas[] = 'Acara ' . $r['acara'] . ' (' . $tanggal . ' ' . $r['jam'] . ') dipasang sebagai heat ' . $r['seri'] . ' ' . $babak[$kunci]['label'] . '; nomor acaranya tidak dipakai.';

                        continue;
                    }

                    $babak[$kunci]['tanggal'] = $tanggal;
                    $babak[$kunci]['jam']     = $r['jam'] . ':00';
                    $babak[$kunci]['acara']   = (int) $r['acara'];
                }
            }
        }

        // Babak Trilomba: hari, jam, dan nomor acara komponen pertamanya.
        foreach ($komponen as $kunci => $daftar) {
            usort($daftar, static fn (array $a, array $b): int => $a['nomor_acara'] <=> $b['nomor_acara']);
            $babak[$kunci]['tanggal'] ??= $daftar[0]['tanggal'];
            $babak[$kunci]['jam']     ??= $daftar[0]['jam'];
            $babak[$kunci]['acara']   ??= $daftar[0]['nomor_acara'];
            $babak[$kunci]['komponen'] = $daftar;
        }

        $kunciLama = $this->kunciBabak(array_values(array_filter(array_column($babak, 'id'))));
        $jumlah    = ['babak_baru' => 0, 'babak_diubah' => 0, 'babak_sama' => 0];

        foreach ($babak as $kunci => $b) {
            if ($b['jam_seri'] !== []) {
                $b['jam_seri'][1] = substr((string) $b['jam'], 0, 5);
                ksort($b['jam_seri']);
            }

            $babak[$kunci]['jam_seri'] = $b['jam_seri'];

            if ($b['id'] === null) {
                $jumlah['babak_baru']++;

                continue;
            }

            if (isset($kunciLama[$b['id']])) {
                $lewati[]                    = $b['label'] . ': ' . $kunciLama[$b['id']] . ', jadwalnya tidak diubah.';
                $babak[$kunci]['dilewati'] = true;

                continue;
            }

            $lama = $semua[$b['id']] ?? null;
            $sama = $lama !== null && $lama['tanggal'] === $b['tanggal'] && $lama['jam'] === substr((string) $b['jam'], 0, 5)
                && $lama['nomor_acara'] === $b['acara'] && $lama['jam_seri'] === $babak[$kunci]['jam_seri'];
            $jumlah[$sama ? 'babak_sama' : 'babak_diubah']++;
        }

        // Komponen ikut butir; urut tanggal lalu jam.
        foreach ($babak as $b) {
            foreach ($b['komponen'] ?? [] as $k) {
                $butir[] = ['jenis' => 'komponen', 'kunci_babak' => $b['kunci'], 'babak_id' => $b['id']] + $k;
            }
        }

        return [
            'baris'         => $baris,
            'acara'         => $acara,
            'babak'         => $babak,
            'butir'         => $butir,
            'sesi'          => $sesi,
            'dilewati'      => $lewati,
            'peringatan'    => $awas,
            'acara_dilepas' => $this->acaraDilepas($babak),
        ] + $jumlah;
    }

    /**
     * Pasang jadwal bawaan.
     *
     * @return array<string, mixed> `rencana()` setelah dipasang, ditambah `babak_dibuat`
     *
     * @throws RuntimeException bila basis data gagal menyimpan; tidak ada yang berubah
     */
    public function pasang(): array
    {
        $rencana    = $this->rencana();
        $hasilLomba = new HasilLomba($this->db);
        $sekarang   = date('Y-m-d H:i:s');
        $tanggal    = array_values(array_unique(array_column($this->data()['hari'], 'tanggal')));
        $dibuat     = 0;

        $this->db->transBegin();

        try {
            // Babak baru dibuat urut Penyisihan, Semi final, Final; babak pertama nomornya berisi semua peserta.
            $baru = array_filter($rencana['babak'], static fn (array $b): bool => $b['id'] === null);
            uasort($baru, static fn (array $a, array $b): int => [$a['nomor_id'], array_search($a['jenis'], HasilLomba::JENIS_BABAK, true)] <=> [$b['nomor_id'], array_search($b['jenis'], HasilLomba::JENIS_BABAK, true)]);
            $punya = [];

            foreach ($baru as $kunci => $b) {
                $isi    = isset($punya[$b['nomor_id']]) || $this->db->table('babak')->where('nomor_lomba_id', $b['nomor_id'])->countAllResults() > 0 ? 'kosong' : 'semua';
                $tambah = $hasilLomba->tambahBabak($b['nomor_id'], $b['jenis'], $b['jenis'] === 'Final', $isi);

                if (! isset($tambah['id'])) {
                    throw new RuntimeException('Babak ' . $b['label'] . ' belum bisa dibuat: ' . implode(' ', $tambah['galat'] ?? []));
                }

                $rencana['babak'][$kunci]['id'] = $tambah['id'];
                $punya[$b['nomor_id']]           = true;
                $dibuat++;
            }

            $dipasang = array_filter($rencana['babak'], static fn (array $b): bool => ! ($b['dilewati'] ?? false));
            $idPasang = array_map('intval', array_column($dipasang, 'id'));
            $acara    = array_values(array_filter(array_column($dipasang, 'acara')));

            foreach ($rencana['butir'] as $u) {
                if ($u['jenis'] === 'komponen') {
                    $acara[] = $u['nomor_acara'];
                }
            }

            // Lepas nomor acara yang dipakai babak lain dan komponen di hari lain.
            if ($acara !== []) {
                $lepas = $this->db->table('babak')->whereIn('nomor_acara', $acara);

                if ($idPasang !== []) {
                    $lepas->whereNotIn('id', $idPasang);
                }

                $lepas->update(['nomor_acara' => null, 'diubah_pada' => $sekarang]);
                $this->db->table('butir_jadwal')->whereIn('nomor_acara', $acara)->whereNotIn('tanggal', $tanggal)->update(['nomor_acara' => null, 'diubah_pada' => $sekarang]);
            }

            foreach ($dipasang as $b) {
                if (! $this->db->table('babak')->where('id', $b['id'])->update([
                    'tanggal'     => $b['tanggal'],
                    'jam_mulai'   => $b['jam'],
                    'jam_seri'    => JadwalPertandingan::tulisJamSeri($b['jam_seri']),
                    'nomor_acara' => $b['acara'],
                    'diubah_pada' => $sekarang,
                ])) {
                    throw new RuntimeException('Jadwal babak ' . $b['label'] . ' gagal disimpan.');
                }
            }

            $this->db->table('sesi_lomba')->whereIn('tanggal', $tanggal)->delete();
            $this->db->table('butir_jadwal')->whereIn('tanggal', $tanggal)->delete();

            foreach ($rencana['sesi'] as $s) {
                if (! $this->db->table('sesi_lomba')->insert($s + ['dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang])) {
                    throw new RuntimeException('Sesi ' . $s['tanggal'] . ' gagal disimpan.');
                }
            }

            foreach ($rencana['butir'] as $u) {
                $data = ['jenis' => $u['jenis'], 'tanggal' => $u['tanggal'], 'jam' => $u['jam'], 'nomor_acara' => null, 'babak_id' => null, 'komponen' => null, 'teks' => null, 'nomor' => null];

                if ($u['jenis'] === 'komponen') {
                    $data['babak_id']    = $rencana['babak'][$u['kunci_babak']]['id'];
                    $data['komponen']    = $u['komponen'];
                    $data['nomor_acara'] = $u['nomor_acara'];
                } else {
                    $data['teks']  = $u['teks'];
                    $data['nomor'] = $u['nomor'];
                }

                if (! $this->db->table('butir_jadwal')->insert($data + ['dibuat_pada' => $sekarang, 'diubah_pada' => $sekarang])) {
                    throw new RuntimeException('Butir jadwal ' . $u['tanggal'] . ' gagal disimpan.');
                }
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return $rencana + ['babak_dibuat' => $dibuat];
    }

    /**
     * Apakah jadwal masih kosong (tidak ada babak berhari, sesi, maupun butir)?
     * Dipakai `pembaruan:periksa` untuk menyarankan `jadwal:awal`.
     */
    public static function jadwalKosong(BaseConnection $db): bool
    {
        return $db->table('babak')->where('tanggal IS NOT NULL', null, false)->countAllResults() === 0
            && $db->table('sesi_lomba')->countAllResults() === 0
            && $db->table('butir_jadwal')->countAllResults() === 0;
    }

    /**
     * Alasan babak tidak boleh diubah: sudah ada hasil, atau daftar seri dikunci.
     *
     * @param list<int> $id
     *
     * @return array<int, string>
     */
    private function kunciBabak(array $id): array
    {
        if ($id === []) {
            return [];
        }

        $alasan = [];

        foreach ($this->db->table('babak')->select('id')->whereIn('id', $id)->where('seri_dikunci_pada IS NOT NULL', null, false)->get()->getResultArray() as $b) {
            $alasan[(int) $b['id']] = 'daftar heat sudah dikunci';
        }

        foreach ($this->db->table('hasil')->select('babak_id')->whereIn('babak_id', $id)
            ->groupStart()->where('prestasi IS NOT NULL', null, false)->orWhere('keterangan IS NOT NULL', null, false)->groupEnd()
            ->groupBy('babak_id')->get()->getResultArray() as $h) {
            $alasan[(int) $h['babak_id']] = 'sudah ada hasil';
        }

        return $alasan;
    }

    /**
     * Babak dan komponen lain yang nomor acaranya akan dilepas.
     *
     * @param array<int|string, array<string, mixed>> $babak
     *
     * @return list<string>
     */
    private function acaraDilepas(array $babak): array
    {
        $acara = [];
        $id    = [];

        foreach ($babak as $b) {
            if ($b['dilewati'] ?? false) {
                continue;
            }

            if ($b['acara'] !== null) {
                $acara[] = $b['acara'];
            }

            foreach ($b['komponen'] ?? [] as $k) {
                $acara[] = $k['nomor_acara'];
            }

            if ($b['id'] !== null) {
                $id[] = (int) $b['id'];
            }
        }

        if ($acara === []) {
            return [];
        }

        $hasil = [];
        $kueri = $this->db->table('babak b')
            ->select('b.nomor_acara, b.nama AS babak, nl.nama, nl.kategori, ku.nama AS ku')
            ->join('nomor_lomba nl', 'nl.id = b.nomor_lomba_id')
            ->join('kelompok_umur ku', 'ku.id = nl.kelompok_umur_id')
            ->whereIn('b.nomor_acara', $acara);

        if ($id !== []) {
            $kueri->whereNotIn('b.id', $id);
        }

        foreach ($kueri->orderBy('b.nomor_acara')->get()->getResultArray() as $b) {
            $hasil[] = 'Acara ' . $b['nomor_acara'] . ' ' . $b['nama'] . ' ' . $b['kategori'] . ' ' . $b['ku'] . ' ' . $b['babak'];
        }

        $tanggal = array_column($this->data()['hari'], 'tanggal');

        foreach ($this->db->table('butir_jadwal')->select('nomor_acara, tanggal, komponen')->whereIn('nomor_acara', $acara)->whereNotIn('tanggal', $tanggal)->get()->getResultArray() as $u) {
            $hasil[] = 'Acara ' . $u['nomor_acara'] . ' komponen ' . $u['komponen'] . ' ' . $u['tanggal'];
        }

        return $hasil;
    }
}
