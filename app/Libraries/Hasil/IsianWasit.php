<?php

namespace App\Libraries\Hasil;

use App\Libraries\Panel\RiwayatAdmin;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Isian wasit per heat (F13-02, K223): hasil satu seri dari lembar wasit
 * disimpan sekaligus lewat `HasilLomba::simpanHasil()` (bertransaksi: bila
 * satu baris salah, tidak ada yang tersimpan; versi baris menolak baris yang
 * sudah diubah orang lain sejak halaman dibuka; hasil apa adanya, K197).
 *
 * Pesan galat menyebut barisnya (BIB dan nama), supaya wasit langsung tahu
 * kartu mana yang perlu dibetulkan. Simpanan yang mengubah baris dicatat di
 * riwayat admin.
 *
 * Kotak isian per jenis nomor (K239, `kotakLapangan()`): hanya kotak yang
 * tampil di kartu yang dibaca dari kiriman. Pasal DQ tidak lagi diisi wasit;
 * pasal tersimpan tetap (`HasilLomba::simpanHasil()`). Urutan tiba disebut
 * "Kedatangan" di isian dan pesan galat. Start bersama dan lapangan tanpa
 * kotak lintasan; pesan menyebut heat, kelompok, atau daftar menurut cara
 * start (F15-10, K272).
 *
 * Isian laporan (F15-14, K274 butir 3), tidak wajib: angin per heat untuk
 * nomor waktu bercara start Heat dan lintasan (`$angin` di `simpanSeri()`,
 * disimpan di `babak.angin_seri`), angin tiap lompatan Lompat Jauh (kunci
 * `angin` per baris), dan Lompat Tinggi: daftar ketinggian per babak
 * (`simpanKetinggian()`) dan tanda O/X/P per atlet (kunci `ketinggian`).
 *
 * Format Lompat Tinggi (F17-49, K377): kepala kolom ketinggian dikirim
 * bersama simpan heat (`$ketinggian` di `simpanSeri()`, satu isian per
 * kolom, sentimeter) dan disimpan di `babak.ketinggian`; ketinggian yang
 * sudah punya tanda di heat lain tidak boleh hilang. Tanda tiap atlet
 * dikirim per kolom dan per percobaan (kunci `ketinggian_sel`: kolom =>
 * kotak O/X/kosong). Prestasi = best dari tanda dan peringkat kosong diisi
 * dengan hitung mundur (`HasilLomba::simpanHasil()`); peringkat isian wasit
 * tetap. Baris tanpa tanda memakai prestasi tersimpan (data lama).
 *
 * Format otomatis (F17-34, K360, K372): prestasi, percobaan, dan komponen
 * yang berupa angka saja diberi tanda dulu (`formatIsian()`), misalnya
 * `010971` menjadi `01'09"71`.
 *
 * Bantu urut peringkat (F15-27, K299): simpanan tidak pernah ditolak karena
 * peringkat; bila peringkat heat ini berbeda dari urutan prestasi (gabungan
 * semua heat bila babaknya berperingkat gabungan), `peringatan` berisi
 * pemberitahuan `UrutPeringkat::pesan()`. Rekap wasit tetap final.
 *
 *     $hasil = (new IsianWasit())->simpanSeri(12, 2, [41 => ['peringkat' => '1', 'prestasi' => '9,87', 'versi' => '0'], …], '+1,2');
 *     // ['status' => 'tersimpan', 'pesan' => 'Heat 2 tersimpan. 3 baris berubah. Angin +1.2.', 'galat' => [], 'baris' => [41 => [...]], 'berubah' => 3, 'angin' => '+1.2', 'peringatan' => null]
 */
final class IsianWasit
{
    /**
     * Kunci kiriman per baris selain kotak lapangan.
     */
    private const KUNCI_ISIAN = ['prestasi', 'percobaan', 'komponen', 'keterangan', 'versi', 'angin', 'ketinggian', 'ketinggian_sel', 'tanding_ulang'];

