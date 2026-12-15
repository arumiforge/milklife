<?php

/**
 * Fungsi bantu yang dipakai di seluruh aplikasi. Dimuat otomatis lewat
 * `app/Config/Autoload.php`.
 */

// `setting()` dari `codeigniter4/settings` ikut dimuat, supaya bisa dipakai di
// pengendali, tampilan, perintah spark, dan uji tanpa memanggil `helper()` lagi.
helper('setting');

if (! function_exists('aset')) {
    /**
     * Alamat lengkap sebuah berkas di `public/aset/`.
     *
     * Bila `aplikasi.minify` aktif dan berkas `.min` padanannya ada
     * (`css/tw.css` → `css/tw.min.css`, juga `.js` dan `.svg`), alamat
     * berkas `.min` yang dipakai.
     * Jalur yang sudah `.min` atau berada di `vendor/` tidak diubah.
     *
     * Berkas aplikasi (bukan `vendor/`) diberi penanda versi `?v=<sidik isi>`
     * dari berkas yang benar-benar dilayani (lihat `sidik_berkas()`, K253):
     * alamat hanya berganti bila isi berkasnya berubah, jadi sesudah deploy
     * peramban, Cloudflare, dan service worker mengambil berkas yang berubah
     * saja, sedangkan berkas lain tetap dari tembolok. Berkas yang tidak ada
     * tanpa penanda.
     *
     * @param string $jalur Jalur relatif terhadap `public/aset/`, misalnya `css/tw.css`.
     */
    function aset(string $jalur): string
    {
        $jalur = ltrim($jalur, '/');

        if (config('Aplikasi')->minify && ! str_starts_with($jalur, 'vendor/')) {
            $jalurMin = preg_replace('/(?<!\.min)\.(css|js|svg)$/', '.min.$1', $jalur);

            if ($jalurMin !== null && $jalurMin !== $jalur && is_file(FCPATH . 'aset/' . $jalurMin)) {
                $jalur = $jalurMin;
            }
        }

        $sidik = str_starts_with($jalur, 'vendor/') ? null : sidik_berkas(FCPATH . 'aset/' . $jalur);

        return base_url('aset/' . $jalur) . ($sidik === null ? '' : '?v=' . $sidik);
    }
}

if (! function_exists('sidik_berkas')) {
    /**
     * Sidik isi berkas untuk penanda versi `?v=` (K253): 10 huruf pertama
     * `hash_file('xxh128')` (atau `md5` bila xxh128 tidak ada).
     *
     * Isi yang sama selalu memberi sidik yang sama, walau waktu ubahnya
     * berbeda (misalnya berkas `.min` yang dibuat ulang `aset:minify` di setiap
     * image Docker). Sidik disimpan di tembolok CI dengan kunci jalur + waktu
     * ubah + ukuran, jadi berkas hanya di-hash sekali sesudah berubah, bukan
     * di setiap permintaan.
     *
     *     sidik_berkas(FCPATH . 'aset/css/tw.css');  // '3f9a0c1b2d'
     *     sidik_berkas(FCPATH . 'aset/tidak-ada');   // null
     *
     * @param string $berkas Jalur penuh berkas.
     *
     * @return string|null `null` bila berkas tidak ada atau tidak terbaca.
     */
    function sidik_berkas(string $berkas): ?string
    {
        static $simpan = [];

        if (! is_file($berkas) || ($waktu = @filemtime($berkas)) === false || ($ukuran = @filesize($berkas)) === false) {
            return null;
        }

        $kunci = 'sidik_berkas_' . md5($berkas . '|' . $waktu . '|' . $ukuran);

        if (isset($simpan[$kunci])) {
            return $simpan[$kunci];
        }

        try {
            $sidik = cache($kunci);
        } catch (Throwable) {
            $sidik = null;
        }

        if (! is_string($sidik) || preg_match('/^[0-9a-f]{10}$/D', $sidik) !== 1) {
            $hash = @hash_file(in_array('xxh128', hash_algos(), true) ? 'xxh128' : 'md5', $berkas);

            if ($hash === false) {
                return null;
            }

            $sidik = substr($hash, 0, 10);

            try {
                cache()->save($kunci, $sidik, 30 * DAY);
            } catch (Throwable) {
                // Tembolok gagal: sidik tetap dipakai, dihitung lagi lain kali.
            }
        }

        return $simpan[$kunci] = $sidik;
    }
}

