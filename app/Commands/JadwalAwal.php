<?php

namespace App\Commands;

use App\Libraries\Hasil\JadwalBawaan;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * `php spark jadwal:awal [--ya] [--timpa [--timpa-semua]]`
 *
 * Memasang jadwal pertandingan Seri 2 dari `data/jadwal/jadwal-seri-2.json`
 * (F13-04, K218–K221; jadwal FIKS F15-08, K271, K275): babak (dibuat bila
 * belum ada) dengan hari, jam, dan kode 101–187 (K288), sesi Pagi dan Sore tiap
 * hari (Sesi 1–8), UPP, ISHOMA, dan komponen Trilomba. Dijalankan setelah
 * `php spark data:awal` dan `php spark migrate --all`; `pembaruan:periksa`
 * menyarankannya bila jadwal masih kosong.
 *
 * Berkas yang memuat UPP sebelum lomba nomornya selesai tidak dipasang
 * (K289): perintah menyebut UPP itu lalu berhenti tanpa mengubah apa pun.
 *
 * Aman diulang (`JadwalBawaan`): babak yang sudah punya hasil atau daftar
 * heatnya dikunci tidak diubah dan disebut di laporan; sesi dan butir di
 * empat hari lomba diganti isi berkas. Perintah menampilkan rencana dulu dan
 * meminta persetujuan; `--ya` melewati pertanyaan itu.
 *
 * `--timpa` (F15-08): babak yang dikunci atau punya hasil uji coba ikut
 * mendapat jadwal dan kode baru (isinya tidak disentuh). Nomor yang mendapat
 * babak pertama baru (berubah struktur) ditanyakan satu per satu: `y`
 * memindah peserta ke babak pertama baru dan mengosongkan babak lama, `n`
 * melewati nomor itu. `--ya` tidak menjawab pertanyaan ini; `--timpa-semua`
 * menjawab `y` untuk semuanya. Babak yang hasilnya terbit tidak pernah diubah.
 */
class JadwalAwal extends BaseCommand
{
    protected $group       = 'Aplikasi';
    protected $name        = 'jadwal:awal';
    protected $description = 'Memasang jadwal pertandingan Seri 2 (babak, kode, sesi, UPP, ISHOMA, komponen Trilomba) dari data/jadwal. Aman diulang.';
    protected $usage       = 'jadwal:awal [--ya] [--timpa [--timpa-semua]]';
    protected $options     = [
        '--ya'          => 'Jalankan tanpa pertanyaan konfirmasi (tidak berlaku untuk pertanyaan per babak --timpa).',
        '--timpa'       => 'Timpa juga jadwal babak yang daftar heatnya dikunci atau punya hasil uji coba, dan tanyakan babak yang berubah struktur satu per satu.',
        '--timpa-semua' => 'Dengan --timpa: setujui semua babak yang berubah struktur tanpa ditanya.',
    ];

