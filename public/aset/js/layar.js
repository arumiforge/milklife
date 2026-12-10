/**
 * Layar videotron (F9-13, K141, F11-09, K173; gaya slide panitia Seri 1
 * F15-23, K296). Modul ES, dimuat `app/Views/layar/index.php`.
 *
 * - Data awal dari atribut `data-awal`, lalu `fetch(data-sumber)` setiap
 *   `data-segar` detik. Bila jaringan putus atau server menolak, data
 *   terakhir tetap tampil dengan tanda "Sambungan terputus".
 * - **Slide**: berasio tetap di tengah layar, sisa layar hitam (K296 butir 5).
 *   Rasio dari `data-rasio` (Pengaturan > Videotron) atau `?rasio=`:
 *   `16:9` (bawaan), `4:3`, `21:9`, `32:9`, `9:16`, `penuh` (ikuti layar).
 *   Ukuran di dalam slide memakai unit kontainer (`cqh`, `cqw`) di blok F15-23
 *   `masukan.css`, jadi slide di layar 4K dan di gambar kecil pratinjau sama
 *   persis, hanya skalanya beda. `?skala=` memperbesar atau memperkecil huruf.
 * - **Kepala**: logo acara di kiri atas (`data-logo`) dan satu judul kapital
 *   di tengah (`judul_slide` dari server, misalnya "HASIL LARI 1000 M - PUTRI
 *   KU 12 FINAL"), satu baris, mengecil sampai muat tanpa menimpa logo. Slide
 *   satu heat menulis heatnya kecil dan tipis di bawah judul, di atas blok
 *   biru tua sewarna panel selebar teksnya (terbaca di latar apa pun)
 *   ("HEAT 2", juga "KELOMPOK 2" atau "GABUNGAN"), diambil dari `babak` panel
 *   sesudah " · " (F17-33, K359); judul sendiri tetap tanpa heat.
 * - **Tabel**: satu panel biru tua berisi bilah bergaris pemisah tipis
 *   (daftar rapi, F17-33, K359), tanpa baris judul kolom di semua slide
 *   (Hasil, Daftar atlet, beregu, klasemen, jadwal, kosong). 7–8 baris:
 *   selalu 8 bilah, sisanya bilah kosong. 1–6 baris (`BARIS_SEDIKIT`): hanya bilah berisi, tanpa bilah
 *   kosong; bilah lebih tinggi (paling besar 1,5 kali) dan huruf sedikit
 *   lebih besar (paling besar 1,25 kali, supaya tidak jauh beda dengan slide
 *   8 bilah; CSS `.vt-tabel[data-sedikit]`). Panel selalu mulai tepat di
 *   bawah kepala (judul dan heat) di semua slide, tidak ke tengah, walau sisa
 *   bawah kosong.
 *   Perorangan: peringkat polos (Hasil) atau lintasan/urutan (Daftar atlet),
 *   BIB, nama, sekolah, kotak. Beregu: kolom pertama, nama regu (sudah memuat
 *   sekolah), kotak; tanpa kolom dan data anggota (F17-33, K359, menggantikan
 *   anggota inti F17-05, K334). Klasemen: peringkat, sekolah, emas, perak,
 *   perunggu, kotak jumlah (poin pada metode poin). Papan putar jadwal:
 *   nomor, lokasi, kotak jam. Kolom angka pendek (peringkat, lintasan, I–III)
 *   sempit dan ikut ukuran huruf, supaya nama dan sekolah lebih lega. Kolom
 *   kotak (teks polos rata kanan, tanpa latar warna sejak K359): prestasi
 *   apa adanya dari server di Hasil, kosong di bilah sisa; Daftar atlet tanpa
 *   kolom kotak, nama dan sekolah memakai lebarnya (F17-39, K365); tanpa Q/q
 *   dan CR; hanya DNS, DNF, DQ, NM
 *   (label Pengaturan > Istilah) merah bila tanpa prestasi (K296 butir 4).
 *   Semua sel bilah satu slide memakai satu ukuran dan satu tebal huruf
 *   (F17-33, K359): tidak ada sel yang menipis, mengecil sendiri, atau
 *   berelipsis. Teks panjang turun ke baris berikutnya sebanyak yang perlu
 *   dan hanya bilahnya yang meninggi; bilah lain tetap setinggi dasar
 *   (81 % tinggi slide / 8). Satu-satunya pengaman: bila semua bilah
 *   melebihi panel, huruf seluruh slide mengecil dengan faktor yang sama
 *   (`--vt-susut`). Judul punya aturan sendiri: lebih tipis dulu (700, lalu
 *   600), lalu mengecil supaya tetap utuh satu baris. Slide tegak (9:16)
 *   menaruh sekolah di bawah nama.
 * - **Latar**: gambar unggahan admin (`data-latar`, K173) di semua slide,
 *   selain itu gradien oranye (Hasil, klasemen, per KU) atau biru (Daftar
 *   atlet, per sesi, jadwal) dari `latar` di data (K296 butir 2).
 * - **Tampilan tetap** (`pengaturan.tetap`, alamat `/layar/<jenis>/…/<halaman>`):
 *   satu tautan satu slide (F15-19, K280). Server sudah memotong per 8 baris,
 *   jadi `?halaman=` tidak dibaca di sini. Data baru masuk diam-diam.
 *   Tampilan yang belum berisi: kepala lengkap (juga heat), 8 bilah kosong
 *   berkotak, dan satu keterangan besar ("Daftar atlet belum ada", "Hasil
 *   belum ada").
 * - **Papan putar** (`/layar/putar`): isi dipotong per 8 baris dan diputar per
 *   `pengaturan.lama` detik (urutan dan pilihan dari Pengaturan > Videotron).
 * - **Hasil satu hari** (`/layar/hari/<tanggal>`, F17-06, K335): semua hasil
 *   terbit hari itu dipotong per 8 baris dan diputar seperti papan putar,
 *   dengan **transisi** (`pengaturan.transisi`, F17-33, K359): bilah slide
 *   lama menghilang satu per satu dari bawah ke atas (jeda 50 ms, 200 ms per
 *   bilah; judul terakhir), lalu slide baru muncul dari atas ke bawah (judul
 *   dulu, jeda 70 ms, 260 ms per bilah).
 *   Slide 8 bilah: keluar ±0,65 detik, masuk ±0,9 detik. Tanpa gerak dan
 *   tanpa fase keluar bila peramban meminta gerak dikurangi.
 *   `?putar=0` mematikan pergantian otomatis; slide hanya pindah dengan tombol.
 *   `?halaman=` = slide awal.
 * - **Pratinjau** (`?pratinjau=1` atau `data-pratinjau`, gambar kecil di
 *   daftar `/layar`, K296 butir 7): tanpa pengambilan data berkala, tanpa
 *   putaran, tanpa tombol dan papan ketik.
 * - Satu `setInterval` (detak 1 detik) mengatur putaran, kendali, dan
 *   pengambilan data, jadi aman berjalan berjam-jam.
 * - Tombol layar penuh (juga tombol F). Di papan putar dan hasil satu hari:
 *   panah kanan, Page Down, dan Spasi ke slide berikutnya; panah kiri dan
 *   Page Up ke slide sebelumnya (remote presentasi mengirim Page Up/Down);
 *   P menjeda atau melanjutkan pergantian otomatis (tanda "Dijeda").
 *   Di tampilan tetap tombol yang sama membuka tampilan di sebelahnya
 *   (`navigasi.sebelum`/`navigasi.sesudah` dari server): halaman berikutnya,
 *   lalu heat berikutnya acara yang sama (Hasil sampai Hasil gabungan);
 *   di ujung deret tidak terjadi apa-apa (F17-39, K365).
 * - **Panah kecil** di pojok kanan bawah semua layar (`[data-panah-layar]`,
 *   F17-43, K370): tipis dan agak transparan, jelas saat disentuh kursor;
 *   klik sama dengan panah kiri atau kanan di papan ketik. Di tampilan tetap
 *   panah yang tidak punya tujuan (ujung deret) redup dan tidak bisa diklik.
 * - Parameter lama `?susunan=` dan `?baris=` diabaikan.
 *
 * Kelas Tailwind ditulis utuh di berkas ini supaya ikut dipindai `npm run css`.
 */
