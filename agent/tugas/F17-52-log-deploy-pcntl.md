# F17-52 `mlk deploy` tidak berhenti karena berkas catatan, dan ekstensi pcntl di image

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Pemilik menjalankan `mlk deploy produksi` sebagai akun biasa dan mendapat dua pesan: "PCNTL extension not available. Signal handling disabled." dari `spark migrate`, dan `/usr/local/bin/mlk: line 246: /opt/apps/milklife/deploy-produksi.log: Permission denied`. Pesan kedua menghentikan `mlk` (skrip memakai `set -e`) sesudah cek kesehatan lulus. Deploy sudah terpasang, tetapi image lama tidak dihapus, `pembaruan:periksa` tidak jalan, dan pesan "Selesai" tidak muncul. Setelah tugas ini, catatan deploy yang gagal ditulis hanya menjadi peringatan, dan `spark migrate` tidak lagi menulis pesan PCNTL (K380).

## Hasil

- [x] `catat_deploy` di `docker/mlk`: bila berkas `deploy-<lingkungan>.log` tidak bisa ditulisi, `mlk` menulis peringatan "Catatan deploy tidak tersimpan …" beserta perintah `sudo chown <akun> <berkas>`, lalu melanjutkan (hapus image lama, `pembaruan:periksa`, pesan Selesai). Berlaku untuk deploy, rollback, pengembalian otomatis, dan pasang.
- [x] `docker/Dockerfile`: ekstensi PHP `pcntl` ikut dipasang, jadi `migrate`, `migrate:rollback`, dan `migrate:refresh` CodeIgniter 4.7 bisa menangani Ctrl+C tanpa pesan PCNTL.
- [x] Panduan pemasangan produksi revisi 32 (bagian 10, langkah 9) menyebut peringatan dan cara memperbaikinya; PDF dibuat ulang.

## Berkas dan uji

`docker/mlk`, `docker/Dockerfile`, `dokumen/final/panduan-pemasangan-produksi.md`, `dokumen/pdf/panduan-pemasangan-produksi.pdf`.

Uji: `bash -n docker/mlk`; CI menjalankan `shellcheck docker/mlk docker/periksa-server` dan membangun image (job Image Docker).

## Selesai bila

CI hijau, termasuk shellcheck dan bangun image. Di server, setelah deploy berikutnya: `mlk produksi exec app php -m | grep pcntl` menulis `pcntl`.

## Catatan

Keputusan K380. PR #452. Tanpa migrasi. Langkah pemilik di VPS (sekali): `sudo chown aroemi /opt/apps/milklife/deploy-produksi.log` (dan `deploy-staging.log` bila sama), lalu `mlk produksi spark pembaruan:periksa`, karena deploy produksi yang terhenti melewatkannya. Peringatan PCNTL baru hilang setelah image yang memuat pcntl dideploy (deploy staging membangunnya).
