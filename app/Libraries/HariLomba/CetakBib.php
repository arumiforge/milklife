<?php

namespace App\Libraries\HariLomba;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * Cetak nomor atlet (BIB) massal (F8-03, K124, asumsi 5 K125).
 *
 * Hanya atlet dari pendaftaran Lunas yang sudah punya nomor atlet, urut
 * nomor atlet. Satu BIB = setengah A4 mendatar, dua BIB per halaman A4 tegak
 * (panitia memotongnya di garis tengah). Isi tiap BIB (K198, K205, K206):
 * logo MilkLife Athletics Challenge di sudut kiri atas dan kanan atas,
 * kelompok umur besar di tengah atas, lalu di kotak tengah nomor atlet sangat
 * besar, nama atlet, dan sekolah, dengan tata letak dan huruf tanpa kait yang
 * sama dengan gambar JPG (`GambarBib::tataLetak()`).
 *
 * Per sekolah (K137, K216): sekolah = NPSN (K109, K124); pendaftaran tanpa
 * NPSN menjadi sekolah sendiri dengan kunci `p<id pendaftaran>`. Unduhan per
 * sekolah berupa PDF, atau ZIP berisi gambar JPG per atlet saja
 * (`GambarBib`). Unduhan semua sekolah dipisah (K216): ZIP gambar (satu
 * folder per sekolah, JPG saja) dan ZIP PDF (satu PDF per sekolah); tidak
 * ada ZIP campuran JPG dan PDF. Daftar sekolah diurutkan nama secara alami
 * (KARANGAN 2 sebelum KARANGAN 10). Latar dan logo dari `TampilanBib`.
 *
 *     $bib = new CetakBib();
 *     $bib->kelompokUmur();      // [['id' => 2, 'nama' => 'KU 10', 'atlet' => 40], ...]
 *     $bib->atlet(2);            // atlet KU 10; null = semua kelompok umur
 *     $bib->pdf(2);              // isi berkas PDF, dua BIB per A4
 *     $bib->namaBerkas(2);       // 'BIB_KU10_MilkLifeAthleticsChallenge_2026.pdf'
 *     $bib->sekolah();           // [['kunci' => '20318001', 'nama' => 'SD …', 'npsn' => '20318001', 'kabupaten' => 'KUDUS', 'atlet' => 12, 'kelompok_umur' => [...]], ...]
 *     $bib->atletSekolah('20318001');
 *     $bib->pdfSekolah('20318001');
 *     $bib->isiZip($zip, '20318001');                    // ZipAlir: gambar JPG satu sekolah
 *     $bib->isiZip($zip, null);                          // gambar JPG semua sekolah, satu folder per sekolah
 *     $bib->isiZip($zip, null, CetakBib::ZIP_PDF);       // satu PDF per sekolah
 *
 * BIB cadangan (F14-17, K256): cadangan yang belum dipakai, per KU atau
 * semua, dengan tampilan BIB biasa tetapi garis isian nama dan sekolah
 * (`GambarBib::tataLetak()` dengan `cadangan` true):
 *
 *     $bib->cadangan(2);                                 // [['nomor_dada' => '2041', 'kelompok_umur' => 'KU 10', 'nama' => '', 'sekolah' => '', 'cadangan' => true], ...]
 *     $bib->pdfCadangan(2);                              // PDF, dua BIB per A4
 *     $bib->isiZipCadangan($zip, null);                  // JPG, satu folder per KU
 *     CetakBib::namaBerkasCadangan('KU 10', 'pdf');      // 'BIB_Cadangan_KU10_MilkLife…_2026.pdf'
 */
final class CetakBib
{
    /**
     * Kunci sekolah: NPSN, atau `p<id pendaftaran>` bila tanpa NPSN.
     */
    private const KUNCI_SEKOLAH = "COALESCE(NULLIF(p.npsn, ''), CONCAT('p', p.id))";

