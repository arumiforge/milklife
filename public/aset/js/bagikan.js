/*
 * Panel Bagikan halaman publik (F13-10, K230), markah di
 * `app/Views/tata_letak/_bagikan_publik.php`.
 *
 * - Tombol `[data-buka-bagikan]` (menu bawah ponsel, bilah atas layar lebar)
 *   membuka panel memakai Modal Flowbite (cadangan: kelas `hidden`/`flex`).
 *   Fokus pindah ke tombol tutup dan kembali ke tombol pembuka saat ditutup;
 *   Esc dan ketuk latar menutup panel (Flowbite); Tab berputar di dalam panel.
 * - "Bagikan lewat aplikasi" (`[data-bagikan-aplikasi]`) hanya tampil bila
 *   `navigator.share` ada; memanggilnya dengan judul dan alamat halaman.
 *   Pembatalan oleh pengunjung (AbortError) didiamkan.
 * - "Salin tautan" menyalin alamat (`navigator.clipboard`, cadangan
 *   `document.execCommand('copy')` dari isian), lalu menulis "Tautan disalin"
 *   di `[data-bagikan-pesan]` (`role="status"`).
 * - Halaman yang mengganti alamatnya tanpa memuat ulang (saringan Peserta,
 *   chip Hasil dan Klasemen, F15-41): saat panel dibuka, alamat, tautan
 *   aplikasi, isian, dan kode QR mengikuti jalur peramban sekarang (tanpa
 *   kueri dan pagar, K230), selama panel memang berisi halaman ini.
 */
