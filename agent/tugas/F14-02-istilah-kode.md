# F14-02 Istilah Kode menggantikan nomor acara

| | |
|---|---|
| Tahap | 14 — Penyempurnaan sebelum hari lomba Seri 2 |
| Dibuat | 4 Desember 2026 |

## Tujuan

Nomor 101, 102, … disebut "Kode" di semua tempat, bukan "nomor acara" atau "Acara" (K240).

## Hasil

- [x] Semua teks antarmuka, PDF, Excel (kepala kolom), videotron, pesan, Riwayat, dan tanya-jawab bawaan memakai "Kode" (misalnya "Kode 101", kolom "Kode", tombol "Beri kode", "Kode sudah dipakai babak lain").
- [x] Impor Excel jadwal tetap menerima kepala kolom lama ("Acara", "No. Acara") selain "Kode".
- [x] Tanya-jawab bawaan yang sudah tersimpan di server diperbarui lewat `data:sesuaikan` (hanya bila teksnya masih bawaan), dan `pembaruan:periksa` menandainya.
- [x] Nama kolom data (`nomor_acara`), alamat, nama kelas, dan pengaturan nama acara (`Acara.*`, "MilkLife Athletics Challenge") tidak berubah.
- [x] Panduan admin hari lomba (`dokumen/final/panduan-admin-hari-lomba.md`) diubah langsung dengan baris revisi dan PDF-nya dibuat ulang (`php spark dokumen:pdf`).
- [x] Uji terdampak disesuaikan.

## Berkas dan uji

Hasil `grep -rni "nomor acara\|No\. acara\|>Acara<\|'Acara'\|acara [0-9]"` di `app/` dan `public/aset/js/` (sekitar 40 berkas, antara lain `app/Views/jadwal/`, `app/Views/seri/pdf.php`, `app/Views/layar/`, `app/Views/admin/jadwal_pertandingan/`, `app/Libraries/Hasil/Jadwal*.php`, `ImporJadwal.php`, `TampilanVideotron.php`, `FaqBawaan.php`, `SesuaikanData.php`, `PemeriksaPembaruan.php`). Kerjakan sebelum F14-04 karena berkas PDF dipakai bersama. Uji: `--filter "Jadwal|Videotron|Seri|NomorAcara|Faq|SesuaikanData"`.

## Selesai bila

Uji terdampak lulus dan `grep -rni "nomor acara"` di `app/Views` tidak menemukan teks tampilan.

## Catatan

Pesan pemilik 4 Desember 2026: "acara kan isinya kode 101 dst, ganti semua penamaannya jadi Kode, bukan acara karena aneh".

Catatan pelaksana (4 Desember 2026):

- Sebutan label diubah di satu tempat: `JadwalPertandingan::labelAcara()` kini "Kode 101" dan `awalanAcara()` "Kode 101 · ", jadi judul babak di Hasil, Heat dan lintasan, Lembar juri, Isian wasit, halaman publik, dan PDF ikut berubah tanpa menyentuh berkas tampilan itu. Nama metode, kolom `nomor_acara`, pengaturan `NomorAcara.awal`, alamat `admin/jadwal-pertandingan/nomor-acara`, dan jangkar `#nomor-acara` tetap.
- Panel Jadwal pertandingan: bagian "Beri kode berurutan", isian "Kode awal", tombol dan konfirmasi "Beri kode", kolom dan kotak "Kode". Pesan: "Kode 101 sudah dipakai …. Pilih kode lain.", "Kode 101 kembar.", "Isi kodenya di kolom Kode.", "Jam tidak urut: lebih awal dari Kode 101 …", dan "Kode 201 sampai 203 diberikan berurutan menurut jadwal (3 kode)." Formulir butir dan jadwal babak di halaman Hasil berlabel "Kode".
- Excel: kepala kolom "Kode" di Excel hasil, Excel heat dan lintasan, tabel Analitik "Babak dan heat", dan lembar "Sesi dan acara lain" jadwal. Nama lembar itu tetap, karena "acara lain" di sana berarti UPP dan ISHOMA, bukan nomor 101.
- Impor Excel jadwal memang tidak pernah membaca kolom nomor 101 (`ImporJadwal`: kode tidak disentuh), jadi kolom "Kode", "Acara", atau "No. Acara" diterima dan dilewati. Uji `testKolomKodeAtauAcaraLamaTidakMengganggu` memastikannya, termasuk lembar "Sesi dan acara lain" unduhan lama yang tetap dilewati.
- Tanya-jawab bawaan: pertanyaan menjadi "Apa itu Kode, misalnya Kode 101?". Server lama diperbarui lewat langkah baru `Bantuan\FaqKode` di `data:sesuaikan` (sesudah `FaqHeat`, penanda `Bantuan.faqKode`, dinyalakan juga oleh `faq:awal`): pertanyaan dan kalimat yang masih persis bawaan diganti, tulisan admin tidak disentuh; `pembaruan:periksa` menandainya lewat `SesuaikanData::sesuaikan(..., false)`. `FAQ_TAHAP_11` memakai pertanyaan baru dan menganggap pertanyaan lama sudah ada, supaya tidak tercipta salinan kedua.
- Keluaran perintah `jadwal:awal` juga memakai "Kode" ("baris berkode", "Kode yang dilepas dari babak lain").
- Videotron tidak menampilkan nomor 101, jadi tidak ada yang diubah di sana. Riwayat tidak punya catatan yang menyebut nomor acara.
- Belum diubah karena di luar berkas tugas: `dokumen/final/rancangan-web-pendaftaran.md` dan `dokumen/final/panduan-pemasangan-produksi.md` masih menyebut "nomor acara"; komentar kolom di migrasi lama tetap.