    /**
     * Nama huruf BIB di mPDF (`GambarBib::huruf()`).
     */
    private const HURUF_PDF = 'bibtebal';

    /**
     * Jenis isi ZIP (K216): gambar JPG per atlet, atau satu PDF per sekolah.
     */
    public const ZIP_GAMBAR = 'gambar';

    public const ZIP_PDF = 'pdf';

    private BaseConnection $db;

    private ?TampilanBib $tampilan;

    public function __construct(?BaseConnection $db = null, ?TampilanBib $tampilan = null)
    {
        $this->db       = $db ?? db_connect();
        $this->tampilan = $tampilan;
    }

    /**
     * Kelompok umur berurutan beserta banyak atlet ber-BIB dari pendaftaran Lunas.
     *
     * @return list<array{id: int, nama: string, atlet: int}>
     */
    public function kelompokUmur(): array
    {
        $jumlah = array_column($this->kueriAtlet(null)->select('a.kelompok_umur_id, COUNT(*) AS jumlah')->groupBy('a.kelompok_umur_id')->get()->getResultArray(), 'jumlah', 'kelompok_umur_id');

        return array_map(static fn (array $ku): array => [
            'id'    => (int) $ku['id'],
            'nama'  => (string) $ku['nama'],
            'atlet' => (int) ($jumlah[$ku['id']] ?? 0),
        ], $this->db->table('kelompok_umur')->select('id, nama')->orderBy('urutan')->orderBy('id')->get()->getResultArray());
    }

    public function namaKelompokUmur(int $id): ?string
    {
        $baris = $this->db->table('kelompok_umur')->select('nama')->where('id', $id)->get()->getRow();

        return $baris === null ? null : (string) $baris->nama;
    }

    /**
     * @return list<array{nomor_dada: string, nama: string, sekolah: string, kelompok_umur: string}>
     */
    public function atlet(?int $kelompokUmurId): array
    {
        return self::bentukAtlet($this->kueriAtlet($kelompokUmurId)
            ->select('a.nomor_dada, a.nama, p.nama_sekolah, ku.nama AS kelompok_umur')
            ->orderBy('a.nomor_dada')
            ->get()->getResultArray());
    }

    public function namaBerkas(?int $kelompokUmurId): string
    {
        $ku = $kelompokUmurId === null ? 'Semua' : PdfHariLomba::rapat($this->namaKelompokUmur($kelompokUmurId));

        return 'BIB_' . $ku . PdfHariLomba::akhiranBerkas() . '.pdf';
    }

    /**
     * Sekolah yang punya atlet ber-BIB dari pendaftaran Lunas, urut nama
     * secara alami tanpa membedakan huruf besar-kecil (KARANGAN 2 sebelum
     * KARANGAN 10, K216), lalu kunci. `kelompok_umur` berisi banyak atlet
     * ber-BIB sekolah itu per kelompok umur, urut kelompok umur.
     *
     * @return list<array{kunci: string, nama: string, npsn: string, kabupaten: string, atlet: int, kelompok_umur: list<array{id: int, nama: string, atlet: int}>}>
     */
    public function sekolah(): array
    {
        $baris = $this->kueriAtlet(null)
            ->select(self::KUNCI_SEKOLAH . ' AS kunci, MAX(p.nama_sekolah) AS nama, MAX(p.npsn) AS npsn, MAX(p.kabupaten) AS kabupaten, COUNT(*) AS atlet', false)
            ->groupBy('kunci')
            ->get()->getResultArray();

        $perKu = [];

        foreach ($this->kueriAtlet(null)
            ->select(self::KUNCI_SEKOLAH . ' AS kunci, ku.id, ku.nama, COUNT(*) AS atlet', false)
            ->groupBy(['kunci', 'ku.id'])
            ->orderBy('ku.urutan')->orderBy('ku.id')
            ->get()->getResultArray() as $ku) {
            $perKu[$ku['kunci']][] = ['id' => (int) $ku['id'], 'nama' => (string) $ku['nama'], 'atlet' => (int) $ku['atlet']];
        }

        $sekolah = array_map(static fn (array $s): array => [
            'kunci'         => (string) $s['kunci'],
            'nama'          => (string) $s['nama'],
            'npsn'          => (string) $s['npsn'],
            'kabupaten'     => (string) $s['kabupaten'],
            'atlet'         => (int) $s['atlet'],
            'kelompok_umur' => $perKu[$s['kunci']] ?? [],
        ], $baris);

        usort($sekolah, static fn (array $a, array $b): int => strnatcasecmp($a['nama'], $b['nama']) ?: strcmp($a['kunci'], $b['kunci']));

        return $sekolah;
    }

