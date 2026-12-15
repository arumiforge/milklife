/**
 * Formulir ubah pendaftaran di panel admin (`admin/pendaftaran/<id>/ubah`, F6-04).
 *
 * Halaman PHP (`app/Views/admin/pendaftaran/ubah.php`) menulis seluruh
 * formulir, templat kartu (`#templat-pj`, `#templat-atlet`), dan data JSON
 * `#data-ubah` (jenjang, kelompok umur aktif, aturan). Skrip ini:
 *
 * - menambah dan menghapus kartu penanggung jawab dan atlet. Kartu baru
 *   langsung dibuang; kartu tersimpan diciutkan menjadi baris "Atlet <nama>
 *   akan dihapus saat disimpan." dengan tombol Batalkan, isiannya dimatikan
 *   (`fieldset.isi-kartu` disabled, jadi tidak terkirim), dan id-nya dikirim
 *   di `hapus_atlet[]` atau `hapus_pj[]` (F15-05, K270). Server menolak
 *   kiriman yang tidak membawa baris tersimpan dan tidak menghapusnya,
 * - memperkecil foto baru di peramban (sisi terpanjang 800 piksel, JPEG) ke
 *   isian tersembunyi `penanggung_jawab[<k>][foto]`, seperti wizard,
 * - menampilkan kelompok umur atlet dan hanya pilihan nomor lomba yang cocok
 *   (yang sudah dicentang tetap tampil supaya bisa dihapus centangnya),
 * - menampilkan dan menyalakan pilihan regu dan inti/cadangan hanya untuk
 *   nomor beregu yang dicentang; yang lain dimatikan supaya tidak terkirim
 *   (kiriman ramping, F15-05),
 * - sebelum menyimpan, mengirim isian dengan `pratinjau: true` ke alamat yang
 *   sama. Server memeriksa semua aturan tanpa menulis apa pun dan menjawab
 *   galat, atau kalimat konfirmasi (K32: status kembali ke Menunggu; K59:
 *   atlet baru langsung mendapat nomor dada). Setelah admin setuju di jendela
 *   konfirmasi, isian dikirim lagi dengan `pratinjau: false` dan
 *   `setuju_menunggu` bila perlu.
 *
 * Kiriman JSON (F15-07, K270 butir 3): pratinjau dan simpan dikirim lewat
 * `fetch` dengan badan JSON `{sekolah, penanggung_jawab, atlet, bebankan_tim,
 * hapus_atlet, hapus_pj, versi, setuju_menunggu, pratinjau}` (ditambah
 * `kunci_kirim` di formulir susulan), disusun dari nama isian formulir seperti
 * PHP membaca `atlet[<k>][nomor][]`. Kartu ofisial dan atlet menjadi daftar
 * urut seperti di halaman, jadi jalur galat `atlet.2` tetap kartu ketiga.
 * Isian yang dimatikan (kartu yang akan dihapus, regu nomor tak dicentang)
 * tidak ikut, sama seperti formulir. Token CSRF dikirim di kepala
 * `data-csrf-kepala` (`X-CSRF-TOKEN`), tidak di badan. Badan JSON tidak
 * dibatasi `max_input_vars`; kiriman yang lebih besar dari `batas_kiriman`
 * (`post_max_size`) tidak dikirim. Simpan yang berhasil menjawab `{alamat}`
 * (pesan kilat diatur server) lalu halaman pindah ke sana; yang gagal
 * menjawab `{galat}` dan galatnya ditampilkan tanpa memuat ulang, jadi isian
 * admin tidak hilang.
 *
 * Halaman Buat pendaftaran susulan (`admin/pendaftaran-susulan/buat`, F14-18)
 * memakai skrip yang sama; label tombol setuju diambil dari `tombol` di
 * jawaban pratinjau bila ada.
 *
 * Jawaban pratinjau dan simpan yang bukan jawaban pemeriksaan dibedakan
 * supaya admin mendapat pesan yang tepat, bukan selalu "terlalu lama
 * terbuka": tidak tersambung, sesi masuk habis (dialihkan ke `admin/masuk`),
 * token CSRF kedaluwarsa (`App\Filters\CsrfFilter` menjawab JSON
 * `kedaluwarsa` dengan token baru; kiriman langsung diulang sekali),
 * penolakan JSON berisi `pesan` (misalnya kiriman terlalu besar,
 * `App\Filters\BatasUnggahFilter`, atau isian tidak terbaca), kiriman
 * terlalu besar (413), tidak boleh (403 teks dari `AdminFilter`), dan galat
 * server (misalnya 500 berisi kosong di produksi). Rincian jawaban ditulis
 * ke konsol peramban.
 *
 * Semua aturan diperiksa ulang di server saat menyimpan. Teks dari isian dan
 * server ditulis lewat `textContent`.
 *
 * Tampilan Tailwind (F9-15): kotak yang salah ditandai `aria-invalid="true"`
 * (gayanya dari varian `aria-invalid:` di halaman), kotak galat disembunyikan
 * dengan atribut `hidden`, dan jendela konfirmasi memakai modal Flowbite
 * (`window.Modal`); tanpa Flowbite, `window.confirm`.
 */
