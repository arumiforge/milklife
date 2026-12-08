<?php

namespace App\Libraries\Asisten;

use App\Controllers\GaleriController;
use App\Controllers\JadwalController;
use App\Controllers\PesertaController;
use App\Controllers\RekorController;
use App\Libraries\Bantuan\IsiBantuan;
use App\Libraries\DataPendaftaran;
use App\Libraries\Hasil\ButirJadwal;
use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\Rekor;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\IsiHalamanDepan;
use App\Libraries\Istilah;
use App\Libraries\ModeArsip;
use App\Libraries\Pendaftaran\Regu;
use App\Libraries\Pengumuman\JendelaKeputusan;
use App\Libraries\Pengumuman\JendelaPengumuman;
use App\Libraries\PesertaPublik;
use App\Models\NomorLombaModel;
use App\Models\TeksBerjalanModel;
use Closure;
use LogicException;
use Throwable;

/**
 * Indeks konten untuk asisten "Sobat MilkLife" (F14-16, K255; diperluas
 * F15-39, K306).
 *
 * Memecah isi web menjadi potongan `{judul, teks, jalur, data?}` (jalur
 * relatif situs, boleh berjangkar `#bagian`; `TANPA_TAUTAN` bila halamannya
 * mati atau tidak ada), lalu mencarinya dengan BM25 sederhana (`cari()`) di
 * atas indeks kata terbalik. `data` = potongan data per atlet atau per
 * sekolah yang teksnya sendiri adalah jawaban (mode arahan menuliskannya).
 *
 * Isi halaman publik: Bantuan, info acara, kelompok umur dan nomor lomba
 * (biaya hanya bila halaman depan menampilkannya), Agenda, jadwal per hari,
 * hasil dan klasemen yang terbit, pengumuman aktif, unduhan, dan halaman
 * menu. Sejak K306 juga data berikut, walau halaman publiknya dimatikan
 * (tanpa tautan halaman itu):
 *
 * - **Peserta** (atlet Lunas): nama, sekolah, BIB, KU, tahun lahir,
 *   putra/putri, dan nomor lomba yang diikuti; tautan ke Peserta bila menyala.
 * - **Heat dan lintasan** babak yang daftar heat-nya sudah dikunci, per
 *   atlet (atau regu) per babak, dengan hari dan jam. Babak yang belum
 *   dikunci tidak dibaca.
 * - **Hasil terbit** per atlet (atau regu) per nomor: prestasi dan peringkat
 *   tiap babak; **rekor** walau halaman Rekor mati. Hasil yang belum terbit
 *   tidak dibaca.
 * - **Keadaan pendaftaran sekolah**: label web (Menunggu Konfirmasi
 *   Pembayaran, Lunas, Semua atlet ditolak), jumlah atlet, dan daftar ulang
 *   sudah/belum; tautan ke Cek Pendaftaran tanpa kueri.
 * - **Ofisial**: nama penanggung jawab atau pendamping per sekolah.
 *
 * **Tidak pernah** dibaca: kolom di `KOLOM_TERLARANG` (NISN, NIK, nomor WA
 * atau telepon, tanggal lahir lengkap, foto, alamat, berkas, catatan admin,
 * nominal, bukti, ID pendaftaran, kode bukti) dan tabel di `TABEL_TERLARANG`.
 * Kueri pembangun data memilih kolomnya lewat `kolom()`, yang menolak kolom
 * terlarang.
 *
 * Indeks (potongan dan indeks katanya) ditembolok dengan kunci dari sidik
 * isi tabel terkait (jumlah baris dan waktu ubah terakhir, sidiknya
 * ditembolok 1 menit), dan dibuat ulang paling lama tiap 10 menit.
 *
 *     $indeks = new IndeksKonten();
 *     $indeks->cari('biaya KU 10');            // 5 potongan teratas + skor
 *     $indeks->cari('heat berapa BIB 1023');   // potongan heat atlet BIB 1023
 */
final class IndeksKonten
{
    public const LAMA_TEMBOLOK = 600;

    public const LAMA_SIDIK = 60;

    public const AWALAN_TEMBOLOK = 'asisten_indeks_';

    public const KUNCI_SIDIK = 'asisten_sidik_konten';

    public const HASIL_MAKS = 5;

    /**
     * Jalur potongan tanpa halaman publik (halamannya mati, atau memang
     * tidak ada seperti ofisial): dijawab tanpa tautan.
     */
    public const TANPA_TAUTAN = '-';

