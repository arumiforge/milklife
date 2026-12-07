<?php

namespace App\Libraries\Panel\Ubah;

use App\Libraries\Panel\UbahPendaftaran;
use App\Libraries\Pendaftaran\BiayaPendaftaran;
use App\Libraries\Pendaftaran\FotoPenanggungJawab;
use App\Libraries\Pendaftaran\PemeriksaPendaftaran;
use App\Models\SekolahModel;

/**
 * Pemeriksaan kiriman Ubah pendaftaran dan rencana simpannya (bagian dari
 * `UbahPendaftaran`, F7-30):
 *
 * 1. `id` penanggung jawab dan atlet harus milik pendaftaran ini, sekali saja;
 *    foto baru harus terbaca. Setiap baris tersimpan harus ada di kiriman
 *    atau di daftar hapus (`hapus_pj`, `hapus_atlet`; F15-05, K270), tidak
 *    keduanya; baris yang tidak ikut terkirim membuat kiriman ditolak.
 * 2. `PemeriksaPendaftaran` dengan data "sudah ada" tanpa pendaftaran ini
 *    (NISN pendaftaran lain, regu tersimpan, induk dengan data nonaktif K98).
 * 3. Biaya (`BiayaUbah`) dan status (`StatusUbah`, K32).
 */
final class RencanaUbah
{
    /**
     * Isi `foto` pengganti untuk pemeriksa bila fotonya tidak dikirim ulang.
     */
    private const FOTO_ADA = 'ada';

    public function __construct(
        private readonly DataTersimpan $tersimpan,
        private readonly BiayaUbah $biaya,
    ) {
    }

