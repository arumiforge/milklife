# F17-55 Tautan masuk panel (magic link)

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 10 Desember 2026 |

## Tujuan

Admin bisa membuat tautan masuk untuk akun admin, juri, atau wasit, supaya pemilik akun masuk ke panel dengan satu ketukan tanpa mengetik nama pengguna dan kata sandi, misalnya wasit di ponsel (K383).

## Hasil

- [x] Tabel `tautan_masuk` (migrasi `2026-12-10-170000_BuatTabelTautanMasuk`): hash SHA-256 token, sidik kata sandi akun, sekali pakai, berlaku sampai, pembuat, jumlah dan waktu pakai terakhir, IP terakhir, dicabut. Akun dihapus = tautannya ikut terhapus. Tidak ikut cadangan lengkap.
- [x] Pengaturan > **Tautan masuk** (`admin/pengaturan/tautan-masuk`, hanya admin): pilih akun, masa berlaku (1 jam, 6 jam, 1 hari bawaan, 3 hari, 7 hari), Sekali pakai (bawaan menyala). Tautan baru tampil sekali dengan tombol Salin dan Kirim lewat WhatsApp. Daftar tautan dengan status (Aktif, Sudah dipakai, Lewat waktu, Dicabut, Kata sandi diganti) dan tombol Cabut. Tautan yang tidak berlaku terhapus sendiri setelah 14 hari.
- [x] `admin/masuk/tautan/<token>`: GET menampilkan "Masuk ke panel sebagai …" dan tombol Masuk (token belum dipakai, aman dari pratinjau WhatsApp); POST memakai token, mengganti sesi, dan membuka halaman awal peran akunnya. Tautan tidak berlaku = pesan dan tombol masuk dengan kata sandi (404). Dibatasi 5 percobaan per menit per IP.
- [x] `php spark admin:tautan <nama_pengguna> [--berlaku menit] [--berulang]`: tautan dari server (bawaan sekali pakai, 1 jam), misalnya bila admin lupa kata sandi.

## Berkas dan uji

`app/Database/Migrations/2026-12-10-170000_BuatTabelTautanMasuk.php`, `app/Libraries/Panel/TautanMasuk.php`, `app/Controllers/Admin/Pengaturan/TautanMasukController.php`, `app/Controllers/Admin/MasukTautanController.php`, `app/Commands/TautanAdmin.php`, `app/Views/admin/pengaturan/tautan_masuk/index.php`, `app/Views/admin/masuk_tautan.php`, `public/aset/js/salin-tautan.js`, `app/Config/Routes.php`, `app/Controllers/Admin/Pengaturan/BerandaPengaturanController.php`, `app/Libraries/Cadangan/CadanganLengkap.php`.

Uji: `vendor/bin/phpunit --filter 'TautanMasukTest|MigrasiStrukturTest|BerandaPengaturanTest|JejakHalamanAdminTest'`.

## Selesai bila

Uji lulus; tautan sekali pakai hanya bisa dipakai sekali, tautan lewat waktu, dicabut, atau setelah ganti kata sandi ditolak.

## Catatan

Keputusan K383. Satu migrasi. PR bersama F17-53. Setelah deploy: `php spark aset:minify` (berkas JS baru), lalu coba buat tautan untuk akun wasit di staging dan buka di ponsel.
