# F15-08 Timpa jadwal dengan jadwal FIKS panitia

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan sebelum lomba) |
| Dibuat | 7 Desember 2026 |
| Mulai dikerjakan | Begitu panitia mengirim berkas FIKS yang kodenya sudah dibetulkan; digabung sebelum lomba hari 2 (10 Desember), pengecualian K260 butir 1 |
| Keputusan | K271 |

## Tujuan

Admin bisa mengganti jadwal di web dengan jadwal FIKS panitia lewat satu perintah server, termasuk babak yang sudah punya daftar heat atau hasil uji coba yang belum terbit, tanpa membongkar babak terbit.

## Latar

- Berkas FIKS (dari pemilik, tidak disimpan di repo) dibandingkan dengan `data/jadwal/jadwal-seri-2.json` pada 7 Desember 2026: hari 1 sama; hari 2 menambah **Penyisihan Kanga's Escape dan Formula 1** (pagi: Kanga Pi dan F1 Pa 09.00, Kanga Pa dan F1 Pi 10.00; Final sore 14.15 dan 14.40), estafet 8 × 50 m KU 10 pukul 10.45 dan 15.10, UPP pagi hanya Turbo dan Frog Jump, UPP sore menambah Kanga dan F1 putra-putri; hari 3 dan 4 urutan dan jamnya sama, kodenya bergeser karena hari 2 bertambah 4 baris.
- Berkas FIKS pertama berkode ganda (146–156 dua kali) dan menulis "9 November". Pemilik meminta **panitia mengirim berkas baru**; tugas ini memakai kode dari berkas itu apa adanya. Bila berkas baru belum datang, tanyakan pemilik, jangan menomori ulang sendiri.
- Hari 4: 800 m Putra KU 18 tertulis dua kali (08.00 dan 08.15). Bila tetap begitu di berkas baru, tetap dibaca sebagai heat 2 babak yang sama (K218, kunci `seri: 2`).
- `jadwal:awal` (`JadwalBawaan`) sekarang melewati babak yang punya hasil atau daftar heat dikunci (`kunciBabak()`), dan babak baru yang bukan babak pertama dibuat **kosong**. Akibatnya Penyisihan Kanga/F1 akan kosong dan Final tetap berisi semua atlet.

## Hasil

- [ ] `data/jadwal/jadwal-seri-2.json` diperbarui dari berkas FIKS baru (kode, jam, sesi, UPP, ISHOMA). Uji data jadwal bawaan yang menghitung kode disesuaikan dari isi berkas, bukan angka tetap.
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
