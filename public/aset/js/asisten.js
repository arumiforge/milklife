/*
 * Panel obrolan asisten Sobat MilkLife (F14-16, K255), dimuat malas oleh
 * `asisten-muat.js`. Markah panel dari `tata_letak/_asisten.php`.
 *
 * - Panel `role="dialog"`: fokus terkunci di dalam panel, Esc dan tombol
 *   tutup menutup, fokus kembali ke tombol mengambang.
 * - Pertanyaan dikirim ke `asisten/tanya` (JSON, token CSRF dari
 *   `asisten/token`, diulang sekali bila token kedaluwarsa). Jawaban `html`
 *   sudah di-escape dan dibersihkan server; kartu tautan disusun di sini
 *   dengan `textContent`.
 * - Obrolan hanya di `sessionStorage` tab ini; paling banyak 4 giliran
 *   terakhir ikut dikirim sebagai riwayat (server memangkasnya lagi).
 * - Gambar maskot per keadaan (berpikir, arahan, maaf) dari `data-gambar-*`;
 *   bila ada `data-gambar-*-gerak` (WebP beranimasi G14-03, F14-19, K259)
 *   gambar dibungkus `<picture>` dengan `<source>` kueri `data-media-gerak`.
 *   Gerak CSS lewat kelas `maskot-*` dan `titik-asisten` (blok F14-16
 *   `masukan.css`), hanya bila tidak kurangi gerak.
 * - Ponsel (F15-42, K309): selama panel terbuka di bawah sm, panel mengikuti
 *   `window.visualViewport` (atas = `offsetTop`, tinggi = tinggi terlihat)
 *   supaya kotak tanya selalu di atas keyboard di Safari iPhone dan Chrome
 *   Android; saat keyboard terbuka jendela memakai seluruh tinggi terlihat
 *   (`data-papan-ketik`). Halaman belakang dikunci (`body` fixed, `scrollY`
 *   dikembalikan saat tutup). Di layar sentuh fokus tidak kembali ke kotak
 *   tanya setelah jawaban datang. Tanpa `visualViewport` panel tetap 85dvh.
 */