    /**
     * Perkiraan besar dan lama unduhan semua sekolah (K216), untuk keterangan
     * di halaman. Diukur dengan latar panitia: satu JPG sekitar 0,5 MB dan
     * 0,08 detik; PDF sekitar 0,1 MB dan 0,02 detik per atlet ditambah
     * latar sekitar 0,3 MB per sekolah. Lama paling sedikit 1 menit.
     *
     * @return array{gambar_mb: int, gambar_menit: int, pdf_mb: int, pdf_menit: int}
     */
    public static function perkiraanUnduhan(int $atlet, int $sekolah): array
    {
        return [
            'gambar_mb'    => max(1, (int) ceil($atlet * 0.5)),
            'gambar_menit' => max(1, (int) ceil($atlet * 0.08 / 60)),
            'pdf_mb'       => max(1, (int) ceil($atlet * 0.1 + $sekolah * 0.3)),
            'pdf_menit'    => max(1, (int) ceil($atlet * 0.02 / 60)),
        ];
    }

    /**
     * Satu sekolah menurut kuncinya, atau `null` bila tidak ada atlet ber-BIB.
     *
     * @return array{kunci: string, nama: string, npsn: string, kabupaten: string, atlet: int, kelompok_umur: list<array{id: int, nama: string, atlet: int}>}|null
     */
    public function satuSekolah(string $kunci): ?array
    {
        foreach ($this->sekolah() as $s) {
            if ($s['kunci'] === $kunci) {
                return $s;
            }
        }

        return null;
    }

    /**
     * Atlet ber-BIB satu sekolah (NPSN, atau `p<id>` untuk pendaftaran tanpa
     * NPSN), urut nomor atlet. Kunci tidak dikenal = daftar kosong.
     *
     * @return list<array{nomor_dada: string, nama: string, sekolah: string, kelompok_umur: string}>
     */
    public function atletSekolah(string $kunci): array
    {
        if (preg_match('/^(\d{8}|p\d{1,10})$/', $kunci) !== 1) {
            return [];
        }

        $kueri = $this->kueriAtlet(null);

        if ($kunci[0] === 'p') {
            $kueri->where('p.id', (int) substr($kunci, 1))->groupStart()->where('p.npsn', null)->orWhere('p.npsn', '')->groupEnd();
        } else {
            $kueri->where('p.npsn', $kunci);
        }

        return self::bentukAtlet($kueri->select('a.nomor_dada, a.nama, p.nama_sekolah, ku.nama AS kelompok_umur')->orderBy('a.nomor_dada')->get()->getResultArray());
    }

    /**
     * Nama berkas per sekolah: nama sekolah dan jenisnya, hanya huruf dan
     * angka, misalnya `BIB_SDNEGERI1KARANGAN_MilkLife…_2026.pdf` atau
     * `BIB_SDNEGERI1KARANGAN_Gambar_MilkLife…_2026.zip`.
     */
    public static function namaBerkasSekolah(string $namaSekolah, string $ekstensi): string
    {
        return 'BIB_' . substr(PdfHariLomba::rapat($namaSekolah), 0, 60) . ($ekstensi === 'zip' ? '_Gambar' : '') . PdfHariLomba::akhiranBerkas() . '.' . $ekstensi;
    }

