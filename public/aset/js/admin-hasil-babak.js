/*
 * Isian hasil satu babak di panel admin (admin/hasil/babak/<id>): bantu urut
 * peringkat (F15-27, K299) dengan `urut-peringkat.js`.
 *
 * - Tombol `[data-isi-peringkat]` mengisi kotak Peringkat dari prestasi di
 *   layar per heat (`data-seri` baris). Formulir `data-gabungan="1"`
 *   (babak berperingkat gabungan, F17-07, K336) tidak punya tombol ini dan
 *   tidak ditanya: peringkatnya dihitung server. DNS, DNF, DQ, dan NM dikosongkan; baris
 *   tanpa prestasi dibiarkan. Baris berprestasi sama diberi tanda
 *   `[data-tanda-sama]`; tanda hilang saat peringkat baris itu diubah.
 * - Multi-lomba memakai total poin tersimpan (`data-nilai`); bila komponen
 *   diubah, admin diminta menyimpan dulu.
 * - Sebelum simpan, peringkat yang berbeda dari urutan prestasi ditanyakan di
 *   `[data-dialog-peringkat]`: Tetap simpan mengirim formulir apa adanya
 *   (`tetap_simpan=1`, server tidak mengulang pemberitahuan), Periksa lagi
 *   kembali ke kotak Peringkat pertama yang ditanyakan.
 * - Tombol `[data-kosongkan]` di kepala kolom Rank, Lint., dan Tiba
 *   mengosongkan kolom itu di semua heat (kotak hanya-baca dilewati);
 *   tersimpan setelah Simpan hasil (F17-07).
 * - Tanpa skrip tombol tetap tersembunyi dan formulir dikirim biasa; server
 *   memberi tahu peringkat berbeda sesudah simpan.
 * - Peserta babak (F17-17): tombol `[data-centang-peserta]` Centang semua
 *   dan Kosongkan centang untuk semua kotak `peserta[]`, dengan hitungan
 *   yang dicentang di `[data-hitung-peserta]`. Berjalan juga saat babak
 *   belum punya peserta.
 * - Pasal DQ (K391 butir 3): kotak `[data-pasal-dq]` hanya tampil bila Ket.
 *   baris itu DQ, muncul dan hilang saat Ket. diganti; baris yang sudah
 *   punya pasal tetap menampilkannya. Isinya tidak dihapus saat
 *   disembunyikan. Tanpa skrip kotak selalu tampil.
 */
(function () {
    'use strict';

    Array.prototype.forEach.call(document.querySelectorAll('[data-pasal-dq]'), function (wadah) {
        var baris = wadah.closest('td');
        var ket = baris ? baris.querySelector('select[data-kotak="keterangan"]') : null;
        var isian = wadah.querySelector('input');
        if (!ket || !isian) {
            return;
        }
        var sudahAda = isian.defaultValue.trim() !== '';

        function atur() {
            wadah.hidden = !(ket.value === 'DQ' || sudahAda);
        }

        ket.addEventListener('change', atur);
        atur();
    });
}());

(function () {
    'use strict';

    var alat = document.querySelector('[data-pilih-peserta]');
    var form = alat ? alat.closest('form') : null;
    if (!form) {
        return;
    }
    var kotak = form.querySelectorAll('input[type="checkbox"][name="peserta[]"]');
    var hitung = alat.querySelector('[data-hitung-peserta]');

    function tulisHitung() {
        var jumlah = 0;
        Array.prototype.forEach.call(kotak, function (k) {
            jumlah += k.checked ? 1 : 0;
        });
        if (hitung) {
            hitung.textContent = jumlah + ' dari ' + kotak.length + ' dicentang';
        }
    }

    alat.hidden = false;
    Array.prototype.forEach.call(alat.querySelectorAll('[data-centang-peserta]'), function (tombol) {
        tombol.addEventListener('click', function () {
            var centang = tombol.getAttribute('data-centang-peserta') === 'semua';
            Array.prototype.forEach.call(kotak, function (k) {
                k.checked = centang;
            });
            tulisHitung();
        });
    });
    form.addEventListener('change', tulisHitung);
    tulisHitung();
}());