    /**
     * Daftar larangan (K306) di satu tempat: kolom yang **tidak pernah**
     * dibaca pembangun potongan data, di tabel mana pun (`kolom()` menolaknya).
     * Tahun lahir hanya lewat `TAHUN_LAHIR`.
     */
    public const KOLOM_TERLARANG = [
        // Identitas.
        'nisn', 'nik',
        // Nomor WA atau telepon siapa pun.
        'nomor_wa', 'wa', 'telepon', 'no_hp', 'hp',
        // Tanggal lahir lengkap (tahun lahir dan KU boleh).
        'tanggal_lahir',
        // Foto, alamat, dan berkas.
        'foto', 'alamat', 'desa_kelurahan', 'kecamatan', 'berkas', 'ukuran',
        // Catatan admin dan nama petugas panel.
        'catatan', 'alasan', 'petugas', 'nama_pengambil', 'dibuat_oleh', 'hadir_oleh', 'ikut_oleh', 'diperiksa_oleh', 'ditolak_oleh',
        // Nominal dan bukti bayar.
        'total', 'subtotal_individu', 'subtotal_beregu', 'biaya', 'biaya_tim', 'total_sebelum', 'total_sesudah', 'rekening',
        // ID pendaftaran, kode bukti, dan kunci kirim.
        'id_pendaftaran', 'kode_bukti', 'kunci_kirim',
    ];

    /**
     * Tabel yang tidak pernah dibaca indeks (bukti bayar, alamat sekolah,
     * riwayat dan akun panel, data pengunjung).
     */
    public const TABEL_TERLARANG = [
        'bukti_bayar', 'sekolah', 'riwayat_admin', 'admin', 'atlet_diganti', 'usulan_nama_sekolah',
        'foto_lembar_juri', 'kunjungan', 'langganan_notifikasi', 'notifikasi_terkirim', 'asisten_riwayat',
    ];

    /**
     * Satu-satunya ungkapan yang menyentuh `tanggal_lahir`: tahunnya saja.
     */
    public const TAHUN_LAHIR = 'YEAR(a.tanggal_lahir) AS tahun_lahir';

    /**
     * Batas atlet yang diindeks (Seri 2: 1.641 atlet).
     */
    public const ATLET_MAKS = 5000;

    /**
     * Tabel yang memengaruhi isi indeks => ungkapan sidik selain jumlah
     * baris (nama kolom saja = `MAX(kolom)`).
     *
     * @var array<string, list<string>>
     */
    private const TABEL_SIDIK = [
        'settings'         => ['updated_at'],
        'faq'              => ['diubah_pada'],
        'kelompok_umur'    => ['diubah_pada'],
        // Terbit dan tarik hasil tidak mengubah `diubah_pada`.
        'nomor_lomba'      => ['diubah_pada', 'MAX(hasil_terbit_pada)', 'COUNT(hasil_terbit_pada)'],
        'jadwal'           => ['diubah_pada'],
        'unduhan'          => ['diubah_pada'],
        'tautan'           => ['diubah_pada'],
        'pendaftaran'      => ['diubah_pada'],
        'penanggung_jawab' => ['diubah_pada'],
        'daftar_ulang'     => ['diubah_pada'],
        'atlet'            => ['diubah_pada'],
        'atlet_nomor'      => ['diubah_pada'],
        'atlet_ditolak'    => ['dibuat_pada'],
        'babak'            => ['diubah_pada', 'COUNT(seri_dikunci_pada)'],
        'hasil'            => ['diubah_pada'],
        'butir_jadwal'     => ['diubah_pada'],
        'rekor'            => ['diubah_pada'],
    ];

    /**
     * @var list<array{judul: string, teks: string, jalur: string, data?: bool}>|null
     */
    private ?array $potongan = null;

    /**
     * Kunci tembolok indeks kata bila potongan dari web; null = isi uji.
     */
    private ?string $kunciKata = null;

    /**
     * Indeks kata terbalik untuk `cari()`.
     *
     * @var array{pos: array<string, array<int, int>>, len: array<int, int>, grup: array<int, int>, n: array{int, int}, rata: array{float, float}}|null
     */
    private ?array $kata = null;

    /**
     * @param list<array{judul: string, teks: string, jalur: string, data?: bool}>|null $potongan Isi tetap untuk uji; null = dari web.
     */
    public function __construct(?array $potongan = null)
    {
        $this->potongan = $potongan;
    }

