<?php

namespace App\Libraries\Panel;

use App\Libraries\SesiAdmin;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\I18n\Time;

/**
 * Riwayat tindakan admin per pendaftaran (F8-01, K124): siapa melakukan apa
 * dan kapan.
 *
 * Dipanggil di dalam transaksi tindakan yang dicatat, jadi bila tindakannya
 * dibatalkan, catatannya ikut batal. Galat tulis selalu dilempar sebagai
 * `DatabaseException` supaya transaksi pemanggil ikut dibatalkan.
 *
 * Pelaku dibaca dari sesi admin (`admin_id`, `admin_nama`) tanpa memulai
 * sesi; di luar permintaan admin (perintah spark) pelakunya "Sistem".
 *
 *     $riwayat = new RiwayatAdmin($db);
 *     $riwayat->catatUntuk($id, RiwayatAdmin::LUNAS, 'Ditandai Lunas. 2 atlet mendapat nomor atlet (BIB) baru.');
 *     $riwayat->catat(null, 'MAC2A0000126', RiwayatAdmin::HAPUS, 'Pendaftaran dihapus beserta 3 atlet.');
 *     $riwayat->untukPendaftaran($id);   // terbaru di atas
 *     $riwayat->cari('MAC2A0000126');    // termasuk pendaftaran yang sudah dihapus
 *
 * Semua riwayat tampil di menu Riwayat (`RiwayatController`, F12-07).
 *
 * Saat pendaftaran digabung (K109) barisnya pindah ke pendaftaran tujuan
 * (`pindahkan()`); `id_pendaftaran` tetap ID lamanya.
 */
final class RiwayatAdmin
{
    public const LUNAS        = 'lunas';
    public const MENUNGGU     = 'menunggu';
    public const UBAH         = 'ubah';
    public const TOLAK_ATLET  = 'tolak_atlet';
    public const HAPUS        = 'hapus';
    public const UNGGAH_BUKTI = 'unggah_bukti';
    public const HAPUS_BUKTI  = 'hapus_bukti';
    public const URUTKAN      = 'urutkan_nomor';
    public const GABUNG       = 'gabung';
    public const PERIKSA_BUKTI = 'periksa_bukti';
    public const GANTI_ATLET  = 'ganti_atlet';
    // Pengaturan > Cadangan (F11-11); tanpa pendaftaran, `id_pendaftaran` berisi `TANPA_ID`.
    public const UNDUH_CADANGAN = 'unduh_cadangan';
    public const IMPOR_CADANGAN = 'impor_cadangan';
    // Pengaturan salinan Cloudflare R2 diubah atau dimatikan (F11-21).
    public const ATUR_R2        = 'atur_r2';
    // Hasil lomba (F13-05, K224 butir 2): babak dihapus beserta hasilnya; tanpa pendaftaran.
    public const HAPUS_BABAK    = 'hapus_babak';
    // Daftar ulang (F12-01, K195): ofisial hadir dan BIB diambil, verifikasi atlet Ikut/Tidak ikut.
    public const DAFTAR_ULANG       = 'daftar_ulang';
    public const BATAL_DAFTAR_ULANG = 'batal_daftar_ulang';
    public const VERIFIKASI_ATLET   = 'verifikasi_atlet';
    // Foto lembar juri per heat dan isian wasit (F13-02, K223); tanpa pendaftaran (`TANPA_ID`).
    public const UNGGAH_FOTO_JURI = 'unggah_foto_juri';
    public const HAPUS_FOTO_JURI  = 'hapus_foto_juri';
    public const ISIAN_WASIT      = 'isian_wasit';
    // Pindai lembar wasit (F17-08): foto dibaca layanan Sobat, hasilnya belum tersimpan.
    public const PINDAI_LEMBAR    = 'pindai_lembar';
    // Jendela pengunjung (F13-14, K235): keputusan panitia dan pengumuman; tanpa pendaftaran.
    public const JENDELA_TAMPIL = 'jendela_tampil';
    public const JENDELA_UBAH   = 'jendela_ubah';
    // BIB cadangan per KU dipesan, dilepas, atau dipesan ulang (F14-17, K256); tanpa pendaftaran.
    public const BIB_CADANGAN   = 'bib_cadangan';
    // BIB khusus di luar sistem pendaftaran dibuat, diubah, atau dihapus (K268); tanpa pendaftaran.
    public const BIB_KHUSUS     = 'bib_khusus';
    // Pendaftaran susulan buatan admin (F14-18, K258).
    public const SUSULAN        = 'susulan';
    // Album foto Galeri (F15-01, K267): unggah dan hapus foto, bucket R2 galeri; tanpa pendaftaran.
    public const GALERI_UNGGAH  = 'galeri_unggah';
    public const GALERI_HAPUS   = 'galeri_hapus';
    public const GALERI_R2      = 'galeri_r2';
    // Jadwal FIKS ditimpa lewat `php spark jadwal:awal --timpa` (F15-08, K271).
    public const TIMPA_JADWAL   = 'timpa_jadwal';
    // Simpan tabel Jadwal pertandingan satu hari (F15-36, K304 butir 5).
    public const UBAH_JADWAL    = 'ubah_jadwal';
    // Label istilah di Pengaturan > Istilah diubah, paket dipakai, atau kembali ke bawaan (F15-12, K273).
    public const ISTILAH        = 'istilah';
    // Mode arsip dinyalakan atau dimatikan, atau ucapannya diubah, di Pengaturan > Data acara (F15-03).
    public const MODE_ARSIP     = 'mode_arsip';
    // Cara start banyak nomor diganti sekaligus di Pengaturan > Nomor lomba, satu baris per nomor (F16-11, K326).
    public const CARA_START     = 'cara_start';
    // Nomor komponen dipilih atau hasilnya digabung ke nomor gabungan, misalnya Trilomba (F17-01, K330).
    public const GABUNG_HASIL   = 'gabung_hasil';
    // Tambah peserta ke heat yang sudah dibagi (F17-02, K331).
    public const TAMBAH_HEAT    = 'tambah_heat';
    // Babak dikosongkan atau diisi ulang dari peringkat teratas babak sebelumnya (F17-15, K341).
    public const KOSONGKAN_BABAK = 'kosongkan_babak';
    public const TANPA_ID       = '-';

