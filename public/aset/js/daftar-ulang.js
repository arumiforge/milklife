/*
 * Halaman Daftar ulang (F8-03, F12-01; K195).
 *
 * 1. Kamera: tombol #tombol-pindai membuka lapisan #lapisan-kamera. Kode QR
 *    dibaca `BarcodeDetector` bawaan peramban bila ada, selain itu pustaka
 *    jsQR yang disimpan lokal (alamatnya di `data-jsqr`, dimuat sekali lewat
 *    <script src>, tanpa CDN). Begitu terbaca: bunyi dan getar singkat,
 *    kamera ditutup, isi kode QR dimasukkan ke #isian-id, formulir dikirim.
 * 2. Alat pindai USB/Bluetooth bekerja seperti papan ketik: mengetik isi
 *    kode QR lalu Enter, jadi formulir terkirim sendiri. Di perangkat
 *    bertetikus (bukan layar sentuh) isian langsung siap saat halaman dibuka.
 *    Ketikan yang jatuh di luar kotak isian dialihkan ke #isian-id; hasil
 *    pindai yang terketik di kotak lain (misalnya Nama ofisial) lalu Enter
 *    dipindah ke pencarian. Alamat bukti lengkap yang berhenti diketik tanpa
 *    Enter juga dikirim setelah jeda singkat.
 * 3. Ketik ID atau nama sekolah (paling sedikit 3 huruf, F15-35) lalu
 *    Cari: formulir biasa. Bila sekolahnya cocok lebih dari satu
 *    pendaftaran, server menampilkan daftar pilihan.
 *
 * Server yang mengambil ID dari isi kode QR (`KodeDaftarUlang`). Skrip hanya
 * mengubah atribut `hidden`, tidak bergantung pada kelas tampilan.
 */
