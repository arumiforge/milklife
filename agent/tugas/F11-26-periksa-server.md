# F11-26 Pemeriksaan server `mlk periksa` dan Setup script cloud

| | |
|---|---|
| Tahap | 11 — Pelajaran hasil Seri 1 (tugas sisipan setelah penutupan) |
| Dibuat | 1 Desember 2026 |

## Tujuan

Pemilik bisa memastikan server Docker sesuai dengan repo dalam satu perintah, `mlk periksa`, termasuk hal yang bisa bentrok dengan aplikasi lain (SPMB) di VPS yang sama, tanpa mengubah apa pun (K193). Sekalian, lingkungan cloud sesi agen kembali menyiapkan MilkLife, bukan proyek lain.

## Hasil

- [x] `docker/periksa-server`: pemeriksaan baca-saja untuk server, aplikasi lain di VPS, setiap lingkungan MilkLife, dan staging dibanding produksi; hasil `[OK]`, `[AWAS]`, `[GAGAL]`, `[INFO]`, `[LEWAT]` dengan cara memperbaikinya; kode keluar 1 bila ada GAGAL; `--tanpa-internet`; folder dicari seperti `mlk`.
- [x] `mlk periksa [lingkungan]` meneruskan ke skrip itu; CI menjalankan `shellcheck` untuk keduanya.
- [x] Panduan produksi revisi 19 (bagian 7, 10, 11) dan PDF-nya, K193, ATURAN, PETA-KODE.
- [x] Setup script lingkungan cloud MILKLIFE diganti dari skrip GELITA ke skrip MilkLife, `COMPOSER_ALLOW_SUPERUSER=1`, dan `agent/SETUP-CLOUD.md` disamakan.

## Berkas dan uji

`docker/periksa-server`, `docker/mlk`, `.github/workflows/uji.yml`, `dokumen/final/panduan-pemasangan-produksi.md`, `dokumen/pdf/panduan-pemasangan-produksi.pdf`, `agent/SETUP-CLOUD.md`, `agent/ATURAN.md`, `agent/KEPUTUSAN.md`, `agent/PETA-KODE.md`. `shellcheck docker/mlk docker/periksa-server`; `vendor/bin/phpunit --filter DokumenAgenTest`.

Skrip dicoba di simulasi Docker dengan MilkLife staging dan produksi (image app tiruan, compose asli) serta dua proyek SPMB tiruan. Keadaan sehat: tanpa GAGAL selain yang memang tidak ada di kontainer cloud (UFW, cloudflared host). Kesalahan yang disengaja dan tertangkap: port SPMB di `0.0.0.0` dan belum tercatat, port MilkLife tercatat milik SPMB, `SUBNET` beririsan dengan jaringan SPMB, sandi `.env` berbeda dengan `docker/.env`, sandi dan `encryption.key` staging sama dengan produksi, berkas proyek diubah di server, kunci `.env` kembar, `.env` diganti dengan `sed -i` (container membaca isi lama), `.env` berizin 600, cron menuju `/srv` padahal folder di `/opt/apps` dan tanpa `-T`, `[PERLU]` dari `pembaruan:periksa`, container aplikasi lain mati setelah Docker dinyalakan ulang. Pengurai aturan tunnel `config.yml` dicoba terpisah, termasuk alamat lain yang diarahkan ke port MilkLife.

## Selesai bila

Job CI hijau. Di VPS: `sudo mlk periksa` berjalan sampai baris "Hasil", dan setiap `[GAGAL]` sudah diperbaiki atau dijelaskan.

## Catatan

- Pemeriksaan alamat publik dari kontainer cloud (1 Desember 2026): kedua alamat dilayani lingkungan yang benar, tetapi `http://mac2026.web.id/` menjawab 200 tanpa dialihkan ke `https://` (staging sudah 307), dan staging belum mengirim `X-Robots-Tag: noindex`. Keduanya diatur di dasbor Cloudflare dan `.env` produksi, bukan di repo.
- `composer uji` 1 Desember 2026: 2.016 uji, satu gagal karena `IsiHalamanDepanTest::testTombolMengikutiKeadaanPendaftaran` memakai jam sungguhan dan pendaftaran data awal tutup 30 November 2026. Uji itu kini memakai tanggal tetap 11 November 2026.
