# F18-18 Pengaman pendaftaran Lunas, rekor, pratinjau BIB cadangan, nama acara

| | |
|---|---|
| Tahap | 18 — Panel admin tertata |
| Dibuat | 11 Desember 2026 |

## Tujuan

Pendaftaran yang atletnya sudah dipakai lomba tidak bisa terhapus atau kembali ke Menunggu tanpa sengaja, rekor tetap benar setelah penghapusan, dan dua gesekan kecil hilang (K396 butir 1–2, K398 butir 7). Gelombang 1.

## Hasil

- [ ] `StatusPembayaran::kembaliMenunggu` (`app/Libraries/Panel/StatusPembayaran.php:192-235`) dan `HapusPendaftaran::hapus` (`app/Libraries/Panel/HapusPendaftaran.php:51-103`) menolak pendaftaran yang punya atlet atau regu dengan hasil (baris `hasil` berprestasi atau berketerangan), di heat yang dikunci (`babak.seri_dikunci_pada`), atau BIB tercatat diambil (`daftar_ulang`). Pesan galat menyebut alasan dan jumlah ("12 atlet sudah punya hasil, 30 ada di heat terkunci") dan menyarankan Ganti atlet atau Tidak ikut.
- [ ] Aturan yang sama berlaku di tindakan massal (`PendaftaranController::massal`, l.252): yang ditolak tercantum di jendela hasil massal (K322) beserta alasannya.
- [ ] Tombol di `app/Views/admin/pendaftaran/rincian.php:124-160` tetap tampil, tetapi bila pendaftaran sudah dipakai lomba keduanya mati dengan alasan satu baris, supaya admin tidak menekan tombol yang pasti ditolak.
- [ ] Hapus pendaftaran memanggil perhitungan ulang rekor (`Rekor::perbarui`, seperti `HasilLomba::hapusBabak`, `HasilLomba.php:840-877`) bila ada hasil pemegang rekor yang ikut terhapus. Uji: rekor kembali ke prestasi terbaik berikutnya.
- [ ] Pratinjau BIB cadangan (`cadangan_pengganti/_bib.php:64-67`, `CadanganPenggantiController::contoh()` l.126-135): gambar pratinjau kecil (misalnya lebar 800 px) yang disimpan sementara di `writable/cache` sampai latar atau pengaturan BIB berubah, dengan penanda memuat; cetak tetap ukuran penuh.
- [ ] Nama acara di kepala menu samping (`tata_letak/admin_tw.php:174`) punya `title` berisi nama lengkap.
- [ ] `agent/ATURAN.md` baris pendaftaran admin (K32, K58, K76) ditambah pengaman ini.

## Berkas dan uji

`StatusPembayaran.php`, `HapusPendaftaran.php`, `PendaftaranController.php`, `pendaftaran/rincian.php`, pustaka pemeriksa baru (misalnya `app/Libraries/Panel/PendaftaranDipakaiLomba.php`, tanpa HTTP, dengan uji unit), `Rekor`, `cadangan_pengganti/_bib.php`, `CadanganPenggantiController.php`, `admin_tw.php`, `agent/ATURAN.md`. Tidak menyentuh `pendaftaran/index.php` selain bila pesan massal perlu.

Uji: `vendor/bin/phpunit --filter 'StatusPembayaran|HapusPendaftaran|PendaftaranMassal|Rekor|CadanganPengganti|PendaftaranDipakai'`.

## Selesai bila

Uji lulus; pendaftaran dengan atlet di heat terkunci tidak bisa dihapus atau dikembalikan (tunggal dan massal); rekor dihitung ulang; pratinjau BIB cadangan cepat.

## Catatan

K396 butir 1–2, K398 butir 7.
