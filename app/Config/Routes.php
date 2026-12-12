<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Rute aplikasi. Perutean otomatis dimatikan (`app/Config/Routing.php`),
 * jadi hanya rute yang ditulis di sini yang bisa dibuka.
 *
 * @var RouteCollection $routes
 */

// Publik
$routes->get('/', 'BerandaController::index');

// Semua berkas unduhan (K40). Pengendalinya dibuat F3-03; selama belum ada,
// alamatnya menampilkan halaman tidak ditemukan.
$routes->get('unduhan', 'UnduhanController::index');

// ---------- Pratinjau unduhan (F10-09) ----------
// PDF dan gambar dibuka di peramban (`inline`); alamat unduh lama tidak berubah.
$routes->get('unduhan/(:num)/lihat', 'UnduhanController::lihat/$1');
// ---------- Akhir pratinjau unduhan ----------

// Cek pendaftaran dan bukti (Tahap 5). Blok milik sesi Tahap 5 (K48).
$routes->get('cek-pendaftaran', 'CekPendaftaranController::index');
// Bukti PDF: kode acak lalu ID pendaftaran (K77); alamat tanpa kode tidak ada lagi.
$routes->get('bukti/([0-9a-f]{24})/(:segment)', 'BuktiController::index/$1/$2');
// Official mengunggah bukti bayar sendiri (K83), dari wizard atau Cek Pendaftaran.
$routes->post('bukti/([0-9a-f]{24})/(:segment)/bukti-bayar', 'BuktiController::unggahBayar/$1/$2');
// Akhir blok Tahap 5

// ---------- Hasil lomba publik (F8-04, K124) ----------
// Hanya nomor yang hasilnya sudah diterbitkan admin.
$routes->get('hasil', 'HasilController::index');
// Satu kelompok umur dengan alamat bersih (F15-41, K307 butir 4), misalnya hasil/ku-10.
$routes->get('hasil/(ku-[a-z0-9-]+)', 'HasilController::index/$1');
// Hasil Lengkap bergaya lembar resmi dan Buku Hasil PDF (F15-16, K274 butir 6).
$routes->get('hasil/lengkap', 'HasilController::lengkap');
// Hasil Lengkap satu hari dengan alamat bersih seperti Jadwal (F15-32, K303 butir 1, K266), misalnya hasil/lengkap/rabu-9-des.
$routes->get('hasil/lengkap/([a-z]+-\d{1,2}-[a-z]{3})', 'HasilController::lengkap/$1');
$routes->get('hasil/lengkap/pdf', 'HasilController::unduhLengkap');
$routes->get('hasil/(:num)', 'HasilController::nomor/$1');
$routes->get('hasil/(:num)/(pdf|excel)', 'HasilController::unduh/$1/$2');
// Klasemen sekolah per kelompok umur dari nomor yang terbit (F8-05).
$routes->get('hasil/klasemen', 'HasilController::klasemen');
// Tab klasemen dengan alamat bersih (F15-41), misalnya hasil/klasemen/ku-8-dan-ku-10.
$routes->get('hasil/klasemen/(ku-[a-z0-9-]+)', 'HasilController::klasemen/$1');
$routes->get('hasil/klasemen/(pdf|excel)', 'HasilController::unduhKlasemen/$1');
// Rekap juara 1–3 per kelompok, hanya nomor terbit; unduh semua atau `?kelompok=` (F17-47, K375).
$routes->get('hasil/rekap-juara', 'RekapJuaraController::index');
$routes->get('hasil/rekap-juara/(pdf|excel)', 'RekapJuaraController::unduh/$1');
// ---------- Akhir hasil lomba publik (F8-04, F8-05) ----------

// ---------- Bantuan dan FAQ (F9-04) ----------
$routes->get('bantuan', 'BantuanController::index');
// ---------- Akhir Bantuan dan FAQ ----------

// ---------- Peserta publik (F9-12) ----------
// Hanya pendaftaran Lunas; 404 selama sakelar `HalamanDepan.tampil_peserta` mati.
$routes->get('peserta', 'PesertaController::index');
// Alamat bersih saringan (F15-41, K307 butir 4): peserta/ku-10/putri/2, peserta/ku-12/lari-60-m-putri.
$routes->get('peserta/(:any)', 'PesertaController::index/$1');
// ---------- Akhir peserta publik ----------

// ---------- Jadwal pertandingan publik (F9-07) ----------
// Babak terjadwal per hari; 404 selama sakelar `HalamanDepan.tampil_jadwal` mati.
$routes->get('jadwal', 'JadwalController::index');
// Satu hari dengan alamat bersih (K266), misalnya jadwal/rabu-9-des; `jadwal?hari=Y-m-d` lama dialihkan ke sini.
$routes->get('jadwal/([a-z]+-\d{1,2}-[a-z]{3})', 'JadwalController::index/$1');
$routes->get('jadwal/(\d{4}-\d{2}-\d{2})/pdf', 'JadwalController::pdf/$1');
// Flyer JPG jadwal per hari (F14-07, K251): JPG, atau ZIP bila lebih dari satu gambar.
$routes->get('jadwal/(\d{4}-\d{2}-\d{2})/jpg', 'JadwalController::jpg/$1');
$routes->get('cek-jadwal', 'CekJadwalController::index'); // Cek Jadwal (F16-03, K319): cari acara atlet lewat ?cari=; 404 selama Jadwal mati.
// ---------- Akhir jadwal pertandingan publik ----------

// ---------- Seri dan lintasan publik (F9-08) ----------
// Daftar seri babak yang sudah dikunci dan bagan alur babak nomornya;
// 404 selama sakelar `HalamanDepan.tampil_seri` mati.
$routes->get('jadwal/(:num)', 'SeriController::babak/$1');
// ---------- Akhir seri dan lintasan publik ----------

// ---------- Galeri publik (F9-06; album foto F15-01, K267) ----------
// 404 selama sakelar `Galeri.tampil` mati.
$routes->get('galeri', 'GaleriController::index');
$routes->get('galeri/([a-z0-9-]+)', 'GaleriController::album/$1');
$routes->get('galeri/([a-z0-9-]+)/(:num)', 'GaleriController::album/$1/$2');
$routes->get('galeri/([a-z0-9-]+)/(:num)/unduh', 'GaleriController::unduh/$1/$2');
// ---------- Akhir galeri publik ----------

// ---------- Ringkasan seri publik (F15-02, K260 butir 3) ----------
// 404 selama sakelar `Ringkasan.tampil` mati (bawaan); sakelarnya di admin/laporan-akhir.
$routes->get('ringkasan', 'RingkasanController::index');
// ---------- Akhir ringkasan publik ----------

// ---------- Rekor kejuaraan publik (F11-06) ----------
// 404 selama sakelar Rekor.tampil mati (bawaan).
$routes->get('rekor', 'RekorController::index');
// Rekor satu kelompok umur dengan alamat bersih (F15-41), misalnya rekor/ku-12.
$routes->get('rekor/(ku-[a-z0-9-]+)', 'RekorController::index/$1');
// ---------- Akhir rekor publik ----------

