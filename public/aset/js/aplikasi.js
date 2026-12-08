/**
 * Pasang aplikasi (PWA) dan notifikasi web push di halaman publik (F12-05,
 * K201), tanpa skrip sebaris (K127). Data dari `[data-aplikasi]`
 * (`tata_letak/_aplikasi_publik.php`).
 *
 * - Mendaftarkan service worker `sw.js` dengan cakupan folder web.
 * - Pasang aplikasi (`[data-pasang-aplikasi]`): tampil bila peramban
 *   menawarkan pemasangan (`beforeinstallprompt`), atau di iPhone/iPad yang
 *   belum memasang (jendela petunjuk Bagikan > Tambah ke Layar Utama).
 *   Tersembunyi bila web sudah dibuka sebagai aplikasi (`display-mode: standalone`).
 * - Banner pasang aplikasi (`[data-banner-aplikasi]`, F13-09, K227): muncul
 *   bila tombol Pasang aplikasi tampil, setelah jendela keputusan atau
 *   pengumuman ditutup (atau tak lama setelah halaman dimuat bila tidak ada
 *   jendela). "Nanti", menolak tawaran pasang peramban, atau membuka petunjuk
 *   iPhone menyembunyikannya 3 hari (waktu disimpan di `localStorage`
 *   `milklife-banner-aplikasi`). Tidak tampil selama jendela lain terbuka
 *   (`body[data-jendela-terbuka]`). Hanya di layar di bawah lg (ponsel dan
 *   tablet, K300 butir 3; juga kelas `lg:hidden`).
 * - Aktifkan notifikasi (`[data-tombol-notifikasi]`, hanya bila kunci VAPID
 *   ada): izin baru diminta setelah tombol ditekan. Langganan dikirim ke
 *   `notifikasi/langganan` dengan token CSRF dari `notifikasi/token`; token
 *   kedaluwarsa (403 `kedaluwarsa`, K118 B1) diulang sekali. Ditekan lagi:
 *   Matikan notifikasi. Di iPhone/iPad yang belum memasang, tombol membuka
 *   jendela petunjuk karena notifikasi di sana hanya jalan dari aplikasi.
 */