if (! function_exists('alamat_service_worker')) {
    /**
     * Alamat pendaftaran service worker: `sw.js?v=<sidik>` (K253).
     *
     * Sidiknya gabungan isi `sw.js` dan berkas yang dimuat lebih dulu saat
     * service worker dipasang (`LURING` dan `IKON` di `sw.js`; daftarnya
     * harus sama, dijaga `ServiceWorkerTest`). Bila salah satunya berubah
     * sesudah deploy, alamatnya berganti, peramban memasang service worker
     * baru, dan `sw.js` memakai sidik ini untuk nama temboloknya, sehingga
     * tembolok lama dihapus. Tanpa perubahan, alamatnya tetap dan tidak ada
     * pemasangan ulang.
     */
    function alamat_service_worker(): string
    {
        $gabungan = '';

        foreach (['sw.js', 'luring.html', 'aset/gambar/ikon-aplikasi/ikon-192.png'] as $jalur) {
            $gabungan .= $jalur . '=' . (sidik_berkas(FCPATH . $jalur) ?? '-') . ';';
        }

        return base_url('sw.js') . '?v=' . substr(md5($gabungan), 0, 10);
    }
}

if (! function_exists('rupiah')) {
    /**
     * Tampilan uang rupiah tanpa angka di belakang koma, dengan spasi setelah Rp (K80): `Rp 150.000`.
     *
     *     rupiah(150000);   // 'Rp 150.000'
     *     rupiah('0');      // 'Rp 0'
     *     rupiah(null);     // ''
     *
     * Angka dari basis data (teks berisi angka bulat) juga diterima. Nilai
     * kosong atau bukan angka bulat menghasilkan `''`, supaya tampilan bisa
     * menulis "Belum diisi" sendiri.
     */
    function rupiah(int|string|null $angka): string
    {
        if (is_string($angka)) {
            $angka = trim($angka);

            if (preg_match('/^-?\d+$/', $angka) !== 1) {
                return '';
            }

            $angka = (int) $angka;
        }

        if ($angka === null) {
            return '';
        }

        return ($angka < 0 ? '-' : '') . 'Rp ' . number_format(abs($angka), 0, ',', '.');
    }
}

if (! function_exists('angka')) {
    /**
     * Angka bertitik ribuan dan berkoma desimal untuk semua angka panel (K394): `1.641`.
     *
     *     angka(1641);       // '1.641'
     *     angka('1641');     // '1.641' (angka dari basis data)
     *     angka(4.5);        // '4,5'
     *     angka(12.0);       // '12'
     *     angka(2.345, 2);   // '2,35'
     *     angka(null);       // ''
     *
     * Tanpa `$desimal`, bilangan bulat tanpa koma dan pecahan satu angka di
     * belakang koma. Nilai kosong atau bukan angka menghasilkan `''`.
     */
    function angka(int|float|string|null $nilai, ?int $desimal = null): string
    {
        if (is_string($nilai)) {
            $nilai = trim($nilai);

            if (! is_numeric($nilai)) {
                return '';
            }

            $nilai = str_contains($nilai, '.') || stripos($nilai, 'e') !== false ? (float) $nilai : (int) $nilai;
        }

        if ($nilai === null) {
            return '';
        }

        $desimal ??= is_float($nilai) && floor($nilai) !== $nilai ? 1 : 0;
        $teks = number_format($nilai, max(0, $desimal), ',', '.');

        // number_format(-0.04, 1) menulis "-0,0".
        return preg_match('/^-[0,]+$/', $teks) === 1 ? substr($teks, 1) : $teks;
    }
}

if (! function_exists('angka_rupiah')) {
    /**
     * Ubah isian uang dari formulir menjadi bilangan bulat rupiah.
     *
     * Admin mengetik angka tanpa titik; bila `Rp`, titik, atau spasi ikut
     * diketik, semuanya dibuang. Isian kosong atau yang masih berisi tanda
     * lain (huruf, koma, minus) menghasilkan `null`, untuk ditolak validasi.
     *
     *     angka_rupiah('150000');      // 150000
     *     angka_rupiah('Rp 150.000');  // 150000
     *     angka_rupiah('150.000,50');  // null
     *     angka_rupiah('');            // null
     */
    function angka_rupiah(?string $isian): ?int
    {
        $isian = preg_replace('/^rp\.?/i', '', trim((string) $isian));
        $isian = str_replace(['.', ' '], '', (string) $isian);

        if ($isian === '' || preg_match('/^\d{1,10}$/', $isian) !== 1) {
            return null;
        }

        $angka = (int) $isian;

        return $angka <= 4_294_967_295 ? $angka : null;
    }
}

