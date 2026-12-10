# F18-06 Bilah simpan menempel dan peringatan perubahan belum disimpan

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Admin tidak perlu menggulir ke bawah untuk menyimpan dan tidak kehilangan isian karena berpindah halaman (K391 butir 1). Gelombang 3, setelah F18-05.

## Hasil

- [ ] Skrip bersama yang mengenali perubahan isian pada formulir panel bertanda (`data-formulir-simpan`, atau otomatis untuk formulir POST di isi halaman), lalu memunculkan bilah kecil menempel di bawah layar: "Ada perubahan belum disimpan" dan tombol Simpan (mengirim formulir yang sama). Bilah hilang bila isian dikembalikan.
- [ ] Meninggalkan halaman dengan perubahan belum disimpan memunculkan peringatan peramban (`beforeunload`); tidak muncul setelah formulir dikirim.
- [ ] Bekerja bersama unggah berbilah kemajuan K374 dan jendela pesan K322; tidak bentrok dengan bilah menempel yang sudah ada (`pendaftaran/index.php:130`, `jadwal_pertandingan/index.php:400`, `seri/babak.php:332`, `seri/susun.php:196`, `pengaturan/nomor_lomba/index.php:309`, `wasit/babak.php:617`, `galeri/foto.php:129`).
- [ ] Dipasang di formulir Pengaturan dan Ubah pendaftaran sebagai contoh; halaman lain menyusul di tugas modulnya.

## Berkas dan uji

Skrip baru `public/aset/js/bilah-simpan.js`, komponen view, CSS, `admin_tw.php` (memuat skrip), view contoh.

Uji: `vendor/bin/phpunit --filter 'TataLetak|KepalaKeamanan|PendaftaranUbah'`; uji di peramban.

## Selesai bila

Uji lulus; ubah isian di Pengaturan memunculkan bilah dan peringatan tinggalkan halaman.

## Catatan

K391 butir 1.
