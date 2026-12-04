/*
 * Penampil foto album Galeri di dalam halaman (F15-01, K267), markah di
 * `app/Views/galeri/album.php`, data foto di `#data-galeri`.
 *
 * - Tombol sebelumnya/berikutnya, daftar pratinjau di kanan (ponsel: di
 *   bawah), panah kiri/kanan di papan ketik, dan geser di layar sentuh
 *   mengganti foto tanpa memuat ulang halaman. Alamat halaman ikut diganti
 *   (`history.replaceState`) supaya tautan yang disalin menunjuk foto itu.
 * - Foto baru ditampilkan setelah termuat; foto sebelum dan sesudahnya dimuat
 *   lebih dulu di latar.
 * - Putar otomatis (`[data-putar]`) berganti foto tiap `JEDA` milidetik dan
 *   berhenti saat tab tidak terlihat; selama berputar nomor foto tidak
 *   dibacakan pembaca layar. Tidak berputar sendiri saat halaman dibuka.
 * - Layar penuh (`[data-layar-penuh]`) memakai Fullscreen API bila ada,
 *   selain itu (misalnya iPhone) penampil dibentangkan menutupi layar
 *   (`data-layar-penuh` di penampil, gaya di blok F15-01 `masukan.css`).
 *   Esc atau tombol yang sama menutupnya.
 * - Bagikan (`[data-bagikan-foto]`) memakai `navigator.share`, cadangan
 *   salin tautan foto.
 * Tanpa skrip ini semua tombol dan pratinjau tetap tautan biasa.
 */
