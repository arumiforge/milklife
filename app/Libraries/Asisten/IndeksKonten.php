<?php

namespace App\Libraries\Asisten;

use App\Controllers\GaleriController;
use App\Controllers\JadwalController;
use App\Controllers\PesertaController;
use App\Libraries\Bantuan\IsiBantuan;
use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\Rekor;
use App\Libraries\IsiHalamanDepan;
use App\Libraries\ModeArsip;
use App\Libraries\Pengumuman\JendelaKeputusan;
use App\Libraries\Pengumuman\JendelaPengumuman;
use App\Models\TeksBerjalanModel;
use Closure;
use Throwable;

/**
 * Indeks konten publik untuk asisten "Sobat MilkLife" (F14-16, K255).
 *
 * Memecah isi halaman publik menjadi potongan `{judul, teks, jalur}` (jalur
 * relatif situs, boleh berjangkar `#bagian`), lalu mencarinya dengan BM25
 * sederhana (`cari()`). Hanya isi yang memang tampil di halaman publik:
 * Bantuan, info acara, kelompok umur dan nomor lomba (biaya hanya bila
 * halaman depan menampilkannya), Agenda, jadwal per hari, hasil dan klasemen
 * yang terbit, rekor dan peserta bila halamannya menyala (nama, sekolah, KU),
 * pengumuman aktif, unduhan, dan halaman menu. **Tidak pernah** membaca data
 * Cek Pendaftaran, NISN, nomor WA pendaftar, bukti bayar, catatan admin,
 * rekening, atau isi panel.
 *
 * Indeks ditembolok dengan kunci dari sidik isi tabel terkait (jumlah baris
 * dan waktu ubah terakhir, sidiknya ditembolok 1 menit), dan dibuat ulang
 * paling lama tiap 10 menit.
 *
 *     $indeks = new IndeksKonten();
 *     $indeks->cari('biaya KU 10');   // 5 potongan teratas + skor
 */
final class IndeksKonten
{
    public const LAMA_TEMBOLOK = 600;

    public const LAMA_SIDIK = 60;

    public const AWALAN_TEMBOLOK = 'asisten_indeks_';

    public const KUNCI_SIDIK = 'asisten_sidik_konten';

    public const HASIL_MAKS = 5;

    /**
     * Tabel yang memengaruhi isi publik => kolom waktu ubah (null = hanya jumlah baris).
     */
    private const TABEL_SIDIK = [
        'settings'      => 'updated_at',
        'faq'           => 'diubah_pada',
        'kelompok_umur' => 'diubah_pada',
        'nomor_lomba'   => 'diubah_pada',
        'jadwal'        => 'diubah_pada',
        'unduhan'       => 'diubah_pada',
        'tautan'        => 'diubah_pada',
        'pendaftaran'   => 'diubah_pada',
        'atlet'         => 'diubah_pada',
        'babak'         => 'diubah_pada',
        'butir_jadwal'  => 'diubah_pada',
        'rekor'         => 'diubah_pada',
    ];

    /**
     * @var list<array{judul: string, teks: string, jalur: string}>|null
     */
    private ?array $potongan = null;

    /**
     * @param list<array{judul: string, teks: string, jalur: string}>|null $potongan Isi tetap untuk uji; null = dari web.
     */
    public function __construct(?array $potongan = null)
    {
        $this->potongan = $potongan;
    }

    /**
     * Semua potongan, dari tembolok bila sidiknya sama.
     *
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    public function potongan(): array
    {
        if ($this->potongan !== null) {
            return $this->potongan;
        }

        $kunci = self::AWALAN_TEMBOLOK . self::sidik();
        $ada   = cache($kunci);

        if (is_array($ada)) {
            return $this->potongan = $ada;
        }

        $this->potongan = $this->bangun();
        cache()->save($kunci, $this->potongan, self::LAMA_TEMBOLOK);

        return $this->potongan;
    }

    /**
     * Hapus tembolok indeks (misalnya setelah pengaturan asisten disimpan).
     */
    public static function lupakan(): void
    {
        cache()->delete(self::KUNCI_SIDIK);
        cache()->deleteMatching(self::AWALAN_TEMBOLOK . '*');
    }