if (! function_exists('tanggal_id')) {
    /**
     * Tanggal dalam bahasa Indonesia.
     *
     *     tanggal_id('2026-11-30');                   // '30 November 2026'
     *     tanggal_id('2026-11-30 23:59:00', true);    // '30 November 2026 pukul 23.59'
     *     tanggal_id(null);                           // ''
     *
     * Menerima teks `Y-m-d` atau `Y-m-d H:i[:s]` (zona waktu aplikasi, WIB)
     * dan objek `DateTimeInterface`. Nilai kosong atau tidak sah menghasilkan `''`.
     *
     * @param bool $denganJam Tambahkan jam dan menit, contoh `pukul 23.59`.
     */
    function tanggal_id(DateTimeInterface|string|null $nilai, bool $denganJam = false): string
    {
        $waktu = _aplikasi_baca_tanggal($nilai);

        if ($waktu === null) {
            return '';
        }

        $teks = (int) $waktu->format('j') . ' ' . _aplikasi_nama_bulan((int) $waktu->format('n')) . ' ' . $waktu->format('Y');

        return $denganJam ? $teks . ' pukul ' . $waktu->format('H.i') : $teks;
    }
}

if (! function_exists('rentang_tanggal_id')) {
    /**
     * Rentang dua tanggal dalam bahasa Indonesia, sependek mungkin.
     *
     *     rentang_tanggal_id('2026-12-09', '2026-12-12');  // '9–12 Desember 2026'
     *     rentang_tanggal_id('2026-11-30', '2026-12-02');  // '30 November – 2 Desember 2026'
     *     rentang_tanggal_id('2026-12-31', '2027-01-01');  // '31 Desember 2026 – 1 Januari 2027'
     *     rentang_tanggal_id('2026-12-09', '2026-12-09');  // '9 Desember 2026'
     *     rentang_tanggal_id('2026-12-09', null);          // '9 Desember 2026'
     *
     * Bila hanya satu tanggal yang sah, tanggal itu saja yang ditampilkan;
     * bila keduanya kosong, hasilnya `''`.
     */
    function rentang_tanggal_id(DateTimeInterface|string|null $mulai, DateTimeInterface|string|null $selesai): string
    {
        $awal  = _aplikasi_baca_tanggal($mulai);
        $akhir = _aplikasi_baca_tanggal($selesai);

        if ($awal === null || $akhir === null || $awal->format('Y-m-d') === $akhir->format('Y-m-d')) {
            return tanggal_id($awal ?? $akhir);
        }

        if ($awal->format('Y') !== $akhir->format('Y')) {
            return tanggal_id($awal) . ' – ' . tanggal_id($akhir);
        }

        if ($awal->format('n') !== $akhir->format('n')) {
            return (int) $awal->format('j') . ' ' . _aplikasi_nama_bulan((int) $awal->format('n')) . ' – ' . tanggal_id($akhir);
        }

        return (int) $awal->format('j') . '–' . tanggal_id($akhir);
    }
}

if (! function_exists('jam_id')) {
    /**
     * Jam 24 jam bergaya Indonesia, selalu dua angka dan titik (K217).
     * Tanpa AM/PM dan tanpa "WIB".
     *
     *     jam_id('07:00:00');              // '07.00' (kolom TIME basis data)
     *     jam_id('7:05');                  // '07.05'
     *     jam_id('2026-12-09 13:30:00');   // '13.30'
     *     jam_id(new DateTime('14:15'));   // '14.15'
     *     jam_id(null);                    // ''
     *
     * Menerima semua bentuk yang diterima `urai_jam()`, jam di belakang
     * tanggal (`Y-m-d H:i[:s]` atau `Y-m-d\TH:i`), dan `DateTimeInterface`.
     * Nilai kosong atau tidak sah menghasilkan `''`.
     */
    function jam_id(DateTimeInterface|string|null $nilai): string
    {
        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('H.i');
        }

        $nilai = trim((string) $nilai);

        if (preg_match('/^\d{4}-\d{2}-\d{2}[ T](\d{2}:\d{2})(?::\d{2})?$/D', $nilai, $c) === 1) {
            $nilai = $c[1];
        }

        $jam = urai_jam($nilai);

        return $jam === null ? '' : str_replace(':', '.', $jam);
    }
}

