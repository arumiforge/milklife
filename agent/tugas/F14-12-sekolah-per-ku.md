# F14-12 Menu Sekolah per KU

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Panitia melihat berapa sekolah (tim) yang ikut di tiap kelompok umur, bukan jumlah atletnya (K249).

## Hasil

- [ ] Menu baru "Sekolah per KU" di panel admin (dekat Atlet/Analitik; nama di menu ponsel ringkas), hanya untuk admin, alamat `admin/sekolah-per-ku`.
- [ ] Pustaka tanpa ketergantungan HTTP (pola `Panel\Analitik*`): sekolah = `COALESCE(NULLIF(npsn, ''), CONCAT('#', pendaftaran.id))`; hanya pendaftaran `lunas`; atlet yang ditandai Tidak ikut di daftar ulang tidak dihitung, sehingga sekolah yang semua atletnya di KU itu Tidak ikut tidak dihitung di KU itu. Anggota regu beregu ikut menjadikan sekolahnya terhitung di KU regu itu.
- [ ] Sekolah yang ikut di beberapa KU dihitung di **masing-masing** KU (misalnya SD Unggulan punya atlet KU 10 dan KU 12: terhitung 1 di KU 10 dan 1 di KU 12); baris Jumlah menghitungnya sekali. Identitas sekolah NPSN, bukan nama: dua sekolah bernama sama dengan NPSN berbeda dihitung dua dan di daftar sekolah dibedakan dengan kabupaten dan NPSN.
- [ ] Tabel ringkas per KU (urutan KU pengaturan): Sekolah (total unik), Sekolah putra, Sekolah putri, ditambah baris Jumlah (sekolah unik semua KU, bukan penjumlahan). Kartu angka di atas: total sekolah unik dan jumlah KU.
- [ ] Rincian per KU (klik baris atau tab KU): daftar nama sekolah, kabupaten, jumlah atlet putra/putri di KU itu, bernomor urut, bisa dicari dan diurutkan (pola tabel panel); dan tabel jumlah sekolah per nomor lomba di KU itu (putra dan putri terpisah bila nomornya terpisah).
- [ ] Unduh Excel: satu berkas dengan lembar Ringkas, satu lembar per KU (daftar sekolah), dan lembar Per nomor lomba; nilai ditulis sebagai teks/angka eksplisit seperti ekspor lain.
- [ ] Keadaan kosong bila belum ada pendaftaran Lunas.
- [ ] Uji: sekolah dihitung sekali per KU walau banyak atlet; sekolah yang sama di KU 10 dan KU 12 terhitung di keduanya dan sekali di Jumlah; dua sekolah bernama sama dengan NPSN berbeda terhitung dua; Menunggu tidak dihitung; Tidak ikut tidak dihitung; sekolah tanpa NPSN; putra/putri; per nomor lomba; Excel terbuat; akses juri/wasit ditolak.

## Berkas dan uji

Pustaka baru di `app/Libraries/Panel/` (misalnya `SekolahPerKu.php`), controller baru `app/Controllers/Admin/SekolahPerKuController.php`, view baru `app/Views/admin/sekolah_per_ku/`, `app/Config/Routes.php`, menu admin (`app/Views/tata_letak/` menu panel dan daftar menu juri/wasit bila ada allowlist), uji baru. Uji `--filter "SekolahPerKu|MenuAdmin|PeranJuri"`.

## Selesai bila

Uji lulus; halaman dicoba di 1366 px dan 390 px dengan data uji (nama karangan).

## Catatan

Pesan pemilik 4 Desember 2026: "buat menu baru jumlah tim per KU, misal KU 10 ada berapa sekolah/tim yang daftar, jadi bukan jumlah peserta atletnya. juga kirimin total sekolahnya per KU aja". Pertanyaan pemilik 4 Desember 2026: sekolah bernama sama di KU 10 dan KU 12 tetap dihitung sendiri-sendiri di tiap KU — ya. Angka per KU sementara bisa dilihat di Analitik > Pendaftaran & peserta, tabel "Atlet per kelompok umur", kolom Sekolah (menghitung semua status).