(function () {
    'use strict';

    var el = document.querySelector('[data-jendela-bagikan]');

    if (!el) {
        return;
    }

    var judul = el.getAttribute('data-judul') || document.title;
    var alamat = el.getAttribute('data-alamat') || window.location.href;
    var isian = el.querySelector('[data-bagikan-alamat]');
    var pesan = el.querySelector('[data-bagikan-pesan]');
    var tombolAplikasi = el.querySelector('[data-bagikan-aplikasi]');
    var bisaBagikan = typeof navigator.share === 'function';
    var modal = null;
    var pemicu = null;
    var pesanTimer = null;
    var jalurAwal = window.location.pathname;
    var alamatAwal = alamat;
    var gambarQr = el.querySelector('[data-bagikan-gambar-qr]');
    var unduhQr = el.querySelector('[data-unduh-qr]');
    var qrAwal = gambarQr ? /[?&]alamat=([^&]*)/.exec(gambarQr.getAttribute('src') || '') : null;
    // Panel berisi halaman ini (bukan halaman lain, misalnya bukti yang dibagikan sebagai Cek Pendaftaran).
    var halamanIni = alamatAwal.slice(-jalurAwal.length) === jalurAwal
        && (!qrAwal || jalurAwal.slice(-decodeURIComponent(qrAwal[1]).length) === decodeURIComponent(qrAwal[1]));

    /** Ikuti jalur peramban sekarang bila halaman menggantinya lewat History API. */
    function ikutiJalur() {
        var jalur = window.location.pathname;
        var lama = alamat;

        if (!halamanIni || !/^(\/[A-Za-z0-9_.-]+)+\/?$/.test(jalur)) {
            return;
        }

        alamat = alamatAwal.slice(0, alamatAwal.length - jalurAwal.length) + jalur;

        if (alamat === lama) {
            return;
        }

        Array.prototype.forEach.call(el.querySelectorAll('[data-bagikan-ke]'), function (a) {
            a.setAttribute('href', a.getAttribute('href').split(encodeURIComponent(lama)).join(encodeURIComponent(alamat)));
        });

        if (isian) {
            isian.value = alamat;
        }

        if (gambarQr && qrAwal) {
            // Awalan situs (subfolder, index.php) yang tidak ikut jalur kode QR.
            var awalan = jalurAwal.slice(0, jalurAwal.length - decodeURIComponent(qrAwal[1]).length);
            var jalurQr = jalur.indexOf(awalan) === 0 ? jalur.slice(awalan.length) : jalur;
            var src = (gambarQr.getAttribute('src') || '').replace(/([?&]alamat=)[^&]*/, '$1' + encodeURIComponent(jalurQr));
            var nama = jalurQr.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');

            gambarQr.setAttribute('src', src);
            gambarQr.setAttribute('alt', 'Kode QR menuju ' + alamat);

            if (unduhQr) {
                unduhQr.setAttribute('href', src);
                unduhQr.setAttribute('download', 'kode-qr-' + (nama === '' ? 'beranda' : nama) + '.png');
            }
        }
    }

    function tampilPesan(teks) {
        if (!pesan) {
            return;
        }

        pesan.textContent = teks;
        window.clearTimeout(pesanTimer);
        pesanTimer = window.setTimeout(function () {
            pesan.textContent = '';
        }, 5000);
    }

    function tutupLaci() {
        var tutup = document.querySelector('[data-laci-publik][data-terbuka] [data-tutup-laci]');

        if (tutup) {
            tutup.click();
        }
    }

    function buka(tombol) {
        ikutiJalur();
        tutupLaci();
        pemicu = tombol || null;

        if (pesan) {
            pesan.textContent = '';
        }

        if (typeof window.Modal === 'function') {
            modal = modal || new window.Modal(el, {
                backdrop: 'dynamic',
                closable: true,
                onHide: function () {
                    if (pemicu && pemicu.offsetParent !== null) {
                        pemicu.focus();
                    }

                    pemicu = null;
                }
            });
            modal.show();
        } else {
            el.classList.remove('hidden');
            el.classList.add('flex');
            el.removeAttribute('aria-hidden');
        }

        var tutup = el.querySelector('[data-tutup-bagikan]');

        if (tutup) {
            tutup.focus({ focusVisible: false });
        }
    }

    function tutup() {
        if (modal) {
            modal.hide();
            return;
        }

        el.classList.add('hidden');
        el.classList.remove('flex');
        el.setAttribute('aria-hidden', 'true');

        if (pemicu) {
            pemicu.focus();
            pemicu = null;
        }
    }

    function salinCadangan() {
        if (!isian) {
            return false;
        }

        isian.focus();
        isian.select();

        try {
            return document.execCommand('copy');
        } catch (e) {
            return false;
        }
    }

    function salin() {
        function berhasil() {
            tampilPesan('Tautan disalin. Tempel di pesan atau unggahan Anda.');
        }

        function gagal() {
            if (salinCadangan()) {
                berhasil();
            } else {
                tampilPesan('Tautan belum tersalin. Tekan lama tautan di atas, lalu pilih Salin.');
            }
        }

        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(alamat).then(berhasil, gagal);
        } else {
            gagal();
        }
    }

    Array.prototype.forEach.call(document.querySelectorAll('[data-buka-bagikan]'), function (tombol) {
        tombol.addEventListener('click', function () {
            buka(tombol);
        });
    });

    Array.prototype.forEach.call(el.querySelectorAll('[data-tutup-bagikan]'), function (tombol) {
        tombol.addEventListener('click', tutup);
    });

    // Fokus tetap di dalam panel selama terbuka.
    el.addEventListener('keydown', function (e) {
        if (e.key !== 'Tab' || el.classList.contains('hidden')) {
            return;
        }

        var bisaFokus = Array.prototype.filter.call(
            el.querySelectorAll('a[href], button, input, [tabindex]:not([tabindex="-1"])'),
            function (n) { return !n.hidden && !n.disabled && n.offsetParent !== null; }
        );

        if (bisaFokus.length === 0) {
            return;
        }

        var awal = bisaFokus[0];
        var akhir = bisaFokus[bisaFokus.length - 1];

        if (e.shiftKey && document.activeElement === awal) {
            e.preventDefault();
            akhir.focus();
        } else if (!e.shiftKey && document.activeElement === akhir) {
            e.preventDefault();
            awal.focus();
        }
    });

    var salinTombol = el.querySelector('[data-salin-tautan]');

    if (salinTombol) {
        salinTombol.addEventListener('click', salin);
    }

    if (isian) {
        isian.addEventListener('focus', function () {
            isian.select();
        });
    }

    // Bagikan bawaan HP (WhatsApp, Instagram, dan aplikasi lain).
    if (tombolAplikasi && bisaBagikan) {
        tombolAplikasi.hidden = false;
        tombolAplikasi.addEventListener('click', function () {
            navigator.share({ title: judul, url: alamat }).catch(function (galat) {
                if (!galat || galat.name !== 'AbortError') {
                    tampilPesan('Bagikan lewat aplikasi belum berhasil. Pilih salah satu tautan di bawah atau salin tautan.');
                }
            });
        });
    }

    var igAplikasi = el.querySelector('[data-instagram-aplikasi]');
    var igLain = el.querySelector('[data-instagram-lain]');

    if (igAplikasi && igLain && bisaBagikan) {
        igAplikasi.hidden = false;
        igLain.hidden = true;
    }
})();
