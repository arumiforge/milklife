# F14-17 BIB cadangan dan daftar cadangan di panel

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Panitia mencetak BIB cadangan per KU yang nomornya melanjutkan nomor terakhir KU itu, dan nomor itu benar-benar dipakai atlet pengganti atau atlet baru. Panel punya daftar BIB cadangan, cadangan regu estafet, dan riwayat ganti atlet (K256). **Mendesak:** BIB diambil sekolah Selasa 8 Desember 2026 pukul 13.00.

## Hasil

### Pemesanan nomor

- [x] Tabel baru `bib_cadangan` (migrasi): `id`, `kelompok_umur_id`, `nomor_dada` (unik), `atlet_id` (null = belum dipakai), `dipakai_pada`, `dibuat_pada`, `dibuat_oleh`.
- [x] `app/Libraries/Panel/BibCadangan.php`: `tambah(kuId, jumlah)` memesan nomor lewat `NomorDada::bagikan()` dengan kunci baris awalan yang sama seperti `StatusPembayaran::beriNomorDada()` (nomor terakhir = maks(`nomor_terakhir` awalan, nomor tertinggi di `atlet`, nomor tertinggi di `bib_cadangan`)), lalu menaikkan `nomor_terakhir`. Awalan penuh = tidak ada yang dipesan dan pesan jelas. `lepas(kuId, jumlah)` hanya melepas cadangan belum dipakai dari nomor terbesar, dan menurunkan `nomor_terakhir` hanya bila nomor itu memang yang terakhir.
- [x] `StatusPembayaran::beriNomorDada()` (dipakai Lunas dan `GantiAtlet`): untuk tiap KU, ambil dulu cadangan belum dipakai dengan nomor terkecil (`FOR UPDATE`), tandai `atlet_id` dan `dipakai_pada`; sisanya nomor baru seperti sekarang. Batal Lunas yang mengembalikan nomor atlet: nomor yang berasal dari cadangan kembali menjadi cadangan belum dipakai, bukan hilang.
- [x] `UrutkanNomorDada` (urutkan ulang per sekolah) dan `nomor:reset`/`ResetNomorDada`: tentukan perilaku aman dan uji. Usulan: urutkan ulang ditolak bila ada cadangan yang sudah dipakai; bila semua cadangan belum dipakai, cadangan dipesan ulang setelah nomor terakhir yang baru dengan jumlah sama; reset menghapus semua cadangan. Catat pilihan di PR.
- [x] Semua tindakan tercatat di Riwayat admin.

### Halaman panel "Cadangan dan pengganti"

- [x] Menu di kelompok hari lomba dekat "Cetak BIB" (hanya admin; juri dan wasit ditolak seperti halaman lain). Tiga tab dengan alamat sendiri (pola tab admin yang ada):
  - **BIB cadangan**: kartu per KU (cadangan dipesan, sudah dipakai, sisa) dengan isian jumlah tambah dan tombol lepas (konfirmasi); tabel nomor, KU, keadaan (pil "Belum dipakai"/"Dipakai"), nama atlet, sekolah, menggantikan siapa (dari `atlet_diganti` bila ada), waktu dipakai. Tombol cetak PDF dan ZIP JPG cadangan belum dipakai, per KU dan semua, dengan pilihan kertas bila F14-04 sudah digabung.
  - **Cadangan regu**: anggota berperan `cadangan` per nomor lomba beregu dan regu: nomor lomba, KU, regu, nama, sekolah, BIB, keadaan Ikut/Tidak ikut; hanya pendaftaran Lunas; saringan nomor lomba, KU, sekolah.
  - **Ganti atlet**: dari tabel `atlet_diganti`: waktu, sekolah, KU, atlet lama dan BIB lama, atlet baru dan BIB baru, apakah BIB baru dari cadangan, admin.
- [x] Tiap tab: tabel bernomor, bersaringan, berhalaman (`data-tabel-klien` atau sisi server bila banyak), keadaan kosong `komponen('kosong')`, unduh Excel.

### Cetak BIB cadangan

- [x] `CetakBib`/`GambarBib`/`TampilanBib`: mode cadangan memakai latar, logo, KU, dan nomor yang sama dengan BIB biasa (K205, K206); baris nama dan sekolah diganti dua garis isian tipis (putih bergaris tepi hitam tipis seperti teks, atau hitam bila tanpa latar), dengan label kecil "Nama" dan "Sekolah". Nama berkas `BIB_Cadangan_<KU>.pdf` / `.zip`.

