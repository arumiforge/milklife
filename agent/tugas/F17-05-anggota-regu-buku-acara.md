# F17-05 Anggota regu di Buku Acara, daftar heat, dan videotron

| | |
|---|---|
| Tahap | 17 — Tambalan selama lomba |
| Dibuat | 9 Desember 2026 |

## Tujuan

Nomor beregu menampilkan anggota tiap regu, dan nama regu ("– Regu A") hanya tampil bila sekolah itu punya dua regu atau lebih di nomor itu (K334, memperluas K108).

## Hasil

- [x] `HasilLomba::jumlahReguSekolah` menghitung nama regu yang berbeda per sekolah (per NPSN, termasuk pendaftaran susulan), sehingga regu A dari dua pendaftaran tidak dihitung dua regu.
- [x] `HasilLomba::anggotaRegu` memberi anggota inti lalu cadangan beserta BIB; `hasilBabak` menambah `anggota_rinci`; `HasilLomba::teksAnggota()` untuk teks satu baris.
- [x] Buku Acara PDF: baris regu menulis nama sekolah (nama regu hanya bila dua regu), lalu satu baris per anggota dengan BIB, cadangan ditandai.
- [x] Daftar heat: halaman heat, PDF, dan Excel menulis "BIB Nama, …, Nama (cadangan)".
- [x] Videotron: kolom kedua baris regu berisi nama anggota inti.

## Berkas dan uji

`app/Libraries/Hasil/HasilLomba.php`, `app/Libraries/HariLomba/BukuAcara.php`, `app/Views/admin/buku_acara_pdf/_acara.php`, `app/Views/seri/pdf.php`, `app/Views/seri/babak.php`, `app/Libraries/Hasil/UnduhanSeri.php`, `app/Libraries/Hasil/PapanVideotron.php`, `app/Libraries/Hasil/TampilanVideotron.php`, `public/aset/js/layar.js`, `public/aset/tailwind/masukan.css`.

Uji: `vendor/bin/phpunit --filter 'BukuAcaraTest|SeriLintasanTest|TampilanVideotronTest|PapanVideotronTest'`, `npm run uji:layar`.

## Selesai bila

Uji di atas lulus dan suite lengkap hijau di CI; di staging, Buku Acara Kanga's Escape menampilkan anggota tiap regu dan nama regu hanya untuk sekolah yang punya dua regu.

## Catatan

- Tanpa migrasi. Buku Acara yang sudah dicetak perlu dicetak ulang bila ingin memuat anggota regu.
- Bila anggota regu masih tidak lengkap setelah deploy, periksa apakah anggota itu terdaftar di pendaftaran susulan yang regunya dibagi sebagai calon terpisah; kirim tangkapan layar ke koordinator.
- Ikut uji: penjaga folder kosong di `tearDown` `BukuAcaraTest`, `BukuHasilTest`, dan `FotoLembarJuriTest`, supaya `delete_files('')` tidak menghapus isi repo bila `setUp` gagal (misalnya MySQL mati).
