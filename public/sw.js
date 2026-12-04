/**
 * Service worker MilkLife (F12-05, K201): web bisa dipasang sebagai aplikasi
 * dan menerima notifikasi web push. Didaftarkan `aset/js/aplikasi.js` dengan
 * cakupan folder web (biasanya `/`).
 *
 * Tembolok (hanya GET di situs sendiri):
 * - `aset/…?v=…` (berkas berversi `aset()`): tembolok dulu, karena alamatnya
 *   berganti setiap isi berkas berubah (K253). `aset/…` tanpa `?v=` (pustaka, huruf,
 *   gambar): tembolok lalu diperbarui diam-diam dari jaringan.
 * - Halaman tidak pernah disimpan, karena bisa berisi data pendaftaran.
 *   Halaman umum selalu diambil dari jaringan; tanpa sinyal tampil
 *   `luring.html`. Panel admin, Cek Pendaftaran, bukti, wizard pendaftaran,
 *   alamat notifikasi, asisten, dan videotron (`JALUR_PRIBADI`) sama sekali tidak
 *   dilewati service worker, begitu juga kiriman POST dan berkas unggahan.
 *
 * Notifikasi: `push` menampilkan judul, isi, dan ikon dari panitia
 * (`App\Libraries\Notifikasi\IsiNotifikasi::muatan()`); `notificationclick`
 * membuka tautannya, hanya alamat situs ini atau `https://`.
 *
 * Pembaruan (K253): halaman mendaftarkan `sw.js?v=<sidik>`
 * (`alamat_service_worker()`), sidik gabungan isi berkas ini, `luring.html`,
 * dan ikon. Bila salah satunya berubah sesudah deploy, alamatnya berganti,
 * peramban memasang service worker baru, nama tembolok ikut berganti, dan
 * tembolok lama dihapus saat versi baru aktif. `VERSI` tidak perlu diganti
 * dengan tangan lagi. Berkas pra-muat diambil dengan `cache: 'reload'`
 * supaya tidak memakai salinan lama dari tembolok HTTP.
 */
'use strict';

var SIDIK = new URL(self.location.href).searchParams.get('v') || '';
var VERSI = 'f14-15' + (SIDIK ? '-' + SIDIK : '');
var TEMBOLOK_ASET = 'milklife-aset-' + VERSI;
var BATAS_ASET = 120;

var dasar = new URL(self.registration.scope);
var AKAR = dasar.pathname; // diakhiri "/"
var LURING = AKAR + 'luring.html';
// Tanpa `?v=`: `luring.html` memuat ikon dengan alamat yang sama saat luring.
var IKON = AKAR + 'aset/gambar/ikon-aplikasi/ikon-192.png';

// Jalur (setelah AKAR) yang tidak pernah dilewati service worker: data pribadi,
// panel admin, dan videotron yang punya penyegaran sendiri.
var JALUR_PRIBADI = /^(admin|asisten|cek-pendaftaran|bukti|pendaftaran|notifikasi|layar|unggahan|arumi\.php)(\/|$)/;

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(TEMBOLOK_ASET)
            .then(function (tembolok) {
                return tembolok.addAll([LURING, IKON].map(function (alamat) {
                    return new Request(alamat, { cache: 'reload' });
                }));
            })
            .then(function () {
                return self.skipWaiting();
            })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys()
            .then(function (nama) {
                return Promise.all(nama.filter(function (n) {
                    return n.indexOf('milklife-') === 0 && n !== TEMBOLOK_ASET;
                }).map(function (n) {
                    return caches.delete(n);
                }));
            })
            .then(function () {
                return self.clients.claim();
            })
    );
});

function jalurRelatif(url) {
    return url.pathname.indexOf(AKAR) === 0 ? url.pathname.slice(AKAR.length) : null;
}

function bolehDisimpan(jawaban) {
    if (!jawaban || !jawaban.ok || jawaban.type !== 'basic' || jawaban.redirected) {
        return false;
    }

    var kendali = (jawaban.headers.get('Cache-Control') || '').toLowerCase();

    return kendali.indexOf('no-store') === -1 && kendali.indexOf('private') === -1;
}