    /**
     * Nama berkas ZIP semua sekolah: `BIB_SemuaSekolah_Gambar_…zip` atau `BIB_SemuaSekolah_PDF_…zip`.
     */
    public static function namaBerkasSemua(string $jenis = self::ZIP_GAMBAR): string
    {
        return 'BIB_SemuaSekolah_' . ($jenis === self::ZIP_PDF ? 'PDF' : 'Gambar') . PdfHariLomba::akhiranBerkas() . '.zip';
    }

    public function pdfSekolah(string $kunci): string
    {
        return $this->pdfDari($this->atletSekolah($kunci));
    }

    /**
     * Isi ZIP (K216), tanpa campuran JPG dan PDF:
     *
     * - `ZIP_GAMBAR`: gambar JPG per atlet (`<nomor atlet> - <NAMA>.jpg`).
     *   Satu sekolah: berkas langsung di akar ZIP; `null` = semua sekolah,
     *   satu folder per sekolah (`<nama sekolah> - <NPSN>/`).
     * - `ZIP_PDF`: satu PDF per sekolah di akar ZIP (`<nama sekolah> - <NPSN>.pdf`).
     *
     * Nama yang sama (misalnya dua sekolah tanpa NPSN bernama sama) diberi
     * akhiran ` (2)`, ` (3)`, … Tiap berkas langsung dikirim lewat `ZipAlir`,
     * jadi memori tidak membengkak untuk ribuan atlet.
     *
     * @return array{sekolah: int, atlet: int}
     */
    public function isiZip(ZipAlir $zip, ?string $kunci = null, string $jenis = self::ZIP_GAMBAR): array
    {
        $daftar = $kunci === null ? $this->sekolah() : array_values(array_filter([$this->satuSekolah($kunci)]));
        $pdf    = $jenis === self::ZIP_PDF;

        $tampilan = $this->tampilan();
        $logo     = TampilanBib::logoPng();
        $latar    = $tampilan->latarJpg();
        $gambar   = $pdf ? null : new GambarBib($tampilan, $logo, $latar);
        $jumlah   = 0;
        $terpakai = [];

        foreach ($daftar as $s) {
            $atlet  = $this->atletSekolah($s['kunci']);
            $nama   = self::namaFolder($s['nama'] . ($s['npsn'] !== '' ? ' - ' . $s['npsn'] : ''));
            $jumlah += count($atlet);

            if ($pdf) {
                $zip->tambah(self::namaUnik($nama, '.pdf', $terpakai), $this->pdfDari($atlet, $logo, $latar));

                continue;
            }

            $awal = $kunci === null ? self::namaUnik($nama, '/', $terpakai) : '';

            foreach ($atlet as $a) {
                $zip->tambah(self::namaUnik($awal . self::namaFolder($a['nomor_dada'] . ' - ' . mb_strtoupper($a['nama'])), '.jpg', $terpakai), $gambar->jpg($a));
            }
        }

        if ($daftar === []) {
            $zip->tambah('BACA.txt', 'Belum ada atlet dengan nomor atlet (BIB) dari pendaftaran Lunas.');
        }

        return ['sekolah' => count($daftar), 'atlet' => $jumlah];
    }

    /**
     * `$nama . $akhiran`, diberi ` (2)`, ` (3)`, … bila sudah dipakai di ZIP ini.
     *
     * @param array<string, true> $terpakai nama yang sudah dipakai (diperbarui)
     */
    private static function namaUnik(string $nama, string $akhiran, array &$terpakai): string
    {
        $hasil = $nama . $akhiran;

        for ($ke = 2; isset($terpakai[mb_strtolower($hasil)]); $ke++) {
            $hasil = $nama . ' (' . $ke . ')' . $akhiran;
        }

        $terpakai[mb_strtolower($hasil)] = true;

        return $hasil;
    }

