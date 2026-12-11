<?php

namespace App\Libraries\Panel;

use App\Controllers\Admin\Pengaturan\BerandaPengaturanController;
use App\Libraries\BukaTutupPendaftaran;
use App\Libraries\DataKelengkapan;
use App\Libraries\Istilah;
use App\Libraries\SesiAdmin;
use CodeIgniter\I18n\Time;
use Throwable;

/**
 * Menu panel admin, satu-satunya tempat butir menu ditulis (F9-14, F10-03,
 * F15-37).
 *
 * Dipakai `tata_letak/_menu_admin_tw.php` dan `tata_letak/admin_tw.php`.
 *
 * Bentuk menu (K305 butir 1 dan 2, F15-37): sidebar terang sekitar 15 butir
 * menurut tahap acara. Dasbor; Hari lomba: Jadwal pertandingan, Heat dan
 * lintasan, Buku Acara, Juri dan wasit, Daftar ulang, BIB; Hasil: Hasil lomba, Rekap juara, Buku Lomba,
 * Videotron, Laporan akhir; Pendaftaran: Pendaftaran, Atlet, Sekolah, Rekap;
 * Situs: Konten halaman publik; di bagian bawah sidebar Pengaturan
 * (`KELOMPOK_BAWAH`). Selama pendaftaran belum ditutup kelompok Pendaftaran
 * di atas Hari lomba dan Hasil; setelah ditutup sebaliknya
 * (`kelompok($hariLombaDulu)`, `hariLombaDulu()`).
 *
 * Halaman sejenis digabung menjadi satu butir:
 * - `tab`: halaman anggota yang tampil sebagai baris tab yang sama di atas isi
 *   setiap anggotanya (`tata_letak/admin_tw.php`, `komponen('tab')`). Tab
 *   pertama adalah halaman butir itu sendiri. Alamat halaman tidak berubah.
 * - `anak`: halaman anggota tanpa baris tab (Pengecekan di bawah Dasbor;
 *   halaman Pengaturan yang punya pil navigasinya sendiri,
 *   `admin/pengaturan/_navigasi`).
 * Butir menyala untuk semua anggotanya; anggota ikut dicari `cari-menu.js`
 * (tautan tersembunyi di sidebar, `data-menu-anak`).
 *
 * Menu bawah ponsel: butir bertanda `bawah`, tepat 5 butir: Dasbor,
 * Pendaftaran, Atlet, Rekap, Pengaturan (K174 butir 3, K157).
 *
 * Akun juri (F11-16, K181) hanya mendapat kelompok Juri: Lembar juri dan
 * Akun; akun wasit (K223) kelompok Wasit: Isian wasit dan Akun. Keduanya
 * juga di menu bawah (lihat `AdminFilter`).
 *
 * Butir: `label`, `ikon` (nama ikon Lucide), `alamat`, pilihan `label_pendek`
 * (menu bawah), `bawah`, `aktif_juga` (alamat lain yang ikut menandai
 * butir), `tab` dan `anak` (daftar `label`, `alamat`, pilihan `pendek` untuk
 * label tab di ponsel dan `aktif_juga`; pola `*` boleh, misalnya
 * `admin/rekap/*`; tab juga tampil di alamat `aktif_juga`). Halaman baru
 * cukup ditambahkan sebagai butir atau tab di sini; halaman pengaturan baru
 * cukup ditulis di `BerandaPengaturanController::daftarHalaman()`. Ikon
 * barunya ditulis juga di penanda `ikon-sprite` di bawah lalu `npm run bangun`.
 *
 * ikon-sprite: layout-dashboard calendar-clock list-ordered clipboard-pen check tag book-open-check
 * ikon-sprite: trophy monitor-play file-text book-open inbox users landmark chart-column globe settings medal
 * ikon-sprite: notebook-pen user-cog external-link log-out panel-left menu
 */
final class MenuAdmin
{
    /**
     * Kelompok yang tampil di bagian bawah sidebar, di atas kartu akun.
     */
    public const KELOMPOK_BAWAH = 'Pengaturan';

