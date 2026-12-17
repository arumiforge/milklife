# Progres

Diperbarui: 17 Desember 2026 (wawancara rewrite lintasan.org K417–K429; sisa Tahap 18 dibatalkan; lingkungan cloud stack baru K430; bahasa Inggris di repo K431)

Lomba Seri 2 9–12 Desember 2026 (K186) sudah selesai; Mode arsip menyala (K410). Tahap 18 dikerjakan biasa, bukan lagi pengecualian K260 (K411).

## Sedang berjalan

### Tahap 19 — Rewrite menjadi platform atletik lintasan.org

Hasil wawancara 17 Desember 2026 (K417–K429): stack lama diganti Laravel + Inertia React + PostgreSQL + Octane/FrankenPHP (K418), akun sekolah dan klub (K420), satu profil atlet per NISN atau NIK (K421), banyak penyelenggara se-Indonesia (K423), impor data lama (K424), data rujukan dari `arumiforge/fondasi` (K428). Tanpa tenggat. Produksi lama tidak menarik kode baru sampai stack baru selesai (K417).

| Urutan | Pekerjaan | Status | K |
|---|---|---|---|
| 0 | Rename files and folders to English (K431 item 4) | rencana | K431 |
| 1 | Audit repo terhadap Fondasi (`fondasi-adopt`), wawancara butir yang diambil | rencana | K428 |
| 2 | Rancangan sistem baru di `dokumen/draf/` (modul, skema data, peran, alur, tahapan dan tugas), disetujui pemilik | rencana | K429 |
| 3 | Kerangka kode: hapus stack lama, pasang Laravel + Inertia React + modul, workflow CI baru (sesi sendiri) | menunggu 2 | K418, K419 |
| 4 | Tugas modul sesuai rancangan: akun, profil, pendaftaran, pembayaran, impor dan hasil, lalu hari lomba, videotron, asisten AI, galeri | menunggu 2 | K426 |

### Prompt sesi berikutnya

Each prompt in its own new session. Session 0 runs first; sessions 1 and 2 may then run together; session 3 after the design is approved. After session 0, read the agent file names in the prompts below with their English names (K431): DECISIONS, RULES, PROGRESS, CONTEXT, WORKFLOW, CODE-MAP, tasks/, archive/, docs/, design/. New docs and decisions are written in English (K431).

Session 0, rename to English:

```
Continue repo arumiforge/milklife. Read CLAUDE.md, agent/PROGRES.md, and K431 in agent/KEPUTUSAN.md. Do K431 item 4 as one PR: rename the agent files and folders with git mv (KEPUTUSAN to DECISIONS, ATURAN to RULES, PROGRES to PROGRESS, KONTEKS to CONTEXT, ALUR-KERJA to WORKFLOW, PETA-KODE to CODE-MAP, agent/tugas to agent/tasks, agent/arsip to agent/archive, dokumen to docs with draf to drafts and templat to templates, desain to design with catatan to notes and referensi to references; sumber/ unchanged). Update every reference: CLAUDE.md, AGENTS.md, README.md, .claude/, links inside the docs, and the old code and tests that read these paths (grep app/, tests/, docker/, alat/, .github/; for example DokumenAgenTest, DokumenPdf, MarkdownSederhana, FaqBawaan, the flyer libraries, docker/compose.yaml). Do not translate the content of old docs. CI must stay green; the cloud setup no longer installs the old stack (K430), so run the affected old tests by hand only if MySQL and vendor/ are ready, otherwise rely on CI. Context limit K416. One PR, English, commit as Arumi Studios without AI attribution; merge when CI is green.
```

Sesi 1, audit Fondasi:

```
Lanjutkan repo arumiforge/milklife. Lampirkan arumiforge/fondasi (add_repo), baca CLAUDE.md dan docs/adopting.md di sana, lalu jalankan skill fondasi-adopt untuk repo ini dengan memperhatikan rewrite K417–K429 di agent/KEPUTUSAN.md: audit terhadap Fondasi untuk stack baru, laporkan, wawancarai saya untuk tiap butir, catat keputusan sebagai K di agent/KEPUTUSAN.md. Jangan ubah kode aplikasi. Batas konteks K416. Satu PR, bahasa Inggris, commit sebagai Arumi Studios tanpa atribusi AI.
```

Sesi 2, rancangan (sesi pembuka perombakan):

