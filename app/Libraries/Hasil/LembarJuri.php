<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\PdfHariLomba;
use App\Libraries\Istilah;
use App\Libraries\KertasPdf;
use CodeIgniter\Database\BaseConnection;
use DateTimeInterface;

/**
 * Daftar babak untuk Lembar juri dan Isian wasit (F9-09, F13-02, K223).
 *
 * - Daftar babak per hari jadwal (F9-07); hari ini di atas; jumlah peserta,
 *   baris terisi, dan foto lembar juri per babak.
 * - Saringan hari, sesi (F12-11), kata cari, dan "belum lengkap" (`saring()`).
 * - Isian satu baris dari formulir (`isianBaris()`) menjadi isian
 *   `HasilLomba::simpanHasil()`; dipakai `IsianWasit` (simpan per heat).
 * - Ringkasan baris tersimpan (`ringkas()`, `ringkasan()`).
 * - Sebutan pembungkus peserta menurut cara start (`namaSeri()`,
 *   `satuDaftar()`, `sebutanSeri()`) dan PDF lembar juri (`pdf()`; F15-10,
 *   K272).
 *
 * Isian hasil oleh juri di ponsel dihapus (K223): juri hanya mengunggah foto
 * lembarnya (`FotoLembarJuri`), hasil diisi admin atau wasit.
 *
 *     $juri = new LembarJuri();
 *     $juri->daftar(new DateTimeImmutable());   // ['hari' => ['2026-12-09' => [...], '' => [...]], 'hari_ini' => '2026-12-09']
 */
final class LembarJuri
{
    /**
     * Nama huruf lembar resmi di mPDF (Courier New, K290).
     */
    public const HURUF_PDF = PdfHariLomba::HURUF_RESMI;

    /**
     * Lebar isi lembar juri (mm): A4 atau F4 tegak dikurangi margin kiri-kanan 10 mm.
     */
    public const LEBAR_ISI_MM = 190;

    /**
     * Margin kiri dan kanan lembar juri (mm).
     */
    public const MARGIN_SISI_MM = 10;

    /**
     * Lebar satu kotak percobaan Lompat Tinggi di lembar juri (mm, F17-49).
     */
    public const KOTAK_TINGGI_MM = 6;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Semua babak per tanggal jadwal (kunci `''` = belum dijadwalkan, paling
     * akhir), urut jam. Hari ini (bila ada babaknya) paling atas.
     *
     * @return array{hari: array<string, list<array<string, mixed>>>, hari_ini: string|null}
     */
    public function daftar(DateTimeInterface $kini): array
    {
        $hitung = [];

        foreach ($this->db->table('hasil')
            ->select('babak_id, COUNT(*) AS peserta, SUM(prestasi IS NOT NULL OR keterangan IS NOT NULL) AS terisi', false)
            ->groupBy('babak_id')
            ->get()->getResultArray() as $h) {
            $hitung[(int) $h['babak_id']] = ['peserta' => (int) $h['peserta'], 'terisi' => (int) $h['terisi']];
        }

        $hari = [];
        $foto = (new FotoLembarJuri($this->db))->jumlahPerBabak();
        $sesi = (new SesiLomba($this->db))->perHari();

        foreach ((new JadwalPertandingan($this->db))->semua() as $b) {
            $hari[$b['tanggal'] ?? ''][] = $b + ($hitung[$b['id']] ?? ['peserta' => 0, 'terisi' => 0]) + [
                'foto' => $foto[$b['id']] ?? 0,
                'sesi' => SesiLomba::kunciBaris($b['tanggal'], $b['jam'], $sesi),
            ];
        }

        $tanggal = $kini->format('Y-m-d');

        if (isset($hari[$tanggal])) {
            $hari = [$tanggal => $hari[$tanggal]] + $hari;
        }

        if (isset($hari[''])) {
            $belum = $hari[''];
            unset($hari['']);
            $hari[''] = $belum;
        }

        return ['hari' => $hari, 'hari_ini' => isset($hari[$tanggal]) ? $tanggal : null];
    }

