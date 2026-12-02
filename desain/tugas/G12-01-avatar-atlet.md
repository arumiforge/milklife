# G12-01 Avatar atlet per kelompok umur dan jenis kelamin

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup (K204) |
| Dibuat | 1 Desember 2026 |
| Dipakai oleh | F12-09 (`komponen('avatar')`: daftar Atlet admin, rincian pendaftaran, Peserta publik, Cek Pendaftaran; daftar ulang menyusul) |
| Menggantikan | — (baru; selama berkas belum ada, halaman menampilkan lingkaran berwarna berinisial) |

## Tujuan

Daftar atlet tidak memakai foto asli atlet. Setiap atlet tampil dengan **avatar lingkaran sederhana** yang hanya dibedakan oleh **kelompok umur (KU)** dan **jenis kelamin** (putra/putri), jadi sepuluh gambar dipakai bergantian untuk ribuan atlet. Avatar berdiri di samping nama atlet, jadi gambarnya cukup memberi kesan "anak seusia KU ini, putra atau putri", bukan potret orang tertentu.

Gaya: **anime olahraga 2D cel-shaded** sesuai `AGENTS.md` bagian "Gaya bersama" dan rujukan `desain/referensi/gaya-anime-lintasan.webp`. Tanpa teks, huruf, angka, titik hiasan, atau halftone. Logo hanya hasil tempel berkas resmi (lihat bagian Logo).

**Pengecualian larangan bentuk (K204):** pemilik meminta avatar **berbentuk lingkaran**. Untuk brief ini saja, latar lingkaran berwarna diperbolehkan, bahkan wajib. Larangan lain di `AGENTS.md` tetap berlaku.

## Keluaran

Folder `public/aset/gambar/avatar/`. Sepuluh berkas, `<n>` = angka KU (`8`, `10`, `12`, `15`, `18`). Nama berkas harus persis, karena halaman mencarinya dengan nama itu.

| Berkas | Ukuran | Format | Paling besar |
|---|---|---|---|
| `ku-<n>-putra.webp` | 256 × 256 | WebP **dengan alfa**, kualitas 85 | 25 KB |
| `ku-<n>-putri.webp` | 256 × 256 | WebP **dengan alfa**, kualitas 85 | 25 KB |

## Cara dipasang

Komponen `app/Views/komponen/avatar.php` menaruh gambar di dalam lingkaran `rounded-full overflow-hidden` berukuran **32 px** (tabel admin, Cek Pendaftaran), **40 px** (Peserta publik), atau **56 px**, dengan `object-cover`. Di layar retina gambar tampil 64–112 piksel layar, jadi 256 × 256 cukup tajam. Cincin tipis putra (biru muda) atau putri (magenta muda) digambar halaman di luar lingkaran, **bukan** bagian gambar.

Karena tampil sangat kecil:

- Bentuk dibuat **besar dan tegas**: garis tinta tebal (sekitar 5–6 px di gambar sumber), bayangan cel dua tingkat, tanpa detail halus (helai rambut tipis, pola kain, latar ramai) yang hilang di 32 px.
- Perbedaan putra dan putri serta perbedaan usia harus tetap terbaca di **32 px**: siluet rambut atau jilbab, bentuk wajah, dan lebar bahu.
- Avatar selalu berdampingan dengan nama yang ditulis halaman, jadi wajah dibuat ramah dan umum, bukan tokoh yang terlalu khas.

## Bentuk tiap gambar

- **Lingkaran penuh** berdiameter 256 px menyentuh keempat tepi kanvas, tepi halus (*antialias*). Di luar lingkaran **transparan** (alfa 0).
- Latar lingkaran berwarna khas KU (tabel di bawah), boleh diberi dua atau tiga garis kecepatan miring berwarna sedikit lebih terang atau gelap dari latar. Tanpa titik, pola, atau gradasi ramai.
- **Kepala dan bahu** (*bust*), menghadap depan atau sedikit tiga perempat, wajah tersenyum percaya diri, sumber cahaya dari kiri atas seperti G10-01.
- Puncak kepala di sekitar 14–18% dari atas, mata di sekitar 42–46% tinggi, dagu di sekitar 64–68%. Bahu dan kaus terpotong tepi bawah lingkaran. Kepala di tengah mendatar.
- Wajah dan rambut tidak menyentuh tepi lingkaran kecuali bahu di bawah.
- Tanpa benda lain (medali, bola, nomor dada, aksesori merek).

### Warna dan ciri tiap KU

Warna latar lingkaran **sama persis** dengan lingkaran cadangan di halaman (`App\Libraries\AvatarAtlet::WARNA`), supaya gambar dan cadangan terasa satu keluarga.