    /**
     * Nama tindakan untuk tampilan.
     *
     * @var array<string, string>
     */
    public const LABEL = [
        self::LUNAS        => 'Tandai Lunas',
        self::MENUNGGU     => 'Kembali ke Menunggu',
        self::UBAH         => 'Ubah',
        self::TOLAK_ATLET  => 'Tolak atlet',
        self::HAPUS        => 'Hapus pendaftaran',
        self::UNGGAH_BUKTI => 'Unggah bukti bayar',
        self::HAPUS_BUKTI  => 'Hapus bukti bayar',
        self::URUTKAN      => 'Urutkan nomor atlet',
        self::GABUNG       => 'Gabung',
        self::PERIKSA_BUKTI => 'Bukti bayar diperiksa',
        self::GANTI_ATLET  => 'Ganti atlet',
        self::UNDUH_CADANGAN => 'Unduh cadangan',
        self::IMPOR_CADANGAN => 'Impor cadangan',
        self::ATUR_R2        => 'Atur salinan R2',
        self::HAPUS_BABAK    => 'Hapus babak',
        self::DAFTAR_ULANG       => 'Daftar ulang: BIB diambil',
        self::BATAL_DAFTAR_ULANG => 'Batal daftar ulang',
        self::VERIFIKASI_ATLET   => 'Verifikasi atlet',
        self::UNGGAH_FOTO_JURI   => 'Unggah foto lembar juri',
        self::HAPUS_FOTO_JURI    => 'Hapus foto lembar juri',
        self::ISIAN_WASIT        => 'Isian wasit',
        self::PINDAI_LEMBAR      => 'Pindai lembar wasit',
        self::JENDELA_TAMPIL     => 'Jendela pengunjung aktif/nonaktif',
        self::JENDELA_UBAH       => 'Ubah jendela pengunjung',
        self::BIB_CADANGAN       => 'BIB cadangan',
        self::BIB_KHUSUS         => 'BIB khusus',
        self::SUSULAN            => 'Buat pendaftaran susulan',
        self::GALERI_UNGGAH      => 'Unggah foto galeri',
        self::GALERI_HAPUS       => 'Hapus foto galeri',
        self::GALERI_R2          => 'Atur penyimpanan foto galeri',
        self::TIMPA_JADWAL       => 'Timpa jadwal',
        self::UBAH_JADWAL        => 'Ubah jadwal',
        self::ISTILAH            => 'Ubah istilah',
        self::MODE_ARSIP         => 'Mode arsip',
        self::CARA_START         => 'Ganti cara start',
        self::GABUNG_HASIL       => 'Gabungkan hasil',
        self::TAMBAH_HEAT        => 'Tambah peserta heat',
        self::KOSONGKAN_BABAK    => 'Kosongkan atau isi ulang babak',
    ];