    /**
     * Potongan teratas yang cocok dengan pertanyaan, skor menurun.
     *
     * @return list<array{judul: string, teks: string, jalur: string, skor: float}>
     */
    public function cari(string $pertanyaan, int $paling = self::HASIL_MAKS): array
    {
        $kataTanya = array_values(array_unique(TeksAsisten::kata($pertanyaan)));
        $potongan  = $this->potongan();

        if ($kataTanya === [] || $potongan === []) {
            return [];
        }

        // Kata judul dihitung dua kali supaya judul yang cocok lebih kuat.
        $dok     = [];
        $panjang = 0;
        $df      = [];

        foreach ($potongan as $i => $p) {
            $kata = TeksAsisten::kata($p['judul']);
            $kata = array_merge($kata, $kata, TeksAsisten::kata($p['teks']));
            $dok[$i] = array_count_values($kata);
            $dok[$i . '_n'] = count($kata);
            $panjang += count($kata);

            foreach (array_keys($dok[$i]) as $k) {
                $df[$k] = ($df[$k] ?? 0) + 1;
            }
        }

        $n     = count($potongan);
        $rata  = max(1, $panjang / $n);
        $k1    = 1.2;
        $b     = 0.75;
        $hasil = [];

        foreach ($potongan as $i => $p) {
            $skor = 0.0;

            foreach ($kataTanya as $k) {
                $tf = $dok[$i][$k] ?? 0;

                if ($tf === 0) {
                    continue;
                }

                $idf  = log(1 + ($n - $df[$k] + 0.5) / ($df[$k] + 0.5));
                $skor += $idf * ($tf * ($k1 + 1)) / ($tf + $k1 * (1 - $b + $b * $dok[$i . '_n'] / $rata));
            }

            if ($skor > 0) {
                $hasil[] = $p + ['skor' => round($skor, 4)];
            }
        }

        usort($hasil, static fn (array $a, array $c): int => $c['skor'] <=> $a['skor']);

        // Satu jalur cukup sekali (misalnya beberapa potongan halaman yang sama).
        $unik = [];

        foreach ($hasil as $h) {
            $kunci = $h['jalur'] . '|' . $h['judul'];

            if (! isset($unik[$kunci])) {
                $unik[$kunci] = $h;
            }
        }

        return array_slice(array_values($unik), 0, $paling);
    }

    /**
     * Tautan menu utama untuk mode arahan bila tidak ada yang cocok.
     *
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    public function menuUtama(): array
    {
        return array_values(array_filter($this->potongan(), static fn (array $p): bool => str_starts_with($p['judul'], 'Halaman ')));
    }

    /**
     * Sidik isi tabel terkait, ditembolok `LAMA_SIDIK` detik.
     */
    public static function sidik(): string
    {
        $ada = cache(self::KUNCI_SIDIK);

        if (is_string($ada) && $ada !== '') {
            return $ada;
        }

        $bagian = [];

        try {
            $db = db_connect();

            foreach (self::TABEL_SIDIK as $tabel => $kolom) {
                $baris    = $db->query('SELECT COUNT(*) AS n' . ($kolom === null ? '' : ', MAX(`' . $kolom . '`) AS m') . ' FROM `' . $db->prefixTable($tabel) . '`')->getRowArray();
                $bagian[] = $tabel . ':' . ($baris['n'] ?? 0) . ':' . ($baris['m'] ?? '');
            }
        } catch (Throwable) {
            // Tabel belum ada: indeks tetap diperbarui paling lama tiap 10 menit.
            $bagian = ['waktu:' . intdiv(time(), self::LAMA_TEMBOLOK)];
        }

        $sidik = substr(hash('sha256', implode('|', $bagian)), 0, 16);
        cache()->save(self::KUNCI_SIDIK, $sidik, self::LAMA_SIDIK);

        return $sidik;
    }

    // ---------- Pembangun potongan ----------

