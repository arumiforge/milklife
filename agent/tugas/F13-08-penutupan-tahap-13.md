# F13-08 Penutupan Tahap 13

| | |
|---|---|
| Tahap | 13 — Hari lomba Seri 2 |
| Dibuat | 2 Desember 2026 |

## Tujuan

Panduan admin hari lomba sesuai alur baru dan Tahap 13 tercatat selesai.

## Hasil

- [ ] `dokumen/final/panduan-admin-hari-lomba.md` direvisi (baris revisi): jam 24 jam, Cetak BIB baru, batal di Rekap kehadiran, jadwal sesi/UPP/ISHOMA dan `jadwal:awal`, foto lembar juri, isian wasit dan akun wasit, hapus babak, denah.
- [ ] PDF dibuat ulang dengan `php spark dokumen:pdf`.
- [ ] `agent/PETA-KODE.md` diperbarui dari usulan laporan sub-agen; Tahap 13 dipindah ke `agent/arsip/tahap-13.md`; `agent/PROGRES.md` berisi langkah server.

## Berkas dan uji

Dokumen dan berkas agen saja. `vendor/bin/phpunit --filter Dokumen` bila ada.

## Selesai bila

CI hijau dan PDF ikut di PR.

## Catatan

Dikerjakan koordinator setelah semua PR tergabung. K215.

Sudah dikerjakan di cabang `pw/sleepy-dirac-2088ne` (draf): panduan bagian 1.4 (hapus babak), 1.8 (Cetak BIB), 1.9 (akun juri dan wasit), 2.1 (batal di Rekap kehadiran), 3.1 (lembar juri, foto, isian wasit), 3.4 (Alur isian), 3.5 (babak berikut tampil setelah terbit), tabel menu, ringkasan alur, daftar periksa, dan tabel masalah. Belum: baris revisi 6 di kepala panduan, jam 24 jam/tanpa WIB di seluruh panduan, bagian 1.5 (jadwal, F13-04), bagian dari F13-07 dan F13-09, `rancangan-web-pendaftaran.md` (ZIP campur), PETA-KODE, arsip, PDF.

## Catatan penutupan dari laporan sub-agen

Usulan baris PETA-KODE, teks panduan, dan langkah server per tugas (disalin dari laporan sub-agen):