    /**
     * Satu babak dengan pesertanya per seri (heat), jam tiap seri, dan foto
     * lembar juri tiap seri, untuk halaman Lembar juri dan Isian wasit.
     * Seri yang hanya punya foto (pesertanya sudah dipindah) tetap ikut.
     * `null` bila babak tidak ada.
     *
     * @return array{babak: array<string, mixed>, seri: array<int, array{peserta: list<array<string, mixed>>, foto: list<array<string, mixed>>, jam: string|null}>}|null
     */
    public function heat(int $babakId): ?array
    {
        $seri  = new SeriLintasan($this->db);
        $babak = $seri->babak($babakId);

        if ($babak === null) {
            return null;
        }

        $perSeri = SeriLintasan::perSeri($seri->peserta($babak));
        $foto    = (new FotoLembarJuri($this->db))->perSeri($babakId);
        $jamSeri = JadwalPertandingan::bacaJamSeri($this->db->table('babak')->select('jam_seri')->where('id', $babakId)->get()->getRowArray()['jam_seri'] ?? null);
        $nomor   = array_unique([...array_keys($perSeri), ...array_keys($foto)]);

        // Urut seri; yang belum dibagi (0) paling akhir.
        usort($nomor, static fn (int $a, int $b): int => [$a === 0, $a] <=> [$b === 0, $b]);

        $hasil = [];

        foreach ($nomor as $n) {
            $hasil[$n] = [
                'peserta' => $perSeri[$n] ?? [],
                'foto'    => $foto[$n] ?? [],
                // Tanpa jam per seri, semua seri ikut jam mulai babak (F12-11).
                'jam'     => $jamSeri === [] ? $babak['jam'] : ($jamSeri[$n] ?? null),
            ];
        }

        return ['babak' => $babak, 'seri' => $hasil];
    }

    /**
     * Nama seri untuk tampilan menurut cara start (F15-10, K272): "Heat 2"
     * (Heat dan lintasan), "Kelompok 2" (start bersama beberapa kelompok),
     * "Urutan start" atau "Urutan tampil" (satu daftar, start bersama satu
     * kelompok atau lapangan), atau "Belum dibagi ke heat". Memakai label
     * Pengaturan > Istilah (`$jenis` web atau laporan, F15-22).
     *
     * @param array<string, mixed> $babak `SeriLintasan::babak()` atau `HasilLomba::babak()`
     */
    public static function namaSeri(array $babak, int $seri, string $jenis = 'web'): string
    {
        if ($seri === 0) {
            return 'Belum dibagi ke ' . mb_strtolower(Istilah::label('heat', $jenis));
        }

        return CaraStart::judulSeri(CaraStart::dari($babak['nomor']['cara_start'] ?? null), self::kolom($babak), $seri, $jenis);
    }

    /**
     * Babak ini satu daftar tanpa judul pembungkus (lapangan, atau start
     * bersama satu kelompok; F15-10)?
     *
     * @param array<string, mixed> $babak `SeriLintasan::babak()` atau `HasilLomba::babak()`
     */
    public static function satuDaftar(array $babak): bool
    {
        return self::kolom($babak)['seri'] === null;
    }

    /**
     * Sebutan pembungkus untuk kalimat: "heat", "kelompok", atau "daftar".
     *
     * @param array<string, mixed> $babak `SeriLintasan::babak()` atau `HasilLomba::babak()`
     */
    public static function sebutanSeri(array $babak, string $jenis = 'web'): string
    {
        $seri = self::kolom($babak)['seri'];

        return $seri === null ? 'daftar' : mb_strtolower(CaraStart::label($seri, $jenis));
    }

    /**
     * Lembar juri satu babak sebagai PDF (F9-09; cara start F15-10, K272;
     * lembar resmi hemat kertas K286): hitam-putih Courier New (K290), kepala
     * satu baris (kode, nomor, babak, jadwal, halaman) di setiap halaman,
     * tanpa logo, kaki, dan catatan. Heat dan lintasan satu tabel per heat;
     * Start bersama satu lembar per kelompok dengan urutan tiba dan waktu;
     * Lapangan satu daftar dengan kolom percobaan; Lompat Tinggi kelompok
     * kolom per ketinggian dengan kotak percobaan, lalu Terbaik dan
     * Peringkat (F17-49, K377), di kertas mendatar karena kolomnya banyak
     * (K382). Kolom Ket. dan baris tanda tangan juri di setiap lembar.
     *
     * @param array{babak: array<string, mixed>, seri: array<int, list<array<string, mixed>>>, lolos: string} $daftar satu butir `SeriLintasan::untukUnduhan()`
     */
    public static function pdf(array $daftar, string $kertas = KertasPdf::A4): string
    {
        $mendatar = self::mendatar($daftar['babak']);
        $mpdf     = PdfHariLomba::mpdf(KertasPdf::opsi($kertas, $mendatar) + [
            'margin_left'   => self::MARGIN_SISI_MM,
            'margin_right'  => self::MARGIN_SISI_MM,
            'margin_top'    => 16,
            'margin_header' => 8,
            'margin_bottom' => 10,
            'margin_footer' => 0,
        ] + PdfHariLomba::opsiHurufResmi());
        $mpdf->SetTitle('Lembar juri ' . self::judulBabak($daftar['babak'], false, 'laporan'));
        $mpdf->WriteHTML(self::html($daftar, self::lebarIsi($kertas, $mendatar)));

        return $mpdf->Output('', 'S');
    }