```
Lanjutkan repo arumiforge/milklife (after session 0; use the English file names and write in English, K431): perombakan menjadi platform atletik lintasan.org (Tahap 19). Sesi ini menulis rancangan, belum menulis kode aplikasi dan belum menghapus kode lama (K429).

Baca dulu, hemat token (grep dan baca bagian yang perlu saja):
1. CLAUDE.md, agent/PROGRES.md, agent/ALUR-KERJA.md.
2. K417–K430 di agent/KEPUTUSAN.md dan bagian "Sistem baru lintasan.org" di agent/ATURAN.md. Ini keputusan pemilik yang mengikat.
3. Untuk perilaku sistem lama yang harus ada lagi (K426): agent/ATURAN.md bagian lain, dokumen/final/rancangan-web-pendaftaran.md, agent/PETA-KODE.md, app/Database/Migrations (skema lama untuk impor Seri 2, K424).
4. Lampirkan arumiforge/fondasi (add_repo, baca saja): data/README.md dan manifest set sekolah, wilayah, kodepos, atletik-nomor, atletik-kelompok-umur, atletik-hasil, atletik-rekor (K428); docs/data.md untuk cara fondasi-sync.

Write docs/drafts/lintasan-design.md in plain English (UI wording examples in Indonesian), containing:
- Ringkasan produk dan pengguna: admin platform, penyelenggara dan peran per kejuaraan, sekolah (login NPSN), klub, publik (K420, K423).
- Arsitektur: Laravel 13 + Inertia + React + TypeScript strict, Octane FrankenPHP worker mode, PostgreSQL 18, Redis, antrean (K418); daftar modul nwidart (misalnya Akun, Wilayah dan Sekolah, Klub, Atlet, Penyelenggara dan Kejuaraan, Pendaftaran, Pembayaran, Hari Lomba, Hasil, Performa dan Rekor, Konten dan Galeri, Asisten, Notifikasi, Impor) beserta batas dan kontrak antarmodul.
- Skema data PostgreSQL per modul: profil atlet unik NISN/NIK dan penggabungan (K421), riwayat sekolah/klub dan pindah sekolah, satu induk per seri, kejuaraan > tahun > seri dengan pengaturan per kejuaraan (KU, biaya, BIB, bayar, sakelar Bukti dan Cek, wilayah peserta; K425), hasil dengan jenis waktu dan angin (K422), rekor dan ranking dengan tanda kejuaraan resmi, data rujukan Fondasi dan versinya.
- Alur utama langkah demi langkah: daftar dan verifikasi akun, susun dan ubah pendaftaran sampai tutup, tagihan dan pembayaran (manual dan Midtrans), BIB, hari lomba, isi hasil di perangkat atau kertas, terbit hasil, profil dan ranking.
- Impor data lama (K424): sumber, format, pencocokan dibantu sistem, keputusan admin; data siswa asli tidak masuk git.
- Keamanan dan privasi: apa yang publik di profil (tanpa NISN, NIK, tanggal lahir lengkap), hak per peran, jejak audit.
- Asisten AI banyak penyedia (OpenAI-compatible, Gemini, Claude; K426), notifikasi email/WA/web push/dalam aplikasi (K427).
- UI: shadcn studio Pro dan Hugeicons Pro (K418), aturan bahasa UI dan skill bahasa-indonesia-plain.
- Uji dan CI: Pest, Vitest, Playwright, Larastan, Pint, ESLint/Prettier; CI GitHub tanpa deploy, image dibangun di server (K419).
- Pembagian tahap dan tugas: Tahap 19 kerangka dan CI lebih dulu, lalu urutan K426 (akun, profil, pendaftaran, pembayaran, impor dan hasil, kemudian hari lomba, videotron, asisten AI, galeri); tiap tugas cukup kecil untuk paling banyak 200 ribu token (K416), dengan berkas, ketergantungan, dan gelombang sejajar (paling banyak tiga, tanpa berkas yang sama).

Selama menulis, wawancarai saya dengan AskUserQuestion untuk tiap hal yang belum diputuskan (paling banyak empat pertanyaan sekali, dengan pilihan yang disarankan). Catat tiap jawaban sebagai keputusan K baru di agent/KEPUTUSAN.md hari itu juga dan perbarui bagian "Sistem baru lintasan.org" di agent/ATURAN.md.

Selesai bila rancangan lengkap dan saya menyetujuinya. Lalu buat berkas tugas Tahap 19 di agent/tugas/ (F19-xx), perbarui PROGRES (status dan prompt sesi kerangka), dan arsipkan Tahap 18 bila saya setuju (K384). Batas konteks K416: sesi paling banyak 250 ribu token; bila hampir lewat, dorong cabang dan tulis prompt lanjutan. Satu PR, judul dan isi bahasa Inggris, commit sebagai Arumi Studios tanpa atribusi AI, gabungkan saat CI hijau.
```

