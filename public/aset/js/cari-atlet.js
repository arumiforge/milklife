/*
 * Cari atlet (F15-33, K303 butir 6): satu skrip untuk halaman babak
 * `/jadwal/<id>` dan halaman hasil satu nomor `/hasil/<id>`. Markah di
 * `app/Views/seri/_cari_atlet.php`; kotak `[data-cari-atlet]` tersembunyi
 * sampai skrip ini memasangnya.
 *
 * - Baris yang dicari: `data-cari-baris` (pemilih CSS) di dalam
 *   `data-cari-wadah`. Teks barisnya `data-cari` bila ada (nama, BIB,
 *   sekolah, anggota regu), selain itu isi teks baris.
 * - Setiap kata harus ada di baris, tanpa beda huruf besar-kecil dan tanda
 *   aksen. Kata berupa angka saja (BIB) harus cocok utuh, jadi "12" tidak
 *   menemukan BIB 120 atau prestasi 12.34.
 * - Hanya baris yang bisa tampil yang dihitung: baris di tampilan yang
 *   disembunyikan (misalnya Lembar resmi saat Tampilan biasa dipilih)
 *   dilewati, sedangkan `<details>` yang tertutup dibuka.
 * - Baris cocok diberi `data-cari-cocok`; yang sedang ditunjuk
 *   `data-cari-kini`, digulir ke tengah layar. Enter dan tombol Berikutnya
 *   pindah ke kecocokan berikutnya (kembali ke awal setelah yang terakhir).
 * - Jumlah ditulis di `[data-cari-atlet-status]` (`role="status"`):
 *   "2 atlet ditemukan · 1 dari 2" atau "Tidak ada atlet yang cocok."
 */
(() => {
    'use strict';

    const TUNDA = 200;

    const normal = (teks) => (teks || '')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/\s+/g, ' ')
        .trim();

    // Baris bisa tampil: tidak ada leluhur ber-`display: none`, kecuali isi `<details>` yang tertutup.
    const bisaTampil = (el) => {
        for (let n = el; n && n.nodeType === 1; n = n.parentElement) {
            if (n.tagName === 'DETAILS') {
                continue;
            }
            if (n.hidden || window.getComputedStyle(n).display === 'none') {
                return false;
            }
        }
        return true;
    };

    const bukaDetails = (el) => {
        for (let n = el.parentElement; n; n = n.parentElement) {
            if (n.tagName === 'DETAILS' && !n.open) {
                n.open = true;
            }
        }
    };

    const cocok = (teks, kata) => kata.every((k) => {
        if (/^\d+$/.test(k)) {
            return new RegExp('(^|\\D)' + k + '(\\D|$)').test(teks);
        }
        return teks.indexOf(k) >= 0;
    });

    const pasang = (kotak) => {
        const wadah = document.querySelectorAll(kotak.getAttribute('data-cari-wadah') || 'main');
        const pemilih = kotak.getAttribute('data-cari-baris') || 'tr';
        const isian = kotak.querySelector('[data-cari-atlet-isian]');
        const tombol = kotak.querySelector('[data-cari-atlet-berikut]');
        const status = kotak.querySelector('[data-cari-atlet-status]');
        const reduksi = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let hasil = [];
        let kini = -1;
        let tunda = 0;
        let dicari = '';

        if (!isian || wadah.length === 0) {
            return;
        }

        const semuaBaris = () => {
            const baris = [];
            wadah.forEach((w) => w.querySelectorAll(pemilih).forEach((b) => baris.push(b)));
            return baris;
        };

        const tulisStatus = () => {
            if (!status) {
                return;
            }
            if (normal(isian.value) === '') {
                status.textContent = '';
            } else if (hasil.length === 0) {
                status.textContent = 'Tidak ada atlet yang cocok.';
            } else {
                status.textContent = hasil.length + ' atlet ditemukan' + (hasil.length > 1 ? ' · ' + (kini + 1) + ' dari ' + hasil.length : '');
            }
        };

        const tunjuk = (indeks) => {
            if (hasil.length === 0) {
                return;
            }
            if (kini >= 0 && hasil[kini]) {
                hasil[kini].removeAttribute('data-cari-kini');
            }
            kini = (indeks + hasil.length) % hasil.length;
            const baris = hasil[kini];
            bukaDetails(baris);
            baris.setAttribute('data-cari-kini', '');
            baris.scrollIntoView({ block: 'center', behavior: reduksi ? 'auto' : 'smooth' });
            tulisStatus();
        };

        const cari = () => {
            dicari = isian.value;
            const kata = normal(isian.value).split(' ').filter((k) => k !== '');
            hasil.forEach((b) => {
                b.removeAttribute('data-cari-cocok');
                b.removeAttribute('data-cari-kini');
            });
            hasil = [];
            kini = -1;

            // Satu huruf terlalu banyak cocok; angka (BIB) boleh pendek.
            if (kata.length > 0 && (kata.join('').length >= 2 || /^\d+$/.test(kata[0]))) {
                hasil = semuaBaris().filter((b) => bisaTampil(b) && cocok(normal(b.getAttribute('data-cari') || b.textContent), kata));
                hasil.forEach((b) => b.setAttribute('data-cari-cocok', ''));
            }

            if (tombol) {
                tombol.disabled = hasil.length < 2;
            }

            if (hasil.length > 0) {
                tunjuk(0);
            } else {
                tulisStatus();
            }
        };

        isian.addEventListener('input', () => {
            window.clearTimeout(tunda);
            tunda = window.setTimeout(cari, TUNDA);
        });

        isian.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter') {
                return;
            }
            e.preventDefault();
            window.clearTimeout(tunda);
            if (isian.value === dicari) {
                tunjuk(kini + 1);
            } else {
                cari();
            }
        });

        isian.addEventListener('search', () => {
            if (isian.value === '') {
                window.clearTimeout(tunda);
                cari();
            }
        });

        if (tombol) {
            tombol.addEventListener('click', () => tunjuk(kini + 1));
        }

        // Ganti Lembar resmi/Tampilan biasa: ulangi cari di tampilan yang baru tampil.
        document.addEventListener('click', (e) => {
            if (e.target.closest && e.target.closest('[data-ganti-tampilan]') && normal(isian.value) !== '') {
                window.setTimeout(cari, 0);
            }
        });

        kotak.hidden = false;
    };

    document.querySelectorAll('[data-cari-atlet]').forEach(pasang);
})();