    /**
     * Ikon Lucide dan warna lencana per tindakan untuk menu Riwayat (F12-07);
     * tindakan lain memakai `history` abu.
     *
     * ikon-sprite: circle-check hourglass pencil user-x trash-2 upload file-x list-ordered
     * ikon-sprite: merge file-check arrow-left-right download database cloud history
     * ikon-sprite: image-plus image-minus notebook-pen toggle-right app-window scan-text ticket user-plus badge-plus calendar-clock languages archive eraser
     *
     * @var array<string, array{0: string, 1: string}> tindakan => [ikon, warna: hijau|kuning|biru|merah|ungu|abu]
     */
    public const IKON = [
        self::UNGGAH_FOTO_JURI => ['image-plus', 'biru'],
        self::HAPUS_FOTO_JURI  => ['image-minus', 'merah'],
        self::ISIAN_WASIT      => ['notebook-pen', 'hijau'],
        self::PINDAI_LEMBAR    => ['scan-text', 'biru'],
        self::JENDELA_TAMPIL   => ['toggle-right', 'ungu'],
        self::JENDELA_UBAH     => ['app-window', 'biru'],
        self::BIB_CADANGAN     => ['ticket', 'ungu'],
        self::BIB_KHUSUS       => ['badge-plus', 'biru'],
        self::SUSULAN          => ['user-plus', 'ungu'],
        self::GALERI_UNGGAH    => ['image-plus', 'biru'],
        self::GALERI_HAPUS     => ['image-minus', 'merah'],
        self::GALERI_R2        => ['cloud', 'abu'],
        self::TIMPA_JADWAL     => ['calendar-clock', 'kuning'],
        self::UBAH_JADWAL      => ['calendar-clock', 'biru'],
        self::ISTILAH          => ['languages', 'biru'],
        self::MODE_ARSIP       => ['archive', 'ungu'],
        self::CARA_START       => ['list-ordered', 'biru'],
        self::GABUNG_HASIL     => ['merge', 'hijau'],
        self::TAMBAH_HEAT      => ['user-plus', 'hijau'],
        self::KOSONGKAN_BABAK  => ['eraser', 'kuning'],
        self::LUNAS          => ['circle-check', 'hijau'],
        self::MENUNGGU       => ['hourglass', 'kuning'],
        self::UBAH           => ['pencil', 'biru'],
        self::TOLAK_ATLET    => ['user-x', 'merah'],
        self::HAPUS          => ['trash-2', 'merah'],
        self::UNGGAH_BUKTI   => ['upload', 'biru'],
        self::HAPUS_BUKTI    => ['file-x', 'merah'],
        self::URUTKAN        => ['list-ordered', 'ungu'],
        self::GABUNG         => ['merge', 'ungu'],
        self::PERIKSA_BUKTI  => ['file-check', 'hijau'],
        self::GANTI_ATLET    => ['arrow-left-right', 'ungu'],
        self::UNDUH_CADANGAN => ['download', 'abu'],
        self::IMPOR_CADANGAN => ['database', 'kuning'],
        self::ATUR_R2        => ['cloud', 'abu'],
        self::HAPUS_BABAK    => ['trash-2', 'merah'],
    ];

    /**
     * Nama pelaku bila tidak ada sesi admin (misalnya perintah spark).
     */
    public const SISTEM = 'Sistem';