    /**
     * Semua potongan, dari tembolok bila sidiknya sama.
     *
     * @return list<array{judul: string, teks: string, jalur: string, data?: bool}>
     */
    public function potongan(): array
    {
        if ($this->potongan !== null) {
            return $this->potongan;
        }

        $sidik           = self::sidik();
        $kunci           = self::AWALAN_TEMBOLOK . $sidik;
        $this->kunciKata = self::AWALAN_TEMBOLOK . 'kata_' . $sidik;
        $ada             = cache($kunci);

        if (is_array($ada)) {
            return $this->potongan = $ada;
        }

        $this->potongan = $this->bangun();
        cache()->save($kunci, $this->potongan, self::LAMA_TEMBOLOK);
        cache()->delete($this->kunciKata);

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
     * Potongan teratas yang cocok dengan pertanyaan, skor menurun (BM25).
     * Skor sama: urutan potongan di indeks.
     *
     * @return list<array{judul: string, teks: string, jalur: string, data?: bool, skor: float}>
     */
    public function cari(string $pertanyaan, int $paling = self::HASIL_MAKS): array
    {
        $kataTanya = array_values(array_unique(TeksAsisten::kata($pertanyaan)));
        $potongan  = $this->potongan();

        if ($kataTanya === [] || $potongan === []) {
            return [];
        }

        $indeks = $this->indeksKata();
        $k1     = 1.2;
        // Normalisasi panjang per grup (BM25 b); sama untuk kedua grup.
        $bGrup  = [0.75, 0.75];
        $skor   = [];

        // Potongan halaman (grup 0) dan potongan data (grup 1) punya statistik
        // sendiri (jumlah, panjang rata-rata, df), supaya ribuan potongan
        // atlet tidak melemahkan kata umum seperti "lahir" atau "KU" di
        // potongan halaman. Skor tiap grup dibagi jumlah idf semua kata tanya
        // di grup itu (kata yang tidak ada di grup = idf terbesar), jadi kedua
        // grup sebanding: bagian pertanyaan yang terjawab, bukan besar angka.
        // Urutan di dalam satu grup tidak berubah oleh pembagian ini.
        $pembagi = [0.0, 0.0];

        foreach ($kataTanya as $k) {
            $daftar = $indeks['pos'][$k] ?? [];
            $df     = [0, 0];

            foreach (array_keys($daftar) as $i) {
                $df[$indeks['grup'][$i]]++;
            }

            $idf = array_map(static fn (int $g): float => log(1 + ($indeks['n'][$g] - $df[$g] + 0.5) / ($df[$g] + 0.5)), [0, 1]);
            $pembagi[0] += $idf[0];
            $pembagi[1] += $idf[1];

            // Hanya potongan yang memuat kata tanya yang dihitung (indeks terbalik).
            foreach ($daftar as $i => $tf) {
                $g        = $indeks['grup'][$i];
                $skor[$i] = ($skor[$i] ?? 0.0) + $idf[$g] * ($tf * ($k1 + 1)) / ($tf + $k1 * (1 - $bGrup[$g] + $bGrup[$g] * $indeks['len'][$i] / $indeks['rata'][$g]));
            }
        }

        $urut = [];

        foreach ($skor as $i => $s) {
            if ($s > 0 && isset($potongan[$i])) {
                $urut[] = [round($s / max(1e-9, $pembagi[$indeks['grup'][$i]]), 4), $i];
            }
        }

        usort($urut, static fn (array $a, array $c): int => [$c[0], $a[1]] <=> [$a[0], $c[1]]);

        // Satu jalur cukup sekali (misalnya beberapa potongan halaman yang sama).
        $unik = [];

        foreach ($urut as [$s, $i]) {
            $p     = $potongan[$i];
            $kunci = $p['jalur'] . '|' . $p['judul'];
            $unik[$kunci] ??= $p + ['skor' => $s];

            if (count($unik) >= $paling) {
                break;
            }
        }

        return array_values($unik);
    }

    /**
     * Indeks kata terbalik: kata => [nomor potongan => kemunculan], panjang
     * dan grup tiap potongan (0 = halaman, 1 = data), serta jumlah dan
     * panjang rata-rata per grup. Kata judul dihitung dua kali supaya judul
     * yang cocok lebih kuat. Ditembolok bersama potongannya supaya ribuan
     * potongan atlet tidak dipecah ulang tiap pertanyaan.
     *
     * @return array{pos: array<string, array<int, int>>, len: array<int, int>, grup: array<int, int>, n: array{int, int}, rata: array{float, float}}
     */
    private function indeksKata(): array
    {
        if ($this->kata !== null) {
            return $this->kata;
        }

        $potongan = $this->potongan();
        $ada      = $this->kunciKata === null ? null : cache($this->kunciKata);

        if (is_array($ada) && isset($ada['pos'], $ada['len'], $ada['grup'], $ada['n'], $ada['rata']) && count($ada['len']) === count($potongan)) {
            return $this->kata = $ada;
        }

        $pos     = [];
        $len     = [];
        $grup    = [];
        $n       = [0, 0];
        $panjang = [0, 0];

        foreach ($potongan as $i => $p) {
            $kata     = TeksAsisten::kata($p['judul']);
            $kata     = array_merge($kata, $kata, TeksAsisten::kata($p['teks']));
            $g        = ($p['data'] ?? false) === true ? 1 : 0;
            $len[$i]  = count($kata);
            $grup[$i] = $g;
            $n[$g]++;
            $panjang[$g] += $len[$i];

            foreach (array_count_values($kata) as $k => $tf) {
                $pos[(string) $k][$i] = $tf;
            }
        }

        $this->kata = [
            'pos'  => $pos,
            'len'  => $len,
            'grup' => $grup,
            'n'    => $n,
            'rata' => [max(1.0, $panjang[0] / max(1, $n[0])), max(1.0, $panjang[1] / max(1, $n[1]))],
        ];

        if ($this->kunciKata !== null) {
            cache()->save($this->kunciKata, $this->kata, self::LAMA_TEMBOLOK);
        }

        return $this->kata;
    }

    /**
     * Daftar kolom SELECT yang sudah diperiksa terhadap `KOLOM_TERLARANG`:
     * tiap `alias.kolom` (juga di dalam ungkapan seperti `COUNT(a.id)`)
     * tidak boleh kolom terlarang; `tanggal_lahir` hanya lewat `TAHUN_LAHIR`.
     *
     *     IndeksKonten::kolom('a.nama', 'p.nama_sekolah');   // 'a.nama, p.nama_sekolah'
     *     IndeksKonten::kolom('a.nisn');                     // LogicException
     *
     * @throws LogicException Bila ada kolom terlarang.
     */
    public static function kolom(string ...$kolom): string
    {
        foreach ($kolom as $k) {
            if ($k === self::TAHUN_LAHIR) {
                continue;
            }

            preg_match_all('/(?:\b\w+\.)?`?(\w+)`?/u', (string) preg_replace('/\s+AS\s+\w+\s*$/iu', '', $k), $m);

            foreach ($m[1] as $nama) {
                if (in_array(strtolower($nama), self::KOLOM_TERLARANG, true)) {
                    throw new LogicException('Asisten: kolom terlarang tidak boleh dibaca indeks: ' . $nama);
                }
            }
        }

        return implode(', ', $kolom);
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

            foreach (self::TABEL_SIDIK as $tabel => $ungkapan) {
                $pilih = array_map(static fn (string $u): string => str_contains($u, '(') ? $u : 'MAX(`' . $u . '`)', $ungkapan);
                $baris = $db->query('SELECT ' . implode(', ', ['COUNT(*)', ...$pilih]) . ' FROM `' . $db->prefixTable($tabel) . '`')->getRowArray();
                $bagian[] = $tabel . ':' . implode(':', array_map(static fn (mixed $v): string => (string) $v, array_values($baris ?? [])));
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
            // Data per atlet dan per sekolah (F15-39, K306).
            $this->pesertaAtlet(...),
            $this->heat(...),
            $this->hasilAtlet(...),
            $this->keadaanSekolah(...),
            $this->ofisial(...),
        ] as $pembangun) {
            $potongan = array_merge($potongan, $this->aman($pembangun));
        }

        return array_values(array_map(static fn (array $p): array => [
            'judul' => mb_substr(self::rapikan($p['judul']), 0, 150),
            'teks'  => mb_substr(self::rapikan($p['teks']), 0, 1500),
            'jalur' => $p['jalur'],
        ] + (($p['data'] ?? false) === true ? ['data' => true] : []), array_filter($potongan, static fn (array $p): bool => trim($p['judul']) !== '')));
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
            $menu[] = ['Halaman Jadwal', 'Jadwal pertandingan per hari: jam tiap nomor lomba dan babak, ' . Istilah::web('ishoma') . ', dan denah venue.', 'jadwal'];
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

        // Judul UPP/ISHOMA dari Istilah (K321); "(ISHOMA, istirahat)" tetap sebagai kata kunci pencarian.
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
        // Rekor diindeks walau halaman Rekor mati (K306), tanpa tautan.
        $tampil = Rekor::tampil();
        $hasil  = [];

        $daftar = (new Rekor())->daftar(true);
        $jalur  = RekorController::penggalKu($daftar);

        foreach ($daftar as $i => $kelompok) {
            $baris = array_map(static fn (array $r): string => ($r['nomor'] ?? '') . ' ' . ($r['teks'] ?? '') . ' oleh ' . ($r['atlet'] ?? '') . ' (' . ($r['sekolah'] ?? '') . ')', $kelompok['rekor']);
            $hasil[] = ['judul' => 'Rekor kejuaraan ' . $kelompok['kelompok_umur'], 'teks' => 'Rekor: ' . implode('; ', $baris) . '.', 'jalur' => $tampil ? 'rekor/' . $jalur[$i] : self::TANPA_TAUTAN];
        }

        return $hasil;
    }

