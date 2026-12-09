<?php

namespace App\Libraries\Hasil;

use App\Libraries\Asisten\BatasPemakaian;
use App\Libraries\Asisten\KlienAi;
use App\Libraries\Asisten\PengaturanAsisten;
use App\Libraries\Panel\RiwayatAdmin;
use CodeIgniter\Database\BaseConnection;
use JsonException;
use RuntimeException;

/**
 * Pindai lembar wasit (F17-08): foto lembar rekap atau foto lembar juri satu
 * heat dikirim ke model yang bisa membaca gambar, memakai alamat dan kunci
 * layanan Sobat MilkLife (Pengaturan > Sobat MilkLife; model dari isian
 * Model pindai lembar wasit, kosong = Nama model). Tidak bergantung sakelar
 * Sobat di web publik: cukup alamat, model, dan kunci terisi.
 *
 * - Yang dikirim hanya foto lembar dan daftar BIB, nama, dan lintasan
 *   peserta heat itu (yang memang tertulis di lembar), tanpa sekolah, NISN,
 *   atau data lain. Foto tidak disimpan di sini.
 * - Jawaban JSON per baris dicocokkan ke kartu heat itu lewat BIB, lalu nama.
 *   Baris yang tidak cocok dikembalikan di `tidak_cocok`.
 * - Isian dirapikan dan hanya untuk kotak yang ada di kartu
 *   (`IsianWasit::kotakLapangan()`, prestasi, keterangan, percobaan nomor
 *   jarak); peringkat babak berperingkat gabungan dan komponen multi-lomba
 *   tidak diisi. Tidak ada yang tersimpan: kotak di layar yang diisi, wasit
 *   memeriksa lalu menekan Simpan.
 * - Batas: kuota token harian dan bulanan Sobat (`BatasPemakaian`); token
 *   pindaian dicatat ke kuota itu tanpa menambah hitungan pesan Sobat.
 * - Setiap pindaian dicatat di riwayat admin (`RiwayatAdmin::PINDAI_LEMBAR`).
 *
 *     $hasil = (new PindaiLembar())->pindai(12, 2, $jpeg);
 *     // ['status' => 'terbaca', 'pesan' => '…', 'baris' => [41 => ['prestasi' => '9,87', …]], 'tidak_cocok' => [], 'token' => 1234]
 */
final class PindaiLembar
{
    /**
     * Batas waktu panggilan paling sedikit (detik): membaca gambar lebih lama dari menjawab tanya.
     */
    public const BATAS_WAKTU_MIN = 60;

    public const TOKEN_JAWABAN = 3000;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Pesan bila pindai belum bisa dipakai, atau `null` bila siap.
     */
    public static function belumSiap(): ?string
    {
        $atur = PengaturanAsisten::semua();

        if ($atur['alamat_dasar'] === '' || self::model($atur) === '' || ! $atur['ada_kunci']) {
            return 'Pindai lembar belum bisa dipakai karena sambungan Sobat MilkLife (alamat layanan, model, dan kunci) belum lengkap. Minta admin mengisinya di Pengaturan > Sobat MilkLife > Sambungan.';
        }

        return null;
    }

    /**
     * @param array{model: string, model_pindai: string} $atur
     */
    private static function model(array $atur): string
    {
        return $atur['model_pindai'] !== '' ? $atur['model_pindai'] : $atur['model'];
    }

