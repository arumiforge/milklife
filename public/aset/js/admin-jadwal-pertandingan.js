/*
 * Halaman admin Jadwal pertandingan (F9-07, F13-04).
 *
 * 1. "Isi berurutan" (K220): kotak centang per baris (babak dan komponen
 *    Trilomba), per sesi, per hari (`[data-centang-kelompok]` di dalam
 *    `[data-kelompok]`), dan "Centang semua" baru tampil bila skrip berjalan.
 *    Kotak kelompok setengah tercentang bila hanya sebagian barisnya
 *    dicentang. Jumlah yang dicentang tampil di tombol; tombol nonaktif
 *    dengan alasan selama belum ada yang dicentang. Baris yang dicentang
 *    (urut dari atas) diberi jam mulai pertama, lalu bertambah sebanyak jeda
 *    menit; hari dan lokasi ikut diisi bila dipilih. Baris tanpa kotak lokasi
 *    (komponen) dilewati untuk lokasi. Tidak ada yang tersimpan sampai admin
 *    menekan "Simpan jadwal". Jam dibaca dan ditulis 24 jam bertitik
 *    (`07.00`, K217) lewat `window.IsianJam` dari `isian-jam.js`.
 * 2. Formulir butir (`butir.php`): bagian `[data-bagian-jenis]` yang bukan
 *    untuk jenis terpilih disembunyikan.
 * 3. Tab hari (F15-36): tabel hanya berisi satu hari, jadi pindah tab
 *    memuat halaman lain. Bila ada isian tabel yang berubah dan belum
 *    disimpan, peramban bertanya dulu sebelum halaman ditinggalkan
 *    (`beforeunload`); menekan Simpan jadwal tidak ditanya.
 */