Sesi 3, kerangka dan CI (setelah rancangan disetujui):

```
Lanjutkan repo arumiforge/milklife. Baca CLAUDE.md, agent/PROGRES.md, K417–K429, dan rancangan yang disetujui. Hapus stack lama, pasang kerangka Laravel stabil terbaru + Inertia + React + Vite (TypeScript strict), PostgreSQL, Octane FrankenPHP worker mode, nwidart/laravel-modules, shadcn studio Pro dan Hugeicons Pro (lisensi di luar git), Pest, Vitest, Playwright, Larastan, Pint, ESLint + Prettier. Lingkungan cloud MILKLIFE sudah memasang PHP 8.5, Node 26, PostgreSQL 18, dan Redis (K430, agent/SETUP-CLOUD.md); minta kunci shadcn studio Pro dan Hugeicons Pro lewat request_credential. Ganti .github/workflows dengan CI baru (lint, uji, bangun; tanpa deploy, K419) dan Dockerfile/compose untuk bangun di server. Perbarui CLAUDE.md, PETA-KODE, KONTEKS, SETUP-CLOUD. Batas konteks K416. Satu PR, bahasa Inggris, commit sebagai Arumi Studios tanpa atribusi AI.
```

### Tahap 18 — Panel admin tertata (dihentikan, K417)

Telaah audit UI/UX panel admin dan wawancara pemilik 10 Desember 2026 (K387–K394), ditambah audit ulang 11 Desember (K395–K398). Gelombang 1 dan 2 dikerjakan sekaligus (K411); tiap PR digabung begitu CI hijau dan tiap gelombang dipasang begitu hijau (K387 butir 4). Paling banyak tiga tugas sejajar (K212), dan tugas yang berbagi berkas tidak berjalan sejajar; contoh F18-04 disetujui 15 Desember 2026 (K415). Gelombang 1 sampai 3 selesai; sisipan #484 membuat nama nomor berhuruf kapital di Cek Pendaftaran dan halaman rincian. Tidak ada migrasi; pasang dengan `npm run bangun` dan `php spark aset:minify`, dan `writable/cache` harus bisa ditulis (pratinjau BIB F18-18).