(function () {
    'use strict';

    var JEDA = 4000;
    var akar = document.querySelector('[data-penampil-galeri]');
    var sumber = document.getElementById('data-galeri');

    if (!akar || !sumber) {
        return;
    }

    var data;
    try {
        data = JSON.parse(sumber.textContent || '{}');
    } catch (e) {
        return;
    }

    var foto = data.foto || [];
    var total = foto.length;
    var indeks = data.indeks || 0;

    if (total === 0) {
        return;
    }

    var gambar = akar.querySelector('[data-foto-besar]');
    var panggung = akar.querySelector('[data-panggung]');
    var tombolSebelum = akar.querySelector('[data-sebelumnya]');
    var tombolSesudah = akar.querySelector('[data-berikutnya]');
    var keterangan = akar.querySelector('[data-keterangan-foto]');
    var hitungan = akar.querySelector('[data-hitungan]');
    var nomor = akar.querySelector('[data-nomor-foto]');
    var unduh = akar.querySelector('[data-unduh-foto]');
    var daftar = akar.querySelector('[data-daftar-pratinjau]');
    var pratinjau = Array.prototype.slice.call(akar.querySelectorAll('[data-pratinjau]'));
    var tombolPutar = akar.querySelector('[data-putar]');
    var tombolLayar = akar.querySelector('[data-layar-penuh]');
    var tombolBagikan = akar.querySelector('[data-bagikan-foto]');
    var pesan = akar.querySelector('[data-pesan-penampil]');
    var judulDasar = document.title.replace(/ – Foto \d+/, '');
    var lebarBesar = 1600;
    var lebarKecil = 480;
    var giliran = 0;
    var pemutar = null;
    var layarPenuh = false;

    function f(i) {
        return foto[(i + total) % total];
    }

    function teksAlt(i) {
        var satu = f(i);
        return satu.keterangan || ('Foto ' + (((i + total) % total) + 1) + ' dari ' + total + ', ' + data.judul);
    }

    function muatDulu(i) {
        var g = new Image();
        g.decoding = 'async';
        g.src = f(i).besar;
    }

    function gulirPratinjau(el) {
        if (!daftar || !el) {
            return;
        }
        var kotak = daftar.getBoundingClientRect();
        var b = el.getBoundingClientRect();
        if (daftar.scrollHeight > daftar.clientHeight + 1) {
            daftar.scrollTop += (b.top - kotak.top) - (kotak.height - b.height) / 2;
        }
        if (daftar.scrollWidth > daftar.clientWidth + 1) {
            daftar.scrollLeft += (b.left - kotak.left) - (kotak.width - b.width) / 2;
        }
    }

    function tampil(i) {
        i = (i + total) % total;
        if (i === indeks) {
            return;
        }
        indeks = i;
        var satu = foto[i];
        var urutan = ++giliran;
        var baru = new Image();

        gambar.style.opacity = '0.35';
        baru.decoding = 'async';
        baru.onload = baru.onerror = function () {
            if (urutan !== giliran) {
                return;
            }
            gambar.removeAttribute('srcset');
            gambar.src = satu.besar;
            gambar.setAttribute('srcset', satu.kecil + ' ' + lebarKecil + 'w, ' + satu.besar + ' ' + lebarBesar + 'w');
            gambar.width = satu.lebar;
            gambar.height = satu.tinggi;
            gambar.alt = teksAlt(i);
            gambar.style.opacity = '';
        };
        baru.src = satu.besar;

        keterangan.textContent = satu.keterangan;
        keterangan.hidden = satu.keterangan === '';
        hitungan.textContent = (i + 1) + ' / ' + total;
        nomor.textContent = 'Foto ' + (i + 1) + ' dari ' + total;
        unduh.href = satu.unduh;
        if (tombolSebelum) {
            tombolSebelum.href = f(i - 1).alamat;
            tombolSesudah.href = f(i + 1).alamat;
        }

        pratinjau.forEach(function (el, n) {
            if (n === i) {
                el.setAttribute('aria-current', 'true');
            } else {
                el.removeAttribute('aria-current');
            }
        });
        gulirPratinjau(pratinjau[i]);

        try {
            window.history.replaceState(null, '', satu.alamat);
        } catch (e) { /* alamat tetap */ }
        var pisah = judulDasar.lastIndexOf(' – Galeri');
        document.title = pisah === -1 ? judulDasar : judulDasar.slice(0, pisah) + ' – Foto ' + (i + 1) + judulDasar.slice(pisah);

        muatDulu(i + 1);
        muatDulu(i - 1);
    }

    // ---------- Sebelumnya, berikutnya, pratinjau ----------
    function geser(langkah) {
        tampil(indeks + langkah);
        if (pemutar !== null) {
            mulaiPutar(); // hitung ulang jeda setelah pengunjung memilih sendiri
        }
    }

    if (tombolSebelum) {
        tombolSebelum.addEventListener('click', function (e) {
            e.preventDefault();
            geser(-1);
        });
        tombolSesudah.addEventListener('click', function (e) {
            e.preventDefault();
            geser(1);
        });
    }

    pratinjau.forEach(function (el, n) {
        el.addEventListener('click', function (e) {
            if (e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1) {
                return;
            }
            e.preventDefault();
            tampil(n);
            if (pemutar !== null) {
                mulaiPutar();
            }
        });
    });

    // Laci menu, jendela bagikan, asisten, dan konfirmasi tetap ada di halaman
    // saat tertutup (disembunyikan dengan `hidden`, `invisible`, atau
    // `aria-hidden`), jadi yang dihitung hanya jendela yang benar-benar tampil.
    function adaJendelaTerbuka() {
        return Array.prototype.some.call(document.querySelectorAll('[role="dialog"][aria-modal="true"]'), function (d) {
            return d.getAttribute('aria-hidden') !== 'true' && d.offsetWidth > 0 && window.getComputedStyle(d).visibility !== 'hidden';
        });
    }

    document.addEventListener('keydown', function (e) {
        var sasaran = e.target;
        var nama = sasaran && sasaran.tagName ? sasaran.tagName.toLowerCase() : '';
        if (e.altKey || e.ctrlKey || e.metaKey || nama === 'input' || nama === 'textarea' || nama === 'select' || (sasaran && sasaran.isContentEditable)) {
            return;
        }
        if (document.body.hasAttribute('data-jendela-terbuka') || adaJendelaTerbuka()) {
            return;
        }
        if (e.key === 'ArrowLeft') {
            e.preventDefault();
            geser(-1);
        } else if (e.key === 'ArrowRight') {
            e.preventDefault();
            geser(1);
        } else if (e.key === 'Escape' && layarPenuh) {
            e.preventDefault();
            keluarLayarPenuh();
        }
    });

    // Geser di layar sentuh.
    var awalX = null;
    var awalY = 0;
    panggung.addEventListener('touchstart', function (e) {
        if (e.touches.length !== 1) {
            awalX = null;
            return;
        }
        awalX = e.touches[0].clientX;
        awalY = e.touches[0].clientY;
    }, { passive: true });
    panggung.addEventListener('touchend', function (e) {
        if (awalX === null || !e.changedTouches.length) {
            return;
        }
        var dx = e.changedTouches[0].clientX - awalX;
        var dy = e.changedTouches[0].clientY - awalY;
        awalX = null;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) {
            geser(dx < 0 ? 1 : -1);
        }
    }, { passive: true });

    // ---------- Putar otomatis ----------
    function aturTombolPutar(jalan) {
        tombolPutar.setAttribute('aria-pressed', jalan ? 'true' : 'false');
        tombolPutar.querySelector('[data-ikon-putar]').hidden = jalan;
        tombolPutar.querySelector('[data-ikon-jeda]').hidden = !jalan;
        tombolPutar.querySelector('[data-label-putar]').textContent = jalan ? 'Jeda putar otomatis' : 'Putar otomatis';
        tombolPutar.title = jalan ? 'Jeda' : 'Putar otomatis';
        nomor.setAttribute('aria-live', jalan ? 'off' : 'polite');
    }

    function mulaiPutar() {
        hentikanPutar(true);
        pemutar = window.setInterval(function () {
            if (!document.hidden) {
                tampil(indeks + 1);
            }
        }, JEDA);
        aturTombolPutar(true);
    }

    function hentikanPutar(diam) {
        if (pemutar !== null) {
            window.clearInterval(pemutar);
            pemutar = null;
        }
        if (!diam) {
            aturTombolPutar(false);
        }
    }

    if (tombolPutar && total > 1) {
        tombolPutar.hidden = false;
        aturTombolPutar(false);
        tombolPutar.addEventListener('click', function () {
            if (pemutar === null) {
                mulaiPutar();
                tampil(indeks + 1);
            } else {
                hentikanPutar(false);
            }
        });
    }

    // ---------- Layar penuh ----------
    var bisaApi = typeof akar.requestFullscreen === 'function' && document.fullscreenEnabled !== false;

    function aturLayar(penuh) {
        layarPenuh = penuh;
        if (penuh) {
            akar.setAttribute('data-layar-penuh', '');
            document.documentElement.classList.add('galeri-layar-penuh');
        } else {
            akar.removeAttribute('data-layar-penuh');
            document.documentElement.classList.remove('galeri-layar-penuh');
        }
        tombolLayar.setAttribute('aria-pressed', penuh ? 'true' : 'false');
        tombolLayar.querySelector('[data-ikon-perbesar]').hidden = penuh;
        tombolLayar.querySelector('[data-ikon-perkecil]').hidden = !penuh;
        tombolLayar.querySelector('[data-label-layar]').textContent = penuh ? 'Keluar dari layar penuh' : 'Layar penuh';
        tombolLayar.title = penuh ? 'Keluar dari layar penuh (Esc)' : 'Layar penuh';
        gulirPratinjau(pratinjau[indeks]);
    }

    function masukLayarPenuh() {
        aturLayar(true);
        if (bisaApi) {
            akar.requestFullscreen().catch(function () { /* tetap dibentangkan dengan gaya */ });
        }
        akar.focus({ preventScroll: true });
    }

    function keluarLayarPenuh() {
        if (bisaApi && document.fullscreenElement === akar) {
            document.exitFullscreen().catch(function () {});
        }
        aturLayar(false);
        tombolLayar.focus({ preventScroll: true });
    }

    if (tombolLayar) {
        tombolLayar.hidden = false;
        tombolLayar.addEventListener('click', function () {
            if (layarPenuh) {
                keluarLayarPenuh();
            } else {
                masukLayarPenuh();
            }
        });
        document.addEventListener('fullscreenchange', function () {
            if (!document.fullscreenElement && layarPenuh) {
                aturLayar(false); // ditutup dengan Esc oleh peramban
            }
        });
    }

    // ---------- Bagikan ----------
    function beriPesan(teks) {
        if (pesan) {
            pesan.textContent = '';
            window.setTimeout(function () {
                pesan.textContent = teks;
            }, 50);
        }
        if (tombolBagikan) {
            tombolBagikan.title = teks;
        }
    }

    if (tombolBagikan && (typeof navigator.share === 'function' || (navigator.clipboard && window.isSecureContext))) {
        tombolBagikan.hidden = false;
        tombolBagikan.addEventListener('click', function () {
            var satu = foto[indeks];
            var judul = data.judul + ' – Foto ' + (indeks + 1);
            if (typeof navigator.share === 'function') {
                navigator.share({ title: judul, text: satu.keterangan || judul, url: satu.alamat }).catch(function () {});
                return;
            }
            navigator.clipboard.writeText(satu.alamat).then(function () {
                beriPesan('Tautan foto disalin.');
            }, function () {
                beriPesan('Tautan foto tidak bisa disalin. Salin dari kotak alamat peramban.');
            });
        });
    }

    gulirPratinjau(pratinjau[indeks]);
    muatDulu(indeks + 1);
    muatDulu(indeks - 1);
}());
