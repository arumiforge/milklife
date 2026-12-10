/*
 * Dipindah dari skrip sebaris admin/pengaturan/nomor_lomba/formulir.php supaya lolos CSP (F7-32, K127).
 */
// Tampilkan isian tim hanya untuk nomor beregu, dan isian mix hanya untuk
// nomor beregu mix. Pilihan mix dimatikan untuk nomor individu.
(function () {
    var formulir = document.getElementById('formulir-nomor-lomba');
    if (!formulir) {
        return;
    }
    var bagianTim = document.getElementById('bagian-tim');
    var bagianMix = document.getElementById('bagian-mix');
    var pilihanMix = document.getElementById('kategori-mix');
    var terkunci = formulir.getAttribute('data-terkunci') === '1';

    function nilai(nama) {
        var dipilih = formulir.querySelector('input[name="' + nama + '"]:checked')
            || formulir.querySelector('input[type="hidden"][name="' + nama + '"]');
        return dipilih ? dipilih.value : '';
    }

    function perbarui() {
        var beregu = nilai('jenis') === 'beregu';
        if (!terkunci) {
            pilihanMix.disabled = !beregu;
            if (!beregu && pilihanMix.checked) {
                pilihanMix.checked = false;
                document.getElementById('kategori-putra').checked = true;
            }
        }
        bagianTim.hidden = !beregu;
        bagianMix.hidden = !(beregu && nilai('kategori') === 'mix');
    }

    formulir.addEventListener('change', function (peristiwa) {
        if (peristiwa.target.name === 'jenis' || peristiwa.target.name === 'kategori') {
            perbarui();
        }
    });
    perbarui();
})();

// Poin multi-lomba (F9-10): bagian tabel skor hanya untuk jenis hasil multi,
// dan hanya komponen tabel yang dipilih yang tampil.
(function () {
    var formulir = document.getElementById('formulir-nomor-lomba');
    var bagian = document.getElementById('bagian-multi');
    if (!formulir || !bagian) {
        return;
    }
    var pilihTabel = document.getElementById('tabel_skor_id');

    function perbarui() {
        var jenis = formulir.querySelector('input[name="jenis_hasil"]:checked');
        bagian.hidden = !(jenis && jenis.value === 'multi');
        var tabel = pilihTabel ? pilihTabel.value : '';
        bagian.querySelectorAll('.komponen-skor').forEach(function (kotak) {
            kotak.hidden = kotak.getAttribute('data-tabel') !== tabel;
        });
    }

    formulir.addEventListener('change', function (peristiwa) {
        if (peristiwa.target.name === 'jenis_hasil' || peristiwa.target.name === 'tabel_skor_id') {
            perbarui();
        }
    });
    perbarui();
})();

// Aturan nomor lompat/lempar (F9-09): bagian percobaan hanya untuk jenis hasil
// jarak, dan untuk multi-lomba dengan tepat satu komponen jarak (komponen
// Trilomba Lompat Jauh atau Tolak Peluru, F17-11). Tanpa centang = semua
// komponen tabel dipakai.
(function () {
    var formulir = document.getElementById('formulir-nomor-lomba');
    var bagian = document.getElementById('bagian-percobaan');
    if (!formulir || !bagian) {
        return;
    }
    var pilihTabel = document.getElementById('tabel_skor_id');

    function satuKomponenJarak() {
        var tabel = pilihTabel ? pilihTabel.value : '';
        var kotak = formulir.querySelector('.komponen-skor[data-tabel="' + tabel + '"]');
        if (!kotak) {
            return false;
        }
        var dicentang = kotak.querySelectorAll('input[type="checkbox"]:checked');
        var komponen = dicentang.length > 0 ? dicentang : kotak.querySelectorAll('input[type="checkbox"]');
        return komponen.length === 1 && komponen[0].getAttribute('data-jenis') === 'jarak';
    }

    var kotakJumlah = document.getElementById('jumlah_percobaan');
    var kotakNama = document.getElementById('nama');
    var bagianTinggi = document.getElementById('bagian-lompat-tinggi');

    // Lompat Tinggi (K377): diisi per ketinggian, bukan per percobaan.
    function lompatTinggi(nilai) {
        return nilai === 'jarak' && !!kotakNama && kotakNama.value.toLowerCase().indexOf('lompat tinggi') !== -1;
    }

    function perbarui() {
        var jenis = formulir.querySelector('input[name="jenis_hasil"]:checked');
        var nilai = jenis ? jenis.value : '';
        var tinggi = lompatTinggi(nilai);
        bagian.hidden = !((nilai === 'jarak' && !tinggi) || (nilai === 'multi' && satuKomponenJarak()));
        if (bagianTinggi) {
            bagianTinggi.hidden = !tinggi;
        }
        // Bawaan bila kosong (K376): komponen Trilomba 3, nomor jarak 4.
        if (kotakJumlah) {
            var bawaan = kotakJumlah.getAttribute(nilai === 'multi' ? 'data-bawaan-trilomba' : 'data-bawaan-jarak');
            if (bawaan) {
                kotakJumlah.placeholder = bawaan;
            }
        }
    }

    formulir.addEventListener('change', function (peristiwa) {
        var nama = peristiwa.target.name || '';
        if (nama === 'jenis_hasil' || nama === 'tabel_skor_id' || nama.indexOf('komponen_skor') === 0) {
            perbarui();
        }
    });
    if (kotakNama) {
        kotakNama.addEventListener('input', perbarui);
    }
    perbarui();
})();

// Cara pencatatan waktu (F11-04): bagian ini hanya untuk jenis hasil waktu.
(function () {
    var formulir = document.getElementById('formulir-nomor-lomba');
    var bagian = document.getElementById('bagian-cara-waktu');
    if (!formulir || !bagian) {
        return;
    }

    function perbarui() {
        var jenis = formulir.querySelector('input[name="jenis_hasil"]:checked');
        bagian.hidden = !(jenis && jenis.value === 'waktu');
    }

    formulir.addEventListener('change', function (peristiwa) {
        if (peristiwa.target.name === 'jenis_hasil') {
            perbarui();
        }
    });
    perbarui();
})();