    /**
     * Atlet Lunas per sekolah, seperti halaman Peserta: hanya bila halamannya
     * menyala (tautan per sekolah). Data per atlet ada di `pesertaAtlet()`.
     *
     * @return list<array{judul: string, teks: string, jalur: string}>
     */
    private function peserta(): array
    {
        if (! PesertaController::tampil()) {
            return [];
        }

        $baris = db_connect()->table('atlet a')
            ->select(self::kolom('a.nama', 'p.nama_sekolah', 'ku.nama AS kelompok_umur'), false)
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
                'jalur' => 'peserta?' . http_build_query(['cari' => mb_substr($sekolah, 0, 60)]),
            ];
        }

        return $hasil;
    }

    // ---------- Data per atlet dan sekolah (F15-39, K306) ----------

    /**
     * Satu potongan per atlet Lunas, juga bila halaman Peserta mati: nama,
     * sekolah, BIB, KU, tahun lahir, putra/putri, dan nomor lomba yang
     * diikuti. Tautan ke pencarian Peserta hanya bila halamannya menyala.
     *
     * @return list<array{judul: string, teks: string, jalur: string, data: bool}>
     */
    private function pesertaAtlet(): array
    {
        $db    = db_connect();
        $atlet = $db->table('atlet a')
            ->select(self::kolom('a.id', 'a.nama', 'a.nomor_dada', 'a.jenis_kelamin', self::TAHUN_LAHIR, 'p.nama_sekolah', 'ku.nama AS kelompok_umur'), false)
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->join('kelompok_umur ku', 'ku.id = a.kelompok_umur_id')
            ->where('p.status', 'lunas')
            ->orderBy('p.nama_sekolah')->orderBy('a.nama')->orderBy('a.id')
            ->limit(self::ATLET_MAKS)
            ->get()->getResultArray();

        if ($atlet === []) {
            return [];
        }

        $nomor = [];

        foreach ($db->table('atlet_nomor an')
            ->select(self::kolom('an.atlet_id', 'an.regu', 'nl.nama', 'nl.kategori', 'nl.jenis'), false)
            ->join('nomor_lomba nl', 'nl.id = an.nomor_lomba_id')
            ->join('kelompok_umur ku', 'ku.id = nl.kelompok_umur_id')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->where('p.status', 'lunas')
            ->orderBy('ku.urutan')->orderBy('nl.urutan')->orderBy('nl.id')
            ->get()->getResultArray() as $n) {
            $nama = NomorLombaModel::namaLengkap($n);

            if ($n['jenis'] === 'beregu' && Regu::sah($n['regu'])) {
                $nama .= ' (' . Regu::label((string) $n['regu']) . ')';
            }

            $nomor[(int) $n['atlet_id']][] = $nama;
        }

        $tampil = PesertaController::tampil();
        $hasil  = [];

        foreach ($atlet as $a) {
            $nama    = (string) $a['nama'];
            $sekolah = (string) $a['nama_sekolah'];
            $teks    = $nama . ' dari ' . $sekolah . ': atlet ' . mb_strtolower(PesertaPublik::JENIS_KELAMIN[$a['jenis_kelamin']] ?? '') . ' ' . $a['kelompok_umur']
                . ', tahun lahir ' . $a['tahun_lahir']
                . ($a['nomor_dada'] === null ? ', BIB belum ada' : ', BIB ' . $a['nomor_dada']) . '.'
                . ' Nomor lomba yang diikuti: ' . implode(', ', $nomor[(int) $a['id']] ?? ['belum ada']) . '.';

            $hasil[] = [
                'judul' => 'Peserta ' . $nama . ' (' . $sekolah . ')',
                'teks'  => $teks,
                'jalur' => $tampil ? 'peserta?' . http_build_query(['cari' => mb_substr($nama, 0, PesertaPublik::PANJANG_CARI)]) : self::TANPA_TAUTAN,
                'data'  => true,
            ];
        }

        return $hasil;
    }

    /**
     * Heat dan lintasan babak yang daftar heat-nya sudah dikunci: satu
     * potongan per atlet (atau regu) per babak, dengan hari, jam, dan
     * tempat. Babak yang belum dikunci tidak dibaca. Tautan ke halaman babak
     * bila daftar heat publik menyala, selain itu ke Jadwal hari itu bila
     * halaman Jadwal menyala.
     *
     * @return list<array{judul: string, teks: string, jalur: string, data: bool}>
     */
    private function heat(): array
    {
        $babak = [];

        foreach ((new JadwalPertandingan())->semua() as $b) {
            if ($b['seri_dikunci']) {
                $babak[$b['id']] = $b;
            }
        }

        if ($babak === []) {
            return [];
        }

        $db      = db_connect();
        $nomorId = array_values(array_unique(array_column($babak, 'nomor_id')));
        $cara    = array_column($db->table('nomor_lomba')->select(self::kolom('id', 'cara_start'), false)->whereIn('id', $nomorId)->get()->getResultArray(), 'cara_start', 'id');

        $individu = $db->table('hasil h')
            ->select(self::kolom('h.babak_id', 'h.seri', 'h.lintasan', 'a.nama', 'a.nomor_dada', 'p.nama_sekolah'), false)
            ->join('atlet a', 'a.id = h.atlet_id')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->whereIn('h.babak_id', array_keys($babak))
            ->where('h.seri IS NOT NULL', null, false)
            ->orderBy('h.babak_id')->orderBy('h.seri')->orderBy('h.lintasan')
            ->get()->getResultArray();

        $regu = $db->table('hasil h')
            ->select(self::kolom('h.babak_id', 'h.seri', 'h.lintasan', 'h.regu', 'h.pendaftaran_id', 'p.nama_sekolah'), false)
            ->join('pendaftaran p', 'p.id = h.pendaftaran_id')
            ->where('h.atlet_id IS NULL', null, false)
            ->whereIn('h.babak_id', array_keys($babak))
            ->where('h.seri IS NOT NULL', null, false)
            ->orderBy('h.babak_id')->orderBy('h.seri')->orderBy('h.lintasan')
            ->get()->getResultArray();

        $anggota    = $regu === [] ? [] : $this->anggotaRegu($nomorId);
        $tautSeri   = SeriLintasan::tampil();
        $tautJadwal = JadwalController::tampil();
        $hasil      = [];

        foreach (array_merge($individu, $regu) as $h) {
            $b    = $babak[(int) $h['babak_id']];
            $seri = (int) $h['seri'];
            $jam  = $b['jam_seri'][$seri] ?? $b['jam'];
            $urut = CaraStart::dari($cara[$b['nomor_id']] ?? null);

            $tempat = $h['lintasan'] === null ? '' : match ($urut) {
                CaraStart::LINTASAN => ', lintasan ' . (int) $h['lintasan'],
                CaraStart::LAPANGAN => ', urutan tampil ' . (int) $h['lintasan'],
                default             => ', urutan ' . (int) $h['lintasan'],
            };

            $waktu = $b['tanggal'] === null
                ? ' Hari dan jamnya belum dijadwalkan.'
                : ' Hari ' . JadwalPertandingan::namaHari($b['tanggal']) . ($jam === null ? '' : ', jam ' . str_replace(':', '.', $jam) . ' WIB')
                    . ($b['lokasi'] !== '' ? ', di ' . $b['lokasi'] : '') . '.';

            $lomba = $b['nomor_lengkap'] . ' ' . $b['kelompok_umur'];

            if (array_key_exists('regu', $h)) {
                $nama  = $h['nama_sekolah'] . ' ' . Regu::label(Regu::sah($h['regu']) ? (string) $h['regu'] : 'A');
                $orang = $anggota[$b['nomor_id'] . '|' . $h['pendaftaran_id'] . '|' . $h['regu']] ?? [];
                $siapa = $nama . ($orang === [] ? '' : ' (anggota: ' . implode(', ', $orang) . ')');
                $judul = $nama;
            } else {
                $nama  = (string) $h['nama'];
                $siapa = $nama . ' (' . ($h['nomor_dada'] === null ? '' : 'BIB ' . $h['nomor_dada'] . ', ') . $h['nama_sekolah'] . ')';
                // BIB di judul: "heat berapa BIB 1023?" mengutamakan potongan heat.
                $judul = $nama . ($h['nomor_dada'] === null ? '' : ' (BIB ' . $h['nomor_dada'] . ')');
            }

            $hasil[] = [
                'judul' => 'Heat dan jadwal lomba ' . $judul . ': ' . $lomba . ' ' . $b['babak'],
                'teks'  => $siapa . ' lomba ' . $lomba . ', babak ' . $b['babak'] . ': heat ' . $seri . $tempat . '.' . $waktu,
                'jalur' => $tautSeri ? 'jadwal/' . $b['id'] : ($tautJadwal && $b['tanggal'] !== null ? 'jadwal/' . JadwalPertandingan::penggalHari($b['tanggal']) : self::TANPA_TAUTAN),
                'data'  => true,
            ];
        }

        return $hasil;
    }

    /**
     * Nama anggota regu (inti dan cadangan) nomor beregu, urut BIB.
     *
     * @param list<int> $nomorId
     *
     * @return array<string, list<string>> "<nomor>|<pendaftaran>|<regu>" => nama (BIB)
     */
    private function anggotaRegu(array $nomorId): array
    {
        $anggota = [];

        foreach (db_connect()->table('atlet_nomor an')
            ->select(self::kolom('an.nomor_lomba_id', 'an.regu', 'a.pendaftaran_id', 'a.nama', 'a.nomor_dada'), false)
            ->join('atlet a', 'a.id = an.atlet_id')
            ->whereIn('an.nomor_lomba_id', $nomorId)
            ->where('an.regu IS NOT NULL', null, false)
            ->orderBy('a.nomor_dada IS NULL', '', false)->orderBy('a.nomor_dada')->orderBy('a.nama')
            ->get()->getResultArray() as $a) {
            $anggota[$a['nomor_lomba_id'] . '|' . $a['pendaftaran_id'] . '|' . $a['regu']][] = $a['nama'] . ($a['nomor_dada'] === null ? '' : ' BIB ' . $a['nomor_dada']);
        }

        return $anggota;
    }

    /**
     * Hasil yang sudah terbit per atlet (atau regu) per nomor: prestasi dan
     * peringkat tiap babak. Nomor yang belum terbit tidak dibaca.
     *
     * @return list<array{judul: string, teks: string, jalur: string, data: bool}>
     */
    private function hasilAtlet(): array
    {
        $lomba = new HasilLomba();
        $hasil = [];

        foreach ($lomba->daftarNomor(true) as $ku) {
            foreach ($ku['nomor'] as $n) {
                if ($n['terbit_pada'] === null || ! $n['dilombakan'] || $n['babak'] === 0) {
                    continue;
                }

                $nomor = $lomba->nomor($n['id']);

                if ($nomor === null) {
                    continue;
                }

                $peserta = [];

                foreach ($lomba->semuaBabak($nomor) as $b) {
                    foreach ($b['hasil'] as $h) {
                        $peserta[$h['kunci']] ??= ['nama' => $h['nama'], 'sekolah' => $h['sekolah'], 'bib' => $h['nomor_dada'], 'anggota' => $h['anggota'], 'babak' => []];

                        $isi   = trim($h['prestasi_teks'] . ' ' . ($h['keterangan'] ?? ''));
                        $baris = $b['nama'] . ($h['seri'] === null ? '' : ' heat ' . $h['seri']) . ': ' . ($isi === '' ? 'tanpa prestasi' : 'prestasi ' . $isi);

                        if ($h['peringkat'] !== null) {
                            $baris .= ', peringkat ' . $h['peringkat'] . ($b['final'] && $h['peringkat'] <= 3 && $n['gabung_ke'] === null ? ' (juara ' . $h['peringkat'] . ')' : '');
                        }

                        $peserta[$h['kunci']]['babak'][] = $baris . ($h['rekor'] ? ', rekor kejuaraan baru' : '');
                    }
                }

                $lombaNama = $n['nama'] . ' ' . $ku['nama'];

                foreach ($peserta as $p) {
                    $siapa = $p['nama'] . ' (' . ($p['bib'] === null ? '' : 'BIB ' . $p['bib'] . ', ') . $p['sekolah'] . ')'
                        . ($p['anggota'] === [] ? '' : ', anggota: ' . implode(', ', $p['anggota']));

                    $hasil[] = [
                        'judul' => 'Hasil ' . $p['nama'] . ': ' . $lombaNama,
                        'teks'  => 'Hasil lomba ' . $lombaNama . ' untuk ' . $siapa . '. ' . implode('; ', $p['babak']) . '.',
                        'jalur' => 'hasil/' . (int) $n['id'],
                        'data'  => true,
                    ];
                }
            }
        }

        return $hasil;
    }

    /**
     * Keadaan pendaftaran per sekolah (NPSN, atau per pendaftaran bila tanpa
     * NPSN): label status web, jumlah atlet, dan daftar ulang sudah/belum.
     * Tanpa nominal, rekening, bukti bayar, ID pendaftaran, atau kode bukti;
     * tautan ke Cek Pendaftaran tanpa kueri.
     *
     * @return list<array{judul: string, teks: string, jalur: string, data: bool}>
     */
    private function keadaanSekolah(): array
    {
        $baris = db_connect()->table('pendaftaran p')
            ->select(self::kolom(
                'p.id',
                'p.npsn',
                'p.nama_sekolah',
                'p.status',
                '(SELECT COUNT(*) FROM atlet ja WHERE ja.pendaftaran_id = p.id) AS jumlah_atlet',
                '(SELECT COUNT(*) FROM atlet_ditolak jd WHERE jd.pendaftaran_id = p.id) AS jumlah_ditolak',
                '(SELECT COUNT(*) FROM daftar_ulang du WHERE du.pendaftaran_id = p.id) AS daftar_ulang',
            ), false)
            ->orderBy('p.nama_sekolah')->orderBy('p.id')
            ->get()->getResultArray();

        $sekolah = [];

        foreach ($baris as $b) {
            $atlet = (int) $b['jumlah_atlet'];
            $label = $b['status'] !== 'lunas' && $atlet === 0 && (int) $b['jumlah_ditolak'] > 0
                ? DataPendaftaran::LABEL_DITOLAK_SEMUA
                : (DataPendaftaran::STATUS[$b['status']] ?? (string) $b['status']) . ($b['status'] === 'lunas' ? '' : ' (belum lunas)');

            $kunci                      = is_string($b['npsn']) && $b['npsn'] !== '' ? 'n' . $b['npsn'] : 'p' . $b['id'];
            $sekolah[$kunci]['nama']    = (string) $b['nama_sekolah'];
            $sekolah[$kunci]['daftar'][] = $label . ', ' . $atlet . ' atlet, daftar ulang ' . ((int) $b['daftar_ulang'] > 0 ? 'sudah' : 'belum');
        }

        $hasil = [];

        foreach ($sekolah as $s) {
            $isi = count($s['daftar']) === 1
                ? 'Keadaan pendaftaran ' . $s['nama'] . ': ' . $s['daftar'][0] . '.'
                : $s['nama'] . ' punya ' . count($s['daftar']) . ' pendaftaran. ' . implode(' ', array_map(
                    static fn (string $d, int $i): string => 'Pendaftaran ke-' . ($i + 1) . ': ' . $d . '.',
                    $s['daftar'],
                    array_keys($s['daftar']),
                ));

            $hasil[] = [
                'judul' => 'Keadaan pendaftaran ' . $s['nama'],
                'teks'  => $isi . ' Rincian dan bukti pendaftaran ada di Cek Pendaftaran.',
                'jalur' => 'cek-pendaftaran',
                'data'  => true,
            ];
        }

        return $hasil;
    }

    /**
     * Nama ofisial atau pendamping (penanggung jawab) per sekolah, tanpa
     * nomor WA dan foto. Tidak ada halaman publiknya, jadi tanpa tautan.
     *
     * @return list<array{judul: string, teks: string, jalur: string, data: bool}>
     */
    private function ofisial(): array
    {
        $sekolah = [];

        foreach (db_connect()->table('penanggung_jawab pj')
            ->select(self::kolom('pj.nama', 'p.id', 'p.npsn', 'p.nama_sekolah'), false)
            ->join('pendaftaran p', 'p.id = pj.pendaftaran_id')
            ->orderBy('p.nama_sekolah')->orderBy('pj.id')
            ->get()->getResultArray() as $b) {
            $kunci                     = is_string($b['npsn']) && $b['npsn'] !== '' ? 'n' . $b['npsn'] : 'p' . $b['id'];
            $sekolah[$kunci]['nama']   = (string) $b['nama_sekolah'];
            $sekolah[$kunci]['orang'][trim((string) $b['nama'])] = true;
        }

        $hasil = [];

        foreach ($sekolah as $s) {
            $hasil[] = [
                'judul' => 'Ofisial ' . $s['nama'],
                'teks'  => 'Ofisial atau guru pendamping (penanggung jawab) ' . $s['nama'] . ': ' . implode(', ', array_keys($s['orang'])) . '.',
                'jalur' => self::TANPA_TAUTAN,
                'data'  => true,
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