    /**
     * Paling banyak baris hasil pencarian `admin/riwayat`.
     */
    public const BATAS_CARI = 200;

    private BaseConnection $db;

    /**
     * @var array{id: int|null, nama: string}
     */
    private array $pelaku;

    /**
     * @param array{id: int|null, nama: string}|null $pelaku Bawaan: admin di sesi (`pelakuSesi()`).
     */
    public function __construct(?BaseConnection $db = null, ?array $pelaku = null)
    {
        $this->db     = $db ?? db_connect();
        $this->pelaku = $pelaku ?? self::pelakuSesi();
    }

    /**
     * Admin yang sedang masuk, dibaca dari sesi tanpa memulai sesi baru.
     *
     * @return array{id: int|null, nama: string}
     */
    public static function pelakuSesi(): array
    {
        $id   = $_SESSION[SesiAdmin::KUNCI_ID] ?? null;
        $nama = trim((string) ($_SESSION[SesiAdmin::KUNCI_NAMA] ?? ''));

        if ($id === null && $nama === '') {
            return ['id' => null, 'nama' => self::SISTEM];
        }

        return [
            'id'   => is_numeric($id) && (int) $id > 0 ? (int) $id : null,
            'nama' => $nama === '' ? 'Admin' : $nama,
        ];
    }

    /**
     * Catat satu tindakan.
     *
     * @throws DatabaseException Bila gagal ditulis.
     */
    public function catat(?int $pendaftaranId, string $idPendaftaran, string $tindakan, string $ringkasan): void
    {
        $hasil = $this->db->table('riwayat_admin')->insert([
            'pendaftaran_id' => $pendaftaranId,
            'id_pendaftaran' => mb_substr($idPendaftaran, 0, 20),
            'admin_id'       => $this->pelaku['id'],
            'nama_admin'     => mb_substr($this->pelaku['nama'], 0, 100),
            'tindakan'       => mb_substr($tindakan, 0, 30),
            'ringkasan'      => trim($ringkasan),
            'dibuat_pada'    => self::sekarang(),
        ]);

        if ($hasil === false) {
            $galat = $this->db->error();

            throw new DatabaseException('Riwayat tindakan admin gagal dicatat: ' . (string) ($galat['message'] ?? 'tanpa keterangan') . '.', (int) ($galat['code'] ?? 0));
        }
    }

    /**
     * Catat tindakan berulang tanpa pendaftaran sebagai satu baris yang
     * jumlahnya bertambah (misalnya unggah foto galeri satu per satu, F15-01):
     * bila admin yang sama mencatat tindakan dan `$awalan` yang sama dalam
     * `$menit` menit terakhir, baris itu diperbarui menjadi
     * `<awalan><jumlah lama + $tambah><akhiran>`; selain itu baris baru.
     *
     * @throws DatabaseException Bila gagal ditulis.
     */
    public function catatGabung(string $tindakan, string $awalan, int $tambah, string $akhiran, int $menit = 15): void
    {
        $pembangun = $this->db->table('riwayat_admin')
            ->select('id, ringkasan')
            ->where('tindakan', mb_substr($tindakan, 0, 30))
            ->where('nama_admin', mb_substr($this->pelaku['nama'], 0, 100))
            ->where('dibuat_pada >=', date('Y-m-d H:i:s', strtotime(self::sekarang()) - $menit * 60))
            ->like('ringkasan', $awalan, 'after')
            ->orderBy('id', 'DESC')
            ->limit(1);

        if ($this->pelaku['id'] === null) {
            $pembangun->where('admin_id IS NULL', null, false);
        } else {
            $pembangun->where('admin_id', $this->pelaku['id']);
        }

        $baris = $pembangun->get()->getRowArray();

        if (is_array($baris) && preg_match('/^(\d+)/', mb_substr((string) $baris['ringkasan'], mb_strlen($awalan)), $cocok) === 1) {
            $this->db->table('riwayat_admin')->where('id', (int) $baris['id'])->update([
                'ringkasan' => $awalan . ((int) $cocok[1] + $tambah) . $akhiran,
            ]);

            return;
        }

        $this->catat(null, self::TANPA_ID, $tindakan, $awalan . $tambah . $akhiran);
    }

