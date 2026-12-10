/*
 * Unggah foto album Galeri di panel admin (F15-01, K267).
 *
 * Formulir `[data-unggah-foto]` (lihat `admin/pengaturan/galeri/foto.php`):
 * - Pilih atau tarik banyak foto. Foto diurutkan menurut nama berkas, lalu
 *   dikirim satu per satu ke `…/foto/unggah` (JSON) dengan antrean dan pesan
 *   per berkas, jadi foto yang ditolak tidak menghentikan foto lain.
 * - Foto yang lebih besar dari `data-batas` (2 MB, K260) dikecilkan dulu di
 *   peramban dengan `KecilkanFoto` (`kecilkan-foto.js`) ke sisi panjang
 *   `data-sisi` piksel. Server tetap memeriksa batasnya.
 * - Persen terkirim tiap foto ikut menggerakkan batang antrean, lewat
 *   `ProsesBerkas.xhr()` (`proses-berkas.js`, K374); tanpa skrip itu `fetch`.
 * - Setelah selesai, tautan "Lihat foto yang masuk" memuat ulang daftar.
 * - Tanpa `fetch`, `FormData`, atau `Promise`, formulir terkirim biasa.
 *
 * Daftar foto `[data-daftar-foto-admin]`:
 * - "Pilih semua" mencentang semua foto.
 * - Tombol `[data-tanya]` (Hapus, Urutkan) meminta persetujuan lewat
 *   `Konfirmasi.tanya()` (`konfirmasi.js`) sebelum formulir dikirim ke
 *   `formaction`-nya; `[data-butuh-pilihan]` butuh paling sedikit satu centang.
 */
