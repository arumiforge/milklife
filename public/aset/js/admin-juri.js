/*
 * Lembar juri dan Isian wasit (F13-02, K223): blok heat, penampil foto
 * lembar juri, dan unggah foto yang dikecilkan dulu di ponsel.
 *
 * - Buka semua dan Tutup semua (`[data-tombol-blok]`, tersembunyi tanpa
 *   skrip) untuk semua `details[data-blok-seri]`; heat di alamat (`#seri-2`)
 *   dibuka saat halaman dimuat dan saat alamatnya berubah.
 * - Penampil foto (`dialog[data-penampil-foto]`): gambar kecil
 *   `a[data-foto-juri]` membukanya. Di layar lebar panel di samping tanpa
 *   menutup halaman (`show()`), jadi kartu isian tetap bisa diketik; di ponsel
 *   memenuhi layar (`showModal()`). Sebelumnya/Berikutnya di dalam satu heat
 *   (`data-galeri`, juga tombol panah), Putar, Perbesar, Pindah sisi, Tutup
 *   (juga Esc). Selama panel di samping terbuka, `[data-ruang-penampil]`
 *   diberi `data-panel-foto="kanan|kiri"` supaya isinya bergeser (Isian
 *   wasit). Tanpa skrip tautannya membuka foto di tab baru.
 * - Unggah foto (`form[data-unggah-foto]`): foto JPG, PNG, atau WEBP yang
 *   lebih besar dari 2000 piksel atau 2 MB dikecilkan dulu di peramban
 *   menjadi JPG, supaya cepat terkirim dari jaringan lapangan. Foto yang tidak
 *   bisa dibaca peramban (misalnya HEIC) dikirim apa adanya; server yang
 *   mengubahnya. Setelah terkirim halaman dimuat ulang di heat yang sama
 *   (pesan berhasil atau gagal dari server tampil di sana). Pengiriman
 *   memakai `ProsesBerkas.kirim()` (`proses-berkas.js`, K374): kotak kemajuan
 *   berpersen dengan Batal dan Coba lagi. Tanpa skrip itu dipakai `fetch`;
 *   bila pengiriman gagal, formulir dikirim biasa. Formulir boleh punya dua
 *   kotak berkas (F17-34, `admin/juri/_pilih_foto`): Ambil foto dan Pilih dari galeri;
 *   foto keduanya dikirim bersama, nama foto terpilih ditulis di
 *   `[data-status-unggah]`. Ganti foto (tanpa `multiple`) memakai pilihan
 *   terakhir saja.
 */