// ---------- Papan videotron (F9-13) ----------
// Hanya data terbit; 404 selama sakelar `Videotron.tampil` mati.
$routes->get('layar', 'LayarController::index');
$routes->get('layar/putar', 'LayarController::putar');
$routes->get('layar/data', 'LayarController::data');
// Satu tautan semua slide satu hari (F17-40, K366): membuka slide pertama dengan `?rangkaian=`.
$routes->get('layar/rangkaian/(:segment)/(daftar-hasil|hasil)', 'LayarController::rangkaian/$1/$2');
// Tampilan tetap videotron (F11-09, K173) dan datanya; `heat` = `seri` (F13-11).
// Satu tautan satu tampilan (F15-19, K280): halaman di akhir alamat; alamat lama tanpa halaman tetap jalan.
$routes->get('layar/data/(atlet|hasil|seri|heat|sesi)/(:segment)/(:segment)', 'LayarController::dataTampilan/$1/$2/$3');
$routes->get('layar/data/(atlet|hasil|seri|heat|sesi)/(:segment)/(:segment)/(:segment)', 'LayarController::dataTampilan/$1/$2/$3/$4');
$routes->get('layar/data/(klasemen|kelompok-umur|nomor|hari)/(:segment)', 'LayarController::dataTampilan/$1/$2');
$routes->get('layar/data/(klasemen|kelompok-umur|nomor|hari)/(:segment)/(:segment)', 'LayarController::dataTampilan/$1/$2/$3');
$routes->get('layar/(atlet|hasil|seri|heat|sesi)/(:segment)/(:segment)', 'LayarController::tampil/$1/$2/$3');
$routes->get('layar/(atlet|hasil|seri|heat|sesi)/(:segment)/(:segment)/(:segment)', 'LayarController::tampil/$1/$2/$3/$4');
$routes->get('layar/(klasemen|kelompok-umur|nomor|hari)/(:segment)', 'LayarController::tampil/$1/$2');
$routes->get('layar/(klasemen|kelompok-umur|nomor|hari)/(:segment)/(:segment)', 'LayarController::tampil/$1/$2/$3');
// ---------- Akhir papan videotron ----------

// ---------- Notifikasi web push (F12-05, K201) ----------
// JSON untuk aset/js/aplikasi.js dan sw.js; 404 selama kunci VAPID kosong.
$routes->get('notifikasi/token', 'NotifikasiController::token');
$routes->post('notifikasi/langganan', 'NotifikasiController::langganan');
$routes->post('notifikasi/berhenti', 'NotifikasiController::berhenti');
// ---------- Akhir notifikasi web push ----------

// ---------- Bagikan halaman (F13-10, K230) ----------
// PNG kode QR halaman publik untuk panel Bagikan; hanya jalur situs ini.
$routes->get('bagikan/qr', 'BagikanController::qr');
// ---------- Akhir bagikan halaman ----------

// ---------- Asisten Sobat MilkLife (F14-16, K255) ----------
// JSON untuk aset/js/asisten.js; 404 selama sakelar `Asisten.tampil` mati.
$routes->get('asisten/token', 'AsistenController::token');
$routes->post('asisten/tanya', 'AsistenController::tanya');
// ---------- Akhir asisten ----------

// ---------- Pendaftaran (Tahap 4) ----------
// Wizard pendaftaran dan titik akhir JSON-nya (rencana Tahap 4, "Rute dan
// pengendali"). Pengendali publik, bukan pengaturan admin yang namanya sama.
$routes->get('pendaftaran', 'PendaftaranController::index');
$routes->get('pendaftaran/sekolah', 'PendaftaranController::sekolah');
$routes->post('pendaftaran/periksa', 'PendaftaranController::periksa');
$routes->post('pendaftaran/simpan', 'PendaftaranController::simpan');
// ---------- Akhir pendaftaran ----------