    /**
     * Pindai satu foto JPEG untuk satu heat.
     *
     * @return array{status: 'terbaca'|'galat'|'kuota'|'hilang', pesan: string, baris: array<int, array<string, mixed>>, tidak_cocok: list<string>, token: int}
     */
    public function pindai(int $babakId, int $seri, string $jpeg, ?KlienAi $klien = null): array
    {
        $kosong = ['baris' => [], 'tidak_cocok' => [], 'token' => 0];
        $hasil  = new HasilLomba($this->db);
        $babak  = $hasil->babak($babakId);

        if ($babak === null) {
            return ['status' => 'hilang', 'pesan' => 'Babak ini sudah tidak ada. Mungkin admin menghapusnya. Kembali ke daftar babak.'] + $kosong;
        }

        $nomor   = $babak['nomor'];
        $peserta = array_values(array_filter($hasil->hasilBabak($babakId, $nomor), static fn (array $h): bool => (int) ($h['seri'] ?? 0) === $seri));

        if ($peserta === []) {
            return ['status' => 'galat', 'pesan' => 'Bagian ini tidak punya peserta, jadi tidak ada kotak yang bisa diisi.'] + $kosong;
        }

        $siap = self::belumSiap();

        if ($siap !== null) {
            return ['status' => 'galat', 'pesan' => $siap] + $kosong;
        }

        $atur  = PengaturanAsisten::semua();
        $batas = new BatasPemakaian($this->db);

        if ($batas->tercapai('', ['batas_jam' => 0, 'batas_hari' => 0, 'batas_situs_hari' => 0, 'token_hari' => $atur['token_hari'], 'token_bulan' => $atur['token_bulan']]) !== null) {
            return ['status' => 'kuota', 'pesan' => 'Kuota pemakaian Sobat MilkLife hari ini atau bulan ini sudah habis, jadi lembar belum bisa dipindai. Isi kartu langsung dari lembar, atau minta admin menaikkan kuota di Pengaturan > Sobat MilkLife > Sambungan.'] + $kosong;
        }

        $kotak = $this->kotak($babak);
        $klien ??= new KlienAi($atur['alamat_dasar'], self::model($atur), PengaturanAsisten::kunci(), 0.0, self::TOKEN_JAWABAN, max(self::BATAS_WAKTU_MIN, $atur['batas_waktu']), null, true);

        try {
            $jawab = $klien->obrolan([
                ['role' => 'system', 'content' => self::perintah($nomor, $kotak)],
                ['role' => 'user', 'content' => [
                    ['type' => 'text', 'text' => self::daftarPeserta($peserta, $nomor)],
                    ['type' => 'image_url', 'image_url' => ['url' => 'data:image/jpeg;base64,' . base64_encode($jpeg), 'detail' => 'high']],
                ]],
            ]);
        } catch (RuntimeException $e) {
            log_message('error', 'Pindai lembar: ' . $e->getMessage());

            return ['status' => 'galat', 'pesan' => 'Lembar belum bisa dipindai. ' . $e->getMessage() . ' Isian di layar tidak berubah.'] + $kosong;
        }

        $batas->catatToken($jawab['token']);

        $baca = self::uraiJawaban($jawab['teks']);

        if ($baca === null) {
            $this->catat($babak, $seri, 0, 0, $jawab['token']);

            return ['status' => 'galat', 'pesan' => 'Jawaban pindaian tidak bisa dibaca. Coba foto yang lebih terang dan lurus, atau isi kartu langsung dari lembar. Isian di layar tidak berubah.', 'baris' => [], 'tidak_cocok' => [], 'token' => $jawab['token']];
        }

        $cocok = self::cocokkan($baca, $peserta, $nomor, $kotak);
        $this->catat($babak, $seri, count($cocok['baris']), count($cocok['tidak_cocok']), $jawab['token']);

        $jumlah = count($cocok['baris']);
        $pesan  = $jumlah === 0
            ? 'Tidak ada baris lembar yang cocok dengan kartu ' . mb_strtolower(LembarJuri::namaSeri($babak, $seri)) . '. Pastikan fotonya lembar bagian ini, lalu coba lagi.'
            : $jumlah . ' kartu terisi dari pindaian. Periksa kotak yang bertanda biru dengan lembarnya, lalu tekan Simpan. Belum ada yang tersimpan.';

        return ['status' => 'terbaca', 'pesan' => $pesan, 'baris' => $cocok['baris'], 'tidak_cocok' => $cocok['tidak_cocok'], 'token' => $jawab['token']];
    }