| Gel. | Tugas | Status | K |
|---|---|---|---|
| 1 | [F18-01](tugas/F18-01-perbaikan-cepat-hasil-juri.md) Perbaikan cepat Hasil, juri, dan buku | selesai (#475) | K390, K391, K394 |
| 1 | [F18-02](tugas/F18-02-komponen-bersama-bib.md) Komponen bersama: dropdown, bagian lipat, pilih berkas, angka, Urutkan BIB | selesai (#476) | K390, K394 |
| 1 | [F18-03](tugas/F18-03-perbaikan-kecil-pengaturan.md) Perbaikan kecil Pengaturan | selesai (#478) | K394 |
| 1 | [F18-18](tugas/F18-18-pengaman-pendaftaran-lunas.md) Pengaman pendaftaran Lunas, rekor, pratinjau BIB cadangan | selesai (#480) | K396, K398 |
| 1 | [F18-19](tugas/F18-19-hitungan-babak-trilomba.md) Hitungan babak Trilomba gabungan, kartu Belum diverifikasi (setelah F18-02) | selesai (#483) | K397, K398 |
| 1 | [F18-21](tugas/F18-21-tanggal-excel-pendaftaran.md) Tanggal daftar dan Waktu lunas berformat Indonesia di unduhan pendaftaran | selesai (#479) | K413 |
| 2 (bersama 1) | [F18-04](tugas/F18-04-contoh-tampilan-html.md) Contoh tampilan HTML tata letak baru | selesai (#477, K415) | K387–K391, K411 |
| 2 (bersama 1) | [F18-20](tugas/F18-20-putra-putri-kapital.md) Putra, Putri, Mix berhuruf kapital di judul dan tabel | selesai (#481) | K398, K411 |
| 3 | [F18-05](tugas/F18-05-kerangka-tiga-kolom-laci.md) Kerangka tiga kolom, laci kanan, Panduan, tab bertingkat | selesai (#485) | K388, K389 |
| 3 | [F18-06](tugas/F18-06-bilah-simpan-menempel.md) Bilah simpan menempel (setelah F18-05) | selesai (#486) | K391 |
| 3 | [F18-07](tugas/F18-07-menu-aksi-baris.md) Menu aksi ⋮ (setelah F18-05) | selesai (#487) | K391 |
| 4 | [F18-08](tugas/F18-08-pengaturan-tertata.md) Pengaturan tertata | batal (K417) | K388–K390 |
| 4 | [F18-09](tugas/F18-09-dokumen-dan-cetak.md) Dokumen & Cetak, Rekap UPP di Hasil | batal (K417) | K390 |
| 5 | [F18-10](tugas/F18-10-jadwal-pertandingan-ringkas.md) Jadwal pertandingan berfokus ke tabel | batal (K417) | K392 |
| 5 | [F18-11](tugas/F18-11-heat-dan-isi-hasil.md) Heat dan lintasan, Isi hasil | batal (K417) | K391, K392 |
| 5 | [F18-12](tugas/F18-12-juri-wasit-daftar-ulang.md) Juri dan wasit, Daftar ulang | batal (K417) | K388, K392 |
| 6 | [F18-13](tugas/F18-13-tabel-lebar-ramping.md) Tabel lebar ramping | batal (K417) | K391 |
| 6 | [F18-14](tugas/F18-14-rekap-dan-konten-publik.md) Rekap dan Konten halaman publik | batal (K417) | K389 |
| 6 | [F18-15](tugas/F18-15-dasbor-menurut-tahap.md) Dasbor menurut tahap acara | batal (K417) | K392 |
| 7 | [F18-16](tugas/F18-16-ctrl-k-cari-semua.md) Ctrl K mencari semua | batal (K417) | K393 |
| 7 | [F18-17](tugas/F18-17-panduan-admin-dan-penutupan.md) Panduan admin dan penutupan tahap | batal (K417) | K387 |

## Menunggu pemilik

- Produksi lama (mac2026.web.id) tidak menarik kode baru sampai stack baru selesai (K417); gelombang 1–3 Tahap 18 yang sudah digabung tidak perlu dipasang.
- Siapkan berkas lisensi shadcn studio Pro dan Hugeicons Pro untuk sesi kerangka (di luar git, K418).

## Selesai

Ringkasan tiap tahap di `agent/arsip/tahap-<n>.md`. Berkas tugas Tahap 0–17 dan draf rencana di `dokumen/draf/` sudah dihapus (K384, K414); isinya di riwayat git.

| Tahap | Selesai | Arsip |
|---|---|---|
| 0 Fondasi, 1 Kerangka | 10–11 November 2026 | [0](arsip/tahap-0.md), [1](arsip/tahap-1.md) |
| 2 Pengaturan, 3 Halaman depan, 4 Pendaftaran, 5 Bukti dan cek, 6 Panel data | 12 November 2026 | [2](arsip/tahap-2.md), [3](arsip/tahap-3.md), [4](arsip/tahap-4.md), [5](arsip/tahap-5.md), [6](arsip/tahap-6.md) |
| 7 Penyelesaian, 8 Hari lomba dan hasil | 18 November 2026 | [7](arsip/tahap-7.md), [8](arsip/tahap-8.md) |
| 9 Rombak tampilan, 10 Identitas visual anime | 22 November 2026 | [9](arsip/tahap-9.md), [10](arsip/tahap-10.md) |
| 11 Pelajaran hasil Seri 1 (dan sisipan F11-15 sampai F11-26) | 23 November 2026 | [11](arsip/tahap-11.md) |
| 12 Daftar ulang, hasil apa adanya | 2 Desember 2026 | [12](arsip/tahap-12.md) |
| 13 Hari lomba Seri 2 | 3 Desember 2026 | [13](arsip/tahap-13.md) |
| 14 Penyempurnaan sebelum hari lomba | 4 Desember 2026 | [14](arsip/tahap-14.md) |
| 15 Setelah lomba Seri 2 (dikerjakan sebelum lomba; deploy butir 1–9 terpasang, K379) | 8 Desember 2026 | [15](arsip/tahap-15.md) |
| 16 Tampilan hari lomba dan panel admin ringkas (deploy terpasang, K379) | 8 Desember 2026 | [16](arsip/tahap-16.md) |
| 17 Tambalan selama lomba (deploy terpasang, K386, K410) | 12 Desember 2026 | [17](arsip/tahap-17.md) |
