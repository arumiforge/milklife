<?php

namespace App\Libraries\Hasil;

use App\Libraries\HariLomba\AtletIkut;
use App\Libraries\Istilah;
use App\Libraries\Panel\RiwayatAdmin;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;
use Throwable;

/**
 * Seri, lintasan, dan alur babak (F9-08, K140 butir 8) di atas babak dan
 * hasil lomba (F8-04).
 *
 * - **Cara start per nomor** (F15-09, K272, `CaraStart`): Heat dan
 *   lintasan, Start bersama, atau Lapangan, diisi admin di Pengaturan >
 *   Nomor lomba. Nomor yang belum diatur tidak bisa dibagi
 *   (`CaraStart::PESAN_BELUM`). Mengganti cara start ditolak bila ada daftar
 *   dikunci atau hasil, selain itu pembagian lama dihapus
 *   (`pembagianNomor()`, `hapusPembagianNomor()`).
 * - **Aturan per nomor** (`aturanNomor()`, `simpanAturanNomor()`): lintasan
 *   per heat (Heat dan lintasan, bawaan 8) dan urutan lintasan unggulan
 *   (bawaan World Athletics untuk 8 lintasan). Start bersama dan Lapangan
 *   tanpa aturan lintasan.
 * - **Bagi otomatis** (`bagiOtomatis()`): babak pertama memakai peserta
 *   Lunas nomor itu (dan yang hadir bila daftar ulang dipakai), diacak penuh
 *   dengan paling banyak 3 atlet satu sekolah per seri (K196; peringatan
 *   lewat `pelanggaranSekolah()` bila tidak mungkin); babak lanjutan memakai
 *   pesertanya sendiri, diunggulkan menurut urutan babak sebelumnya. Benih
 *   acak disimpan di `babak.benih`. Start bersama: satu daftar urut BIB
 *   (atau beberapa kelompok pilihan admin, bawaan 1) tanpa batas sekolah;
 *   Lapangan: satu daftar urutan tampil diacak berbenih.
 * - **Susun babak berikut** (`calonSusun()`, `tujuanSusun()`, `susun()`,
 *   K196): panitia mencentang atlet yang lolos dari daftar babak ini (urut
 *   peringkat isian juri, yang kosong di akhir), memilih babak tujuan
 *   (babak berikut, langsung Final, atau babak baru) dan banyak seri; sistem
 *   membagi seri dan lintasan dari urutan centang. Tidak ada Q/q otomatis;
 *   kolom `babak.lolos_q` dan `lolos_q_kecil` dibiarkan, tidak dipakai.
 * - **Geser** (`geser()`): admin mengubah seri dan lintasan tiap peserta.
 * - **Tambah peserta** (`calonTambah()`, `tempatKosong()`, `tambahPeserta()`,
 *   F17-02, K331): satu atlet atau regu Lunas yang belum ada di babak
 *   (misalnya baru Lunas atau baru hadir setelah dibagi) langsung ke heat
 *   dan lintasan kosong, tanpa membagi ulang peserta lain.
 * - **Atlet tertinggal dan kode acak berpola** (`tertinggal()`,
 *   `jumlahTertinggal()`, `kodeBerikut()`, F17-03, K332): calon Lunas yang
 *   belum masuk babak pertama yang sudah dibagi; kode acak `<kode acara>-<n>`
 *   di `babak.kode_acak`, angka pengacaknya di `babak.benih`.
 * - **Kunci** (`kunci()`): daftar seri tidak bisa diubah lagi dan tampil di
 *   halaman publik `jadwal/<id babak>` (bila sakelar `HalamanDepan.tampil_seri` menyala).
 * - **Tanda lolos** (`lolosDari()`): peserta babak ini yang masuk babak
 *   sesudahnya (pilihan panitia) bertanda Q; hanya untuk Heat dan lintasan.
 * - **Aturan lolos** (`usulLolos()`, F17-57, K406): usulan centang Susun
 *   babak berikut dari aturan Q kedatangan + q waktu (`AturanLolos`).
 *
 * Babak berurutan seperti di halaman hasil: urutan, Final paling akhir.
 *
 *     $seri = new SeriLintasan();
 *     $seri->bagiOtomatis(12, ['hanya_hadir' => true]);   // ['jumlah' => 20, 'seri' => 3, 'mode' => 'acak', …]
 *     $seri->susun(12, ['tujuan' => '13', 'kunci' => ['a:7', 'a:3', …], 'jumlah_seri' => 2]);   // ['babak' => 13, 'jumlah' => 16, 'seri' => 2, …]
 *     $seri->geser(12, [55 => ['seri' => '2', 'lintasan' => '4']]);
 *     $seri->tambahPeserta(12, ['kunci' => 'a:91', 'seri' => '3', 'lintasan' => '8']);   // ['nama' => …, 'tempat' => 'heat 3 lintasan 8']
 *     $seri->kunci(12, true);
 *     $seri->bagan(10, false);                           // alur babak publik satu nomor
 */
final class SeriLintasan
{
    /**
     * Keadaan babak nomor gabungan Trilomba di Heat dan lintasan (F18-19, K397).
     */
    public const HASIL_KOMPONEN = 'Hasil dari komponen';

    /**
     * Mode pembagian => keterangan untuk admin.
     *
     * @var array<string, string>
     */
    public const MODE = [
        'acak'     => 'diacak penuh, paling banyak 3 atlet satu sekolah per heat',
        'unggulan' => 'diurutkan menurut peringkat babak sebelumnya',
        // Babak lanjutan menurut Pengaturan > Aturan bagi babak (F17-25, K350); teks dari `AturanBagi::teks()`.
        'aturan'   => 'menurut aturan bagi babak',
        'bersama'  => 'start bersama tanpa lintasan, urut BIB',
        'lapangan' => 'urutan tampil diacak',
    ];