## F13-06 (#274)
PETA-KODE Daftar ulang row: after "rekap per sekolah/atlet (berhalaman, saringan, urut, Excel, PDF)" add "; batal BIB diambil dan Ikut/Tidak ikut langsung dari rekap (F13-06, K224): tombol dari kunci JSON `batal` (`RekapDaftarUlang::batal()`), dialog `konfirmasi.js`, kirim `rekap` + `kueri` lalu kembali ke rekap yang sama dengan saringan/urut/halaman dan jangkar `#sekolah-<id>`/`#atlet-<id>`; kolom digabung supaya nama sekolah utuh dan kolom status terlihat di 1366 px (Excel/PDF tetap lengkap)". JS: `daftar-ulang-rekap` (bentuk sekolahRekap, bibRekap, atletRekap, sekolahAtletRekap, verifikasiRekap), `konfirmasi`, `tabel-admin`.
Guide (Rekap kehadiran, after step 3): "Bila salah menandai, batalkan langsung dari rekap. Di **Per sekolah**, tekan **Batalkan BIB diambil** di kolom Daftar ulang; sekolah kembali **Belum** daftar ulang, tanda Ikut/Tidak ikut atletnya tetap. Di **Per atlet**, tekan **Batalkan Ikut** atau **Batalkan Tidak ikut** di kolom Verifikasi; atlet kembali **Belum diverifikasi** (atlet Tidak ikut masuk lagi ke pembagian heat dan daftar peserta). Periksa nama di jendela konfirmasi, lalu tekan **Ya, batalkan**. Halaman kembali ke rekap dengan saringan dan halaman yang sama, baris itu disorot, dan pembatalan tercatat di **Riwayat**. Setelah itu tandai lagi dengan benar di halaman **Daftar ulang** (tekan ID pendaftaran di baris itu)." Troubleshooting row "Atlet salah ditandai Ikut atau Tidak ikut" (~line 657): add "…atau tekan **Batalkan Ikut/Tidak ikut** di Rekap kehadiran per atlet."
Note: merged columns lose sort by ID/NPSN/kabupaten (still filter/search).
## F13-01 (#275)
PETA-KODE Hari lomba row: URL `nomor-atlet/cetak[/pdf|/contoh|/data|/tampilan]`, `nomor-atlet/cetak/sekolah/<npsn|p<id>>/(pdf|zip)`, `nomor-atlet/cetak/semua/(gambar|pdf)`; replace "ZIP (K137)" with "tabel sekolah (`TabelLarik`, urut nama alami, saringan KU dan kabupaten) dan unduhan terpisah: ZIP gambar JPG (per sekolah; semua sekolah satu folder per sekolah) dan ZIP PDF semua sekolah (satu PDF per sekolah) (K137, K216)"; JS `konfirmasi`, `tabel-admin`, `cetak-bib`.
Docs outdated: rancangan-web-pendaftaran.md lines 157, 702–707 (mixed ZIP) + revision row + PDF; panduan-admin-hari-lomba.md ~line 246 "Unduh semua sekolah (ZIP)".
Guide: Semua gambar (ZIP JPG) for print shop (folder per sekolah); Semua PDF for self print (2 BIB/A4, cut dashed line); per school Gambar (ZIP JPG) or PDF; find via search/KU/kabupaten filter; KU filter only narrows list, download has all athletes of school; downloads take minutes (demo 221 JPG 78 MB 16 s); sample image "Coba lagi"; phone: scroll table sideways to Unduh.
## F13-03 (#276)
PETA-KODE new row: | Jam 24 jam (F13-03, K217) | isian di `admin/jadwal-pertandingan`, `admin/hasil/babak/(:num)`, `admin/pengaturan/pendaftaran`, `admin/pengaturan/jadwal` | `Admin/Pengaturan/PendaftaranController`, `Admin/Pengaturan/JadwalController` | `jam_id()`, `urai_jam()`, `pesan_jam_salah()`, `urai_tanggal_jam()`, `periksa_tanggal_jam()`, `pisah_tanggal_jam()` di `Helpers/aplikasi_helper.php`; `Bantuan/FaqTanpaWib` (langkah `data:sesuaikan`) | `komponen/isian_jam.php`, `komponen/isian_tanggal_jam.php` | `isian-jam` (`window.IsianJam`) | u `FungsiBantuJamTest`, f `PengaturanPendaftaranTest`, `PengaturanJadwalTest`, `JadwalPertandinganTest`, b `SesuaikanDataTest` |; add isian_jam, isian_tanggal_jam to Komponen row.
Server: `php spark data:sesuaikan` (FAQ WIB removal).
## F13-05 (#277)
PETA-KODE Hasil lomba row add: "hapus babak apa pun namanya (F13-05, K224 butir 2): `HasilLomba::hapusBabak()` bertransaksi (kunci baris, lepas dan hitung ulang rekor, Riwayat `RiwayatAdmin::HAPUS_BABAK`), `infoHapus()` dan `pesanHapus()` untuk dialog (hasil terbit, babak berikut); tombol Hapus dan Susun babak berikut per babak di `admin/hasil/nomor`; kotak Alur isian di `admin/hasil/babak` (seri, lembar juri, foto, isian wasit `admin/wasit/babak/<id>`, periksa, Terbitkan, susun), bagian sekunder dilipat". Tests add f `HapusBabakTest`. Riwayat row: add `HasilLomba` caller (`HAPUS_BABAK`). Test filter list hasil: add `HapusBabak`.
Guide: "Menghapus babak" + "Alur isian hasil" 8 steps (see F13-05 report text) + note: after nomor published, next round visible publicly while typed → Tarik kembali first if undesired.
Follow-ups for F13-07: seri page shows Susun before heats/results, no link to juri/hasil after lock (`admin/seri/babak.php`); Susun page "Babak tujuan" label twice and "Babak baru: Final Final" (`admin/seri/susun.php`). Later: Q mark missing in admin/public results tables (`hasil/_tabel_tw.php`); Susun warning when nomor already published.
## F13-02 (#278)
PETA-KODE rows (replace Peran juri + Aturan nomor/lembar juri rows; add Isian wasit): `Hasil/FotoLembarJuri` (periksa, kecilkan 2000px/2MB + thumbnail 480, HEIC bila Imagick, simpan, ganti, hapus, bersihkanYatim lazily, hak ubah per peran); `Hasil/IsianWasit` (simpan heat lewat `simpanHasil()`, galat sebut baris "BIB x Nama:", riwayat `isian_wasit`); `Hasil/LembarJuri` (daftar babak dgn jumlah foto/sesi, heat(), namaSeri(), saring(), isianBaris(), ringkas(); tidak menyimpan hasil); `Admin/JuriController` (daftar heat, babak, PDF lembar juri, unggah/ganti/hapus/sajikan foto `admin/juri/foto/<id>`; rute simpan lama 410/redirect); `Admin/WasitController` (`admin/wasit`, `admin/wasit/babak/(:num)`, simpan per heat JSON atau tanpa skrip); views `admin/juri/{index,babak,_daftar_babak,_foto_seri,_penampil_foto}.php`, `admin/wasit/{index,babak}.php`; JS `admin-juri.js` (buka/tutup semua, penampil foto panel samping/layar penuh, kecilkan sebelum unggah), `admin-wasit.js` (simpan per heat, tombol X, tanda belum tersimpan); `lembar-juri.js` dihapus; `Filters/AdminFilter` `bolehUntuk()`, `halamanAwal()`, `pesanPeran()` juri+wasit; tabel `foto_lembar_juri` (2026-12-03-000100). Tests: f `FotoLembarJuriTest`, `WasitTest`, `LembarJuriTest`, `PeranJuriTest`.
Server: migrate; writable/unggahan/lembar-juri/ writable by web user (created on first upload); aset:minify; optional Imagick HEIC.
Guide text Juri/Wasit/Admin: see F13-02 report (saved below).
Juri: Masuk dengan akun juri, Anda langsung sampai di Lembar juri. Pilih babak, tekan **Cetak lembar juri**, lalu isi lembar kertasnya di lapangan. Setelah heat selesai, buka heat itu, tekan **Pilih atau ambil foto**, lalu **Unggah foto**. Pastikan seluruh lembar terlihat jelas. Boleh lebih dari satu foto per heat. Foto yang salah bisa diganti atau dihapus oleh juri yang mengunggahnya, atau oleh admin.
Wasit: Masuk dengan akun wasit, Anda langsung sampai di Isian wasit. Pilih babak, lalu buka heat-nya. Tekan foto lembar juri untuk melihatnya: di laptop foto tampil di samping kartu, jadi Anda bisa mengetik sambil membaca. Isi lintasan, peringkat, urutan tiba, dan prestasi tiap atlet dari lembar wasit, lalu tekan **Simpan seri n**. Bila ada kartu bertanda merah, betulkan isiannya lalu simpan lagi. Selama masih ada kartu merah, tidak ada isian heat itu yang tersimpan.
Admin: Buat akun di Pengaturan > Akun juri dan wasit, lalu pilih perannya. Kedua halaman ada di menu Hari lomba. Hasil tampil di halaman publik setelah Anda menekan Terbitkan di halaman hasil nomor.
Follow-ups (F13-07): Alur isian "Cetak lembar juri" step link → `admin/juri/babak/<id>/pdf`; `admin/hasil/babak.php` ~line 94 NM text "Lembar juri" → "Isian wasit"; HasilLomba comments lines 34, 373 mention lembar juri saving.
## F13-05 guide text (full)
**Menghapus babak.** Buka Hasil lomba, pilih nomornya, lalu tekan Hapus di babak yang salah dibuat. Tombol yang sama juga ada di atas tabel hasil di halaman babak. Semua babak bisa dihapus, juga babak bernama lama seperti "Heat 1". Ikut terhapus: semua hasil peserta babak itu, pembagian seri dan lintasannya, serta jadwalnya. Rekor dihitung ulang sendiri. Penghapusan tercatat di menu Riwayat. Bila hasil nomor itu sudah terbit, jendela konfirmasi menyarankan Tarik kembali dulu. Bila babak itu sudah dipakai menyusun babak berikut (misalnya Final), Final tetap ada, tetapi tanda lolos (Q) dari babak yang dihapus hilang. Nomor acara babak yang dihapus tidak diisi ulang di Jadwal. Penghapusan tidak bisa dibatalkan.
Alur isian hasil 8 langkah: 1 Buat babak di halaman nomor. 2 Bagi seri dan kunci di Seri dan lintasan. 3 Cetak lembar juri. 4 Foto lembar juri tiap heat lalu unggah. 5 Isi hasil dari lembar wasit di halaman isian wasit; foto tampil di sampingnya. 6 Periksa tabel hasil. 7 Terbitkan di halaman nomor. 8 Susun babak berikut: centang yang lolos, pilih babak tujuan, ulangi dari langkah 2.
Catatan: setelah nomor terbit, babak berikutnya langsung tampil di halaman publik dan isiannya terlihat saat diketik. Bila tidak ingin begitu, Tarik kembali dulu, lalu terbitkan lagi setelah Final selesai diisi.