    /**
     * Catat tindakan untuk pendaftaran yang masih ada; ID pendaftarannya
     * dibaca dari basis data. Pendaftaran yang tidak ada dilewati.
     */
    public function catatUntuk(int $pendaftaranId, string $tindakan, string $ringkasan): void
    {
        $hasil = $this->db->query('SELECT id_pendaftaran FROM pendaftaran WHERE id = ?', [$pendaftaranId]);
        $baris = is_object($hasil) ? $hasil->getRowArray() : null;

        if (! is_array($baris)) {
            return;
        }

        $this->catat($pendaftaranId, (string) $baris['id_pendaftaran'], $tindakan, $ringkasan);
    }

    /**
     * Pindahkan riwayat satu pendaftaran ke pendaftaran lain (penggabungan, K109).
     *
     * @throws DatabaseException Bila gagal ditulis.
     */
    public function pindahkan(int $dari, int $ke): void
    {
        if ($this->db->table('riwayat_admin')->where('pendaftaran_id', $dari)->update(['pendaftaran_id' => $ke]) === false) {
            $galat = $this->db->error();

            throw new DatabaseException('Riwayat tindakan admin gagal dipindahkan: ' . (string) ($galat['message'] ?? 'tanpa keterangan') . '.', (int) ($galat['code'] ?? 0));
        }
    }

    /**
     * Riwayat satu pendaftaran, terbaru di atas.
     *
     * @return list<array{id: int, id_pendaftaran: string, nama_admin: string, tindakan: string, label: string, ringkasan: string, dibuat_pada: string|null}>
     */
    public function untukPendaftaran(int $pendaftaranId): array
    {
        return array_map(self::bentuk(...), $this->db->table('riwayat_admin')
            ->where('pendaftaran_id', $pendaftaranId)
            ->orderBy('dibuat_pada', 'DESC')->orderBy('id', 'DESC')
            ->get()->getResultArray());
    }

    /**
     * Riwayat terakhir satu pendaftaran, tanpa tindakan di `$kecuali`, atau
     * `null` (penjaga versi Ubah pendaftaran, F15-06).
     *
     * @param list<string> $kecuali
     *
     * @return array{id: int, pendaftaran_id: int|null, id_pendaftaran: string, nama_admin: string, tindakan: string, label: string, ringkasan: string, dibuat_pada: string|null}|null
     */
    public function terakhir(int $pendaftaranId, array $kecuali = []): ?array
    {
        $pembangun = $this->db->table('riwayat_admin')->where('pendaftaran_id', $pendaftaranId);

        if ($kecuali !== []) {
            $pembangun->whereNotIn('tindakan', $kecuali);
        }

        $baris = $pembangun->orderBy('dibuat_pada', 'DESC')->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();

        return is_array($baris) ? self::bentuk($baris) : null;
    }

    /**
     * Riwayat unduh dan impor cadangan (F11-11), terbaru di atas.
     *
     * @return list<array{id: int, pendaftaran_id: int|null, id_pendaftaran: string, nama_admin: string, tindakan: string, label: string, ringkasan: string, dibuat_pada: string|null}>
     */
    public function untukCadangan(int $batas = 10): array
    {
        return $this->untukTindakan([self::UNDUH_CADANGAN, self::IMPOR_CADANGAN, self::ATUR_R2], $batas);
    }

    /**
     * Riwayat jendela pengunjung (F13-14), terbaru di atas.
     *
     * @return list<array{id: int, pendaftaran_id: int|null, id_pendaftaran: string, nama_admin: string, tindakan: string, label: string, ringkasan: string, dibuat_pada: string|null}>
     */
    public function untukJendela(int $batas = 5): array
    {
        return $this->untukTindakan([self::JENDELA_TAMPIL, self::JENDELA_UBAH], $batas);
    }

