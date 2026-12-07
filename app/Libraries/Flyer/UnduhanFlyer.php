<?php

namespace App\Libraries\Flyer;

use App\Libraries\Hasil\CaraStart;
use App\Libraries\Hasil\HasilLomba;
use App\Libraries\Hasil\JadwalPertandingan;
use App\Libraries\Hasil\Klasemen;
use App\Libraries\Hasil\MetodeKlasemen;
use App\Libraries\Hasil\SeriLintasan;
use App\Libraries\Hasil\UnduhanJadwal;
use App\Libraries\Istilah;

/**
 * Flyer JPG dari basis data (F14-07, K242, K251): jadwal per hari, hasil
 * final per nomor, juara umum per kelompok umur, dan daftar start per heat.
 * Hasilnya `BerkasFlyer` (JPG, atau ZIP bila lebih dari satu gambar).
 *
 * - Hasil hanya untuk nomor yang sudah terbit, dari babak Final yang sudah
 *   berisi peringkat atau prestasi.
 * - Juara umum hanya menghitung nomor yang sudah terbit, seperti klasemen
 *   publik, karena flyer untuk media sosial.
 * - Daftar start hanya untuk babak yang daftar heat-nya sudah dikunci.
 *   Sebutan mengikuti cara start (F15-11, K272): Heat dan Lintasan, Kelompok
 *   dan Urutan (start bersama beberapa kelompok), atau satu daftar Urutan
 *   (start bersama satu kelompok, lapangan).
 * - Nama nomor, KU, nama babak, judul heat atau kelompok, label lintasan,
 *   "HASIL FINAL", dan kode keterangan memakai label web Pengaturan >
 *   Istilah (F15-22). Nama berkas tetap memakai nama tersimpan.
 * - Jadwal publik (`jadwalPublik()`) disimpan di `writable/cache/flyer/`
 *   dengan kunci isi jadwal, jadi unduhan berulang tidak menggambar ulang.
 *
 *     $berkas = (new UnduhanFlyer())->hasil(12);   // FlyerDitolak bila belum terbit
 *     return $berkas->tanggapan($this->response);
 */
final class UnduhanFlyer
{
    /**
     * Naikkan bila tata letak flyer berubah, supaya tembolok jadwal publik dibuat ulang.
     */
    public const VERSI = 1;

    /**
     * Folder tembolok jadwal publik.
     */
    public static function folderTembolok(): string
    {
        return WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'flyer' . DIRECTORY_SEPARATOR;
    }

    /**
     * Flyer jadwal satu hari, atau `null` bila hari itu tidak punya babak
     * maupun butir jadwal.
     */
    public function jadwal(string $tanggal): ?BerkasFlyer
    {
        $data = $this->dataJadwal($tanggal);

        return $data === null ? null : BerkasFlyer::dariGambar($data['dasar'], FlyerJadwal::gambar($data['baris'], $data['hari'], $data['acara'], $data['tempat']));
    }

    /**
     * Flyer jadwal untuk halaman publik: sama dengan `jadwal()`, disimpan
     * sementara di `writable/cache/flyer/` dengan kunci isi jadwal. Berkas
     * lama hari itu dihapus saat isi jadwal berubah.
     */
    public function jadwalPublik(string $tanggal): ?BerkasFlyer
    {
        $data = $this->dataJadwal($tanggal);

        if ($data === null) {
            return null;
        }

        $folder = self::folderTembolok();
        // Judul kolom ikut kunci: Pengaturan > Istilah yang berubah membuat gambar baru (F15-22).
        $judul  = array_map(FlyerJadwal::judulKolom(...), ['jk', 'ku']);
        $kunci  = hash('sha256', json_encode([self::VERSI, $data, $judul, @filemtime(FCPATH . 'aset/gambar/flyer/' . FlyerJadwal::LATAR)], JSON_THROW_ON_ERROR));
        $awalan = 'jadwal-' . preg_replace('/\D/', '', $tanggal) . '-';

        foreach (['jpg' => BerkasFlyer::JPG, 'zip' => BerkasFlyer::ZIP] as $akhiran => $jenis) {
            $jalur = $folder . $awalan . $kunci . '.' . $akhiran;

            if (is_file($jalur)) {
                return new BerkasFlyer($data['dasar'] . '.' . $akhiran, $jenis, (string) file_get_contents($jalur));
            }
        }

        $berkas = BerkasFlyer::dariGambar($data['dasar'], FlyerJadwal::gambar($data['baris'], $data['hari'], $data['acara'], $data['tempat']));

        if (is_dir($folder) || @mkdir($folder, 0775, true)) {
            foreach (glob($folder . $awalan . '*') ?: [] as $lama) {
                @unlink($lama);
            }

            $jalur     = $folder . $awalan . $kunci . '.' . ($berkas->jenis === BerkasFlyer::ZIP ? 'zip' : 'jpg');
            $sementara = $jalur . '.' . bin2hex(random_bytes(4));

            if (@file_put_contents($sementara, $berkas->isi) !== false) {
                @rename($sementara, $jalur);
            }
        }

        return $berkas;
    }