    /**
     * Nama folder atau berkas yang aman di semua sistem: huruf, angka, spasi,
     * titik, koma, tanda kurung, dan tanda hubung; paling panjang 100 huruf.
     */
    public static function namaFolder(string $nama): string
    {
        $nama = (string) preg_replace('/[^A-Za-z0-9 .,()\-]+/', '', $nama);
        $nama = trim((string) preg_replace('/\s+/', ' ', $nama), ' .');

        return $nama === '' ? 'Tanpa nama' : rtrim(substr($nama, 0, 100), ' .');
    }

    public function pdf(?int $kelompokUmurId): string
    {
        return $this->pdfDari($this->atlet($kelompokUmurId));
    }

    /**
     * PDF dari daftar atlet: A4 tegak tanpa margin, dua BIB per halaman
     * (210 × 148,5 mm) dengan garis potong putus-putus di tengah. Digambar
     * langsung (bukan HTML) supaya letak dan ukuran tulisan sama persis dengan
     * gambar JPG. Logo dan latar boleh diberikan supaya tidak dibaca ulang
     * dari disk untuk tiap sekolah.
     *
     * @param list<array{nomor_dada: string, nama: string, sekolah: string, kelompok_umur: string, cadangan?: bool}> $atlet
     */
    private function pdfDari(array $atlet, ?string $logo = null, ?string $latar = null, string $kosong = 'Belum ada atlet dengan nomor atlet (BIB) dari pendaftaran Lunas.'): string
    {
        $tampilan = $this->tampilan();
        $logo   ??= TampilanBib::logoPng();
        $latar  ??= $tampilan->latarJpg();
        $huruf    = GambarBib::huruf();

        $mpdf = PdfHariLomba::mpdf([
            'format'        => 'A4',
            'margin_left'   => 0,
            'margin_right'  => 0,
            'margin_top'    => 0,
            'margin_bottom' => 0,
            'fontDir'       => [...(new ConfigVariables())->getDefaults()['fontDir'], dirname($huruf)],
            'fontdata'      => (new FontVariables())->getDefaults()['fontdata'] + [self::HURUF_PDF => ['R' => basename($huruf)]],
        ]);
        $mpdf->SetTitle('Nomor Atlet (BIB)');
        $mpdf->SetAutoPageBreak(false);
        $ukuranLogo = null;

        if ($logo !== null && ($info = @getimagesizefromstring($logo)) !== false) {
            $mpdf->imageVars['logo'] = $logo;
            $ukuranLogo              = GambarBib::ukuranLogo($info[0], $info[1]);
        }

        if ($latar !== null) {
            $mpdf->imageVars['latar'] = $latar;
        }

        if ($atlet === []) {
            $mpdf->WriteHTML('<p style="font-family: dejavusans; font-size: 14pt; text-align: center; color: #5B6475; padding-top: 40mm;">' . esc($kosong) . '</p>');

            return $mpdf->Output('', 'S');
        }

        foreach (array_chunk($atlet, 2) as $isi) {
            $mpdf->AddPage();

            foreach ($isi as $urutan => $a) {
                $this->gambarBib($mpdf, $a, $urutan * GambarBib::TINGGI_MM, $ukuranLogo, $latar !== null, $huruf);
            }

            // Garis potong putus-putus di tengah halaman.
            $mpdf->SetDrawColor(138, 148, 166);
            $mpdf->SetLineWidth(0.3);
            $mpdf->SetDash(2, 1.5);
            $mpdf->Line(0, GambarBib::TINGGI_MM, GambarBib::LEBAR_MM, GambarBib::TINGGI_MM);
            $mpdf->SetDash();
        }

        return $mpdf->Output('', 'S');
    }

