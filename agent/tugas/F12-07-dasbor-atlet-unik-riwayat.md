# F12-07 Dasbor, atlet unik, dan menu Riwayat

| | |
|---|---|
| Tahap | 12 — Daftar ulang, hasil apa adanya, dan informasi setelah pendaftaran tutup |
| Dibuat | 1 Desember 2026 |

## Tujuan

Dasbor admin lebih lengkap dan jelas setelah pendaftaran tutup; atlet unik dihitung terpisah dari entri nomor; riwayat tindakan langsung tampil. (K203)

## Hasil

- [x] Kartu **Atlet unik** (dan per KU/putra-putri) di dasbor dan Rekap, dibedakan dari jumlah entri nomor lomba.
- [x] Rekap baru **Atlet unik** per sekolah dan per KU, berhalaman, saringan, urut, Excel dan PDF.
- [x] Kartu statistik tambahan dasbor (sekolah, kabupaten, ofisial, regu, bukti belum diperiksa, daftar ulang, BIB, hasil terbit) dan kartu **Tahap berikutnya** saat pendaftaran tutup dengan tautan ke menu terkait.
- [x] Menu sidebar **Riwayat**: semua tindakan admin langsung tampil, berhalaman, saringan (admin, jenis tindakan, tanggal, cari), urut, Excel.

## Berkas dan uji

`app/Controllers/Admin/{Dasbor,Rekap,Riwayat}Controller.php`, `app/Libraries/Panel/{RingkasanDasbor,Rekap,RiwayatAdmin}.php`, view terkait. `vendor/bin/phpunit --filter 'PanelRekap|Dasbor|PanelRiwayatAdmin'`.

## Selesai bila

`composer uji` lulus, CI hijau, dan halaman yang berubah dicoba di peramban (desktop dan ponsel).

## Catatan

Dikerjakan paralel dengan tugas Tahap 12 lain di cabang sendiri (K194). Tidak mengubah `agent/PROGRES.md`, `agent/KEPUTUSAN.md`, atau `agent/ATURAN.md`; status dicatat koordinator.
