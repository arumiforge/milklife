<?php

namespace App\Libraries\Hasil;

use App\Libraries\Panel\RiwayatAdmin;
use CodeIgniter\Database\BaseConnection;
use JsonException;
use RuntimeException;
use Throwable;

/**
 * Jadwal bawaan Seri 2 dari `data/jadwal/jadwal-seri-2.json` (F13-04,
 * K218–K221), dipasang `php spark jadwal:awal`.
 *
 * Isi berkas: per hari `tanggal`, `sesi` (keterangan, jam), dan `baris`
 * urut jam, lalu urutan baris berkas FIKS bila jamnya sama; kode ikut urutan
 * itu (K284, F15-20):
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
 * Nomor acara 101–187 yang dipakai babak atau komponen lain dilepas dan
 * dilaporkan. Sesi dan butir di hari-hari berkas diganti isi berkas.
 * Semua dalam satu transaksi.
 *
 * Timpa (`$timpa`, `jadwal:awal --timpa`, F15-08, K271, K275): babak yang
 * daftar heatnya dikunci atau punya hasil uji coba tetap mendapat tanggal,
 * jam, jam heat, dan kode baru; daftar heat dan hasilnya tidak disentuh.
 * Nomor yang mendapat babak pertama baru (misalnya Penyisihan di depan
 * Final yang sudah berisi peserta) **berubah struktur** (`rencana()['struktur']`):
 * bila disetujui, peserta babak pertama lama dipindah ke babak pertama baru,
 * lalu babak lama menjadi babak lanjutan kosong (hasil uji coba dan daftar
 * heatnya dihapus, kuncinya dibuka); bila ditolak, babak baru tidak dibuat
 * dan babak lama tidak diubah. Penimpaan dicatat di Riwayat admin.
 *
 * Babak nomor yang hasilnya sudah terbit tidak pernah diubah, termasuk
 * kodenya, dan selalu dilaporkan.
 *
 *     $bawaan  = new JadwalBawaan();
 *     $rencana = $bawaan->rencana();   // ringkasan sebelum dipasang
 *     $hasil   = $bawaan->pasang();
 *
 *     $rencana = $bawaan->rencana(true);         // dengan babak berubah struktur
 *     $hasil   = $bawaan->pasang(true, [12]);    // hanya nomor 12 yang disetujui dipindah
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
     * `$timpa`: babak yang dikunci atau punya hasil uji coba ikut diubah
     * jadwalnya (`ditimpa`), dan nomor yang mendapat babak pertama baru
     * dilaporkan di `struktur` (selain nomor yang hasilnya terbit).
     *
     * @return array{baris: int, acara: int, babak: array<int|string, array<string, mixed>>, butir: list<array<string, mixed>>, sesi: list<array<string, mixed>>, dilewati: list<string>, peringatan: list<string>, acara_dilepas: list<string>, babak_baru: int, babak_diubah: int, babak_sama: int, ditimpa: list<string>, struktur: list<array{nomor_id: int, baru: string, jenis: string, lama: int, label_baru: string, label_lama: string, peserta: int, dikunci: bool, hasil: int}>, upp_salah: list<string>}
     */
    public function rencana(bool $timpa = false): array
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
                    $label = $r['nomor'] . ' ' . $kategori . ' ' . $r['ku'] . ' ' . $r['babak'] . ' (Kode ' . $r['acara'] . ')';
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
                        'nomor'    => $r['nomor'] . ' ' . $kategori . ' ' . $r['ku'],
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
                        $awas[] = 'Kode ' . $r['acara'] . ' (' . $tanggal . ' ' . $r['jam'] . ') dipasang sebagai heat ' . $r['seri'] . ' ' . $babak[$kunci]['label'] . '; kodenya tidak dipakai.';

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

        $isiLama   = $this->isiBabak(array_values(array_filter(array_column($babak, 'id'))));
        $kunciLama = array_filter(array_map(self::alasanKunci(...), $isiLama));
        $struktur  = $timpa ? $this->struktur($babak, $lewati) : [];
        $lamaPindah = array_column($struktur, 'lama');
        $ditimpa   = [];
        $jumlah    = ['babak_baru' => 0, 'babak_diubah' => 0, 'babak_sama' => 0];

        foreach ($babak as $kunci => $b) {
            if ($b['jam_seri'] !== []) {
                $b['jam_seri'][1] = substr((string) $b['jam'], 0, 5);
                ksort($b['jam_seri']);
            }

            $babak[$kunci]['jam_seri'] = $b['jam_seri'];

            if ($b['dilewati'] ?? false) {
                continue;
            }

            if ($b['id'] === null) {
                $jumlah['babak_baru']++;

                continue;
            }

            if (isset($kunciLama[$b['id']]) && (! $timpa || $isiLama[$b['id']]['terbit'])) {
                $lewati[]                    = $b['label'] . ': ' . $kunciLama[$b['id']] . ', jadwalnya tidak diubah.';
                $babak[$kunci]['dilewati'] = true;

                continue;
            }

            if (isset($kunciLama[$b['id']]) && ! in_array((int) $b['id'], $lamaPindah, true)) {
                $ditimpa[] = $b['label'] . ': ' . self::uraiIsi($isiLama[$b['id']]) . '.';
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

        // UPP hanya untuk nomor yang lombanya sudah selesai (K289).
        $jadwal = [];
        $nama   = [];

        foreach ($babak as $b) {
            $nama[$b['nomor_id']] = $b['nomor'];
            $jadwal[] = ['nomor_id' => $b['nomor_id'], 'tanggal' => $b['tanggal'], 'jam' => $b['jam']];

            foreach ($b['jam_seri'] as $jam) {
                $jadwal[] = ['nomor_id' => $b['nomor_id'], 'tanggal' => $b['tanggal'], 'jam' => (string) $jam];
            }

            foreach ($b['komponen'] ?? [] as $k) {
                $jadwal[] = ['nomor_id' => $b['nomor_id'], 'tanggal' => $k['tanggal'], 'jam' => $k['jam']];
            }
        }

        $terakhir = ButirJadwal::lombaTerakhir($jadwal);
        $uppSalah = [];
        // Satu nomor hanya di satu UPP (K293).
        $pemilik  = [];

        foreach ($butir as $i => $u) {
            if ($u['jenis'] !== 'upp' || $u['nomor'] === null) {
                continue;
            }

            $upp = ['id' => -1 - $i, 'tanggal' => $u['tanggal'], 'jam' => $u['jam'], 'nomor' => array_map('intval', (array) json_decode((string) $u['nomor'], true))];

            foreach (ButirJadwal::nomorBelumDilombakan($upp, $terakhir) as $l) {
                $uppSalah[] = ButirJadwal::pesanBelumDilombakan($upp, $nama[$l['nomor_id']], $l);
            }

            foreach (ButirJadwal::nomorGanda($upp, $pemilik) as $g) {
                $uppSalah[] = ButirJadwal::labelUpp($upp) . ': ' . ButirJadwal::pesanGanda($nama[$g['nomor_id']] ?? 'Nomor ini', $g['upp']);
            }

            $pemilik += ButirJadwal::pemilikUpp([$upp]);
        }

        return [
            'baris'         => $baris,
            'acara'         => $acara,
            'babak'         => $babak,
            'butir'         => $butir,
            'sesi'          => $sesi,
            'dilewati'      => $lewati,
            'peringatan'    => array_merge($awas, $this->acaraTerbit($babak)),
            'acara_dilepas' => $this->acaraDilepas($babak),
            'ditimpa'       => $ditimpa,
            'struktur'      => $struktur,
            'upp_salah'     => $uppSalah,
        ] + $jumlah;
    }

    /**
     * Pasang jadwal bawaan.
     *
     * `$timpa` seperti `rencana()`. `$setuju`: id nomor di `rencana(true)['struktur']`
     * yang pesertanya boleh dipindah ke babak pertama baru; `null` = semua.
     * Nomor yang tidak disetujui dilewati (babak baru tidak dibuat, babak
     * lama tidak diubah) dan disebut di `ditolak`.
     *
     * @param list<int>|null $setuju
     *
     * @return array<string, mixed> `rencana()` setelah dipasang, ditambah `babak_dibuat`, `dipindah`, dan `ditolak`
     *
     * @throws RuntimeException bila basis data gagal menyimpan; tidak ada yang berubah
     */
    public function pasang(bool $timpa = false, ?array $setuju = null): array
    {
        $rencana    = $this->rencana($timpa);

        if ($rencana['upp_salah'] !== []) {
            throw new RuntimeException('Berkas jadwal memuat UPP yang salah: ' . implode(' ', $rencana['upp_salah']));
        }

        $hasilLomba = new HasilLomba($this->db);
        $sekarang   = date('Y-m-d H:i:s');
        $tanggal    = array_values(array_unique(array_column($this->data()['hari'], 'tanggal')));
        $dibuat     = 0;
        $pindah     = [];
        $dipindah   = [];
        $ditolak    = [];

        foreach ($rencana['struktur'] as $s) {
            if ($setuju === null || in_array($s['nomor_id'], $setuju, true)) {
                $pindah[$s['baru']] = $s;

                continue;
            }

            // Ditolak: babak baru nomor ini tidak dibuat dan babak lamanya tidak diubah.
            foreach ($rencana['babak'] as $kunci => $b) {
                if ($b['nomor_id'] === $s['nomor_id'] && ($b['id'] === null || (int) $b['id'] === $s['lama'])) {
                    $rencana['babak'][$kunci]['dilewati'] = true;
                }
            }

            $ditolak[] = $s['label_lama'] . ': tidak disetujui, ' . $s['label_baru'] . ' tidak dibuat dan ' . $s['label_lama'] . ' tidak diubah.';
        }

        $this->db->transBegin();

        try {
            // Babak baru dibuat urut Penyisihan, Semi final, Final; babak pertama nomornya berisi semua peserta.
            $baru = array_filter($rencana['babak'], static fn (array $b): bool => $b['id'] === null && ! ($b['dilewati'] ?? false));
            uasort($baru, static fn (array $a, array $b): int => [$a['nomor_id'], array_search($a['jenis'], HasilLomba::JENIS_BABAK, true)] <=> [$b['nomor_id'], array_search($b['jenis'], HasilLomba::JENIS_BABAK, true)]);
            $punya = [];

            foreach ($baru as $kunci => $b) {
                if (isset($pindah[$kunci])) {
                    $tambah     = ['id' => $this->pindahPeserta($hasilLomba, $pindah[$kunci], $sekarang)];
                    $dipindah[] = $pindah[$kunci];
                } else {
                    $isi    = isset($punya[$b['nomor_id']]) || $this->db->table('babak')->where('nomor_lomba_id', $b['nomor_id'])->countAllResults() > 0 ? 'kosong' : 'semua';
                    $tambah = $hasilLomba->tambahBabak($b['nomor_id'], $b['jenis'], $b['jenis'] === 'Final', $isi);
                }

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

            // Lepas nomor acara yang dipakai babak lain dan komponen di hari lain; babak nomor terbit tetap.
            if ($acara !== []) {
                $lepas = $this->db->table('babak')->whereIn('nomor_acara', $acara);

                if ($idPasang !== []) {
                    $lepas->whereNotIn('id', $idPasang);
                }

                if (($terbit = $this->nomorTerbit()) !== []) {
                    $lepas->whereNotIn('nomor_lomba_id', $terbit);
                }

                $lepas->update(['nomor_acara' => null, 'diubah_pada' => $sekarang]);
                $this->db->table('butir_jadwal')->whereIn('nomor_acara', $acara)->whereNotIn('tanggal', $tanggal)->update(['nomor_acara' => null, 'diubah_pada' => $sekarang]);
            }

            // Kode babak yang dipasang dikosongkan dulu (kode sementara), lalu
            // diberi kode baru: kode yang bertukar (F15-20, K284, misalnya 108 dan
            // 110) tidak pernah dipakai dua babak sekaligus, juga bila kode kelak
            // dijaga unik. Masih di dalam satu transaksi.
            if ($idPasang !== []) {
                $this->db->table('babak')->whereIn('id', $idPasang)->where('nomor_acara IS NOT NULL', null, false)->update(['nomor_acara' => null]);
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

            if ($timpa) {
                (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::TIMPA_JADWAL, self::kalimatRiwayat($rencana, $dibuat, $dipindah, $ditolak));
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        return $rencana + ['babak_dibuat' => $dibuat, 'dipindah' => $dipindah, 'ditolak' => $ditolak];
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
     * Isi babak yang sudah ada: banyak peserta, daftar heat dikunci, banyak
     * hasil (prestasi atau keterangan terisi), dan hasil nomornya terbit.
     *
     * @param list<int> $id
     *
     * @return array<int, array{peserta: int, dikunci: bool, hasil: int, terbit: bool}>
     */
    private function isiBabak(array $id): array
    {
        if ($id === []) {
            return [];
        }

        $isi = [];

        foreach ($this->db->table('babak b')->select('b.id, b.seri_dikunci_pada, nl.hasil_terbit_pada')
            ->join('nomor_lomba nl', 'nl.id = b.nomor_lomba_id')->whereIn('b.id', $id)->get()->getResultArray() as $b) {
            $isi[(int) $b['id']] = ['peserta' => 0, 'dikunci' => $b['seri_dikunci_pada'] !== null, 'hasil' => 0, 'terbit' => $b['hasil_terbit_pada'] !== null];
        }

        foreach ($this->db->table('hasil')
            ->select('babak_id, COUNT(*) AS peserta, SUM(prestasi IS NOT NULL OR keterangan IS NOT NULL) AS hasil', false)
            ->whereIn('babak_id', $id)->groupBy('babak_id')->get()->getResultArray() as $h) {
            $isi[(int) $h['babak_id']]['peserta'] = (int) $h['peserta'];
            $isi[(int) $h['babak_id']]['hasil']   = (int) $h['hasil'];
        }

        return $isi;
    }

    /**
     * Alasan babak tidak diubah tanpa timpa: hasil terbit, sudah ada hasil,
     * atau daftar heat dikunci; kosong bila boleh diubah.
     *
     * @param array{peserta: int, dikunci: bool, hasil: int, terbit: bool} $isi
     */
    private static function alasanKunci(array $isi): string
    {
        return match (true) {
            $isi['terbit']    => 'hasil sudah terbit',
            $isi['hasil'] > 0 => 'sudah ada hasil',
            $isi['dikunci']   => 'daftar heat sudah dikunci',
            default           => '',
        };
    }

    /**
     * Isi babak untuk laporan, misalnya "12 peserta, daftar heat dikunci, 3 hasil uji coba".
     *
     * @param array{peserta: int, dikunci: bool, hasil: int, ...} $isi
     */
    public static function uraiIsi(array $isi): string
    {
        return $isi['peserta'] . ' peserta'
            . ($isi['dikunci'] ? ', daftar heat dikunci' : '')
            . ($isi['hasil'] > 0 ? ', ' . $isi['hasil'] . ' hasil uji coba' : '');
    }

    /**
     * Nomor yang mendapat babak pertama baru (F15-08): nomor itu sudah punya
     * babak, dan babak baru di berkas berjenis lebih awal dari semua babak
     * lamanya (misalnya Penyisihan di depan Final). Nomor yang hasilnya
     * terbit tidak ikut: babak barunya ditandai dilewati dan dilaporkan.
     *
     * @param array<int|string, array<string, mixed>> $babak  rencana babak; babak dilewati ditandai
     * @param list<string>                            $lewati laporan dilewati
     *
     * @return list<array{nomor_id: int, baru: string, jenis: string, lama: int, label_baru: string, label_lama: string, peserta: int, dikunci: bool, hasil: int}>
     */
    private function struktur(array &$babak, array &$lewati): array
    {
        $urut    = array_flip(HasilLomba::JENIS_BABAK);
        $pertama = [];

        foreach ($babak as $kunci => $b) {
            if ($b['id'] === null && (! isset($pertama[$b['nomor_id']]) || $urut[$b['jenis']] < $urut[$babak[$pertama[$b['nomor_id']]]['jenis']])) {
                $pertama[$b['nomor_id']] = $kunci;
            }
        }

        if ($pertama === []) {
            return [];
        }

        $lama = [];

        foreach ($this->db->table('babak')->select('id, nomor_lomba_id, nama')->whereIn('nomor_lomba_id', array_keys($pertama))
            ->orderBy('final')->orderBy('urutan')->orderBy('id')->get()->getResultArray() as $b) {
            $lama[(int) $b['nomor_lomba_id']][] = ['id' => (int) $b['id'], 'nama' => (string) $b['nama'], 'jenis' => HasilLomba::jenisBabak((string) $b['nama'])];
        }

        $hasil = [];

        foreach ($pertama as $nomorId => $kunci) {
            $ada = $lama[$nomorId] ?? [];

            // Nama babak lama yang tidak dikenal (misalnya "Heat 1") dianggap babak pertama.
            if ($ada === [] || min(array_map(static fn (array $b): int => $b['jenis'] === null ? -1 : $urut[$b['jenis']], $ada)) <= $urut[$babak[$kunci]['jenis']]) {
                continue;
            }

            $isi = $this->isiBabak([$ada[0]['id']])[$ada[0]['id']];
            $s   = [
                'nomor_id'   => (int) $nomorId,
                'baru'       => (string) $kunci,
                'jenis'      => (string) $babak[$kunci]['jenis'],
                'lama'       => $ada[0]['id'],
                'label_baru' => $babak[$kunci]['label'],
                'label_lama' => $babak[$kunci]['nomor'] . ' ' . $ada[0]['nama'],
            ] + array_diff_key($isi, ['terbit' => true]);

            if ($isi['terbit']) {
                foreach ($babak as $k => $b) {
                    if ($b['nomor_id'] === $nomorId && $b['id'] === null) {
                        $babak[$k]['dilewati'] = true;
                    }
                }

                $lewati[] = $s['label_baru'] . ': hasil nomor ini sudah terbit, babak ini tidak dibuat.';

                continue;
            }

            $hasil[] = $s;
        }

        return $hasil;
    }

    /**
     * Buat babak pertama baru dan pindahkan peserta babak pertama lama ke
     * sana (F15-08), seperti babak pertama yang ditambah di Hasil lomba;
     * babak lama tanpa peserta = semua peserta nomor itu. Babak lama menjadi
     * babak lanjutan kosong: hasil uji coba dan daftar heatnya dihapus dan
     * kuncinya dibuka. Dipanggil di dalam transaksi `pasang()`.
     *
     * @param array{nomor_id: int, baru: string, jenis: string, lama: int, label_baru: string, label_lama: string, peserta: int, dikunci: bool, hasil: int} $s
     *
     * @return int id babak baru
     */
    private function pindahPeserta(HasilLomba $hasilLomba, array $s, string $sekarang): int
    {
        $nomor = $hasilLomba->nomor($s['nomor_id']);

        if ($nomor === null) {
            throw new RuntimeException('Nomor ' . $s['label_baru'] . ' tidak ditemukan.');
        }

        $peserta = array_column($hasilLomba->hasilBabak($s['lama'], $nomor), 'kunci');
        $urutan  = (int) ($this->db->table('babak')->selectMin('urutan', 'terkecil')->where('nomor_lomba_id', $s['nomor_id'])->get()->getRow()->terkecil ?? 1);
        $tambah  = $hasilLomba->tambahBabak($s['nomor_id'], $s['jenis'], false, $peserta === [] ? 'semua' : 'kosong');

        if (! isset($tambah['id'])) {
            throw new RuntimeException('Babak ' . $s['label_baru'] . ' belum bisa dibuat: ' . implode(' ', $tambah['galat'] ?? []));
        }

        if ($peserta !== []) {
            $hasilLomba->aturPeserta($tambah['id'], $peserta);
        }

        // Babak baru di urutan pertama nomor itu.
        $this->db->table('babak')->where('nomor_lomba_id', $s['nomor_id'])->where('id !=', $tambah['id'])->set('urutan', 'urutan + 1', false)->update();
        $this->db->table('babak')->where('id', $tambah['id'])->update(['urutan' => $urutan]);

        // Babak lama menjadi babak lanjutan kosong.
        $rekor = new Rekor($this->db);
        $rekor->lepasHasil(array_map('intval', array_column($this->db->table('hasil')->select('id')->where('babak_id', $s['lama'])->get()->getResultArray(), 'id')));
        $this->db->table('hasil')->where('babak_id', $s['lama'])->delete();
        $this->db->table('babak')->where('id', $s['lama'])->update(['jumlah_seri' => null, 'benih' => null, 'kode_acak' => null, 'seri_dikunci_pada' => null, 'diubah_pada' => $sekarang]);
        $rekor->perbarui($s['nomor_id']);

        return $tambah['id'];
    }

    /**
     * Id nomor lomba yang hasilnya sudah terbit.
     *
     * @return list<int>
     */
    private function nomorTerbit(): array
    {
        return array_map('intval', array_column($this->db->table('nomor_lomba')->select('id')->where('hasil_terbit_pada IS NOT NULL', null, false)->get()->getResultArray(), 'id'));
    }

    /**
     * Babak nomor terbit yang kodenya sama dengan kode baru: kodenya tidak
     * dilepas, jadi kode itu dipakai dua babak.
     *
     * @param array<int|string, array<string, mixed>> $babak
     *
     * @return list<string>
     */
    private function acaraTerbit(array $babak): array
    {
        $terbit = $this->nomorTerbit();
        $acara  = [];

        foreach ($babak as $b) {
            if (! ($b['dilewati'] ?? false)) {
                $acara = array_merge($acara, $b['acara'] === null ? [] : [$b['acara']], array_column($b['komponen'] ?? [], 'nomor_acara'));
            }
        }

        if ($terbit === [] || $acara === []) {
            return [];
        }

        $kueri = $this->db->table('babak')->select('nomor_acara')->whereIn('nomor_acara', $acara)->whereIn('nomor_lomba_id', $terbit);
        $id    = [];

        foreach ($babak as $b) {
            if ($b['id'] !== null && ! ($b['dilewati'] ?? false)) {
                $id[] = (int) $b['id'];
            }
        }

        if ($id !== []) {
            $kueri->whereNotIn('id', $id);
        }

        return array_map(static fn (array $b): string => 'Kode ' . $b['nomor_acara'] . ' juga dipakai babak yang hasilnya sudah terbit; kode babak itu tidak diubah.', $kueri->get()->getResultArray());
    }

    /**
     * Kalimat Riwayat admin untuk `jadwal:awal --timpa`.
     *
     * @param array<string, mixed> $rencana
     * @param list<array{label_baru: string, label_lama: string, peserta: int, dikunci: bool, hasil: int}> $dipindah
     * @param list<string> $ditolak
     */
    private static function kalimatRiwayat(array $rencana, int $dibuat, array $dipindah, array $ditolak): string
    {
        $kalimat = 'Jadwal ditimpa dari ' . self::BERKAS . ' (jadwal:awal --timpa): ' . $dibuat . ' babak dibuat, '
            . $rencana['babak_diubah'] . ' babak diubah, ' . count($rencana['ditimpa']) . ' di antaranya berisi daftar heat dikunci atau hasil uji coba yang tidak disentuh.';

        foreach ($dipindah as $p) {
            $kalimat .= ' Peserta ' . $p['label_lama'] . ' dipindah ke ' . $p['label_baru'] . ' (' . self::uraiIsi($p) . ' dikosongkan).';
        }

        foreach ($ditolak as $d) {
            $kalimat .= ' ' . $d;
        }

        return $kalimat;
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
            $hasil[] = 'Kode ' . $b['nomor_acara'] . ' ' . $b['nama'] . ' ' . $b['kategori'] . ' ' . $b['ku'] . ' ' . $b['babak'];
        }

        $tanggal = array_column($this->data()['hari'], 'tanggal');

        foreach ($this->db->table('butir_jadwal')->select('nomor_acara, tanggal, komponen')->whereIn('nomor_acara', $acara)->whereNotIn('tanggal', $tanggal)->get()->getResultArray() as $u) {
            $hasil[] = 'Kode ' . $u['nomor_acara'] . ' komponen ' . $u['komponen'] . ' ' . $u['tanggal'];
        }

        return $hasil;
    }
}
