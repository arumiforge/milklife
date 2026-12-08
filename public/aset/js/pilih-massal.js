/*
 * Pilih banyak baris tabel untuk satu tindakan sekaligus (F16-11, K326),
 * misalnya mengganti cara start puluhan nomor lomba.
 *
 * Formulir tindakan (bilah tindakan) berada di luar tabel karena baris tabel
 * boleh berisi formulirnya sendiri (tombol hapus). Kotak centang per baris
 * ikut formulir itu lewat atribut `form`:
 *
 *     <table id="tabel-nomor-lomba" data-tabel-klien>
 *       <thead><tr><th data-tanpa-urut><input type="checkbox" data-pilih-semua hidden aria-label="Pilih semua yang tampil"></th>…</tr></thead>
 *       <tbody><tr><td><input type="checkbox" name="nomor[]" value="12" form="ubah-massal"></td>…</tr></tbody>
 *     </table>
 *     <form id="ubah-massal" method="post" data-pilih-massal="#tabel-nomor-lomba"
 *         data-pilih-pesan="Cara start {jumlah} nomor akan diganti ke {pilihan}."
 *         data-konfirmasi="…">
 *       <p data-pilih-jumlah="{jumlah} nomor dipilih">…</p>
 *       <select name="cara_start" data-pilih-isian>…</select>
 *       <input type="checkbox" name="hapus_pembagian" value="1" data-pilih-kalimat="Kalimat tambahan bila dicentang.">
 *       <button type="submit"><span data-pilih-tombol="Terapkan ke {jumlah} nomor">Terapkan</span></button>
 *       <button type="button" data-pilih-batal hidden>Batal pilih</button>
 *     </form>
 *
 * - "Pilih semua yang tampil" (`data-pilih-semua`) mencentang semua baris yang
 *   lolos cari dan saringan tabel (`tabel-admin.js`), di semua halaman tabel,
 *   bukan hanya halaman yang terlihat.
 * - Bilah tindakan (formulirnya) disembunyikan selama belum ada yang dicentang.
 * - Jumlah terpilih ditulis ke `data-pilih-jumlah` dan `data-pilih-tombol`;
 *   kalimat `data-konfirmasi` (`konfirmasi.js`) disusun dari `data-pilih-pesan`
 *   ({jumlah}, {pilihan} = teks pilihan `data-pilih-isian`) ditambah
 *   `data-pilih-kalimat` setiap kotak yang dicentang di formulir.
 * - Baris di halaman tabel lain tidak ada di dokumen, jadi centangnya ikut
 *   dikirim lewat peristiwa `formdata`.
 *
 * Tanpa JavaScript bilah tindakan selalu tampil dan centang di halaman yang
 * tampil tetap terkirim; server memeriksa semua aturan.
 */