    /**
     * Sebutan di pesan galat `HasilLomba::uraiAngkaLapangan()` yang berbeda di isian wasit.
     */
    private const SEBUTAN = ['Urutan tiba "' => 'Kedatangan "'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Simpan isian beberapa baris satu seri.
     *
     * @param array<int|string, mixed> $isian id hasil => isian baris (`LembarJuri::isianBaris()`)
     * @param mixed                    $angin      angin heat ini (F15-14); `null` = tidak dikirim, angin tersimpan tetap
     * @param mixed                    $ketinggian kepala kolom Lompat Tinggi (K377): daftar teks sentimeter per kolom; `null` = tidak dikirim, daftar tersimpan tetap
     *
     * @return array{status: 'tersimpan'|'galat'|'bentrok'|'hilang', pesan: string, galat: array<int, string>, baris: array<int, array<string, mixed>>, berubah: int, angin: string, peringatan: string|null, peringkat_babak?: array<int, string>, ketinggian?: list<int>}
     */
    public function simpanSeri(int $babakId, int $seri, array $isian, mixed $angin = null, mixed $ketinggian = null): array
    {
        $hasil = new HasilLomba($this->db);
        $babak = $hasil->babak($babakId);
        $kosong = ['galat' => [], 'baris' => [], 'berubah' => 0, 'angin' => '', 'peringatan' => null];

        if ($babak === null) {
            return ['status' => 'hilang', 'pesan' => 'Babak ini sudah tidak ada. Mungkin admin menghapusnya. Kembali ke daftar babak.'] + $kosong;
        }

        $nomor  = $babak['nomor'];
        // Angin per heat (F15-14): hanya heat bernomor di nomor waktu Heat dan lintasan.
        $pakaiAngin = $angin !== null && $seri >= 1 && Angin::perHeat($nomor);
        $anginBaru  = $pakaiAngin ? Angin::urai($angin) : ['nilai' => null, 'galat' => null];

        if ($anginBaru['galat'] !== null) {
            return ['status' => 'galat', 'pesan' => $anginBaru['galat'] . ' Tidak ada yang tersimpan di ' . LembarJuri::sebutanSeri($babak) . ' ini.'] + $kosong;
        }

        $tinggi = LompatTinggi::adalah($nomor);
        $ada    = [];
        $diSini = 'di ' . LembarJuri::sebutanSeri($babak) . ' ini';

        foreach ($hasil->hasilBabak($babakId, $nomor) as $h) {
            $ada[$h['id']] = $h;
        }

        // Kepala kolom Lompat Tinggi (K377): kolom => sentimeter; tidak dikirim = daftar tersimpan.
        $kolomTinggi = $babak['ketinggian'];
        $daftarBaru  = null;

        if ($tinggi && is_array($ketinggian)) {
            $uraiKolom = LompatTinggi::uraiKolom($ketinggian);

            if ($uraiKolom['galat'] !== null) {
                return ['status' => 'galat', 'pesan' => $uraiKolom['galat'] . ' Tidak ada yang tersimpan ' . $diSini . '.'] + $kosong;
            }

            $kolomTinggi = $uraiKolom['kolom'];
            $daftarBaru  = array_values(array_filter($kolomTinggi, 'is_int'));
        }

        $baris       = [];
        $galatTinggi = [];

        foreach ($isian as $id => $isi) {
            $id = (int) $id;

            if (! is_array($isi)) {
                continue;
            }

            if (! isset($ada[$id])) {
                return ['status' => 'hilang', 'pesan' => 'Ada peserta yang sudah dikeluarkan dari babak ini sejak halaman dibuka. Muat ulang halaman, lalu isi lagi. Tidak ada yang tersimpan.'] + $kosong;
            }

            // Hanya kotak yang tampil di kartu (K239); pasal DQ tidak dibaca.
            $isi        = self::formatIsian($nomor, array_intersect_key($isi, array_flip([...self::kotakLapangan($nomor['jenis_hasil'], $nomor['cara_start'] ?? null), ...self::KUNCI_ISIAN])));

            // Lompat Tinggi (K377): kotak per kolom menjadi tanda per sentimeter; tanpa kotak prestasi, prestasi tersimpan tetap.
            if ($tinggi) {
                $tanda = self::tandaKolom($isi['ketinggian_sel'] ?? null, $kolomTinggi);

                if (is_string($tanda)) {
                    $galatTinggi[$id] = $tanda;
                } elseif ($tanda !== null) {
                    $isi['ketinggian'] = $tanda;
                }

                if (! array_key_exists('prestasi', $isi)) {
                    $isi['prestasi'] = $ada[$id]['prestasi'] === null ? '' : (string) $ada[$id]['prestasi_isian'];
                }
            }

            unset($isi['ketinggian_sel']);
            // Lompat Tinggi (F15-14): tanpa kotak percobaan.
            $baris[$id] = LembarJuri::isianBaris($nomor, $isi, ! $tinggi && $ada[$id]['percobaan'] !== null);
        }

        if ($baris === [] && ! $pakaiAngin) {
            return ['status' => 'galat', 'pesan' => 'Tidak ada baris yang dikirim. Muat ulang halaman, lalu isi lagi.'] + $kosong;
        }

        // Daftar ketinggian baru disimpan dulu (uraian tanda memakainya); dikembalikan bila simpanan gagal.
        $daftarLama = $babak['ketinggian'];
        $tinggiUbah = $galatTinggi === [] && $daftarBaru !== null && $daftarBaru !== $daftarLama;

        if ($tinggiUbah) {
            $hilang = self::tinggiTerpakai($ada, $isian, $daftarBaru);

            if ($hilang !== []) {
                return ['status' => 'galat', 'pesan' => 'Tinggi ' . implode(', ', array_map(static fn (int $cm): string => $cm . ' cm', $hilang)) . ' sudah punya isian O/X atlet di heat lain. Kembalikan ketinggian itu di kepala kolom, atau kosongkan dulu tandanya di heat lain. Tidak ada yang tersimpan ' . $diSini . '.'] + $kosong;
            }

            $this->db->table('babak')->where('id', $babakId)->update(['ketinggian' => LompatTinggi::tulisDaftar($daftarBaru)]);
        }

        $galat = $galatTinggi !== [] ? $galatTinggi : ($baris === [] ? [] : $hasil->simpanHasil($babakId, $baris));

        if ($galat !== [] && $tinggiUbah) {
            $this->db->table('babak')->where('id', $babakId)->update(['ketinggian' => LompatTinggi::tulisDaftar($daftarLama)]);
        }

        if ($galat !== []) {
            $pesan = [];
            $bentrok = false;

            foreach ($galat as $id => $teks) {
                $bentrok = $bentrok || $teks === HasilLomba::PESAN_BENTROK;
                $teks             = strtr($teks, self::SEBUTAN);
                $pesan[(int) $id] = isset($ada[$id]) ? self::namaBaris($ada[$id]) . ': ' . $teks : $teks;
            }

            $jumlah = count($pesan);

            return [
                'status'  => $bentrok ? 'bentrok' : 'galat',
                'pesan'   => ($jumlah === 1 ? reset($pesan) : $jumlah . ' baris perlu dibetulkan: ' . implode(' ', $pesan)) . ' Tidak ada yang tersimpan ' . $diSini . '.',
                'galat'   => $pesan,
                'baris'   => [],
                'berubah' => 0,
                'angin'   => '',
                'peringatan' => null,
            ];
        }

        $anginUbah = $pakaiAngin && $this->simpanAnginSeri($babakId, $seri, $anginBaru['nilai']);
        $anginKini = $pakaiAngin ? (string) $anginBaru['nilai'] : (string) ($babak['angin_seri'][$seri] ?? '');

        $kini    = [];
        $berubah = 0;
        $semua   = $hasil->hasilBabak($babakId, $nomor);
        // Peringkat gabungan dihitung sistem (F17-07, K336): semua kartu babak diperbarui.
        $peringkatBabak = self::gabungan($babak) ? array_map(static fn (array $h): string => $h['peringkat'] === null ? '' : (string) $h['peringkat'], array_column($semua, null, 'id')) : null;

        foreach ($semua as $h) {
            if (isset($baris[$h['id']])) {
                $kini[$h['id']] = LembarJuri::ringkas($h);
                $berubah += $h['versi'] !== $ada[$h['id']]['versi'] ? 1 : 0;
            }
        }

        $namaSeri = $seri === 0 ? 'Peserta yang belum dibagi' : LembarJuri::namaSeri($babak, $seri);
        // Satu daftar (lapangan, start bersama satu kelompok) tanpa sebutan pembungkus (F15-10).
        $judul = $seri !== 0 && LembarJuri::satuDaftar($babak) ? 'Isian' : $namaSeri;

        $teksAngin = ! $anginUbah ? '' : ($anginKini === '' ? 'Angin dikosongkan.' : 'Angin ' . $anginKini . '.');
        // Kepala kolom Lompat Tinggi yang berubah ikut disebut (K377).
        $teksAngin .= ! $tinggiUbah ? '' : ($teksAngin === '' ? '' : ' ') . ($daftarBaru === [] ? 'Ketinggian dikosongkan.' : 'Ketinggian ' . implode(' · ', $daftarBaru) . ' cm.');
        $anginUbah = $anginUbah || $tinggiUbah;

        if ($berubah > 0 || $anginUbah) {
            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::ISIAN_WASIT, 'Isian wasit disimpan: '
                . $nomor['nama'] . ' ' . $nomor['kelompok_umur'] . ' · ' . $babak['nama'] . ' · ' . $namaSeri . ', ' . $berubah . ' baris berubah.' . ($teksAngin === '' ? '' : ' ' . $teksAngin));
        }

        return [
            'status'  => 'tersimpan',
            'pesan'   => $judul . ' tersimpan. ' . ($berubah === 0 && ! $anginUbah ? 'Tidak ada yang berubah.' : ($berubah === 0 ? '' : $berubah . ' baris berubah.' . ($teksAngin === '' ? '' : ' ')) . $teksAngin),
            'galat'   => [],
            'baris'   => $kini,
            'berubah' => $berubah,
            'angin'   => $anginKini,
            // Peringkat berbeda dari urutan prestasi (F15-27): diberitahukan, tetap tersimpan.
            'peringatan' => $peringkatBabak !== null ? null : UrutPeringkat::pesan(UrutPeringkat::bedaBabak($semua, $nomor['jenis_hasil'], false, $seri)),
        ] + ($peringkatBabak === null ? [] : ['peringkat_babak' => $peringkatBabak])
          + ($tinggi ? ['ketinggian' => $daftarBaru ?? $daftarLama] : []);
    }