(function () {
    'use strict';

    var SISI = 2000;
    var BATAS = 2 * 1024 * 1024;
    var MUTU = 0.85;
    var lebar = window.matchMedia('(min-width: 1024px)');

    // Blok heat ------------------------------------------------------------
    var blok = Array.prototype.slice.call(document.querySelectorAll('details[data-blok-seri]'));
    var tombolBlok = document.querySelector('[data-tombol-blok]');

    if (tombolBlok && blok.length > 1) {
        tombolBlok.hidden = false;
        tombolBlok.querySelector('[data-buka-semua]').addEventListener('click', function () {
            blok.forEach(function (d) { d.open = true; });
        });
        tombolBlok.querySelector('[data-tutup-semua]').addEventListener('click', function () {
            blok.forEach(function (d) { d.open = false; });
        });
    }

    function bukaDariAlamat() {
        if (!/^#seri-\d+$/.test(window.location.hash)) {
            return;
        }
        var sasaran = document.getElementById(window.location.hash.slice(1));
        if (sasaran && sasaran.matches('details[data-blok-seri]')) {
            sasaran.open = true;
            sasaran.scrollIntoView({ block: 'start' });
        }
    }

    bukaDariAlamat();
    window.addEventListener('hashchange', bukaDariAlamat);

    // Penampil foto --------------------------------------------------------
    var penampil = document.querySelector('dialog[data-penampil-foto]');

    if (penampil && typeof penampil.show === 'function') {
        var gambar = penampil.querySelector('[data-penampil-gambar]');
        var wadah = penampil.querySelector('[data-penampil-wadah]');
        var judul = penampil.querySelector('[data-penampil-judul]');
        var tautan = penampil.querySelector('[data-penampil-tautan]');
        var tombolBesar = penampil.querySelector('[data-penampil="besar"]');
        var sebelum = penampil.querySelector('[data-penampil="sebelum"]');
        var berikut = penampil.querySelector('[data-penampil="berikut"]');
        var ruang = document.querySelector('[data-ruang-penampil]');
        var daftar = [];
        var posisi = 0;
        var asal = null;

        // Panel di samping (layar lebar): isi halaman bergeser supaya kartu tidak tertutup.
        var aturRuang = function () {
            if (ruang) {
                ruang.setAttribute('data-panel-foto', penampil.open && lebar.matches ? penampil.getAttribute('data-sisi') : 'tutup');
            }
        };

        var tampilkan = function (i) {
            posisi = (i + daftar.length) % daftar.length;
            var a = daftar[posisi];
            gambar.src = a.href;
            gambar.alt = a.getAttribute('data-judul') || '';
            gambar.setAttribute('data-putar', '0');
            wadah.setAttribute('data-besar', 'tidak');
            wadah.scrollTop = 0;
            wadah.scrollLeft = 0;
            tombolBesar.setAttribute('aria-pressed', 'false');
            judul.textContent = a.getAttribute('data-judul') || 'Foto lembar juri';
            tautan.href = a.href;
            sebelum.hidden = daftar.length < 2;
            berikut.hidden = daftar.length < 2;
        };

        var buka = function (a) {
            var galeri = a.getAttribute('data-galeri');
            daftar = Array.prototype.slice.call(document.querySelectorAll('a[data-foto-juri]')).filter(function (x) {
                return x.getAttribute('data-galeri') === galeri;
            });
            asal = a;
            tampilkan(Math.max(0, daftar.indexOf(a)));
            if (penampil.open) {
                return;
            }
            if (lebar.matches) {
                penampil.show();
            } else {
                penampil.showModal();
            }
            aturRuang();
            penampil.querySelector('[data-penampil="tutup"]').focus();
        };

        var tutup = function () {
            if (!penampil.open) {
                return;
            }
            penampil.close();
        };

        penampil.addEventListener('close', function () {
            gambar.src = 'data:,';
            aturRuang();
            if (asal && document.contains(asal)) {
                asal.focus();
            }
        });

        document.addEventListener('click', function (e) {
            var a = e.target.closest('a[data-foto-juri]');
            if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) {
                return;
            }
            e.preventDefault();
            buka(a);
        });

        penampil.addEventListener('click', function (e) {
            var tombol = e.target.closest('[data-penampil]');
            if (!tombol) {
                return;
            }
            var aksi = tombol.getAttribute('data-penampil');
            if (aksi === 'tutup') {
                tutup();
            } else if (aksi === 'sebelum') {
                tampilkan(posisi - 1);
            } else if (aksi === 'berikut') {
                tampilkan(posisi + 1);
            } else if (aksi === 'putar') {
                gambar.setAttribute('data-putar', String((parseInt(gambar.getAttribute('data-putar'), 10) + 90) % 360));
            } else if (aksi === 'besar') {
                var besar = wadah.getAttribute('data-besar') !== 'ya';
                wadah.setAttribute('data-besar', besar ? 'ya' : 'tidak');
                tombol.setAttribute('aria-pressed', besar ? 'true' : 'false');
            } else if (aksi === 'sisi') {
                penampil.setAttribute('data-sisi', penampil.getAttribute('data-sisi') === 'kiri' ? 'kanan' : 'kiri');
                aturRuang();
            }
        });

        // Panel samping (`show()`) tidak ditutup Esc oleh peramban.
        document.addEventListener('keydown', function (e) {
            if (!penampil.open) {
                return;
            }
            var mengetik = e.target.closest('input, select, textarea, [contenteditable]');
            if (e.key === 'Escape' && (!mengetik || penampil.contains(e.target))) {
                e.preventDefault();
                tutup();
            } else if (!mengetik && daftar.length > 1 && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) {
                e.preventDefault();
                tampilkan(posisi + (e.key === 'ArrowLeft' ? -1 : 1));
            }
        });

        // Ponsel diputar ke layar lebar atau sebaliknya: buka lagi dengan cara yang cocok.
        lebar.addEventListener('change', function () {
            if (penampil.open) {
                var i = posisi;
                penampil.close();
                if (lebar.matches) {
                    penampil.show();
                } else {
                    penampil.showModal();
                }
                tampilkan(i);
                aturRuang();
            }
        });
    }

    // Unggah foto ----------------------------------------------------------
    var bisaKecilkan = typeof window.fetch === 'function' && typeof window.FormData === 'function'
        && typeof HTMLCanvasElement !== 'undefined' && typeof HTMLCanvasElement.prototype.toBlob === 'function';

    function bacaGambar(berkas) {
        return new Promise(function (selesai, gagal) {
            var url = URL.createObjectURL(berkas);
            var img = new Image();
            img.onload = function () {
                selesai({ img: img, url: url });
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                gagal(new Error('tidak terbaca'));
            };
            img.src = url;
        });
    }

    // Kecilkan satu foto; foto kecil, bukan gambar, atau tidak terbaca dikirim apa adanya.
    function kecilkan(berkas) {
        if (!/^image\/(jpeg|png|webp)$/.test(berkas.type)) {
            return Promise.resolve(berkas);
        }
        return bacaGambar(berkas).then(function (hasil) {
            var img = hasil.img;
            var sisi = Math.max(img.naturalWidth, img.naturalHeight);
            if (sisi <= SISI && berkas.size <= BATAS) {
                URL.revokeObjectURL(hasil.url);
                return berkas;
            }
            var skala = Math.min(1, SISI / sisi);
            var kanvas = document.createElement('canvas');
            kanvas.width = Math.max(1, Math.round(img.naturalWidth * skala));
            kanvas.height = Math.max(1, Math.round(img.naturalHeight * skala));
            var konteks = kanvas.getContext('2d');
            konteks.fillStyle = '#fff';
            konteks.fillRect(0, 0, kanvas.width, kanvas.height);
            konteks.drawImage(img, 0, 0, kanvas.width, kanvas.height);
            URL.revokeObjectURL(hasil.url);
            return new Promise(function (selesai) {
                kanvas.toBlob(function (blob) {
                    if (!blob || blob.size >= berkas.size) {
                        selesai(berkas);
                        return;
                    }
                    var nama = berkas.name.replace(/\.[^.]*$/, '') + '.jpg';
                    try {
                        selesai(new File([blob], nama, { type: 'image/jpeg' }));
                    } catch (e) {
                        blob.name = nama;
                        selesai(blob);
                    }
                }, 'image/jpeg', MUTU);
            });
        }, function () {
            return berkas;
        });
    }

    function alamatKembali(form) {
        var seri = form.querySelector('input[name="seri"]');
        var nilai = seri ? seri.value : (form.closest('details[data-blok-seri]') || { getAttribute: function () { return ''; } }).getAttribute('data-blok-seri');
        var alamat = window.location.pathname;
        // Saringan daftar (`kembali`, F15-34) ikut supaya Kembali ke daftar tetap tersaring.
        var kembali = new URLSearchParams(window.location.search).get('kembali');
        var ekor = kembali ? 'kembali=' + encodeURIComponent(kembali) : '';
        if (nilai === '' || nilai === null) {
            return alamat + (ekor ? '?' + ekor : '');
        }
        return alamat + '?seri=' + nilai + (ekor ? '&' + ekor : '') + '#seri-' + nilai;
    }

    document.querySelectorAll('form[data-unggah-foto]').forEach(function (form) {
        // Dua kotak berkas (F17-34): Ambil foto (kamera) dan Pilih dari galeri.
        var masukan = Array.prototype.slice.call(form.querySelectorAll('input[type="file"]'));
        var status = form.querySelector('[data-status-unggah]');
        var tombol = form.querySelector('button[type="submit"]');
        var kirimBiasa = false;

        var tulis = function (teks) {
            if (status) {
                status.textContent = teks;
            }
        };

        var terpilih = function () {
            var daftar = [];
            masukan.forEach(function (m) {
                Array.prototype.forEach.call(m.files || [], function (b) {
                    daftar.push({ nama: m.name, berkas: b });
                });
            });
            return daftar;
        };

        masukan.forEach(function (m) {
            m.addEventListener('change', function () {
                // Ganti foto hanya satu berkas: pilihan terakhir yang dipakai.
                if (!masukan.some(function (lain) { return lain.multiple; }) && m.files && m.files.length > 0) {
                    masukan.forEach(function (lain) {
                        if (lain !== m) {
                            lain.value = '';
                        }
                    });
                }
                var daftar = terpilih();
                tulis(daftar.length === 0 ? '' : daftar.length + ' foto dipilih: ' + daftar.map(function (d) { return d.berkas.name; }).join(', ') + '. Tekan ' + (tombol ? tombol.textContent.trim() : 'kirim') + '.');
            });
        });

        form.addEventListener('submit', function (e) {
            // Berkas di atas batas sudah ditolak saat dipilih (konfirmasi.js, `setCustomValidity`).
            var daftar = terpilih();
            if (kirimBiasa || e.defaultPrevented) {
                return;
            }
            if (daftar.length === 0) {
                e.preventDefault();
                tulis('Belum ada foto yang dipilih. Tekan Ambil foto atau Pilih dari galeri dulu.');
                return;
            }
            if (!bisaKecilkan) {
                return;
            }
            e.preventDefault();
            if (tombol) {
                tombol.disabled = true;
            }
            tulis(daftar.length > 1 ? 'Menyiapkan ' + daftar.length + ' foto…' : 'Menyiapkan foto…');

            Promise.all(daftar.map(function (d) { return kecilkan(d.berkas); })).then(function (siap) {
                var data = new FormData(form);
                masukan.forEach(function (m) {
                    data.delete(m.name);
                });
                siap.forEach(function (b, i) {
                    data.append(daftar[i].nama, b, b.name || 'foto.jpg');
                });
                tulis('Mengunggah…');
                if (window.ProsesBerkas) {
                    // Kotak kemajuan berpersen (K374); setelah terkirim heat yang sama dibuka lagi.
                    return window.ProsesBerkas.kirim(form, data, {
                        judul: siap.length > 1 ? siap.length + ' foto lembar juri' : 'Foto lembar juri',
                        tujuan: alamatKembali(form)
                    }).then(function () {
                        tulis('Terkirim. Memuat ulang…');
                        return null;
                    }, function () {
                        // Dibatalkan atau ditutup: formulir bisa dipakai lagi.
                        tulis('Unggahan dibatalkan. Tekan ' + (tombol ? tombol.textContent.trim() : 'kirim') + ' untuk mengirim lagi.');
                        if (tombol) {
                            tombol.disabled = false;
                        }
                        return null;
                    });
                }
                // `manual`: pesan dari server tetap untuk halaman yang dimuat berikutnya.
                return fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin', redirect: 'manual' });
            }).then(function (jawaban) {
                if (jawaban === null) {
                    return;
                }
                if (jawaban.type === 'opaqueredirect' || (jawaban.status >= 300 && jawaban.status < 400) || jawaban.ok) {
                    tulis('Terkirim. Memuat ulang…');
                    window.history.replaceState(null, '', alamatKembali(form));
                    window.location.reload();
                    return;
                }
                throw new Error('status ' + jawaban.status);
            }).catch(function () {
                tulis('Mengirim ulang dengan cara biasa…');
                kirimBiasa = true;
                if (tombol) {
                    tombol.disabled = false;
                }
                form.submit();
            });
        });
    });
}());
