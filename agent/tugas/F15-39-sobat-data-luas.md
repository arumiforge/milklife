# F15-39 Sobat MilkLife membaca peserta, heat, hasil, keadaan pendaftaran sekolah, dan ofisial

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300, dipasang begitu siap) |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 14, sejajar dengan F15-37 dan F15-40 (boleh lebih awal bila pemilik meminta; berkasnya terpisah dari tugas lain) |
| Keputusan | K306; K255, K264 |

## Tujuan

Orang tua dan ofisial bisa bertanya ke Sobat "kapan anak saya lomba", "heat berapa", "hasilnya berapa", "pendaftaran sekolah kami sudah lunas?", dan mendapat jawaban dari data web tanpa data pribadi yang dilarang.

## Latar

`App\Libraries\Asisten\IndeksKonten` membangun potongan dari isi halaman publik saja; `peserta()` (sekitar baris 566) dan `rekor()` hanya bila halamannya menyala; heat dan lintasan tidak diindeks; keadaan pendaftaran dan ofisial tidak pernah dibaca.

## Hasil

- [ ] **Peserta** selalu diindeks (juga bila halaman Peserta mati): per atlet satu potongan berisi nama, sekolah, BIB (bila ada), KU, tahun lahir, putra/putri, dan nomor lomba yang diikuti; tautan ke `/peserta?cari=` hanya bila halaman Peserta menyala.
- [ ] **Heat dan lintasan** yang sudah dikunci: per atlet per babak (nomor, babak, heat, lintasan/urutan, hari, jam); tautan ke halaman babak bila halaman Jadwal menyala. Babak yang belum dikunci tidak dibaca.
- [ ] **Hasil terbit, klasemen, rekor**: seperti sekarang ditambah prestasi dan peringkat per atlet; rekor diindeks walau halaman Rekor mati (tanpa tautan).
- [ ] **Keadaan pendaftaran per sekolah**: nama sekolah, keadaan (Menunggu/Lunas/Ditolak, label web), jumlah atlet, daftar ulang sudah/belum. Tanpa nominal, rekening, bukti bayar, ID pendaftaran, kode bukti; tautan ke Cek Pendaftaran tanpa kueri.
- [ ] **Ofisial**: nama ofisial atau pendamping per sekolah, tanpa nomor WA dan foto.
- [ ] **Daftar larangan di satu tempat** (konstanta kolom yang tidak pernah dibaca: NISN, NIK, WA/telepon, tanggal lahir lengkap, foto, alamat, berkas, catatan admin, nominal, bukti, ID, kode bukti) dan uji yang memastikan tidak satu pun potongan memuat nilai kolom itu dari data uji (nama dan angka contoh dicari di semua potongan).
- [ ] Pembersih jawaban (`PembersihJawaban`) menolak pola NISN (10 digit), nomor WA (`08…`/`62…`), dan tanggal lahir lengkap bila model mengarangnya.
- [ ] Prompt sistem dan teks bantuan panel Sobat menyebut cakupan baru; jawaban mode arahan (tanpa AI) ikut memakai potongan baru.
- [ ] Indeks tetap cepat untuk 1.641 atlet dan ratusan babak (tembolok dan sidik yang ada; tambahkan tabel `atlet`, `pendaftaran`, `babak`, `hasil`, dan tabel heat ke `TABEL_SIDIK`).

## Berkas dan uji

`app/Libraries/Asisten/{IndeksKonten,Asisten,PembersihJawaban,TeksAsisten}.php`, teks panel `app/Views/admin/pengaturan/asisten*` (teks saja). Uji: `vendor/bin/phpunit --filter "Asisten"`.

## Selesai bila

Uji lulus, termasuk uji larangan kolom dan uji pertanyaan contoh ("kapan Budi Santoso lomba?", "heat berapa BIB 1023?", "pendaftaran SD Contoh 1 sudah lunas?") dengan data uji bernama karangan.