const akar = document.querySelector('[data-layar]');

const RASIO = ['16:9', '4:3', '21:9', '32:9', '9:16', 'penuh'];
const BARIS = 8;
// Transisi pergantian slide (F17-33, K359): keluar tiap bilah 50 ms dari bawah, 200 ms per bilah.
// Masuk (CSS): tiap bilah 70 ms dari atas, 260 ms per bilah.
const KELUAR_JEDA = 50;
const KELUAR_LAMA = 200;
// Teks bilah paling kecil sekian kali ukuran normalnya; yang belum muat lebih tipis, lalu elipsis (K359).
// Paling banyak sekian baris: tanpa bilah sisa, bilah lebih tinggi dan huruf lebih besar (F17-33, K359).
const BARIS_SEDIKIT = 6;
const LABEL = {
    hasil: 'Hasil',
    start: 'Daftar atlet',
    juara_umum: 'Klasemen juara umum',
    berlangsung: 'Sedang berlangsung',
    jadwal: 'Jadwal berikutnya',
};
// Kode tanpa prestasi yang tampil merah di kotak (K296 butir 4).
const KODE_MERAH = ['DNS', 'DNF', 'DQ', 'NM'];

function angka(nilai, min, maks) {
    const n = Number.parseFloat(nilai);
    return Number.isFinite(n) ? Math.min(maks, Math.max(min, n)) : null;
}

function el(tag, kelas = '', teks = null) {
    const e = document.createElement(tag);
    if (kelas) e.className = kelas;
    if (teks !== null && teks !== undefined) e.textContent = String(teks);
    return e;
}