(function () {
    'use strict';

    var U = window.UrutPeringkat;
    var form = document.querySelector('form[data-form-hasil-babak]');
    if (!form) {
        return;
    }

    // Kosongkan satu kolom (Rank, Lint., Tiba) di semua heat sekaligus (F17-07);
    // baru tersimpan setelah Simpan hasil.
    Array.prototype.forEach.call(form.querySelectorAll('[data-kosongkan]'), function (tombol) {
        tombol.hidden = false;
        tombol.addEventListener('click', function () {
            var nama = tombol.getAttribute('data-kosongkan');
            var jumlah = 0;
            Array.prototype.forEach.call(form.querySelectorAll('[data-kotak="' + nama + '"]'), function (kotak) {
                if (!kotak.readOnly && kotak.value !== '') {
                    kotak.value = '';
                    jumlah++;
                }
            });
            var keadaan = form.querySelector('[data-status-kosongkan]');
            if (keadaan) {
                keadaan.textContent = jumlah === 0
                    ? 'Kolom ' + tombol.getAttribute('data-judul') + ' sudah kosong.'
                    : 'Kolom ' + tombol.getAttribute('data-judul') + ' dikosongkan di ' + jumlah + ' baris. Tekan Simpan hasil supaya tersimpan, atau muat ulang halaman untuk membatalkan.';
            }
        });
    });

    if (!U) {
        return;
    }

    var JENIS = form.getAttribute('data-jenis-hasil');
    var TANGAN = form.getAttribute('data-waktu-tangan') === '1';
    var GABUNGAN = form.getAttribute('data-gabungan') === '1';
    var dialog = document.querySelector('[data-dialog-peringkat]');
    var bantu = form.querySelector('[data-bantu-peringkat]');
    var status = form.querySelector('[data-status-peringkat]');
    var tetap = form.querySelector('[data-tetap-simpan]');
    var barisTabel = Array.prototype.slice.call(form.querySelectorAll('[data-baris-hasil]'));

    function kotak(tr, nama) {
        return tr.querySelector('[data-kotak="' + nama + '"]');
    }

    function totalBelumBaru(tr) {
        return Array.prototype.some.call(tr.querySelectorAll('[data-kotak="komponen"]'), function (k) {
            return k.value !== k.defaultValue;
        });
    }

    function baca(tr) {
        var prestasi = { prestasi: null, seperseribu: null };
        if (JENIS === 'multi') {
            var total = tr.querySelector('[data-total-poin]');
            prestasi.prestasi = total ? total.getAttribute('data-nilai') : null;
        } else {
            var isian = kotak(tr, 'prestasi');
            prestasi = (isian && U.uraiPrestasi(isian.value, JENIS, TANGAN)) || prestasi;
        }
        var tiba = kotak(tr, 'urutan_tiba');
        var ket = kotak(tr, 'keterangan');
        var baris = {
            id: tr.getAttribute('data-baris-hasil'),
            prestasi: prestasi.prestasi,
            seperseribu: prestasi.seperseribu,
            keterangan: ket ? ket.value : '',
            urutan_tiba: tiba ? tiba.value.trim() : ''
        };
        // Lompat Tinggi (K377): tanda tersimpan untuk hitung mundur.
        if (tr.hasAttribute('data-ketinggian')) {
            try {
                baris.ketinggian = JSON.parse(tr.getAttribute('data-ketinggian') || 'null');
            } catch (e) {
                baris.ketinggian = null;
            }
        }
        return baris;
    }

    // Baris per kelompok urut: satu kelompok bila gabungan, selain itu per heat.
    function kelompok() {
        var hasil = {};
        barisTabel.forEach(function (tr) {
            var kunci = GABUNGAN ? 'semua' : tr.getAttribute('data-seri') || '0';
            (hasil[kunci] = hasil[kunci] || []).push(tr);
        });
        return Object.keys(hasil).map(function (k) {
            return hasil[k];
        });
    }

    function tulis(keadaan, pesan) {
        status.setAttribute('data-keadaan', keadaan);
        status.textContent = pesan;
    }

    function isi() {
        if (JENIS === 'multi' && barisTabel.some(totalBelumBaru)) {
            tulis('peringatan', 'Total poin baru dihitung saat disimpan. Simpan hasil dulu, lalu tekan tombol ini lagi.');
            return;
        }
        var adaUsul = false;
        var adaSama = false;
        kelompok().forEach(function (daftar) {
            var baris = daftar.map(baca);
            var usul = U.usul(baris, JENIS);
            adaUsul = adaUsul || Object.keys(usul.rentang).length > 0;
            adaSama = adaSama || usul.sama.length > 0;
            daftar.forEach(function (tr, i) {
                var b = baris[i];
                var isian = kotak(tr, 'peringkat');
                var tanda = tr.querySelector('[data-tanda-sama]');
                var nilai = usul.peringkat[b.id];
                if (tanda) {
                    tanda.hidden = usul.sama.indexOf(b.id) === -1;
                }
                if (isian && nilai !== null) {
                    isian.value = String(nilai);
                } else if (isian && U.tanpaPeringkat(b.keterangan)) {
                    isian.value = '';
                }
            });
        });
        if (!adaUsul) {
            tulis('peringatan', 'Belum ada prestasi untuk diurutkan. Isi prestasinya dulu.');
            return;
        }
        tulis(adaSama ? 'peringatan' : 'berubah', 'Peringkat terisi dari prestasi' + (GABUNGAN ? ' semua heat' : ' tiap heat')
            + (adaSama ? '. Ada prestasi sama: tentukan peringkat baris yang bertanda kuning.' : '.') + ' Periksa, lalu tekan Simpan hasil.');
    }

    function beda() {
        if (JENIS === 'multi' && barisTabel.some(totalBelumBaru)) {
            return [];
        }
        var daftar = [];
        kelompok().forEach(function (trs) {
            var baris = trs.map(baca);
            var diisi = {};
            trs.forEach(function (tr, i) {
                var isian = kotak(tr, 'peringkat');
                diisi[baris[i].id] = isian ? isian.value.trim() : '';
            });
            function trId(id) {
                return trs[baris.findIndex(function (x) { return x.id === id; })];
            }
            U.beda(baris, JENIS, diisi).forEach(function (b) {
                var tr = trId(b.id);
                var dengan = b.dengan === null ? '' : trId(b.dengan).getAttribute('data-nama-baris');
                daftar.push({ tr: tr, teks: tr.getAttribute('data-nama-baris') + ': ' + U.teksBeda(b, dengan) });
            });
        });
        return daftar;
    }

    if (bantu) {
        bantu.hidden = false;
        bantu.querySelector('[data-isi-peringkat]').addEventListener('click', isi);
    }

    form.addEventListener('input', function (peristiwa) {
        if (peristiwa.target.matches('[data-kotak="peringkat"]')) {
            var tanda = peristiwa.target.closest('[data-baris-hasil]').querySelector('[data-tanda-sama]');
            if (tanda) {
                tanda.hidden = true;
            }
        }
    });

    form.addEventListener('submit', function (peristiwa) {
        // Babak berperingkat gabungan (F17-07, K336): peringkat dihitung server, tidak ditanyakan.
        if (!dialog || GABUNGAN || (tetap && tetap.value === '1')) {
            return;
        }
        var daftar = beda();
        if (daftar.length === 0) {
            return;
        }
        peristiwa.preventDefault();
        U.tanya(dialog, daftar.map(function (b) { return b.teks; }), function (ya) {
            if (ya) {
                if (tetap) {
                    tetap.value = '1';
                }
                form.submit();
                return;
            }
            tulis('peringatan', 'Belum disimpan. Periksa peringkat yang ditanyakan, lalu tekan Simpan hasil lagi.');
            var isian = kotak(daftar[0].tr, 'peringkat');
            if (isian) {
                isian.focus();
                isian.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }
        });
    });
}());