    /**
     * Satu BIB di halaman PDF mulai dari `$atas` mm.
     *
     * @param array{nomor_dada: string, kelompok_umur: string, nama?: string, sekolah?: string, cadangan?: bool} $atlet
     * @param array{0: float, 1: float}|null                                                                   $ukuranLogo
     */
    private function gambarBib(Mpdf $mpdf, array $atlet, float $atas, ?array $ukuranLogo, bool $latar, string $huruf): void
    {
        $letak = GambarBib::tataLetak($atlet, $ukuranLogo, $huruf);

        if ($latar) {
            $mpdf->Image('var:latar', 0, $atas, GambarBib::LEBAR_MM, GambarBib::TINGGI_MM, 'jpg', '', true, false);
        } else {
            // BIB polos: hitam di atas tepi atas kotak, putih (kertas) di bawahnya.
            $mpdf->SetFillColor(...self::rgb(GambarBib::WARNA_ATAS_POLOS));
            $mpdf->Rect(0, $atas, GambarBib::LEBAR_MM, GambarBib::KOTAK[1], 'F');
        }

        foreach ($letak['logo'] as [$x, $y, $l, $t]) {
            $mpdf->Image('var:logo', $x, $atas + $y, $l, $t, 'png', '', true, false);
        }

        // BIB cadangan (K256): garis isian putih bergaris tepi hitam, atau hitam tanpa latar.
        foreach ($letak['isian'] as $garis) {
            $setengah = GambarBib::ISIAN_TEBAL / 2;

            if ($latar) {
                $mpdf->SetFillColor(...self::rgb(GambarBib::WARNA_GARIS));
                $mpdf->Rect($garis['x1'] - GambarBib::GARIS_MM, $atas + $garis['y'] - $setengah - GambarBib::GARIS_MM, $garis['x2'] - $garis['x1'] + 2 * GambarBib::GARIS_MM, GambarBib::ISIAN_TEBAL + 2 * GambarBib::GARIS_MM, 'F');
            }

            $mpdf->SetFillColor(...self::rgb($latar ? GambarBib::WARNA_HIASAN : GambarBib::WARNA_GARIS));
            $mpdf->Rect($garis['x1'], $atas + $garis['y'] - $setengah, $garis['x2'] - $garis['x1'], GambarBib::ISIAN_TEBAL, 'F');
        }

        foreach ($letak['tulisan'] as $baris) {
            $mpdf->SetFont(self::HURUF_PDF, '', $baris['pt']);
            $x = $baris['x'] - $mpdf->GetStringWidth($baris['teks']) / 2;
            $y = $atas + $baris['dasar'];

            if ($baris['garis']) {
                // Garis tepi hitam: tulisan yang hanya digaris (mode teks 1) dua kali
                // setebal GARIS_MM, lalu tulisan berwarna menutupi separuh garis di dalam huruf.
                [$r, $g, $b] = self::rgb(GambarBib::WARNA_GARIS);
                $mpdf->Text($x, $y, $baris['teks'], [], 0, sprintf('1 Tr %.3F w 1 j 1 J %.3F %.3F %.3F RG ', 2 * GambarBib::GARIS_MM * Mpdf::SCALE, $r / 255, $g / 255, $b / 255));
            }

            $mpdf->SetTextColor(...self::rgb($baris['warna']));
            $mpdf->WriteText($x, $y, $baris['teks']);
        }
    }

