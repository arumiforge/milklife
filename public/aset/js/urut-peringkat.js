/*
 * Bantu urut peringkat (F15-27, K299): kembaran peramban dari
 * `App\Libraries\Hasil\UrutPeringkat` (aturan sama, diuji dengan contoh yang
 * sama di `tests/_support/contoh-urut-peringkat.json`), ditambah pembaca
 * isian prestasi seperti `Prestasi::urai()` dan dialog peringkat berbeda.
 * Dipakai `admin-wasit.js` (Isian wasit) dan `admin-hasil-babak.js` (isian
 * hasil admin) lewat `window.UrutPeringkat`.
 *
 * - `usul(baris, jenis)`: baris = [{id, prestasi, seperseribu, keterangan,
 *   urutan_tiba, ketinggian, tanding_ulang}], jenis = waktu | jarak | poin |
 *   multi. Hasil {peringkat: {id: n|null}, rentang: {id: [dari, sampai]},
 *   sama: [id], ulang: [id]}; `ulang` = baris Lompat Tinggi yang sama di
 *   peringkat 1–3 dan boleh diberi urutan tanding ulang (K400).
 * - `beda(baris, jenis, diisi)`: [{id, diisi, dari, sampai, dengan}] untuk
 *   peringkat isian di luar rentang kelompok prestasinya (dilonggarkan
 *   sebanyak baris yang belum berprestasi) atau terbalik dengan baris
 *   `dengan`; `teksBeda(b, namaDengan)` menulisnya.
 * - `uraiPrestasi(teks, jenis, tangan)`: {prestasi, seperseribu} atau null.
 * - `formatAngka(teks, jenis, tangan)`: isian angka saja diberi tanda format
 *   panitia (F17-34, K372), seperti `Prestasi::formatAngka()`; contoh bersama
 *   di `tests/_support/data/contoh-format-prestasi.json`.
 * - `terbaikPercobaan(daftar)`: jarak sah terjauh dari teks percobaan.
 * - `tanya(dialog, daftar)`: buka dialog `[data-dialog-peringkat]` berisi
 *   daftar teks, lalu panggil balik dengan true (Tetap simpan) atau false
 *   (Periksa lagi, Esc, atau tutup).
 *
 * Rekap wasit tetap hasil final: skrip ini hanya mengisi kotak Peringkat
 * dan bertanya sebelum menyimpan; tidak ada yang dikirim sendiri.
 */