    /**
     * Lembar juri babak ini dicetak mendatar? Ya untuk Lompat Tinggi, yang
     * kolom ketinggian dan kotak percobaannya banyak (K382).
     *
     * @param array<string, mixed> $babak `SeriLintasan::babak()`
     */
    public static function mendatar(array $babak): bool
    {
        return LompatTinggi::adalah((array) ($babak['nomor'] ?? []));
    }

    /**
     * Lebar isi (mm) kertas itu, tegak atau mendatar, dikurangi margin kiri-kanan.
     *
     *     LembarJuri::lebarIsi('a4', false);   // 190
     *     LembarJuri::lebarIsi('a4', true);    // 277
     */
    public static function lebarIsi(string $kertas, bool $mendatar = false): int
    {
        [$lebar, $tinggi] = KertasPdf::UKURAN[KertasPdf::sah($kertas)];

        return ($mendatar ? $tinggi : $lebar) - 2 * self::MARGIN_SISI_MM;
    }

    /**
     * HTML lembar juri untuk mPDF (`pdf()`). `$lebarIsi` (mm) menentukan
     * banyak kolom ketinggian Lompat Tinggi dalam satu tabel.
     *
     * @param array{babak: array<string, mixed>, seri: array<int, list<array<string, mixed>>>, lolos: string} $daftar satu butir `SeriLintasan::untukUnduhan()`
     */
    public static function html(array $daftar, int $lebarIsi = self::LEBAR_ISI_MM): string
    {
        return view('admin/juri/pdf', [
            'kepala'   => self::judulBabak($daftar['babak'], true, 'laporan'),
            'daftar'   => $daftar,
            'lebarIsi' => $lebarIsi,
        ], ['saveData' => false]);
    }

    /**
     * "Kode 112 · Lari 1000 m putra KU 12 · Final", ditambah jadwal bila
     * `$jadwal` ("· Rabu, 9 Desember 2026 07.00 · Lintasan utama"). Nama
     * nomor, kelompok umur, dan babak memakai label Istilah (F15-22).
     *
     * @param array<string, mixed> $babak `SeriLintasan::babak()`
     */
    public static function judulBabak(array $babak, bool $jadwal = false, string $jenis = 'web'): string
    {
        $nomor  = Istilah::nomor($babak['nomor'], $jenis);
        $bagian = [
            ($babak['nomor_acara'] ?? null) === null ? null : 'Kode ' . $babak['nomor_acara'],
            $nomor['nama'] . ' ' . $nomor['kelompok_umur'],
            Istilah::babak((string) $babak['nama'], $jenis),
            $jadwal ? UnduhanSeri::jadwal($babak) : null,
        ];

        return implode(' · ', array_filter($bagian, static fn (?string $b): bool => $b !== null && $b !== ''));
    }

    /**
     * @param array<string, mixed> $babak
     *
     * @return array{seri: string|null, tempat: string}
     */
    private static function kolom(array $babak): array
    {
        $nomor = (array) ($babak['nomor'] ?? []);

        return $babak['kolom'] ?? CaraStart::kolom($nomor['cara_start'] ?? null, (int) ($babak['jumlah_seri'] ?? 0), (string) ($nomor['jenis_hasil'] ?? JenisHasil::WAKTU));
    }