    /**
     * BIB cadangan yang belum dipakai (K256), urut kelompok umur lalu urutan
     * pesan; `null` = semua kelompok umur.
     *
     * @return list<array{nomor_dada: string, nama: string, sekolah: string, kelompok_umur: string, kelompok_umur_id: int, cadangan: true}>
     */
    public function cadangan(?int $kelompokUmurId): array
    {
        $kueri = $this->db->table('bib_cadangan bc')
            ->select('bc.nomor_dada, bc.kelompok_umur_id, ku.nama AS kelompok_umur')
            ->join('kelompok_umur ku', 'ku.id = bc.kelompok_umur_id')
            ->where('bc.dipakai_pada', null)
            ->orderBy('ku.urutan')->orderBy('ku.id')->orderBy('bc.id');

        if ($kelompokUmurId !== null) {
            $kueri->where('bc.kelompok_umur_id', $kelompokUmurId);
        }

        return array_map(static fn (array $c): array => [
            'nomor_dada'       => (string) $c['nomor_dada'],
            'nama'             => '',
            'sekolah'          => '',
            'kelompok_umur'    => (string) $c['kelompok_umur'],
            'kelompok_umur_id' => (int) $c['kelompok_umur_id'],
            'cadangan'         => true,
        ], $kueri->get()->getResultArray());
    }

    /**
     * PDF BIB cadangan yang belum dipakai, dua per A4 seperti BIB biasa.
     */
    public function pdfCadangan(?int $kelompokUmurId): string
    {
        return $this->pdfDari($this->cadangan($kelompokUmurId), kosong: 'Belum ada BIB cadangan yang belum dipakai.');
    }

    /**
     * ZIP gambar JPG BIB cadangan yang belum dipakai: satu KU langsung di
     * akar ZIP (`<nomor>.jpg`), semua KU satu folder per KU.
     *
     * @return int banyak gambar
     */
    public function isiZipCadangan(ZipAlir $zip, ?int $kelompokUmurId): int
    {
        $daftar = $this->cadangan($kelompokUmurId);

        if ($daftar === []) {
            $zip->tambah('BACA.txt', 'Belum ada BIB cadangan yang belum dipakai.');

            return 0;
        }

        $gambar = new GambarBib($this->tampilan(), TampilanBib::logoPng());

        foreach ($daftar as $c) {
            $awal = $kelompokUmurId === null ? self::namaFolder($c['kelompok_umur']) . '/' : '';
            $zip->tambah($awal . $c['nomor_dada'] . '.jpg', $gambar->jpg($c));
        }

        return count($daftar);
    }

    /**
     * Nama berkas BIB cadangan: `BIB_Cadangan_<KU>…pdf` atau `…zip`
     * (`Semua` untuk semua kelompok umur).
     */
    public static function namaBerkasCadangan(?string $namaKelompokUmur, string $ekstensi): string
    {
        $ku = $namaKelompokUmur === null ? 'Semua' : PdfHariLomba::rapat($namaKelompokUmur);

        return 'BIB_Cadangan_' . $ku . PdfHariLomba::akhiranBerkas() . '.' . ($ekstensi === 'zip' ? 'zip' : 'pdf');
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function rgb(string $hex): array
    {
        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }

    private function tampilan(): TampilanBib
    {
        return $this->tampilan ??= TampilanBib::dariPengaturan();
    }

    /**
     * @param list<array<string, mixed>> $baris
     *
     * @return list<array{nomor_dada: string, nama: string, sekolah: string, kelompok_umur: string}>
     */
    private static function bentukAtlet(array $baris): array
    {
        return array_map(static fn (array $a): array => [
            'nomor_dada'    => (string) $a['nomor_dada'],
            'nama'          => (string) $a['nama'],
            'sekolah'       => (string) $a['nama_sekolah'],
            'kelompok_umur' => (string) $a['kelompok_umur'],
        ], $baris);
    }

    /**
     * Atlet ber-BIB dari pendaftaran Lunas.
     */
    private function kueriAtlet(?int $kelompokUmurId): BaseBuilder
    {
        $kueri = $this->db->table('atlet a')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->join('kelompok_umur ku', 'ku.id = a.kelompok_umur_id')
            ->where('p.status', 'lunas')
            ->where('a.nomor_dada IS NOT NULL', null, false);

        if ($kelompokUmurId !== null) {
            $kueri->where('a.kelompok_umur_id', $kelompokUmurId);
        }

        return $kueri;
    }
}