if (! function_exists('urai_jam')) {
    /**
     * Isian jam menjadi `HH:MM` (bentuk simpan, sama dengan kolom TIME tanpa
     * detik); `null` bila kosong atau tidak sah (K217).
     *
     *     urai_jam('07.00');     // '07:00'
     *     urai_jam('07:00');     // '07:00'
     *     urai_jam('0700');      // '07:00'
     *     urai_jam('7.30');      // '07:30'
     *     urai_jam('07:30:00');  // '07:30' (nilai tersimpan)
     *     urai_jam('7.5');       // null: menit harus dua angka
     *     urai_jam('24.00');     // null
     *     urai_jam('7 PM');      // null: tanpa AM/PM
     *
     * Detik hanya diterima bila `00`, karena isian jam sampai menit.
     */
    function urai_jam(?string $isian): ?string
    {
        $isian = trim((string) $isian);

        if (preg_match('/^([01]?\d|2[0-3])[.:]([0-5]\d)(?:[.:]00)?$/D', $isian, $c) !== 1
            && preg_match('/^([01]\d|2[0-3])([0-5]\d)$/D', $isian, $c) !== 1) {
            return null;
        }

        return sprintf('%02d:%s', (int) $c[1], $c[2]);
    }
}

if (! function_exists('pesan_jam_salah')) {
    /**
     * Pesan galat seragam untuk isian jam yang tidak terbaca.
     *
     *     pesan_jam_salah('Jam mulai', '7.5');
     *     // 'Jam mulai "7.5" belum benar. Tulis jam dan menit dengan 4 angka, misalnya 07.00 atau 13.30.'
     *
     * @param string $label Nama isian di awal kalimat, misalnya "Jam mulai".
     * @param string $isian Teks yang diketik; kosong = tidak dikutip.
     */
    function pesan_jam_salah(string $label, string $isian = ''): string
    {
        $isian = trim($isian);

        return $label . ($isian === '' ? '' : ' "' . mb_substr($isian, 0, 20) . '"')
            . ' belum benar. Tulis jam dan menit dengan 4 angka, misalnya 07.00 atau 13.30.';
    }
}

if (! function_exists('urai_tanggal_jam')) {
    /**
     * Isian tanggal dan isian jam yang terpisah (K217) menjadi `Y-m-d H:i:00`;
     * `null` bila salah satunya kosong atau tidak sah. Tanggal berbentuk
     * `Y-m-d` (nilai isian tanggal `pilih-tanggal.js`), jam seperti `urai_jam()`.
     *
     *     urai_tanggal_jam('2026-11-30', '23.59');  // '2026-11-30 23:59:00'
     *     urai_tanggal_jam('2026-02-30', '08.00');  // null
     */
    function urai_tanggal_jam(?string $tanggal, ?string $jam): ?string
    {
        $tanggal = trim((string) $tanggal);
        $jam     = urai_jam($jam);

        if ($jam === null || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $tanggal, $c) !== 1 || ! checkdate((int) $c[2], (int) $c[3], (int) $c[1])) {
            return null;
        }

        return $tanggal . ' ' . $jam . ':00';
    }
}

if (! function_exists('periksa_tanggal_jam')) {
    /**
     * Periksa pasangan isian tanggal dan jam (`komponen('isian_tanggal_jam')`)
     * dengan pesan per kotak. Keduanya kosong berarti belum diisi: `waktu`
     * `null` tanpa galat (pemanggil memutuskan wajib atau tidak).
     *
     *     periksa_tanggal_jam('2026-11-30', '2359', 'tutup');
     *     // ['waktu' => '2026-11-30 23:59:00', 'galat' => []]
     *     periksa_tanggal_jam('2026-11-30', '', 'tutup');
     *     // ['waktu' => null, 'galat' => ['jam' => 'Jam tutup belum diisi. …']]
     *
     * @param string $nama Kata setelah "Tanggal"/"Jam" di pesan, misalnya "buka" atau "agenda".
     *
     * @return array{waktu: string|null, galat: array{tanggal?: string, jam?: string}}
     */
    function periksa_tanggal_jam(?string $tanggal, ?string $jam, string $nama): array
    {
        $tanggal = trim((string) $tanggal);
        $jam     = trim((string) $jam);
        $galat   = [];

        if ($tanggal === '' && $jam === '') {
            return ['waktu' => null, 'galat' => []];
        }

        if ($tanggal === '') {
            $galat['tanggal'] = 'Tanggal ' . $nama . ' belum dipilih. Pilih tanggal, bulan, dan tahunnya.';
        } elseif (urai_tanggal_jam($tanggal, '00:00') === null) {
            $galat['tanggal'] = 'Tanggal ' . $nama . ' belum benar. Pilih tanggal, bulan, dan tahunnya lagi.';
        }

        if ($jam === '') {
            $galat['jam'] = 'Jam ' . $nama . ' belum diisi. Tulis jam dan menit dengan 4 angka, misalnya 07.00 atau 23.59.';
        } elseif (urai_jam($jam) === null) {
            $galat['jam'] = pesan_jam_salah('Jam ' . $nama, $jam);
        }

        return ['waktu' => $galat === [] ? urai_tanggal_jam($tanggal, $jam) : null, 'galat' => $galat];
    }
}

