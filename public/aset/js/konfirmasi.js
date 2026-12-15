/*
 * Jendela konfirmasi untuk tindakan berisiko (hapus, tandai lunas).
 *
 * Setiap formulir yang punya atribut `data-konfirmasi` tidak langsung
 * dikirim: jendela (modal Flowbite) muncul dengan kalimat dari atribut itu, dan
 * formulir baru dikirim bila admin menekan tombol konfirmasi.
 *
 * Pemakaian di tampilan:
 *
 *     <form action="<?= site_url('admin/pengaturan/jadwal/' . $id . '/hapus') ?>" method="post"
 *         data-konfirmasi="Jadwal &quot;Technical meeting&quot; akan dihapus dan tidak bisa dikembalikan."
 *         data-konfirmasi-tombol="Hapus jadwal">
 *         <?= csrf_field() ?>
 *         <?= komponen('tombol', ['label' => 'Hapus', 'tipe' => 'submit', 'varian' => 'bahaya', 'ikon' => 'trash-2']) ?>
 *     </form>
 *
 *     <?= $this->section('skrip') ?>
 *     <script src="<?= aset('js/konfirmasi.js') ?>"></script>
 *     <?= $this->endSection() ?>
 *
 * Atribut:
 * - `data-konfirmasi` (wajib): kalimat yang menyebut apa yang akan terjadi.
 *   Isinya di-escape dengan `esc(..., 'attr')`; ditampilkan sebagai teks biasa.
 * - `data-konfirmasi-judul` (pilihan): judul jendela. Bawaan "Lanjutkan?".
 * - `data-konfirmasi-tombol` (pilihan): label tombol konfirmasi. Bawaan "Lanjutkan".
 * - `data-konfirmasi-jenis` (pilihan): `bahaya` (bawaan, tombol merah) atau
 *   `utama` (tombol oranye, untuk tindakan yang tidak menghapus).
 * - `data-konfirmasi-ketik` (pilihan): kata yang harus diketik admin di
 *   jendela sebelum tombol konfirmasi menyala, mis. `HAPUS` untuk babak yang
 *   sudah punya hasil (K396 butir 3). Kata yang diketik ikut terkirim sebagai
 *   `ketik_konfirmasi` (isian tersembunyi dibuat bila belum ada) dan server
 *   tetap memeriksanya. Tanpa skrip, taruh isian `ketik_konfirmasi` di dalam
 *   `<noscript>` formulirnya.
 *
 * Tanpa JavaScript formulir tetap terkirim tanpa konfirmasi; server tetap
 * memeriksa semua aturan. Jendelanya modal Flowbite (`window.Modal`, F9-05;
 * Bootstrap dilepas di F9-17); bila Flowbite tidak termuat, `window.confirm` dipakai.
 *
 * Kotak centang yang menghapus sesuatu saat formulir disimpan ("Hapus gambar
 * ini", "Hapus logo ini") diberi `data-konfirmasi-centang="<kalimat>"`
 * (pilihan: `data-konfirmasi-judul`, `data-konfirmasi-tombol`). Saat dicentang
 * jendela yang sama muncul; bila admin memilih Batal, centangnya dilepas lagi.
 *
 * Skrip yang sama memeriksa ukuran berkas sebelum formulir dikirim. Kotak
 * unggah dengan `data-ukuran-maksimal="<bita>"` menolak berkas yang lebih
 * besar dengan pesan ramah, supaya admin tidak mengirim berkas yang akan
 * ditolak server (berkas di atas batas PHP `post_max_size` bahkan tidak
 * sampai ke pengendali). Batasnya dari `App\Libraries\Unggahan`:
 *
 *     <input type="file" id="logo_bank" name="logo_bank"
 *         accept="image/jpeg,image/png,image/webp"
 *         data-ukuran-maksimal="<?= Unggahan::BATAS_GAMBAR ?>">
 *
 * Formulir yang hanya boleh terkirim sekali (unggah bukti bayar di Cek
 * Pendaftaran, K237 butir 3) diberi `data-kirim-sekali`. Setelah disetujui,
 * tombolnya mati, formulir bertanda `aria-busy="true"` dan
 * `data-sedang-dikirim`, teks tombol (`[data-teks-tombol]`) menjadi
 * `data-teks-dikirim` (bawaan "Mengirim…"), dan kiriman kedua diabaikan.
 * Bila halaman dibuka lagi dari riwayat (`pageshow`), tombol aktif lagi.
 *
 * Kotak unggah dengan `data-kecilkan-foto="<sisi piksel>"` (pilihan
 * `data-kecilkan-batas="<bita>"`) dikecilkan dulu di peramban dengan
 * `KecilkanFoto` (`kecilkan-foto.js`, dimuat lebih dulu) sebelum terkirim.
 * Bila peramban tidak bisa mengecilkannya, berkas asli yang dikirim.
 */