    /**
     * Butir menu per kelompok, urut seperti di sidebar.
     *
     * @param bool $hariLombaDulu Hari lomba dan Hasil di atas Pendaftaran (setelah pendaftaran ditutup).
     *
     * @return array<string, list<array{label: string, ikon: string, alamat: string, label_pendek?: string, bawah?: bool, aktif_juga?: list<string>, tab?: list<array{label: string, alamat: string, pendek?: string, aktif_juga?: list<string>}>, anak?: list<array{label: string, alamat: string, aktif_juga?: list<string>}>}>>
     */
    public static function kelompok(bool $hariLombaDulu = false): array
    {
        if (SesiAdmin::terbatas()) {
            return self::kelompokTerbatas();
        }

        $dasbor = [
            // Pengecekan (K102) anggota Dasbor tanpa baris tab.
            ['label' => 'Dasbor', 'ikon' => 'layout-dashboard', 'alamat' => 'admin/dasbor', 'bawah' => true, 'anak' => [
                ['label' => 'Pengecekan', 'alamat' => 'admin/pengecekan'],
            ]],
        ];

        $hariLomba = [
            // Jadwal pertandingan (F9-07), heat dan lintasan (F9-08).
            ['label' => 'Jadwal pertandingan', 'ikon' => 'calendar-clock', 'alamat' => 'admin/jadwal-pertandingan'],
            ['label' => 'Heat dan lintasan', 'ikon' => 'list-ordered', 'alamat' => 'admin/seri'],
            // Buku Acara per hari, satu atau beberapa hari, bisa ramping (F17-36, K362).
            ['label' => 'Buku Acara', 'ikon' => 'book-open-check', 'alamat' => 'admin/buku-acara'],
            // Lembar juri (F9-09), isian wasit (F13-02, K223), rekap juara per UPP (F15-17, K276; sebutan dari Istilah, K321).
            ['label' => 'Juri dan wasit', 'ikon' => 'clipboard-pen', 'alamat' => 'admin/juri', 'tab' => [
                ['label' => 'Lembar juri', 'alamat' => 'admin/juri'],
                ['label' => 'Isian wasit', 'alamat' => 'admin/wasit'],
                ['label' => 'Rekap ' . Istilah::web('upp'), 'alamat' => 'admin/rekap-upp'],
            ]],
            // Daftar ulang seperti daftar hadir saat ofisial mengambil BIB (F12-01, K195).
            ['label' => 'Daftar ulang', 'ikon' => 'check', 'alamat' => 'admin/daftar-ulang', 'tab' => [
                ['label' => 'Daftar ulang', 'alamat' => 'admin/daftar-ulang'],
                ['label' => 'Rekap kehadiran', 'pendek' => 'Rekap', 'alamat' => 'admin/daftar-ulang/rekap', 'aktif_juga' => ['admin/daftar-ulang/rekap/atlet']],
                ['label' => 'Daftar peserta', 'pendek' => 'Peserta', 'alamat' => 'admin/daftar-peserta'],
            ]],
            // Cetak BIB, BIB khusus (K268), cadangan dan ganti atlet (F14-17, K256), urutkan BIB (K111).
            ['label' => 'BIB', 'ikon' => 'tag', 'alamat' => 'admin/nomor-atlet/cetak', 'tab' => [
                ['label' => 'Cetak BIB', 'pendek' => 'Cetak', 'alamat' => 'admin/nomor-atlet/cetak', 'aktif_juga' => ['admin/nomor-atlet']],
                ['label' => 'BIB khusus', 'pendek' => 'Khusus', 'alamat' => 'admin/bib-khusus'],
                ['label' => 'Cadangan dan pengganti', 'pendek' => 'Cadangan', 'alamat' => 'admin/cadangan-pengganti', 'aktif_juga' => ['admin/cadangan-pengganti/regu', 'admin/cadangan-pengganti/ganti-atlet']],
                ['label' => 'Urutkan BIB', 'pendek' => 'Urutkan', 'alamat' => 'admin/atlet/nomor-dada'],
            ]],
        ];

        $hasil = [
            // Hasil lomba (F8-04), klasemen (F8-05), rekor (F11-06), Pengecekan Trilomba (F17-09).
            ['label' => 'Hasil lomba', 'ikon' => 'trophy', 'alamat' => 'admin/hasil', 'tab' => [
                ['label' => 'Hasil', 'alamat' => 'admin/hasil'],
                ['label' => 'Klasemen', 'alamat' => 'admin/klasemen'],
                ['label' => 'Rekor', 'alamat' => 'admin/rekor'],
                ['label' => 'Pengecekan Trilomba', 'pendek' => 'Trilomba', 'alamat' => 'admin/hasil/trilomba'],
            ]],
            // Rekap juara 1–3 per kelompok klasemen, nama bisa diubah (F17-47, K375);
            // tab Per sekolah: perolehan medali tiap sekolah (F17-56, K385);
            // tab Juara umum: tiga besar tiap klasemen (K405).
            ['label' => 'Rekap juara', 'ikon' => 'medal', 'alamat' => 'admin/rekap-juara', 'tab' => [
                ['label' => 'Per nomor', 'alamat' => 'admin/rekap-juara'],
                ['label' => 'Per sekolah', 'alamat' => 'admin/rekap-juara/sekolah'],
                ['label' => 'Juara umum', 'alamat' => 'admin/rekap-juara/juara-umum'],
            ]],
            // Buku Lomba: hasil per hari, satu atau beberapa hari (F17-32, K358).
            ['label' => 'Buku Lomba', 'ikon' => 'book-open', 'alamat' => 'admin/buku-lomba'],
            // Papan videotron (F9-13); halamannya di bawah Pengaturan.
            ['label' => 'Videotron', 'ikon' => 'monitor-play', 'alamat' => 'admin/pengaturan/videotron'],
            // Laporan akhir panitia dan sakelar halaman Ringkasan publik (F15-02, K260 butir 3).
            ['label' => 'Laporan akhir', 'ikon' => 'file-text', 'alamat' => 'admin/laporan-akhir'],
        ];

        $pendaftaran = [
            // Pendaftaran susulan (F14-18, K258); riwayat semua tindakan admin (F12-07, K203).
            ['label' => 'Pendaftaran', 'ikon' => 'inbox', 'alamat' => 'admin/pendaftaran', 'bawah' => true, 'tab' => [
                ['label' => 'Semua', 'alamat' => 'admin/pendaftaran'],
                ['label' => 'Susulan', 'alamat' => 'admin/pendaftaran-susulan'],
                ['label' => 'Riwayat', 'alamat' => 'admin/riwayat'],
            ]],
            // Atlet yang ditolak panitia, terpisah dari atlet terdaftar (K117).
            ['label' => 'Atlet', 'ikon' => 'users', 'alamat' => 'admin/atlet', 'bawah' => true, 'tab' => [
                ['label' => 'Atlet', 'alamat' => 'admin/atlet'],
                ['label' => 'Ditolak', 'alamat' => 'admin/atlet-ditolak'],
            ]],
            // Data sekolah (K97).
            ['label' => 'Sekolah', 'ikon' => 'landmark', 'alamat' => 'admin/sekolah', 'tab' => [
                ['label' => 'Sekolah', 'alamat' => 'admin/sekolah'],
                ['label' => 'Usulan', 'alamat' => 'admin/sekolah/usulan'],
                ['label' => 'Nama desa', 'alamat' => 'admin/sekolah/nama-desa'],
            ]],
            // Sekolah per KU (F14-12, K249) dan Analitik (F13-13).
            ['label' => 'Rekap', 'ikon' => 'chart-column', 'alamat' => 'admin/rekap', 'bawah' => true, 'tab' => [
                ['label' => 'Rekap', 'alamat' => 'admin/rekap', 'aktif_juga' => ['admin/rekap/*']],
                ['label' => 'Sekolah per KU', 'pendek' => 'Per KU', 'alamat' => 'admin/sekolah-per-ku'],
                ['label' => 'Analitik', 'alamat' => 'admin/analitik'],
            ]],
        ];

        $situs = [
            // Isi halaman publik (F2-05, F2-07, F9-04, F9-06) dan Notifikasi (F12-05, K201).
            ['label' => 'Konten halaman publik', 'label_pendek' => 'Konten', 'ikon' => 'globe', 'alamat' => 'admin/pengaturan/halaman-depan', 'tab' => [
                ['label' => 'Halaman depan', 'alamat' => 'admin/pengaturan/halaman-depan'],
                ['label' => 'Bantuan', 'alamat' => 'admin/pengaturan/bantuan'],
                ['label' => 'Galeri', 'alamat' => 'admin/pengaturan/galeri'],
                ['label' => 'Unduhan', 'alamat' => 'admin/pengaturan/unduhan'],
                ['label' => 'Notifikasi', 'alamat' => 'admin/notifikasi'],
            ]],
        ];

        $kelompok = $hariLombaDulu
            ? ['Dasbor' => $dasbor, 'Hari lomba' => $hariLomba, 'Hasil' => $hasil, 'Pendaftaran' => $pendaftaran, 'Situs' => $situs]
            : ['Dasbor' => $dasbor, 'Pendaftaran' => $pendaftaran, 'Hari lomba' => $hariLomba, 'Hasil' => $hasil, 'Situs' => $situs];

        return $kelompok + [
            // Semua halaman pengaturan dan Akun yang belum menjadi butir atau tab lain (F10-03).
            self::KELOMPOK_BAWAH => [
                ['label' => 'Pengaturan', 'ikon' => 'settings', 'alamat' => 'admin/pengaturan', 'bawah' => true, 'anak' => self::anakPengaturan($kelompok)],
            ],
        ];
    }