(function () {
    'use strict';

    function isi(templat, nilai) {
        return templat.replace(/\{(\w+)\}/g, function (utuh, kunci) {
            return Object.prototype.hasOwnProperty.call(nilai, kunci) ? nilai[kunci] : utuh;
        });
    }

    function siapkan(formulir) {
        var tabel = document.querySelector(formulir.getAttribute('data-pilih-massal'));
        if (!tabel || !formulir.id) {
            return;
        }

        var induk = tabel.querySelector('[data-pilih-semua]');
        var jumlahEl = formulir.querySelector('[data-pilih-jumlah]');
        var tombolEl = formulir.querySelector('[data-pilih-tombol]');
        var batal = formulir.querySelector('[data-pilih-batal]');
        var isian = formulir.querySelector('[data-pilih-isian]');
        var pemilihKotak = 'input[type="checkbox"][form="' + formulir.id + '"]';

        function dataTabel() {
            return window.TabelAdmin && window.TabelAdmin.tabel && tabel.id ? window.TabelAdmin.tabel('#' + tabel.id) : null;
        }

        function kotakDari(baris) {
            var kotak = [];
            baris.forEach(function (tr) {
                Array.prototype.push.apply(kotak, tr.querySelectorAll(pemilihKotak));
            });
            return kotak;
        }

        /** Semua baris, termasuk yang di halaman tabel lain. */
        function semuaBaris() {
            var baris = window.TabelAdmin && window.TabelAdmin.semuaBaris ? window.TabelAdmin.semuaBaris(tabel) : null;
            return baris || Array.prototype.slice.call(tabel.tBodies.length ? tabel.tBodies[0].rows : []);
        }

        /** Baris yang lolos cari dan saringan tabel, di semua halaman. */
        function barisTampil() {
            var dt = dataTabel();
            return dt ? dt.rows({ search: 'applied' }).nodes().toArray() : semuaBaris();
        }

        function terpilih() {
            return kotakDari(semuaBaris()).filter(function (k) { return k.checked; });
        }

        function perbarui() {
            var jumlah = terpilih().length;
            var nilai = { jumlah: String(jumlah) };

            formulir.hidden = jumlah === 0;
            if (batal) {
                batal.hidden = jumlah === 0;
            }
            if (jumlahEl && jumlahEl.getAttribute('data-pilih-jumlah')) {
                jumlahEl.textContent = isi(jumlahEl.getAttribute('data-pilih-jumlah'), nilai);
            }
            if (tombolEl) {
                tombolEl.textContent = isi(tombolEl.getAttribute('data-pilih-tombol'), nilai);
            }

            if (induk) {
                var tampil = kotakDari(barisTampil());
                var dicentang = tampil.filter(function (k) { return k.checked; }).length;
                induk.checked = tampil.length > 0 && dicentang === tampil.length;
                induk.indeterminate = dicentang > 0 && dicentang < tampil.length;
            }

            var pesan = formulir.getAttribute('data-pilih-pesan');
            if (pesan) {
                var pilihan = isian && isian.selectedIndex > 0 ? isian.options[isian.selectedIndex].text.trim() : '…';
                var kalimat = [isi(pesan, { jumlah: String(jumlah), pilihan: pilihan })];
                formulir.querySelectorAll('[data-pilih-kalimat]').forEach(function (k) {
                    if (k.checked) {
                        kalimat.push(k.getAttribute('data-pilih-kalimat'));
                    }
                });
                formulir.setAttribute('data-konfirmasi', kalimat.join(' '));
            }
        }

        if (induk) {
            induk.hidden = false;
            induk.addEventListener('change', function () {
                var centang = induk.checked;
                kotakDari(barisTampil()).forEach(function (k) { k.checked = centang; });
                perbarui();
            });
        }

        tabel.addEventListener('change', function (e) {
            if (e.target !== induk && e.target.matches && e.target.matches(pemilihKotak)) {
                perbarui();
            }
        });

        formulir.addEventListener('change', perbarui);

        if (batal) {
            batal.addEventListener('click', function () {
                kotakDari(semuaBaris()).forEach(function (k) { k.checked = false; });
                perbarui();
            });
        }

        // Centang di halaman tabel lain (tidak ada di dokumen) ikut terkirim.
        formulir.addEventListener('formdata', function (e) {
            terpilih().forEach(function (k) {
                if (!k.isConnected) {
                    e.formData.append(k.name, k.value);
                }
            });
        });

        var dt = dataTabel();
        if (dt && dt.on) {
            dt.on('draw.dt', perbarui);
        }

        // Kembali lewat riwayat peramban: centang dipulihkan peramban.
        window.addEventListener('pageshow', perbarui);

        perbarui();
    }

    function mulai() {
        document.querySelectorAll('form[data-pilih-massal]').forEach(siapkan);
    }

    // Dijalankan setelah `tabel-admin.js` membuat tabel (pendengarnya terdaftar lebih dulu).
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulai);
    } else {
        mulai();
    }
}());