(function () {
    'use strict';

    // Dipanggil dengan true (setuju) atau false (batal/tutup) setelah jendela dijawab.
    var tindakanMenunggu = null;

    // ---------- Modal Flowbite (halaman Tailwind, F9-05) ----------

    var jendelaTw = null;

    function buatJendelaTw() {
        var elemen = document.createElement('div');
        elemen.id = 'jendela-konfirmasi';
        elemen.tabIndex = -1;
        elemen.className = 'fixed inset-x-0 top-0 z-50 hidden h-full max-h-full w-full items-center justify-center overflow-y-auto overflow-x-hidden p-4';
        elemen.setAttribute('role', 'dialog');
        elemen.setAttribute('aria-modal', 'true');
        elemen.setAttribute('aria-labelledby', 'jendela-konfirmasi-judul');
        elemen.setAttribute('aria-describedby', 'jendela-konfirmasi-isi');
        elemen.setAttribute('aria-hidden', 'true');
        elemen.innerHTML =
            '<div class="relative max-h-full w-full max-w-md">' +
            '<div class="relative rounded-2xl bg-white shadow-angkat">' +
            '<div class="border-b border-gray-200 p-4 sm:px-6"><h2 class="text-lg font-bold text-gray-900" id="jendela-konfirmasi-judul"></h2></div>' +
            '<div class="p-4 text-gray-700 sm:p-6"><p id="jendela-konfirmasi-isi"></p>' +
            '<div class="mt-4" data-konfirmasi-ketik-wadah hidden>' +
            '<label class="mb-2 block text-sm font-semibold text-gray-900" for="jendela-konfirmasi-ketik"></label>' +
            '<input type="text" id="jendela-konfirmasi-ketik" autocomplete="off" autocapitalize="characters" spellcheck="false" class="block w-full rounded-lg border border-gray-300 bg-white p-2.5 text-base text-gray-900 focus:border-red-600 focus:ring-4 focus:ring-red-100 sm:text-sm">' +
            '</div></div>' +
            '<div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-200 p-4 sm:px-6">' +
            '<button type="button" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-900 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100" data-konfirmasi-batal>Batal</button>' +
            '<button type="button" data-konfirmasi-setuju></button>' +
            '</div>' +
            '</div>' +
            '</div>';
        document.body.appendChild(elemen);

        var modal = new window.Modal(elemen, {
            backdrop: 'dynamic',
            closable: true,
            onHide: function () {
                var tindakan = tindakanMenunggu;

                tindakanMenunggu = null;

                if (tindakan) {
                    tindakan(false);
                }
            }
        }, { id: 'jendela-konfirmasi', override: true });

        elemen.querySelector('[data-konfirmasi-setuju]').addEventListener('click', function () {
            var tindakan = tindakanMenunggu;

            if (this.disabled) {
                return;
            }

            tindakanMenunggu = null;
            modal.hide();

            if (tindakan) {
                tindakan(true);
            }
        });

        elemen.querySelector('[data-konfirmasi-batal]').addEventListener('click', function () {
            modal.hide();
        });

        return modal;
    }

    // Kata yang diketik sama dengan kata yang diminta (spasi tepi dan huruf kecil diabaikan).
    function ketikSama(isian, kata) {
        return String(isian || '').trim().toUpperCase() === String(kata).toUpperCase();
    }

    function tanyaTw(judul, kalimat, labelTombol, jenis, tindakan, ketik) {
        if (!jendelaTw) {
            jendelaTw = buatJendelaTw();
        }

        var elemen = document.getElementById('jendela-konfirmasi');
        var setuju = elemen.querySelector('[data-konfirmasi-setuju]');
        var wadahKetik = elemen.querySelector('[data-konfirmasi-ketik-wadah]');
        var isianKetik = elemen.querySelector('#jendela-konfirmasi-ketik');

        elemen.querySelector('#jendela-konfirmasi-judul').textContent = judul || 'Lanjutkan?';
        elemen.querySelector('#jendela-konfirmasi-isi').textContent = kalimat;
        setuju.textContent = labelTombol || 'Lanjutkan';
        setuju.className = 'inline-flex min-h-11 items-center justify-center rounded-lg px-5 py-2.5 text-sm font-semibold text-white focus:outline-none focus:ring-4 '
            + (jenis === 'utama' ? 'bg-oranye-600 hover:bg-oranye-700 focus:ring-oranye-300' : 'bg-red-700 hover:bg-red-800 focus:ring-red-300');

        wadahKetik.hidden = !ketik;
        isianKetik.value = '';
        setuju.disabled = !!ketik;
        setuju.classList.toggle('opacity-50', !!ketik);

        if (ketik) {
            elemen.querySelector('label[for="jendela-konfirmasi-ketik"]').textContent = 'Ketik ' + ketik + ' untuk melanjutkan';
            isianKetik.oninput = function () {
                var cocok = ketikSama(isianKetik.value, ketik);

                setuju.disabled = !cocok;
                setuju.classList.toggle('opacity-50', !cocok);
            };
            isianKetik.onkeydown = function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();

                    if (!setuju.disabled) {
                        setuju.click();
                    }
                }
            };
        }

        tindakanMenunggu = tindakan;
        jendelaTw.show();
        (ketik ? isianKetik : setuju).focus();
    }

    /**
     * Tampilkan jendela; `tindakan(setuju)` dipanggil sekali setelah dijawab.
     * `jenis`: 'utama' (tombol oranye) atau lainnya (tombol merah).
     */
    function tanya(judul, kalimat, labelTombol, jenis, tindakan, ketik) {
        if (typeof window.Modal === 'function') {
            tanyaTw(judul, kalimat, labelTombol, jenis, tindakan, ketik);
            return;
        }

        if (ketik) {
            tindakan(ketikSama(window.prompt(kalimat + '\n\nKetik ' + ketik + ' untuk melanjutkan.'), ketik));
            return;
        }

        tindakan(window.confirm(kalimat));
    }

    /**
     * Untuk skrip lain (mis. wizard pendaftaran), K89:
     *
     *     Konfirmasi.tanya('Hapus atlet?', 'BUDI akan dihapus.', 'Hapus', 'bahaya').then(function (ya) { … });
     *
     * `Konfirmasi.pulihkan(formulir)` menyalakan lagi formulir `data-kirim-sekali`
     * yang kirimannya batal atau gagal di latar (`proses-berkas.js`, K374).
     */
    window.Konfirmasi = {
        tanya: function (judul, kalimat, labelTombol, jenis) {
            return new Promise(function (selesai) {
                tanya(judul, kalimat, labelTombol, jenis, selesai);
            });
        },
        pulihkan: function (formulir) {
            if (formulir instanceof HTMLFormElement && formulir.dataset.sedangDikirim === '1') {
                pulihkanKirim(formulir);
            }
        }
    };

    // Kirim tanpa memicu konfirmasi lagi, dengan tombol pengirim yang sama
    // (supaya nama dan nilai tombolnya ikut terkirim). Tombol yang sudah
    // dimatikan `tandaiDikirim()` dinyalakan sebentar supaya tetap ikut.
    function kirim(formulir, pengirim) {
        var tombol = pengirim && pengirim.form === formulir ? pengirim : undefined;
        var mati = tombol ? tombol.disabled : false;

        formulir.dataset.konfirmasiDisetujui = '1';

        if (tombol) {
            tombol.disabled = false;
        }

        if (typeof formulir.requestSubmit === 'function') {
            formulir.requestSubmit(tombol);
        } else {
            formulir.submit();
        }

        if (tombol) {
            tombol.disabled = mati;
        }
    }

    // ---------- Kirim sekali (K237 butir 3) ----------

    function tombolKirim(formulir) {
        return formulir.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
    }

    function tandaiDikirim(formulir) {
        formulir.dataset.sedangDikirim = '1';
        formulir.setAttribute('aria-busy', 'true');

        Array.prototype.forEach.call(tombolKirim(formulir), function (tombol) {
            var teks = tombol.querySelector('[data-teks-tombol]');

            tombol.disabled = true;

            if (teks) {
                if (!teks.hasAttribute('data-teks-awal')) {
                    teks.setAttribute('data-teks-awal', teks.textContent);
                }
                teks.textContent = tombol.getAttribute('data-teks-dikirim') || 'Mengirim…';
            }
        });
    }

    function pulihkanKirim(formulir) {
        delete formulir.dataset.sedangDikirim;
        delete formulir.dataset.konfirmasiDisetujui;
        formulir.removeAttribute('aria-busy');

        Array.prototype.forEach.call(tombolKirim(formulir), function (tombol) {
            var teks = tombol.querySelector('[data-teks-tombol][data-teks-awal]');

            tombol.disabled = false;

            if (teks) {
                teks.textContent = teks.getAttribute('data-teks-awal');
            }
        });
    }

    // Halaman dibuka lagi lewat tombol Kembali (bfcache): tombol aktif lagi.
    window.addEventListener('pageshow', function () {
        Array.prototype.forEach.call(document.querySelectorAll('form[data-sedang-dikirim]'), pulihkanKirim);
    });

    // Kecilkan foto di kotak `data-kecilkan-foto` lalu ganti isi kotaknya.
    // Selalu selesai (tidak pernah gagal): bila tidak bisa, berkas asli tetap.
    function kecilkanBerkas(formulir) {
        var kotak = formulir.querySelectorAll('input[type="file"][data-kecilkan-foto]');
        var tugas = [];

        if (!window.KecilkanFoto || typeof window.DataTransfer !== 'function' || typeof window.Promise !== 'function') {
            return Promise.resolve();
        }

        Array.prototype.forEach.call(kotak, function (masukan) {
            var berkas = masukan.files && masukan.files[0];
            var sisi = parseInt(masukan.getAttribute('data-kecilkan-foto'), 10);
            var batas = parseInt(masukan.getAttribute('data-kecilkan-batas'), 10) || undefined;

            if (!berkas || !(sisi > 0)) {
                return;
            }

            tugas.push(window.KecilkanFoto.berkas(berkas, sisi, batas).then(function (baru) {
                // Hasilnya lebih besar dari aslinya (gambar kecil): kirim yang asli.
                if (baru.size >= berkas.size) {
                    return;
                }

                var wadah = new window.DataTransfer();
                wadah.items.add(baru);
                masukan.files = wadah.files;
            }).catch(function () {
                // Berkas asli dikirim; server tetap memeriksa dan mengecilkannya.
            }));
        });

        return Promise.all(tugas);
    }

    function teksUkuran(bita) {
        var mb = bita / (1024 * 1024);

        return mb >= 1 ? (Math.round(mb * 10) / 10).toString().replace('.', ',') + ' MB' : Math.max(1, Math.round(bita / 1024)) + ' KB';
    }

    // Periksa ukuran berkas di kotak unggah; kembalikan false bila terlalu besar.
    function periksaUkuran(kotak) {
        var batas = parseInt(kotak.getAttribute('data-ukuran-maksimal'), 10);
        var pesan = '';

        if (batas > 0 && kotak.files) {
            for (var i = 0; i < kotak.files.length; i++) {
                if (kotak.files[i].size > batas) {
                    pesan = 'Ukuran berkas ' + teksUkuran(kotak.files[i].size) + ', lebih dari batas ' +
                        teksUkuran(batas) + '. Perkecil dulu, lalu pilih lagi.';
                    break;
                }
            }
        }

        kotak.setCustomValidity(pesan);

        if (pesan !== '') {
            kotak.reportValidity();
        }

        return pesan === '';
    }

    document.addEventListener('change', function (peristiwa) {
        var kotak = peristiwa.target;

        if (kotak instanceof HTMLInputElement && kotak.type === 'file' && kotak.hasAttribute('data-ukuran-maksimal')) {
            periksaUkuran(kotak);
        }

        if (kotak instanceof HTMLInputElement && kotak.type === 'checkbox' && kotak.checked && kotak.hasAttribute('data-konfirmasi-centang')) {
            tanya(
                kotak.getAttribute('data-konfirmasi-judul') || 'Hapus gambar?',
                kotak.getAttribute('data-konfirmasi-centang'),
                kotak.getAttribute('data-konfirmasi-tombol') || 'Ya, hapus saat disimpan',
                'bahaya',
                function (setuju) {
                    if (!setuju) {
                        kotak.checked = false;
                    }

                    kotak.focus();
                }
            );
        }
    });

    document.addEventListener('submit', function (peristiwa) {
        var formulir = peristiwa.target;

        if (formulir instanceof HTMLFormElement && formulir.dataset.konfirmasiDisetujui === '1') {
            delete formulir.dataset.konfirmasiDisetujui;
            return;
        }

        // Kiriman kedua saat formulir masih dikirim diabaikan.
        if (formulir instanceof HTMLFormElement && formulir.dataset.sedangDikirim === '1') {
            peristiwa.preventDefault();
            return;
        }

        if (formulir instanceof HTMLFormElement) {
            var kotakBerkas = formulir.querySelectorAll('input[type="file"][data-ukuran-maksimal]');

            for (var i = 0; i < kotakBerkas.length; i++) {
                if (!periksaUkuran(kotakBerkas[i])) {
                    peristiwa.preventDefault();
                    kotakBerkas[i].focus();
                    return;
                }
            }
        }

        if (!(formulir instanceof HTMLFormElement)) {
            return;
        }

        var sekali = formulir.hasAttribute('data-kirim-sekali');
        var kecilkan = formulir.querySelector('input[type="file"][data-kecilkan-foto]') !== null;

        if (!formulir.hasAttribute('data-konfirmasi') && !kecilkan) {
            if (sekali) {
                // Setelah peramban mengambil isian formulir ini.
                window.setTimeout(function () {
                    tandaiDikirim(formulir);
                }, 0);
            }
            return;
        }

        peristiwa.preventDefault();

        var pengirim = peristiwa.submitter || null;
        var lanjut = function () {
            if (sekali) {
                tandaiDikirim(formulir);
            }

            if (!kecilkan) {
                kirim(formulir, pengirim);
                return;
            }

            kecilkanBerkas(formulir).then(function () {
                kirim(formulir, pengirim);
            });
        };

        if (!formulir.hasAttribute('data-konfirmasi')) {
            lanjut();
            return;
        }

        var ketik = formulir.getAttribute('data-konfirmasi-ketik') || '';

        tanya(
            formulir.getAttribute('data-konfirmasi-judul'),
            formulir.getAttribute('data-konfirmasi') || 'Lanjutkan tindakan ini?',
            formulir.getAttribute('data-konfirmasi-tombol'),
            formulir.getAttribute('data-konfirmasi-jenis'),
            function (setuju) {
                if (setuju) {
                    if (ketik) {
                        // Kata yang diketik ikut terkirim; server memeriksanya lagi (K396 butir 3).
                        var isian = formulir.querySelector('input[name="ketik_konfirmasi"]');

                        if (!isian) {
                            isian = document.createElement('input');
                            isian.type = 'hidden';
                            isian.name = 'ketik_konfirmasi';
                            formulir.appendChild(isian);
                        }

                        isian.value = ketik;
                    }

                    lanjut();
                }
            },
            ketik
        );
    });
}());