## F13-04 (#279)

PETA-KODE:
- Ganti baris 57 (Excel, sesi, UPP): `| Jadwal dari Excel panitia, sesi, UPP/ISHOMA, komponen Trilomba (F12-11, F13-04, K208, K219–K221): Excel satu baris per seri + lembar "Sesi dan acara lain"; sesi per hari di tabel sesi_lomba, bernomor lintas hari (SesiLomba::beriNomor(), kelompokkan(), kunciBaris()); butir UPP/ISHOMA/komponen di tabel butir_jadwal (ButirJadwal); babak Trilomba diganti baris komponennya di publik, PDF, Excel (barisHari(..., true)) | jadwal-pertandingan/excel, …/contoh, …/impor[...], POST …/sesi[/(:num)[/hapus]], GET …/butir/tambah?jenis=, POST …/butir, GET/POST …/butir/(:num), POST …/butir/(:num)/hapus | Admin/JadwalPertandinganController | Hasil/SesiLomba, Hasil/ButirJadwal, Hasil/JadwalExcel, Hasil/ImporJadwal (cocokkan()) | admin/jadwal_pertandingan/index.php, _baris.php, butir.php, impor.php, jadwal/index.php, jadwal/pdf.php | admin-jadwal-pertandingan, isian-jam, konfirmasi | u JadwalExcelSesiTest, f ImporJadwalPanitiaTest, JadwalSesiButirTest |`
- Baris baru: `| Jadwal bawaan Seri 2 (F13-04, K218–K221): data/jadwal/jadwal-seri-2.json dipasang php spark jadwal:awal [--ya] (rencana, konfirmasi, satu transaksi, aman diulang; babak berhasil/seri dikunci dilewati; nomor acara bentrok dilepas); disarankan pembaruan:periksa bila jadwal kosong | CLI | Commands/JadwalAwal | Hasil/JadwalBawaan (rencana(), pasang(), jadwalKosong()), PemeriksaPembaruan (periksaJadwal) | - | - | b JadwalAwalTest, PeriksaPembaruanTest |`
- Baris baru: `| Denah venue (F13-04, K222): tampil di Jadwal publik, ikut Unduhan (DataAwal::UNDUHAN, langkah data:sesuaikan denahUnduhan() sekali, penanda Denah.unduhan_dipasang), ganti/kembalikan di Pengaturan > Halaman depan | POST admin/pengaturan/halaman-depan/jadwal/denah | Admin/Pengaturan/HalamanJadwalController::denah() | Hasil/DenahVenue, Config/Denah (gambar), aset/gambar/jadwal/denah-venue-seri-2.webp | jadwal/index.php ([data-denah]), admin/pengaturan/_halaman_jadwal.php | konfirmasi | f JadwalSesiButirTest, b DenahUnduhanTest |`
- Baris Lembar juri: tambah "saringan sesi memakai SesiLomba::semua()/kunciBaris() (sesi-<nomor> lintas hari)". Baris 20 (Jadwal publik): "blok UPP (F12-11, K209)" → "butir UPP/ISHOMA dan komponen Trilomba (K220, K221), denah venue (K222)". Baris 56: tambah "Isi berurutan dengan centang per baris/sesi/hari". Daftar filter uji (baris 123): tambah `JadwalSesiButir|JadwalAwal|DenahUnduhan`.