    /**
     * Periksa kiriman terhadap data tersimpan dan susun rencana simpan.
     *
     * @param array<string, mixed> $lama
     * @param array<string, mixed> $kiriman
     *
     * @return array<string, mixed>
     */
    public function hitung(array $lama, array $kiriman, string $hariIni): array
    {
        $galat   = [];
        $pj      = MasukanUbah::daftar($kiriman['penanggung_jawab'] ?? null);
        $atlet   = MasukanUbah::daftar($kiriman['atlet'] ?? null);
        $idPj    = [];
        $idAtlet = [];
        $fotoIsi = [];

        $bebankan   = MasukanUbah::reguBebankan($kiriman);
        $hapusPj    = MasukanUbah::daftar($kiriman[UbahPendaftaran::KUNCI_HAPUS_PJ] ?? null);
        $hapusAtlet = MasukanUbah::daftar($kiriman[UbahPendaftaran::KUNCI_HAPUS_ATLET] ?? null);
        unset(
            $kiriman[PemeriksaPendaftaran::KUNCI_KONFIRMASI],
            $kiriman[PemeriksaPendaftaran::KUNCI_TURUN],
            $kiriman[UbahPendaftaran::KUNCI_BEBANKAN],
            $kiriman[UbahPendaftaran::KUNCI_HAPUS_PJ],
            $kiriman[UbahPendaftaran::KUNCI_HAPUS_ATLET],
        );

        foreach ($pj as $i => $orang) {
            $orang = is_array($orang) ? $orang : [];
            $id    = MasukanUbah::id($orang['id'] ?? null);
            $ke    = 'Ofisial ' . ($i + 1);

            if ($id !== null && (! isset($lama['penanggung_jawab'][$id]) || in_array($id, $idPj, true))) {
                $galat[] = ['jalur' => "penanggung_jawab.{$i}", 'pesan' => "{$ke}: data tersimpannya tidak dikenal. Muat ulang halaman ini, lalu ubah lagi."];
                $id      = null;
            }

            $idPj[$i]    = $id;
            $fotoIsi[$i] = null;
            $foto        = MasukanUbah::teks($orang['foto'] ?? null);

            if ($foto !== '') {
                $fotoIsi[$i] = FotoPenanggungJawab::baca($foto);

                if ($fotoIsi[$i] === null) {
                    $galat[] = ['jalur' => "penanggung_jawab.{$i}.foto", 'pesan' => "{$ke}: foto belum bisa dibaca. Pilih ulang fotonya."];
                }

                $orang['foto'] = self::FOTO_ADA;
            } else {
                $orang['foto'] = $id !== null && $this->tersimpan->adaFoto($lama['penanggung_jawab'][$id]['foto']) ? self::FOTO_ADA : '';
            }

            $pj[$i] = $orang;
        }

        foreach ($atlet as $i => $isian) {
            $isian = is_array($isian) ? $isian : [];
            $id    = MasukanUbah::id($isian['id'] ?? null);

            if ($id !== null && (! isset($lama['atlet'][$id]) || in_array($id, $idAtlet, true))) {
                $galat[] = ['jalur' => "atlet.{$i}", 'pesan' => 'Atlet ' . ($i + 1) . ': data tersimpannya tidak dikenal. Muat ulang halaman ini, lalu ubah lagi.'];
                $id      = null;
            }

            $idAtlet[$i] = $id;
        }

        // F15-05: hanya baris yang ditekan Hapus yang dihapus.
        $pjDihapus    = self::dihapus($hapusPj, $lama['penanggung_jawab'], $idPj, 'penanggung_jawab', UbahPendaftaran::KUNCI_HAPUS_PJ, $galat);
        $atletDihapus = self::dihapus($hapusAtlet, $lama['atlet'], $idAtlet, 'atlet', UbahPendaftaran::KUNCI_HAPUS_ATLET, $galat);

        $kiriman['penanggung_jawab'] = $pj;
        $kiriman['atlet']            = $atlet;

        $pendaftaranId = (int) $lama['pendaftaran']['id'];
        $npsn          = PemeriksaPendaftaran::npsnKiriman($kiriman);
        $ada           = [
            'referensi'      => $npsn !== null ? model(SekolahModel::class)->cariNpsn($npsn) : null,
            'nisn_terdaftar' => $this->tersimpan->nisnLain($pendaftaranId, PemeriksaPendaftaran::nisnKiriman($kiriman)),
            // Regu milik pendaftaran ini: boleh dipertahankan walau batas regu diturunkan,
            // dan boleh kurang inti (K105).
            'regu_tersimpan' => array_keys($lama['beregu']),
        ] + $this->tersimpan->dataSekolah($npsn, $pendaftaranId);

        // Nama tersimpan yang berbeda dari data sekolah (usulan pendaftar yang
        // belum diputuskan, K99, atau nama yang sengaja tidak diganti admin)
        // dipertahankan selama NPSN-nya tidak diubah.
        if ($npsn !== null && $npsn === ($lama['pendaftaran']['npsn'] ?? null) && is_array($ada['referensi'])) {
            $kiriman['sekolah']                = is_array($kiriman['sekolah'] ?? null) ? $kiriman['sekolah'] : [];
            $kiriman['sekolah']['nama_usulan'] = (string) $lama['pendaftaran']['nama_sekolah'];
        }

        // Kelompok umur dan nomor lomba yang sudah dimatikan tetap diterima
        // untuk atlet yang sudah memakainya (K98).
        [$induk, $simpanan] = $this->tersimpan->indukDenganSimpanan($lama);
        $periksa            = (new PemeriksaPendaftaran($induk, $ada, $hariIni, $simpanan, true))->periksa($kiriman, false);

        foreach ($periksa['galat'] as $g) {
            $galat[] = ['jalur' => $g['jalur'], 'pesan' => $g['pesan']];
        }

        $statusLama = (string) $lama['pendaftaran']['status'];
        $totalLama  = (int) $lama['pendaftaran']['total'];
        $rencana    = [
            'galat'             => $galat,
            'id_pendaftaran'    => (string) $lama['pendaftaran']['id_pendaftaran'],
            'perlu_setuju'      => false,
            'tersimpan'         => false,
            'status_lama'       => $statusLama,
            'status'            => $statusLama,
            'kembali_menunggu'  => false,
            'total_lama'        => $totalLama,
            'subtotal_individu' => (int) $lama['pendaftaran']['subtotal_individu'],
            'subtotal_beregu'   => (int) $lama['pendaftaran']['subtotal_beregu'],
            'total'             => $totalLama,
            'atlet_baru'        => count(array_filter($idAtlet, static fn (?int $id): bool => $id === null)),
            'atlet_dihapus'     => $atletDihapus,
            'pj_dihapus'        => $pjDihapus,
            'nomor_dada'        => [],
            'tim_dibebankan'    => [],
            'tim_ditinggalkan'  => [],
            'gabung'            => null,
        ];

        if ($galat !== []) {
            return $rencana;
        }

        $biaya                     = $this->biaya->terapkan($lama, $periksa['data'], $idAtlet, $bebankan, $pendaftaranId);
        $data                      = $biaya['data'];
        $rencana['tim_dibebankan'] = $biaya['tim_dibebankan'];

        if ($biaya['galat'] !== []) {
            return ['galat' => $biaya['galat']] + $rencana;
        }

        $rencana['tim_ditinggalkan'] = $biaya['tim_ditinggalkan'];

        foreach ($data['penanggung_jawab'] as $i => $orang) {
            $data['penanggung_jawab'][$i] = [
                'id'        => $idPj[$i],
                'nama'      => $orang['nama'],
                'nomor_wa'  => $orang['nomor_wa'],
                'foto_baru' => $fotoIsi[$i],
            ];
        }

        $total   = BiayaPendaftaran::hitung($biaya['individu'], $biaya['beregu']);
        $kembali = StatusUbah::kembaliMenunggu($statusLama, $total['total'], $totalLama);

        return [
            'status'           => $kembali ? 'menunggu' : $statusLama,
            'kembali_menunggu' => $kembali,
            'sekolah'          => $data['sekolah'],
            'penanggung_jawab' => $data['penanggung_jawab'],
            'atlet'            => $data['atlet'],
            'beregu'           => $data['beregu'],
        ] + $total + $rencana;
    }

