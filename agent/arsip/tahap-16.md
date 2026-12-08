# Arsip Tahap 16 — Tampilan hari lomba dan panel admin ringkas

Selesai: 8 Desember 2026

Tahap 16 direncanakan 8 Desember 2026 dari pesan dan wawancara pemilik (K317–K326) dan dikerjakan pada hari yang sama, selama masa lomba, sebagai pengecualian pemilik K317. Satu sesi koordinator menjalankan empat gelombang dengan paling banyak tiga sub-agen paralel (K212). Server diperbarui sekali setelah semua tugas beres, kapan pun waktunya (K327, #404). Sisipan pemilik K328 (#417) mengubah menu bawah ponsel masa lomba. Penutupan F16-10 memperbarui panduan admin hari lomba (revisi 22), rancangan web (revisi 65), panduan pemasangan produksi (revisi 31), dan PDF-nya, serta menulis daftar periksa deploy Tahap 16 di `PROGRES.md`.


Direncanakan 8 Desember 2026 dari pesan dan wawancara pemilik (K317–K326). Dikerjakan **selama lomba** sebagai pengecualian pemilik (K317): PR hijau langsung digabung, dan **server diperbarui sekali setelah semua tugas Tahap 16 beres, kapan pun waktunya** (K327, menggantikan aturan pemasangan malam hari K317 butir 2). Diperiksa 8 Desember: tidak ada PR terbuka atau tugas tersisa yang sudah menangani permintaan ini. Paling banyak tiga sub-agen sekaligus (K212); berkas bersama `app/Config/Routes.php` dan `masukan.css` dirapikan koordinator saat rebase.

| Tugas | Status | Gelombang | PR |
|---|---|---|---|
| [F16-11 Cara start banyak nomor sekaligus](../tugas/F16-11-cara-start-massal.md) (K326) | selesai | 1 | #405 |
| [F16-01 Kapsul kepala bergradasi saat digulir, kaki putih empat kolom, Sponsor rata tengah](../tugas/F16-01-kepala-kaki-sponsor.md) (K318) | selesai | 1 | #406 |
| [F16-03 Halaman Cek Jadwal](../tugas/F16-03-cek-jadwal.md) (K319 butir 1) | selesai | 1 | #407 |
| [F16-04 Unduh jadwal publik PDF/JPG tanpa ZIP](../tugas/F16-04-unduh-jadwal-gambar.md) (K320) | selesai | 2 | #409 |
| [F16-02 Tombol kepala, hero, dan menu diatur dari panel](../tugas/F16-02-tombol-menu-diatur.md) (K319) | selesai | 2 | #411 |
| [F16-07 Tahap berikutnya di dasbor diatur dari panel](../tugas/F16-07-tahap-dasbor-diatur.md) (K323; migrasi `2026-12-09-100000`) | selesai | 2 | #410 |
| [F16-05 UPP dan ISHOMA di menu Istilah](../tugas/F16-05-istilah-upp-ishoma.md) (K321) | selesai | 3 | #412 |
| [F16-08 Tabel panel ringkas](../tugas/F16-08-tabel-admin-ringkas.md) (K324) | selesai | 3 | #414 |
| [F16-09 Pil di halaman Pengaturan yang penuh](../tugas/F16-09-pil-pengaturan.md) (K325) | selesai | 3 | #415 |
| [F16-06 Jendela pesan untuk tindakan penting](../tugas/F16-06-jendela-pesan-admin.md) (K322) | selesai | 4 | #418 |
| Menu bawah ponsel masa lomba tanpa Cek Jadwal (K328, sisipan pemilik) | selesai | sisipan | #417 |
| [F16-10 Penutupan Tahap 16](../tugas/F16-10-penutupan-tahap-16.md) | selesai | akhir | PR penutupan |

Urutan gelombang mengikuti berkas yang disentuh dan kebutuhan hari lomba: F16-11 paling dulu karena cara start harus terisi sebelum heat dibagi (K326); F16-02 menunggu kaki F16-01 dan rute Cek Jadwal F16-03; F16-05 menunggu bagian unduh `jadwal/index.php` F16-04; F16-08 menunggu kolom centang F16-11 di `nomor_lomba/index.php`; F16-09 menunggu bagian Tombol dan menu F16-02 di `halaman_depan.php`; F16-06 menyentuh banyak pengendali sehingga berjalan sendiri setelah F16-08 dan F16-09.

Catatan gelombang 1 (untuk tugas berikutnya atau penutupan F16-10):

- Komentar blok F15-31 di `masukan.css` (sekitar baris 2280) masih menyebut "kaki tiga kolom" di antara permukaan bergradasi; ganti menjadi "baris bawah kaki dan kapsul kepala" saat ada PR yang menyentuh blok itu (F16-01 tidak boleh menyentuhnya).
- `HasilCaraStartTest::testJudulSeriDanTempatHasil` bisa gagal bergantung urutan uji di satu basis data ("Section 1" alih-alih "Kelompok 1", sisa Istilah dari uji lain); terjadi juga di `main` sebelum F16-11. Belum diperbaiki.
- Formulir ubah satu nomor belum mencatat riwayat admin saat cara start diganti (pengisian massal F16-11 mencatatnya); tindak lanjut kecil bila pemilik mau.
- Cek Jadwal memakai sebutan keadaan halaman Jadwal (Belum mulai, Berlangsung, Selesai) dan menampilkan 30 atlet pertama dengan ajakan mempersempit pencarian bila lebih.

Catatan gelombang 2 dan F16-05:

- Deploy Tahap 16 menjalankan migrasi `2026-12-09-100000_BuatTabelLangkahDasbor` (F16-07, hanya menambah tabel `langkah_dasbor`); langkah dasbor terisi sendiri saat dasbor pertama dibuka (delapan langkah lama, termasuk klasemen, bukan tujuh seperti K323). Tanggal langkah disalin dari Agenda sekali saat terisi dan tidak mengikuti ubahan Agenda sesudahnya.
- Jadwal publik JPG (F16-04): hari dengan satu gambar bernama `jadwal-<hari>.jpg` tanpa `-1`; hari dengan banyak gambar `-1`, `-2`, dan seterusnya.
- **Untuk dikonfirmasi pemilik (F16-02, K319):** (1) selama pendaftaran dibuka dan Jadwal menyala, tombol hero kedua tetap "Lihat jadwal lomba" (perilaku F15-40), bukan Cek Pendaftaran seperti bunyi K319 butir 2; (2) pilihan tombol kepala admin hanya mengganti tombol Cek, Daftar tetap di sebelahnya selama pendaftaran dibuka; label pengganti hanya untuk tombol yang dipilih; (3) mode arsip: hero mengabaikan pilihan admin, kepala dan menu tetap mengikuti; (4) Bagikan, notifikasi, dan Pasang aplikasi hanya bisa Lainnya atau Sembunyi; (5) pada Otomatis, butir yang sudah menjadi tombol kepala disembunyikan dari menu. `app/Config/HalamanDepan.php` masih menyimpan bawaan `bilah_atas_*` untuk pembacaan awal sekali.
- **Untuk dikonfirmasi pemilik (F16-05, K321):** judul ringkasan UPP di Buku Acara tetap "Upacara Penghormatan Pemenang" (sebutan panitia) selama kepanjangan UPP di Istilah masih bawaan, sedangkan keluaran lain memakai "upacara penyerahan piala"; satu baris di `BukuAcara::judulUpp()` bila pemilik ingin satu sebutan.

Catatan gelombang 3:

- Tabel panel ringkas (F16-08): Galeri foto dan daftar hari Lembar juri/Isian wasit berhalaman 24 (bukan 25 seperti K324) supaya kisi 2 dan 3 kolom berakhir penuh; Daftar peserta hari lomba tidak berhalaman (dikelompokkan per KU). Bilah saringan Nomor lomba masih dua baris di 1024 px; tabel lebar (Atlet, Rekap kehadiran per atlet) tetap bergulir mendatar di dalam bingkainya.
- Pil Pengaturan (F16-09): nama dan pengelompokan pil sedikit berbeda dari berkas tugas (Pendaftaran "Batas dan regu" termasuk Tampilan usia; isian WhatsApp di pil Tombol dan menu; Buku "Kaki halaman" terpisah dari "Kop dan logo"; Sobat MilkLife pil "Sambungan"; Pengumuman pil "Pratinjau"; Cadangan impor di "Unduh dan impor"). Tautan lama berjangkar (`cadangan#salinan-r2`) dialihkan ke pil yang benar. Menyalakan Pengumuman tanpa judul kini kembali ke `?tab=pengumuman#judul` dengan pesan.

Sisipan pemilik 8 Desember (K328): menu bawah ponsel pada masa lomba tanpa Cek Jadwal (labelnya terpotong): Beranda, Jadwal, Hasil, Bantuan, Bagikan (`MenuPublik::bawah()`, #417).

Catatan gelombang 4:

- Jendela pesan panel (F16-06): simpanan dan tindakan penting memakai `pesan_jendela()` (jendela `<dialog>` dengan daftar yang berubah, mis. "Batas atlet per sekolah pada satu nomor: 25 → 30"); `pesan_sukses` biasa menjadi pesan singkat yang hilang sendiri sekitar 6 detik; `pesan_galat` biasa menjadi jendela "Belum berhasil". Galat yang menyertai isian bertanda merah tetap kotak lewat `->with('pesan_singkat', true)` (Jadwal, Hasil, Seri, Tabel skor, dan enam halaman hari lomba seperti Daftar ulang). Pengendali baru ikut pola ini. Tanpa migrasi.
- **Untuk dikonfirmasi pemilik (F16-06, K322):** (1) bila jendela dan galat datang bersama, galat tampil sebagai kotak di bawah jendela (mis. peringatan Seri bagi bahwa batas 3 atlet per sekolah tidak terpenuhi); (2) jendela pendaftaran massal menjadi peringatan kuning bila sebagian baris tidak berubah, galat merah hanya bila tidak ada yang berhasil.

Catatan penutupan:

- Dokumen agen: #404 (K327), #408, #413, #416, #419, dan PR penutupan F16-10.
- Pemasangan: per 8 Desember 2026 belum ada PR Tahap 16 yang tercatat terpasang di server. Daftar periksa deploy Tahap 16 ada di `PROGRES.md` bagian Berikutnya; deploy itu sekaligus memasang Tahap 15 bila belum.
- Tidak diperiksa agen di perangkat nyata: kapsul kepala bergradasi dan menu bawah ponsel di Android dan iPhone, unduhan JPG jadwal di ponsel.