    /**
     * @param list<string> $tindakan
     *
     * @return list<array{id: int, pendaftaran_id: int|null, id_pendaftaran: string, nama_admin: string, tindakan: string, label: string, ringkasan: string, dibuat_pada: string|null}>
     */
    private function untukTindakan(array $tindakan, int $batas): array
    {
        return array_map(self::bentuk(...), $this->db->table('riwayat_admin')
            ->whereIn('tindakan', $tindakan)
            ->orderBy('dibuat_pada', 'DESC')->orderBy('id', 'DESC')
            ->limit($batas)
            ->get()->getResultArray());
    }

    /**
     * Nama admin yang pernah tercatat, untuk saringan menu Riwayat (F12-07).
     *
     * @return list<string>
     */
    public function daftarAdmin(): array
    {
        return array_map('strval', array_column($this->db->table('riwayat_admin')
            ->select('nama_admin')->distinct()->orderBy('nama_admin')
            ->get()->getResultArray(), 'nama_admin'));
    }

    /**
     * Jenis tindakan untuk saringan menu Riwayat (F12-07): semua yang dikenal
     * ditambah kode lain yang pernah tercatat.
     *
     * @return array<string, string> kode => label
     */
    public function daftarTindakan(): array
    {
        $hasil = self::LABEL;

        foreach ($this->db->table('riwayat_admin')->select('tindakan')->distinct()->get()->getResultArray() as $b) {
            $hasil[(string) $b['tindakan']] ??= (string) $b['tindakan'];
        }

        asort($hasil);

        return $hasil;
    }

    /**
     * Cari riwayat menurut ID pendaftaran (sebagian boleh), termasuk
     * pendaftaran yang sudah dihapus atau digabung. Terbaru di atas, paling
     * banyak `BATAS_CARI` baris.
     *
     * @return list<array{id: int, pendaftaran_id: int|null, id_pendaftaran: string, nama_admin: string, tindakan: string, label: string, ringkasan: string, dibuat_pada: string|null}>
     */
    public function cari(string $kata): array
    {
        $kata = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', $kata));

        if ($kata === '') {
            return [];
        }

        return array_map(self::bentuk(...), $this->db->table('riwayat_admin')
            ->like('id_pendaftaran', $kata)
            ->orderBy('dibuat_pada', 'DESC')->orderBy('id', 'DESC')
            ->limit(self::BATAS_CARI)
            ->get()->getResultArray());
    }

    /**
     * Satu baris tabel menu Riwayat (F12-07) dari `riwayat_admin` bergabung
     * `pendaftaran` (`nama_sekolah`): waktu, lencana tindakan berikon, dan
     * ID pendaftaran bertautan sebagai HTML yang sudah di-escape; data
     * mentahnya (`waktu_mentah`, `label`, `id_teks`, `dihapus`) untuk unduhan.
     *
     * @param array<string, mixed> $b
     *
     * @return array<string, mixed>
     */
    public static function barisTabel(array $b): array
    {
        $tindakan    = (string) $b['tindakan'];
        $label       = RiwayatAdmin::LABEL[$tindakan] ?? $tindakan;
        [$ikon, $w]  = RiwayatAdmin::IKON[$tindakan] ?? ['history', 'abu'];
        $warna       = [
            'hijau'  => 'bg-green-100 text-green-800',
            'kuning' => 'bg-yellow-100 text-yellow-800',
            'biru'   => 'bg-primary-100 text-primary-800',
            'merah'  => 'bg-red-100 text-red-800',
            'ungu'   => 'bg-purple-100 text-purple-800',
            'abu'    => 'bg-gray-100 text-gray-700',
        ][$w];
        $idTeks      = (string) $b['id_pendaftaran'];
        $pendaftaran = $b['pendaftaran_id'] === null ? null : (int) $b['pendaftaran_id'];

        $idHtml = match (true) {
            $idTeks === RiwayatAdmin::TANPA_ID => '<span class="text-gray-400">–</span>',
            $pendaftaran !== null              => '<a class="font-semibold whitespace-nowrap text-primary-700 hover:underline" href="' . esc(site_url('admin/pendaftaran/' . $pendaftaran), 'attr') . '">' . esc($idTeks) . '</a>',
            default                            => '<span class="font-semibold whitespace-nowrap text-gray-900">' . esc($idTeks) . '</span> <span class="block text-xs text-gray-500">sudah dihapus</span>',
        };

        return [
            'id'              => (int) $b['id'],
            'waktu'           => '<span class="block min-w-28">' . esc(tanggal_id((string) $b['dibuat_pada'], true)) . '</span>',
            'waktu_mentah'    => (string) $b['dibuat_pada'],
            'tindakan'        => '<span class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-xs font-semibold whitespace-nowrap ' . $warna . '" data-tindakan="' . esc($tindakan, 'attr') . '">'
                . ikon($ikon, 'size-3.5') . esc($label) . '</span>',
            'label'           => $label,
            'id_pendaftaran'  => $idHtml,
            'id_teks'         => $idTeks,
            'pendaftaran_id'  => $pendaftaran,
            'dihapus'         => $pendaftaran === null && $idTeks !== RiwayatAdmin::TANPA_ID,
            'nama_sekolah'    => (string) ($b['nama_sekolah'] ?? ''),
            'nama_admin'      => (string) $b['nama_admin'],
            'ringkasan'       => (string) $b['ringkasan'],
        ];
    }