    /**
     * Flyer hasil final satu nomor.
     *
     * @throws FlyerDitolak nomor tidak ada, belum terbit, atau Final belum berisi hasil
     */
    public function hasil(int $nomorId): BerkasFlyer
    {
        $hasil = new HasilLomba();
        $nomor = $hasil->nomor($nomorId) ?? throw new FlyerDitolak('Nomor lomba tidak ditemukan.');

        if ($nomor['terbit_pada'] === null) {
            throw new FlyerDitolak('Flyer hasil hanya untuk nomor yang sudah terbit. Terbitkan hasil ' . $nomor['nama'] . ' ' . $nomor['kelompok_umur'] . ' dulu.');
        }

        $final = null;

        foreach ($hasil->semuaBabak($nomor) as $b) {
            if ($b['final']) {
                $final = $b;
            }
        }

        $isi = $final === null ? [] : array_values(array_filter($final['hasil'], static fn (array $h): bool => $h['peringkat'] !== null || $h['prestasi'] !== null || $h['keterangan'] !== null));

        if ($isi === []) {
            throw new FlyerDitolak('Babak Final ' . $nomor['nama'] . ' ' . $nomor['kelompok_umur'] . ' belum berisi hasil. Isi hasilnya dulu.');
        }

        $beregu = $nomor['jenis'] === 'beregu';
        $baris  = array_map(static fn (array $h): array => [
            'kiri'     => $h['peringkat'] === null ? '–' : $h['peringkat'] . '.',
            'bib'      => $beregu ? null : (string) ($h['nomor_dada'] ?? '–'),
            'nama'     => (string) $h['nama'],
            'sekolah'  => $beregu ? implode(', ', $h['anggota']) : (string) $h['sekolah'],
            'prestasi' => $h['prestasi_teks'] !== '' ? $h['prestasi_teks'] : Istilah::kode((string) ($h['keterangan'] ?? '')),
        ], $isi);

        $jadwal = (new JadwalPertandingan())->babak((int) $final['id']);
        $label  = Istilah::nomor($nomor);
        $jpg    = FlyerHasil::gambar([
            'kecil'      => 'HASIL ' . mb_strtoupper(Istilah::web('final')),
            'judul'      => $label['nama'] . ' ' . $label['kelompok_umur'],
            'keterangan' => [IdentitasAcara::namaSeri(), IdentitasAcara::hariTempat($jadwal['tanggal'] ?? null)],
            'kategori'   => $nomor['kategori'],
            'label_kiri' => null,
            'prestasi'   => true,
        ], $baris);

        return BerkasFlyer::dariGambar(self::dasar('Hasil', $nomor['kelompok_umur'] . ' ' . $nomor['nama']), $jpg);
    }

    /**
     * Flyer juara umum: satu klasemen (`$kunci`, misalnya `ku-3`) atau semua
     * klasemen kelompok umur, dari nomor yang sudah terbit.
     *
     * @throws FlyerDitolak belum ada juara, atau kunci tidak dikenal
     */
    public function klasemen(?string $kunci = null): BerkasFlyer
    {
        $semua = (new HasilLomba())->klasemen(true);

        if ($kunci !== null) {
            $semua = isset($semua[$kunci]) ? [$kunci => $semua[$kunci]] : [];
        }

        $semua = array_filter($semua, static fn (array $k): bool => $k['baris'] !== []);

        if ($semua === []) {
            throw new FlyerDitolak('Belum ada juara dari nomor yang sudah terbit. Terbitkan hasil Final dulu di Hasil lomba.');
        }

        $poin   = MetodeKlasemen::metode() === Klasemen::POIN;
        $acara  = IdentitasAcara::namaSeri();
        $jpg    = [];
        $bagian = [];

        foreach ($semua as $k) {
            $gambar = FlyerMedali::gambar($k['label'], $k['baris'], $poin, $acara);

            foreach ($gambar as $i => $isi) {
                $jpg[]    = $isi;
                $bagian[] = self::rapat($k['label']) . (count($gambar) > 1 ? '_' . ($i + 1) : '');
            }
        }

        $satu = count($semua) === 1 ? reset($semua)['label'] : '';

        return BerkasFlyer::dariGambar(self::dasar('JuaraUmum', $satu), $jpg, $bagian);
    }