(function (akar) {
    'use strict';

    var TANPA_PERINGKAT = ['DNS', 'DNF', 'DQ', 'NM'];
    // Kembaran `UrutPeringkat::TANDING_ULANG_SAMPAI` (K400).
    var TANDING_ULANG_SAMPAI = 3;

    function angka(nilai) {
        if (typeof nilai === 'number') {
            return isFinite(nilai) && nilai > 0 && Math.floor(nilai) === nilai ? nilai : null;
        }
        if (typeof nilai === 'string' && /^\d{1,9}$/.test(nilai.trim())) {
            var n = parseInt(nilai.trim(), 10);
            return n > 0 ? n : null;
        }
        return null;
    }

    function tanpaPeringkat(keterangan) {
        return typeof keterangan === 'string' && TANPA_PERINGKAT.indexOf(keterangan.trim().toUpperCase()) !== -1;
    }

    function ukuran(b, jenis) {
        var prestasi = angka(b.prestasi);
        if (prestasi === null) {
            return null;
        }
        if (jenis !== 'waktu') {
            // Lompat Tinggi (K377): hitung mundur dari tanda O/X tiap ketinggian.
            if (b.ketinggian !== undefined) {
                return ukuranTinggi(prestasi, b.ketinggian);
            }
            return prestasi;
        }
        var ribu = angka(b.seperseribu);
        return ribu !== null ? ribu : prestasi * 10;
    }

    // Kembaran `LompatTinggi::ukuran()`: best × 10000 - gagal di best × 100 -
    // total gagal sampai best; tanpa tanda berhasil = prestasi × 10000.
    var SKALA_TINGGI = 10000;

    function terbaikTinggi(tanda) {
        var best = null;
        Object.keys(tanda || {}).forEach(function (cm) {
            var t = tanda[cm];
            if (typeof t === 'string' && t.indexOf('O') !== -1 && (best === null || parseInt(cm, 10) > best)) {
                best = parseInt(cm, 10);
            }
        });
        return best;
    }

    function hitungX(teks) {
        return typeof teks === 'string' ? teks.split('X').length - 1 : 0;
    }

    function ukuranTinggi(prestasi, tanda) {
        var best = tanda && typeof tanda === 'object' ? terbaikTinggi(tanda) : null;
        if (best === null) {
            return prestasi * SKALA_TINGGI;
        }
        var total = 0;
        Object.keys(tanda).forEach(function (cm) {
            if (parseInt(cm, 10) <= best) {
                total += hitungX(tanda[cm]);
            }
        });
        return best * SKALA_TINGGI - hitungX(tanda[best]) * 100 - total;
    }

    function usul(baris, jenis) {
        var waktu = jenis === 'waktu';
        var peringkat = {};
        var dinilai = [];

        baris.forEach(function (b, urutan) {
            peringkat[b.id] = null;
            var u = ukuran(b, jenis);
            if (u !== null && !tanpaPeringkat(b.keterangan)) {
                // Penentu prestasi sama: Kedatangan (waktu) atau tanding ulang (Lompat Tinggi, K400).
                var tinggi = !waktu && b.ketinggian !== undefined;
                dinilai.push({ id: b.id, ukuran: u, tinggi: tinggi, tiba: angka(waktu ? b.urutan_tiba : (tinggi ? b.tanding_ulang : null)), urutan: urutan });
            }
        });

        dinilai.sort(function (x, y) {
            var banding = waktu ? x.ukuran - y.ukuran : y.ukuran - x.ukuran;
            if (banding === 0) {
                banding = (x.tiba === null ? Infinity : x.tiba) - (y.tiba === null ? Infinity : y.tiba);
                if (isNaN(banding)) {
                    banding = 0;
                }
            }
            return banding !== 0 ? banding : x.urutan - y.urutan;
        });

        var rentang = {};
        var hitung = {};
        var ulang = [];

        for (var i = 0; i < dinilai.length; i++) {
            var kini = dinilai[i];
            var awal = i;
            while (awal > 0 && dinilai[awal - 1].ukuran === kini.ukuran) {
                awal--;
            }
            var akhir = i;
            while (akhir + 1 < dinilai.length && dinilai[akhir + 1].ukuran === kini.ukuran) {
                akhir++;
            }
            var sebelum = i > awal ? dinilai[i - 1] : null;
            // Lompat Tinggi sama di peringkat 1–3 (K400): boleh tanding ulang.
            var bolehUlang = kini.tinggi && akhir > awal && awal < TANDING_ULANG_SAMPAI;
            if (bolehUlang) {
                ulang.push(kini.id);
            }
            // Waktu sama diurutkan menurut Kedatangan, Lompat Tinggi menurut tanding ulang,
            // hanya bila semua baris kelompok itu punya penentunya.
            var pakaiTiba = waktu || bolehUlang;
            for (var j = awal; pakaiTiba && j <= akhir; j++) {
                pakaiTiba = dinilai[j].tiba !== null;
            }
            var nilai = sebelum === null || (pakaiTiba && sebelum.tiba !== kini.tiba) ? i + 1 : peringkat[sebelum.id];

            peringkat[kini.id] = nilai;
            rentang[kini.id] = [awal + 1, akhir + 1];
            hitung[nilai] = (hitung[nilai] || 0) + 1;
        }

        var sama = [];
        dinilai.forEach(function (d) {
            if (hitung[peringkat[d.id]] > 1) {
                sama.push(d.id);
            }
        });

        return { peringkat: peringkat, rentang: rentang, sama: sama, ulang: ulang };
    }

    // Rentang dilonggarkan sebanyak baris yang belum berprestasi; peringkat terbalik juga berbeda (`dengan`).
    function beda(baris, jenis, diisi) {
        var hasil = usul(baris, jenis);
        var belum = 0;
        var isi = [];

        baris.forEach(function (b) {
            if (!hasil.rentang[b.id]) {
                belum += ukuran(b, jenis) === null && !tanpaPeringkat(b.keterangan) ? 1 : 0;
                return;
            }
            var n = angka(diisi[b.id]);
            if (n !== null) {
                isi.push({ id: b.id, nilai: n });
            }
        });

        var temu = {};
        var daftar = [];
        function catat(id, nilai, dengan) {
            if (temu[id]) {
                return;
            }
            var r = hasil.rentang[id];
            temu[id] = true;
            daftar.push({ id: id, diisi: nilai, dari: r[0], sampai: r[1] + belum, dengan: dengan });
        }

        isi.forEach(function (x) {
            var r = hasil.rentang[x.id];
            if (x.nilai < r[0] || x.nilai > r[1] + belum) {
                catat(x.id, x.nilai, null);
            }
        });
        // Baris yang sudah di luar rentangnya tidak ikut, supaya pasangannya tidak ikut disebut.
        var diLuar = Object.assign({}, temu);
        isi.forEach(function (x) {
            isi.forEach(function (y) {
                if (!diLuar[x.id] && !diLuar[y.id] && hasil.rentang[x.id][1] < hasil.rentang[y.id][0] && x.nilai >= y.nilai) {
                    catat(x.id, x.nilai, y.id);
                    catat(y.id, y.nilai, x.id);
                }
            });
        });

        daftar.sort(function (a, b) {
            return a.dari - b.dari || a.diisi - b.diisi;
        });

        return daftar;
    }

    function teksBeda(b, namaDengan) {
        return 'diisi ' + b.diisi + ', menurut prestasi ' + teksRentang(b.dari, b.sampai) + (namaDengan ? ', terbalik dengan ' + namaDengan : '');
    }

    function teksRentang(dari, sampai) {
        return dari === sampai ? String(dari) : dari + '–' + sampai;
    }

    // ---------- Isian prestasi, seperti Prestasi::urai() dan uraiWaktuRinci() ----------

    function rapikanWaktu(teks) {
        return String(teks)
            .replace(/\s+/g, '')
            .replace(/[’‘′´`]/g, "'")
            .replace(/[”“″„]/g, '"')
            .replace(/''/g, '"');
    }

    function pecahWaktu(teks) {
        var m = /^(\d{1,2})[:'](([0-5])\d)(?:(?:"[,.]?|[,.])(\d{1,3})|")?$/.exec(teks)
            || /^(\d{1,2})\.(([0-5])\d)(?:"[,.]?|,)(\d{1,3})$/.exec(teks);
        if (m) {
            return [parseInt(m[1], 10) * 60 + parseInt(m[2], 10), m[4] || ''];
        }
        m = /^(\d{1,4})(?:[,.](\d{1,3}))?$/.exec(teks);
        return m ? [parseInt(m[1], 10), m[2] || ''] : null;
    }

    function uraiPrestasi(teks, jenis, tangan) {
        if (typeof teks !== 'string') {
            return null;
        }
        if (jenis === 'waktu') {
            var bagian = pecahWaktu(rapikanWaktu(teks));
            if (!bagian) {
                return null;
            }
            var ribu = null;
            var nilai;
            if (bagian[1].length === 3) {
                ribu = bagian[0] * 1000 + parseInt(bagian[1], 10);
                nilai = Math.floor((ribu + 9) / 10);
            } else {
                nilai = bagian[0] * 100 + (bagian[1] === '' ? 0 : parseInt((bagian[1] + '00').slice(0, 2), 10));
            }
            if (nilai < 1 || nilai >= 600000) {
                return null;
            }
            if (tangan) {
                // Waktu tangan dibulatkan ke atas ke 0,1 detik (Prestasi::bulatTangan()).
                return { prestasi: Math.floor((nilai + 9) / 10) * 10, seperseribu: null };
            }
            return { prestasi: nilai, seperseribu: ribu };
        }
        var rapi = teks.replace(/ /g, '').trim();
        var n = null;
        if (jenis === 'jarak') {
            var m = /^(\d{1,3})(?:[,.](\d{1,2}))?$/.exec(rapi);
            n = m ? parseInt(m[1], 10) * 100 + (m[2] ? parseInt((m[2] + '0').slice(0, 2), 10) : 0) : null;
            return n !== null && n >= 1 && n < 10000 ? { prestasi: n, seperseribu: null } : null;
        }
        n = /^\d{1,6}$/.test(rapi) ? parseInt(rapi, 10) : null;
        return n !== null && n >= 1 && n < 100000 ? { prestasi: n, seperseribu: null } : null;
    }

    // Format otomatis isian angka saja (F17-34, K360, K372), sama dengan Prestasi::formatAngka().
    function gabungWaktu(detik, pecahan) {
        if (detik < 60) {
            return detik + ',' + pecahan;
        }
        return String(Math.floor(detik / 60)).padStart(2, '0') + "'" + String(detik % 60).padStart(2, '0') + '"' + pecahan;
    }

    function formatAngka(teks, jenis, tangan) {
        if (typeof teks !== 'string') {
            return teks;
        }
        var angka = teks.replace(/\s+/g, '');
        if (!/^\d{3,7}$/.test(angka)) {
            return teks;
        }
        var n = angka.length;
        if (jenis === 'jarak') {
            return n <= 4 ? parseInt(angka.slice(0, -2), 10) + ',' + angka.slice(-2) : teks;
        }
        if (jenis !== 'waktu') {
            return teks;
        }
        // [panjang pecahan detik, ada menit] menurut banyak angka.
        var aturan = tangan
            ? { 3: [1, false], 4: [1, true], 5: [1, true], 6: [2, true] }[n]
            : { 3: [2, false], 4: [2, false], 5: [2, true], 6: [2, true], 7: [3, true] }[n];
        if (!aturan) {
            return teks;
        }
        var utuh = angka.slice(0, -aturan[0]);
        var detik = parseInt(utuh, 10);
        if (aturan[1]) {
            var sisa = parseInt(utuh.slice(-2), 10);
            if (sisa >= 60) {
                return teks;
            }
            detik = parseInt(utuh.slice(0, -2) || '0', 10) * 60 + sisa;
        }
        return gabungWaktu(detik, angka.slice(-aturan[0]));
    }

    // Jarak sah terjauh dari teks percobaan (X dan - dilewati); null bila tidak ada.
    function terbaikPercobaan(daftar) {
        var terbaik = null;
        daftar.forEach(function (teks) {
            var hasil = uraiPrestasi(teks, 'jarak', false);
            if (hasil && (terbaik === null || hasil.prestasi > terbaik)) {
                terbaik = hasil.prestasi;
            }
        });
        return terbaik;
    }

    // ---------- Dialog peringkat berbeda ----------

    function tanya(dialog, daftar, balas) {
        var wadah = dialog.querySelector('[data-daftar-beda]');
        wadah.textContent = '';
        daftar.forEach(function (teks) {
            var butir = document.createElement('li');
            butir.textContent = teks;
            wadah.appendChild(butir);
        });

        var selesai = false;
        function jawab(ya) {
            if (selesai) {
                return;
            }
            selesai = true;
            dialog.removeEventListener('click', klik);
            dialog.removeEventListener('close', tutup);
            if (dialog.open) {
                dialog.close();
            }
            balas(ya);
        }
        function klik(peristiwa) {
            var tombol = peristiwa.target.closest('[data-jawab-peringkat]');
            if (tombol) {
                jawab(tombol.getAttribute('data-jawab-peringkat') === 'simpan');
            }
        }
        function tutup() {
            jawab(false);
        }

        dialog.addEventListener('click', klik);
        dialog.addEventListener('close', tutup);
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
            var periksa = dialog.querySelector('[data-jawab-peringkat="periksa"]');
            if (periksa) {
                periksa.focus();
            }
        } else {
            // Peramban lama tanpa <dialog>: tanya biasa.
            jawab(window.confirm(dialog.getAttribute('data-judul-beda') + '\n' + daftar.join('\n')));
        }
    }

    akar.UrutPeringkat = {
        usul: usul,
        beda: beda,
        teksRentang: teksRentang,
        teksBeda: teksBeda,
        tanpaPeringkat: tanpaPeringkat,
        uraiPrestasi: uraiPrestasi,
        formatAngka: formatAngka,
        terbaikPercobaan: terbaikPercobaan,
        terbaikTinggi: terbaikTinggi,
        tanya: tanya
    };
}(typeof window !== 'undefined' ? window : globalThis));
