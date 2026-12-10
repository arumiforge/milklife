# Desain

Folder kerja aset gambar Tahap 9 (K140), Tahap 10 (K153), Tahap 11 (K175), dan Tahap 12 (K204). Gambar dibuat **Codex** dari brief di `tugas/`, ditinjau dan digabung Claude, lalu dipakai halaman oleh tugas Claude yang disebut di tiap brief. Aturan Codex ada di [`AGENTS.md`](../AGENTS.md).

| Folder | Isi | Ditulis oleh |
|---|---|---|
| `referensi/` | Rujukan gaya dari pemilik: `flyer-*-seri-1.jpg` (flyer jadwal, hasil dengan nama atlet disamarkan, dan perolehan medali Seri 1), K242; `gaya-anime-lintasan.webp` (gaya ilustrasi Tahap 10) dan `hero-editorial.webp` (tata hero foto editorial), K153; `stadion-ssa-*.webp` (foto Supersoccer Arena Kudus, rujukan bentuk stadion), K158 | Claude |
| `referensi/mockup-k305-k310/` | Mockup koordinator 7 Desember 2026 yang disetujui pemilik (K312): Dasbor admin dan Heat dan lintasan (K305, F15-37, F15-38), Beranda desktop dan ponsel dengan kolase dan urutan ganti per kotak (K307, F15-40), kepala logo tengah posisi atas dan kapsul (K310, F15-30). Data contoh rekaan | Claude |
| `tugas/` | Brief satu tugas gambar per berkas, `G<tahap>-<urut>-<slug>.md` | Claude |
| `catatan/` | Catatan pembuatan per tugas: berkas, ukuran, ringkasan prompt | Codex |
| `../public/aset/gambar/<folder di brief>/` | Gambar jadi yang dipakai web | Codex |

Status tugas gambar hanya dicatat di `agent/PROGRES.md` oleh koordinator.

## Gambar yang sudah dibuat

Semua brief G9 sampai G14 sudah dikerjakan dan digabung (terakhir G14-03, #324, 4 Desember 2026); berkas brief-nya dihapus 10 Desember 2026 (K384) dan ada di riwayat git. Cara membuat ulang tiap gambar ada di `catatan/<ID>.md`; tokoh tetap di `catatan/G10-01.md`. G10 menggantikan semua gambar G9 dengan nama berkas yang sama; G9-11 (ikon aplikasi) tidak dipakai karena diganti logo resmi pemilik (K152).

Brief baru ditulis di `tugas/` dan dihapus lagi setelah PR gambarnya digabung.

## Tinjauan PR gambar (untuk Claude)

1. Hanya berkas di folder keluaran brief dan `desain/catatan/<ID>.md` yang berubah.
2. Nama, ukuran piksel, format, dan besar berkas sesuai brief (`python3 -c "from PIL import Image; …"` atau `identify`).
3. Tidak ada teks, angka, merek, atau wajah realistis yang digambar model; logo hanya hasil tempel berkas resmi bila brief memintanya (K153).
4. Gaya anime 2D cel-shaded dan palet sesuai `AGENTS.md`; tokoh konsisten dengan G10-01; tidak meniru tokoh atau adegan anime lain; tanpa latar ikon kotak/lingkaran, bingkai penuh berwarna, dan titik hiasan.
5. Commit atas nama Arumi Studios tanpa atribusi alat AI.
6. CI hijau, lalu digabung *squash* (K126). Gambar yang tidak sesuai diminta ulang lewat komentar PR, menyebut berkas dan alasannya.