    /**
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    public function bangun(): array
    {
        $potongan = [];

        foreach ([
            $this->menu(...),
            $this->acara(...),
            $this->kelompokUmur(...),
            $this->agenda(...),
            $this->bantuan(...),
            $this->jadwal(...),
            $this->hasil(...),
            $this->rekor(...),
            $this->peserta(...),
            $this->pengumuman(...),
            $this->unduhan(...),
        ] as $pembangun) {
            $potongan = array_merge($potongan, $this->aman($pembangun));
        }

        return array_values(array_map(static fn (array $p): array => [
            'judul' => mb_substr(self::rapikan($p['judul']), 0, 150),
            'teks'  => mb_substr(self::rapikan($p['teks']), 0, 1500),
            'jalur' => $p['jalur'],
        ], array_filter($potongan, static fn (array $p): bool => trim($p['judul']) !== '')));
    }

    /**
     * @param Closure(): list<array{judul: string, teks: string, jalur: string}> $pembangun
     *
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function aman(Closure $pembangun): array
    {
        try {
            return $pembangun();
        } catch (Throwable $e) {
            log_message('error', 'Asisten: sebagian indeks konten dilewati: ' . $e->getMessage());

            return [];
        }
    }

    /**
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function menu(): array
    {
        $arsip = ModeArsip::aktif();
        $menu  = [
            $arsip
                ? ['Halaman Beranda', 'Halaman depan: ucapan terima kasih, juara umum tiap jenjang, kelompok umur, nomor lomba, unduhan, lokasi, dan kontak panitia.', '']
                : ['Halaman Beranda', 'Halaman depan: info acara, kelompok umur, nomor lomba, agenda, unduhan, lokasi, dan kontak panitia.', ''],
            ['Halaman Bantuan', 'Tanya-jawab (FAQ), panduan langkah pendaftaran bergambar, dan tombol tanya panitia lewat WhatsApp.', 'bantuan'],
            ['Halaman Cek Pendaftaran', 'Cek status pendaftaran, bukti pendaftaran, dan unggah bukti bayar dengan ID pendaftaran.', 'cek-pendaftaran'],
            ['Halaman Unduhan', 'Unduh juknis, flyer, dan berkas lain dari panitia.', 'unduhan'],
        ];

        try {
            if ((new IsiHalamanDepan())->bukaTutup()->terbuka()) {
                $menu[] = ['Halaman Daftar', 'Formulir pendaftaran sekolah: daftar atlet, nomor lomba, dan cara mendaftar.', 'pendaftaran'];
            }
        } catch (Throwable) {
            // Keadaan pendaftaran tidak terbaca: tautan Daftar tidak ditawarkan.
        }

        if (JadwalController::tampil()) {
            $menu[] = ['Halaman Jadwal', 'Jadwal pertandingan per hari: jam tiap nomor lomba dan babak, ISHOMA, dan denah venue.', 'jadwal'];
        }

        if ((new HasilLomba())->adaTerbit()) {
            $menu[] = ['Halaman Hasil', 'Hasil lomba dan juara tiap nomor yang sudah diterbitkan panitia.', 'hasil'];
            $menu[] = ['Halaman Klasemen', 'Klasemen sekolah (juara umum) per kelompok umur dari hasil yang terbit.', 'hasil/klasemen'];
        }

        if (PesertaController::tampil()) {
            $menu[] = ['Halaman Peserta', 'Daftar atlet yang ikut: cari nama atlet atau sekolah, kelompok umur, dan nomor lomba.', 'peserta'];
        }

        if (Rekor::tampil()) {
            $menu[] = ['Halaman Rekor', 'Rekor kejuaraan tiap nomor lomba.', 'rekor'];
        }

        if (GaleriController::tampil()) {
            $menu[] = ['Halaman Galeri', 'Album foto acara.', 'galeri'];
        }

        // Ringkasan seri (F15-02), ditautkan selama sakelarnya menyala.
        if ($arsip && (bool) setting('Ringkasan.tampil')) {
            $menu[] = ['Halaman Ringkasan', 'Ringkasan seri: jumlah atlet, sekolah, nomor lomba, kehadiran, dan juara umum.', 'ringkasan'];
        }

        return array_map(static fn (array $m): array => ['judul' => $m[0], 'teks' => $m[1], 'jalur' => $m[2]], $menu);
    }

    /**
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function acara(): array
    {
        $isi   = new IsiHalamanDepan();
        $acara = $isi->acara();
        $teks  = trim($acara['nama'] . ' ' . $acara['seri_tahun']) . '.';

        if ($acara['tanggal'] !== '') {
            $teks .= ' Tanggal lomba: ' . $acara['tanggal'] . '.';
        }

        if ($acara['tempat'] !== '') {
            $teks .= ' Tempat lomba: ' . $acara['tempat'] . '.';
        }

        // Mode arsip (F15-03): tanpa ajakan mendaftar; ucapan terima kasih halaman depan ikut diindeks.
        if ($isi->arsip()) {
            return [
                ['judul' => 'Waktu dan tempat lomba', 'teks' => $teks . ' Lomba sudah selesai. Kapan dan di mana lomba diadakan, lokasi venue.', 'jalur' => '#lokasi'],
                ['judul' => 'Lomba sudah selesai, pendaftaran ditutup', 'teks' => ModeArsip::judul() . '. Pendaftaran dan daftar ulang sudah ditutup. Data sekolah dan bukti pendaftaran tetap bisa dilihat di Cek Pendaftaran.', 'jalur' => 'cek-pendaftaran'],
                ['judul' => 'Ucapan terima kasih panitia', 'teks' => strip_tags(ModeArsip::ucapanHtml()), 'jalur' => ''],
                ['judul' => 'Tanya panitia', 'teks' => 'Hubungi atau kontak panitia lewat WhatsApp untuk pertanyaan yang belum terjawab.', 'jalur' => 'bantuan#tanya-panitia'],
            ];
        }

        $hasil = [
            ['judul' => 'Waktu dan tempat lomba', 'teks' => $teks . ' Kapan dan di mana lomba diadakan, lokasi venue.', 'jalur' => '#lokasi'],
            ['judul' => 'Pendaftaran dibuka dan ditutup', 'teks' => $isi->bukaTutup()->kalimat() . ' Cara daftar: isi formulir pendaftaran sekolah di web ini, lalu cek status dengan Cek Pendaftaran.', 'jalur' => 'bantuan'],
            ['judul' => 'Tanya panitia', 'teks' => 'Hubungi atau kontak panitia lewat WhatsApp untuk pertanyaan yang belum terjawab.', 'jalur' => 'bantuan#tanya-panitia'],
        ];

        return $hasil;
    }

    /**
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function kelompokUmur(): array
    {
        $isi   = new IsiHalamanDepan();
        $biaya = $isi->tampilkanBiaya();
        $hasil = [];

        foreach ($isi->kelompokUmur() as $ku) {
            $teks = $ku['nama'] . ': atlet lahir ' . $ku['tahun_lahir'] . self::tahunSatuSatu($ku['tahun_lahir']) . '.';

            if ($ku['jenjang'] !== '') {
                $teks .= ' Jenjang: ' . $ku['jenjang'] . '.';
            }

            foreach ($ku['pilihan'] as $pilihan) {
                $teks .= ' ' . $pilihan . '.';
            }

            if ($biaya && $ku['biaya_individu'] !== null) {
                $teks .= ' Biaya individu Rp' . number_format((int) $ku['biaya_individu'], 0, ',', '.') . ' per atlet.';
            }

            $individu = array_map(static fn (array $n): string => $n['nama'] . ' ' . $n['kategori_label'], $ku['nomor_individu']);
            $beregu   = array_map(static fn (array $n): string => $n['nama'] . ' ' . $n['kategori_label']
                . ($biaya && $n['biaya_beregu'] !== null ? ' (biaya tim Rp' . number_format((int) $n['biaya_beregu'], 0, ',', '.') . ')' : ''), $ku['nomor_beregu']);

            if ($individu !== []) {
                $teks .= ' Nomor lomba individu: ' . implode(', ', $individu) . '.';
            }

            if ($beregu !== []) {
                $teks .= ' Nomor lomba beregu (estafet/tim): ' . implode(', ', $beregu) . '.';
            }

            $hasil[] = ['judul' => 'Kelompok umur ' . $ku['nama'], 'teks' => $teks, 'jalur' => '#lomba'];
        }

        return $hasil;
    }

    /**
     * "2014–2016" → " (2014, 2015, 2016)" supaya tahun di tengah rentang ikut ditemukan.
     */
    private static function tahunSatuSatu(string $rentang): string
    {
        if (preg_match('/(\d{4})\D+(\d{4})/u', $rentang, $m) !== 1) {
            return '';
        }

        [$awal, $akhir] = [(int) min($m[1], $m[2]), (int) max($m[1], $m[2])];

        return $akhir - $awal > 1 && $akhir - $awal < 10 ? ' (' . implode(', ', range($awal, $akhir)) . ')' : '';
    }