function rampingkan(nama, batas) {
    return caches.open(nama).then(function (tembolok) {
        return tembolok.keys().then(function (kunci) {
            return Promise.all(kunci.slice(0, Math.max(0, kunci.length - batas)).map(function (k) {
                return tembolok.delete(k);
            }));
        });
    });
}

function simpan(nama, permintaan, jawaban, batas) {
    return caches.open(nama)
        .then(function (tembolok) {
            return tembolok.put(permintaan, jawaban);
        })
        .then(function () {
            return rampingkan(nama, batas);
        })
        .catch(function () {});
}

function asetTembolokDulu(event) {
    return caches.match(event.request).then(function (ada) {
        if (ada) {
            return ada;
        }

        return fetch(event.request).then(function (jawaban) {
            if (bolehDisimpan(jawaban)) {
                event.waitUntil(simpan(TEMBOLOK_ASET, event.request, jawaban.clone(), BATAS_ASET));
            }

            return jawaban;
        });
    });
}

function asetPerbaruiDiam(event) {
    var jaringan = fetch(event.request).then(function (jawaban) {
        if (bolehDisimpan(jawaban)) {
            event.waitUntil(simpan(TEMBOLOK_ASET, event.request, jawaban.clone(), BATAS_ASET));
        }

        return jawaban;
    });

    return caches.match(event.request).then(function (ada) {
        if (ada) {
            jaringan.catch(function () {});

            return ada;
        }

        return jaringan;
    });
}

function halamanJaringan(event) {
    return fetch(event.request).catch(function () {
        return caches.match(LURING).then(function (ada) {
            return ada || new Response('Tidak ada sambungan internet.', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
        });
    });
}

self.addEventListener('fetch', function (event) {
    var permintaan = event.request;

    if (permintaan.method !== 'GET' || permintaan.headers.has('range')) {
        return;
    }

    var url = new URL(permintaan.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    var jalur = jalurRelatif(url);

    if (jalur === null || JALUR_PRIBADI.test(jalur)) {
        return;
    }

    if (jalur.indexOf('aset/') === 0) {
        event.respondWith(url.searchParams.has('v') ? asetTembolokDulu(event) : asetPerbaruiDiam(event));

        return;
    }

    if (permintaan.mode === 'navigate') {
        event.respondWith(halamanJaringan(event));
    }
});

// ---------- Notifikasi web push ----------

function alamatAman(tautan) {
    try {
        var url = new URL(tautan || AKAR, self.location.origin);

        if (url.origin === self.location.origin || url.protocol === 'https:') {
            return url.href;
        }
    } catch (e) {
        // tautan rusak: buka halaman depan
    }

    return new URL(AKAR, self.location.origin).href;
}

self.addEventListener('push', function (event) {
    var data = {};

    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { isi: event.data ? event.data.text() : '' };
    }

    var judul = String(data.judul || 'MilkLife Athletics Challenge').slice(0, 80);

    event.waitUntil(self.registration.showNotification(judul, {
        body: String(data.isi || '').slice(0, 240),
        icon: IKON,
        badge: IKON,
        lang: 'id',
        data: { tautan: alamatAman(data.tautan) },
    }));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    var tujuan = alamatAman(event.notification.data && event.notification.data.tautan);

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (jendela) {
            for (var i = 0; i < jendela.length; i++) {
                if (jendela[i].url === tujuan && 'focus' in jendela[i]) {
                    return jendela[i].focus();
                }
            }

            return self.clients.openWindow ? self.clients.openWindow(tujuan) : undefined;
        })
    );
});

// Peramban mengganti langganan (misalnya kunci diperbarui): daftarkan yang baru.
self.addEventListener('pushsubscriptionchange', function (event) {
    var lama = event.oldSubscription;
    var kunci = lama && lama.options ? lama.options.applicationServerKey : null;

    if (!kunci) {
        return;
    }

    event.waitUntil(
        self.registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: kunci })
            .then(function (baru) {
                return fetch(AKAR + 'notifikasi/token', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                    .then(function (jawaban) {
                        return jawaban.json();
                    })
                    .then(function (token) {
                        return fetch(AKAR + 'notifikasi/langganan', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token.csrf || '' },
                            body: JSON.stringify(baru.toJSON()),
                        });
                    });
            })
            .catch(function () {})
    );
});