(function () {
    'use strict';

    var panel = document.querySelector('[data-panel-asisten]');
    var tombolBuka = document.querySelector('[data-buka-asisten]');

    if (!panel || !tombolBuka || window.SobatMilkLife) {
        return;
    }

    var KUNCI_SIMPAN = 'sobat-milklife-obrolan';
    var PESAN_SIMPAN = 30;
    var GILIRAN_KIRIM = 8;
    var isi = panel.querySelector('[data-isi-asisten]');
    var obrolan = panel.querySelector('[data-obrolan-asisten]');
    var formulir = panel.querySelector('[data-form-asisten]');
    var kotak = panel.querySelector('[data-tanya-asisten]');
    var tombolKirim = panel.querySelector('[data-kirim-asisten]');
    var jendela = panel.querySelector('[data-jendela-asisten]');
    var layarTerlihat = window.visualViewport || null;
    var bingkaiTunda = 0;
    var ikutiLayar = false;
    var papanKetik = false;
    var gulirKunci = null;
    var panjang = parseInt(panel.getAttribute('data-panjang') || '300', 10);
    var token = '';
    var sibuk = false;
    var pesan = baca();

    function baca() {
        try {
            var data = JSON.parse(window.sessionStorage.getItem(KUNCI_SIMPAN) || '[]');

            return Array.isArray(data) ? data : [];
        } catch (e) {
            return [];
        }
    }

    function simpan() {
        try {
            window.sessionStorage.setItem(KUNCI_SIMPAN, JSON.stringify(pesan.slice(-PESAN_SIMPAN)));
        } catch (e) {
            // Penyimpanan penuh atau diblokir: obrolan tetap tampil di halaman ini.
        }
    }

    function templat(id) {
        var t = document.getElementById(id);

        return t ? t.content.cloneNode(true) : document.createDocumentFragment();
    }

    function gambar(jenis, kelasGerak) {
        var alamat = panel.getAttribute('data-gambar-' + jenis);

        if (!alamat) {
            return null;
        }

        var img = document.createElement('img');
        img.src = alamat;
        img.alt = '';
        img.width = 384;
        img.height = 384;
        img.className = 'maskot-asisten ' + (kelasGerak ? kelasGerak + ' ' : '') + 'size-16 shrink-0 object-contain';
        img.decoding = 'async';
        img.setAttribute('aria-hidden', 'true');

        var gerak = panel.getAttribute('data-gambar-' + jenis + '-gerak');

        if (!gerak) {
            return img;
        }

        var bingkai = document.createElement('picture');
        bingkai.className = 'maskot-gerak';
        var sumber = document.createElement('source');
        sumber.srcset = gerak;
        sumber.type = 'image/webp';
        sumber.media = panel.getAttribute('data-media-gerak') || '(prefers-reduced-motion: no-preference)';
        bingkai.appendChild(sumber);
        bingkai.appendChild(img);

        return bingkai;
    }

    function titikMengetik() {
        var titik = document.createElement('span');
        titik.className = 'titik-asisten';
        titik.setAttribute('aria-hidden', 'true');

        for (var i = 0; i < 3; i++) {
            titik.appendChild(document.createElement('span'));
        }

        return titik;
    }

    function balonPengunjung(teks) {
        var baris = document.createElement('div');
        baris.className = 'flex justify-end';
        baris.setAttribute('data-pesan-pengunjung', '');
        var balon = document.createElement('p');
        balon.className = 'max-w-[85%] whitespace-pre-line break-words rounded-2xl rounded-se-sm bg-primary-800 px-3 py-2 text-sm text-white';
        balon.textContent = teks;
        baris.appendChild(balon);

        return baris;
    }

    // `baru`: jawaban yang baru tiba (bukan riwayat), maskotnya bergoyang sekali.
    function balonSobat(data, baru) {
        var baris = document.createElement('div');
        baris.className = 'flex items-start gap-2';
        baris.setAttribute('data-pesan-sobat', data.mode || 'galat');

        var jenisGambar = data.mode === 'arahan' ? 'arahan' : (data.mode === 'galat' ? 'maaf' : '');
        var img = jenisGambar ? gambar(jenisGambar, baru ? 'maskot-goyang' : '') : null;

        if (img) {
            baris.appendChild(img);
        }

        var balon = document.createElement('div');
        balon.className = 'min-w-0 flex-1 space-y-2 rounded-2xl rounded-ss-sm bg-white px-3 py-2 text-sm text-gray-800 shadow-lembut';
        var jawaban = document.createElement('div');
        jawaban.className = 'asisten-jawaban break-words';

        if (data.mode === 'galat') {
            var p = document.createElement('p');
            p.textContent = data.pesan || 'Sobat sedang tidak bisa dihubungi. Periksa sambungan internet, lalu coba lagi.';
            jawaban.appendChild(p);
        } else {
            // HTML dari server sudah di-escape dan hanya berisi p, strong, em, ul, ol, li, a.
            jawaban.innerHTML = data.html || '';
        }

        balon.appendChild(jawaban);

        if (Array.isArray(data.tautan) && data.tautan.length) {
            var daftar = document.createElement('ul');
            daftar.className = 'space-y-1.5';
            daftar.setAttribute('data-kartu-asisten', '');

            data.tautan.forEach(function (t) {
                if (!t || typeof t.alamat !== 'string' || !/^(https?:)?\//.test(t.alamat)) {
                    return;
                }

                var li = document.createElement('li');
                var a = document.createElement('a');
                a.href = t.alamat;
                a.className = 'flex min-h-11 items-start gap-2 rounded-lg border border-gray-200 bg-primary-50 px-3 py-2 hover:border-primary-300 hover:bg-primary-100 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-300';
                var teks = document.createElement('span');
                teks.className = 'min-w-0 flex-1';
                var judul = document.createElement('span');
                judul.className = 'block font-semibold text-primary-800';
                judul.textContent = t.judul || t.alamat;
                teks.appendChild(judul);

                if (t.ringkas) {
                    var ringkas = document.createElement('span');
                    ringkas.className = 'block text-xs text-gray-600';
                    ringkas.textContent = t.ringkas;
                    teks.appendChild(ringkas);
                }

                a.appendChild(teks);
                a.appendChild(templat('templat-asisten-tautan'));
                li.appendChild(a);
                daftar.appendChild(li);
            });
            balon.appendChild(daftar);
        }

        if (data.catatan) {
            var catatan = document.createElement('p');
            catatan.className = 'text-xs text-gray-500';
            catatan.setAttribute('data-catatan-asisten', '');
            catatan.textContent = data.catatan;
            balon.appendChild(catatan);
        }

        baris.appendChild(balon);

        return baris;
    }

    function balonBerpikir() {
        var baris = document.createElement('div');
        baris.className = 'flex items-center gap-2 text-sm text-gray-600';
        baris.setAttribute('data-berpikir-asisten', '');
        var img = gambar('berpikir', 'maskot-berpikir');

        if (img) {
            baris.appendChild(img);
        } else {
            baris.appendChild(templat('templat-asisten-berpikir'));
        }

        baris.appendChild(titikMengetik());

        var teks = document.createElement('span');
        teks.textContent = 'Sobat sedang mencari jawaban…';
        baris.appendChild(teks);

        return baris;
    }

    function gulirBawah() {
        isi.scrollTop = isi.scrollHeight;
    }

    function tampilkanRiwayat() {
        obrolan.textContent = '';
        pesan.forEach(function (p) {
            obrolan.appendChild(p.peran === 'user' ? balonPengunjung(p.teks) : balonSobat(p));
        });
        gulirBawah();
    }

    function teksPolos(html) {
        var div = document.createElement('div');
        div.innerHTML = html || '';

        return (div.textContent || '').trim();
    }

    function riwayatKirim() {
        return pesan.filter(function (p) {
            return p.peran === 'user' || (p.peran === 'assistant' && p.mode === 'ai');
        }).slice(-GILIRAN_KIRIM).map(function (p) {
            return { peran: p.peran, teks: p.peran === 'user' ? p.teks : teksPolos(p.html) };
        });
    }

    function ambilToken() {
        if (token) {
            return Promise.resolve(token);
        }

        return window.fetch(panel.getAttribute('data-alamat-token'), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (j) {
                return j.json().catch(function () { return {}; }).then(function (json) {
                    if (!j.ok) {
                        throw new Error(json.pesan || '');
                    }

                    token = json.csrf || '';

                    return token;
                });
            });
    }

    function kirimJson(isiKirim, ulang) {
        return ambilToken().then(function (t) {
            return window.fetch(panel.getAttribute('data-alamat-tanya'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': t },
                body: JSON.stringify(isiKirim)
            });
        }).then(function (j) {
            return j.json().catch(function () { return {}; }).then(function (json) {
                if (j.status === 403 && !ulang) {
                    token = json.csrf || '';

                    return kirimJson(isiKirim, true);
                }

                if (!j.ok || json.status !== 'ok') {
                    throw new Error(json.pesan || '');
                }

                return json;
            });
        });
    }

    function kirim(teks) {
        teks = (teks || '').trim();

        if (sibuk || !teks) {
            return;
        }

        if (teks.length > panjang) {
            teks = teks.slice(0, panjang);
        }

        var riwayat = riwayatKirim();
        sibuk = true;

        // Layar sentuh: keyboard ditutup selama menunggu supaya jawaban terbaca utuh (K309).
        if (layarSentuh() && document.activeElement === kotak) {
            kotak.blur();
        }

        tombolKirim.disabled = true;
        kotak.value = '';
        aturTinggi();
        pesan.push({ peran: 'user', teks: teks });
        simpan();
        obrolan.appendChild(balonPengunjung(teks));
        var berpikir = balonBerpikir();
        obrolan.appendChild(berpikir);
        gulirBawah();

        kirimJson({ pertanyaan: teks, riwayat: riwayat }, false).then(function (json) {
            var data = { peran: 'assistant', mode: json.mode, html: json.html, tautan: json.tautan, catatan: json.catatan };
            pesan.push(data);
            simpan();
            berpikir.replaceWith(balonSobat(data, true));
        }).catch(function (galat) {
            berpikir.replaceWith(balonSobat({ mode: 'galat', pesan: galat && galat.message ? galat.message : '' }, true));
        }).then(function () {
            sibuk = false;
            tombolKirim.disabled = false;
            gulirBawah();

            // Di layar sentuh keyboard tidak dibuka lagi supaya jawaban terbaca utuh (K309).
            if (!layarSentuh()) {
                kotak.focus();
            }
        });
    }

    function aturTinggi() {
        kotak.style.height = 'auto';
        kotak.style.height = Math.min(kotak.scrollHeight, 112) + 'px';
    }

    function dapatFokus() {
        return Array.prototype.filter.call(panel.querySelectorAll('a[href], button:not([disabled]), textarea, input, [tabindex]:not([tabindex="-1"])'), function (el) {
            return el.offsetParent !== null || el === document.activeElement;
        });
    }

    function tombolPapan(e) {
        if (e.key === 'Escape') {
            e.preventDefault();
            tutup();

            return;
        }

        if (e.key !== 'Tab') {
            return;
        }

        var daftar = dapatFokus();

        if (!daftar.length) {
            return;
        }

        var awal = daftar[0];
        var akhir = daftar[daftar.length - 1];

        if (e.shiftKey && (document.activeElement === awal || !panel.contains(document.activeElement))) {
            e.preventDefault();
            akhir.focus();
        } else if (!e.shiftKey && (document.activeElement === akhir || !panel.contains(document.activeElement))) {
            e.preventDefault();
            awal.focus();
        }
    }

    function layarKecil() {
        return window.matchMedia('(max-width: 639px)').matches;
    }

    function layarSentuh() {
        return window.matchMedia('(pointer: coarse)').matches;
    }

    // Kunci gulir halaman belakang; `position: fixed` juga berlaku di Safari iPhone.
    function kunciGulir() {
        if (gulirKunci !== null) {
            return;
        }

        gulirKunci = window.scrollY || window.pageYOffset || 0;
        var gaya = document.body.style;
        gaya.position = 'fixed';
        gaya.top = (-gulirKunci) + 'px';
        gaya.left = '0';
        gaya.right = '0';
        gaya.width = '100%';
        document.body.classList.add('laci-terbuka');
    }

    function lepasGulir() {
        document.body.classList.remove('laci-terbuka');

        if (gulirKunci === null) {
            return;
        }

        var y = gulirKunci;
        var gaya = document.body.style;
        gulirKunci = null;
        gaya.position = '';
        gaya.top = '';
        gaya.left = '';
        gaya.right = '';
        gaya.width = '';
        window.scrollTo(0, y);
    }

    function lepasGayaPanel() {
        panel.style.top = '';
        panel.style.bottom = '';
        panel.style.height = '';
        jendela.style.height = '';
        jendela.style.maxHeight = '';
        panel.removeAttribute('data-papan-ketik');
        papanKetik = false;
    }

    // Panel setinggi bagian layar yang terlihat (di atas keyboard), F15-42.
    function sesuaikanLayar() {
        bingkaiTunda = 0;

        if (panel.hidden || !layarKecil()) {
            lepasGayaPanel();

            return;
        }

        var tinggi = layarTerlihat.height;
        var tinggiTata = Math.max(window.innerHeight || 0, document.documentElement.clientHeight || 0);
        var terbuka = tinggiTata - tinggi * (layarTerlihat.scale || 1) > 150;

        panel.style.top = layarTerlihat.offsetTop + 'px';
        panel.style.bottom = 'auto';
        panel.style.height = tinggi + 'px';
        jendela.style.maxHeight = tinggi + 'px';
        jendela.style.height = terbuka ? tinggi + 'px' : '';
        panel.toggleAttribute('data-papan-ketik', terbuka);

        // Diulang di bingkai berikutnya: aturan kurangi gerak memberi semua
        // properti transisi 0,01 ms, jadi tinggi baru baru berlaku sebingkai kemudian.
        if (terbuka && !papanKetik && obrolan.children.length) {
            gulirBawah();
            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(gulirBawah);
            });
        }

        papanKetik = terbuka;
    }

    function jadwalkanLayar() {
        if (!bingkaiTunda) {
            bingkaiTunda = window.requestAnimationFrame(sesuaikanLayar);
        }
    }

    function mulaiIkutiLayar() {
        if (!layarTerlihat || ikutiLayar) {
            return;
        }

        ikutiLayar = true;
        layarTerlihat.addEventListener('resize', jadwalkanLayar);
        layarTerlihat.addEventListener('scroll', jadwalkanLayar);
        sesuaikanLayar();
    }

    function hentiIkutiLayar() {
        if (!ikutiLayar) {
            return;
        }

        ikutiLayar = false;
        layarTerlihat.removeEventListener('resize', jadwalkanLayar);
        layarTerlihat.removeEventListener('scroll', jadwalkanLayar);

        if (bingkaiTunda) {
            window.cancelAnimationFrame(bingkaiTunda);
            bingkaiTunda = 0;
        }

        lepasGayaPanel();
    }

    function buka() {
        panel.hidden = false;
        tombolBuka.setAttribute('aria-expanded', 'true');
        tombolBuka.hidden = true;

        if (layarKecil()) {
            kunciGulir();
            mulaiIkutiLayar();
        }

        document.addEventListener('keydown', tombolPapan);

        // Obrolan kosong: mulai dari atas supaya pita dan sapaan terlihat.
        if (obrolan.children.length) {
            gulirBawah();
        } else {
            isi.scrollTop = 0;
        }

        kotak.focus({ preventScroll: true });
    }

    function tutup() {
        panel.hidden = true;
        tombolBuka.hidden = false;
        tombolBuka.setAttribute('aria-expanded', 'false');
        hentiIkutiLayar();
        lepasGulir();
        document.removeEventListener('keydown', tombolPapan);
        tombolBuka.focus();
    }

    panel.querySelectorAll('[data-tutup-asisten]').forEach(function (el) {
        el.addEventListener('click', tutup);
    });

    panel.querySelectorAll('[data-saran]').forEach(function (el) {
        el.addEventListener('click', function () {
            kirim(el.getAttribute('data-saran'));
        });
    });

    formulir.addEventListener('submit', function (e) {
        e.preventDefault();
        kirim(kotak.value);
    });

    kotak.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            kirim(kotak.value);
        }
    });

    kotak.addEventListener('input', aturTinggi);

    // Saat kotak tanya difokus, pesan terakhir tetap terlihat di atas kotak.
    kotak.addEventListener('focus', function () {
        if (obrolan.children.length) {
            gulirBawah();
        }
    });

    tampilkanRiwayat();

    window.SobatMilkLife = { buka: buka, tutup: tutup };
})();