(function () {
    'use strict';

    var formulir = document.getElementById('formulir-cari');
    var isian = document.getElementById('isian-id');

    if (!formulir || !isian) {
        return;
    }

    var pemindai = document.getElementById('pemindai');
    var tanpa = document.getElementById('tanpa-pemindai');
    var lapisan = document.getElementById('lapisan-kamera');
    var tombol = document.getElementById('tombol-pindai');
    var tombolTutup = document.getElementById('tombol-berhenti');
    var video = document.getElementById('video-pindai');
    var status = document.getElementById('status-pindai');
    var POLA_BUKTI = /\/bukti\/[0-9a-f]{24}\/MAC[0-9A-Z]{1,17}\s*$/i;
    var terkirim = false;

    // ---------- Bunyi dan getar ----------

    function bunyi() {
        try {
            var Konteks = window.AudioContext || window.webkitAudioContext;

            if (Konteks) {
                var ak = new Konteks();
                var osc = ak.createOscillator();
                var volume = ak.createGain();

                osc.frequency.value = 1320;
                volume.gain.value = 0.08;
                osc.connect(volume);
                volume.connect(ak.destination);
                osc.start();
                osc.stop(ak.currentTime + 0.12);
            }
        } catch (e) {
            // Bunyi hanya pelengkap.
        }

        if (navigator.vibrate) {
            try { navigator.vibrate(80); } catch (e) { /* abaikan */ }
        }
    }

    function kirim() {
        if (terkirim || isian.value.trim() === '') {
            return;
        }

        terkirim = true;
        bunyi();

        if (window.Kemajuan) {
            window.Kemajuan.mulai();
        }

        // Beri waktu bunyi sebelum halaman berganti.
        window.setTimeout(function () { formulir.submit(); }, 120);
    }

    formulir.addEventListener('submit', function (e) {
        e.preventDefault();
        kirim();
    });

    // Kembali ke halaman ini lewat tombol Kembali peramban: siap memindai lagi.
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            terkirim = false;
            isian.value = '';
        }
    });

    // ---------- Alat pindai USB/Bluetooth ----------

    var bertetikus = window.matchMedia && window.matchMedia('(pointer: fine)').matches;
    var jeda = null;
    // Isi kode QR bukti (alamat /bukti/…), juga bila garis miringnya diketik
    // alat pindai sebagai tanda lain.
    var POLA_KODE = /bukti[^0-9a-z]+[0-9a-f]{24}[^0-9a-z]+MAC[0-9a-z]{1,17}/i;

    function sedangMengetik(el) {
        if (!el || el === document.body) {
            return false;
        }

        var tag = el.tagName;

        return tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable
            || (tag === 'INPUT' && ['button', 'submit', 'reset', 'checkbox', 'radio', 'hidden'].indexOf(el.type) === -1);
    }

    // Ada jendela lain yang terbuka (konfirmasi, kamera, menu)?
    function adaJendela() {
        return (lapisan && !lapisan.hidden)
            || document.querySelector('[role="dialog"]:not([hidden]):not(.hidden):not([aria-hidden="true"])') !== null;
    }

    if (bertetikus) {
        // Di komputer isian selalu siap untuk alat pindai. Bila ID tidak
        // ditemukan, isinya terpilih sehingga pindai berikutnya menggantinya.
        isian.focus({ preventScroll: true });

        if (isian.value !== '') {
            isian.select();
        }
    }

    // Ketikan di luar kotak isian (misalnya setelah menekan tombol Ikut)
    // masuk ke isian pindai. Berlaku juga di ponsel atau tablet yang
    // tersambung alat pindai Bluetooth; tanpa papan ketik fisik peristiwa ini
    // tidak terjadi di luar kotak isian.
    document.addEventListener('keydown', function (e) {
        if (e.ctrlKey || e.metaKey || e.altKey || !e.key || e.key.length !== 1 || sedangMengetik(document.activeElement) || adaJendela()) {
            return;
        }

        isian.value = '';
        isian.focus({ preventScroll: true });
    });

    // Bila alat pindai mengetik di kotak lain (misalnya Nama ofisial) lalu
    // Enter, isinya dipindah ke pencarian, bukan mengirim formulir itu.
    document.addEventListener('keydown', function (e) {
        var el = e.target;

        if (e.key !== 'Enter' || el === isian || !el || el.tagName !== 'INPUT' || !POLA_KODE.test(el.value)) {
            return;
        }

        e.preventDefault();
        isian.value = el.value;
        el.value = '';
        kirim();
    }, true);

    isian.addEventListener('input', function () {
        window.clearTimeout(jeda);

        if (POLA_BUKTI.test(isian.value)) {
            jeda = window.setTimeout(kirim, 400);
        }
    });

    // ---------- Kamera ----------

    if (!pemindai || !lapisan || !navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
        if (tanpa) {
            tanpa.hidden = false;
        }

        return;
    }

    pemindai.hidden = false;

    var aliran = null;
    var berjalan = false;
    var baca = null;
    var kanvas = document.createElement('canvas');
    var konteks2d = null;
    var janjiJsqr = null;

    function tulis(pesan) {
        status.textContent = pesan;
    }

    function muatJsqr() {
        if (window.jsQR) {
            return Promise.resolve(window.jsQR);
        }

        if (!janjiJsqr) {
            janjiJsqr = new Promise(function (berhasil, gagal) {
                var s = document.createElement('script');

                s.src = lapisan.getAttribute('data-jsqr');
                s.onload = function () { return window.jsQR ? berhasil(window.jsQR) : gagal(new Error('jsqr')); };
                s.onerror = function () { janjiJsqr = null; gagal(new Error('jsqr')); };
                document.head.appendChild(s);
            });
        }

        return janjiJsqr;
    }

    // Pembaca: BarcodeDetector bila bisa membaca kode QR, selain itu jsQR.
    function siapkanPembaca() {
        if (baca) {
            return Promise.resolve(baca);
        }

        var bawaan = 'BarcodeDetector' in window
            ? window.BarcodeDetector.getSupportedFormats().then(function (f) { return f.indexOf('qr_code') !== -1; }).catch(function () { return false; })
            : Promise.resolve(false);

        return bawaan.then(function (bisa) {
            if (bisa) {
                var pendeteksi = new window.BarcodeDetector({ formats: ['qr_code'] });

                baca = function () {
                    return pendeteksi.detect(video).then(function (h) { return h.length > 0 && h[0].rawValue ? h[0].rawValue : null; });
                };

                return baca;
            }

            return muatJsqr().then(function (jsQR) {
                baca = function () {
                    var lebar = video.videoWidth;
                    var tinggi = video.videoHeight;

                    if (!lebar || !tinggi) {
                        return Promise.resolve(null);
                    }

                    // Perkecil supaya ringan di ponsel lama.
                    var skala = Math.min(1, 640 / Math.max(lebar, tinggi));

                    kanvas.width = Math.round(lebar * skala);
                    kanvas.height = Math.round(tinggi * skala);
                    konteks2d = konteks2d || kanvas.getContext('2d', { willReadFrequently: true });
                    konteks2d.drawImage(video, 0, 0, kanvas.width, kanvas.height);

                    var data = konteks2d.getImageData(0, 0, kanvas.width, kanvas.height);
                    var hasil = jsQR(data.data, data.width, data.height, { inversionAttempts: 'dontInvert' });

                    return Promise.resolve(hasil && hasil.data ? hasil.data : null);
                };

                return baca;
            });
        });
    }

    function tutup() {
        berjalan = false;

        if (aliran) {
            aliran.getTracks().forEach(function (jalur) { jalur.stop(); });
            aliran = null;
        }

        video.srcObject = null;
        lapisan.hidden = true;
        document.documentElement.classList.remove('overflow-hidden');
    }

    function periksa() {
        if (!berjalan) {
            return;
        }

        baca().then(function (isi) {
            if (!berjalan) {
                return;
            }

            if (isi) {
                tulis('Kode QR terbaca. Membuka pendaftaran…');
                isian.value = isi;
                tutup();
                kirim();

                return;
            }

            window.setTimeout(periksa, 150);
        }).catch(function () {
            window.setTimeout(periksa, 300);
        });
    }

    function gagalKamera(pesan) {
        tutup();
        pemindai.hidden = true;

        if (tanpa) {
            tanpa.textContent = pesan;
            tanpa.hidden = false;
        }

        isian.focus();
    }

    function mulai() {
        lapisan.hidden = false;
        document.documentElement.classList.add('overflow-hidden');
        tulis('Membuka kamera…');
        tombolTutup.focus();

        siapkanPembaca().then(function () {
            return navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
        }, function () {
            throw new Error('pembaca');
        }).then(function (sumber) {
            if (lapisan.hidden) {
                sumber.getTracks().forEach(function (jalur) { jalur.stop(); });

                return null;
            }

            aliran = sumber;
            video.srcObject = sumber;
            tulis('Arahkan kamera ke kode QR di bukti pendaftaran.');

            return video.play();
        }).then(function () {
            if (aliran) {
                berjalan = true;
                periksa();
            }
        }).catch(function (e) {
            gagalKamera(e && e.message === 'pembaca'
                ? 'Pembaca kode QR gagal dimuat. Muat ulang halaman, atau pakai alat pindai dan ketik ID pendaftaran.'
                : 'Kamera tidak bisa dibuka. Izinkan kamera untuk situs ini di pengaturan peramban, atau pakai alat pindai dan ketik ID pendaftaran.');
        });
    }

    tombol.addEventListener('click', mulai);
    tombolTutup.addEventListener('click', function () {
        tutup();
        tulis('');
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !lapisan.hidden) {
            tutup();
        }
    });
    window.addEventListener('pagehide', tutup);
}());