    /**
     * Kotak kartu yang boleh diisi pindaian.
     *
     * @param array<string, mixed> $babak `HasilLomba::babak()`
     *
     * @return array{lapangan: list<string>, prestasi: bool, percobaan: int}
     */
    private function kotak(array $babak): array
    {
        $nomor    = $babak['nomor'];
        $jenis    = $nomor['jenis_hasil'];
        $lapangan = IsianWasit::kotakLapangan($jenis, $nomor['cara_start'] ?? null);

        if (IsianWasit::gabungan($babak)) {
            // Peringkat gabungan dihitung sistem (F17-07): kotaknya hanya dibaca.
            $lapangan = array_values(array_diff($lapangan, ['peringkat']));
        }

        $tinggi    = LompatTinggi::adalah($nomor);
        $percobaan = $jenis === JenisHasil::JARAK && ! $tinggi ? max(1, (int) ($nomor['jumlah_percobaan'] ?? 0)) : 0;

        return [
            'lapangan'  => $lapangan,
            // Multi-lomba: total dari komponen, tidak diisi pindaian.
            'prestasi'  => $jenis !== JenisHasil::MULTI,
            'percobaan' => Percobaan::dipakai($nomor) && $percobaan > 0 ? $percobaan : 0,
        ];
    }

    /**
     * @param array<string, mixed>                                      $nomor
     * @param array{lapangan: list<string>, prestasi: bool, percobaan: int} $kotak
     */
    private static function perintah(array $nomor, array $kotak): string
    {
        $jenis = $nomor['jenis_hasil'];
        $isi   = ['"bib": nomor dada persis seperti di lembar', '"nama": nama peserta atau regu seperti di lembar'];
        $arti  = ['lintasan' => '"lintasan": nomor lintasan (angka)', 'peringkat' => '"peringkat": peringkat (angka)', 'urutan_tiba' => '"kedatangan": urutan tiba di garis finis (angka)'];

        foreach ($kotak['lapangan'] as $k) {
            $isi[] = $arti[$k];
        }

        if ($kotak['percobaan'] > 0) {
            $isi[] = '"percobaan": daftar ' . $kotak['percobaan'] . ' percobaan berurutan dalam meter seperti "3,45", "X" untuk gagal, "" bila tidak dilakukan';
        }

        if ($kotak['prestasi']) {
            $isi[] = match ($jenis) {
                JenisHasil::WAKTU => '"prestasi": waktu seperti tertulis, misalnya "12,34" atau "1:05,10"',
                JenisHasil::JARAK => '"prestasi": prestasi terbaik dalam meter, misalnya "3,45"',
                default           => '"prestasi": poin berupa angka bulat',
            };
        }

        $isi[] = '"keterangan": salah satu dari ' . implode(', ', array_keys(Peringkat::pilihan(Peringkat::jenisKeterangan($nomor)))) . ', atau "" bila ada prestasi';

        return 'Kamu membaca foto lembar hasil lomba atletik (tulisan tangan atau cetak) untuk ' . $nomor['nama'] . ' ' . $nomor['kelompok_umur'] . '. '
            . 'Salin apa yang tertulis saja; jangan menebak, menghitung, atau mengurutkan sendiri. Kotak yang tidak terbaca atau kosong diisi "". '
            . 'Jawab hanya JSON {"baris": [ … ]} dengan satu objek per baris lembar berisi: ' . implode('; ', $isi) . '. '
            . 'Gunakan koma sebagai pemisah desimal. Daftar peserta di pesan pengguna hanya untuk membantu membaca BIB dan nama; jangan menambah baris yang tidak ada di lembar.';
    }

    /**
     * Daftar peserta heat untuk membantu membaca: hanya BIB, nama, dan lintasan.
     *
     * @param list<array<string, mixed>> $peserta
     * @param array<string, mixed>       $nomor
     */
    private static function daftarPeserta(array $peserta, array $nomor): string
    {
        $baris = [];

        foreach ($peserta as $p) {
            $baris[] = '- ' . ((string) ($p['nomor_dada'] ?? '') === '' ? '' : 'BIB ' . $p['nomor_dada'] . ', ') . $p['nama'] . ($p['lintasan'] === null ? '' : ', lintasan ' . $p['lintasan']);
        }

        return 'Peserta di lembar ini (' . ($nomor['jenis'] === 'beregu' ? 'regu' : 'atlet') . "):\n" . implode("\n", $baris) . "\nBaca foto lembar terlampir.";
    }