    /**
     * @param array<int|string, string|null> $params
     */
    public function run(array $params): int
    {
        $timpa = self::opsi($params, 'timpa');

        try {
            $bawaan  = new JadwalBawaan();
            $rencana = $bawaan->rencana($timpa);
        } catch (Throwable $e) {
            CLI::error('Jadwal bawaan belum bisa dibaca: ' . $e->getMessage());
            CLI::write('Pastikan MySQL menyala, tabel sudah dibuat dengan "php spark migrate --all", dan data awal sudah diisi dengan "php spark data:awal".');

            return EXIT_ERROR;
        }

        $jenis = array_count_values(array_column($rencana['butir'], 'jenis'));
        CLI::write('Jadwal bawaan: ' . $rencana['acara'] . ' baris berkode (' . ($jenis['komponen'] ?? 0) . ' di antaranya komponen Trilomba), ' . ($jenis['upp'] ?? 0) . ' UPP, ' . ($jenis['ishoma'] ?? 0) . ' ISHOMA, ' . count($rencana['sesi']) . ' sesi.', 'yellow');
        CLI::write('Babak baru: ' . $rencana['babak_baru'] . '. Babak yang jadwalnya diubah: ' . $rencana['babak_diubah'] . '. Sudah sama: ' . $rencana['babak_sama'] . '.');
        self::daftar('Jadwal dan kode diganti, daftar heat dan hasilnya tetap:', $rencana['ditimpa']);
        self::daftar('Berubah struktur (ditanyakan satu per satu):', array_map(static fn (array $s): string => $s['label_baru'] . ' baru di depan ' . $s['label_lama'] . ' (' . JadwalBawaan::uraiIsi($s) . ').', $rencana['struktur']));
        self::daftar('Dilewati (tidak diubah):', $rencana['dilewati']);
        self::daftar('Kode yang dilepas dari babak lain:', $rencana['acara_dilepas']);
        self::daftar('Perlu diperiksa:', $rencana['peringatan']);

        // UPP sebelum lombanya selesai (K289) atau nomor di dua UPP (K293) tidak dipasang.
        if ($rencana['upp_salah'] !== []) {
            self::daftar('UPP yang salah:', $rencana['upp_salah']);
            CLI::error('Jadwal tidak dipasang. Perbaiki UPP di ' . JadwalBawaan::BERKAS . ' dulu. Tidak ada yang diubah.');

            return EXIT_ERROR;
        }

        CLI::write('Sesi dan butir jadwal di hari-hari itu diganti isi berkas. Lokasi babak tidak diubah.');

        $setuju = [];

        foreach ($rencana['struktur'] as $s) {
            if (self::opsi($params, 'timpa-semua')) {
                $setuju[] = $s['nomor_id'];

                continue;
            }

            CLI::write($s['label_lama'] . ': ' . JadwalBawaan::uraiIsi($s) . '.', 'yellow');

            if (CLI::prompt('Pindahkan pesertanya ke ' . $s['label_baru'] . ' baru, lalu kosongkan ' . $s['label_lama'] . ' (hasil uji coba dan daftar heatnya dihapus)?', ['y', 'n']) === 'y') {
                $setuju[] = $s['nomor_id'];
            }
        }

        if (! self::opsi($params, 'ya') && CLI::prompt('Pasang jadwal ini?', ['y', 'n']) !== 'y') {
            CLI::write('Dibatalkan. Tidak ada yang diubah.');

            return EXIT_SUCCESS;
        }

        try {
            $hasil = $bawaan->pasang($timpa, $setuju);
        } catch (Throwable $e) {
            CLI::error('Jadwal gagal dipasang. Tidak ada yang diubah. ' . $e->getMessage());

            return EXIT_ERROR;
        }

        CLI::write('Selesai. ' . $hasil['babak_dibuat'] . ' babak dibuat, ' . $hasil['babak_diubah'] . ' babak diubah, ' . count($hasil['dilewati']) . ' baris dilewati.', 'green');
        self::daftar('Peserta dipindah:', array_map(static fn (array $s): string => $s['label_lama'] . ' ke ' . $s['label_baru'] . '.', $hasil['dipindah']));
        self::daftar('Tidak disetujui (dilewati):', $hasil['ditolak']);

        if ($timpa) {
            CLI::write('Penimpaan dicatat di Riwayat admin.');
        }

        CLI::write('Periksa di panel admin, menu Jadwal pertandingan, lalu nyalakan sakelar "Tampilkan halaman Jadwal pertandingan".');

        return EXIT_SUCCESS;
    }

    /**
     * @param array<int|string, string|null> $params
     */
    private static function opsi(array $params, string $nama): bool
    {
        return array_key_exists($nama, $params) || CLI::getOption($nama) !== null;
    }

    /**
     * @param list<string> $baris
     */
    private static function daftar(string $judul, array $baris): void
    {
        if ($baris === []) {
            return;
        }

        CLI::write($judul, 'yellow');

        foreach ($baris as $b) {
            CLI::write('  - ' . $b);
        }
    }
}