(function () {
    'use strict';

    var formulir = document.getElementById('formulir-ubah');
    var sumber = document.getElementById('data-ubah');

    if (!formulir || !sumber) {
        return;
    }

    var DATA = JSON.parse(sumber.textContent);
    var SISI_FOTO = 800;
    var BATAS_FOTO = 450 * 1024;
    var kunciBaru = 0;
    var sedangMengirim = false;

    var daftarPj = document.getElementById('daftar-pj');
    var daftarAtlet = document.getElementById('daftar-atlet');
    var kotakGalat = document.getElementById('galat-pratinjau');
    var jenjangSekolah = document.getElementById('sekolah-jenjang');

    function $$(pemilih, induk) {
        return Array.prototype.slice.call((induk || document).querySelectorAll(pemilih));
    }

    // ------------------------------------------------------------------
    // Kartu: tambah, hapus, nomor urut
    // ------------------------------------------------------------------

    // Kartu yang ikut terkirim, urut seperti di kiriman (jalur galat server
    // `atlet.2` = kartu ketiga di sini). Kartu yang akan dihapus dilewati.
    function kartuAktif(pemilih, daftar) {
        return $$(pemilih, daftar).filter(function (kartu) { return !kartu.hasAttribute('data-dihapus'); });
    }

    function nomoriKartu() {
        [kartuAktif('.kartu-pj', daftarPj), kartuAktif('.kartu-atlet', daftarAtlet)].forEach(function (daftar) {
            daftar.forEach(function (kartu, i) {
                var urut = kartu.querySelector('.urut-kartu');
                if (urut) {
                    urut.textContent = String(i + 1);
                }
            });
        });
    }

    // Kartu tersimpan: ciutkan menjadi baris "akan dihapus" (atau kembalikan).
    function tandaiHapus(kartu, hapus) {
        var isi = kartu.querySelector('.isi-kartu');
        var baris = kartu.querySelector('.baris-hapus');
        var teks = baris.querySelector('.teks-hapus');
        var kotakNama = isi.querySelector('[data-isian="nama"]');
        var nama = kotakNama ? kotakNama.value.trim() : '';
        if (kotakNama && kotakNama.classList.contains('uppercase')) {
            nama = nama.toUpperCase();
        }

        if (hapus) {
            teks.textContent = teks.getAttribute('data-sebutan') + ' ' + (nama || 'ini') + ' akan dihapus saat disimpan.';
            kartu.setAttribute('data-dihapus', '1');
        } else {
            kartu.removeAttribute('data-dihapus');
        }
        isi.disabled = hapus;
        isi.hidden = hapus;
        baris.hidden = !hapus;
        baris.querySelector('input[type="hidden"]').disabled = !hapus;
        nomoriKartu();

        var fokus = hapus ? baris.querySelector('.batal-hapus') : isi.querySelector('.hapus-kartu');
        if (fokus) {
            fokus.focus();
        }
    }

    function tambahKartu(idTemplat, daftar) {
        var templat = document.getElementById(idTemplat);
        var kunci = 'b' + (++kunciBaru);
        var wadah = document.createElement('div');

        wadah.innerHTML = templat.innerHTML.split('__k__').join(kunci);
        var kartu = wadah.firstElementChild;
        daftar.appendChild(kartu);
        if (window.PilihTanggal) {
            window.PilihTanggal.pasang(kartu);
        }
        siapkanKartu(kartu);
        nomoriKartu();

        var pertama = kartu.querySelector('input[type="text"]');
        if (pertama) {
            pertama.focus();
        }
    }

    function siapkanKartu(kartu) {
        var hapus = kartu.querySelector('.hapus-kartu');
        if (hapus) {
            hapus.addEventListener('click', function () {
                if (kartu.querySelector('.baris-hapus')) {
                    tandaiHapus(kartu, true);
                    return;
                }
                kartu.remove();
                nomoriKartu();
            });
        }

        var batal = kartu.querySelector('.batal-hapus');
        if (batal) {
            batal.addEventListener('click', function () { tandaiHapus(kartu, false); });
        }

        var foto = kartu.querySelector('.pilih-foto');
        if (foto) {
            foto.addEventListener('change', function () { gantiFoto(kartu, foto); });
        }

        if (kartu.classList.contains('kartu-atlet')) {
            $$('[data-isian="tanggal_lahir"], [data-isian="jenis_kelamin"], [data-isian="kelompok_umur_id"]', kartu).forEach(function (el) {
                el.addEventListener('change', function () { saringNomor(kartu); });
            });
            $$('input[data-isian="nomor"]', kartu).forEach(function (el) {
                el.addEventListener('change', function () { saringNomor(kartu); tampilkanRegu(kartu, el); });
                tampilkanRegu(kartu, el);
            });
            saringNomor(kartu);
        }
    }

    document.getElementById('tambah-pj').addEventListener('click', function () {
        tambahKartu('templat-pj', daftarPj);
    });

    document.getElementById('tambah-atlet').addEventListener('click', function () {
        tambahKartu('templat-atlet', daftarAtlet);
    });

    // ------------------------------------------------------------------
    // Foto penanggung jawab
    // ------------------------------------------------------------------

    function kecilkanFoto(berkas) {
        return new Promise(function (selesai, gagal) {
            if (!berkas.type || berkas.type.indexOf('image/') !== 0) {
                gagal(new Error('bukan gambar'));
                return;
            }
            var alamat = URL.createObjectURL(berkas);
            var gambar = new Image();
            gambar.onload = function () {
                URL.revokeObjectURL(alamat);
                var skala = Math.min(1, SISI_FOTO / Math.max(gambar.naturalWidth, gambar.naturalHeight));
                var kanvas = document.createElement('canvas');
                kanvas.width = Math.max(1, Math.round(gambar.naturalWidth * skala));
                kanvas.height = Math.max(1, Math.round(gambar.naturalHeight * skala));
                var konteks = kanvas.getContext('2d');
                konteks.fillStyle = '#fff';
                konteks.fillRect(0, 0, kanvas.width, kanvas.height);
                konteks.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);

                var kualitas = 0.82;
                var hasil = kanvas.toDataURL('image/jpeg', kualitas);
                while (hasil.length * 0.75 > BATAS_FOTO && kualitas > 0.4) {
                    kualitas -= 0.12;
                    hasil = kanvas.toDataURL('image/jpeg', kualitas);
                }
                if (hasil.indexOf('data:image/jpeg;base64,') !== 0 || hasil.length * 0.75 > BATAS_FOTO) {
                    gagal(new Error('terlalu besar'));
                    return;
                }
                selesai(hasil);
            };
            gambar.onerror = function () {
                URL.revokeObjectURL(alamat);
                gagal(new Error('tidak terbaca'));
            };
            gambar.src = alamat;
        });
    }

    function gantiFoto(kartu, masukan) {
        var berkas = masukan.files && masukan.files[0];
        var tersembunyi = kartu.querySelector('.isi-foto');

        masukan.setCustomValidity('');
        if (!berkas) {
            return;
        }

        kecilkanFoto(berkas).then(function (dataUrl) {
            tersembunyi.value = dataUrl;
            var wadah = kartu.querySelector('.pratinjau-foto');
            var gambar = document.createElement('img');
            gambar.className = 'block h-auto w-full rounded-lg border border-gray-200';
            gambar.alt = 'Foto baru';
            gambar.src = dataUrl;
            wadah.textContent = '';
            wadah.appendChild(gambar);
            masukan.removeAttribute('aria-invalid');
        }).catch(function () {
            tersembunyi.value = '';
            masukan.value = '';
            if (window.PilihBerkas) {
                window.PilihBerkas.segarkan(masukan);
            }
            masukan.setCustomValidity('Foto ini belum bisa dibaca. Pilih foto lain (JPG atau PNG).');
            masukan.reportValidity();
        });
    }

    // ------------------------------------------------------------------
    // Kelompok umur dan pilihan nomor lomba
    // ------------------------------------------------------------------

    /**
     * Kelompok umur dari jenjang dan tahun lahir (K95, sama dengan `KelompokUmurAtlet`):
     * bila jenjang terisi, hanya kelompok umur yang dibuka untuk jenjang itu yang dicari.
     * Bila tahun lahir masuk lebih dari satu kelompok umur, yang dipakai pilihan
     * admin (`pilihan`, K134); `pilihan` di hasil berisi semua yang cocok.
     */
    function tentukanKu(tahun, jenjang, pilihan) {
        var cocok = DATA.kelompok_umur.filter(function (ku) {
            var awal = ku.tahun_lahir_awal;
            var akhir = ku.tahun_lahir_akhir;
            if (awal === null && akhir === null) {
                return false;
            }
            if (jenjang && ku.jenjang.indexOf(jenjang) === -1) {
                return false;
            }
            return (awal === null || tahun >= awal) && (akhir === null || tahun <= akhir);
        });

        if (!cocok.length) {
            return {
                ku: null,
                pilihan: [],
                pesan: jenjang
                    ? 'Tidak ada kelompok umur untuk ' + (DATA.jenjang[jenjang] || jenjang) + ' yang menerima lahir tahun ' + tahun + '.'
                    : 'Tahun lahir ' + tahun + ' tidak masuk kelompok umur mana pun.'
            };
        }
        if (cocok.length === 1) {
            return { ku: cocok[0], pilihan: cocok, pesan: cocok[0].nama };
        }
        var dipilih = cocok.filter(function (ku) { return ku.id === Number(pilihan); })[0] || null;
        return {
            ku: dipilih,
            pilihan: cocok,
            pesan: dipilih
                ? dipilih.nama + ' (dipilih, lahir tahun ' + tahun + ' juga boleh ikut ' + cocok.filter(function (ku) { return ku !== dipilih; }).map(function (ku) { return ku.nama; }).join(', ') + ')'
                : 'Lahir tahun ' + tahun + ' boleh ikut ' + cocok.map(function (ku) { return ku.nama; }).join(' atau ') + '. Pilih kelompok umurnya dulu.'
        };
    }

    /**
     * Kotak pilihan kelompok umur atlet (K134): tampil dan terkirim hanya bila
     * tahun lahirnya masuk lebih dari satu kelompok umur.
     */
    function isiPilihanKu(kartu, hasil) {
        var wadah = kartu.querySelector('.pilih-ku-admin');
        var pilih = wadah ? wadah.querySelector('select') : null;
        if (!pilih) {
            return null;
        }
        if (!hasil || hasil.pilihan.length < 2) {
            wadah.hidden = true;
            pilih.disabled = true;
            return null;
        }

        var sekarang = pilih.value || pilih.getAttribute('data-awal') || '';
        var kunci = hasil.pilihan.map(function (ku) { return ku.id; }).join(',');
        if (pilih.getAttribute('data-ku') !== kunci) {
            pilih.textContent = '';
            pilih.appendChild(new Option('Pilih kelompok umur', ''));
            hasil.pilihan.forEach(function (ku) {
                var teks = ku.nama + (ku.teks_tahun_lahir ? ' (' + ku.teks_tahun_lahir.toLowerCase() + ')' : '');
                pilih.appendChild(new Option(teks, String(ku.id), false, String(ku.id) === String(sekarang)));
            });
            pilih.setAttribute('data-ku', kunci);
        }
        wadah.hidden = false;
        pilih.disabled = false;
        return pilih.value ? Number(pilih.value) : null;
    }

    function cocokJenisKelamin(kategori, jk) {
        return kategori === 'mix' || (kategori === 'putra' && jk === 'L') || (kategori === 'putri' && jk === 'P');
    }

    // Pilihan regu dan inti/cadangan hanya tampil dan terkirim untuk nomor
    // beregu yang dicentang (K105, F15-05).
    function tampilkanRegu(kartu, kotak) {
        var regu = kartu.querySelector('[data-regu-untuk="' + kotak.value + '"]');
        if (regu) {
            regu.hidden = !kotak.checked;
            $$('select, input', regu).forEach(function (el) { el.disabled = !kotak.checked; });
        }
    }

    function saringNomor(kartu) {
        var lahir = (kartu.querySelector('[data-isian="tanggal_lahir"]') || {}).value || '';
        var jk = (kartu.querySelector('[data-isian="jenis_kelamin"]') || {}).value || '';
        var keterangan = kartu.querySelector('.keterangan-ku');
        var tahun = /^\d{4}-\d{2}-\d{2}$/.test(lahir) ? Number(lahir.slice(0, 4)) : null;
        var hasil = tahun ? tentukanKu(tahun, jenjangSekolah.value, null) : null;
        if (hasil && hasil.pilihan.length > 1) {
            hasil = tentukanKu(tahun, jenjangSekolah.value, isiPilihanKu(kartu, hasil));
        } else {
            isiPilihanKu(kartu, hasil);
        }
        var kuId = hasil && hasil.ku ? hasil.ku.id : null;
        // Kelompok umur tersimpan yang sudah dimatikan tetap dipakai atlet ini (K98);
        // server memeriksa ulang tahun lahir dan jenjangnya.
        var kuLama = kartu.getAttribute('data-ku-lama');
        var namaKuLama = kuLama && DATA.kelompok_umur_nonaktif ? DATA.kelompok_umur_nonaktif[kuLama] : null;
        var kuLamaDipakai = !hasil || hasil.pilihan.length < 2 || !hasil.ku || hasil.ku.id === Number(kuLama);
        if (hasil && namaKuLama && kuLamaDipakai) {
            hasil = { ku: { id: Number(kuLama) }, pesan: namaKuLama + ' (sudah ditutup, tetap dipakai atlet ini)' };
            kuId = Number(kuLama);
        }

        if (!hasil) {
            keterangan.textContent = 'Isi tanggal lahir dan jenis kelamin supaya pilihan nomor lomba yang cocok tampil.';
        } else if (!kuId) {
            keterangan.textContent = hasil.pilihan.length > 1 ? hasil.pesan : hasil.pesan + ' Periksa lagi tanggal lahirnya.';
        } else {
            keterangan.textContent = 'Kelompok umur: ' + hasil.pesan + (jk ? '' : '. Pilih jenis kelamin.');
        }

        $$('.pilihan-nomor', kartu).forEach(function (pilihan) {
            var kotak = pilihan.querySelector('input');
            var cocok = kuId !== null && Number(pilihan.getAttribute('data-ku')) === kuId &&
                jk !== '' && cocokJenisKelamin(pilihan.getAttribute('data-kategori'), jk);
            pilihan.hidden = !cocok && !kotak.checked;
        });

        $$('.kelompok-nomor', kartu).forEach(function (kelompok) {
            kelompok.hidden = $$('.pilihan-nomor', kelompok).every(function (p) { return p.hidden; });
        });
    }

    jenjangSekolah.addEventListener('change', function () {
        $$('.kartu-atlet', daftarAtlet).forEach(saringNomor);
    });

    $$('.kartu-pj, .kartu-atlet', formulir).forEach(siapkanKartu);

    // ------------------------------------------------------------------
    // Pratinjau, galat, dan jendela konfirmasi
    // ------------------------------------------------------------------

    function tokenCsrf() {
        return document.getElementById('csrf-ubah');
    }

    function bersihkanGalat() {
        kotakGalat.hidden = true;
        kotakGalat.textContent = '';
        $$('[aria-invalid="true"]', formulir).forEach(function (el) { el.removeAttribute('aria-invalid'); });
        $$('.galat-js', formulir).forEach(function (el) { el.remove(); });
    }

    // Kotak isian dari jalur galat server, misalnya `atlet.2.nisn`.
    function kotakDariJalur(jalur) {
        var bagian = jalur.split('.');
        var kartu = null;

        if (bagian[0] === 'sekolah' && bagian[1]) {
            return [formulir.querySelector('#judul-sekolah').closest('section').querySelector('[data-isian="' + bagian[1] + '"]')];
        }
        if (bagian[0] === 'atlet' && bagian.length >= 2) {
            kartu = kartuAktif('.kartu-atlet', daftarAtlet)[Number(bagian[1])];
        }
        if (bagian[0] === 'penanggung_jawab' && bagian.length >= 2) {
            kartu = kartuAktif('.kartu-pj', daftarPj)[Number(bagian[1])];
        }
        if (!kartu || !bagian[2]) {
            return [];
        }
        return $$('[data-isian="' + bagian[2] + '"]', kartu);
    }

    function tampilkanGalat(galat) {
        bersihkanGalat();

        var judul = document.createElement('p');
        judul.className = 'mb-1 font-semibold';
        judul.textContent = galat.length === 1 ? 'Ada 1 isian yang perlu diperbaiki:' : 'Ada ' + galat.length + ' isian yang perlu diperbaiki:';
        var daftar = document.createElement('ul');
        daftar.className = 'list-disc space-y-0.5 ps-5';

        galat.forEach(function (g) {
            var butir = document.createElement('li');
            butir.textContent = g.pesan;
            daftar.appendChild(butir);

            var kotak = kotakDariJalur(String(g.jalur || '')).filter(Boolean);
            kotak.forEach(function (el) { el.setAttribute('aria-invalid', 'true'); });

            if (kotak.length > 0 && kotak[0].type !== 'checkbox') {
                var pesan = document.createElement('div');
                pesan.className = 'galat-js mt-1.5 text-sm font-medium text-red-700';
                pesan.textContent = g.pesan;
                // Kotak pilih berkas: pesan di bawah pembungkusnya, bukan di dalamnya.
                (kotak[0].closest('[data-pilih-berkas]') || kotak[0]).insertAdjacentElement('afterend', pesan);
            }
        });

        kotakGalat.appendChild(judul);
        kotakGalat.appendChild(daftar);
        kotakGalat.hidden = false;
        kotakGalat.focus();
        kotakGalat.scrollIntoView({ block: 'start' });
    }

    // Pesan yang bukan tentang isian (sambungan, sesi, server): tanpa judul
    // "Ada 1 isian yang perlu diperbaiki" supaya admin tidak mencari isian
    // yang salah.
    function tampilkanPesan(teks) {
        bersihkanGalat();

        var pesan = document.createElement('p');
        pesan.className = 'font-semibold';
        pesan.textContent = teks;

        kotakGalat.appendChild(pesan);
        kotakGalat.hidden = false;
        kotakGalat.focus();
        kotakGalat.scrollIntoView({ block: 'start' });
    }

    function konfirmasi(judul, kalimat, labelTombol) {
        return new Promise(function (selesai) {
            if (typeof window.Modal !== 'function') {
                selesai(window.confirm(kalimat));
                return;
            }

            if (!jendelaUbah) {
                jendelaUbah = buatJendela();
            }

            var elemen = jendelaUbah.elemen;
            var tombol = elemen.querySelector('[data-setuju]');

            jendelaUbah.setuju = false;
            jendelaUbah.selesai = selesai;
            elemen.querySelector('#jendela-ubah-judul').textContent = judul;
            elemen.querySelector('#jendela-ubah-isi').textContent = kalimat;
            tombol.textContent = labelTombol;
            jendelaUbah.modal.show();
            elemen.removeAttribute('aria-hidden');
            tombol.focus();
        });
    }

    // Jendela konfirmasi (modal Flowbite), dibuat sekali lalu dipakai ulang.
    var jendelaUbah = null;

    function buatJendela() {
        var elemen = document.createElement('div');
        elemen.className = 'fixed inset-x-0 top-0 z-50 hidden h-full max-h-full w-full items-center justify-center overflow-y-auto overflow-x-hidden p-4';
        elemen.id = 'jendela-ubah';
        elemen.tabIndex = -1;
        elemen.setAttribute('role', 'dialog');
        elemen.setAttribute('aria-modal', 'true');
        elemen.setAttribute('aria-labelledby', 'jendela-ubah-judul');
        elemen.setAttribute('aria-describedby', 'jendela-ubah-isi');
        elemen.setAttribute('aria-hidden', 'true');
        elemen.innerHTML =
            '<div class="relative max-h-full w-full max-w-md"><div class="relative rounded-2xl bg-white shadow-angkat">' +
            '<div class="border-b border-gray-200 p-4 sm:px-6"><h2 class="text-lg font-bold text-gray-900" id="jendela-ubah-judul"></h2></div>' +
            '<div class="p-4 text-gray-700 sm:p-6"><p id="jendela-ubah-isi"></p></div>' +
            '<div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-200 p-4 sm:px-6">' +
            '<button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-300 bg-white px-5 text-sm font-semibold text-gray-900 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100" data-batal>Batal</button>' +
            '<button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-primary-700 px-5 text-sm font-semibold text-white hover:bg-primary-800 focus:outline-none focus:ring-4 focus:ring-primary-300" data-setuju></button>' +
            '</div></div></div>';
        document.body.appendChild(elemen);

        var hasil = { elemen: elemen, setuju: false, selesai: null, modal: null };
        hasil.modal = new window.Modal(elemen, {
            placement: 'center',
            backdrop: 'dynamic',
            closable: true,
            onHide: function () {
                elemen.setAttribute('aria-hidden', 'true');
                if (hasil.selesai) {
                    var selesai = hasil.selesai;
                    hasil.selesai = null;
                    selesai(hasil.setuju);
                }
            }
        }, { id: 'jendela-ubah', override: true });

        elemen.querySelector('[data-setuju]').addEventListener('click', function () {
            hasil.setuju = true;
            hasil.modal.hide();
        });
        elemen.querySelector('[data-batal]').addEventListener('click', function () {
            hasil.modal.hide();
        });

        return hasil;
    }

    var PESAN_SAMBUNGAN = 'Belum tersambung ke server. Periksa sambungan internet, lalu tekan Simpan perubahan lagi.';
    var PESAN_SESI = 'Sesi masuk Anda sudah habis. Buka panel admin di tab baru dan masuk lagi. Setelah itu, kembali ke tab ini dan tekan Simpan perubahan lagi. Isian di halaman ini tidak hilang.';
    var PESAN_KEDALUWARSA = 'Halaman ini sudah terlalu lama terbuka atau sesi masuk sudah habis. Muat ulang halaman (masuk lagi bila diminta), lalu ubah lagi.';
    var PESAN_BESAR = 'Kiriman terlalu besar, biasanya karena foto. Pilih foto yang lebih kecil, lalu tekan Simpan perubahan lagi.';

    function pesanServer(status, simpan) {
        // Kode 2xx tidak membantu admin, jadi hanya kode galat yang disebut.
        status = status >= 400 ? status : 0;
        return (simpan
            ? 'Server sedang bermasalah, jadi perubahan mungkin belum tersimpan. '
            : 'Server sedang bermasalah, jadi perubahan belum diperiksa dan belum disimpan. ') +
            'Tunggu sebentar, lalu tekan Simpan perubahan lagi. Bila pesan ini terus muncul, ' +
            'beri tahu pengelola web' + (status ? ' (kode ' + status + ')' : '') + '.';
    }

    // Alamat tujuan setelah simpan, hanya di situs ini.
    function alamatSendiri(alamat) {
        try {
            var tujuan = new URL(alamat, window.location.href);
            return tujuan.origin === window.location.origin ? tujuan.href : null;
        } catch (e) {
            return null;
        }
    }

    // Jawaban server menjadi `{ jenis, isi?, pesan?, alamat? }`. `jenis`:
    // `periksa` (jawaban pemeriksaan: galat, atau kalimat konfirmasi),
    // `pindah` (simpan berhasil, buka `alamat`), `kedaluwarsa` (token CSRF),
    // atau `pesan` (tampilkan `pesan` saja).
    function bacaJawaban(jawaban, simpan) {
        var jenisIsi = (jawaban.headers.get('Content-Type') || '').toLowerCase();

        function catat(keterangan) {
            if (window.console && console.error) {
                console.error((simpan ? 'Simpan' : 'Pratinjau') + ' ubah pendaftaran: ' + keterangan, {
                    status: jawaban.status,
                    alamat: jawaban.url,
                    jenisIsi: jenisIsi
                });
            }
        }

        if (jawaban.redirected && /\/admin\/masuk(?:[?#]|$)/.test(jawaban.url)) {
            return Promise.resolve({ jenis: 'pesan', pesan: PESAN_SESI });
        }

        if (jenisIsi.indexOf('application/json') !== -1) {
            return jawaban.json().then(function (isi) {
                if (isi && isi.status === 'kedaluwarsa') {
                    return { jenis: 'kedaluwarsa', isi: isi };
                }
                if (simpan && isi && typeof isi.alamat === 'string' && alamatSendiri(isi.alamat)) {
                    return { jenis: 'pindah', alamat: alamatSendiri(isi.alamat) };
                }
                if (isi && Array.isArray(isi.galat)) {
                    return { jenis: 'periksa', isi: isi };
                }
                if (isi && typeof isi.pesan === 'string' && isi.pesan !== '') {
                    // Penolakan dengan kalimat dari server, misalnya kiriman
                    // terlalu besar (`BatasUnggahFilter`) atau tidak terbaca.
                    catat('ditolak server: ' + (isi.status || ''));
                    return { jenis: 'pesan', pesan: isi.pesan };
                }
                catat('jawaban JSON tanpa daftar galat');
                if (jawaban.status === 403) {
                    // Galat CSRF di luar produksi (pengecualian CodeIgniter).
                    return { jenis: 'pesan', pesan: PESAN_KEDALUWARSA };
                }
                return { jenis: 'pesan', pesan: pesanServer(jawaban.status, simpan) };
            }, function () {
                catat('jawaban JSON tidak terbaca');
                return { jenis: 'pesan', pesan: pesanServer(jawaban.status, simpan) };
            });
        }

        if (jawaban.status === 413) {
            return Promise.resolve({ jenis: 'pesan', pesan: PESAN_BESAR });
        }

        if (jawaban.status === 403 && jenisIsi.indexOf('text/plain') !== -1) {
            // `AdminFilter` menolak peran ini dengan kalimat yang sudah jelas.
            return jawaban.text().then(function (teks) {
                return { jenis: 'pesan', pesan: teks.trim() || PESAN_KEDALUWARSA };
            }, function () {
                return { jenis: 'pesan', pesan: PESAN_KEDALUWARSA };
            });
        }

        catat('jawaban bukan JSON');
        if (jawaban.status === 403) {
            return Promise.resolve({ jenis: 'pesan', pesan: PESAN_KEDALUWARSA });
        }
        return Promise.resolve({ jenis: 'pesan', pesan: pesanServer(jawaban.status, simpan) });
    }

    // ------------------------------------------------------------------
    // Badan JSON dari isian formulir (F15-07)
    // ------------------------------------------------------------------

    // `atlet[3][regu][12][peran]` → ['atlet', '3', 'regu', '12', 'peran'];
    // `hapus_atlet[]` → ['hapus_atlet', ''].
    function pecahNama(nama) {
        var cocok = /^([^[\]]+)((?:\[[^[\]]*\])*)$/.exec(nama);
        if (!cocok) {
            return null;
        }
        var bagian = [cocok[1]];
        cocok[2].replace(/\[([^[\]]*)\]/g, function (semua, kunci) {
            bagian.push(kunci);
            return '';
        });
        return bagian;
    }

    // Taruh `nilai` di `wadah` menurut `bagian`, seperti PHP membaca nama
    // isian formulir: `[]` menambah ke daftar, kunci lain mengisi objek.
    function taruh(wadah, bagian, nilai) {
        for (var i = 0; i < bagian.length - 1; i++) {
            var kunci = bagian[i];
            var baru = bagian[i + 1] === '' ? [] : {};
            if (kunci === '' && Array.isArray(wadah)) {
                wadah.push(baru);
                wadah = baru;
                continue;
            }
            if (wadah[kunci] === null || typeof wadah[kunci] !== 'object') {
                wadah[kunci] = baru;
            }
            wadah = wadah[kunci];
        }
        var terakhir = bagian[bagian.length - 1];
        if (terakhir === '' && Array.isArray(wadah)) {
            wadah.push(nilai);
        } else {
            wadah[terakhir] = nilai;
        }
    }

    function isianJson(pilihan) {
        var isi = {
            sekolah: {},
            penanggung_jawab: [],
            atlet: [],
            bebankan_tim: [],
            hapus_atlet: [],
            hapus_pj: []
        };
        // Urutan kartu seperti di halaman: kunci kartu (`3`, `b1`) → indeks.
        var urutKartu = { penanggung_jawab: {}, atlet: {} };
        var token = tokenCsrf();

        new FormData(formulir).forEach(function (nilai, nama) {
            if (typeof nilai !== 'string' || (token && nama === token.name)) {
                return;
            }
            var bagian = pecahNama(nama);
            if (!bagian) {
                return;
            }
            var urut = urutKartu[bagian[0]];
            if (urut && bagian.length > 2) {
                var daftar = isi[bagian[0]];
                if (!Object.prototype.hasOwnProperty.call(urut, bagian[1])) {
                    urut[bagian[1]] = daftar.length;
                    daftar.push({});
                }
                taruh(daftar[urut[bagian[1]]], bagian.slice(2), nilai);
                return;
            }
            taruh(isi, bagian, nilai);
        });

        isi.setuju_menunggu = Boolean(pilihan.setuju);
        isi.pratinjau = Boolean(pilihan.pratinjau);
        return isi;
    }

    // Kirim isian sebagai JSON: `pilihan` = `{ pratinjau, setuju }`.
    function kirim(pilihan, sudahDiulang) {
        var simpan = !pilihan.pratinjau;
        var badan = JSON.stringify(isianJson(pilihan));
        var batas = Number(DATA.batas_kiriman) || 0;

        if (batas > 0 && new Blob([badan]).size > batas) {
            return Promise.resolve({ jenis: 'pesan', pesan: PESAN_BESAR });
        }

        var kepala = {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
        var token = tokenCsrf();
        if (token) {
            kepala[formulir.getAttribute('data-csrf-kepala') || 'X-CSRF-TOKEN'] = token.value;
        }

        return fetch(formulir.action, {
            method: 'POST',
            body: badan,
            credentials: 'same-origin',
            headers: kepala
        }).then(function (jawaban) {
            return bacaJawaban(jawaban, simpan);
        }, function () {
            return { jenis: 'pesan', pesan: PESAN_SAMBUNGAN };
        }).then(function (hasil) {
            if (hasil.jenis !== 'kedaluwarsa') {
                return hasil;
            }

            // Token CSRF di halaman ini sudah tidak berlaku. Pakai token baru
            // dari server, lalu ulangi sekali.
            if (!sudahDiulang && token && hasil.isi.csrf) {
                token.value = hasil.isi.csrf;
                return kirim(pilihan, true);
            }
            return { jenis: 'pesan', pesan: PESAN_KEDALUWARSA };
        }).catch(function (galat) {
            if (window.console && console.error) {
                console.error((simpan ? 'Simpan' : 'Pratinjau') + ' ubah pendaftaran gagal dibaca', galat);
            }
            return { jenis: 'pesan', pesan: pesanServer(0, simpan) };
        });
    }

    var tombolSimpan = document.getElementById('simpan-ubah');

    function selesaiKirim() {
        sedangMengirim = false;
        tombolSimpan.disabled = false;
    }

    // Jawaban pemeriksaan: token baru dipakai untuk kiriman berikutnya.
    function perbaruiToken(isi) {
        var token = tokenCsrf();
        if (token && isi && isi.csrf) {
            token.value = isi.csrf;
        }
    }

    function simpanSetelahSetuju(setuju) {
        sedangMengirim = true;
        tombolSimpan.disabled = true;

        kirim({ pratinjau: false, setuju: setuju }, false).then(function (hasil) {
            if (hasil.jenis === 'pindah') {
                // Tombol tetap mati sampai halaman berikutnya terbuka. Bilah
                // simpan (F18-06) tidak memperingatkan perubahan yang sudah tersimpan.
                formulir.dispatchEvent(new CustomEvent('bilah-simpan:tersimpan'));
                window.location.assign(hasil.alamat);
                return;
            }

            selesaiKirim();

            if (hasil.jenis !== 'periksa') {
                tampilkanPesan(hasil.pesan);
                return;
            }

            perbaruiToken(hasil.isi);
            if (hasil.isi.galat.length > 0) {
                tampilkanGalat(hasil.isi.galat);
                return;
            }
            tampilkanPesan(pesanServer(0, true));
        });
    }

    formulir.addEventListener('submit', function (peristiwa) {
        peristiwa.preventDefault();

        if (sedangMengirim) {
            return;
        }

        sedangMengirim = true;
        tombolSimpan.disabled = true;

        kirim({ pratinjau: true, setuju: false }, false).then(function (hasil) {
            selesaiKirim();

            if (hasil.jenis !== 'periksa') {
                tampilkanPesan(hasil.pesan);
                return;
            }

            var isi = hasil.isi;
            perbaruiToken(isi);

            if (isi.galat && isi.galat.length > 0) {
                tampilkanGalat(isi.galat);
                return;
            }

            bersihkanGalat();

            konfirmasi(isi.judul || 'Simpan perubahan?', isi.kalimat || '', isi.tombol || 'Simpan perubahan').then(function (setuju) {
                if (setuju && !sedangMengirim) {
                    simpanSetelahSetuju(Boolean(isi.kembali_menunggu));
                }
            });
        });
    });
}());