    private BaseConnection $db;
    private HasilLomba $hasil;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db    = $db ?? db_connect();
        $this->hasil = new HasilLomba($this->db);
    }

    /**
     * Sakelar tampil daftar seri dan bagan di halaman publik (bawaan mati).
     */
    public static function tampil(): bool
    {
        return (bool) setting('HalamanDepan.tampil_seri');
    }

    // ---------- Aturan nomor ----------

    /**
     * Aturan seri satu nomor: cara start (F15-09, K272), `tempat` dan
     * `urutan` yang berlaku (bawaan bila kosong) serta isian tersimpan.
     *
     * - Heat dan lintasan: `tempat` = lintasan per heat (bawaan 8).
     * - Start bersama dan Lapangan: tanpa lintasan, `tempat` 0 (banyak
     *   kelompok start bersama dipilih saat membagi; lapangan satu daftar).
     * - Belum diatur (`cara_start` null): aturan lama menurut jenis hasil,
     *   hanya supaya pembagian lama tetap terbaca; nomor itu tidak bisa dibagi.
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     *
     * @return array{cara_start: string|null, lintasan: bool, tempat: int, urutan: string, tempat_isian: string, urutan_isian: string}
     */
    public function aturanNomor(array $nomor): array
    {
        $n        = $this->db->table('nomor_lomba')->select('tempat_per_seri, urutan_lintasan, cara_start')->where('id', $nomor['id'])->get()->getRowArray() ?? [];
        $cara     = CaraStart::dari($n['cara_start'] ?? null);
        $lintasan = CaraStart::pakaiLintasan($cara, (string) $nomor['jenis_hasil']);
        $simpan   = isset($n['tempat_per_seri']) ? (int) $n['tempat_per_seri'] : null;
        $tempat   = $simpan ?? PembagiSeri::tempatBawaan((string) $nomor['jenis_hasil']);

        if ($lintasan && $tempat < 1) {
            $tempat = PembagiSeri::LINTASAN_BAWAAN;
        } elseif (! $lintasan && $cara !== null) {
            $tempat = 0;
        }

        $urutan = is_string($n['urutan_lintasan'] ?? null) ? $n['urutan_lintasan'] : '';

        return [
            'cara_start'   => $cara,
            'lintasan'     => $lintasan,
            'tempat'       => $tempat,
            'urutan'       => $lintasan ? ($urutan !== '' && PembagiSeri::periksaUrutan($urutan, $tempat) === null ? $urutan : PembagiSeri::urutanBawaan($tempat)) : '',
            'tempat_isian' => $simpan === null ? '' : (string) $simpan,
            'urutan_isian' => $urutan,
        ];
    }

    /**
     * Simpan aturan seri satu nomor. Isian kosong = bawaan.
     *
     * @param array<string, mixed> $isian ['tempat_per_seri' => …, 'urutan_lintasan' => …]
     *
     * @return array<string, string> galat per kotak; kosong bila tersimpan
     */
    public function simpanAturanNomor(int $nomorId, array $isian): array
    {
        $nomor = $this->hasil->nomor($nomorId);

        if ($nomor === null) {
            return ['tempat_per_seri' => 'Nomor lomba tidak ditemukan. Muat ulang halaman.'];
        }

        $aturan   = $this->aturanNomor($nomor);
        $lintasan = $aturan['lintasan'];

        // Start bersama dan Lapangan tidak punya aturan lintasan (F15-09, K272).
        if (! $lintasan && $aturan['cara_start'] !== null) {
            return ['tempat_per_seri' => 'Aturan heat hanya untuk cara start Heat dan lintasan. Cara start nomor ini ' . CaraStart::LABEL[$aturan['cara_start']] . '; ganti di Pengaturan > Nomor lomba bila perlu.'];
        }

        $teks     = static fn (string $k): string => is_string($isian[$k] ?? null) ? trim($isian[$k]) : '';
        $tempat   = $teks('tempat_per_seri');
        $urutan   = $lintasan ? $teks('urutan_lintasan') : '';
        $galat    = [];
        $data     = ['tempat_per_seri' => null, 'urutan_lintasan' => null];

        if ($tempat !== '') {
            $batas = $lintasan ? [1, PembagiSeri::LINTASAN_MAKSIMAL] : [0, PembagiSeri::KELOMPOK_MAKSIMAL];

            if (preg_match('/^\d{1,3}$/D', $tempat) !== 1 || (int) $tempat < $batas[0] || (int) $tempat > $batas[1]) {
                $galat['tempat_per_seri'] = $lintasan
                    ? 'Lintasan per heat harus angka 1 sampai ' . PembagiSeri::LINTASAN_MAKSIMAL . ', misalnya 8. Kosongkan untuk memakai 8.'
                    : 'Peserta per kelompok harus angka 0 sampai ' . PembagiSeri::KELOMPOK_MAKSIMAL . '. Tulis 0 atau kosongkan supaya semua peserta masuk satu kelompok.';
            } else {
                $data['tempat_per_seri'] = (int) $tempat;
            }
        }

        if ($urutan !== '' && ! isset($galat['tempat_per_seri'])) {
            $efektif = $data['tempat_per_seri'] ?? PembagiSeri::LINTASAN_BAWAAN;
            $salah   = PembagiSeri::periksaUrutan($urutan, $efektif);

            if ($salah !== null) {
                $galat['urutan_lintasan'] = $salah;
            } else {
                $data['urutan_lintasan'] = PembagiSeri::rapikanUrutan($urutan);
            }
        }

        if ($galat !== []) {
            return $galat;
        }

        $this->db->table('nomor_lomba')->where('id', $nomorId)->update($data + ['diubah_pada' => date('Y-m-d H:i:s')]);

        return [];
    }

    // ---------- Babak ----------

    /**
     * Babak satu nomor berurutan (Final paling akhir) dengan keadaan seri.
     *
     * @return list<array{id: int, nama: string, final: bool, jumlah_seri: int|null, dikunci: bool, peserta: int, dibagi: int, ada_hasil: bool, tanggal: string|null, jam: string|null, nomor_acara: int|null}>
     */
    public function daftarBabak(int $nomorId): array
    {
        return $this->babakPerNomor($nomorId)[$nomorId] ?? [];
    }

    /**
     * Babak semua nomor sekaligus (halaman Seri dan lintasan, F13-07): nomor
     * id => `daftarBabak()`. Dua kueri, bukan dua kueri per nomor.
     *
     * @return array<int, list<array{id: int, nama: string, final: bool, jumlah_seri: int|null, dikunci: bool, peserta: int, dibagi: int, ada_hasil: bool, tanggal: string|null, jam: string|null, nomor_acara: int|null}>>
     */
    public function semuaBabak(): array
    {
        return $this->babakPerNomor(null);
    }

    /**
     * @return array<int, list<array{id: int, nama: string, final: bool, jumlah_seri: int|null, dikunci: bool, peserta: int, dibagi: int, ada_hasil: bool, tanggal: string|null, jam: string|null, nomor_acara: int|null}>>
     */
    private function babakPerNomor(?int $nomorId): array
    {
        $hitung = [];
        $kueri  = $this->db->table('hasil h')
            ->select('h.babak_id, COUNT(*) AS peserta, SUM(h.seri IS NOT NULL) AS dibagi, SUM(h.prestasi IS NOT NULL OR h.keterangan IS NOT NULL) AS berhasil', false)
            ->join('babak b', 'b.id = h.babak_id')
            ->groupBy('h.babak_id');

        if ($nomorId !== null) {
            $kueri->where('b.nomor_lomba_id', $nomorId);
        }

        foreach ($kueri->get()->getResultArray() as $h) {
            $hitung[(int) $h['babak_id']] = $h;
        }

        $babak = $this->db->table('babak');

        if ($nomorId !== null) {
            $babak->where('nomor_lomba_id', $nomorId);
        }

        $daftar = [];

        foreach ($babak->orderBy('nomor_lomba_id')->orderBy('final')->orderBy('urutan')->orderBy('id')->get()->getResultArray() as $b) {
            $id = (int) $b['id'];

            $daftar[(int) $b['nomor_lomba_id']][] = [
                'id'          => $id,
                'nama'        => (string) $b['nama'],
                'final'       => (int) $b['final'] === 1,
                'jumlah_seri' => $b['jumlah_seri'] === null ? null : (int) $b['jumlah_seri'],
                'dikunci'     => $b['seri_dikunci_pada'] !== null,
                'peserta'     => (int) ($hitung[$id]['peserta'] ?? 0),
                'dibagi'      => (int) ($hitung[$id]['dibagi'] ?? 0),
                'ada_hasil'   => (int) ($hitung[$id]['berhasil'] ?? 0) > 0,
                'tanggal'     => $b['tanggal'] === null ? null : (string) $b['tanggal'],
                'jam'         => $b['jam_mulai'] === null ? null : substr((string) $b['jam_mulai'], 0, 5),
                'nomor_acara' => $b['nomor_acara'] === null ? null : (int) $b['nomor_acara'],
            ];
        }

        return $daftar;
    }

    /**
     * Keadaan seri satu babak untuk daftar Seri dan lintasan (F13-07):
     * lencana, kelompok saringan Status, dan langkah berikutnya.
     *
     *     SeriLintasan::keadaan(['peserta' => 8, 'dibagi' => 8, 'dikunci' => false] + …, true);
     *     // ['label' => 'Dibagi, belum dikunci', 'warna' => 'kuning', 'ikon' => 'lock-open',
     *     //  'saring' => 'Belum dikunci', 'langkah' => 'Periksa dan kunci']
     *
     * Babak pertama tanpa peserta masih "Belum dibagi": Bagi otomatis
     * mengambil peserta Lunas. Babak lanjutan tanpa peserta menunggu Susun
     * babak berikut dari babak sebelumnya.
     *
     * Babak yang belum dibagi dari nomor tanpa cara start (F15-09, K272)
     * berlabel "Cara start belum diatur" dengan langkah Atur cara start.
     *
     * Babak nomor gabungan Trilomba (`$gabungan`, F18-19, K397) tidak dibagi:
     * hasilnya disalin dari nomor komponen lewat Gabungkan hasil (K330), jadi
     * berlabel "Hasil dari komponen" dengan langkah Isi hasil dan tidak masuk
     * hitungan Belum dibagi.
     *
     * @param array{peserta: int, dibagi: int, dikunci: bool} $b `daftarBabak()`
     *
     * @return array{label: string, warna: string, ikon: string, saring: string, langkah: string}
     */
    public static function keadaan(array $b, bool $pertama, bool $caraDiatur = true, bool $gabungan = false): array
    {
        if ($gabungan) {
            return ['label' => self::HASIL_KOMPONEN, 'warna' => 'abu', 'ikon' => 'git-merge', 'saring' => self::HASIL_KOMPONEN, 'langkah' => 'Isi hasil'];
        }

        if ($b['dikunci']) {
            return ['label' => 'Dikunci', 'warna' => 'hijau', 'ikon' => 'lock', 'saring' => 'Dikunci', 'langkah' => 'Lihat'];
        }

        if (! $caraDiatur && $b['dibagi'] === 0) {
            return ['label' => 'Cara start belum diatur', 'warna' => 'merah', 'ikon' => 'circle-alert', 'saring' => 'Belum dibagi', 'langkah' => 'Atur cara start'];
        }

        if ($b['peserta'] === 0 && ! $pertama) {
            return ['label' => 'Menunggu babak sebelumnya', 'warna' => 'abu', 'ikon' => 'circle-dashed', 'saring' => 'Menunggu babak sebelumnya', 'langkah' => 'Lihat'];
        }

        if ($b['dibagi'] === 0) {
            return ['label' => 'Belum dibagi', 'warna' => 'kuning', 'ikon' => 'circle-dashed', 'saring' => 'Belum dibagi', 'langkah' => 'Bagi heat'];
        }

        return [
            'label'   => $b['dibagi'] < $b['peserta'] ? 'Sebagian dibagi' : 'Dibagi, belum dikunci',
            'warna'   => 'kuning',
            'ikon'    => 'lock-open',
            'saring'  => 'Belum dikunci',
            'langkah' => 'Periksa dan kunci',
        ];
    }

    /**
     * Satu babak beserta nomor, aturan seri, babak sebelum dan berikutnya.
     *
     * @return array<string, mixed>|null
     */
    public function babak(int $babakId): ?array
    {
        $dasar = $this->hasil->babak($babakId);

        if ($dasar === null) {
            return null;
        }

        $b       = $this->db->table('babak')->where('id', $babakId)->get()->getRowArray();
        $urut    = $this->daftarBabak($dasar['nomor']['id']);
        $posisi  = array_search($babakId, array_column($urut, 'id'), true);
        $sebelum = $posisi !== false && $posisi > 0 ? $urut[$posisi - 1] : null;
        $berikut = $posisi !== false && isset($urut[$posisi + 1]) ? $urut[$posisi + 1] : null;
        $ini     = $posisi === false ? null : $urut[$posisi];
        $aturan  = $this->aturanNomor($dasar['nomor']);
        $seri    = $b['jumlah_seri'] === null ? 0 : (int) $b['jumlah_seri'];

        return $dasar + [
            'jumlah_seri'   => $b['jumlah_seri'] === null ? null : (int) $b['jumlah_seri'],
            'benih'         => $b['benih'] === null ? null : (int) $b['benih'],
            // Kode acak berpola (F17-03, K332); pembagian lama memakai angka benihnya.
            'kode_acak'     => ($b['kode_acak'] ?? null) !== null ? (string) $b['kode_acak'] : ($b['benih'] === null ? null : (string) $b['benih']),
            'dikunci'       => $b['seri_dikunci_pada'] !== null,
            'dikunci_pada'  => $b['seri_dikunci_pada'],
            // ACC panitia hasil babak untuk videotron sebelum terbit (F17-42, K368).
            'acc'           => ($b['acc_panitia_pada'] ?? null) !== null,
            'tanggal'       => $b['tanggal'] === null ? null : (string) $b['tanggal'],
            'jam'           => $b['jam_mulai'] === null ? null : substr((string) $b['jam_mulai'], 0, 5),
            'lokasi'        => (string) ($b['lokasi'] ?? ''),
            'peserta'       => $ini['peserta'] ?? 0,
            'dibagi'        => $ini['dibagi'] ?? 0,
            'ada_hasil'     => $ini['ada_hasil'] ?? false,
            'sebelum'       => $sebelum,
            'berikut'       => $berikut,
            'aturan'        => $aturan,
            // Kolom daftar start menurut cara start (F15-09, K272).
            'kolom'         => CaraStart::kolom($aturan['cara_start'], $seri, (string) $dasar['nomor']['jenis_hasil']),
            // Final beberapa heat atau start bersama beberapa kelompok: peringkat gabungan (K272).
            'peringkat_gabungan' => CaraStart::peringkatGabungan($aturan['cara_start'], (bool) $dasar['final'], $seri),
        ];
    }

    /**
     * Peserta babak urut seri lalu lintasan; yang belum dibagi di akhir.
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return list<array<string, mixed>> `HasilLomba::hasilBabak()`
     */
    public function peserta(array $babak): array
    {
        $baris = $this->hasil->hasilBabak((int) $babak['id'], $babak['nomor']);

        usort($baris, static fn (array $a, array $b): int => [$a['seri'] ?? PHP_INT_MAX, $a['lintasan'] ?? PHP_INT_MAX, (string) $a['nomor_dada'], $a['nama']]
            <=> [$b['seri'] ?? PHP_INT_MAX, $b['lintasan'] ?? PHP_INT_MAX, (string) $b['nomor_dada'], $b['nama']]);

        return $baris;
    }

    /**
     * Peserta dikelompokkan per seri (urut lintasan); kunci 0 = belum dibagi.
     *
     * @param list<array<string, mixed>> $peserta `peserta()`
     *
     * @return array<int, list<array<string, mixed>>>
     */
    public static function perSeri(array $peserta): array
    {
        $seri = [];

        foreach ($peserta as $p) {
            $seri[$p['seri'] ?? 0][] = $p;
        }

        ksort($seri);

        if (isset($seri[0])) {
            $belum = $seri[0];
            unset($seri[0]);
            $seri[0] = $belum;
        }

        return $seri;
    }

    /**
     * Tanda lolos dari babak ini (K196): peserta yang masuk babak sesudahnya
     * yang sudah berpeserta (biasanya babak berikut, atau Final bila panitia
     * langsung ke Final) bertanda Q. Babak beberapa heat berperingkat
     * gabungan (K336): yang lolos diambil dari prestasi gabungan semua heat,
     * jadi bertanda q, tanpa Q (K371); bila nomor punya aturan lolos dengan
     * kedatangan teratas tiap heat (K406), yang lolos dengan kedatangan 1
     * sampai n di heatnya bertanda Q. Yang lolos dipilih panitia, bukan
     * dihitung sistem.
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return array<string, 'Q'|'q'> kunci => tanda, urut peringkat isian babak ini
     */
    public function lolosDari(array $babak): array
    {
        // Tanda lolos hanya untuk Heat dan lintasan (K272 butir 5).
        $cara = $babak['aturan']['cara_start'] ?? null;

        if ($cara !== null && $cara !== CaraStart::LINTASAN) {
            return [];
        }

        $tujuan = $this->babakLolos($babak);

        if ($tujuan === null) {
            return [];
        }

        $masuk = array_flip(array_column($this->hasil->hasilBabak($tujuan['id'], $babak['nomor']), 'kunci'));
        $kode  = ($babak['peringkat_gabungan'] ?? false) ? 'q' : 'Q';
        $baris = $this->hasil->hasilBabak((int) $babak['id'], $babak['nomor']);
        $tanda = [];
        // Aturan lolos Q kedatangan tiap heat + q waktu (K406).
        $aturan = $kode === 'q' ? $this->aturanLolos($babak, $tujuan['final'] ? 'Final' : HasilLomba::jenisBabak($tujuan['nama']), $baris) : null;
        $juara  = (int) ($aturan['juara'] ?? 0);
        $plHeat = $juara > 0 ? PeringkatGabungan::plHeat($baris) : [];

        foreach ($baris as $h) {
            if (isset($masuk[$h['kunci']])) {
                $pl                 = $plHeat[(int) $h['id']] ?? null;
                $tanda[$h['kunci']] = $pl !== null && $pl <= $juara ? 'Q' : $kode;
            }
        }

        return $tanda;
    }

    /**
     * Aturan lolos (K406) dari babak ini ke babak berjenis `$jenisTujuan`,
     * atau `null` bila nomor dan banyak heat babak ini tidak punya aturan.
     *
     * @param array<string, mixed>            $babak `babak()`
     * @param list<array<string, mixed>>|null $baris `HasilLomba::hasilBabak()` babak ini; null = dibaca
     *
     * @return array<string, mixed>|null
     */
    public function aturanLolos(array $babak, string $jenisTujuan, ?array $baris = null): ?array
    {
        $baris ??= $this->hasil->hasilBabak((int) $babak['id'], $babak['nomor']);

        return AturanLolos::pilih(['cara_start' => $babak['aturan']['cara_start'] ?? null] + $babak['nomor'], $jenisTujuan, CaraStart::jumlahSeri($baris));
    }

    /**
     * Usulan centang Susun babak berikut menurut aturan lolos (K406), per
     * jenis babak tujuan yang punya aturan (Semi final, Final).
     *
     * @param array<string, mixed>       $babak `babak()`
     * @param list<array<string, mixed>> $calon `calonSusun()`
     *
     * @return array<string, array{aturan: array<string, mixed>, Q: list<string>, q: list<string>, sama: list<string>, belum: int}> jenis tujuan => usulan
     */
    public function usulLolos(array $babak, array $calon): array
    {
        $usul = [];

        foreach (['Semi final', 'Final'] as $jenis) {
            $aturan = $this->aturanLolos($babak, $jenis, $calon);

            if ($aturan !== null && $calon !== [] && array_key_exists('pg', $calon[0])) {
                $usul[$jenis] = ['aturan' => $aturan] + AturanLolos::tentukan($calon, $aturan);
            }
        }

        return $usul;
    }

    /**
     * Babak sesudah `$babak` yang pertama punya peserta, atau `null`.
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return array{id: int, nama: string, final: bool}|null
     */
    public function babakLolos(array $babak): ?array
    {
        $lewat = false;

        foreach ($this->daftarBabak($babak['nomor']['id']) as $b) {
            if ($lewat && $b['peserta'] > 0) {
                return ['id' => $b['id'], 'nama' => $b['nama'], 'final' => $b['final']];
            }

            $lewat = $lewat || $b['id'] === (int) $babak['id'];
        }

        return null;
    }

    /**
     * Semua peserta babak sudah punya prestasi atau keterangan?
     */
    public function lengkap(int $babakId): bool
    {
        $jumlah = $this->db->table('hasil')->where('babak_id', $babakId)->countAllResults();
        $kosong = $this->db->table('hasil')->where('babak_id', $babakId)->where('prestasi IS NULL', null, false)->where('keterangan IS NULL', null, false)->countAllResults();

        return $jumlah > 0 && $kosong === 0;
    }

    // ---------- Susun babak berikut (K196) ----------

    /**
     * Peserta babak ini untuk dicentang panitia: urut peringkat isian juri,
     * yang tanpa peringkat di akhir; peringkat sama urut seri lalu urutan
     * tiba dan lintasan. Sistem tidak membandingkan prestasi (K197).
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return list<array<string, mixed>> `HasilLomba::hasilBabak()`
     */
    public function calonSusun(array $babak): array
    {
        $baris = $this->hasil->hasilBabak((int) $babak['id'], $babak['nomor']);

        // Lebih dari satu heat atau kelompok: urut prestasi terbaik semua heat (F17-07, K336).
        if (PeringkatGabungan::berlaku($babak['nomor']['cara_start'] ?? null, CaraStart::jumlahSeri($baris))) {
            return PeringkatGabungan::urut($baris, (string) $babak['nomor']['jenis_hasil']);
        }

        usort($baris, static fn (array $a, array $b): int => [$a['peringkat'] ?? PHP_INT_MAX, $a['seri'] ?? PHP_INT_MAX, $a['urutan_tiba'] ?? PHP_INT_MAX, $a['lintasan'] ?? PHP_INT_MAX, (string) $a['nomor_dada'], $a['nama']]
            <=> [$b['peringkat'] ?? PHP_INT_MAX, $b['seri'] ?? PHP_INT_MAX, $b['urutan_tiba'] ?? PHP_INT_MAX, $b['lintasan'] ?? PHP_INT_MAX, (string) $b['nomor_dada'], $b['nama']]);

        return $baris;
    }

    /**
     * Hasil babak sebelumnya untuk peserta babak lanjutan, hanya untuk
     * halaman heat admin (F17-26, K352; tidak masuk dokumen): peringkat
     * (gabungan semua heat bila babak itu beberapa heat), prestasi, kode,
     * dan heat asal. Kosong untuk babak pertama.
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return array<string, array{peringkat: int|null, prestasi: string, keterangan: string|null, seri: int|null}> kunci peserta => hasil
     */
    public function hasilSebelum(array $babak): array
    {
        $sebelum = ($babak['sebelum'] ?? null) === null ? null : $this->babak((int) $babak['sebelum']['id']);

        if ($sebelum === null) {
            return [];
        }

        $hasil = [];

        foreach ($this->calonSusun($sebelum) as $b) {
            $hasil[(string) $b['kunci']] = [
                'peringkat'  => isset($b['pg']) ? (int) $b['pg'] : ($b['peringkat'] === null ? null : (int) $b['peringkat']),
                'prestasi'   => (string) $b['prestasi_teks'],
                'keterangan' => $b['keterangan'],
                'seri'       => $b['seri'] === null ? null : (int) $b['seri'],
            ];
        }

        return $hasil;
    }

    /**
     * Babak sesudah `$babak` yang masih bisa diisi: belum dikunci dan belum
     * berprestasi. `berikut` menandai babak tepat sesudahnya; Final ditandai
     * supaya panitia bisa langsung ke Final.
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return list<array{id: int, nama: string, final: bool, peserta: int, berikut: bool}>
     */
    public function tujuanSusun(array $babak): array
    {
        $tujuan = [];
        $urut   = $this->daftarBabak($babak['nomor']['id']);
        $posisi = array_search((int) $babak['id'], array_column($urut, 'id'), true);

        if ($posisi === false) {
            return [];
        }

        foreach (array_slice($urut, $posisi + 1) as $i => $b) {
            if (! $b['dikunci'] && ! $b['ada_hasil']) {
                $tujuan[] = ['id' => $b['id'], 'nama' => $b['nama'], 'final' => $b['final'], 'peserta' => $b['peserta'], 'berikut' => $i === 0];
            }
        }

        return $tujuan;
    }

    /**
     * Jenis babak baru yang boleh dibuat dari `$babak` lewat Susun babak
     * berikut (K208): sesudah Penyisihan = Semi final atau Final, sesudah
     * Semi final = Final, sesudah Final tidak ada. Nama lama yang tidak
     * dikenali dianggap Penyisihan. Jenis yang sudah ada di nomor itu (dan
     * Final bila nomor sudah punya Final) tidak ditawarkan lagi.
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return list<string> dari `HasilLomba::JENIS_BABAK`
     */
    public function babakBaruSusun(array $babak): array
    {
        $jenis  = $babak['final'] ? 'Final' : (HasilLomba::jenisBabak((string) $babak['nama']) ?? HasilLomba::JENIS_BABAK[0]);
        $calon  = array_slice(HasilLomba::JENIS_BABAK, (int) array_search($jenis, HasilLomba::JENIS_BABAK, true) + 1);
        $ada    = [];

        foreach ($this->daftarBabak($babak['nomor']['id']) as $b) {
            $ada[] = $b['final'] ? 'Final' : HasilLomba::jenisBabak($b['nama']);
        }

        return array_values(array_diff($calon, array_filter($ada)));
    }

    /**
     * Susun babak berikut dari babak `$asalId` (K196): atlet yang dicentang
     * menjadi peserta babak tujuan (yang lain dikeluarkan), lalu dibagi ke
     * seri dan lintasan dengan pola unggulan dari urutan centang (urutan
     * `calonSusun()`). Admin masih bisa menggeser sebelum dikunci.
     *
     * `$opsi`: `tujuan` (id babak sesudahnya, atau `baru`), `nama_baru`
     * (jenis babak baru dari `babakBaruSusun()`, K208), `kunci` (kunci
     * peserta yang dicentang),
     * `jumlah_seri` (`null` = paling sedikit yang muat), `kode` (kode acak
     * berpola, kosong = kode berikutnya, F17-03) atau `benih` (angka lama).
     *
     * @param array<string, mixed> $opsi
     *
     * @return array{babak: int, jumlah: int, seri: int, benih: int, kode: string|null, mode: string, aturan: array<string, mixed>|null}|array{galat: array<string, string>}
     */
    public function susun(int $asalId, array $opsi): array
    {
        $asal = $this->babak($asalId);

        if ($asal === null) {
            return ['galat' => ['tujuan' => 'Babak tidak ditemukan. Muat ulang halaman.']];
        }

        $calon = $this->calonSusun($asal);
        $pilih = array_flip(array_filter(is_array($opsi['kunci'] ?? null) ? $opsi['kunci'] : [], 'is_string'));
        $kunci = array_values(array_filter(array_column($calon, 'kunci'), static fn (string $k): bool => isset($pilih[$k])));
        $galat = [];

        if ($kunci === []) {
            $galat['kunci'] = 'Centang dulu atlet yang lolos.';
        }

        $tujuanId = null;
        $tujuan   = (string) ($opsi['tujuan'] ?? '');
        $boleh    = array_column($this->tujuanSusun($asal), null, 'id');

        if ($tujuan === 'baru') {
            $jenisBaru = $this->babakBaruSusun($asal);

            if (! in_array((string) ($opsi['nama_baru'] ?? ''), $jenisBaru, true)) {
                $galat['nama_baru'] = $jenisBaru === []
                    ? 'Babak baru tidak bisa dibuat dari babak ini. Pilih babak tujuan yang ada.'
                    : 'Pilih jenis babak baru: ' . implode(' atau ', $jenisBaru) . '.';
            }
        } elseif (ctype_digit($tujuan) && isset($boleh[(int) $tujuan])) {
            $tujuanId = (int) $tujuan;
        } else {
            $galat['tujuan'] = 'Pilih babak tujuan. Babak yang sudah dikunci atau sudah berisi hasil tidak bisa dipilih.';
        }

        $jumlahSeri = isset($opsi['jumlah_seri']) ? (int) $opsi['jumlah_seri'] : null;
        $aturan     = $asal['aturan'];

        if ($aturan['cara_start'] === null) {
            return ['galat' => ['tujuan' => CaraStart::PESAN_BELUM]];
        }

        if ($aturan['cara_start'] === CaraStart::LAPANGAN) {
            $jumlahSeri = null;
        }

        if ($kunci !== [] && $jumlahSeri !== null) {
            $paling = PembagiSeri::jumlahSeri(count($kunci), $aturan['tempat']);
            $atas   = min(count($kunci), PembagiSeri::SERI_MAKSIMAL);

            if ($jumlahSeri < $paling || $jumlahSeri > $atas) {
                $galat['jumlah_seri'] = 'Banyak heat untuk ' . count($kunci) . ' atlet harus ' . ($paling >= $atas ? $paling : $paling . ' sampai ' . $atas) . '. Kosongkan supaya dipilih otomatis.';
            }
        }

        if ($galat !== []) {
            return ['galat' => $galat];
        }

        if ($tujuanId === null) {
            $baru = $this->hasil->tambahBabak($asal['nomor']['id'], (string) $opsi['nama_baru'], $opsi['nama_baru'] === 'Final', 'kosong');

            if (isset($baru['galat'])) {
                return ['galat' => ['nama_baru' => (string) reset($baru['galat'])]];
            }

            $tujuanId = (int) $baru['id'];
        }

        [$kode, $benih] = $this->kodeAcak($this->babak($tujuanId) ?? ['id' => $tujuanId, 'nomor_acara' => null, 'kode_acak' => null], $opsi);
        $nomor          = $asal['nomor'];

        return $this->transaksi(function () use ($tujuanId, $nomor, $kunci, $aturan, $benih, $kode, $jumlahSeri): array {
            $this->hasil->aturPeserta($tujuanId, $kunci);
            $pakai = null;

            if ($aturan['cara_start'] === CaraStart::LINTASAN) {
                $tujuan          = $this->babak($tujuanId) ?? ['nama' => '', 'final' => false];
                [$bagi, $pakai] = self::bagiLanjutan($nomor, $tujuan, $kunci, $aturan, $benih, $jumlahSeri);
            } else {
                $bagi = $this->bagiTanpaLintasan($tujuanId, $nomor, $aturan['cara_start'], $benih, $jumlahSeri);
            }

            $bersama = $aturan['cara_start'] === CaraStart::BERSAMA;
            $seri    = $this->tulisBagi($tujuanId, $nomor, $bagi, $bersama ? null : $benih, $bersama ? null : $kode);

            return ['babak' => $tujuanId, 'jumlah' => count($bagi), 'seri' => $seri, 'benih' => $benih, 'kode' => $bersama ? null : $kode, 'mode' => $aturan['cara_start'] === CaraStart::LINTASAN ? ($pakai === null ? 'unggulan' : 'aturan') : (string) $aturan['cara_start'], 'aturan' => $pakai];
        });
    }

    /**
     * Seri babak pertama yang memuat lebih dari 3 atlet satu sekolah (K196),
     * dengan nama sekolahnya, untuk peringatan admin. Kosong untuk babak
     * lanjutan dan nomor satu kelompok tanpa batas.
     *
     * @param array<string, mixed>       $babak   `babak()`
     * @param list<array<string, mixed>> $peserta `peserta()`
     *
     * @return list<array{sekolah: string, seri: int, jumlah: int}>
     */
    public static function pelanggaranSekolah(array $babak, array $peserta): array
    {
        // Batas sekolah hanya untuk Heat dan lintasan (K272 butir 5).
        if ($babak['sebelum'] !== null || $babak['aturan']['tempat'] <= 0 || ! in_array($babak['aturan']['cara_start'] ?? null, [null, CaraStart::LINTASAN], true)) {
            return [];
        }

        $nama = [];
        $isi  = [];

        foreach ($peserta as $p) {
            $kunci        = self::kunciSekolah($p);
            $nama[$kunci] = (string) $p['sekolah'];
            $isi[]        = ['sekolah' => $kunci, 'seri' => $p['seri']];
        }

        return array_map(static fn (array $l): array => ['sekolah' => $nama[$l['sekolah']] ?? $l['sekolah'], 'seri' => $l['seri'], 'jumlah' => $l['jumlah']], PembagiSeri::pelanggaran($isi));
    }

    /**
     * Teks peringatan pelanggaran batas sekolah, misalnya "SD X 4 atlet di
     * seri 1". Kosong bila tidak ada.
     *
     * @param list<array{sekolah: string, seri: int, jumlah: int}> $pelanggaran
     */
    public static function teksPelanggaran(array $pelanggaran): string
    {
        return implode('; ', array_map(static fn (array $l): string => $l['sekolah'] . ' ' . $l['jumlah'] . ' atlet di heat ' . $l['seri'], $pelanggaran));
    }

    /**
     * Kunci sekolah satu baris hasil: NPSN, atau pendaftaran bila tanpa NPSN.
     *
     * @param array<string, mixed> $h `HasilLomba::hasilBabak()`
     */
    private static function kunciSekolah(array $h): string
    {
        return $h['npsn'] !== null ? 'n' . $h['npsn'] : 'p' . $h['pendaftaran_id'];
    }

    // ---------- Bagi, geser, kunci ----------

    /**
     * Ada atlet yang sudah ditandai hadir (daftar ulang dipakai)?
     */
    public function daftarUlangDipakai(): bool
    {
        return $this->db->table('atlet a')
            ->join('pendaftaran p', 'p.id = a.pendaftaran_id')
            ->where('p.status', 'lunas')
            ->where('a.hadir_pada IS NOT NULL', null, false)
            ->countAllResults() > 0;
    }

    /**
     * Bagi otomatis peserta babak ke seri dan lintasan.
     *
     * - Babak pertama: semua atlet atau regu Lunas nomor itu (`hanya_hadir`:
     *   yang sudah hadir saja; regu hadir bila ada anggotanya yang hadir),
     *   acak penuh dengan batas sekolah (K196). `peringatan` menyebut seri
     *   yang tetap melewati batas.
     * - Babak lanjutan: peserta babak yang sudah ada (dipilih panitia lewat
     *   `susun()`), unggulan menurut urutan babak sebelumnya (`calonSusun()`).
     *
     * Ditolak bila babak dikunci atau sudah ada prestasinya.
     *
     * Kode acak (F17-03, K332): `kode` berpola seperti `112-2` (atau angka
     * kode lama) mengulang pembagian yang sama; kosong = kode berikutnya
     * (`<kode acara>-<n+1>`). `benih` (angka) tetap diterima untuk uji dan
     * perintah lama.
     *
     * @param array{hanya_hadir?: bool, jumlah_seri?: int|null, benih?: int|null, kode?: string|null} $opsi
     *
     * @return array{galat?: string, jumlah?: int, seri?: int, mode?: string, aturan?: array<string, mixed>|null, benih?: int, kode?: string|null, tertinggal?: int, peringatan?: list<array{sekolah: string, seri: int, jumlah: int}>}
     */
    public function bagiOtomatis(int $babakId, array $opsi = []): array
    {
        $babak = $this->babak($babakId);

        if ($babak === null) {
            return ['galat' => 'Babak tidak ditemukan. Muat ulang halaman.'];
        }

        if ($babak['dikunci']) {
            return ['galat' => 'Daftar heat ' . $babak['nama'] . ' sudah dikunci. Buka kuncinya dulu bila memang perlu dibagi ulang.'];
        }

        if ($babak['ada_hasil']) {
            return ['galat' => 'Babak ' . $babak['nama'] . ' sudah berisi prestasi. Babak ini tidak dibagi ulang supaya hasilnya tidak tertukar. Geser peserta satu per satu bila perlu.'];
        }

        $nomor  = $babak['nomor'];
        $aturan = $babak['aturan'];
        $mode   = 'acak';

        // Cara start wajib diatur dulu (F15-09, K272 butir 2).
        if ($aturan['cara_start'] === null) {
            return ['galat' => CaraStart::PESAN_BELUM];
        }

        if ($babak['sebelum'] === null) {
            // Atlet Tidak ikut saat daftar ulang keluar dari pembagian (F12-01, K195).
            $calon = array_diff_key($this->hasil->calon($nomor), AtletIkut::kunciTidakIkut($this->db, $nomor));

            if (! empty($opsi['hanya_hadir'])) {
                $calon = array_intersect_key($calon, $this->kunciHadir($nomor));
            }

            $kunci = array_keys($calon);

            if ($kunci === []) {
                return ['galat' => empty($opsi['hanya_hadir'])
                    ? 'Belum ada peserta Lunas di nomor ini.'
                    : 'Belum ada peserta yang ditandai hadir di nomor ini. Tandai hadir di Daftar ulang, atau hilangkan centang "Hanya yang sudah hadir".'];
            }
        } else {
            // Babak lanjutan (K196): pesertanya dipilih panitia, urut babak sebelumnya.
            $sebelum = $this->babak($babak['sebelum']['id']);
            $urut    = array_flip(array_column($sebelum === null ? [] : $this->calonSusun($sebelum), 'kunci'));
            $kunci   = array_column($this->hasil->hasilBabak($babakId, $nomor), 'kunci');
            $mode    = 'unggulan';

            usort($kunci, static fn (string $x, string $y): int => [$urut[$x] ?? PHP_INT_MAX, $x] <=> [$urut[$y] ?? PHP_INT_MAX, $y]);

            if ($kunci === []) {
                return ['galat' => 'Babak ini belum punya peserta. Buka Heat ' . $babak['sebelum']['nama'] . ', lalu pilih Susun babak berikut untuk mencentang atlet yang lolos.'];
            }
        }

        $cara       = $aturan['cara_start'];
        $jumlahSeri = isset($opsi['jumlah_seri']) && $cara !== CaraStart::LAPANGAN ? (int) $opsi['jumlah_seri'] : null;
        $paling     = PembagiSeri::jumlahSeri(count($kunci), $aturan['tempat']);
        $sebutan    = $cara === CaraStart::BERSAMA ? 'kelompok' : 'heat';

        if ($jumlahSeri !== null && ($jumlahSeri < $paling || $jumlahSeri > count($kunci))) {
            return ['galat' => 'Banyak ' . $sebutan . ' untuk ' . count($kunci) . ' peserta harus ' . ($paling === count($kunci) ? $paling : $paling . ' sampai ' . min(count($kunci), PembagiSeri::SERI_MAKSIMAL)) . '. Kosongkan supaya dipilih otomatis.'];
        }

        if ($cara !== CaraStart::LINTASAN) {
            $mode = $cara;
        }

        [$kode, $benih] = $this->kodeAcak($babak, $opsi);

        $hasil = $this->transaksi(function () use ($babak, $babakId, $nomor, $kunci, $mode, $aturan, $benih, $kode, $jumlahSeri): array {
            $this->hasil->aturPeserta($babakId, $kunci);

            $baris = $this->hasil->hasilBabak($babakId, $nomor);
            $ada   = array_flip(array_column($baris, 'kunci'));

            if ($mode === CaraStart::BERSAMA || $mode === CaraStart::LAPANGAN) {
                $bagi = $this->bagiTanpaLintasan($babakId, $nomor, $mode, $benih, $jumlahSeri);
                $bersama = $mode === CaraStart::BERSAMA;
                $seri    = $this->tulisBagi($babakId, $nomor, $bagi, $bersama ? null : $benih, $bersama ? null : $kode);

                return ['jumlah' => count($bagi), 'seri' => $seri, 'mode' => $mode, 'benih' => $benih, 'kode' => $bersama ? null : $kode];
            }

            $pakai = null;

            if ($mode === 'unggulan') {
                $urutAda         = array_values(array_filter($kunci, static fn (string $k): bool => isset($ada[$k])));
                [$bagi, $pakai] = self::bagiLanjutan($nomor, $babak, $urutAda, $aturan, $benih, $jumlahSeri);
                $mode            = $pakai === null ? 'unggulan' : 'aturan';
            } else {
                // Urutan masukan tetap (bukan urutan seri lama) supaya benih yang sama
                // memberi pembagian yang sama.
                usort($baris, static fn (array $x, array $y): int => [(string) $x['nomor_dada'], $x['nama'], $x['kunci']] <=> [(string) $y['nomor_dada'], $y['nama'], $y['kunci']]);
                $bagi = PembagiSeri::bagiAcak(array_map(static fn (array $h): array => [
                    'kunci'   => $h['kunci'],
                    'sekolah' => self::kunciSekolah($h),
                ], $baris), $aturan['tempat'], $aturan['lintasan'], $benih, $jumlahSeri);
            }

            $seri = $this->tulisBagi($babakId, $nomor, $bagi, $benih, $kode);

            return ['jumlah' => count($bagi), 'seri' => $seri, 'mode' => $mode, 'benih' => $benih, 'kode' => $kode, 'aturan' => $pakai];
        });

        // Batas 3 atlet satu sekolah per seri (K196): peringatan bila tidak mungkin.
        $baru = $this->babak($babakId);

        return $hasil + [
            'peringatan' => $baru === null ? [] : self::pelanggaranSekolah($baru, $this->peserta($baru)),
            // Calon Lunas yang belum masuk (misalnya belum hadir), F17-03.
            'tertinggal' => $baru === null ? 0 : count($this->tertinggal($baru)),
        ];
    }

    /**
     * Awalan kode acak babak (F17-03, K332): kode acara (misalnya `112`),
     * atau `B` + id babak bila babak belum berkode acara.
     *
     * @param array<string, mixed> $babak `babak()`
     */
    public static function awalanKode(array $babak): string
    {
        return ($babak['nomor_acara'] ?? null) !== null ? (string) (int) $babak['nomor_acara'] : 'B' . (int) $babak['id'];
    }

    /**
     * Kode acak berikutnya untuk babak ini: `<awalan>-1`, lalu `-2`, `-3`, …
     * setiap kali dibagi ulang tanpa kode.
     *
     * @param array<string, mixed> $babak `babak()`
     */
    public static function kodeBerikut(array $babak): string
    {
        return PembagiSeri::kodeBerikut(self::awalanKode($babak), $babak['kode_acak'] ?? null);
    }

    /**
     * Kode acak dan angka pengacak untuk satu pembagian: `kode` isian admin
     * (berpola atau angka lama), `benih` angka (uji dan data lama), atau
     * kode berikutnya babak ini.
     *
     * @param array<string, mixed> $babak `babak()`
     * @param array<string, mixed> $opsi
     *
     * @return array{0: string, 1: int} kode, benih
     */
    private function kodeAcak(array $babak, array $opsi): array
    {
        $kode = is_string($opsi['kode'] ?? null) ? PembagiSeri::rapikanKode($opsi['kode']) : null;

        if ($kode === null && isset($opsi['benih']) && (int) $opsi['benih'] > 0) {
            $kode = (string) min((int) $opsi['benih'], 4_294_967_295);
        }

        $kode ??= self::kodeBerikut($babak);

        return [$kode, PembagiSeri::benihDariKode($kode)];
    }

    /**
     * Tulis hasil pembagian ke baris `hasil` dan babaknya (banyak seri, benih).
     * Peserta tanpa tempat di `$bagi` menjadi belum dibagi.
     *
     * Start bersama tanpa acak menyimpan benih kosong.
     *
     * @param array<string, mixed>                           $nomor `HasilLomba::nomor()`
     * @param array<string, array{seri: int, lintasan: int}> $bagi
     *
     * @return int banyak seri
     */
    private function tulisBagi(int $babakId, array $nomor, array $bagi, ?int $benih, ?string $kode = null): int
    {
        $sekarang = date('Y-m-d H:i:s');

        foreach ($this->hasil->hasilBabak($babakId, $nomor) as $h) {
            $t = $bagi[$h['kunci']] ?? null;
            $this->db->table('hasil')->where('id', $h['id'])->update(['seri' => $t['seri'] ?? null, 'lintasan' => $t['lintasan'] ?? null, 'diubah_pada' => $sekarang]);
        }

        $seri = $bagi === [] ? 0 : max(array_column($bagi, 'seri'));
        $this->db->table('babak')->where('id', $babakId)->update(['jumlah_seri' => $seri === 0 ? null : $seri, 'benih' => $benih, 'kode_acak' => $benih === null ? null : $kode, 'diubah_pada' => $sekarang]);

        return $seri;
    }

    /**
     * Pembagian Start bersama atau Lapangan untuk peserta babak yang sudah
     * ada (F15-09, K272): masukan urut BIB (lalu nama dan kunci) supaya
     * hasilnya tetap untuk benih yang sama.
     *
     * @param array<string, mixed> $nomor `HasilLomba::nomor()`
     *
     * @return array<string, array{seri: int, lintasan: int}>
     */
    private function bagiTanpaLintasan(int $babakId, array $nomor, string $cara, int $benih, ?int $jumlahKelompok): array
    {
        $baris = $this->hasil->hasilBabak($babakId, $nomor);

        usort($baris, static fn (array $x, array $y): int => [(string) $x['nomor_dada'] === '' ? 1 : 0, (string) $x['nomor_dada'], $x['nama'], $x['kunci']]
            <=> [(string) $y['nomor_dada'] === '' ? 1 : 0, (string) $y['nomor_dada'], $y['nama'], $y['kunci']]);
        $kunci = array_column($baris, 'kunci');

        return $cara === CaraStart::BERSAMA ? PembagiSeri::bagiBersama($kunci, $jumlahKelompok ?? 1) : PembagiSeri::bagiLapangan($kunci, $benih);
    }

    /**
     * Bagi babak lanjutan berlintasan (F17-25, K350): aturan bagi babak yang
     * cocok dengan nomor, jenis babak, dan banyak heat (`AturanBagi::pilih()`),
     * atau zig-zag unggulan dengan urutan lintasan nomor bila tidak ada.
     *
     * @param array<string, mixed> $nomor
     * @param array<string, mixed> $babak  babak tujuan (`nama`, `final`)
     * @param list<string>         $kunci  peserta urut peringkat babak sebelumnya
     * @param array<string, mixed> $aturan aturan seri nomor
     *
     * @return array{0: array<string, array{seri: int, lintasan: int}>, 1: array<string, mixed>|null} pembagian dan aturan yang dipakai
     */
    private static function bagiLanjutan(array $nomor, array $babak, array $kunci, array $aturan, int $benih, ?int $jumlahSeri): array
    {
        $tempat = (int) $aturan['tempat'];
        $heat   = $kunci === [] ? 1 : PembagiSeri::seriSah(count($kunci), $tempat, $jumlahSeri);
        $pakai  = AturanBagi::pilih($nomor, (string) ($babak['nama'] ?? ''), (bool) ($babak['final'] ?? false), $heat);

        if ($pakai === null) {
            return [PembagiSeri::bagiUnggulan($kunci, $tempat, true, $benih, $jumlahSeri, $aturan['urutan']), null];
        }

        return [PembagiSeri::bagiAturan($kunci, $tempat, $benih, $heat, $pakai['heat'], $pakai['lintasan'], $pakai['urutan']), $pakai];
    }

    /**
     * Pesan sukses Bagi otomatis menurut cara start, misalnya "30 peserta
     * masuk satu daftar start bersama, urut BIB."
     *
     * @param array{jumlah: int, seri: int, mode: string, aturan?: array<string, mixed>|null} $hasil `bagiOtomatis()`
     */
    public static function teksHasilBagi(array $hasil): string
    {
        return match ($hasil['mode']) {
            'aturan'            => $hasil['jumlah'] . ' peserta dibagi ke ' . $hasil['seri'] . ' heat menurut aturan bagi babak "' . ($hasil['aturan']['nama'] ?? '') . '": '
                . ($hasil['seri'] > 1 ? 'heat ' . mb_strtolower(AturanBagi::HEAT[$hasil['aturan']['heat'] ?? 'bergiliran'] ?? '') . ' menurut peringkat, ' : '') . AturanBagi::teksLintasan($hasil['aturan'] ?? []) . '.',
            CaraStart::BERSAMA  => $hasil['jumlah'] . ' peserta ' . ($hasil['seri'] > 1 ? 'dibagi ke ' . $hasil['seri'] . ' kelompok start bersama' : 'masuk satu daftar start bersama') . ', tanpa lintasan, urut BIB.',
            CaraStart::LAPANGAN => $hasil['jumlah'] . ' peserta masuk satu daftar urutan tampil yang diacak.',
            default             => $hasil['jumlah'] . ' peserta dibagi ke ' . $hasil['seri'] . ' heat, ' . (self::MODE[$hasil['mode']] ?? '') . '.',
        };
    }

    /**
     * Urutan tampil komponen lapangan Trilomba (Lompat Jauh, Tolak Peluru;
     * F15-09, K272): nomor Trilomba memakai Heat dan lintasan untuk 60 m,
     * dan komponen lapangannya satu daftar urut heat lalu lintasan 60 m.
     *
     * @param list<array<string, mixed>> $peserta `peserta()` (urut heat lalu lintasan)
     *
     * @return array<string, int> kunci => urutan tampil 1, 2, …; peserta belum dibagi tidak ikut
     */
    public static function urutanKomponenLapangan(array $peserta): array
    {
        $urut = [];

        foreach ($peserta as $p) {
            if ($p['seri'] !== null) {
                $urut[$p['kunci']] = count($urut) + 1;
            }
        }

        return $urut;
    }

    /**
     * Komponen lapangan nomor multi-lomba (nama komponen berjenis jarak),
     * misalnya ['Lompat Jauh', 'Tolak Peluru']; kosong untuk nomor lain atau
     * bila cara startnya bukan Heat dan lintasan.
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return list<string>
     */
    public static function komponenLapangan(array $babak): array
    {
        if (($babak['aturan']['cara_start'] ?? null) !== CaraStart::LINTASAN) {
            return [];
        }

        return array_values(array_map(static fn (array $k): string => (string) $k['nama'], array_filter((array) ($babak['nomor']['komponen'] ?? []), static fn (array $k): bool => ($k['jenis'] ?? '') !== JenisHasil::WAKTU)));
    }

    /**
     * Keadaan pembagian semua babak satu nomor, untuk mengganti cara start
     * (F15-09): `dikunci` = ada daftar heat dikunci, `ada_hasil` = ada
     * prestasi atau keterangan, `dibagi` = ada peserta yang sudah dibagi.
     *
     * @return array{dikunci: bool, ada_hasil: bool, dibagi: bool}
     */
    public function pembagianNomor(int $nomorId): array
    {
        $babak = $this->daftarBabak($nomorId);

        return [
            'dikunci'   => in_array(true, array_column($babak, 'dikunci'), true),
            'ada_hasil' => in_array(true, array_column($babak, 'ada_hasil'), true),
            'dibagi'    => array_sum(array_column($babak, 'dibagi')) > 0,
        ];
    }

    /**
     * Hapus pembagian heat semua babak satu nomor (heat, lintasan, banyak
     * heat, kode acak) setelah cara start diganti (F15-09). Pesertanya tetap;
     * babaknya kembali "Belum dibagi". Pemanggil sudah memastikan tidak ada
     * daftar dikunci atau hasil (`pembagianNomor()`).
     */
    public function hapusPembagianNomor(int $nomorId): void
    {
        $babak = array_column($this->daftarBabak($nomorId), 'id');

        if ($babak === []) {
            return;
        }

        $sekarang = date('Y-m-d H:i:s');

        $this->transaksi(function () use ($babak, $sekarang): void {
            $this->db->table('hasil')->whereIn('babak_id', $babak)->update(['seri' => null, 'lintasan' => null, 'diubah_pada' => $sekarang]);
            $this->db->table('babak')->whereIn('id', $babak)->update(['jumlah_seri' => null, 'benih' => null, 'kode_acak' => null, 'diubah_pada' => $sekarang]);
        });
    }

    /**
     * Geser peserta: seri dan lintasan baru per baris hasil. Keduanya kosong
     * = belum dibagi. Bila ada isian salah tidak ada yang tersimpan.
     *
     * @param array<int|string, mixed> $isian id hasil => ['seri' => …, 'lintasan' => …]
     *
     * @return array<int, string> id hasil => galat (0 = galat umum); kosong bila tersimpan
     */
    public function geser(int $babakId, array $isian): array
    {
        $babak = $this->babak($babakId);

        if ($babak === null) {
            return [0 => 'Babak tidak ditemukan. Muat ulang halaman.'];
        }

        if ($babak['dikunci']) {
            return [0 => 'Daftar heat ' . $babak['nama'] . ' sudah dikunci. Buka kuncinya dulu untuk menggeser peserta.'];
        }

        $aturan   = $babak['aturan'];
        $sebutan  = $aturan['lintasan'] ? 'Lintasan' : 'Urutan';
        $ada     = array_flip(array_map('intval', array_column($this->db->table('hasil')->select('id')->where('babak_id', $babakId)->get()->getResultArray(), 'id')));
        $ubah    = [];
        $galat   = [];
        $pakai   = [];

        foreach ($isian as $id => $baris) {
            $id = (int) $id;

            if (! isset($ada[$id]) || ! is_array($baris)) {
                continue;
            }

            $baca = self::bacaTempat($aturan, $baris['seri'] ?? null, $baris['lintasan'] ?? null);

            if (isset($baca['galat'])) {
                $galat[$id] = $baca['galat'];

                continue;
            }

            if ($baca['tempat'] === null) {
                $ubah[$id] = ['seri' => null, 'lintasan' => null];

                continue;
            }

            [$seri, $lintasan] = [$baca['tempat']['seri'], $baca['tempat']['lintasan']];
            $tempat            = $seri . '-' . $lintasan;

            if (isset($pakai[$tempat])) {
                $galat[$id]             = $sebutan . ' ' . $lintasan . ' di heat ' . $seri . ' sudah dipakai peserta lain.';
                $galat[$pakai[$tempat]] ??= $galat[$id];

                continue;
            }

            $pakai[$tempat] = $id;
            $ubah[$id]      = ['seri' => $seri, 'lintasan' => $lintasan];
        }

        if ($galat !== []) {
            return $galat;
        }

        // Baris yang tidak dikirim tetap; periksa bentrok dengan yang tetap.
        foreach ($this->db->table('hasil')->select('id, seri, lintasan')->where('babak_id', $babakId)->where('seri IS NOT NULL', null, false)->get()->getResultArray() as $h) {
            $id = (int) $h['id'];

            if (! isset($ubah[$id]) && isset($pakai[(int) $h['seri'] . '-' . (int) $h['lintasan']])) {
                $lain = $pakai[(int) $h['seri'] . '-' . (int) $h['lintasan']];

                $galat[$lain] = $sebutan . ' ' . (int) $h['lintasan'] . ' di heat ' . (int) $h['seri'] . ' sudah dipakai peserta lain.';
            }
        }

        if ($galat !== []) {
            return $galat;
        }

        $this->transaksi(function () use ($ubah, $babakId): void {
            $sekarang = date('Y-m-d H:i:s');

            foreach ($ubah as $id => $data) {
                $this->db->table('hasil')->where('id', $id)->update($data + ['diubah_pada' => $sekarang]);
            }

            $seri = (int) ($this->db->table('hasil')->selectMax('seri', 'terbesar')->where('babak_id', $babakId)->get()->getRow()->terbesar ?? 0);
            $this->db->table('babak')->where('id', $babakId)->update(['jumlah_seri' => $seri === 0 ? null : $seri, 'diubah_pada' => $sekarang]);
        });

        return [];
    }

    /**
     * Calon Tambah peserta (F17-02, K331): atlet atau regu Lunas nomor itu
     * yang belum ada di babak ini, urut BIB lalu nama. Yang ditandai Tidak
     * ikut di daftar ulang tidak ditawarkan, hanya dihitung (`tidak_ikut`).
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return array{calon: list<array{kunci: string, nama: string, sekolah: string, nomor_dada: string|null}>, tidak_ikut: int}
     */
    public function calonTambah(array $babak): array
    {
        $nomor = $babak['nomor'];
        $calon = array_diff_key($this->hasil->calon($nomor), $this->kunciBabak((int) $babak['id']));
        $tidak = AtletIkut::kunciTidakIkut($this->db, $nomor);

        return [
            'calon'      => array_values(array_diff_key($calon, $tidak)),
            'tidak_ikut' => count(array_intersect_key($calon, $tidak)),
        ];
    }

    /**
     * Atlet atau regu yang tertinggal dari pembagian babak pertama (F17-03,
     * K332): Lunas di nomor itu, bukan Tidak ikut, tetapi belum ada di babak
     * yang sudah berpeserta (misalnya baru Lunas, baru hadir, atau dibagi
     * dengan "Hanya yang sudah hadir"). Babak lanjutan dan babak yang belum
     * dibagi tidak diperiksa: pesertanya dipilih panitia atau diambil saat
     * dibagi. `hadir` = sudah ditandai hadir di daftar ulang.
     *
     * @param array<string, mixed> $babak `babak()`
     *
     * @return list<array{kunci: string, nama: string, sekolah: string, nomor_dada: string|null, hadir: bool}>
     */
    public function tertinggal(array $babak): array
    {
        if ($babak['sebelum'] !== null || $babak['peserta'] === 0) {
            return [];
        }

        $hadir = $this->kunciHadir($babak['nomor']);

        return array_map(static fn (array $c): array => $c + ['hadir' => isset($hadir[$c['kunci']])], $this->calonTambah($babak)['calon']);
    }

    /**
     * Banyak yang tertinggal di babak pertama `$babakId` (lihat
     * `tertinggal()`), untuk tabel semua babak. Pemanggil memastikan babak
     * itu babak pertama yang sudah berpeserta.
     *
     * @param array{id: int, jenis: string} $nomor
     */
    public function jumlahTertinggal(array $nomor, int $babakId): int
    {
        $calon = array_diff_key($this->hasil->calon($nomor), $this->kunciBabak($babakId), AtletIkut::kunciTidakIkut($this->db, $nomor));

        return count($calon);
    }

    /**
     * Kunci peserta yang sudah ada di babak (`a:<id atlet>` atau
     * `r:<id pendaftaran>:<regu>`), tanpa membaca prestasinya.
     *
     * @return array<string, true>
     */
    private function kunciBabak(int $babakId): array
    {
        $kunci = [];

        foreach ($this->db->table('hasil')->select('atlet_id, pendaftaran_id, regu')->where('babak_id', $babakId)->get()->getResultArray() as $h) {
            $kunci[$h['atlet_id'] !== null ? 'a:' . $h['atlet_id'] : 'r:' . $h['pendaftaran_id'] . ':' . $h['regu']] = true;
        }

        return $kunci;
    }

    /**
     * Saran tempat untuk peserta tambahan (F17-02): heat yang pesertanya
     * paling sedikit dan masih punya lintasan kosong, atau heat baru bila
     * semua penuh. Babak pertama memakai lintasan kosong terkecil supaya
     * lintasan tetap berurutan dari 1 (F17-04, K333); babak lanjutan
     * menurut urutan lintasan unggulan nomor itu. Start bersama dan Lapangan: kelompok paling sedikit, urutan
     * sesudah yang terakhir.
     *
     * @param array<string, mixed>       $babak   `babak()`
     * @param list<array<string, mixed>> $peserta `peserta()`
     *
     * @return array{seri: int, lintasan: int}
     */
    public static function tempatKosong(array $babak, array $peserta): array
    {
        $aturan   = $babak['aturan'];
        $unggulan = $aturan['lintasan'] && ($babak['sebelum'] ?? null) !== null;
        $isi      = [];

        foreach ($peserta as $p) {
            if ($p['seri'] !== null && $p['lintasan'] !== null) {
                $isi[(int) $p['seri']][(int) $p['lintasan']] = true;
            }
        }

        if ($isi === []) {
            return ['seri' => 1, 'lintasan' => $unggulan ? PembagiSeri::kelompokLintasan($aturan['urutan'], $aturan['tempat'])[0][0] : 1];
        }

        $batas = $aturan['lintasan'] ? $aturan['tempat'] : PembagiSeri::KELOMPOK_MAKSIMAL;
        $pilih = null;

        // Heat kosong di tengah (misalnya heat 2 dikosongkan saat geser) ikut dihitung.
        foreach (range(1, max(array_keys($isi))) as $seri) {
            $jumlah = count($isi[$seri] ?? []);

            if ($jumlah < $batas && ($pilih === null || $jumlah < count($isi[$pilih] ?? []))) {
                $pilih = $seri;
            }
        }

        if ($pilih === null) {
            $baru = min(max(array_keys($isi)) + 1, PembagiSeri::SERI_MAKSIMAL);

            return ['seri' => $baru, 'lintasan' => $unggulan ? PembagiSeri::kelompokLintasan($aturan['urutan'], $aturan['tempat'])[0][0] : 1];
        }

        $urutan = match (true) {
            $unggulan           => array_values(array_unique([...array_merge(...PembagiSeri::kelompokLintasan($aturan['urutan'], $aturan['tempat'])), ...range(1, $batas)])),
            $aturan['lintasan'] => range(1, $batas),
            default             => range(($isi[$pilih] ?? []) === [] ? 1 : min(max(array_keys($isi[$pilih])) + 1, $batas), $batas),
        };

        foreach ([...$urutan, ...range(1, $batas)] as $lintasan) {
            if (! isset($isi[$pilih][$lintasan])) {
                return ['seri' => $pilih, 'lintasan' => $lintasan];
            }
        }

        return ['seri' => $pilih, 'lintasan' => 1];
    }

    /**
     * Tambah satu peserta ke babak yang sudah dibagi (F17-02, K331): atlet
     * atau regu dari `calonTambah()` langsung ke heat dan lintasan pilihan
     * admin, tanpa menggeser peserta lain. Ditolak bila daftar dikunci, cara
     * start belum diatur, atau tempatnya sudah dipakai. Dicatat di riwayat
     * admin pendaftaran atlet itu.
     *
     * @param array{kunci?: mixed, seri?: mixed, lintasan?: mixed} $isian
     *
     * @return array{galat: array<string, string>}|array{nama: string, tempat: string} kunci galat: `umum`, `kunci`, atau `tempat`
     */
    public function tambahPeserta(int $babakId, array $isian): array
    {
        $babak = $this->babak($babakId);

        if ($babak === null) {
            return ['galat' => ['umum' => 'Babak tidak ditemukan. Muat ulang halaman.']];
        }

        if ($babak['dikunci']) {
            return ['galat' => ['umum' => 'Daftar heat ' . $babak['nama'] . ' sudah dikunci. Buka kuncinya dulu, tambahkan pesertanya, lalu kunci lagi.']];
        }

        $aturan = $babak['aturan'];

        if ($aturan['cara_start'] === null) {
            return ['galat' => ['umum' => CaraStart::PESAN_BELUM]];
        }

        $kunci = is_string($isian['kunci'] ?? null) ? trim($isian['kunci']) : '';
        $calon = array_column($this->calonTambah($babak)['calon'], null, 'kunci');
        $baca  = self::bacaTempat($aturan, $isian['seri'] ?? null, $isian['lintasan'] ?? null);
        $galat = [];

        if (! isset($calon[$kunci])) {
            $galat['kunci'] = $kunci === ''
                ? 'Pilih atlet yang akan ditambahkan.'
                : 'Atlet ini tidak bisa ditambahkan karena sudah ada di babak ini, belum Lunas, atau ditandai Tidak ikut. Muat ulang halaman, lalu pilih lagi.';
        }

        if (isset($baca['galat'])) {
            $galat['tempat'] = $baca['galat'];
        } elseif ($baca['tempat'] === null) {
            $galat['tempat'] = match (true) {
                $aturan['cara_start'] === CaraStart::LAPANGAN => 'Isi urutan tampilnya.',
                $aturan['lintasan']                           => 'Isi heat dan lintasannya.',
                default                                       => 'Isi kelompok dan urutannya.',
            };
        } else {
            $tempat = $baca['tempat'];

            foreach ($this->peserta($babak) as $p) {
                if ($p['seri'] === $tempat['seri'] && $p['lintasan'] === $tempat['lintasan']) {
                    $galat['tempat'] = ucfirst(self::teksTempat($babak, $tempat)) . ' sudah dipakai ' . $p['nama'] . '. Pilih tempat yang masih kosong.';

                    break;
                }
            }
        }

        if ($galat !== []) {
            return ['galat' => $galat];
        }

        $tempat = $baca['tempat'];
        $nama   = $calon[$kunci]['nama'];
        $teks   = self::teksTempat($babak, $tempat);

        $this->transaksi(function () use ($babak, $babakId, $kunci, $tempat, $calon, $teks): void {
            $nomor = $babak['nomor'];
            $ada   = array_column($this->hasil->hasilBabak($babakId, $nomor), 'kunci');
            $this->hasil->aturPeserta($babakId, [...$ada, $kunci]);

            $id = array_column($this->hasil->hasilBabak($babakId, $nomor), 'id', 'kunci')[$kunci] ?? null;

            if ($id === null) {
                throw new RuntimeException('Peserta ' . $kunci . ' gagal ditambahkan ke babak ' . $babakId . '.');
            }

            $sekarang = date('Y-m-d H:i:s');
            $this->db->table('hasil')->where('id', (int) $id)->update($tempat + ['diubah_pada' => $sekarang]);

            $seri = (int) ($this->db->table('hasil')->selectMax('seri', 'terbesar')->where('babak_id', $babakId)->get()->getRow()->terbesar ?? 0);
            $this->db->table('babak')->where('id', $babakId)->update(['jumlah_seri' => $seri === 0 ? null : $seri, 'diubah_pada' => $sekarang]);

            // Riwayat di pendaftaran atlet atau regu itu.
            $pendaftaranId = preg_match('/^r:(\d+):/', $kunci, $m) === 1
                ? (int) $m[1]
                : (int) ($this->db->table('atlet')->select('pendaftaran_id')->where('id', (int) substr($kunci, 2))->get()->getRow()->pendaftaran_id ?? 0);
            $pendaftaran = $this->db->table('pendaftaran')->select('id, id_pendaftaran')->where('id', $pendaftaranId)->get()->getRow();
            $c           = $calon[$kunci];
            $label       = Istilah::nomor($nomor);

            (new RiwayatAdmin($this->db))->catat(
                $pendaftaran === null ? null : (int) $pendaftaran->id,
                $pendaftaran === null ? RiwayatAdmin::TANPA_ID : (string) $pendaftaran->id_pendaftaran,
                RiwayatAdmin::TAMBAH_HEAT,
                $c['nama'] . (($c['nomor_dada'] ?? '') === '' ? '' : ' (BIB ' . $c['nomor_dada'] . ')') . ' ditambahkan ke ' . $teks . ', '
                    . $label['nama'] . ' ' . $label['kelompok_umur'] . ' ' . Istilah::babak($babak['nama']) . '.',
            );
        });

        return ['nama' => $nama, 'tempat' => $teks];
    }

    /**
     * "heat 2 lintasan 7", "kelompok 1 urutan 5", atau "urutan tampil 5"
     * menurut kolom daftar start babak (label Pengaturan > Istilah).
     *
     * @param array<string, mixed>            $babak  `babak()`
     * @param array{seri: int, lintasan: int} $tempat
     */
    public static function teksTempat(array $babak, array $tempat): string
    {
        $aturan = $babak['aturan'];

        if ($aturan['cara_start'] === CaraStart::LAPANGAN) {
            return mb_strtolower(CaraStart::label('Urutan')) . ' ' . $tempat['lintasan'];
        }

        return mb_strtolower(CaraStart::label($aturan['lintasan'] ? 'Heat' : 'Kelompok')) . ' ' . $tempat['seri'] . ' '
            . mb_strtolower(CaraStart::label($aturan['lintasan'] ? 'Lintasan' : 'Urutan')) . ' ' . $tempat['lintasan'];
    }

    /**
     * Baca isian seri dan lintasan (atau urutan) satu peserta menurut aturan
     * nomor. Keduanya kosong = belum dibagi (`tempat` null). Lapangan selalu
     * satu daftar (F15-09, K272): cukup urutannya.
     *
     * @param array<string, mixed> $aturan `aturanNomor()`
     *
     * @return array{tempat: array{seri: int, lintasan: int}|null}|array{galat: string}
     */
    private static function bacaTempat(array $aturan, mixed $seri, mixed $lintasan): array
    {
        $batas    = $aturan['lintasan'] ? $aturan['tempat'] : PembagiSeri::KELOMPOK_MAKSIMAL;
        $sebutan  = $aturan['lintasan'] ? 'Lintasan' : 'Urutan';
        $seri     = is_string($seri) ? trim($seri) : '';
        $lintasan = is_string($lintasan) ? trim($lintasan) : '';

        if ($aturan['cara_start'] === CaraStart::LAPANGAN) {
            $seri = $lintasan === '' ? '' : '1';
        }

        if ($seri === '' && $lintasan === '') {
            return ['tempat' => null];
        }

        if (preg_match('/^\d{1,2}$/D', $seri) !== 1 || (int) $seri < 1) {
            return ['galat' => 'Heat harus angka 1 sampai ' . PembagiSeri::SERI_MAKSIMAL . '.'];
        }

        if (preg_match('/^\d{1,2}$/D', $lintasan) !== 1 || (int) $lintasan < 1 || (int) $lintasan > $batas) {
            return ['galat' => $sebutan . ' harus angka 1 sampai ' . $batas . '.'];
        }

        return ['tempat' => ['seri' => (int) $seri, 'lintasan' => (int) $lintasan]];
    }

    /**
     * Kunci (`true`) atau buka (`false`) daftar seri satu babak. Mengunci
     * ditolak bila masih ada peserta yang belum dibagi.
     *
     * @return string|null galat
     */
    public function kunci(int $babakId, bool $kunci): ?string
    {
        $babak = $this->babak($babakId);

        if ($babak === null) {
            return 'Babak tidak ditemukan. Muat ulang halaman.';
        }

        if ($kunci) {
            if ($babak['peserta'] === 0) {
                return 'Babak ' . $babak['nama'] . ' belum punya peserta. Bagi otomatis dulu.';
            }

            if ($babak['dibagi'] < $babak['peserta']) {
                return 'Masih ada ' . ($babak['peserta'] - $babak['dibagi']) . ' peserta tanpa heat. Bagi otomatis atau isi heat dan lintasannya dulu.';
            }
        }

        $this->db->table('babak')->where('id', $babakId)->update(['seri_dikunci_pada' => $kunci ? date('Y-m-d H:i:s') : null, 'diubah_pada' => date('Y-m-d H:i:s')]);

        return null;
    }

    // ---------- Publik dan unduhan ----------

    /**
     * Alur babak satu nomor untuk bagan: tiap babak dengan status, seri dan
     * pesertanya, serta tanda lolos.
     *
     * Untuk publik (`$publik = true`) peserta hanya tampil bila daftar
     * serinya dikunci; tanda lolos (pilihan panitia, K196) dan prestasi hanya
     * bila hasil nomornya terbit. `ke` = nama babak tujuan yang lolos.
     *
     * @return list<array{id: int, nama: string, final: bool, dikunci: bool, status: string, tanggal: string|null, jam: string|null, nomor_acara: int|null, jumlah_seri: int, peserta: int, seri: array<int, list<array<string, mixed>>>, tanda: array<string, string>, ke: string|null, cara_start: string|null, kolom: array{seri: string|null, tempat: string}, peringkat_gabungan: bool}>
     */
    public function bagan(int $nomorId, bool $publik, ?DateTimeInterface $kini = null): array
    {
        $nomor = $this->hasil->nomor($nomorId);

        if ($nomor === null) {
            return [];
        }

        $terbit = $nomor['terbit_pada'] !== null;
        $hasil  = [];

        foreach ($this->daftarBabak($nomorId) as $ringkas) {
            $babak   = $this->babak($ringkas['id']);
            $peserta = $babak === null ? [] : $this->peserta($babak);
            $tampil  = ! $publik || $ringkas['dikunci'];
            $tanda   = $babak !== null && (! $publik || $terbit) ? $this->lolosDari($babak) : [];

            if ($publik && ! $terbit) {
                $peserta = array_map(static fn (array $p): array => ['prestasi_teks' => '', 'keterangan' => null, 'peringkat' => null] + $p, $peserta);
            }

            $hasil[] = [
                'id'          => $ringkas['id'],
                'nama'        => $ringkas['nama'],
                'final'       => $ringkas['final'],
                'dikunci'     => $ringkas['dikunci'],
                'status'      => JadwalPertandingan::status(['tanggal' => $ringkas['tanggal'], 'jam' => $ringkas['jam'], 'terbit' => $terbit, 'ada_hasil' => $ringkas['ada_hasil']], $kini ?? new DateTimeImmutable('now')),
                'tanggal'     => $ringkas['tanggal'],
                'jam'         => $ringkas['jam'],
                'nomor_acara' => $ringkas['nomor_acara'],
                'jumlah_seri' => (int) ($ringkas['jumlah_seri'] ?? 0),
                'peserta'     => $ringkas['peserta'],
                'seri'        => $tampil ? self::perSeri($peserta) : [],
                'tanda'       => $tanda,
                'ke'          => $tanda === [] || $babak === null ? null : ($this->babakLolos($babak)['nama'] ?? null),
                // Cara start (F15-11, K272): judul kolom dan peringkat gabungan.
                'cara_start'  => $babak['aturan']['cara_start'] ?? null,
                'kolom'       => $babak['kolom'] ?? CaraStart::kolom(null, 0),
                'peringkat_gabungan' => $babak['peringkat_gabungan'] ?? false,
            ];
        }

        return $hasil;
    }

    /**
     * Daftar seri untuk unduhan: babak yang sudah dibagi, dengan pesertanya
     * per seri. `lolos` memakai label laporan (F15-13) karena untuk PDF.
     *
     * @param list<int> $babakId urut tampil
     *
     * @return list<array{babak: array<string, mixed>, seri: array<int, list<array<string, mixed>>>, lolos: string}>
     */
    public function untukUnduhan(array $babakId): array
    {
        $daftar = [];

        foreach ($babakId as $id) {
            $babak = $this->babak($id);

            if ($babak === null || $babak['dibagi'] === 0) {
                continue;
            }

            // Keterangan lolos bisa dimatikan di dokumen (F17-60, K409).
            $tanda    = DokumenHasil::tandaLolos() ? $this->lolosDari($babak) : [];
            $daftar[] = ['babak' => $babak, 'seri' => self::perSeri($this->peserta($babak)), 'lolos' => self::teksLolos($tanda, $tanda === [] ? null : ($this->babakLolos($babak)['nama'] ?? null), 'laporan')];
        }

        return $daftar;
    }

    /**
     * Babak yang sudah dibagi di satu hari, urut jadwal.
     *
     * @return list<int>
     */
    public function babakHari(string $tanggal): array
    {
        $dibagi = array_flip(array_map('intval', array_column($this->db->table('hasil')->select('babak_id')->where('seri IS NOT NULL', null, false)->groupBy('babak_id')->get()->getResultArray(), 'babak_id')));

        return array_values(array_filter(array_map(static fn (array $b): int => $b['id'], (new JadwalPertandingan($this->db))->perHari()[$tanggal] ?? []), static fn (int $id): bool => isset($dibagi[$id])));
    }

    /**
     * Hari terjadwal yang punya babak sudah dibagi.
     *
     * @return list<string> 'Y-m-d'
     */
    public function hariDibagi(): array
    {
        return array_values(array_filter(array_keys((new JadwalPertandingan($this->db))->perHari()), fn (string $h): bool => $this->babakHari($h) !== []));
    }

    /**
     * Keterangan yang lolos (K196): "8 atlet lolos ke Final, dipilih
     * panitia". Kosong bila belum ada yang lolos. Nama babak tujuan memakai
     * istilah (`Istilah::babak()`, F15-13); `$jenis` = `web` atau `laporan`.
     *
     * @param array<string, string> $tanda `lolosDari()`
     */
    public static function teksLolos(array $tanda, ?string $ke, string $jenis = 'web'): string
    {
        if ($tanda === [] || $ke === null) {
            return '';
        }

        return count($tanda) . ' lolos ke ' . Istilah::babak($ke, $jenis) . ', dipilih panitia';
    }

    /**
     * Kunci peserta yang hadir (daftar ulang) di satu nomor.
     *
     * @param array<string, mixed> $nomor
     *
     * @return array<string, true>
     */
    private function kunciHadir(array $nomor): array
    {
        $kueri = $this->db->table('atlet_nomor an')
            ->join('atlet a', 'a.id = an.atlet_id')
            ->where('an.nomor_lomba_id', $nomor['id'])
            ->where('a.hadir_pada IS NOT NULL', null, false);

        $kunci = [];

        if ($nomor['jenis'] === 'beregu') {
            foreach ($kueri->select('a.pendaftaran_id, an.regu')->where('an.regu IS NOT NULL', null, false)->groupBy('a.pendaftaran_id, an.regu')->get()->getResultArray() as $r) {
                $kunci['r:' . $r['pendaftaran_id'] . ':' . $r['regu']] = true;
            }
        } else {
            foreach ($kueri->select('a.id')->get()->getResultArray() as $a) {
                $kunci['a:' . $a['id']] = true;
            }
        }

        return $kunci;
    }

    /**
     * Jalankan `$kerja` dalam satu transaksi (pola `HasilLomba`, #129).
     *
     * @template T
     *
     * @param callable(): T $kerja
     *
     * @return T
     */
    private function transaksi(callable $kerja): mixed
    {
        $this->db->transBegin();

        try {
            $hasil = $kerja();
            $this->db->transCommit();

            return $hasil;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }
}