| KU | Usia tampak | Latar lingkaran | Kaus | Putra | Putri |
|---|---|---|---|---|---|
| 8 | 7–8 tahun (SD kelas bawah): pipi bulat, mata besar, leher pendek | Oranye `#C4461B` | Biru muda `#9BCCEC` | Rambut pendek berantakan | Rambut dikuncir dua pendek |
| 10 | 9–10 tahun (SD kelas tengah) | Magenta `#C8004B` | Biru `#234987` | Rambut ikal pendek (mirip tokoh D G10-01) | Rambut kuncir kuda (mirip tokoh A G10-01) |
| 12 | 11–12 tahun (SD kelas atas): wajah mulai lonjong | Biru `#234987` | Oranye `#E85F31` | Rambut pendek rapi berponi samping | **Berjilbab olahraga** biru tua `#021F7B` |
| 15 | 13–15 tahun (SMP): remaja awal, bahu lebih lebar | Biru muda `#9BCCEC` | Biru tua `#021F7B` | Rambut cepak, ikat kepala oranye | **Berjilbab olahraga** biru tua (mirip tokoh B G10-01) |
| 18 | 16–18 tahun (SMA): remaja akhir, rahang lebih tegas | Biru tua `#021F7B` | Oranye `#E85F31` | Rambut pendek (mirip tokoh C G10-01) | Rambut panjang diikat ke belakang |

- Proporsi anak usia sekolah yang wajar, **bukan chibi** dan bukan dewasa. Usia harus terlihat bertambah dari KU 8 ke KU 18 bila sepuluh gambar dijajarkan.
- Kaus olahraga sopan berleher bulat, warna dari tabel; jilbab olahraga rapi menutup leher.
- Warna kulit beragam khas anak Indonesia di antara sepuluh gambar.
- **Tanpa wajah orang sungguhan**: semua tokoh orisinal, tidak menyerupai atlet, artis, atau tokoh anime tertentu. Foto `sumber/foto-acara/` tidak dipakai.

## Logo di kaus (K153)

Kaus digambar dengan **area dada polos** (tanpa huruf, angka, atau simbol). Setelah gambar jadi, logo resmi `sumber/logo/logo-milklife-athletics-challenge.webp` **ditempel apa adanya** dengan skrip pasca-proses (Pillow): diperkecil sekitar 18–22% lebar dada, di dada kiri atau tengah yang terlihat di atas tepi bawah lingkaran, sedikit perspektif mengikuti badan, warna tidak diubah, dan tetap di dalam lingkaran. Bila dada yang terlihat terlalu sempit sehingga logo terpotong tepi lingkaran, logo tidak ditempel di gambar itu. Logo **tidak pernah** digambar model. Skrip penempelan tidak di-commit; langkahnya ditulis di `desain/catatan/G12-01.md`.

## Pasca-proses

1. Buat gambar lebih besar (misalnya 1024 × 1024), lalu perkecil ke 256 × 256 dengan *resampling* Lanczos.
2. Tempel logo (bagian di atas) sebelum masker lingkaran.
3. Terapkan masker lingkaran berdiameter 256 px dengan tepi halus 1–2 px; di luar masker alfa 0.
4. Simpan WebP alfa kualitas 85, tanpa metadata (EXIF/XMP) dan tanpa atribusi alat.

## Pemeriksaan sebelum PR

- Sepuluh berkas ada dengan nama persis; masing-masing 256 × 256, berkanal alfa, paling besar 25 KB.
- Piksel pojok (0,0), (255,0), (0,255), (255,255) beralfa 0; piksel tengah (128,128) beralfa 255.
- Warna latar lingkaran di dekat tepi atas (misalnya piksel (128,12)) sesuai tabel, selisih tiap kanal paling banyak 12.
- Di ukuran **32 px** dan **40 px**, putra dan putri tiap KU bisa dibedakan, dan urutan usia KU 8 → KU 18 terlihat.
- Tanpa teks, angka, merek selain logo tempelan, wajah realistis, titik hiasan, atau bingkai.

## Catatan

- Pratinjau di **deskripsi PR**: kisi 5 kolom (KU 8 sampai KU 18) × 2 baris (putra, putri) di ukuran 96 px, lalu kisi yang sama di 40 px dan 32 px di atas latar putih dengan cincin 2 px (putra `#9BCCEC`, putri `#F0005A` 50%) berjarak 1 px, seperti di halaman. Sertakan satu baris tabel contoh: avatar 32 px di sebelah nama karangan.
- Tulis di `desain/catatan/G12-01.md`: berkas, ukuran, besar, warna latar terukur, dan ringkasan prompt tiap gambar.

## Selesai bila

Sepuluh berkas sesuai tabel ada di `public/aset/gambar/avatar/` dan `desain/catatan/G12-01.md` ada. Setelah digabung, avatar langsung tampil menggantikan lingkaran berinisial tanpa perubahan kode.