    /**
     * Kotak O/X satu atlet per kolom (K377) menjadi sentimeter => kotak.
     * Kotak berisi di kolom tanpa ketinggian = pesan galat.
     *
     * @param array<int, int|null> $kolom kolom => sentimeter
     *
     * @return array<int, list<string>>|string|null `null` bila tidak dikirim
     */
    private static function tandaKolom(mixed $sel, array $kolom): array|string|null
    {
        if (! is_array($sel)) {
            return null;
        }

        $tanda = [];

        foreach ($sel as $i => $kotak) {
            $kotak = array_map(static fn ($k): string => is_string($k) ? $k : '', is_array($kotak) ? array_values($kotak) : [$kotak]);
            $cm    = is_int($i) || ctype_digit((string) $i) ? ($kolom[(int) $i] ?? null) : null;

            if ($cm === null) {
                if (trim(implode('', $kotak)) !== '') {
                    return 'Kolom ketinggian ' . ((int) $i + 1) . ' belum ada tingginya. Tulis tingginya di kepala kolom, atau kosongkan kotak O/X di bawahnya.';
                }

                continue;
            }

            $tanda[$cm] = $kotak;
        }

        return $tanda;
    }

    /**
     * Ketinggian yang hilang dari daftar baru padahal sudah punya tanda di
     * baris yang tidak ikut dikirim (heat lain).
     *
     * @param array<int, array<string, mixed>> $ada   `HasilLomba::hasilBabak()` per id
     * @param array<int|string, mixed>         $isian baris yang dikirim
     * @param list<int>                        $baru
     *
     * @return list<int>
     */
    private static function tinggiTerpakai(array $ada, array $isian, array $baru): array
    {
        $terpakai = [];

        foreach ($ada as $id => $h) {
            if (! isset($isian[$id]) && is_array($h['ketinggian'] ?? null)) {
                foreach (array_keys($h['ketinggian']) as $cm) {
                    $terpakai[$cm] = (int) $cm;
                }
            }
        }

        $hilang = array_values(array_diff($terpakai, $baru));
        sort($hilang);

        return $hilang;
    }