(function () {
    'use strict';

    function teksUkuran(bita) {
        if (bita >= 1024 * 1024) {
            return (bita / (1024 * 1024)).toFixed(1).replace('.', ',') + ' MB';
        }
        return Math.max(1, Math.round(bita / 1024)) + ' KB';
    }

    function urutNama(a, b) {
        return a.name.localeCompare(b.name, 'id', { numeric: true, sensitivity: 'base' });
    }

    // ---------- Unggah ----------
    var formulir = document.querySelector('[data-unggah-foto]');

    if (formulir && window.fetch && window.FormData && window.Promise) {
        var kotak = formulir.querySelector('input[type="file"]');
        var area = formulir.querySelector('[data-area-jatuh]');
        var ringkasan = formulir.querySelector('[data-ringkasan-pilihan]');
        var tombol = formulir.querySelector('[data-tombol-unggah]');
        var wadah = formulir.querySelector('[data-antrean-wadah]');
        var status = formulir.querySelector('[data-antrean-status]');
        var batang = formulir.querySelector('[data-antrean-batang]');
        var daftar = formulir.querySelector('[data-antrean-daftar]');
        var muatUlang = formulir.querySelector('[data-muat-ulang]');
        var token = formulir.querySelector('input[type="hidden"]');
        var batas = parseInt(formulir.getAttribute('data-batas'), 10) || 2 * 1024 * 1024;
        var sisi = parseInt(formulir.getAttribute('data-sisi'), 10) || 2560;
        var sisa = parseInt(formulir.getAttribute('data-sisa'), 10);
        var dipilih = [];
        var berjalan = false;

        var tampilkanPilihan = function () {
            if (dipilih.length === 0) {
                ringkasan.textContent = '';
                return;
            }
            var jumlah = dipilih.reduce(function (n, b) { return n + b.size; }, 0);
            ringkasan.textContent = dipilih.length + ' foto dipilih (' + teksUkuran(jumlah) + ').'
                + (dipilih.length > sisa ? ' Hanya ' + sisa + ' foto pertama yang bisa masuk ke album ini.' : '');
        };

        var pilih = function (berkas) {
            dipilih = Array.prototype.slice.call(berkas || []).filter(function (b) {
                return b && (b.type.indexOf('image/') === 0 || /\.(jpe?g|png|webp|heic|heif)$/i.test(b.name));
            }).sort(urutNama);
            tampilkanPilihan();
        };

        kotak.addEventListener('change', function () {
            pilih(kotak.files);
        });

        ['dragenter', 'dragover'].forEach(function (nama) {
            area.addEventListener(nama, function (e) {
                e.preventDefault();
                area.classList.add('border-primary-500', 'bg-primary-50');
            });
        });
        ['dragleave', 'drop'].forEach(function (nama) {
            area.addEventListener(nama, function (e) {
                e.preventDefault();
                area.classList.remove('border-primary-500', 'bg-primary-50');
            });
        });
        area.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files) {
                pilih(e.dataTransfer.files);
            }
        });

        var baris = function (nama) {
            var li = document.createElement('li');
            li.className = 'flex items-start gap-2 rounded-lg px-2 py-1.5 text-gray-700';
            li.setAttribute('data-berkas-antrean', '');
            var tanda = document.createElement('span');
            tanda.className = 'mt-0.5 inline-block size-4 shrink-0 animate-spin rounded-full border-2 border-gray-300 border-t-primary-600 motion-reduce:animate-none';
            tanda.setAttribute('aria-hidden', 'true');
            var teks = document.createElement('span');
            teks.className = 'min-w-0 break-words';
            teks.textContent = nama + ': menunggu…';
            li.appendChild(tanda);
            li.appendChild(teks);
            daftar.appendChild(li);
            return {
                ubah: function (pesan) {
                    teks.textContent = pesan;
                },
                selesai: function (berhasil, pesan) {
                    tanda.className = 'mt-1 inline-block size-3 shrink-0 rounded-full ' + (berhasil ? 'bg-green-600' : 'bg-red-600');
                    li.className = 'flex items-start gap-2 rounded-lg px-2 py-1.5 ' + (berhasil ? 'text-gray-700' : 'bg-red-50 font-medium text-red-800');
                    li.setAttribute('data-hasil', berhasil ? 'masuk' : 'ditolak');
                    teks.textContent = pesan;
                }
            };
        };

        var siapkan = function (berkas) {
            if (berkas.size <= batas || !window.KecilkanFoto) {
                return Promise.resolve(berkas);
            }
            return window.KecilkanFoto.berkas(berkas, sisi, Math.floor(batas * 0.95)).catch(function () {
                return berkas; // Server menolak dengan pesan yang menyebut nama berkas.
            });
        };

        var SESI_HABIS = 'Sesi panel mungkin sudah berakhir. Muat ulang halaman, masuk lagi bila diminta, lalu unggah foto yang belum masuk.';

        var kirim = function (berkas, namaAsli, kemajuan) {
            var data = new FormData();
            if (token) {
                data.append(token.name, token.value);
            }
            data.append('foto[]', berkas, namaAsli);
            if (window.ProsesBerkas) {
                // Persen terkirim per foto (K374); pengalihan (sesi habis) datang sebagai `{alamat}`.
                return window.ProsesBerkas.xhr(formulir.action, data, {
                    kepala: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    kemajuan: kemajuan
                }).then(function (hasil) {
                    if (!hasil.json || typeof hasil.json.alamat === 'string') {
                        throw new Error(SESI_HABIS);
                    }
                    return hasil.json;
                });
            }
            return fetch(formulir.action, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (jawaban) {
                var jenis = jawaban.headers.get('Content-Type') || '';
                if (jenis.indexOf('application/json') === -1) {
                    throw new Error(SESI_HABIS);
                }
                return jawaban.json();
            });
        };

        formulir.addEventListener('submit', function (e) {
            e.preventDefault();
            if (berjalan) {
                return;
            }
            if (dipilih.length === 0) {
                ringkasan.textContent = 'Belum ada foto yang dipilih. Tekan kotak di atas untuk memilih foto.';
                kotak.focus();
                return;
            }

            var antrean = dipilih.slice(0, Math.max(0, sisa));
            var lebih = dipilih.slice(antrean.length);
            var masuk = 0;
            var ditolak = 0;
            var urut = 0;

            berjalan = true;
            tombol.disabled = true;
            formulir.setAttribute('aria-busy', 'true');
            wadah.classList.remove('hidden');
            muatUlang.classList.add('hidden');
            daftar.innerHTML = '';
            batang.style.width = '0%';

            var catat = antrean.map(function (b) { return baris(b.name); });
            lebih.forEach(function (b) {
                baris(b.name).selesai(false, b.name + ': tidak masuk karena album sudah penuh.');
                ditolak++;
            });

            // `bagian`: bagian foto yang sedang dikirim yang sudah terkirim (0–1).
            var perbaruiStatus = function (bagian) {
                var total = antrean.length;
                var jalan = urut < total ? (bagian || 0) : 0;
                batang.style.width = (total === 0 ? 100 : Math.round(((urut + jalan) / total) * 100)) + '%';
                var teks = urut < total
                    ? 'Mengunggah ' + (urut + 1) + ' dari ' + total + ' foto…'
                    : masuk + ' foto masuk' + (ditolak > 0 ? ', ' + ditolak + ' tidak masuk (lihat yang merah).' : '.');
                // Teks sama tidak ditulis ulang supaya pembaca layar tidak mengulanginya.
                if (status.textContent !== teks) {
                    status.textContent = teks;
                }
            };
            perbaruiStatus();

            var berikut = function () {
                if (urut >= antrean.length) {
                    berjalan = false;
                    tombol.disabled = false;
                    formulir.removeAttribute('aria-busy');
                    perbaruiStatus();
                    sisa -= masuk;
                    dipilih = [];
                    kotak.value = '';
                    ringkasan.textContent = '';
                    if (masuk > 0) {
                        muatUlang.classList.remove('hidden');
                        muatUlang.classList.add('inline-flex');
                    }
                    return;
                }

                var asli = antrean[urut];
                var tanda = catat[urut];
                tanda.ubah(asli.name + (asli.size > batas ? ': mengecilkan…' : ': mengirim…'));

                siapkan(asli).then(function (siap) {
                    tanda.ubah(asli.name + ': mengirim ' + teksUkuran(siap.size) + '…');
                    return kirim(siap, asli.name, function (bagian) {
                        if (bagian === null) {
                            return;
                        }
                        var persen = Math.min(99, Math.round(bagian * 100));
                        tanda.ubah(asli.name + ': mengirim ' + teksUkuran(siap.size) + '… ' + persen + '%');
                        perbaruiStatus(bagian);
                    });
                }).then(function (hasil) {
                    if (hasil.berhasil && hasil.berhasil.length > 0) {
                        masuk++;
                        tanda.selesai(true, asli.name + ': masuk.');
                    } else {
                        ditolak++;
                        tanda.selesai(false, (hasil.gagal && hasil.gagal[0]) || (asli.name + ': tidak masuk. Coba lagi.'));
                    }
                }).catch(function (galat) {
                    ditolak++;
                    tanda.selesai(false, asli.name + ': ' + (galat && galat.message && galat.message.indexOf('Sesi') === 0
                        ? galat.message
                        : 'gagal terkirim. Periksa sambungan internet, lalu unggah lagi.'));
                }).then(function () {
                    urut++;
                    perbaruiStatus();
                    berikut();
                });
            };

            berikut();
        });

        window.addEventListener('beforeunload', function (e) {
            if (berjalan) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    }

    // ---------- Daftar foto ----------
    var daftarFoto = document.querySelector('[data-daftar-foto-admin]');

    if (daftarFoto) {
        var semua = daftarFoto.querySelector('[data-pilih-semua]');
        var centang = function () {
            return Array.prototype.slice.call(daftarFoto.querySelectorAll('[data-pilih-foto]'));
        };

        if (semua) {
            semua.addEventListener('change', function () {
                centang().forEach(function (k) { k.checked = semua.checked; });
            });
            daftarFoto.addEventListener('change', function (e) {
                if (e.target && e.target.hasAttribute('data-pilih-foto')) {
                    var daftarCentang = centang();
                    var jumlah = daftarCentang.filter(function (k) { return k.checked; }).length;
                    semua.checked = jumlah === daftarCentang.length;
                    semua.indeterminate = jumlah > 0 && jumlah < daftarCentang.length;
                }
            });
        }

        var disetujui = null;

        daftarFoto.addEventListener('click', function (e) {
            var tombolTanya = e.target.closest ? e.target.closest('[data-tanya]') : null;
            if (!tombolTanya || tombolTanya === disetujui) {
                return;
            }
            if (tombolTanya.hasAttribute('data-butuh-pilihan') && !centang().some(function (k) { return k.checked; })) {
                e.preventDefault();
                window.alert('Belum ada foto yang dicentang. Centang foto yang ingin dihapus dulu.');
                return;
            }
            if (!window.Konfirmasi) {
                if (!window.confirm(tombolTanya.getAttribute('data-tanya'))) {
                    e.preventDefault();
                }
                return;
            }
            e.preventDefault();
            window.Konfirmasi.tanya(
                tombolTanya.getAttribute('data-tanya-judul') || 'Lanjutkan?',
                tombolTanya.getAttribute('data-tanya'),
                tombolTanya.getAttribute('data-tanya-tombol') || 'Lanjutkan',
                tombolTanya.getAttribute('data-tanya-jenis') || 'bahaya'
            ).then(function (ya) {
                if (!ya) {
                    return;
                }
                disetujui = tombolTanya;
                if (typeof daftarFoto.requestSubmit === 'function') {
                    daftarFoto.requestSubmit(tombolTanya);
                } else {
                    tombolTanya.click();
                }
            });
        });
    }
}());