    /**
     * Daftar hapus satu jenis baris (F15-05): id yang sah dihapus, dengan
     * namanya. Galat ditambahkan ke `$galat` untuk id yang bukan milik
     * pendaftaran ini (`$jalurHapus`), id yang tercatat dua kali, id yang
     * ikut terkirim sebagai baris, dan baris tersimpan yang tidak terkirim dan
     * tidak ada di daftar hapus (`$jalurBaris`).
     *
     * @param list<mixed>                       $daftar    Isi `hapus_pj` atau `hapus_atlet`.
     * @param array<int, array<string, mixed>> $tersimpan Baris tersimpan per id.
     * @param array<int, int|null>             $terkirim  Id baris di kiriman (`null` untuk baris baru).
     * @param list<array{jalur: string, pesan: string}> $galat
     *
     * @return array<int, string> id => nama
     */
    private static function dihapus(array $daftar, array $tersimpan, array $terkirim, string $jalurBaris, string $jalurHapus, array &$galat): array
    {
        $hasil = [];

        foreach ($daftar as $nilai) {
            $id   = MasukanUbah::id($nilai);
            $nama = $id !== null && isset($tersimpan[$id]) ? (string) $tersimpan[$id]['nama'] : null;

            $pesan = match (true) {
                $nama === null                    => 'Data yang akan dihapus tidak dikenal. Muat ulang halaman, lalu ubah lagi.',
                isset($hasil[$id])                => "Data {$nama} tercatat dua kali untuk dihapus. Muat ulang halaman, lalu ubah lagi.",
                in_array($id, $terkirim, true)    => "Data {$nama} ikut terkirim, padahal akan dihapus. Muat ulang halaman, lalu ubah lagi.",
                default                           => null,
            };

            if ($pesan !== null) {
                $galat[] = ['jalur' => $jalurHapus, 'pesan' => $pesan];

                continue;
            }

            $hasil[$id] = $nama;
        }

        foreach ($tersimpan as $id => $baris) {
            if (! in_array($id, $terkirim, true) && ! isset($hasil[$id])) {
                $galat[] = ['jalur' => $jalurBaris, 'pesan' => 'Data ' . $baris['nama'] . ' tidak ikut terkirim. Muat ulang halaman, lalu ubah lagi.'];
            }
        }

        return $hasil;
    }
}