    /**
     * Baris dari teks jawaban: JSON utuh, atau objek JSON pertama di dalam teks
     * (misalnya dibungkus ```json). `null` bila tidak terbaca.
     *
     * @return list<array<string, mixed>>|null
     */
    public static function uraiJawaban(string $teks): ?array
    {
        $teks = trim($teks);

        if (preg_match('/\{.*\}/su', $teks, $cocok) === 1) {
            $teks = $cocok[0];
        }

        try {
            $json = json_decode($teks, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        $baris = is_array($json) ? ($json['baris'] ?? $json['rows'] ?? null) : null;

        if (! is_array($baris)) {
            return null;
        }

        return array_values(array_filter($baris, is_array(...)));
    }

    /**
     * Cocokkan baris terbaca ke peserta heat (BIB dulu, lalu nama) dan rapikan isiannya.
     *
     * @param list<array<string, mixed>>                                $baca
     * @param list<array<string, mixed>>                                $peserta `HasilLomba::hasilBabak()` satu heat
     * @param array<string, mixed>                                      $nomor
     * @param array{lapangan: list<string>, prestasi: bool, percobaan: int} $kotak
     *
     * @return array{baris: array<int, array<string, mixed>>, tidak_cocok: list<string>}
     */
    public static function cocokkan(array $baca, array $peserta, array $nomor, array $kotak): array
    {
        $perBib  = [];
        $perNama = [];

        foreach ($peserta as $p) {
            $bib = self::bib((string) ($p['nomor_dada'] ?? ''));

            if ($bib !== '') {
                $perBib[$bib][] = $p['id'];
            }

            $perNama[self::nama((string) $p['nama'])][] = $p['id'];
        }

        $kode     = array_keys(Peringkat::pilihan(Peringkat::jenisKeterangan($nomor)));
        $hasil    = [];
        $tidak    = [];

        foreach ($baca as $b) {
            $bibTeks  = self::teks($b['bib'] ?? '', 20);
            $namaTeks = self::teks($b['nama'] ?? '', 120);
            $id       = self::cari(self::bib($bibTeks), self::nama($namaTeks), $perBib, $perNama);
            $isi      = self::isian($b, $kotak, $kode);

            if ($id === null || isset($hasil[$id])) {
                if ($isi !== [] || $bibTeks !== '' || $namaTeks !== '') {
                    $tidak[] = trim(($bibTeks === '' ? '' : 'BIB ' . $bibTeks . ' ') . $namaTeks) . ($id !== null ? ' (terbaca dua kali)' : '');
                }

                continue;
            }

            if ($isi !== []) {
                $hasil[$id] = $isi;
            }
        }

        return ['baris' => $hasil, 'tidak_cocok' => array_values(array_filter($tidak, static fn (string $t): bool => $t !== ''))];
    }

    /**
     * @param array<string, list<int>> $perBib
     * @param array<string, list<int>> $perNama
     */
    private static function cari(string $bib, string $nama, array $perBib, array $perNama): ?int
    {
        if ($bib !== '' && count($perBib[$bib] ?? []) === 1) {
            return $perBib[$bib][0];
        }

        if ($nama === '') {
            return null;
        }

        if (count($perNama[$nama] ?? []) === 1) {
            return $perNama[$nama][0];
        }

        // Nama terpotong atau ditulis sebagian di lembar: satu-satunya peserta yang memuatnya.
        $mirip = [];

        foreach ($perNama as $n => $id) {
            if (mb_strlen($nama) >= 4 && (str_contains($n, $nama) || str_contains($nama, $n))) {
                $mirip = [...$mirip, ...$id];
            }
        }

        return count($mirip) === 1 ? $mirip[0] : null;
    }

    /**
     * Isian kotak yang terbaca dan sah bentuknya.
     *
     * @param array<string, mixed>                                      $b
     * @param array{lapangan: list<string>, prestasi: bool, percobaan: int} $kotak
     * @param list<string>                                              $kode keterangan yang boleh
     *
     * @return array<string, mixed>
     */
    private static function isian(array $b, array $kotak, array $kode): array
    {
        $isi    = [];
        $sumber = ['lintasan' => 'lintasan', 'peringkat' => 'peringkat', 'urutan_tiba' => 'kedatangan'];

        foreach ($kotak['lapangan'] as $k) {
            $nilai = self::teks($b[$sumber[$k]] ?? ($b[$k] ?? ''), 5);

            if (preg_match('/^\d{1,3}$/D', $nilai) === 1 && (int) $nilai > 0) {
                $isi[$k] = (string) (int) $nilai;
            }
        }

        if ($kotak['prestasi']) {
            $prestasi = str_replace('.', ',', self::teks($b['prestasi'] ?? '', 12));

            if (preg_match('/^[0-9][0-9,:\'"]{0,9}$/D', $prestasi) === 1) {
                $isi['prestasi'] = $prestasi;
            }
        }

        if ($kotak['percobaan'] > 0 && is_array($b['percobaan'] ?? null)) {
            $coba = [];

            foreach (array_slice(array_values($b['percobaan']), 0, $kotak['percobaan']) as $p) {
                $p      = str_replace('.', ',', self::teks($p, 8));
                $coba[] = match (true) {
                    in_array(strtoupper($p), ['X', '×'], true)                => 'X',
                    preg_match('/^\d{1,2},\d{1,2}$|^\d{1,2}$/D', $p) === 1 => $p,
                    default                                                   => '',
                };
            }

            if (array_filter($coba, static fn (string $p): bool => $p !== '') !== []) {
                $isi['percobaan'] = array_pad($coba, $kotak['percobaan'], '');
                // Prestasi nomor jarak dihitung dari percobaan.
                unset($isi['prestasi']);
            }
        }

        $ket = self::teks($b['keterangan'] ?? '', 5);
        $ket = strtolower($ket) === 'r' ? 'r' : strtoupper($ket);

        if ($ket !== '' && in_array($ket, $kode, true)) {
            $isi['keterangan'] = $ket;
        }

        return $isi;
    }

    private static function teks(mixed $nilai, int $panjang): string
    {
        return is_scalar($nilai) ? mb_substr(trim((string) $nilai), 0, $panjang) : '';
    }

    /**
     * BIB tanpa awalan nol dan tanda lain: "0123" dan "123" sama.
     */
    public static function bib(string $bib): string
    {
        $angka = (string) preg_replace('/\D/', '', $bib);

        if ($angka === '') {
            return '';
        }

        $tanpaNol = ltrim($angka, '0');

        return $tanpaNol === '' ? '0' : $tanpaNol;
    }

    /**
     * Nama huruf kecil tanpa tanda baca dan spasi ganda.
     */
    public static function nama(string $nama): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/[^\p{L}\p{N}\s]/u', ' ', mb_strtolower($nama))));
    }

    /**
     * @param array<string, mixed> $babak
     */
    private function catat(array $babak, int $seri, int $terisi, int $tidakCocok, int $token): void
    {
        $nomor = $babak['nomor'];
        (new RiwayatAdmin($this->db))->catat(null, RiwayatAdmin::TANPA_ID, RiwayatAdmin::PINDAI_LEMBAR, 'Pindai lembar: '
            . $nomor['nama'] . ' ' . $nomor['kelompok_umur'] . ' · ' . $babak['nama'] . ' · ' . LembarJuri::namaSeri($babak, $seri)
            . ', ' . $terisi . ' kartu terisi, ' . $tidakCocok . ' baris tidak cocok, ' . number_format($token, 0, ',', '.') . ' token. Belum disimpan.');
    }
}
