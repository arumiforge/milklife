# F15-08 Timpa jadwal dengan jadwal FIKS panitia

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Gelombang 1, sejajar dengan F15-09; sebelum lomba, pengecualian K260 butir 1 (K278) |
| Keputusan | K271, K275, K278 |

## Tujuan

Admin bisa mengganti jadwal di web dengan jadwal FIKS panitia lewat satu perintah server, termasuk babak yang sudah punya daftar heat atau hasil uji coba yang belum terbit, tanpa membongkar babak terbit.

## Latar

- Berkas FIKS (dari pemilik, tidak disimpan di repo) dibandingkan dengan `data/jadwal/jadwal-seri-2.json` pada 7 Desember 2026: hari 1 sama; hari 2 menambah **Penyisihan Kanga's Escape dan Formula 1** (pagi: Kanga Pi dan F1 Pa 09.00, Kanga Pa dan F1 Pi 10.00; Final sore 14.15 dan 14.40), estafet 8 × 50 m KU 10 pukul 10.45 dan 15.10, UPP pagi hanya Turbo dan Frog Jump, UPP sore menambah Kanga dan F1 putra-putri; hari 3 dan 4 urutan dan jamnya sama, kodenya bergeser karena hari 2 bertambah 4 baris.
- Berkas FIKS dan buku resmi panitia berkode ganda (146–156 dua kali). **Sistem menomori ulang 101–188 menurut urutan baris berkas** (K275): hari 1 tetap 101–124; hari 2 menjadi 125–142 (tabel di bawah); hari 3 dan 4 = kode lama di JSON **ditambah 4** (139–159 menjadi 143–163, 160–184 menjadi 164–188). Baris kedua 800 m Putra KU 18 (08.15) tetap `seri: 2` babak yang sama (K218) dan kodenya **172 tidak dipakai** (dulu 168). Panitia mengikuti kode web.

Hari 2 (Kamis, 10 Desember 2026) menurut berkas FIKS, semua KU 10:

| Kode | Jam | Nomor | Kategori | Babak |
|---|---|---|---|---|
| 125 | 07:00 | Lari 60 m | putri | Penyisihan |
| 126 | 07:00 | Turbo Throw | putra | Final |
| 127 | 07:00 | Frog Jump | putri | Final |
| 128 | 07:45 | Lari 60 m | putra | Penyisihan |
| 129 | 08:00 | Frog Jump | putra | Final |
| 130 | 08:30 | Turbo Throw | putri | Final |
| 131 | 09:00 | Kanga's Escape | putri | Penyisihan |
| 132 | 09:00 | Formula 1 | putra | Penyisihan |
| 133 | 10:00 | Kanga's Escape | putra | Penyisihan |
| 134 | 10:00 | Formula 1 | putri | Penyisihan |
| 135 | 10:45 | Estafet 8 × 50 m | mix | Penyisihan |
| UPP | 11:00 | Turbo Throw putra-putri, Frog Jump putra-putri | | |
| ISHOMA | | | | |
| 136 | 14:00 | Lari 60 m | putri | Final |
| 137 | 14:05 | Lari 60 m | putra | Final |
| 138 | 14:15 | Kanga's Escape | putri | Final |
| 139 | 14:15 | Formula 1 | putra | Final |
| 140 | 14:40 | Kanga's Escape | putra | Final |
| 141 | 14:40 | Formula 1 | putri | Final |
| 142 | 15:10 | Estafet 8 × 50 m | mix | Final |
| UPP | 16:00 | Kanga's Escape, Formula 1, Lari 60 m putra-putri; Estafet 8 × 50 m mix | | |

Sesi hari 2: Pagi 07:00 (Sesi 3), Sore 14:00 (Sesi 4). Hari 1, 3, dan 4: jam, sesi, UPP, dan ISHOMA sama dengan JSON sekarang (dicek 7 Desember 2026); hanya kodenya yang bergeser.
- `jadwal:awal` (`JadwalBawaan`) sekarang melewati babak yang punya hasil atau daftar heat dikunci (`kunciBabak()`), dan babak baru yang bukan babak pertama dibuat **kosong**. Akibatnya Penyisihan Kanga/F1 akan kosong dan Final tetap berisi semua atlet.

## Hasil

- [ ] `data/jadwal/jadwal-seri-2.json` diperbarui: hari 2 sesuai tabel di atas, kode hari 3 dan 4 ditambah 4, `seri: 2` 800 m tetap. Dokumen dan perintah yang menyebut "101–184 tanpa 168" diganti "101–188 tanpa 172". Uji data jadwal bawaan yang menghitung kode disesuaikan dari isi berkas, bukan angka tetap.
- [ ] `php spark jadwal:awal --timpa`: rencana lengkap ditampilkan dulu (babak baru, diubah, sama, kode dilepas, dan **babak yang berubah struktur**). Untuk setiap babak yang berubah struktur, perintah menyebut isinya (jumlah peserta, heat dikunci, jumlah hasil uji coba) dan bertanya **y/n per babak**. `--ya` tidak berlaku untuk pertanyaan per babak kecuali ditambah `--timpa-semua`.
- [ ] Berubah struktur = nomor yang mendapat babak pertama baru. Bila disetujui: peserta dipindah ke babak pertama baru (sama dengan babak pertama yang ditambah di Hasil lomba), babak lama menjadi babak lanjutan kosong, hasil uji coba dan daftar heatnya dihapus, kuncinya dibuka. Bila ditolak: babak itu dilewati dan dilaporkan; jadwal babak lain tetap dipasang.
- [ ] Dengan `--timpa`, babak yang daftar heatnya dikunci atau punya hasil uji coba **tetapi tidak berubah struktur** tetap mendapat tanggal, jam, jam heat, dan kode baru; daftar heat dan hasilnya tidak disentuh.
- [ ] Babak yang hasilnya **sudah terbit** tidak pernah diubah dan selalu dilaporkan.
- [ ] Semua dalam satu transaksi; gagal = tidak ada yang berubah. Riwayat admin mencatat penimpaan.
- [ ] Tanpa `--timpa`, perilaku `jadwal:awal` sama seperti sekarang.

## Berkas dan uji

`data/jadwal/jadwal-seri-2.json`, `app/Libraries/Hasil/JadwalBawaan.php`, `app/Commands/JadwalAwal.php`, mungkin `app/Libraries/Hasil/HasilLomba.php` (pindah peserta babak pertama). Uji: `vendor/bin/phpunit --filter "JadwalBawaan|JadwalAwal|ImporJadwal|JadwalPertandingan"`. Uji baru: Final berisi peserta dan heat dikunci + Penyisihan baru → setuju memindahkan / tolak melewati; babak terbit tidak berubah; hasil uji coba di babak yang tidak berubah struktur tetap.

## Selesai bila

Uji lulus; di basis data uji yang berisi jadwal lama, heat dikunci, dan hasil uji coba, `jadwal:awal --timpa` menghasilkan jadwal yang sama dengan berkas FIKS, dan Penyisihan Kanga's Escape dan Formula 1 berisi semua peserta. `dokumen/final/panduan-pemasangan-produksi.md` menyebut langkah `mlk produksi spark jadwal:awal --timpa`.

## Catatan

Tombol panel tidak dibuat (K271 butir 3). Bila F15-09 sudah digabung, babak Kanga's Escape dan Formula 1 memakai cara start Heat dan lintasan.