// Admin. Semua rute dijaga filter `admin` (`App\Filters\AdminFilter`):
// yang belum masuk hanya bisa membuka halaman masuk, dan akun juri hanya
// Lembar juri dan Akun (F11-16).
// Tautan masuk (K383): di luar filter `admin` supaya terbuka sebelum masuk.
// GET hanya menampilkan tombol Masuk; token dipakai saat tombol ditekan (POST).
$routes->get('admin/masuk/tautan/([a-f0-9]{48})', 'Admin\MasukTautanController::index/$1');
$routes->post('admin/masuk/tautan/([a-f0-9]{48})', 'Admin\MasukTautanController::masuk/$1');
$routes->get('admin', static fn () => redirect()->to('admin/dasbor'), ['filter' => 'admin']);
$routes->group('admin', ['namespace' => 'App\Controllers\Admin', 'filter' => 'admin'], static function (RouteCollection $routes): void {
    $routes->get('masuk', 'MasukController::index');
    $routes->post('masuk', 'MasukController::masuk');
    $routes->post('keluar', 'MasukController::keluar');
    $routes->get('dasbor', 'DasborController::index');
    // Tandai selesai / Batalkan langkah di kartu Tahap berikutnya (F16-07, K323).
    $routes->post('dasbor/langkah/(:num)/(selesai|batal)', 'DasborController::langkah/$1/$2');
    // Analitik (F13-13): grafik dan tabel lengkap, data per bagian dimuat saat tabnya dibuka.
    $routes->get('analitik', 'AnalitikController::index');
    $routes->get('analitik/(pendaftaran|kehadiran|hasil|keuangan)/data', 'AnalitikController::data/$1');
    $routes->get('analitik/(pendaftaran|kehadiran|hasil|keuangan)/excel', 'AnalitikController::excel/$1');
    // Sekolah per KU (F14-12, K249): jumlah sekolah, bukan atlet, di tiap kelompok umur.
    $routes->get('sekolah-per-ku', 'SekolahPerKuController::index');
    $routes->get('sekolah-per-ku/excel', 'SekolahPerKuController::excel');
    // Laporan akhir panitia (F15-02, K260 butir 3): pratinjau, PDF, Excel, sakelar halaman Ringkasan.
    $routes->get('laporan-akhir', 'LaporanAkhirController::index');
    $routes->get('laporan-akhir/data', 'LaporanAkhirController::data');
    $routes->get('laporan-akhir/pdf', 'LaporanAkhirController::pdf');
    $routes->get('laporan-akhir/excel', 'LaporanAkhirController::excel');
    $routes->post('laporan-akhir/ringkasan', 'LaporanAkhirController::tampil');
    // Pengecekan (K102): keadaan pendaftaran, kelengkapan pengaturan, gambar kepala.
    $routes->get('pengecekan', 'PengecekanController::index');
    // Katalog komponen tampilan baru (Tahap 9, F9-01): untuk menilai gaya di staging.
    $routes->get('gaya', 'GayaController::index');

    // Akun admin yang sedang masuk (F2-08): dua formulir di satu halaman.
    $routes->get('akun', 'AkunController::index');
    $routes->post('akun', 'AkunController::simpan');
    $routes->post('akun/sandi', 'AkunController::simpanSandi');

    // ---------- Panel data (Tahap 6) ----------
    // Semua rute Tahap 6 ditulis F6-01 (rencana Tahap 6, "Aturan untuk semua
    // sub-sesi" butir 3); pengendalinya dibuat tugas masing-masing. Selama
    // pengendalinya belum ada, alamatnya menampilkan halaman tidak ditemukan.
    // Tabel memakai pasangan `…/data` (JSON DataTables) dan `…/excel`
    // (saringan yang sama, `App\Libraries\Panel\TabelSisiServer`).

    // Pendaftaran (F6-02; ubah dan perbarui F6-04).
    $routes->get('pendaftaran', 'PendaftaranController::index');
    $routes->get('pendaftaran/data', 'PendaftaranController::data');
    $routes->get('pendaftaran/excel', 'PendaftaranController::excel');
    $routes->get('pendaftaran/pdf', 'PendaftaranController::pdf'); // F12-08: PDF dengan saringan yang sama
    // Paket semua data pendaftaran untuk pindah server (K76); dimasukkan lewat `php spark pendaftaran:impor`.
    $routes->get('pendaftaran/ekspor', 'PendaftaranController::ekspor');
    // Tindakan untuk banyak pendaftaran sekaligus: lunas, menunggu, atau hapus (K76).
    $routes->post('pendaftaran/massal', 'PendaftaranController::massal');
    // Pendaftaran susulan buatan admin (F14-18, K258): langsung Lunas, tanpa biaya, BIB baru.
    $routes->get('pendaftaran-susulan', 'PendaftaranSusulanController::index');
    $routes->get('pendaftaran-susulan/buat', 'PendaftaranSusulanController::buat');
    $routes->post('pendaftaran-susulan', 'PendaftaranSusulanController::simpan');
    $routes->get('pendaftaran/(:num)', 'PendaftaranController::rincian/$1');
    // Foto penanggung jawab: id pendaftaran, id penanggung jawab.
    $routes->get('pendaftaran/(:num)/foto/(:num)', 'PendaftaranController::foto/$1/$2');
    $routes->post('pendaftaran/(:num)/lunas', 'PendaftaranController::lunas/$1');
    $routes->post('pendaftaran/(:num)/menunggu', 'PendaftaranController::menunggu/$1');
    $routes->post('pendaftaran/(:num)/hapus', 'PendaftaranController::hapus/$1');
    // Tolak atlet dari pendaftaran Menunggu; NISN-nya bisa didaftarkan lagi (K116).
    $routes->get('pendaftaran/(:num)/tolak-atlet', 'TolakAtletController::index/$1');
    $routes->post('pendaftaran/(:num)/tolak-atlet', 'TolakAtletController::tolak/$1');
    // Ganti atlet di pendaftaran Lunas dengan atlet lain dari sekolah yang sama (F11-01, K172).
    $routes->get('pendaftaran/(:num)/ganti-atlet/(:num)', 'GantiAtletController::index/$1/$2');
    $routes->post('pendaftaran/(:num)/ganti-atlet/(:num)', 'GantiAtletController::ganti/$1/$2');
    $routes->get('pendaftaran/(:num)/ubah', 'PendaftaranController::ubah/$1');
    $routes->post('pendaftaran/(:num)', 'PendaftaranController::perbarui/$1');

    // Bukti bayar (F6-03): id pendaftaran, id bukti bayar.
    $routes->post('pendaftaran/(:num)/bukti-bayar', 'BuktiBayarController::unggah/$1');
    $routes->get('pendaftaran/(:num)/bukti-bayar/(:num)', 'BuktiBayarController::lihat/$1/$2');
    $routes->get('pendaftaran/(:num)/bukti-bayar/(:num)/unduh', 'BuktiBayarController::unduh/$1/$2');
    $routes->post('pendaftaran/(:num)/bukti-bayar/(:num)/hapus', 'BuktiBayarController::hapus/$1/$2');

    // Atlet (F6-03).
    $routes->get('atlet', 'AtletController::index');
    $routes->get('atlet/data', 'AtletController::data');
    $routes->get('atlet/excel', 'AtletController::excel');
    $routes->get('atlet/pdf', 'AtletController::pdf'); // F12-08: PDF dengan saringan yang sama
    // Atlet yang ditolak panitia, semua pendaftaran (K117).
    $routes->get('atlet-ditolak', 'AtletDitolakController::index');
    $routes->get('atlet-ditolak/data', 'AtletDitolakController::data');
    $routes->get('atlet-ditolak/excel', 'AtletDitolakController::excel');
    $routes->get('atlet-ditolak/pdf', 'AtletDitolakController::pdf'); // F12-08: PDF dengan saringan yang sama
    // Urutkan ulang nomor dada per sekolah (K111).
    $routes->get('atlet/nomor-dada', 'NomorDadaController::index');
    $routes->post('atlet/nomor-dada', 'NomorDadaController::urutkan');

    // Rekap (F6-06). Jenis rekap: nomor-lomba, atlet-unik (F12-07),
    // tim-beregu, sekolah, kelompok-umur, keuangan; jenis lain tidak
    // ditemukan. `rekap` tanpa jenis membuka rekap pertama. `…/tabel/data`
    // JSON tabel halaman (F12-07: halaman, cari, urut, saringan).
    $routes->get('rekap', 'RekapController::index');
    // Rekap gabungan (K85): semua data dalam satu Excel, satu sheet per bagian.
    $routes->get('rekap/gabungan/excel', 'RekapController::semua');
    $routes->get('rekap/(nomor-lomba|atlet-unik|tim-beregu|sekolah|kelompok-umur|keuangan)', 'RekapController::index/$1');
    $routes->get('rekap/(nomor-lomba|atlet-unik|tim-beregu|sekolah|kelompok-umur|keuangan)/data', 'RekapController::data/$1');
    $routes->get('rekap/(nomor-lomba|atlet-unik|tim-beregu|sekolah|kelompok-umur|keuangan)/tabel/data', 'RekapController::tabel/$1');
    $routes->get('rekap/(nomor-lomba|atlet-unik|tim-beregu|sekolah|kelompok-umur|keuangan)/excel', 'RekapController::excel/$1');
    $routes->get('rekap/(nomor-lomba|atlet-unik|tim-beregu|sekolah|kelompok-umur|keuangan)/pdf', 'RekapController::pdf/$1');
    // ---------- Akhir panel data (Tahap 6) ----------

    // ---------- Notifikasi web push (F12-05, K201) ----------
    $routes->get('notifikasi', 'NotifikasiController::index');
    $routes->post('notifikasi/kirim', 'NotifikasiController::kirim');
    // ---------- Akhir notifikasi web push ----------

    // ---------- F8-01/F8-02: riwayat tindakan admin dan bukti bayar baru ----------
    // Menu Riwayat (F12-07, K203): semua tindakan admin langsung tampil,
    // termasuk pendaftaran yang sudah dihapus (F8-01). Alamat lama
    // `riwayat?id=…` tetap jalan sebagai pencarian awal.
    $routes->get('riwayat', 'RiwayatController::index');
    $routes->get('riwayat/data', 'RiwayatController::data');
    $routes->get('riwayat/excel', 'RiwayatController::excel');
    $routes->get('riwayat/pdf', 'RiwayatController::pdf');
    // Tombol "Sudah diperiksa" untuk bukti bayar baru dari ofisial (F8-02).
    $routes->post('pendaftaran/(:num)/bukti-bayar/diperiksa', 'BuktiBayarController::diperiksa/$1');
    // ---------- Akhir F8-01/F8-02 ----------

    // Data sekolah (K97): lihat dan sunting nama supaya sekolah bernama umum bisa dibedakan.
    $routes->get('sekolah', 'SekolahController::index');
    $routes->get('sekolah/data', 'SekolahController::data');
    $routes->get('sekolah/excel', 'SekolahController::excel');
    $routes->get('sekolah/pdf', 'SekolahController::pdf'); // F12-08: PDF dengan saringan yang sama
    // Beri nama desa sekaligus ke sekolah bernama kembar (K114).
    $routes->get('sekolah/nama-desa', 'SekolahController::namaDesa');
    $routes->post('sekolah/nama-desa', 'SekolahController::terapkanNamaDesa');
    $routes->get('sekolah/(:num)/ubah', 'SekolahController::ubah/$1');
    $routes->post('sekolah/(:num)', 'SekolahController::perbarui/$1');
    // Usulan nama sekolah dari pendaftar (K99).
    $routes->get('sekolah/usulan', 'SekolahController::usulan');
    $routes->post('sekolah/usulan/(:num)/setujui', 'SekolahController::setujuiUsulan/$1');
    $routes->post('sekolah/usulan/(:num)/tolak', 'SekolahController::tolakUsulan/$1');

    // ---------- Hari lomba (F8-03, K124) ----------
    // Daftar ulang seperti daftar hadir (F12-01, K195): pindai kode QR bukti, ofisial hadir
    // dan BIB diambil, verifikasi atlet Ikut/Tidak ikut, rekap kehadiran, dan daftar hadir PDF.
    $routes->get('daftar-ulang', 'DaftarUlangController::index');
    $routes->post('daftar-ulang/(:num)/bib', 'DaftarUlangController::ambilBib/$1');
    $routes->post('daftar-ulang/(:num)/batal-bib', 'DaftarUlangController::batalBib/$1');
    $routes->post('daftar-ulang/(:num)/ikut', 'DaftarUlangController::ikut/$1');
    $routes->post('daftar-ulang/(:num)/batal-ikut', 'DaftarUlangController::batalIkut/$1');
    $routes->get('daftar-ulang/rekap', 'DaftarUlangController::rekap');
    $routes->get('daftar-ulang/rekap/atlet', 'DaftarUlangController::rekap/atlet');
    $routes->get('daftar-ulang/rekap/(sekolah|atlet)/data', 'DaftarUlangController::data/$1');
    $routes->get('daftar-ulang/rekap/(sekolah|atlet)/excel', 'DaftarUlangController::excel/$1');
    $routes->get('daftar-ulang/rekap/(sekolah|atlet)/pdf', 'DaftarUlangController::pdf/$1');
    $routes->get('daftar-ulang/daftar-hadir/pdf', 'DaftarUlangController::pdf/hadir');
    // Cetak nomor atlet (BIB) massal: `?ku=<id kelompok umur>` atau `?ku=semua`.
    $routes->get('nomor-atlet/cetak', 'CetakBibController::index');
    $routes->get('nomor-atlet/cetak/pdf', 'CetakBibController::pdf');
    // Tampilan BIB (latar), gambar contoh, tabel sekolah (JSON), unduhan per sekolah
    // (PDF, ZIP gambar) dan semua sekolah: ZIP gambar atau ZIP PDF, terpisah (K137, K216).
    $routes->post('nomor-atlet/cetak/tampilan', 'CetakBibController::simpanTampilan');
    $routes->get('nomor-atlet/cetak/contoh', 'CetakBibController::contoh');
    $routes->get('nomor-atlet/cetak/data', 'CetakBibController::data');
    $routes->get('nomor-atlet/cetak/sekolah/(:segment)/(pdf|zip)', 'CetakBibController::sekolah/$1/$2');
    $routes->get('nomor-atlet/cetak/semua/(pdf|gambar)', 'CetakBibController::semua/$1');
    // Cadangan dan pengganti (F14-17, K256): BIB cadangan per KU (pesan, lepas, cetak `?ku=<id>|semua`),
    // cadangan regu beregu, dan riwayat ganti atlet; tiap tab bisa diunduh Excel.
    $routes->get('cadangan-pengganti', 'CadanganPenggantiController::index');
    $routes->get('cadangan-pengganti/regu', 'CadanganPenggantiController::regu');
    $routes->get('cadangan-pengganti/ganti-atlet', 'CadanganPenggantiController::gantiAtlet');
    $routes->get('cadangan-pengganti/(bib|regu|ganti-atlet)/excel', 'CadanganPenggantiController::excel/$1');
    $routes->post('cadangan-pengganti/bib/tambah', 'CadanganPenggantiController::tambah');
    $routes->post('cadangan-pengganti/bib/lepas', 'CadanganPenggantiController::lepas');
    $routes->get('cadangan-pengganti/bib/(pdf|zip)', 'CadanganPenggantiController::cetak/$1');
    $routes->get('cadangan-pengganti/bib/contoh', 'CadanganPenggantiController::contoh');
    // BIB khusus di luar sistem pendaftaran (K268): buat beberapa nama, ubah, hapus, JPG per BIB, ZIP semua atau `?id[]=`.
    $routes->get('bib-khusus', 'BibKhususController::index');
    $routes->post('bib-khusus', 'BibKhususController::buat');
    $routes->post('bib-khusus/hapus', 'BibKhususController::hapus');
    $routes->get('bib-khusus/zip', 'BibKhususController::zip');
    $routes->get('bib-khusus/(:num)/ubah', 'BibKhususController::formUbah/$1');
    $routes->post('bib-khusus/(:num)/ubah', 'BibKhususController::ubah/$1');
    $routes->get('bib-khusus/(:num)/jpg', 'BibKhususController::jpg/$1');
    // Daftar peserta per nomor lomba (PDF, Excel), juga semua nomor satu kelompok umur.
    $routes->get('daftar-peserta', 'DaftarPesertaController::index');
    $routes->get('daftar-peserta/(:num)/(pdf|excel)', 'DaftarPesertaController::unduh/$1/$2');
    $routes->get('daftar-peserta/kelompok-umur/(:num)/(pdf|excel)', 'DaftarPesertaController::unduhKelompokUmur/$1/$2');
    // ---------- Akhir hari lomba (F8-03) ----------

    // ---------- Hasil lomba (F8-04, K124) ----------
    // Nomor lomba per kelompok umur, babak per nomor, isian prestasi per babak.
    $routes->get('hasil', 'HasilController::index');
    // Buku Hasil: hasil terbit semua nomor gaya contoh POPDA, semua hari atau `?hari=` (F15-15, K294).
    $routes->get('hasil/buku/pdf', 'HasilController::buku');
    // Buku Lomba: hasil lomba per hari, satu atau beberapa hari, dengan peringatan data belum lengkap (F17-32, K358).
    $routes->get('buku-lomba', 'BukuLombaController::index');
    $routes->get('buku-lomba/pdf', 'BukuLombaController::pdf');
    // Pengecekan Trilomba: langkah nomor gabungan dari nomor komponennya (F17-09, K330).
    $routes->get('hasil/trilomba', 'PengecekanTrilombaController::index');
    $routes->get('hasil/nomor/(:num)', 'HasilController::nomor/$1');
    $routes->get('hasil/nomor/(:num)/(pdf|excel)', 'HasilController::unduh/$1/$2');
    // Hanya hasil gabungan semua heat urut terbaik (F17-18, K343).
    $routes->get('hasil/nomor/(:num)/gabungan/(pdf|excel)', 'HasilController::unduhGabungan/$1/$2');
    $routes->get('hasil/nomor/(:num)/satu-tabel/(pdf|excel)', 'HasilController::unduhSatuTabel/$1/$2');
    // Flyer JPG hasil final, hanya nomor terbit (F14-07, K242).
    $routes->get('hasil/nomor/(:num)/jpg', 'HasilController::jpg/$1');
    $routes->post('hasil/nomor/(:num)/babak', 'HasilController::tambahBabak/$1');
    // Hasil gabungan dari nomor komponen, misalnya Trilomba (F17-01, K330).
    $routes->post('hasil/nomor/(:num)/komponen', 'HasilController::komponenGabungan/$1');
    $routes->post('hasil/nomor/(:num)/gabungkan', 'HasilController::gabungkan/$1');
    $routes->post('hasil/nomor/(:num)/terbitkan', 'HasilController::terbitkan/$1');
    $routes->post('hasil/nomor/(:num)/tarik', 'HasilController::tarik/$1');
    $routes->get('hasil/babak/(:num)', 'HasilController::babak/$1');
    $routes->post('hasil/babak/(:num)', 'HasilController::simpanHasil/$1');
    $routes->post('hasil/babak/(:num)/peserta', 'HasilController::peserta/$1');
    $routes->post('hasil/babak/(:num)/ubah', 'HasilController::ubahBabak/$1');
    $routes->post('hasil/babak/(:num)/hapus', 'HasilController::hapusBabak/$1');
    // ACC panitia hasil babak untuk videotron sebelum terbit (F17-42, K368).
    $routes->post('hasil/babak/(:num)/acc', 'HasilController::accPanitia/$1');
    // Kosongkan babak atau isi ulang dari peringkat teratas babak sebelumnya (F17-15, K341).
    $routes->post('hasil/babak/(:num)/kosongkan', 'HasilController::kosongkanBabak/$1');
    $routes->post('hasil/babak/(:num)/isi-ulang', 'HasilController::isiUlangBabak/$1');
    // Semua hasil babak urut prestasi terbaik semua heat, unduhan, dan terapkan peringkat gabungan (F17-07, K336).
    $routes->get('hasil/babak/(:num)/semua', 'HasilController::semua/$1');
    $routes->get('hasil/babak/(:num)/semua/(pdf|excel)', 'HasilController::unduhSemua/$1/$2');
    $routes->post('hasil/babak/(:num)/semua/terapkan', 'HasilController::terapkanGabungan/$1');
    // ---------- Akhir hasil lomba (F8-04) ----------

    // ---------- Rekor kejuaraan (F11-06, K172) ----------
    $routes->get('rekor', 'RekorController::index');
    $routes->get('rekor/tambah', 'RekorController::tambah');
    $routes->post('rekor', 'RekorController::buat');
    $routes->post('rekor/tampil', 'RekorController::tampil');
    $routes->get('rekor/(:num)/ubah', 'RekorController::ubah/$1');
    $routes->post('rekor/(:num)', 'RekorController::perbarui/$1');
    $routes->post('rekor/(:num)/hapus', 'RekorController::hapus/$1');
    // ---------- Akhir rekor kejuaraan ----------

    // ---------- Jadwal pertandingan (F9-07) ----------
    // Tanggal, jam mulai, dan lokasi semua babak; juga dari halaman babak.
    $routes->get('jadwal-pertandingan', 'JadwalPertandinganController::index');
    $routes->post('jadwal-pertandingan', 'JadwalPertandinganController::simpan');
    $routes->post('jadwal-pertandingan/nomor-acara', 'JadwalPertandinganController::nomorAcara');
    $routes->get('jadwal-pertandingan/(\d{4}-\d{2}-\d{2})/pdf', 'JadwalPertandinganController::pdf/$1');
    $routes->get('jadwal-pertandingan/(\d{4}-\d{2}-\d{2})/jpg', 'JadwalPertandinganController::jpg/$1');
    $routes->post('hasil/babak/(:num)/jadwal', 'JadwalPertandinganController::simpanBabak/$1');
    // Excel jadwal panitia, sesi, dan UPP (F12-11, K208, K209).
    $routes->get('jadwal-pertandingan/excel', 'JadwalPertandinganController::excel');
    $routes->get('jadwal-pertandingan/contoh', 'JadwalPertandinganController::contoh');
    $routes->post('jadwal-pertandingan/impor', 'JadwalPertandinganController::unggah');
    $routes->get('jadwal-pertandingan/impor', 'JadwalPertandinganController::pratinjau');
    $routes->post('jadwal-pertandingan/impor/simpan', 'JadwalPertandinganController::simpanImpor');
    $routes->post('jadwal-pertandingan/impor/batal', 'JadwalPertandinganController::batalImpor');
    // Sesi per hari, UPP, ISHOMA, dan komponen Trilomba (F13-04, K219–K221).
    $routes->post('jadwal-pertandingan/sesi', 'JadwalPertandinganController::tambahSesi');
    $routes->post('jadwal-pertandingan/sesi/(:num)', 'JadwalPertandinganController::ubahSesi/$1');
    $routes->post('jadwal-pertandingan/sesi/(:num)/hapus', 'JadwalPertandinganController::hapusSesi/$1');
    $routes->get('jadwal-pertandingan/butir/tambah', 'JadwalPertandinganController::butirBaru');
    $routes->post('jadwal-pertandingan/butir', 'JadwalPertandinganController::simpanButir');
    $routes->get('jadwal-pertandingan/butir/(:num)', 'JadwalPertandinganController::ubahButir/$1');
    $routes->post('jadwal-pertandingan/butir/(:num)', 'JadwalPertandinganController::simpanButir/$1');
    $routes->post('jadwal-pertandingan/butir/(:num)/hapus', 'JadwalPertandinganController::hapusButir/$1');
    // ---------- Akhir jadwal pertandingan ----------

    // ---------- Seri dan lintasan (F9-08) ----------
    // Aturan seri per nomor, bagi otomatis, geser, susun babak berikut, kunci, unduhan.
    $routes->get('seri', 'SeriController::index');
    $routes->post('seri/tampil', 'SeriController::tampil');
    $routes->get('seri/nomor/(:num)', 'SeriController::nomor/$1');
    $routes->post('seri/nomor/(:num)', 'SeriController::simpanAturan/$1');
    $routes->get('seri/nomor/(:num)/(pdf|excel)', 'SeriController::unduhNomor/$1/$2');
    $routes->get('seri/hari/(\d{4}-\d{2}-\d{2})/(pdf|excel)', 'SeriController::unduhHari/$1/$2');
    $routes->get('seri/babak/(:num)', 'SeriController::babak/$1');
    // Flyer JPG daftar start per heat, hanya babak yang dikunci (F14-07, K242).
    $routes->get('seri/babak/(:num)/jpg', 'SeriController::jpg/$1');
    // Lembar acara satu babak setelah dibagi, sama dengan halaman Buku Acara (F15-18, K294).
    $routes->get('seri/babak/(:num)/lembar-acara/pdf', 'BukuAcaraController::lembar/$1');
    $routes->post('seri/babak/(:num)/bagi', 'SeriController::bagi/$1');
    $routes->post('seri/babak/(:num)/geser', 'SeriController::geser/$1');
    // Tambah satu peserta ke heat yang sudah dibagi (F17-02, K331).
    $routes->post('seri/babak/(:num)/tambah', 'SeriController::tambah/$1');
    // Susun babak berikut: panitia mencentang yang lolos (F12-02, K196).
    $routes->get('seri/babak/(:num)/susun', 'SeriController::susun/$1');
    $routes->post('seri/babak/(:num)/susun', 'SeriController::simpanSusun/$1');
    $routes->post('seri/babak/(:num)/(kunci|buka)', 'SeriController::kunci/$1/$2');
    // ---------- Akhir seri dan lintasan ----------

    // ---------- Lembar juri (F9-09; foto lembar juri F13-02, K223) ----------
    // Daftar heat, cetak lembar juri, dan foto lembar juri per heat. Isian hasil
    // per baris dari ponsel ditolak (K223); hasil diisi di Isian wasit.
    $routes->get('juri', 'JuriController::index');
    $routes->get('juri/babak/(:num)', 'JuriController::babak/$1');
    $routes->get('juri/babak/(:num)/pdf', 'JuriController::pdf/$1');
    $routes->post('juri/babak/(:num)/foto', 'JuriController::unggah/$1');
    $routes->post('juri/babak/(:num)/(:num)', 'JuriController::simpan/$1/$2');
    $routes->get('juri/foto/(:num)', 'JuriController::foto/$1');
    $routes->post('juri/foto/(:num)/ganti', 'JuriController::ganti/$1');
    $routes->post('juri/foto/(:num)/hapus', 'JuriController::hapusFoto/$1');
    // ---------- Akhir lembar juri ----------

    // ---------- Isian wasit (F13-02, K223) ----------
    // Hasil dari lembar wasit per heat, untuk admin dan akun wasit.
    $routes->get('wasit', 'WasitController::index');
    $routes->get('wasit/babak/(:num)', 'WasitController::babak/$1');
    $routes->post('wasit/babak/(:num)', 'WasitController::simpan/$1');
    // Cetak lembar juri dari halaman babak wasit (K382).
    $routes->get('wasit/babak/(:num)/pdf', 'WasitController::pdf/$1');
    // Daftar ketinggian Lompat Tinggi untuk laporan (F15-14).
    $routes->post('wasit/babak/(:num)/ketinggian', 'WasitController::ketinggian/$1');
    // Pindai lembar satu heat (F17-08): hasilnya hanya mengisi kotak di layar.
    $routes->post('wasit/babak/(:num)/pindai', 'WasitController::pindai/$1');
    // Foto lembar hasil per heat (F17-45, K373): disimpan sebagai foto lembar juri.
    $routes->post('wasit/babak/(:num)/foto', 'WasitController::unggah/$1');
    $routes->post('wasit/foto/(:num)/ganti', 'WasitController::ganti/$1');
    $routes->post('wasit/foto/(:num)/hapus', 'WasitController::hapusFoto/$1');
    // ---------- Akhir isian wasit ----------

    // Klasemen sekolah per kelompok umur, semua nomor termasuk yang belum terbit (F8-05).
    $routes->get('klasemen', 'KlasemenController::index');
    $routes->get('klasemen/(pdf|excel)', 'KlasemenController::unduh/$1');
    // Flyer JPG juara umum dari nomor terbit: semua klasemen (ZIP) atau satu (F14-07, K242).
    $routes->get('klasemen/jpg', 'KlasemenController::jpg');
    $routes->get('klasemen/jpg/(ku-[a-z0-9-]+)', 'KlasemenController::jpg/$1');

    // Rekap juara 1–3 per kelompok klasemen, nama bisa diubah, unduh semua atau `?kelompok=` (F17-47, K375).
    $routes->get('rekap-juara', 'RekapJuaraController::index');
    $routes->get('rekap-juara/(pdf|excel)', 'RekapJuaraController::unduh/$1');
    $routes->post('rekap-juara/nama', 'RekapJuaraController::simpanNama');
    // Rekap perolehan medali per sekolah (F17-56, K385).
    $routes->get('rekap-juara/sekolah', 'RekapJuaraController::sekolah');
    $routes->get('rekap-juara/sekolah/(pdf|excel)', 'RekapJuaraController::unduhSekolah/$1');
    // Tab Juara umum: tiga besar tiap klasemen, unduh semua atau `?kelompok=` (K405).
    $routes->get('rekap-juara/juara-umum', 'RekapJuaraController::juaraUmum');
    $routes->get('rekap-juara/juara-umum/(pdf|excel)', 'RekapJuaraController::unduhJuaraUmum/$1');

    // Rekap juara per UPP untuk panitia, termasuk hasil Final belum terbit (F15-17, K276).
    $routes->get('rekap-upp', 'RekapUppController::index');
    $routes->get('rekap-upp/(:num)/pdf', 'RekapUppController::pdf/$1');
    $routes->get('rekap-upp/(\d{4}-\d{2}-\d{2})/pdf', 'RekapUppController::pdfHari/$1');

    // Buku Acara dan jadwal cetak, semua hari atau `?hari=` (F15-18, K294).
    $routes->get('buku-acara/pdf', 'BukuAcaraController::buku');
    // Menu Buku Acara: satu hari atau beberapa hari, pilihan ramping (F17-36, K362).
    $routes->get('buku-acara', 'BukuAcaraController::index');
    $routes->get('buku-acara/unduh', 'BukuAcaraController::unduh');
    $routes->get('jadwal-cetak/pdf', 'BukuAcaraController::jadwal');

    // Pengaturan (Tahap 2). Semua rute ditulis F2-01; pengendalinya dibuat
    // tugas masing-masing (rencana Tahap 2, "Rute"). Selama pengendalinya
    // belum ada, alamatnya menampilkan halaman tidak ditemukan.
    $routes->group('pengaturan', ['namespace' => 'App\Controllers\Admin\Pengaturan'], static function (RouteCollection $routes): void {
        $routes->get('/', 'BerandaPengaturanController::index');

        // Halaman satu formulir: tampilkan (`index`) dan simpan (`simpan`).
        foreach ([
            'acara'         => 'AcaraController',         // F2-02
            'pendaftaran'   => 'PendaftaranController',   // F2-02
            'pembayaran'    => 'PembayaranController',    // F2-05
            'halaman-depan' => 'HalamanDepanController',  // F2-05
        ] as $dasar => $pengendali) {
            $routes->get($dasar, $pengendali . '::index');
            $routes->post($dasar, $pengendali . '::simpan');
        }

        // ---------- Foto carousel halaman depan (F9-03) ----------
        $routes->post('halaman-depan/carousel', 'CarouselController::tambah');
        $routes->post('halaman-depan/carousel/(:num)/(naik|turun)', 'CarouselController::geser/$1/$2');
        $routes->post('halaman-depan/carousel/(:num)/hapus', 'CarouselController::hapus/$1');
        // ---------- Akhir foto carousel halaman depan ----------

        // Mode arsip seri di halaman Data acara (F15-03).
        $routes->post('acara/arsip', 'AcaraController::arsip');

        // Sakelar ganti atlet di halaman Pendaftaran (K188).
        $routes->post('pendaftaran/ganti-atlet', 'PendaftaranController::gantiAtlet');

        // Sakelar "Pendaftar memilih kelompok umur" di halaman Kelompok Umur (K134).
        $routes->post('kelompok-umur/pilihan', 'KelompokUmurController::pilihan');

        // Cara start banyak nomor sekaligus (F16-11, K326); sebelum pola daftar data.
        $routes->post('nomor-lomba/cara-start', 'NomorLombaController::caraStartMassal');

        // Halaman daftar data: pola yang sama untuk semuanya.
        foreach ([
            'kelompok-umur' => 'KelompokUmurController',  // F2-03
            'nomor-lomba'   => 'NomorLombaController',    // F2-04
            'jadwal'        => 'JadwalController',        // F2-06
            'kontak'        => 'KontakController',        // F2-06
            'unduhan'       => 'UnduhanController',       // F2-07
        ] as $dasar => $pengendali) {
            $routes->get($dasar, $pengendali . '::index');
            $routes->get($dasar . '/tambah', $pengendali . '::tambah');
            $routes->post($dasar, $pengendali . '::buat');
            $routes->get($dasar . '/(:num)/ubah', $pengendali . '::ubah/$1');
            $routes->post($dasar . '/(:num)', $pengendali . '::perbarui/$1');
            $routes->post($dasar . '/(:num)/hapus', $pengendali . '::hapus/$1');
        }

        // ---------- Bantuan dan FAQ (F9-04) ----------
        $routes->get('bantuan', 'FaqController::index');
        $routes->get('bantuan/tambah', 'FaqController::tambah');
        $routes->post('bantuan', 'FaqController::buat');
        $routes->post('bantuan/bawaan', 'FaqController::bawaan');
        $routes->get('bantuan/(:num)/ubah', 'FaqController::ubah/$1');
        $routes->post('bantuan/(:num)', 'FaqController::perbarui/$1');
        $routes->post('bantuan/(:num)/hapus', 'FaqController::hapus/$1');
        $routes->post('bantuan/(:num)/aktif', 'FaqController::aktif/$1');
        $routes->post('bantuan/(:num)/(naik|turun)', 'FaqController::pindah/$1/$2');
        // ---------- Akhir Bantuan dan FAQ ----------

        // ---------- Sakelar halaman Peserta publik (F9-12) ----------
        $routes->post('halaman-depan/peserta', 'HalamanPesertaController::simpan');
        // ---------- Akhir sakelar halaman Peserta ----------

        // ---------- Sakelar halaman Jadwal pertandingan (F9-07) ----------
        $routes->post('halaman-depan/jadwal', 'HalamanJadwalController::simpan');
        $routes->post('halaman-depan/jadwal/denah', 'HalamanJadwalController::denah');
        // ---------- Akhir sakelar halaman Jadwal pertandingan ----------

        // ---------- Cadangan (F11-11) ----------
        $routes->get('cadangan', 'CadanganController::index');
        $routes->post('cadangan/unduh', 'CadanganController::unduh');
        $routes->post('cadangan/impor', 'CadanganController::impor');
        $routes->get('cadangan/(Sebelum_Impor_[0-9_a-f]+\.zip)/unduh', 'CadanganController::unduhOtomatis/$1');
        // Salinan Cloudflare R2 (F11-21, K187).
        $routes->post('cadangan/r2', 'CadanganController::simpanR2');
        $routes->post('cadangan/r2/periksa', 'CadanganController::periksaR2');
        $routes->post('cadangan/r2/hapus', 'CadanganController::hapusR2');
        // ---------- Akhir cadangan ----------

        // ---------- Asisten AI Sobat MilkLife (F14-16, K255) ----------
        $routes->get('asisten', 'AsistenController::index');
        $routes->post('asisten', 'AsistenController::simpan');
        $routes->post('asisten/coba', 'AsistenController::coba');
        $routes->post('asisten/hapus-kunci', 'AsistenController::hapusKunci');
        $routes->get('asisten/pemakaian', 'AsistenController::pemakaian');
        $routes->post('asisten/pemakaian/hapus', 'AsistenController::hapusRiwayat');
        // ---------- Akhir asisten AI ----------

        // ---------- Galeri (F9-06) ----------
        $routes->get('galeri', 'GaleriController::index');
        $routes->get('galeri/tambah', 'GaleriController::tambah');
        $routes->post('galeri', 'GaleriController::buat');
        $routes->post('galeri/tampil', 'GaleriController::tampil');
        $routes->get('galeri/(:num)/ubah', 'GaleriController::ubah/$1');
        $routes->post('galeri/(:num)', 'GaleriController::perbarui/$1');
        $routes->post('galeri/(:num)/hapus', 'GaleriController::hapus/$1');
        $routes->post('galeri/(:num)/aktif', 'GaleriController::aktif/$1');
        $routes->post('galeri/(:num)/(naik|turun)', 'GaleriController::pindah/$1/$2');
        // Penyimpanan foto di Cloudflare R2 dan foto album (F15-01, K267).
        $routes->post('galeri/penyimpanan', 'GaleriController::simpanPenyimpanan');
        $routes->post('galeri/penyimpanan/hapus', 'GaleriController::hapusPenyimpanan');
        $routes->get('galeri/(:num)/foto', 'GaleriFotoController::index/$1');
        $routes->post('galeri/(:num)/foto/unggah', 'GaleriFotoController::unggah/$1');
        $routes->post('galeri/(:num)/foto/simpan', 'GaleriFotoController::simpan/$1');
        $routes->post('galeri/(:num)/foto/hapus', 'GaleriFotoController::hapus/$1');
        $routes->post('galeri/(:num)/foto/urutkan-nama', 'GaleriFotoController::urutkanNama/$1');
        $routes->post('galeri/(:num)/foto/(:num)/(naik|turun)', 'GaleriFotoController::pindah/$1/$2/$3');
        $routes->post('galeri/(:num)/foto/(:num)/sampul', 'GaleriFotoController::sampul/$1/$2');
        $routes->post('galeri/(:num)/foto/(:num)/aktif', 'GaleriFotoController::aktif/$1/$2');
        $routes->post('galeri/(:num)/foto/(:num)/hapus', 'GaleriFotoController::hapus/$1/$2');
        // ---------- Akhir galeri ----------

        // ---------- Tabel skor multi-lomba (F9-10) ----------
        // Daftar tabel, pasang tabel bawaan, tambah/hapus tabel; baris per komponen dan kategori.
        $routes->get('tabel-skor', 'TabelSkorController::index');
        $routes->post('tabel-skor', 'TabelSkorController::buat');
        $routes->post('tabel-skor/pasang', 'TabelSkorController::pasang');
        $routes->post('tabel-skor/(:num)/hapus', 'TabelSkorController::hapus/$1');
        $routes->get('tabel-skor/(:num)/([a-z0-9-]+)/(putra|putri)', 'TabelSkorController::baris/$1/$2/$3');
        $routes->post('tabel-skor/(:num)/([a-z0-9-]+)/(putra|putri)', 'TabelSkorController::simpanBaris/$1/$2/$3');
        $routes->post('tabel-skor/(:num)/([a-z0-9-]+)/(putra|putri)/hapus', 'TabelSkorController::hapusBaris/$1/$2/$3');
        $routes->post('tabel-skor/(:num)/([a-z0-9-]+)/(putra|putri)/impor', 'TabelSkorController::impor/$1/$2/$3');
        $routes->get('tabel-skor/(:num)/([a-z0-9-]+)/(putra|putri)/excel', 'TabelSkorController::excel/$1/$2/$3');
        // ---------- Akhir tabel skor (F9-10) ----------

        // ---------- Metode klasemen, Pengaturan > Hasil (F9-11) ----------
        $routes->get('hasil', 'MetodeKlasemenController::index');
        $routes->post('hasil', 'MetodeKlasemenController::simpan');
        // Aturan bagi heat dan lintasan babak lanjutan (F17-25, K350).
        $routes->get('aturan-bagi', 'AturanBagiController::index');
        $routes->post('aturan-bagi', 'AturanBagiController::simpan');
        $routes->post('aturan-bagi/bawaan', 'AturanBagiController::bawaan');
        // Aturan lolos Q kedatangan + q waktu ke babak berikutnya (F17-57, K406).
        $routes->get('aturan-lolos', 'AturanLolosController::index');
        $routes->post('aturan-lolos', 'AturanLolosController::simpan');
        $routes->post('aturan-lolos/bawaan', 'AturanLolosController::bawaan');
        // ---------- Akhir metode klasemen (F9-11) ----------

        // ---------- Akun juri dan wasit (F11-16, K181, K223) ----------
        // Satu akun per juri atau wasit; akun juri hanya bisa membuka Lembar juri dan Akun, akun wasit Isian wasit dan Akun.
        $routes->get('akun-juri', 'AkunJuriController::index');
        $routes->get('akun-juri/tambah', 'AkunJuriController::tambah');
        $routes->post('akun-juri', 'AkunJuriController::buat');
        $routes->get('akun-juri/(:num)/ubah', 'AkunJuriController::ubah/$1');
        $routes->post('akun-juri/(:num)', 'AkunJuriController::perbarui/$1');
        $routes->post('akun-juri/(:num)/hapus', 'AkunJuriController::hapus/$1');
        // ---------- Akhir akun juri dan wasit ----------

        // ---------- Tautan masuk (K383) ----------
        // Tautan sekali klik untuk masuk ke panel sebagai satu akun, buatan admin.
        $routes->get('tautan-masuk', 'TautanMasukController::index');
        $routes->post('tautan-masuk', 'TautanMasukController::buat');
        $routes->post('tautan-masuk/(:num)/cabut', 'TautanMasukController::cabut/$1');
        // ---------- Akhir tautan masuk ----------

        // ---------- Papan videotron (F9-13) ----------
        $routes->get('videotron', 'VideotronController::index');
        $routes->post('videotron', 'VideotronController::simpan');
        // ---------- Akhir papan videotron ----------

        // ---------- Buku Acara dan Buku Hasil (F15-18, K294) ----------
        $routes->get('buku', 'BukuController::index');
        $routes->post('buku', 'BukuController::simpan');
        // ---------- Akhir buku ----------

        // ---------- Teks berjalan dan jendela pengumuman (F12-06, K202) ----------
        $routes->get('teks-berjalan', 'TeksBerjalanController::index');
        $routes->post('teks-berjalan', 'TeksBerjalanController::buat');
        $routes->post('teks-berjalan/tampil', 'TeksBerjalanController::tampil');
        $routes->get('teks-berjalan/(:num)/ubah', 'TeksBerjalanController::ubah/$1');
        $routes->post('teks-berjalan/(:num)', 'TeksBerjalanController::perbarui/$1');
        $routes->post('teks-berjalan/(:num)/hapus', 'TeksBerjalanController::hapus/$1');
        $routes->post('teks-berjalan/(:num)/aktif', 'TeksBerjalanController::aktif/$1');
        $routes->post('teks-berjalan/(:num)/(naik|turun)', 'TeksBerjalanController::pindah/$1/$2');
        $routes->get('pengumuman', 'PengumumanController::index');
        $routes->post('pengumuman', 'PengumumanController::simpan');
        // Daftar jendela pengunjung (F13-14, K235): sakelar pengumuman dan jendela keputusan panitia.
        $routes->post('pengumuman/tampil', 'PengumumanController::tampil');
        $routes->get('pengumuman/keputusan', 'KeputusanPanitiaController::index');
        $routes->post('pengumuman/keputusan', 'KeputusanPanitiaController::simpan');
        $routes->post('pengumuman/keputusan/tampil', 'KeputusanPanitiaController::tampil');
        $routes->post('pengumuman/keputusan/bawaan', 'KeputusanPanitiaController::bawaan');
        // ---------- Akhir teks berjalan dan jendela pengumuman ----------

        // ---------- Istilah (F15-12, K273) ----------
        $routes->get('istilah', 'IstilahController::index');
        $routes->post('istilah', 'IstilahController::simpan');
        $routes->post('istilah/paket', 'IstilahController::paket');
        // ---------- Akhir istilah ----------

        // ---------- Sponsor (F15-40) ----------
        $routes->get('sponsor', 'SponsorController::index');
        $routes->post('sponsor', 'SponsorController::buat');
        $routes->get('sponsor/(:num)/ubah', 'SponsorController::ubah/$1');
        $routes->post('sponsor/(:num)', 'SponsorController::perbarui/$1');
        $routes->post('sponsor/(:num)/hapus', 'SponsorController::hapus/$1');
        $routes->post('sponsor/(:num)/tampil', 'SponsorController::tampil/$1');
        $routes->post('sponsor/(:num)/(naik|turun)', 'SponsorController::pindah/$1/$2');
        // ---------- Akhir sponsor ----------

        // ---------- Tahap dasbor (F16-07, K323) ----------
        // Langkah kartu Tahap berikutnya di dasbor admin.
        $routes->get('tahap-dasbor', 'TahapDasborController::index');
        $routes->post('tahap-dasbor', 'TahapDasborController::buat');
        $routes->get('tahap-dasbor/(:num)/ubah', 'TahapDasborController::ubah/$1');
        $routes->post('tahap-dasbor/(:num)', 'TahapDasborController::perbarui/$1');
        $routes->post('tahap-dasbor/(:num)/hapus', 'TahapDasborController::hapus/$1');
        $routes->post('tahap-dasbor/(:num)/(naik|turun)', 'TahapDasborController::pindah/$1/$2');
        // ---------- Akhir tahap dasbor ----------
    });
});
