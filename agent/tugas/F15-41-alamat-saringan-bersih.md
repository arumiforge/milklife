# F15-41 Alamat saringan tabel publik bersih

| | |
|---|---|
| Tahap | 15 — Setelah lomba Seri 2 (sisipan K300) |
| Dibuat | 8 Desember 2026 |
| Mulai dikerjakan | Gelombang 15, setelah F15-32 dan F15-33 digabung; sejajar dengan F15-38. Bentuk alamat menunggu tanggapan pemilik atas K307 butir 4; bila pemilik tidak menanggapi, kerjakan seperti tertulis |
| Keputusan | K307 butir 4; K266 |

## Tujuan

Alamat halaman tabel publik pendek dan enak dibagikan, tanpa `?q=&ku=&jk=&nomor=` kosong.

## Latar

Formulir saringan Peserta (`peserta/index.php`, isian `q`, `ku`, `jk`, `nomor`) dikirim dengan GET, jadi memilih Semua menghasilkan `/peserta?q=&ku=&jk=&nomor=`; paginasi `/peserta?halaman=2`. Hal serupa di saringan publik lain.

## Hasil

- [ ] Peserta: `/peserta`, `/peserta/ku-10`, `/peserta/ku-10/putri`, `/peserta/ku-10/putri/2`, `/peserta/putra`, nomor lomba sebagai segmen slug (`/peserta/ku-12/lari-60-m-putri`); teks cari tetap `?cari=` hanya bila diisi. Formulir dikirim lewat skrip yang menyusun alamat bersih (tanpa skrip: server mengalihkan kueri lama ke bentuk bersih dengan 301).
- [ ] Hasil, Klasemen, dan Rekor memakai pola yang sama untuk saringan dan tab yang ada (setelah F15-32: hari Hasil Lengkap sudah segmen).
- [ ] Parameter kosong tidak pernah ditulis di tautan mana pun (paginasi, tab, chip, Bagikan K230).
- [ ] Alamat lama berkueri tetap jalan (dialihkan 301), termasuk yang tersebar di WhatsApp.
- [ ] `canonical` dan Bagikan memakai alamat bersih.

## Berkas dan uji

`app/Config/Routes.php`, `app/Controllers/{PesertaController,HasilController,RekorController}.php`, `App\Libraries\PesertaPublik`, view saringan Peserta/Hasil/Rekor, `public/aset/js/peserta.js` (atau skrip saringan bersama). Uji: `vendor/bin/phpunit --filter "Peserta|HasilLomba|Klasemen|Rekor|Bagikan"`.

## Selesai bila

Uji lulus, termasuk pengalihan kueri lama dan tautan paginasi tanpa parameter kosong.