    /**
     * Ringkasan perubahan dari Ubah pendaftaran. Aturan murni.
     *
     * @param array<string, mixed> $lama    Data tersimpan (`Ubah\DataTersimpan::baca()`).
     * @param array<string, mixed> $rencana Rencana simpan (`Ubah\RencanaUbah::hitung()`).
     */
    public static function ringkasanUbah(array $lama, array $rencana): string
    {
        $bagian = [];

        $p       = $lama['pendaftaran'] ?? [];
        $sekolah = $rencana['sekolah'] ?? [];
        $ubahSek = [];

        foreach (['nama_sekolah' => 'nama sekolah', 'npsn' => 'NPSN', 'jenjang' => 'jenjang', 'kabupaten' => 'kabupaten'] as $kolom => $nama) {
            $dulu = trim((string) ($p[$kolom] ?? ''));
            $kini = trim((string) ($sekolah[$kolom] ?? ''));

            if ($dulu !== $kini) {
                $ubahSek[] = $nama . ' ' . ($dulu === '' ? '(kosong)' : $dulu) . ' → ' . ($kini === '' ? '(kosong)' : $kini);
            }
        }

        if ($ubahSek !== []) {
            $bagian[] = 'Data sekolah diubah: ' . implode('; ', $ubahSek) . '.';
        }

        // Ofisial (penanggung jawab).
        $pjLama  = $lama['penanggung_jawab'] ?? [];
        $pjBaru  = $rencana['penanggung_jawab'] ?? [];
        $ubahPj  = count($pjLama) !== count($pjBaru);

        foreach ($pjBaru as $orang) {
            $id = $orang['id'] ?? null;

            if ($id === null || ! isset($pjLama[$id]) || ($orang['foto_baru'] ?? null) !== null
                || (string) $pjLama[$id]['nama'] !== (string) $orang['nama'] || (string) $pjLama[$id]['nomor_wa'] !== (string) $orang['nomor_wa']) {
                $ubahPj = true;
            }
        }

        if ($ubahPj) {
            $bagian[] = 'Data ofisial diubah.';
        }

        // Atlet.
        $atletLama = $lama['atlet'] ?? [];
        $ditambah  = [];
        $diubah    = [];
        $dipakai   = [];

        foreach ($rencana['atlet'] ?? [] as $a) {
            $id   = $a['id'] ?? null;
            $nama = self::namaAtlet($a);

            if ($id === null || ! isset($atletLama[$id])) {
                $ditambah[] = $nama;

                continue;
            }

            $dipakai[] = (int) $id;
            $dulu      = $atletLama[$id];
            $apa       = [];

            foreach (['nama', 'nisn', 'tanggal_lahir', 'jenis_kelamin'] as $kolom) {
                if (mb_strtoupper(trim((string) ($dulu[$kolom] ?? ''))) !== mb_strtoupper(trim((string) ($a[$kolom] ?? '')))) {
                    $apa[] = 'data diri';

                    break;
                }
            }

            if ((int) ($dulu['kelompok_umur_id'] ?? 0) !== (int) ($a['kelompok_umur_id'] ?? 0)) {
                $apa[] = 'kelompok umur';
            }

            $nomorDulu = array_map('intval', array_keys($lama['nomor'][$id] ?? []));
            $nomorKini = array_map(static fn (array $n): int => (int) $n['nomor_lomba_id'], $a['nomor'] ?? []);
            sort($nomorDulu);
            sort($nomorKini);

            if ($nomorDulu !== $nomorKini) {
                $apa[] = 'nomor lomba';
            } else {
                foreach ($a['nomor'] ?? [] as $n) {
                    $sebelum = $lama['regu'][$id][(int) $n['nomor_lomba_id']] ?? null;

                    if ($sebelum !== null && ($n['regu'] ?? null) !== null
                        && ['regu' => $n['regu'] ?? null, 'peran' => $n['peran'] ?? null] !== ['regu' => $sebelum['regu'], 'peran' => $sebelum['peran']]) {
                        $apa[] = 'regu';

                        break;
                    }
                }
            }

            if ($apa !== []) {
                $diubah[] = $nama . ' (' . implode(', ', $apa) . ')';
            }
        }

        $dihapus = [];

        foreach ($atletLama as $id => $a) {
            if (! in_array((int) $id, $dipakai, true)) {
                $dihapus[] = self::namaAtlet($a);
            }
        }

        if ($ditambah !== []) {
            $bagian[] = 'Atlet ditambah: ' . implode(', ', $ditambah) . '.';
        }

        if ($dihapus !== []) {
            $bagian[] = 'Atlet dihapus: ' . implode(', ', $dihapus) . '.';
        }

        if ($diubah !== []) {
            $bagian[] = 'Atlet diubah: ' . implode(', ', $diubah) . '.';
        }

        if (($rencana['tim_dibebankan'] ?? []) !== []) {
            $bagian[] = 'Biaya ' . count($rencana['tim_dibebankan']) . ' regu tanpa pembayar dibebankan ke pendaftaran ini.';
        }

        if ($bagian === []) {
            $bagian[] = 'Disimpan tanpa perubahan data.';
        }

        $totalLama = (int) ($rencana['total_lama'] ?? 0);
        $total     = (int) ($rencana['total'] ?? 0);
        $bagian[]  = $totalLama === $total
            ? 'Total tetap ' . rupiah($total) . '.'
            : 'Total ' . rupiah($totalLama) . ' → ' . rupiah($total) . '.';

        if ($rencana['kembali_menunggu'] ?? false) {
            $bagian[] = 'Status kembali dari Lunas ke Menunggu karena total berubah.';
        }

        return implode(' ', $bagian);
    }