### Uji

- [x] Pemesanan melanjutkan nomor terakhir dan pindah awalan; awalan penuh ditolak; ganti atlet dan Lunas baru memakai cadangan terkecil dulu lalu nomor baru; batal Lunas mengembalikan cadangan; lepas hanya yang belum dipakai; perilaku urutkan ulang dan reset; tiga tab dan Excel; cetak PDF cadangan berisi garis isian tanpa nama; akses juri/wasit ditolak.

## Berkas dan uji

Migrasi baru, `app/Libraries/Panel/BibCadangan.php` (baru), `app/Libraries/Panel/StatusPembayaran.php`, `app/Libraries/Panel/GantiAtlet.php`, `app/Libraries/Panel/UrutkanNomorDada.php`, `app/Commands/ResetNomorDada.php`, `app/Libraries/HariLomba/CetakBib.php`, `GambarBib.php`, `TampilanBib.php`, controller dan view baru di panel, `app/Config/Routes.php`, `app/Libraries/Panel/MenuAdmin.php`, ekspor cadangan bila tabel baru perlu didaftarkan (`app/Libraries/Cadangan/`). Uji `--filter "BibCadangan|NomorDada|StatusPembayaran|GantiAtlet|CetakBib|UrutkanNomorDada|MenuAdmin|Cadangan"` lalu seluruh suite.

## Selesai bila

Uji lulus; contoh PDF BIB cadangan dan tangkapan layar ketiga tab (data karangan) dilampirkan di PR; usulan baris PETA-KODE dan langkah deploy (migrasi) ditulis di PR.

## Catatan

Pesan pemilik 4 Desember 2026: "untuk BIB, bisa ditambahkan cadangan, mengikuti nomor urutan terakhir di masing-masing KU. cek apakah peserta cadangan ada daftar sendiri di panel, jika belum buatkan sekalian." Wawancara: dipesan di panel (bukan cetak saja), garis isian nama, ketiga daftar (pemakai BIB cadangan, cadangan regu estafet, riwayat ganti atlet).

## Catatan pelaksana (4 Desember 2026)

- Tabel `bib_cadangan`: `atlet_id` ON DELETE SET NULL. Nomor yang sudah dipakai tetap dipakai lewat `dipakai_pada` walau atletnya dihapus (misalnya diganti lagi), jadi tidak pernah dibagikan ulang (K11). Nama pemakainya di tab BIB cadangan diambil dari `atlet_diganti`.
- Batal Lunas di aplikasi ini (`kembaliMenunggu`) tidak mengembalikan nomor atlet (K11), jadi "mengembalikan cadangan" berlaku saat Lunas atau Ganti atlet gagal di tengah jalan (misalnya awalan KU lain penuh): seluruh transaksi dibatalkan dan cadangan tetap belum dipakai. Diuji.
- Urutkan ulang: ditolak bila ada cadangan yang sudah dipakai (nomornya mungkin sudah tertulis di BIB yang dibagikan). Bila semua belum dipakai, cadangan dihapus lalu dipesan ulang dengan jumlah sama per KU tepat setelah nomor atlet terakhir yang baru, termasuk KU yang hanya punya cadangan. Halaman Nomor atlet menjelaskan ini sebelum tombol ditekan. Reset (`nomor-dada:reset`) menghapus semua cadangan dan menyebut jumlahnya di pertanyaan konfirmasi.
- Pemesanan dibatasi 1–200 per kali (`BibCadangan::JUMLAH_MAKS`). Awalan yang tidak cukup untuk semua nomor: tidak ada yang dipesan.
- Cetak BIB biasa tidak punya pilihan kertas setelah F14-04 (ukuran BIB tetap, dua per A4), jadi cetak cadangan juga tidak. Nama berkas memakai akhiran acara yang sama dengan Cetak BIB: `BIB_Cadangan_<KU>_<Acara>_<Tahun>.pdf`/`.zip`, `BIB_Cadangan_Semua_…` untuk semua KU.
- Ekspor dan pulihkan cadangan data (`app/Libraries/Cadangan/`) otomatis ikut membawa tabel baru; tidak perlu didaftarkan.
- Deploy: `php spark migrate --all` (tabel baru `bib_cadangan`).
