# F18-16 Ctrl K mencari semua

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 10 Desember 2026 |

## Tujuan

Dari mana pun di panel, admin, juri, dan wasit bisa langsung membuka pendaftaran, atlet, sekolah, nomor, babak, hasil, lembar juri, atau isian wasit dengan mengetik (K393). Gelombang 7.

## Hasil

- [ ] Kotak cari di kepala panel (`admin_tw.php:144`, `public/aset/js/cari-menu.js`) tetap mencari menu, ditambah hasil data dari server (rute JSON baru, dengan jeda ketik dan batas jumlah per jenis).
- [ ] Jenis: Pendaftaran (ID, ID gabungan lama, NPSN), Atlet (nama, BIB, NISN), Sekolah (nama, nama pembeda), Nomor lomba (nama, kode acara), Babak (kode acara, nama nomor), dan halaman tujuannya: Heat, Hasil/Isi hasil, Lembar juri, Isian wasit.
- [ ] Satu baris per halaman tujuan, dikelompokkan per jenis; panah dan Enter untuk memilih.
- [ ] Akun juri dan wasit hanya mendapat halaman yang boleh mereka buka (K223); NISN hanya dicari untuk admin; data dibatasi dan tidak masuk log.
- [ ] Pencarian kunci dibuat di kelas tanpa HTTP dengan uji unit.

## Berkas dan uji

`cari-menu.js`, pengendali baru (misalnya `Admin/CariController.php`), `Routes.php`, pustaka pencarian, `admin_tw.php`.

Uji: `vendor/bin/phpunit --filter 'Cari|MenuAdmin|PeranJuri|PeranWasit'`.

## Selesai bila

Uji lulus; ketik "101", BIB, NISN, ID pendaftaran, atau nama sekolah membuka halaman yang tepat; akun wasit tidak melihat pendaftaran.

## Catatan

K393.