Langkah server: `php spark migrate --all`, `php spark data:sesuaikan` (denah ke Unduhan), `php spark jadwal:awal` (jawab y atau `--ya`), `php spark pembaruan:periksa`, `aset:minify`.

Keputusan sub-agen: baris 168 gambar mengulang Final Lari 800 m putra KU 18 → disimpan sebagai seri 2 acara 165 (08.15), nomor 168 tidak dipakai (83 nomor); isian Hari berupa daftar hari lomba bila tanggal lomba diisi; hanya tanggal baru/berubah yang diperiksa di luar hari lomba; baris babak Trilomba tetap di admin, publik/PDF/Excel hanya komponen; tombol Hapus sesi berupa ikon.
Pertanyaan terbuka: hari 2 09.00 dibaca Kanga's Escape Putri dan Formula 1 Putra (cocok UPP 11.00); UPP hari 3 16.00 "Lari 400M" → KU 15; UPP hari 4 16.00 "1500M" → KU 18; jam tidak urut (109/110 setelah 108, 155 setelah 154, 171 setelah 170) disimpan apa adanya dan ditandai. `PaketPendaftaran` (paket pindah server) belum memuat `sesi_lomba` dan `butir_jadwal`: setelah impor, jalankan `jadwal:awal` lagi (calon tugas lanjutan).