    /**
     * Flyer daftar start satu babak: satu gambar per heat atau kelompok
     * (yang lebih dari 8 peserta dipecah), atau satu daftar untuk start
     * bersama tanpa kelompok dan lapangan.
     *
     * @throws FlyerDitolak babak tidak ada, belum dibagi, atau belum dikunci
     */
    public function heat(int $babakId): BerkasFlyer
    {
        $seri  = new SeriLintasan();
        $babak = $seri->babak($babakId) ?? throw new FlyerDitolak('Babak tidak ditemukan.');
        $nomor = $babak['nomor'];

        if (! $babak['dikunci']) {
            throw new FlyerDitolak('Flyer daftar start hanya untuk daftar heat yang sudah dikunci. Kunci daftar heat ' . $babak['nama'] . ' dulu.');
        }

        $perSeri = SeriLintasan::perSeri($seri->peserta($babak));
        unset($perSeri[0]);

        if ($perSeri === []) {
            throw new FlyerDitolak('Babak ' . $babak['nama'] . ' belum dibagi ke heat.');
        }

        $cara     = $babak['aturan']['cara_start'];
        $kolom    = $babak['kolom'];
        $label    = Istilah::nomor($nomor);
        $beregu   = $nomor['jenis'] === 'beregu';
        $jamSeri  = JadwalPertandingan::bacaJamSeri(db_connect()->table('babak')->select('jam_seri')->where('id', $babakId)->get()->getRow()?->jam_seri);
        $jpg      = [];
        $bagian   = [];

        foreach ($perSeri as $nomorSeri => $peserta) {
            $hariTempat = IdentitasAcara::bagianHariTempat($babak['tanggal']);
            $jam        = $jamSeri[$nomorSeri] ?? $babak['jam'];

            if ($babak['tanggal'] !== null && $jam !== null) {
                $hariTempat[0] .= ' · ' . jam_id($jam);
            }

            $gambar = FlyerHasil::gambar([
                'kecil'      => 'Daftar start ' . Istilah::babak((string) $babak['nama']) . ' · ' . CaraStart::judulSeri($cara, $kolom, $nomorSeri),
                'judul'      => $label['nama'] . ' ' . $label['kelompok_umur'],
                'keterangan' => [IdentitasAcara::namaSeri(), implode(' | ', $hariTempat)],
                'kategori'   => $nomor['kategori'],
                'label_kiri' => CaraStart::label($kolom['tempat']),
                'prestasi'   => false,
            ], array_map(static fn (array $p): array => [
                'kiri'    => $p['lintasan'] === null ? '–' : (string) $p['lintasan'],
                'bib'     => $beregu ? null : (string) ($p['nomor_dada'] ?? '–'),
                'nama'    => (string) $p['nama'],
                'sekolah' => $beregu ? implode(', ', $p['anggota']) : (string) $p['sekolah'],
            ], $peserta));

            foreach ($gambar as $i => $isi) {
                $jpg[]    = $isi;
                $bagian[] = ($kolom['seri'] === null ? 'Daftar' : $kolom['seri'] . $nomorSeri) . (count($gambar) > 1 ? '_' . ($i + 1) : '');
            }
        }

        $dasar = self::dasar('Start', $nomor['kelompok_umur'] . ' ' . $nomor['nama'] . ' ' . $babak['nama']);

        // Satu gambar: nama berkas tetap menyebut heat-nya.
        return count($jpg) === 1 ? BerkasFlyer::dariGambar($dasar . '_' . $bagian[0], $jpg) : BerkasFlyer::dariGambar($dasar, $jpg, $bagian);
    }

    /**
     * Data flyer jadwal satu hari (juga kunci tembolok).
     *
     * @return array{dasar: string, baris: list<array<string, string>>, hari: string, acara: string, tempat: string}|null
     */
    private function dataJadwal(string $tanggal): ?array
    {
        $unduhan = UnduhanJadwal::untukHari($tanggal);

        if ($unduhan === null) {
            return null;
        }

        return [
            'dasar'  => self::dasar('Jadwal', (string) preg_replace('/\D/', '', $tanggal)),
            'baris'  => FlyerJadwal::baris($unduhan->grup()),
            'hari'   => JadwalPertandingan::namaHari($tanggal),
            'acara'  => IdentitasAcara::namaSeri(),
            'tempat' => IdentitasAcara::tempat(),
        ];
    }

    private static function dasar(string $jenis, string $bagian): string
    {
        return substr(IdentitasAcara::namaBerkas($jenis, $bagian, 'x'), 0, -2);
    }

    private static function rapat(string $teks): string
    {
        return (string) preg_replace('/[^A-Za-z0-9]+/', '', $teks);
    }
}