(function () {
    'use strict';

    function jenisButir() {
        var formulir = document.querySelector('[data-formulir-butir]');

        if (!formulir) {
            return;
        }

        var pilihan = Array.prototype.slice.call(formulir.querySelectorAll('[data-pilih-jenis]'));
        var bagian = Array.prototype.slice.call(formulir.querySelectorAll('[data-bagian-jenis]'));

        function terapkan() {
            var jenis = '';
            pilihan.forEach(function (p) {
                if (p.type !== 'radio' || p.checked) {
                    jenis = p.value;
                }
            });
            bagian.forEach(function (b) {
                b.hidden = b.getAttribute('data-bagian-jenis').split(' ').indexOf(jenis) === -1;
            });
        }

        pilihan.forEach(function (p) { p.addEventListener('change', terapkan); });
        terapkan();
    }

    function isiBerurutan() {
        var alat = document.querySelector('[data-isi-berurutan]');
        var baris = Array.prototype.slice.call(document.querySelectorAll('[data-baris-jadwal]')).filter(function (b) {
            return b.querySelector('[data-centang-babak]') !== null;
        });

        if (!alat || baris.length === 0) {
            return;
        }

        var centang = baris.map(function (b) { return b.querySelector('[data-centang-babak]'); });
        var kelompok = Array.prototype.slice.call(document.querySelectorAll('[data-centang-kelompok]'));
        var semua = alat.querySelector('[data-centang-semua]');
        var tombol = alat.querySelector('[data-tombol-isi-berurutan]');
        var jumlah = alat.querySelector('[data-jumlah-centang]');
        var alasan = alat.querySelector('[data-alasan-isi-berurutan]');
        var pesan = alat.querySelector('[data-pesan-isi-berurutan]');

        alat.hidden = false;
        centang.concat(kelompok).forEach(function (c) { c.classList.remove('invisible'); });

        function anggota(kotakKelompok) {
            var wadah = kotakKelompok.closest('[data-kelompok]');
            return wadah ? centang.filter(function (c) { return wadah.contains(c); }) : [];
        }

        function tandai(kotak, daftar) {
            var tercentang = daftar.filter(function (c) { return c.checked; }).length;
            kotak.checked = daftar.length > 0 && tercentang === daftar.length;
            kotak.indeterminate = tercentang > 0 && tercentang < daftar.length;
            kotak.disabled = daftar.length === 0;
        }

        function perbarui() {
            var n = centang.filter(function (c) { return c.checked; }).length;

            kelompok.forEach(function (k) { tandai(k, anggota(k)); });
            tandai(semua, centang);

            jumlah.textContent = String(n);
            tombol.disabled = n === 0;
            tombol.setAttribute('aria-label', 'Isi ' + n + ' baris yang dicentang');
            alasan.textContent = n === 0
                ? 'Belum ada baris yang dicentang. Centang baris di tabel dulu.'
                : n + ' baris dicentang. Jam diisi urut dari atas.';
        }

        centang.forEach(function (c) { c.addEventListener('change', perbarui); });

        kelompok.forEach(function (k) {
            k.addEventListener('change', function () {
                var nilai = k.checked;
                anggota(k).forEach(function (c) { c.checked = nilai; });
                perbarui();
            });
        });

        semua.addEventListener('change', function () {
            var nilai = semua.checked;
            centang.forEach(function (c) { c.checked = nilai; });
            perbarui();
        });

        function dua(n) {
            return (n < 10 ? '0' : '') + n;
        }

        function isi(kotak, nilai) {
            if (!kotak) {
                return;
            }
            if (kotak.tagName === 'SELECT' && !Array.prototype.some.call(kotak.options, function (o) { return o.value === nilai; })) {
                return;
            }
            kotak.value = nilai;
            kotak.dispatchEvent(new Event('input', { bubbles: true }));
            kotak.dispatchEvent(new Event('change', { bubbles: true }));
        }

        tombol.addEventListener('click', function () {
            var jam = window.IsianJam.urai(document.getElementById('urut-jam').value);
            var jeda = parseInt(document.getElementById('urut-jeda').value, 10);
            var tanggal = document.getElementById('urut-tanggal').value.trim();
            var lokasi = document.getElementById('urut-lokasi').value.trim();
            var dipilih = baris.filter(function (b, i) { return centang[i].checked; });

            if (dipilih.length === 0) {
                pesan.textContent = 'Centang dulu baris yang ingin diisi.';
                return;
            }

            if (jam === null) {
                pesan.textContent = 'Isi jam mulai pertama dengan 4 angka, misalnya 07.00.';
                document.getElementById('urut-jam').focus();
                return;
            }

            var menit = parseInt(jam.slice(0, 2), 10) * 60 + parseInt(jam.slice(3), 10);
            jeda = isNaN(jeda) || jeda < 0 ? 0 : jeda;

            dipilih.forEach(function (b, i) {
                var m = (menit + i * jeda) % (24 * 60);
                isi(b.querySelector('[data-kotak="jam"]'), window.IsianJam.tulis(dua(Math.floor(m / 60)) + ':' + dua(m % 60)));
                if (tanggal !== '') {
                    isi(b.querySelector('[data-kotak="tanggal"]'), tanggal);
                }
                if (lokasi !== '') {
                    isi(b.querySelector('[data-kotak="lokasi"]'), lokasi);
                }
            });

            pesan.textContent = dipilih.length + ' baris terisi. Periksa lagi, lalu tekan Simpan jadwal.';
        });

        perbarui();
    }

    function jagaBelumTersimpan() {
        var formulir = document.querySelector('[data-formulir-jadwal]');

        if (!formulir) {
            return;
        }

        var berubah = false;

        function tandai(e) {
            if (e.target && e.target.name && /^(babak|butir)\[/.test(e.target.name)) {
                berubah = true;
            }
        }

        formulir.addEventListener('input', tandai);
        formulir.addEventListener('change', tandai);
        formulir.addEventListener('submit', function () { berubah = false; });

        window.addEventListener('beforeunload', function (e) {
            if (berubah) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    }

    jenisButir();
    isiBerurutan();
    jagaBelumTersimpan();
}());