## F13-09 (#281)

PETA-KODE:
- Halaman depan (F9-03): Pustaka tambah `gelembungAtlet()` setelah `faqTeratas()` dan `GelembungAtlet` (Our Athletes: 12 atlet acak dari kumpulan 48 di tembolok 5 menit, pendaftaran Lunas yang ikut, tanpa NISN/tanggal lahir, F13-09, K228); View "sekali per hari" → "sekali per jam (K226)"; `_tokoh` "Our Athletes" gelembung atlet, angka ringkas, tokoh G10-01 (F10-10, F13-09); kartu ajakan `tata_letak/_ajakan_aplikasi` (F13-09, K227); JS `gelembung-atlet` (gelembung bergantian, Jeda, mati saat kurangi gerak); `localStorage` waktu, sekali per jam (K226).
- Jadwal pertandingan (F9-07) publik dan Hasil lomba publik (F8-04): View tambah kartu ajakan pasang aplikasi `tata_letak/_ajakan_aplikasi` (F13-09).
- Pasang aplikasi (F12-05, K201): banner `[data-banner-aplikasi]` di `_aplikasi_publik.php` (tidak di wizard), kartu `tata_letak/_ajakan_aplikasi.php` (F13-09, K227); JS banner muncul setelah semua jendela ditutup, "Nanti" 3 hari (`localStorage` `milklife-banner-aplikasi`); uji f `HalamanDepanAtletAplikasiTest`.
- Avatar atlet (F12-09, K204): buang `cek_pendaftaran/_kartu.php` dari daftar pemakai, tambah gelembung Our Athletes `beranda/_tokoh.php`; Cek Pendaftaran tanpa avatar (K229); uji `HalamanDepanAtletAplikasiTest`.
- Gaya editorial (F10-05): tombol berart punya lapisan warna padat setinggi satu baris di bawah kuas, terbaca walau gambar kuas tidak ada (F13-09, K226).
- Perintah `data:sesuaikan`: tambah teks agenda ambil BIB tanpa "berstatus Lunas" (`JADWAL_BIB_F12`, F13-09, K225).