if (! function_exists('pisah_tanggal_jam')) {
    /**
     * Nilai tersimpan `Y-m-d H:i[:s]` dipisah untuk isian tanggal dan isian
     * jam: `['tanggal' => 'Y-m-d', 'jam' => 'HH.MM']`. Kosong atau tidak sah
     * menghasilkan dua teks kosong.
     *
     *     pisah_tanggal_jam('2026-11-30 23:59:00');  // ['tanggal' => '2026-11-30', 'jam' => '23.59']
     *
     * @return array{tanggal: string, jam: string}
     */
    function pisah_tanggal_jam(?string $waktu): array
    {
        $waktu = _aplikasi_baca_tanggal($waktu);

        if ($waktu === null) {
            return ['tanggal' => '', 'jam' => ''];
        }

        return ['tanggal' => $waktu->format('Y-m-d'), 'jam' => $waktu->format('H.i')];
    }
}

if (! function_exists('_aplikasi_baca_tanggal')) {
    /**
     * Baca nilai tanggal untuk `tanggal_id()` dan `rentang_tanggal_id()`.
     * Hanya untuk dipakai fungsi di berkas ini.
     *
     * @internal
     */
    function _aplikasi_baca_tanggal(DateTimeInterface|string|null $nilai): ?DateTimeImmutable
    {
        if ($nilai instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($nilai);
        }

        $nilai = trim((string) $nilai);

        foreach (['!Y-m-d', '!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d\TH:i', '!Y-m-d\TH:i:s'] as $format) {
            $waktu  = DateTimeImmutable::createFromFormat($format, $nilai);
            $galat  = DateTimeImmutable::getLastErrors();
            $bersih = $galat === false || ($galat['warning_count'] === 0 && $galat['error_count'] === 0);

            if ($waktu !== false && $bersih) {
                return $waktu;
            }
        }

        return null;
    }
}

if (! function_exists('_aplikasi_nama_bulan')) {
    /**
     * Nama bulan bahasa Indonesia, 1 = Januari.
     *
     * @internal
     */
    function _aplikasi_nama_bulan(int $bulan): string
    {
        return [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ][$bulan] ?? '';
    }
}


if (! function_exists('perpanjang_batas_waktu')) {
    /**
     * Memperpanjang batas waktu skrip untuk pekerjaan berat (PDF ratusan
     * halaman), tanpa pernah memperpendeknya.
     *
     * set_time_limit() biasa juga memperpendek batas yang sudah tanpa batas
     * (0, misalnya di baris perintah dan uji). Di FrankenPHP (PHP ZTS, K182)
     * batas itu dihitung dengan jam dinding sejak dipanggil, sehingga satu
     * panggilan di uji membuat seluruh proses PHPUnit berhenti 300 detik
     * kemudian.
     */
    function perpanjang_batas_waktu(int $detik): void
    {
        $sekarang = (int) ini_get('max_execution_time');

        if ($sekarang === 0 || ($detik !== 0 && $sekarang >= $detik)) {
            return;
        }

        @set_time_limit($detik);
    }
}

if (! function_exists('pesan_jendela')) {
    /**
     * Data jendela pesan panel admin (F16-06, K322) untuk pesan kilat
     * `pesan_jendela`:
     *
     *     return redirect()->to($alamat)->with('pesan_jendela', pesan_jendela('Album dihapus', ['Album "Hari pertama"', '24 foto ikut dihapus']));
     *
     * Jenis `sukses` (bawaan), `peringatan`, atau `galat`. Lihat
     * `App\Libraries\Panel\JendelaPesan`.
     *
     * @param list<string> $rincian daftar yang berubah
     * @param string       $isi     kalimat di atas daftar
     * @param string       $catatan kalimat di bawah daftar
     *
     * @return array{judul: string, isi: string, rincian: list<string>, jenis: string, catatan: string}
     */
    function pesan_jendela(string $judul, array $rincian = [], string $jenis = 'sukses', string $isi = '', string $catatan = ''): array
    {
        return App\Libraries\Panel\JendelaPesan::buat($judul, $rincian, $jenis, $isi, $catatan);
    }
}