(function () {
    'use strict';

    var data = document.querySelector('[data-aplikasi]');

    if (!data) {
        return;
    }

    var nav = window.navigator;
    var adaSw = 'serviceWorker' in nav;
    var mandiri = window.matchMedia && window.matchMedia('(display-mode: standalone)');
    var ios = /iPad|iPhone|iPod/.test(nav.userAgent) || (nav.platform === 'MacIntel' && nav.maxTouchPoints > 1);
    var vapid = data.getAttribute('data-vapid') || '';
    var tawaran = null;
    var pesanTimer = null;
    var KUNCI_BANNER = 'milklife-banner-aplikasi';
    var TIGA_HARI = 3 * 24 * 60 * 60 * 1000;
    var banner = document.querySelector('[data-banner-aplikasi]');
    var layarLebar = window.matchMedia && window.matchMedia('(min-width: 64rem)');
    var bannerSiap = false;
    var bannerDitutup = false;

    function terpasang() {
        return (mandiri && mandiri.matches) || nav.standalone === true;
    }

    // ---------- Tampilan bersama ----------

    function butir(nama) {
        return Array.prototype.slice.call(document.querySelectorAll('[data-butir-aplikasi="' + nama + '"]'));
    }

    function tampilkan(nama, nilai) {
        butir(nama).forEach(function (li) {
            li.hidden = !nilai;
        });

        Array.prototype.forEach.call(document.querySelectorAll('[data-wadah-aplikasi]'), function (wadah) {
            wadah.hidden = wadah.querySelector('[data-butir-aplikasi]:not([hidden])') === null;
        });
    }

    function pesan(teks) {
        var el = document.querySelector('[data-pesan-aplikasi]');

        if (!el) {
            return;
        }

        el.textContent = teks;
        el.hidden = false;
        window.clearTimeout(pesanTimer);
        pesanTimer = window.setTimeout(function () {
            el.hidden = true;
        }, 6000);
    }

    function tutupLaci() {
        var tutup = document.querySelector('[data-laci-publik][data-terbuka] [data-tutup-laci]');

        if (tutup) {
            tutup.click();
        }
    }

    // ---------- Jendela petunjuk iPhone ----------

    var elModal = document.querySelector('[data-modal-iphone]');
    var modal = null;
    var pemicu = null;

    function bukaPetunjuk(untukNotifikasi, tombol) {
        if (!elModal) {
            return;
        }

        var catatan = elModal.querySelector('[data-catatan-notifikasi]');

        if (catatan) {
            catatan.classList.toggle('hidden', !untukNotifikasi);
        }

        tutupLaci();
        pemicu = tombol || null;

        if (typeof window.Modal === 'function') {
            modal = modal || new window.Modal(elModal, {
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
            elModal.classList.remove('hidden');
            elModal.classList.add('flex');
        }

        var tutup = elModal.querySelector('[data-tutup-modal-iphone]');

        if (tutup) {
            tutup.focus();
        }
    }

    if (elModal) {
        Array.prototype.forEach.call(elModal.querySelectorAll('[data-tutup-modal-iphone]'), function (tombol) {
            tombol.addEventListener('click', function () {
                if (modal) {
                    modal.hide();
                } else {
                    elModal.classList.add('hidden');
                    elModal.classList.remove('flex');
                }
            });
        });
    }

    // ---------- Service worker ----------

    var siapSw = null;

    if (adaSw) {
        siapSw = nav.serviceWorker.register(data.getAttribute('data-sw'), { scope: data.getAttribute('data-cakupan') || '/' })
            .catch(function () {
                return null;
            });
    }

    // ---------- Banner pasang aplikasi (F13-09) ----------

    function bannerDitunda() {
        try {
            var waktu = parseInt(window.localStorage.getItem(KUNCI_BANNER) || '', 10);
            var selisih = Date.now() - waktu;

            return selisih >= 0 && selisih < TIGA_HARI;
        } catch (e) {
            return false;
        }
    }

    function tundaBanner() {
        bannerDitutup = true;

        try {
            window.localStorage.setItem(KUNCI_BANNER, String(Date.now()));
        } catch (e) {
            // Penyimpanan diblokir: banner hanya tersembunyi di halaman ini.
        }

        aturBanner();
    }

    function aturBanner() {
        if (!banner) {
            return;
        }

        banner.hidden = !(bannerSiap && !bannerDitutup && !terpasang() && (tawaran !== null || ios)
            && !(layarLebar && layarLebar.matches) && !document.body.dataset.jendelaTerbuka && !bannerDitunda());
    }

    function siapkanBanner() {
        if (!banner) {
            return;
        }

        // Jendela keputusan dan pengumuman terbuka sendiri sesudah halaman dimuat
        // (pengumuman 1,2 detik); tunggu sebentar supaya banner muncul sesudahnya.
        var adaJendela = document.querySelector('[data-jendela-keputusan], [data-jendela-pengumuman]') !== null;

        function coba() {
            if (document.body.dataset.jendelaTerbuka) {
                document.addEventListener('jendela:tutup', function () {
                    window.setTimeout(coba, 900);
                }, { once: true });

                return;
            }

            bannerSiap = true;
            aturBanner();
        }

        function mulai() {
            window.setTimeout(coba, adaJendela ? 2000 : 800);
        }

        if (document.readyState === 'complete') {
            mulai();
        } else {
            window.addEventListener('load', mulai, { once: true });
        }

        // Jendela yang terbuka belakangan menyembunyikan banner sampai ditutup.
        if ('MutationObserver' in window) {
            new MutationObserver(aturBanner).observe(document.body, { attributes: true, attributeFilter: ['data-jendela-terbuka'] });
        }

        var nanti = banner.querySelector('[data-banner-nanti]');

        if (nanti) {
            nanti.addEventListener('click', tundaBanner);
        }

        if (layarLebar && layarLebar.addEventListener) {
            layarLebar.addEventListener('change', aturBanner);
        }
    }

    // ---------- Pasang aplikasi ----------

    function aturPasang() {
        tampilkan('pasang', !terpasang() && (tawaran !== null || ios));
        aturBanner();
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        tawaran = e;
        aturPasang();
    });

    window.addEventListener('appinstalled', function () {
        tawaran = null;
        aturPasang();
        pesan('Aplikasi terpasang. Anda bisa membukanya dari layar utama atau daftar aplikasi.');
    });

    if (mandiri && mandiri.addEventListener) {
        mandiri.addEventListener('change', function () {
            aturPasang();
            aturNotifikasi();
        });
    }

    Array.prototype.forEach.call(document.querySelectorAll('[data-pasang-aplikasi]'), function (tombol) {
        tombol.addEventListener('click', function () {
            if (tawaran) {
                var t = tawaran;
                tawaran = null;
                tutupLaci();
                // Tawaran hanya bisa dipakai sekali; bila ditolak, peramban menawarkan lagi nanti.
                t.prompt();
                t.userChoice.then(function (pilihan) {
                    // Ditolak: banner tidak mengajak lagi selama 3 hari (K227).
                    if (pilihan && pilihan.outcome === 'dismissed') {
                        tundaBanner();
                    }

                    aturPasang();
                }, aturPasang);

                return;
            }

            // iPhone/iPad: petunjuk sudah dibaca, banner tidak mengajak lagi selama 3 hari.
            tundaBanner();
            bukaPetunjuk(false, tombol);
        });
    });

    // ---------- Notifikasi ----------

    var dukungPush = adaSw && 'PushManager' in window && 'Notification' in window;
    var tombolNotif = Array.prototype.slice.call(document.querySelectorAll('[data-tombol-notifikasi]'));
    var aktif = false;
    var sibuk = false;

    function kunciBiner(teks) {
        var isi = (teks + '='.repeat((4 - (teks.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
        var mentah = window.atob(isi);
        var hasil = new Uint8Array(mentah.length);

        for (var i = 0; i < mentah.length; i++) {
            hasil[i] = mentah.charCodeAt(i);
        }

        return hasil;
    }

    function aturLabel() {
        tombolNotif.forEach(function (tombol) {
            var label = tombol.querySelector('[data-label-notifikasi]');

            if (label) {
                label.textContent = aktif ? 'Matikan notifikasi' : 'Aktifkan notifikasi';
            }

            tombol.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            tombol.disabled = sibuk;
        });
    }

    function langgananSekarang() {
        if (!siapSw) {
            return Promise.resolve(null);
        }

        return nav.serviceWorker.ready.then(function (reg) {
            return reg.pushManager.getSubscription();
        });
    }

    function aturNotifikasi() {
        if (vapid === '' || tombolNotif.length === 0) {
            return;
        }

        if (ios && !terpasang()) {
            tampilkan('notifikasi', true);
            return;
        }

        if (!dukungPush) {
            tampilkan('notifikasi', false);
            return;
        }

        tampilkan('notifikasi', true);

        langgananSekarang().then(function (langganan) {
            aktif = langganan !== null && Notification.permission === 'granted';
            aturLabel();
        }).catch(function () {});
    }

    function kirimJson(alamat, isi, token, ulang) {
        return window.fetch(alamat, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(isi)
        }).then(function (jawaban) {
            return jawaban.json().catch(function () {
                return {};
            }).then(function (json) {
                if (jawaban.status === 403 && json.status === 'kedaluwarsa' && json.csrf && !ulang) {
                    return kirimJson(alamat, isi, json.csrf, true);
                }

                if (!jawaban.ok) {
                    throw new Error(json.pesan || 'Notifikasi belum bisa diatur. Periksa sambungan internet, lalu coba lagi.');
                }

                return json;
            });
        });
    }

    function kirim(alamat, isi) {
        return window.fetch(data.getAttribute('data-alamat-token'), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (jawaban) {
                if (!jawaban.ok) {
                    throw new Error('Notifikasi belum bisa diatur. Periksa sambungan internet, lalu coba lagi.');
                }

                return jawaban.json();
            })
            .then(function (token) {
                return kirimJson(alamat, isi, token.csrf || '', false);
            });
    }

    function langganan(reg) {
        var pilihan = { userVisibleOnly: true, applicationServerKey: kunciBiner(vapid) };

        return reg.pushManager.subscribe(pilihan).catch(function (galat) {
            // Langganan lama dengan kunci lain (kunci server diganti): lepas, lalu ulangi.
            if (galat && galat.name === 'InvalidStateError') {
                return reg.pushManager.getSubscription().then(function (lama) {
                    return lama ? lama.unsubscribe() : true;
                }).then(function () {
                    return reg.pushManager.subscribe(pilihan);
                });
            }

            throw galat;
        });
    }

    function aktifkan() {
        if (Notification.permission === 'denied') {
            return Promise.reject(new Error('Notifikasi untuk situs ini diblokir di peramban. Izinkan lewat pengaturan situs di peramban, lalu tekan Aktifkan notifikasi lagi.'));
        }

        return Promise.resolve(Notification.requestPermission()).then(function (izin) {
            if (izin !== 'granted') {
                throw new Error('Notifikasi belum diizinkan. Tekan Aktifkan notifikasi lagi bila berubah pikiran.');
            }

            return nav.serviceWorker.ready;
        }).then(langganan).then(function (baru) {
            return kirim(data.getAttribute('data-alamat-langganan'), baru.toJSON()).catch(function (galat) {
                // Server menolak: lepas lagi supaya keadaan tombol sesuai kenyataan.
                return baru.unsubscribe().then(function () {
                    throw galat;
                });
            });
        }).then(function (json) {
            aktif = true;
            pesan(json.pesan || 'Notifikasi aktif.');
        });
    }

    function matikan() {
        return langgananSekarang().then(function (lama) {
            if (!lama) {
                return { pesan: 'Notifikasi dimatikan.' };
            }

            var endpoint = lama.endpoint;

            return lama.unsubscribe().then(function () {
                return kirim(data.getAttribute('data-alamat-berhenti'), { endpoint: endpoint }).catch(function () {
                    return { pesan: 'Notifikasi dimatikan di perangkat ini.' };
                });
            });
        }).then(function (json) {
            aktif = false;
            pesan(json.pesan || 'Notifikasi dimatikan.');
        });
    }

    tombolNotif.forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            if (ios && !terpasang()) {
                bukaPetunjuk(true, tombol);
                return;
            }

            if (sibuk || !dukungPush) {
                return;
            }

            sibuk = true;
            aturLabel();

            (aktif ? matikan() : aktifkan()).catch(function (galat) {
                // Pesan sendiri (Error biasa) ditampilkan; galat peramban berbahasa Inggris diganti.
                pesan(galat && galat.name === 'Error' && galat.message
                    ? galat.message
                    : 'Notifikasi belum bisa diaktifkan di peramban ini. Coba muat ulang halaman, atau pakai Chrome, Firefox, Edge, atau Safari terbaru.');
            }).then(function () {
                sibuk = false;
                aturLabel();
            });
        });
    });

    siapkanBanner();
    aturPasang();
    aturNotifikasi();
})();