Panduan: istilah "terverifikasi" di halaman publik umum, "Lunas" tetap di Cek Pendaftaran, bukti PDF, panel; jendela keputusan sekali per jam (Cek Pendaftaran tetap setiap hasil cek); banner "Pasang aplikasi di HP Anda" setelah jendela ditutup, "Nanti" 3 hari, iPhone petunjuk, kartu ajakan di halaman depan, Jadwal, Hasil; Our Athletes atlet terverifikasi acak, tanpa atlet Tidak ikut, hanya saat halaman Peserta menyala, data terlambat paling lama 5 menit; teks Bantuan yang menyebut "Lunas" boleh diganti admin.

Langkah server: `php spark aset:minify`, `php spark data:sesuaikan` (teks agenda ambil BIB). Tanpa migrasi.

Keputusan sub-agen: banner menunggu semua jendela ditutup; gelembung hanya saat Peserta menyala (angka selalu); tembolok 5 menit; banner juga disembunyikan 3 hari setelah prompt pasang peramban ditolak atau petunjuk iPhone dibuka; tanpa banner di wizard; jawaban Bantuan yang menyebut "Lunas" dibiarkan; teks agenda lewat `data:sesuaikan`.

## F13-07 (#280)

PETA-KODE:
- Seri, lintasan, dan alur babak (F9-08): View `admin/seri/` (`index.php` satu tabel semua babak dengan saringan KU/Hari/Status dan kotak Langkah berikutnya, F13-07; `babak.php` kotak langkah berikutnya; `susun.php` peringatan hasil sudah terbit); Pustaka `SeriLintasan::keadaan()` (status dan langkah per babak); uji `SeriRingkasTest`.
- Dasbor: `admin/dasbor.php` (`details#angka-tambahan` dan `details#grafik-dasbor` terlipat, angka tidak diulang, F13-07).
- Pengaturan: nomor lomba satu tabel dengan kolom KU, saringan KU dan belum lengkap di server (F13-07).
- Panel ringkas (F11-10): pembacaan tata letak dikumpulkan sekali per halaman supaya halaman besar (Sekolah > Nama desa) tidak lambat (F13-07).

Panduan: §1.2 langkah 2 (Nomor lomba satu tabel, saringan Kelompok umur, Ubah/ikon pensil, Cari); §2.1 akhir (Dasbor angka sekali, Angka lain dan Grafik terlipat, Angka lain terbuka bila ada bukti bayar perlu diperiksa); §2.4 langkah 1 (kotak Langkah berikutnya, tabel Semua babak, Status Belum dibagi, Bagi seri) dan setelah langkah 6 (Nomor tanpa babak, Tidak dilombakan di bawah tabel); §3.4 (Susun babak berikut muncul setelah seri dibagi dan hasil ada; peringatan di Susun bila hasil sudah terbit, Tarik kembali; setelah dikunci halaman seri babak menautkan Lembar juri, Isian wasit, Hasil).

Langkah server: `php spark aset:minify`. Tanpa migrasi.

Keputusan sub-agen: saringan KU Nomor lomba tetap di server (tautan `?kelompok-umur=` dan alih setelah simpan tetap jalan), 100 baris per halaman, kolom No dibuang; di ponsel kolom Aktif disembunyikan (lencana di bawah nama); tombol Tampilkan hanya tanpa JS; teks pengantar Lembar juri, Isian wasit, Hasil lomba, Daftar peserta diringkas; tinggi halaman 1366/390 px: Dasbor 5402→2399/9083→4697, Seri dan lintasan 5033→2227/9521→4936, Nomor lomba 6944→5031/7258→5679.
