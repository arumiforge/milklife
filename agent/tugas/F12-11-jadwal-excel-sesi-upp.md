# F12-11 Jadwal dari Excel panitia, jenis babak, sesi, dan UPP

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 2 Desember 2026 |

## Tujuan

Jadwal hari lomba mengikuti cara kerja panitia: babak Penyisihan, Semi final, dan Final; jadwal bisa diunggah dan diunduh sebagai Excel berformat panitia; hari lomba dibagi dua sesi dengan upacara penyerahan piala (UPP) di antaranya. (K208, K209)

## Hasil

- [ ] Jenis babak hanya Penyisihan, Semi final, dan Final di isian babak baru; babak lama dengan nama bebas tetap terbaca.
- [ ] Unduh jadwal sebagai Excel berformat panitia, satu baris per seri: nomor seri, waktu mulai (misalnya 07.00), nomor lomba, putra/putri, KU, jenis babak; dikelompokkan per tanggal.
- [ ] Unggah Excel berformat sama untuk mengisi atau memperbarui jadwal babak dan seri: pratinjau dulu (baris baru, berubah, dan bermasalah dengan alasan jelas), lalu simpan; nomor lomba, putra/putri, dan KU dicocokkan dengan data yang ada; tidak menghapus hasil yang sudah diisi juri.
- [ ] Contoh berkas Excel kosong bisa diunduh dari halaman yang sama.
- [ ] Dua sesi per hari (nama dan jam mulai diatur admin, bawaan Sesi 1 dan Sesi 2); jadwal publik, PDF jadwal, dan jadwal admin dikelompokkan per sesi.
- [ ] Blok UPP di antara sesi otomatis mendaftar nomor yang babak Finalnya selesai di sesi sebelumnya.
- [ ] Sesi di videotron (K173, dari jam mulai babak) tetap berfungsi; bila memakai sesi baru, perubahan dicatat di PR.

## Berkas dan uji

`app/Libraries/Hasil/JadwalPertandingan.php`, `app/Libraries/Hasil/UnduhanJadwal.php`, `app/Controllers/Admin/JadwalPertandinganController.php`, `app/Controllers/JadwalController.php`, view jadwal. `vendor/bin/phpunit --filter 'Jadwal|Babak|Seri'`.

## Selesai bila

`composer uji` lulus, CI hijau, unggah dan unduh Excel dicoba dengan berkas contoh, dan halaman jadwal dicoba di peramban (desktop dan ponsel).

## Catatan

Bergantung pada F12-02 (pembagian heat baru): dikerjakan dari cabang F12-02 setelah PR-nya dibuka. Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.