    /**
     * Saring daftar babak (`daftar()['hari']`), murni.
     *
     * `$saringan`: `hari` ('Y-m-d', `belum` = belum dijadwalkan, kosong =
     * semua), `sesi` (`sesi-<nomor>` lintas hari, `tanpa-jam`, kosong = semua), `cari`
     * (sebagian nama nomor, kelompok umur, atau babak), `belum` (true = hanya
     * babak yang barisnya belum terisi semua).
     *
     * @param array<string, list<array<string, mixed>>> $hari
     * @param array{hari?: string, sesi?: string, cari?: string, belum?: bool} $saringan
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public static function saring(array $hari, array $saringan): array
    {
        $pilihHari = (string) ($saringan['hari'] ?? '');
        $sesi      = (string) ($saringan['sesi'] ?? '');
        $cari      = mb_strtolower(trim((string) ($saringan['cari'] ?? '')));
        $belum     = ($saringan['belum'] ?? false) === true;
        $hasil     = [];

        foreach ($hari as $tanggal => $daftar) {
            if ($pilihHari !== '' && $pilihHari !== ($tanggal === '' ? 'belum' : $tanggal)) {
                continue;
            }

            $daftar = array_values(array_filter($daftar, static function (array $b) use ($sesi, $cari, $belum): bool {
                if ($sesi !== '' && ($b['sesi'] ?? '') !== $sesi) {
                    return false;
                }

                if ($belum && $b['peserta'] > 0 && $b['terisi'] >= $b['peserta']) {
                    return false;
                }

                return $cari === '' || str_contains(mb_strtolower($b['nomor_lengkap'] . ' ' . $b['kelompok_umur'] . ' ' . $b['babak'] . ' ' . ($b['nomor_acara'] ?? '')), $cari);
            }));

            if ($daftar !== []) {
                $hasil[$tanggal] = $daftar;
            }
        }

        return $hasil;
    }

    /**
     * Isian satu baris dari formulir menjadi isian `HasilLomba::simpanHasil()`.
     *
     * `$isian`: `peringkat`, `urutan_tiba`, `lintasan` (F12-02; tidak dikirim =
     * isian tersimpan tetap), `prestasi` (waktu, poin; untuk jarak dipakai
     * bila tanpa percobaan), `percobaan` (jarak: daftar teks), `komponen` (poin
     * multi-lomba: kode => teks), `keterangan`, `pasal` (pasal DQ, F11-05;
     * tidak dikirim = pasal tersimpan tetap, K239), `angin` (daftar teks angin
     * tiap lompatan) dan `ketinggian` (sentimeter => tanda O/X/P) untuk
     * laporan (F15-14), `versi`.
     *
     * Nomor jarak: percobaan dipakai bila ada percobaan yang diisi atau baris
     * sudah punya percobaan tersimpan (`$adaPercobaan`); selain itu prestasi
     * apa adanya, supaya prestasi yang diisi tanpa percobaan di halaman hasil
     * tidak terhapus. Komponen Trilomba jarak (F17-11) sama, dengan
     * `komponen` sebagai pengganti `prestasi`.
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     * @param array<string, mixed> $isian
     *
     * @return array<string, mixed>
     */
    public static function isianBaris(array $nomor, array $isian, bool $adaPercobaan = false): array
    {
        $jenis = $nomor['jenis_hasil'];
        $baris = [
            'keterangan' => is_string($isian['keterangan'] ?? null) ? $isian['keterangan'] : '',
            'versi'      => is_scalar($isian['versi'] ?? null) ? (string) $isian['versi'] : null,
        ];

        if (array_key_exists('pasal', $isian)) {
            $baris['pasal'] = is_string($isian['pasal']) ? $isian['pasal'] : '';
        }

        // Hasil lapangan apa adanya (F12-02, K197); tanding ulang Lompat Tinggi (K400).
        foreach (['peringkat', 'urutan_tiba', 'lintasan', 'tanding_ulang'] as $kotak) {
            if (is_string($isian[$kotak] ?? null)) {
                $baris[$kotak] = $isian[$kotak];
            }
        }

        // Isian laporan (F15-14): angin tiap lompatan dan tanda O/X/P, hanya bila dikirim.
        if (is_array($isian['angin'] ?? null)) {
            $baris['angin'] = array_map(static fn ($a): string => is_string($a) ? $a : '', array_values($isian['angin']));
        }

        if (is_array($isian['ketinggian'] ?? null)) {
            // Tanda teks (`XXO`) atau kotak per percobaan (`['X', 'X', 'O']`, K377).
            $baris['ketinggian'] = array_map(static fn ($t): array|string => is_array($t) ? array_map(static fn ($k): string => is_string($k) ? $k : '', array_values($t)) : (is_string($t) ? $t : ''), $isian['ketinggian']);
        }

        $percobaan = array_map(static fn ($p): string => is_string($p) ? $p : '', is_array($isian['percobaan'] ?? null) ? array_values($isian['percobaan']) : []);
        $prestasi  = is_string($isian['prestasi'] ?? null) ? $isian['prestasi'] : '';

        $adaIsianCoba = array_filter($percobaan, static fn (string $p): bool => trim($p) !== '') !== [];

        if ($jenis === JenisHasil::MULTI && Percobaan::komponenJarak($nomor) !== null && is_array($isian['percobaan'] ?? null)
            && ($adaPercobaan || $adaIsianCoba || ! array_key_exists('komponen', $isian))) {
            // Komponen Trilomba jarak (F17-11): prestasi komponen dihitung dari percobaan.
            $baris['percobaan'] = $percobaan;
        } elseif ($jenis === JenisHasil::MULTI) {
            $baris['komponen'] = array_filter(is_array($isian['komponen'] ?? null) ? $isian['komponen'] : [], 'is_string');
        } elseif ($jenis === JenisHasil::JARAK && ($adaPercobaan || $adaIsianCoba || ! array_key_exists('prestasi', $isian))) {
            $baris['percobaan'] = $percobaan;
        } else {
            $baris['prestasi'] = $prestasi;
        }

        return $baris;
    }