    /**
     * Gabung daftar nama atlet untuk ringkasan, contoh "Budi Karangan (0012345678)".
     *
     * @param array<string, mixed> $atlet
     */
    public static function namaAtlet(array $atlet): string
    {
        $nisn = trim((string) ($atlet['nisn'] ?? ''));

        return trim((string) ($atlet['nama'] ?? '')) . ($nisn === '' ? '' : ' (' . $nisn . ')');
    }

    /**
     * @param array<string, mixed> $baris
     *
     * @return array{id: int, pendaftaran_id: int|null, id_pendaftaran: string, nama_admin: string, tindakan: string, label: string, ringkasan: string, dibuat_pada: string|null}
     */
    private static function bentuk(array $baris): array
    {
        $tindakan = (string) $baris['tindakan'];

        return [
            'id'             => (int) $baris['id'],
            'pendaftaran_id' => $baris['pendaftaran_id'] === null ? null : (int) $baris['pendaftaran_id'],
            'id_pendaftaran' => (string) $baris['id_pendaftaran'],
            'nama_admin'     => (string) $baris['nama_admin'],
            'tindakan'       => $tindakan,
            'label'          => self::LABEL[$tindakan] ?? $tindakan,
            'ringkasan'      => (string) $baris['ringkasan'],
            'dibuat_pada'    => $baris['dibuat_pada'] === null ? null : (string) $baris['dibuat_pada'],
        ];
    }

    private static function sekarang(): string
    {
        return Time::now(config('App')->appTimezone)->format('Y-m-d H:i:s');
    }
}