function teks(nilai) {
    return nilai === null || nilai === undefined ? '' : String(nilai);
}

/**
 * Heat, kelompok, atau "Gabungan" dari babak panel: bagian sesudah " · "
 * ("Penyisihan · Heat 2" → "Heat 2"); babak saja → kosong (F17-33, K359).
 */
function teksSub(babak) {
    return String(babak || '').split(' · ').slice(1).join(' · ');
}

if (akar) {
    const param = new URLSearchParams(window.location.search);
    const pratinjau = akar.dataset.pratinjau !== undefined || param.get('pratinjau') === '1';
    const paksa = {
        skala: angka(param.get('skala'), 0.5, 3) ?? 1,
        lama: param.has('lama') ? angka(param.get('lama'), 3, 600) : null,
        halaman: param.has('halaman') ? Math.round(angka(param.get('halaman'), 1, 999) ?? 1) : null,
        // `?putar=0`: tanpa pergantian otomatis, slide pindah dengan tombol saja (K335).
        putar: param.get('putar') !== '0',
    };
    const sumber = akar.dataset.sumber;
    const segarMs = (angka(akar.dataset.segar, 5, 600) ?? 30) * 1000;

    // `?rasio=` menimpa Pengaturan > Videotron untuk satu tautan; CSS membaca `data-rasio`.
    if (RASIO.includes(param.get('rasio'))) akar.dataset.rasio = param.get('rasio');
    if (!RASIO.includes(akar.dataset.rasio)) akar.dataset.rasio = '16:9';

    let data = null;
    try {
        data = JSON.parse(akar.dataset.awal || 'null');
    } catch {
        data = null;
    }
    akar.removeAttribute('data-awal');

    const keadaan = {
        slide: [],
        // Tampilan tetap: halaman dipilih server lewat alamat (F15-19).
        indeks: data?.pengaturan?.tetap ? 0 : (paksa.halaman ?? 1) - 1,
        gantiPada: 0,
        ambilPada: pratinjau ? Infinity : Date.now() + segarMs,
        sedangAmbil: false,
        jumlahAmbil: 0,
        putus: false,
        diam: 0,
        ukurUlang: 0,
        // Jeda pergantian otomatis (tombol P, K335).
        jeda: false,
        // Pewaktu fase keluar transisi (F17-33, K359); 0 = tidak sedang keluar.
        keluar: 0,
    };

    // ---------- Kerangka slide ----------
    const slide = el('div', 'vt-slide');
    if (paksa.skala !== 1) slide.style.setProperty('--skala', String(paksa.skala));
    if (akar.dataset.latar) {
        // Latar unggahan admin menggantikan gradien bawaan di semua slide (K173).
        const gambar = el('img', 'vt-gambar-latar');
        gambar.src = akar.dataset.latar;
        gambar.alt = '';
        slide.append(gambar);
    }

    const kepala = el('div', 'vt-kepala');
    let logo = null;
    if (akar.dataset.logo) {
        logo = el('img', 'vt-logo');
        logo.src = akar.dataset.logo;
        logo.alt = '';
        logo.dataset.logoLayar = '';
        // Lebar logo baru diketahui setelah dimuat; judul dipaskan ulang supaya tidak menimpanya.
        logo.addEventListener('load', () => pasJudul(), { once: true });
        kepala.append(logo);
    }
    const judul = el('h2', 'vt-judul');
    judul.dataset.judulSlide = '';
    // Heat di bawah judul, kecil dan tipis (F17-33, K359); kosong = tersembunyi.
    const sub = el('p', 'vt-sub-judul');
    sub.dataset.subJudul = '';
    kepala.append(judul, sub);

    const tabel = el('div', 'vt-tabel');
    tabel.setAttribute('role', 'table');
    const kosong = el('div', 'vt-kosong');
    // Keterangan kosong ikut urutan bilah pertama saat transisi.
    kosong.style.setProperty('--vt-urut', '1');
    const kurangiGerak = window.matchMedia?.('(prefers-reduced-motion: reduce)');
    slide.append(kepala, tabel, kosong);

    // Tanda sambungan putus melayang di pojok kanan bawah layar.
    const kaki = el('footer', 'vt-kaki');
    const status = el('p', 'hidden');
    status.setAttribute('role', 'status');
    kaki.append(status);

    akar.querySelector('[data-kerangka-layar]')?.remove();
    akar.append(slide, kaki);

    function tetap() {
        return !!data?.pengaturan?.tetap;
    }

    function urutanIsi() {
        const isiData = data?.pengaturan?.isi;
        return Array.isArray(isiData) ? isiData.filter((k) => LABEL[k]) : Object.keys(LABEL);
    }

    /** Label kode keterangan dari istilah (F15-13); kode lain apa adanya. */
    function labelKode(kode) {
        return data?.istilah?.kode?.[kode] || kode;
    }

    function lamaTampil() {
        return (paksa.lama ?? angka(data?.pengaturan?.lama, 3, 600) ?? 12) * 1000;
    }

    // ---------- Slide dari data ----------
    function potong(baris) {
        const hasil = [];
        for (let i = 0; i < baris.length; i += BARIS) hasil.push(baris.slice(i, i + BARIS));
        return hasil.length ? hasil : [[]];
    }

    /** Slide dari satu butir isi (panel hasil, daftar atlet, klasemen, jadwal), per 8 baris. */
    function slideButir(jenis, butir, judulCadangan, latarCadangan) {
        const kolom = jenis === 'juara_umum' ? 'klasemen'
            : jenis === 'jadwal' || jenis === 'berlangsung' ? 'jadwal'
                : butir.beregu ? 'regu' : 'orang';
        const latar = data?.latar || latarCadangan;
        return potong(butir.baris || []).map((baris, i) => ({
            kunci: jenis + ':' + (butir.kunci || butir.id || '') + ':' + i,
            jenis, kolom, latar, baris,
            judul: butir.judul_slide || judulCadangan,
            sub: teksSub(butir.babak),
            metode: butir.metode,
            lintasan: butir.lintasan !== false,
            kosong: null,
        }));
    }

    function slideJenis(jenis) {
        if (!data) return [];
        if (jenis === 'hasil' || jenis === 'start') {
            return (data[jenis] || []).filter((n) => n.baris?.length).flatMap((n) => slideButir(
                jenis, n,
                data.judul_slide || [LABEL[jenis], n.nomor, n.kelompok_umur, String(n.babak || '').split(' · ')[0]].filter(Boolean).join(' '),
                jenis === 'start' ? 'biru' : 'oranye',
            ));
        }
        if (jenis === 'juara_umum') {
            return (data.juara_umum || []).filter((j) => j.baris?.length).flatMap((j) => slideButir(
                jenis, j, data.judul_slide || LABEL.juara_umum + ' ' + (j.label || ''), 'oranye',
            ));
        }
        const daftar = data[jenis];
        if (!Array.isArray(daftar) || !daftar.length) return [];
        return slideButir(jenis, { kunci: jenis, baris: daftar }, LABEL[jenis], 'biru');
    }

    /** Susun ulang semua slide (data baru atau ukuran layar berubah). */
    function susun() {
        const kunciSekarang = keadaan.slide[keadaan.indeks]?.kunci;
        const urutan = urutanIsi();
        let daftar = urutan.flatMap((jenis) => slideJenis(jenis));
        if (!daftar.length) {
            const jenis = urutan[0] || 'hasil';
            // Kepala lengkap, 8 bilah kosong berkotak, dan satu keterangan besar (K280, K296).
            daftar = [{
                kunci: 'kosong', jenis, kolom: jenis === 'juara_umum' ? 'klasemen' : 'orang',
                latar: data?.latar || (jenis === 'start' ? 'biru' : 'oranye'),
                judul: data?.judul_slide || data?.kepala?.judul || data?.judul || data?.acara?.nama || 'Papan hasil',
                sub: tetap() ? teksSub(data?.kepala?.sub) : '',
                baris: [],
                kosong: tetap() ? (data?.kosong || 'Hasil belum ada') : 'Hasil lomba tampil di sini setelah panitia menerbitkannya.',
            }];
        }
        keadaan.slide = daftar;
        const lama = daftar.findIndex((s) => s.kunci === kunciSekarang);
        tampilkan(lama >= 0 ? lama : Math.min(keadaan.indeks, daftar.length - 1));
    }

    // ---------- Bilah ----------
    function sel(kelas, isi = '', nama = '') {
        const e = el('div', 'vt-sel ' + kelas);
        e.setAttribute('role', 'cell');
        if (nama) e.setAttribute('aria-label', nama);
        const s = el('span', '', isi);
        e.append(s);
        return e;
    }

    function kotakHasil(b) {
        const k = sel('vt-kotak');
        if (b.prestasi) {
            k.firstChild.textContent = b.prestasi;
        } else if (KODE_MERAH.includes(b.keterangan)) {
            k.firstChild.textContent = labelKode(b.keterangan);
            k.dataset.kode = b.keterangan;
        }
        return k;
    }

    /**
     * Satu bilah; `b` kosong untuk bilah sisa (berkotak, kecuali Daftar atlet).
     * Daftar atlet tanpa kolom kotak kosong di kanan: nama dan sekolah memakai
     * lebarnya (`data-tanpa-kotak`, F17-39, K365).
     */
    function bilah(s, b) {
        const baris = el('div', 'vt-bilah');
        baris.dataset.kolom = s.kolom;
        baris.setAttribute('role', 'row');
        const tanpaKotak = s.jenis === 'start';
        baris.toggleAttribute('data-tanpa-kotak', tanpaKotak);
        if (!b) {
            baris.dataset.kosong = '';
            if (s.kolom === 'orang') baris.append(sel('vt-no'), sel('vt-bib'), sel('vt-nama'), sel('vt-sekolah'));
            else if (s.kolom === 'jadwal') baris.append(sel('vt-nama'), sel('vt-sekolah'));
            else if (s.kolom === 'klasemen') baris.append(sel('vt-no'), sel('vt-nama'), sel('vt-e'), sel('vt-p'), sel('vt-g'));
            else baris.append(sel('vt-no'), sel('vt-nama'));
            if (!tanpaKotak) baris.append(sel('vt-kotak'));
            return baris;
        }
        if (s.kolom === 'klasemen') {
            const kotak = sel('vt-kotak', s.metode === 'poin' && b.poin !== undefined && b.poin !== null ? b.poin : teks(b.jumlah));
            baris.append(
                sel('vt-no', teks(b.peringkat)),
                sel('vt-nama', b.sekolah),
                sel('vt-e vt-medali', teks(b.emas ?? 0), 'Juara I'),
                sel('vt-p vt-medali', teks(b.perak ?? 0), 'Juara II'),
                sel('vt-g vt-medali', teks(b.perunggu ?? 0), 'Juara III'),
                kotak,
            );
            return baris;
        }
        if (s.kolom === 'jadwal') {
            const lokasi = [b.lokasi, b.hari && b.hari !== 'Hari ini' ? b.hari : ''].filter(Boolean).join(' · ');
            baris.append(
                sel('vt-nama', [b.nomor, b.kelompok_umur, b.babak].filter(Boolean).join(' · ')),
                sel('vt-sekolah', lokasi),
                sel('vt-kotak', teks(b.jam)),
            );
            return baris;
        }
        // Hasil: peringkat polos; Daftar atlet: lintasan atau urutan (K272).
        const pertama = tanpaKotak ? teks(b.lintasan) : teks(b.peringkat);
        if (s.kolom === 'regu') {
            baris.append(sel('vt-no', pertama), sel('vt-nama', b.nama));
        } else {
            baris.append(sel('vt-no', pertama), sel('vt-bib', teks(b.nomor_dada)), sel('vt-nama', b.nama), sel('vt-sekolah', b.sekolah));
        }
        if (!tanpaKotak) baris.append(kotakHasil(b));
        return baris;
    }

    // ---------- Pas ukuran huruf ----------
    const jangkauan = document.createRange();

    function meluap(e) {
        const span = e.firstElementChild;
        if (!span) return e.scrollHeight > e.clientHeight + 1 || e.scrollWidth > e.clientWidth + 1;
        // Teks dalam span blok: tinggi baris teks (bukan kotak huruf yang sedikit lebih tinggi dari
        // `line-height`, yang membuat `scrollHeight` selalu lebih besar) dan lebar teks
        // sebenarnya (kotak rata kanan meluap ke kiri, tidak terhitung `scrollWidth`).
        jangkauan.selectNodeContents(span);
        return span.offsetHeight > e.clientHeight + 1 || jangkauan.getBoundingClientRect().width > e.clientWidth + 1;
    }

    /** Kecilkan huruf `e` sampai tidak meluap; tidak lebih kecil dari `minPx`. */
    function pasKecil(e, minPx) {
        if (!meluap(e)) return;
        let px = Number.parseFloat(getComputedStyle(e).fontSize) || 16;
        for (let i = 0; i < 40 && px > minPx && meluap(e); i++) {
            px = Math.max(minPx, px * 0.93);
            e.style.fontSize = px.toFixed(2) + 'px';
        }
    }

    /**
     * Paskan judul satu baris: huruf lebih tipis dan sedikit lebih rapat dulu
     * (`data-ringan` 1, 2, CSS), baru mengecil, paling kecil `minPx`.
     */
    function pasRingan(e, minPx) {
        if (!meluap(e)) return;
        e.dataset.ringan = '1';
        if (!meluap(e)) return;
        e.dataset.ringan = '2';
        if (!meluap(e)) return;
        pasKecil(e, minPx);
    }

    /** Hapus hasil paskan sebelumnya (ukuran, tebal). */
    function setelUlang(e) {
        e.style.fontSize = '';
        delete e.dataset.ringan;
    }

    function pasJudul() {
        const lebar = slide.clientWidth;
        if (!lebar) return;
        setelUlang(judul);
        // Judul di tengah slide; lebarnya tidak sampai ke logo kiri (simetris), paling lebar 72 %.
        // Slide tegak menaruh logo di atas judul (CSS), jadi judul boleh hampir selebar slide.
        const logoSejajar = logo && getComputedStyle(logo).position === 'absolute';
        let maks = logoSejajar ? lebar * 0.72 : lebar * 0.96;
        if (logoSejajar && logo.complete && logo.naturalWidth) {
            const kanan = logo.getBoundingClientRect().right - slide.getBoundingClientRect().left;
            maks = Math.min(maks, lebar - 2 * (kanan + lebar * 0.01));
        }
        judul.style.maxWidth = Math.max(lebar * 0.3, maks).toFixed(1) + 'px';
        // Judul: lebih tipis dulu, lalu mengecil supaya tetap utuh satu baris.
        pasRingan(judul, sisiPendek() * 0.022);
        sub.style.fontSize = '';
        sub.style.maxWidth = judul.style.maxWidth;
        if (sub.textContent) pasKecil(sub, sisiPendek() * 0.016);
    }

    /** Sisi slide yang lebih pendek: acuan huruf terkecil (tinggi pada slide mendatar, lebar pada slide tegak). */
    function sisiPendek() {
        return Math.min(slide.clientHeight, slide.clientWidth);
    }

    function pasSemua() {
        const tinggi = sisiPendek();
        if (!tinggi) return;
        pasJudul();
        // Sel bilah tidak dipaskan satu per satu: semua sel satu ukuran dan satu tebal,
        // teks panjang turun baris dan bilahnya meninggi (CSS, F17-33, K359). Satu-satunya
        // pengaman: bila semua bilah melebihi panel, huruf dan tinggi dasar bilah seluruh
        // slide mengecil dengan faktor yang sama (`--vt-susut`).
        tabel.style.removeProperty('--vt-susut');
        const maks = slide.clientHeight * 0.81;
        let faktor = 1;
        for (let i = 0; i < 20 && tabel.scrollHeight > maks + 1 && faktor > 0.4; i++) {
            faktor *= 0.95;
            tabel.style.setProperty('--vt-susut', faktor.toFixed(3));
        }
        const p = kosong.firstElementChild;
        if (p) {
            p.style.fontSize = '';
            pasKecil(p, tinggi * 0.025);
        }
    }

    // ---------- Tampilkan ----------
    /** Transisi keluar-masuk dipakai: rangkaian satu hari, bukan pratinjau (K335). */
    function pakaiTransisi() {
        return !!data?.pengaturan?.transisi && !pratinjau;
    }

    /**
     * Pindah ke slide `indeks`. Saat slide berganti dengan transisi, bilah
     * menghilang dulu dari bawah ke atas (`.vt-keluar`), baru slide baru
     * digambar dan muncul dari atas ke bawah (`.vt-masuk`, F17-33, K359).
     * Selama fase keluar, panggilan berikutnya hanya mengganti tujuan.
     * Gerak dikurangi: tanpa fase keluar dan tanpa gerak (CSS).
     */
    function tampilkan(indeks) {
        const jumlah = keadaan.slide.length;
        if (!jumlah) return;
        keadaan.indeks = ((indeks % jumlah) + jumlah) % jumlah;
        keadaan.gantiPada = Date.now() + lamaTampil();
        if (keadaan.keluar) return;
        const kunciLama = slide.dataset.kunci;
        const ganti = pakaiTransisi() && !!kunciLama && kunciLama !== keadaan.slide[keadaan.indeks].kunci;
        if (ganti && !kurangiGerak?.matches) {
            slide.classList.remove('vt-masuk');
            slide.classList.add('vt-keluar');
            const langkah = Number(slide.style.getPropertyValue('--vt-maks')) || 0;
            keadaan.keluar = setTimeout(() => {
                keadaan.keluar = 0;
                slide.classList.remove('vt-keluar');
                gambar(true);
            }, langkah * KELUAR_JEDA + KELUAR_LAMA);
            return;
        }
        gambar(ganti);
    }

    /** Gambar slide `keadaan.indeks`; `masuk` = jalankan transisi masuk. */
    function gambar(masuk) {
        const jumlah = keadaan.slide.length;
        if (!jumlah) return;
        keadaan.indeks = Math.min(keadaan.indeks, jumlah - 1);
        const s = keadaan.slide[keadaan.indeks];
        slide.dataset.kunci = s.kunci;

        slide.dataset.latarBawaan = s.latar === 'biru' ? 'biru' : 'oranye';
        slide.dataset.jenis = s.jenis;
        judul.textContent = s.judul;
        sub.textContent = s.sub || '';

        // 1–6 baris: hanya bilah berisi, lebih tinggi dan berhuruf lebih besar (CSS `data-sedikit`);
        // 7–8 baris dan tampilan kosong: selalu 8 bilah, sisanya bilah kosong (F17-33, K359).
        const n = Math.min(s.baris.length, BARIS);
        const sedikit = n > 0 && n <= BARIS_SEDIKIT;
        tabel.dataset.baris = String(n);
        tabel.toggleAttribute('data-sedikit', sedikit);
        // Tanpa baris judul kolom di semua slide (F17-33, K359).
        const daftarBilah = [];
        for (let i = 0; i < (sedikit ? n : BARIS); i++) daftarBilah.push(bilah(s, s.baris[i]));
        // Urutan transisi: judul 0, bilah 1, 2, …; keluar dibalik dari `--vt-maks`.
        daftarBilah.forEach((e, i) => e.style.setProperty('--vt-urut', String(i + 1)));
        slide.style.setProperty('--vt-maks', String(daftarBilah.length));
        tabel.replaceChildren(...daftarBilah);

        kosong.replaceChildren();
        if (s.kosong) kosong.append(el('p', '', s.kosong));

        pasSemua();
        keadaan.gantiPada = Date.now() + lamaTampil();

        // Transisi saat slide berganti (K335), bukan saat isi slide yang sama diperbarui.
        if (masuk) {
            slide.classList.remove('vt-masuk');
            void slide.offsetWidth;
            slide.classList.add('vt-masuk');
        }
    }

    // ---------- Data ----------
    function tulisStatus() {
        // Tanda sambungan putus (data terakhir tetap tampil) atau jeda (tombol P).
        status.textContent = keadaan.putus ? 'Sambungan terputus' : keadaan.jeda ? 'Dijeda · tekan P untuk lanjut' : '';
        status.className = keadaan.putus ? 'rounded-full bg-oranye-600 px-3 py-1 text-sm font-semibold text-white'
            : keadaan.jeda ? 'rounded-full bg-gray-900/80 px-3 py-1 text-sm font-semibold text-white' : 'hidden';
        akar.dataset.putus = keadaan.putus ? '1' : '0';
        akar.dataset.jeda = keadaan.jeda ? '1' : '0';
    }

    function terapkan(baru) {
        if (!baru || typeof baru !== 'object') return;
        const berubah = !data || baru.versi !== data.versi;
        data = baru;
        keadaan.putus = false;
        tulisStatus();
        aturPanah();
        if (berubah) susun();
    }

    async function ambil() {
        if (!sumber || keadaan.sedangAmbil) return;
        keadaan.sedangAmbil = true;
        keadaan.jumlahAmbil++;
        const batal = new AbortController();
        const batasWaktu = setTimeout(() => batal.abort(), 10000);
        try {
            const jawaban = await fetch(sumber, { headers: { Accept: 'application/json' }, cache: 'no-cache', signal: batal.signal });
            if (!jawaban.ok) throw new Error('HTTP ' + jawaban.status);
            terapkan(await jawaban.json());
            if (!pratinjau) keadaan.ambilPada = Date.now() + segarMs;
        } catch {
            keadaan.putus = true;
            tulisStatus();
            // Coba lagi lebih cepat selama terputus, data terakhir tetap tampil.
            if (!pratinjau) keadaan.ambilPada = Date.now() + Math.min(segarMs, 10000);
        } finally {
            clearTimeout(batasWaktu);
            keadaan.sedangAmbil = false;
        }
    }

    // ---------- Tombol layar penuh dan kendali ----------
    const tombolPenuh = pratinjau ? null : document.querySelector('[data-layar-penuh]');
    const bisaPenuh = !pratinjau && !!(document.fullscreenEnabled && document.documentElement.requestFullscreen);

    function alihPenuh() {
        if (!bisaPenuh) return;
        if (document.fullscreenElement) document.exitFullscreen?.().catch(() => {});
        else document.documentElement.requestFullscreen().catch(() => {});
    }

    function tampilkanKendali() {
        if (pratinjau) return;
        keadaan.diam = Date.now() + 3000;
        if (bisaPenuh) {
            tombolPenuh?.classList.remove('hidden', 'opacity-0');
            tombolPenuh?.classList.add('inline-flex');
        }
        document.body.classList.remove('cursor-none');
    }

    function aturIkonPenuh() {
        if (!tombolPenuh) return;
        const [masuk, keluar] = tombolPenuh.querySelectorAll('svg');
        const penuh = !!document.fullscreenElement;
        masuk?.classList.toggle('hidden', penuh);
        keluar?.classList.toggle('hidden', !penuh);
        tombolPenuh.setAttribute('aria-label', penuh ? 'Keluar dari layar penuh' : 'Layar penuh');
        tombolPenuh.title = (penuh ? 'Keluar dari layar penuh' : 'Layar penuh') + ' (F)';
    }

    /**
     * Buka alamat tampilan tetap di sebelahnya (`data.navigasi`, dari server)
     * dengan parameter alamat yang sama (`?rasio=`, `?skala=`); `false` bila
     * sudah di ujung deret.
     */
    function pindahTetap(arah) {
        const tujuan = data?.navigasi?.[arah];
        if (!tujuan) return false;
        const alamat = new URL(tujuan, location.href);
        alamat.search = location.search;
        location.assign(alamat.href);
        return true;
    }

    /**
     * Pindah satu slide (`sesudah` atau `sebelum`): tampilan tetap membuka
     * alamat di sebelahnya (F17-39, K365), selain itu slide berikutnya atau
     * sebelumnya di putaran. `false` bila tampilan tetap sudah di ujung.
     */
    function geser(arah) {
        if (tetap()) return pindahTetap(arah);
        tampilkan(keadaan.indeks + (arah === 'sesudah' ? 1 : -1));
        return true;
    }

    // Panah kecil di pojok kanan bawah (F17-43, K370).
    const panah = pratinjau ? [] : Array.from(document.querySelectorAll('[data-panah]'));

    function aturPanah() {
        for (const b of panah) {
            // Tampilan tetap di ujung deret: panah itu redup dan mati.
            const mati = tetap() && !data?.navigasi?.[b.dataset.panah];
            b.disabled = mati;
            b.setAttribute('aria-disabled', mati ? 'true' : 'false');
        }
    }

    function tombol(e) {
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        const maju = ['ArrowRight', 'PageDown', ' '].includes(e.key);
        const mundur = ['ArrowLeft', 'PageUp'].includes(e.key);
        if (e.key === 'f' || e.key === 'F') alihPenuh();
        else if (maju || mundur) {
            if (!geser(maju ? 'sesudah' : 'sebelum')) return;
        } else if ((e.key === 'p' || e.key === 'P') && !tetap()) {
            keadaan.jeda = !keadaan.jeda;
            keadaan.gantiPada = Date.now() + lamaTampil();
            tulisStatus();
        } else return;
        // Spasi dan Page Down tidak menggulir halaman.
        e.preventDefault();
        tampilkanKendali();
    }

    if (!pratinjau) {
        tombolPenuh?.addEventListener('click', alihPenuh);
        for (const b of panah) {
            b.addEventListener('click', () => {
                geser(b.dataset.panah);
                tampilkanKendali();
            });
        }
        document.addEventListener('fullscreenchange', aturIkonPenuh);
        document.addEventListener('keydown', tombol);
        document.addEventListener('pointermove', tampilkanKendali, { passive: true });
        document.addEventListener('pointerdown', tampilkanKendali, { passive: true });
    }

    // ---------- Detak ----------
    function detak() {
        const kini = Date.now();
        if (keadaan.diam && kini > keadaan.diam) {
            keadaan.diam = 0;
            tombolPenuh?.classList.add('opacity-0');
            document.body.classList.add('cursor-none');
        }
        if (keadaan.ukurUlang && kini >= keadaan.ukurUlang) {
            keadaan.ukurUlang = 0;
            tampilkan(keadaan.indeks);
        }
        // Tampilan tetap dan pratinjau tidak pernah berganti sendiri (K173, K280).
        // Hasil satu hari dengan `?putar=0` atau dijeda (P) juga diam sampai tombol ditekan (K335).
        if (tetap() || pratinjau || !paksa.putar || keadaan.jeda) keadaan.gantiPada = Infinity;
        else if (keadaan.slide.length > 1 && kini >= keadaan.gantiPada) tampilkan(keadaan.indeks + 1);
        else if (kini >= keadaan.gantiPada) keadaan.gantiPada = kini + lamaTampil();
        if (kini >= keadaan.ambilPada) ambil();
    }

    const pengamatUkuran = new ResizeObserver(() => {
        // Tunggu ukuran tenang sebentar sebelum memaskan ulang huruf.
        keadaan.ukurUlang = Date.now() + 250;
    });

    // ---------- Mulai ----------
    tulisStatus();
    aturPanah();
    susun();
    detak();
    const pewaktu = setInterval(detak, 1000);
    pengamatUkuran.observe(akar);
    // Huruf Inter selesai dimuat: lebar teks berubah, jadi paskan ulang.
    document.fonts?.ready.then(() => pasSemua());

    function berhenti() {
        clearInterval(pewaktu);
        clearTimeout(keadaan.keluar);
        pengamatUkuran.disconnect();
        document.removeEventListener('fullscreenchange', aturIkonPenuh);
        document.removeEventListener('keydown', tombol);
        document.removeEventListener('pointermove', tampilkanKendali);
        document.removeEventListener('pointerdown', tampilkanKendali);
    }

    window.addEventListener('pagehide', berhenti, { once: true });

    // Kait uji tampilan (`alat/uji-layar.mjs`), hanya bila `data-uji` dipasang.
    if (akar.dataset.uji !== undefined) {
        window.layarUji = {
            jumlah: () => keadaan.slide.length,
            indeks: () => keadaan.indeks,
            tetap: () => tetap(),
            judul: () => judul.textContent,
            sub: () => sub.textContent,
            barisSlide: () => keadaan.slide[keadaan.indeks]?.baris.length ?? 0,
            keluar: () => !!keadaan.keluar,
            judulPanel: () => [judul.textContent],
            rasio: () => akar.dataset.rasio,
            pratinjau: () => pratinjau,
            jumlahAmbil: () => keadaan.jumlahAmbil,
            tampilkan: (i) => tampilkan(i),
            terapkan: (baru) => terapkan(baru),
            susunUlang: () => susun(),
            ambil: () => ambil(),
            kendali: () => tampilkanKendali(),
            putus: () => keadaan.putus,
            jeda: () => keadaan.jeda,
            berhenti,
        };
    }
}