    /**
     * Isi baris yang dikirim balik ke lembar juri setelah tersimpan.
     *
     * @param array<string, mixed> $h `HasilLomba::hasilBabak()`
     *
     * @return array{id: int, versi: int, peringkat: string, urutan_tiba: string, lintasan: string, prestasi: string, isian: string, percobaan: list<string>, angin: list<string>, ketinggian: array<int, string>, komponen: array<string, string>, rincian: list<array<string, mixed>>, keterangan: string, pasal: string, ringkasan: string}
     */
    public static function ringkas(array $h): array
    {
        return [
            'id'         => (int) $h['id'],
            'versi'      => (int) $h['versi'],
            'peringkat'   => $h['peringkat'] === null ? '' : (string) $h['peringkat'],
            'urutan_tiba' => $h['urutan_tiba'] === null ? '' : (string) $h['urutan_tiba'],
            'lintasan'    => $h['lintasan'] === null ? '' : (string) $h['lintasan'],
            'tanding_ulang' => ($h['tanding_ulang'] ?? null) === null ? '' : (string) $h['tanding_ulang'],
            'prestasi'   => (string) $h['prestasi_teks'],
            // Total poin multi-lomba untuk tombol Isi peringkat dari prestasi (F15-27).
            'nilai'      => $h['prestasi'],
            'isian'      => (string) $h['prestasi_isian'],
            'percobaan'  => $h['percobaan_teks'],
            // Isian laporan (F15-14).
            'angin'      => $h['angin_teks'] ?? [],
            'ketinggian' => array_map('strval', $h['ketinggian'] ?? []),
            'komponen'   => $h['rincian_isian'],
            'rincian'    => $h['rincian'],
            'keterangan' => (string) $h['keterangan'],
            'pasal'      => (string) ($h['pasal'] ?? ''),
            'ringkasan'  => self::ringkasan($h),
        ];
    }

    /**
     * Teks pendek isi baris: prestasi (terbaik/total poin) atau keterangan.
     * Pasal ditulis di belakang DQ; mundur (r) dengan prestasi menulis
     * prestasinya (F11-05).
     *
     * @param array<string, mixed> $h `HasilLomba::hasilBabak()`
     */
    public static function ringkasan(array $h): string
    {
        if ($h['keterangan'] === 'r' && $h['prestasi'] !== null) {
            return self::ringkasanPrestasi($h) . ', mundur';
        }

        if ($h['keterangan'] !== null) {
            $arti = (string) (Peringkat::KETERANGAN[$h['keterangan']] ?? $h['keterangan']);

            return ($h['pasal'] ?? null) !== null ? $arti . ' (' . $h['pasal'] . ')' : $arti;
        }

        return self::ringkasanPrestasi($h);
    }

    /**
     * @param array<string, mixed> $h `HasilLomba::hasilBabak()`
     */
    private static function ringkasanPrestasi(array $h): string
    {
        // Lompat Tinggi dengan tanda O/X (K377): prestasinya best dari tanda.
        $tanda = ($h['ketinggian'] ?? null) !== null;

        if ($h['prestasi'] === null) {
            return $h['percobaan'] !== null ? 'Belum ada percobaan sah' : ($tanda ? 'Belum ada lompatan berhasil' : '');
        }

        if ($h['rincian'] !== []) {
            return 'Total ' . $h['prestasi_teks'] . ' poin';
        }

        return ($h['percobaan'] !== null || $tanda ? 'Terbaik ' : '') . $h['prestasi_teks'];
    }
}