    /**
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function agenda(): array
    {
        $hasil = [];

        // Bagian jadwal halaman depan disembunyikan saat mode arsip (F15-03).
        if (ModeArsip::aktif()) {
            return [];
        }

        foreach ((new IsiHalamanDepan())->jadwal() as $j) {
            $teks = $j['judul'];

            if ($j['waktu'] !== null) {
                $teks .= ', ' . tanggal_id($j['waktu'], true);
            }

            if ($j['tempat'] !== '') {
                $teks .= ', di ' . $j['tempat'];
            }

            $hasil[] = ['judul' => 'Agenda: ' . $j['judul'], 'teks' => $teks . '. ' . $j['keterangan'], 'jalur' => '#jadwal'];
        }

        return $hasil;
    }

    /**
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function bantuan(): array
    {
        $hasil = [];

        foreach ((new IsiBantuan())->kategori() as $kategori) {
            foreach ($kategori['butir'] as $b) {
                $hasil[] = [
                    'judul' => $b['pertanyaan'],
                    'teks'  => html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '</li>'], ' ', $b['jawaban'])), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'jalur' => 'bantuan#faq-' . (int) $b['id'],
                ];
            }
        }

        return $hasil;
    }

    /**
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function jadwal(): array
    {
        if (! JadwalController::tampil()) {
            return [];
        }

        $perHari = [];

        foreach ((new JadwalPertandingan())->semua() as $b) {
            if ($b['tanggal'] === null) {
                continue;
            }

            $perHari[$b['tanggal']][] = [($b['jam'] ?? '99:99'), ($b['jam'] ?? '') . ' ' . $b['nomor_lengkap'] . ' ' . $b['babak']];
        }

        foreach ((new ButirJadwal())->semua() as $b) {
            $perHari[$b['tanggal']][] = [($b['jam'] ?? '99:99'), ($b['jam'] ?? '') . ' ' . $b['judul'] . ($b['jenis'] === 'ishoma' ? ' (ISHOMA, istirahat)' : '') . ' ' . $b['isi']];
        }

        ksort($perHari);
        $hasil = [];

        foreach ($perHari as $tanggal => $baris) {
            usort($baris, static fn (array $a, array $c): int => $a[0] <=> $c[0]);
            $hasil[] = [
                'judul' => 'Jadwal pertandingan ' . JadwalPertandingan::namaHari($tanggal),
                'teks'  => 'Jam lomba: ' . implode('; ', array_map(static fn (array $b): string => trim($b[1]), $baris)) . '.',
                'jalur' => 'jadwal/' . JadwalPertandingan::penggalHari($tanggal),
            ];
        }

        return $hasil;
    }

    /**
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function hasil(): array
    {
        $lomba = new HasilLomba();
        $juara = [];

        foreach ($lomba->juara(true) as $j) {
            $juara[$j['nomor_id']][] = 'juara ' . $j['peringkat'] . ' ' . $j['nama'] . ' (' . $j['sekolah'] . ')';
        }

        $hasil = [];

        foreach ($lomba->daftarNomor(true) as $ku) {
            foreach ($ku['nomor'] as $n) {
                $teks    = 'Hasil lomba ' . $n['nama'] . ' ' . $ku['nama'] . ' sudah terbit.';
                $teks   .= isset($juara[$n['id']]) ? ' Pemenang: ' . implode(', ', $juara[$n['id']]) . '.' : '';
                $hasil[] = ['judul' => 'Hasil ' . $n['nama'] . ' ' . $ku['nama'], 'teks' => $teks, 'jalur' => 'hasil/' . (int) $n['id']];
            }
        }

        foreach ($lomba->klasemen(true) as $jenjang) {
            $teratas = array_slice(array_map(static fn (array $b): string => $b['peringkat'] . '. ' . $b['sekolah'], $jenjang['baris'] ?? []), 0, 5);

            if ($teratas !== []) {
                $hasil[] = ['judul' => 'Klasemen juara umum ' . ($jenjang['label'] ?? ''), 'teks' => 'Klasemen sekolah teratas: ' . implode(', ', $teratas) . '.', 'jalur' => 'hasil/klasemen'];
            }
        }

        return $hasil;
    }

    /**
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function rekor(): array
    {
        if (! Rekor::tampil()) {
            return [];
        }

        $hasil = [];

        foreach ((new Rekor())->daftar(true) as $i => $kelompok) {
            $baris = array_map(static fn (array $r): string => ($r['nomor'] ?? '') . ' ' . ($r['teks'] ?? '') . ' oleh ' . ($r['atlet'] ?? '') . ' (' . ($r['sekolah'] ?? '') . ')', $kelompok['rekor']);
            $hasil[] = ['judul' => 'Rekor kejuaraan ' . $kelompok['kelompok_umur'], 'teks' => 'Rekor: ' . implode('; ', $baris) . '.', 'jalur' => 'rekor#rekor-ku-' . $i];
        }

        return $hasil;
    }

    /**
     * Atlet Lunas per sekolah: hanya nama, sekolah, dan kelompok umur, seperti halaman Peserta.
     *
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function peserta(): array
    {
        if (! PesertaController::tampil()) {
            return [];
        }

        $baris = db_connect()->table('atlet a')
            ->select('a.nama, p.nama_sekolah, ku.nama AS kelompok_umur')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->join('kelompok_umur ku', 'ku.id = a.kelompok_umur_id')
            ->where('p.status', 'lunas')
            ->orderBy('p.nama_sekolah')->orderBy('a.nama')
            ->limit(5000)
            ->get()->getResultArray();

        $perSekolah = [];

        foreach ($baris as $b) {
            $perSekolah[(string) $b['nama_sekolah']][] = $b['nama'] . ' (' . $b['kelompok_umur'] . ')';
        }

        $hasil = [];

        foreach ($perSekolah as $sekolah => $atlet) {
            $hasil[] = [
                'judul' => 'Peserta dari ' . $sekolah,
                'teks'  => 'Atlet ' . $sekolah . ' yang ikut lomba: ' . implode(', ', $atlet) . '.',
                'jalur' => 'peserta?' . http_build_query(['q' => mb_substr($sekolah, 0, 60)]),
            ];
        }

        return $hasil;
    }

    /**
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function pengumuman(): array
    {
        $hasil = [];
        $data  = JendelaPengumuman::data();

        if ($data !== null) {
            $hasil[] = ['judul' => 'Pengumuman: ' . $data['judul'], 'teks' => strip_tags($data['isi_html']), 'jalur' => ''];
        }

        if (JendelaKeputusan::aktif()) {
            $keputusan = JendelaKeputusan::isi();
            $hasil[]   = ['judul' => 'Keputusan panitia: ' . $keputusan['judul'], 'teks' => $keputusan['ringkas'], 'jalur' => ''];
        }

        if (TeksBerjalanModel::tampil()) {
            $teks = array_map(static fn (array $b): string => (string) ($b['teks'] ?? ''), model(TeksBerjalanModel::class)->publik());

            if (array_filter($teks) !== []) {
                $hasil[] = ['judul' => 'Pengumuman singkat', 'teks' => implode('. ', $teks), 'jalur' => ''];
            }
        }

        return $hasil;
    }

    /**
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function unduhan(): array
    {
        return array_map(static fn (array $u): array => [
            'judul' => 'Unduhan: ' . $u['judul'],
            'teks'  => 'Berkas ' . $u['jenis'] . ' ' . $u['judul'] . ' untuk diunduh. ' . $u['keterangan'],
            'jalur' => 'unduhan',
        ], (new IsiHalamanDepan())->unduhan());
    }

    private static function rapikan(string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }
}