    /**
     * Simpan angin satu heat di `babak.angin_seri` (F15-14). Baris babak
     * dikunci selama membaca dan menulis, supaya simpanan heat lain di
     * waktu yang sama tidak saling menimpa.
     *
     * @return bool angin heat itu berubah
     */
    private function simpanAnginSeri(int $babakId, int $seri, ?string $angin): bool
    {
        $this->db->transBegin();

        try {
            $baris = $this->db->query('SELECT angin_seri FROM ' . $this->db->prefixTable('babak') . ' WHERE id = ? FOR UPDATE', [$babakId])->getRowArray();
            $semua = Angin::bacaSeri($baris['angin_seri'] ?? null);
            $lama  = $semua[$seri] ?? null;

            if ($lama === $angin || ! is_array($baris)) {
                $this->db->transCommit();

                return false;
            }

            $semua[$seri] = $angin;
            $this->db->table('babak')->where('id', $babakId)->update(['angin_seri' => Angin::tulisSeri($semua)]);
            $this->db->transCommit();

            return true;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Simpan daftar ketinggian Lompat Tinggi satu babak (F15-14). Ketinggian
     * yang sudah punya tanda O/X/P tidak boleh dihapus dari daftar, supaya
     * isian atlet tidak hilang diam-diam.
     *
     * @return array{status: 'tersimpan'|'galat'|'hilang', pesan: string, ketinggian: list<int>}
     */
    public function simpanKetinggian(int $babakId, string $teks): array
    {
        $babak = (new HasilLomba($this->db))->babak($babakId);

        if ($babak === null) {
            return ['status' => 'hilang', 'pesan' => 'Babak ini sudah tidak ada. Mungkin admin menghapusnya. Kembali ke daftar babak.', 'ketinggian' => []];
        }

        if (! LompatTinggi::adalah($babak['nomor'])) {
            return ['status' => 'galat', 'pesan' => 'Daftar ketinggian hanya untuk Lompat Tinggi.', 'ketinggian' => $babak['ketinggian']];
        }

        $urai = LompatTinggi::uraiDaftar($teks);

        if ($urai['galat'] !== null) {
            return ['status' => 'galat', 'pesan' => $urai['galat'] . ' Daftar ketinggian belum tersimpan.', 'ketinggian' => $babak['ketinggian']];
        }

        $terpakai = [];

        foreach ($this->db->table('hasil')->select('ketinggian')->where('babak_id', $babakId)->where('ketinggian IS NOT NULL', null, false)->get()->getResultArray() as $h) {
            foreach (array_keys(LompatTinggi::baca($h['ketinggian']) ?? []) as $cm) {
                $terpakai[$cm] = $cm;
            }
        }

        $hilang = array_diff($terpakai, $urai['ketinggian']);

        if ($hilang !== []) {
            sort($hilang);

            return ['status' => 'galat', 'pesan' => 'Tinggi ' . implode(', ', array_map(LompatTinggi::tulisTinggi(...), $hilang)) . ' m sudah punya isian O/X/P atlet. Kosongkan dulu tandanya di kartu atlet, lalu hapus dari daftar. Daftar ketinggian belum tersimpan.', 'ketinggian' => $babak['ketinggian']];
        }

        if ($urai['ketinggian'] !== $babak['ketinggian']) {
            $nomor = $babak['nomor'];
            $this->db->table('babak')->where('id', $babakId)->update(['ketinggian' => LompatTinggi::tulisDaftar($urai['ketinggian'])]);
            (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::ISIAN_WASIT, 'Daftar ketinggian disimpan: '
                . $nomor['nama'] . ' ' . $nomor['kelompok_umur'] . ' · ' . $babak['nama'] . ' · ' . ($urai['ketinggian'] === [] ? 'dikosongkan' : implode(' ', array_map(LompatTinggi::tulisTinggi(...), $urai['ketinggian']))) . '.');
        }

        return ['status' => 'tersimpan', 'pesan' => $urai['ketinggian'] === [] ? 'Daftar ketinggian dikosongkan.' : 'Daftar ketinggian tersimpan: ' . count($urai['ketinggian']) . ' ketinggian.', 'ketinggian' => $urai['ketinggian']];
    }

    /**
     * Kotak angka lapangan di kartu wasit menurut jenis hasil nomor (K239)
     * dan cara start (F15-10, K272): nomor waktu (lari, jalan cepat,
     * estafet) memakai peringkat dan kedatangan (`urutan_tiba`), ditambah
     * lintasan hanya untuk Heat dan lintasan (atau cara start yang belum
     * diatur); nomor jarak, poin, dan multi-lomba hanya peringkat (urutan
     * tampil diatur di Heat dan lintasan).
     *
     * @return list<'lintasan'|'peringkat'|'urutan_tiba'>
     */
    public static function kotakLapangan(string $jenisHasil, ?string $caraStart = null): array
    {
        if (! PembagiSeri::pakaiLintasan($jenisHasil)) {
            return ['peringkat'];
        }

        return CaraStart::pakaiLintasan($caraStart, $jenisHasil) ? ['lintasan', 'peringkat', 'urutan_tiba'] : ['peringkat', 'urutan_tiba'];
    }

    /**
     * Format otomatis isian angka saja satu baris (F17-34, K360, K372):
     * prestasi, percobaan, dan komponen multi-lomba menurut jenisnya
     * (`Prestasi::formatAngka()`), supaya kiriman tanpa skrip sama hasilnya
     * dengan yang diformat peramban. Kotak lain tetap.
     *
     * @param array<string, mixed>     $nomor `HasilLomba::nomor()`
     * @param array<array-key, mixed> $isi   isian satu baris
     *
     * @return array<array-key, mixed>
     */
    public static function formatIsian(array $nomor, array $isi): array
    {
        $jenis  = (string) $nomor['jenis_hasil'];
        $tangan = $jenis === JenisHasil::WAKTU && ! empty($nomor['waktu_tangan']);

        if (is_string($isi['prestasi'] ?? null)) {
            $isi['prestasi'] = Prestasi::formatAngka($isi['prestasi'], $jenis, $tangan);
        }

        if (is_array($isi['percobaan'] ?? null)) {
            $isi['percobaan'] = array_map(static fn ($p) => is_string($p) ? Prestasi::formatAngka($p, JenisHasil::JARAK) : $p, $isi['percobaan']);
        }

        if (is_array($isi['komponen'] ?? null)) {
            $jenisKomponen = [];

            foreach (is_array($nomor['komponen'] ?? null) ? $nomor['komponen'] : [] as $k) {
                if (is_array($k) && is_string($k['kode'] ?? null) && is_string($k['jenis'] ?? null)) {
                    $jenisKomponen[$k['kode']] = $k['jenis'];
                }
            }

            foreach ($isi['komponen'] as $kode => $teks) {
                if (is_string($teks) && isset($jenisKomponen[$kode])) {
                    $isi['komponen'][$kode] = Prestasi::formatAngka($teks, $jenisKomponen[$kode]);
                }
            }
        }

        return $isi;
    }

    /**
     * Babak berperingkat gabungan semua heat atau kelompok (K272, F15-27)?
     *
     * @param array<string, mixed> $babak `HasilLomba::babak()`
     */
    public static function gabungan(array $babak): bool
    {
        return CaraStart::peringkatGabungan($babak['nomor']['cara_start'] ?? null, (bool) $babak['final'], (int) ($babak['jumlah_seri'] ?? 0));
    }

    /**
     * "BIB 0123 Budi Santoso" atau nama regu, untuk pesan galat.
     *
     * @param array<string, mixed> $h `HasilLomba::hasilBabak()`
     */
    public static function namaBaris(array $h): string
    {
        $bib = (string) ($h['nomor_dada'] ?? '');

        return ($bib === '' ? '' : 'BIB ' . $bib . ' ') . $h['nama'];
    }
}