    /**
     * Apakah kelompok Hari lomba dan Hasil naik di atas Pendaftaran: setelah
     * pendaftaran ditutup, termasuk mode arsip (K305 butir 2).
     */
    public static function hariLombaDulu(): bool
    {
        if (SesiAdmin::terbatas()) {
            return false;
        }

        try {
            return (new DataKelengkapan())->bukaTutup()->keadaan() === BukaTutupPendaftaran::DITUTUP;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Angka kecil di kanan butir sidebar (K305 butir 1), alamat butir =>
     * jumlah, hanya yang lebih dari nol: Juri dan wasit = babak hari ini yang
     * hasilnya belum diisi; Hasil lomba = nomor yang hasilnya sudah diisi
     * tetapi belum diterbitkan.
     *
     * @return array<string, array{jumlah: int, keterangan: string}>
     */
    public static function angka(): array
    {
        if (SesiAdmin::terbatas()) {
            return [];
        }

        try {
            $db      = db_connect();
            $terisi  = '(h.prestasi IS NOT NULL OR h.keterangan IS NOT NULL)';
            $hariIni = Time::now(config('App')->appTimezone)->format('Y-m-d');

            $babak = (int) $db->table('babak b')
                ->join('nomor_lomba nl', 'nl.id = b.nomor_lomba_id')
                ->where('nl.tidak_dilombakan', 0)
                ->where('b.tanggal', $hariIni)
                ->where("NOT EXISTS (SELECT 1 FROM {$db->prefixTable('hasil')} h WHERE h.babak_id = b.id AND {$terisi})", null, false)
                ->countAllResults();

            $nomor = (int) ($db->table('nomor_lomba nl')
                ->select('COUNT(DISTINCT nl.id) AS jumlah')
                ->join('babak b', 'b.nomor_lomba_id = nl.id')
                ->join('hasil h', 'h.babak_id = b.id')
                ->where('nl.tidak_dilombakan', 0)
                ->where('nl.hasil_terbit_pada', null)
                ->where($terisi, null, false)
                ->get()->getRowArray()['jumlah'] ?? 0);
        } catch (Throwable) {
            return [];
        }

        return array_filter([
            'admin/juri'  => ['jumlah' => $babak, 'keterangan' => $babak . ' babak hari ini belum ada hasilnya'],
            'admin/hasil' => ['jumlah' => $nomor, 'keterangan' => $nomor . ' nomor menunggu diterbitkan'],
        ], static fn (array $satu): bool => $satu['jumlah'] > 0);
    }

    /**
     * Menu akun juri atau wasit: hanya halaman yang boleh dibukanya.
     *
     * @return array<string, list<array{label: string, ikon: string, alamat: string, bawah: bool}>>
     */
    private static function kelompokTerbatas(): array
    {
        $halaman = SesiAdmin::wasit()
            ? ['Wasit', ['label' => 'Isian wasit', 'ikon' => 'notebook-pen', 'alamat' => 'admin/wasit', 'bawah' => true]]
            : ['Juri', ['label' => 'Lembar juri', 'ikon' => 'clipboard-pen', 'alamat' => 'admin/juri', 'bawah' => true]];

        return [
            $halaman[0] => [
                $halaman[1],
                ['label' => 'Akun', 'ikon' => 'user-cog', 'alamat' => 'admin/akun', 'bawah' => true],
            ],
        ];
    }

    /**
     * Halaman dari `BerandaPengaturanController::daftarHalaman()` yang belum
     * menjadi butir atau tab di kelompok lain, supaya satu halaman hanya
     * milik satu butir. Halaman pengaturan baru otomatis masuk ke sini.
     *
     * @param array<string, list<array<string, mixed>>> $kelompok
     *
     * @return list<array{label: string, alamat: string}>
     */
    private static function anakPengaturan(array $kelompok): array
    {
        $sudahAda = [];

        foreach (array_merge(...array_values($kelompok)) as $butir) {
            $sudahAda = [...$sudahAda, $butir['alamat'], ...array_column(self::anggota($butir), 'alamat')];
        }

        $anak = [];

        foreach (BerandaPengaturanController::daftarHalaman() as $halaman) {
            if (! in_array($halaman['alamat'], $sudahAda, true)) {
                $anak[] = ['label' => $halaman['label'], 'alamat' => $halaman['alamat']];
            }
        }

        return $anak;
    }

    /**
     * Halaman anggota butir: tab lalu anak.
     *
     * @param array<string, mixed> $butir
     *
     * @return list<array{label: string, alamat: string, pendek?: string, aktif_juga?: list<string>}>
     */
    public static function anggota(array $butir): array
    {
        return [...($butir['tab'] ?? []), ...($butir['anak'] ?? [])];
    }

    /**
     * Semua butir menu dalam satu daftar datar, urut seperti `kelompok()`.
     *
     * @return list<array<string, mixed>>
     */
    public static function semuaButir(): array
    {
        return array_merge(...array_values(self::kelompok()));
    }

    /**
     * Butir menu bawah ponsel bertanda `bawah` (susunan K174 butir 3, gaya
     * butir aktif K133): Dasbor, Pendaftaran, Atlet, Rekap, Pengaturan.
     *
     * @return list<array<string, mixed>>
     */
    public static function bawah(): array
    {
        return array_values(array_filter(self::semuaButir(), static fn (array $butir): bool => ! empty($butir['bawah'])));
    }

    /**
     * Apakah butir ini, atau salah satu anggotanya, sedang aktif.
     *
     * @param array<string, mixed> $butir
     */
    public static function memuat(array $butir, ?string $aktif): bool
    {
        return $aktif !== null && in_array($aktif, [$butir['alamat'], ...array_column(self::anggota($butir), 'alamat')], true);
    }

    /**
     * Apakah butir menu bawah ini sedang aktif: sama dengan sidebar, jadi
     * menu bawah menaut ke butir yang setara (K157, F15-37).
     *
     * @param array<string, mixed> $butir
     */
    public static function aktifDiBawah(array $butir, ?string $aktif): bool
    {
        return self::memuat($butir, $aktif);
    }

    /**
     * Alamat halaman menu (butir, tab, atau anak) yang sedang aktif, atau null.
     *
     * Di rincian pendaftaran dan turunannya, halaman aktif mengikuti asal
     * halamannya (`AsalRincian`, K117). Selain itu dipilih halaman yang
     * alamatnya (atau salah satu `aktif_juga`) sama dengan alamat sekarang
     * atau induknya; bila beberapa cocok, yang alamatnya paling panjang
     * menang, jadi `admin/pengaturan/galeri` menandai Galeri (Konten), bukan
     * Pengaturan, dan `admin/atlet/nomor-dada` menandai Urutkan BIB, bukan
     * Atlet.
     */
    public static function alamatAktif(): ?string
    {
        $asal = AsalRincian::menuAktif();

        if ($asal !== null) {
            return $asal;
        }

        $terbaik = null;
        $panjang = -1;

        foreach (self::semuaHalaman() as $halaman) {
            foreach ([$halaman['alamat'], ...($halaman['aktif_juga'] ?? [])] as $alamat) {
                if ((url_is($alamat) || url_is($alamat . '/*')) && strlen($alamat) > $panjang) {
                    $terbaik = $halaman['alamat'];
                    $panjang = strlen($alamat);
                }
            }
        }

        return $terbaik;
    }

    /**
     * Butir yang memuat halaman aktif, atau null.
     *
     * @return array<string, mixed>|null
     */
    public static function butirAktif(?string $aktif = null): ?array
    {
        $aktif ??= self::alamatAktif();

        foreach (self::semuaButir() as $butir) {
            if (self::memuat($butir, $aktif)) {
                return $butir;
            }
        }

        return null;
    }

    /**
     * Baris tab untuk halaman ini (F15-37): butir yang aktif dan tab-tabnya
     * dengan tab sekarang ditandai, atau null bila butirnya tidak bertab
     * atau halaman ini bukan halaman tab itu sendiri (misalnya rincian atau
     * formulir ubah, yang cukup memakai jejak).
     *
     * @return array{butir: array<string, mixed>, tab: list<array{label: string, alamat: string, pendek?: string, aktif: bool}>}|null
     */
    public static function barisTab(): ?array
    {
        $butir = self::butirAktif();

        if ($butir === null || empty($butir['tab'])) {
            return null;
        }

        $ada = false;
        $tab = [];

        foreach ($butir['tab'] as $satu) {
            $kini = false;

            foreach ([$satu['alamat'], ...($satu['aktif_juga'] ?? [])] as $alamat) {
                $kini = $kini || url_is($alamat);
            }

            $ada   = $ada || $kini;
            $tab[] = $satu + ['aktif' => $kini];
        }

        return $ada ? ['butir' => $butir, 'tab' => $tab] : null;
    }

    /**
     * Jejak navigasi bawaan untuk halaman yang tidak menulis jejaknya
     * sendiri (F10-03, F15-37), untuk `admin/_jejak_tw`: butir menu yang
     * aktif, tab atau anak yang aktif (bila bukan halaman butir itu
     * sendiri), lalu judul halaman. Bila halaman ini halaman menu itu
     * sendiri, butir terakhir memakai label menu, bukan judul halaman.
     * Contoh: `admin/pengaturan/jadwal/3/ubah` menjadi Pengaturan › Agenda ›
     * Ubah Agenda; `admin/klasemen` menjadi Hasil lomba › Klasemen. Butir
     * "Dasbor" di depan ditambahkan `admin/_jejak_tw`.
     *
     * @param string $judul Judul halaman, teks biasa.
     *
     * @return list<array{label: string, alamat?: string}>
     */
    public static function jejak(string $judul): array
    {
        [$jejak, $kini] = self::rantaiMenu();

        if ($kini !== null && ! url_is($kini['alamat'])) {
            $jejak[] = $kini;
        } elseif ($kini !== null) {
            // Halaman menu itu sendiri: label menu, bukan judul halaman,
            // supaya jejak sama dengan sidebar dan tab (K174 butir 2).
            $judul = $kini['label'];
        }

        if ($judul !== '' && $jejak !== [] && mb_strtolower(end($jejak)['label']) === mb_strtolower($judul)) {
            array_pop($jejak);
        }

        if ($judul !== '') {
            $jejak[] = ['label' => $judul];
        }

        return $jejak;
    }

    /**
     * Rantai menu untuk jejak: butir (bila halaman aktif anggotanya) dan
     * halaman menu yang aktif (`kini`), atau `kini` null bila tidak ada.
     *
     * @return array{0: list<array{label: string, alamat: string}>, 1: array{label: string, alamat: string}|null}
     */
    private static function rantaiMenu(): array
    {
        $aktif = self::alamatAktif();
        $butir = self::butirAktif($aktif);

        if ($butir === null) {
            return [[], null];
        }

        $kini = ['label' => $butir['label'], 'alamat' => $butir['alamat']];

        if ($aktif === $butir['alamat']) {
            return [[], $kini];
        }

        foreach (self::anggota($butir) as $satu) {
            if ($satu['alamat'] === $aktif) {
                return [[$kini], ['label' => $satu['label'], 'alamat' => $satu['alamat']]];
            }
        }

        return [[], $kini];
    }

    /**
     * Semua butir dan anggotanya dalam satu daftar datar.
     *
     * @return list<array{label: string, alamat: string, aktif_juga?: list<string>}>
     */
    private static function semuaHalaman(): array
    {
        $semua = [];

        foreach (self::semuaButir() as $butir) {
            $semua = [...$semua, $butir, ...self::anggota($butir)];
        }

        return $semua;
    }
}
