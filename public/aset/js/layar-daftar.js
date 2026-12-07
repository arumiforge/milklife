/*
 * Halaman daftar tampilan videotron `/layar` (F11-09, `app/Views/layar/daftar.php`;
 * ringkas untuk operator F15-28, K301).
 *
 * 1. Tab hari. `[data-daftar-hari]` berisi satu `.layar-hari` per tanggal;
 *    tanpa skrip semua bersusun dan tab hanya tautan lompat `#hari-<tanggal>`.
 *    Skrip memberi `data-tab-siap` (CSS hanya menampilkan `[data-hari-aktif]`)
 *    dan memilih tab dari alamat (`#hari-<tanggal>` atau `?hari=<tanggal>`),
 *    lalu dari `data-hari-bawaan` server (hari ini selama hari lomba, selain
 *    itu hari pertama). Pindah tab menulis `#hari-<tanggal>` ke alamat tanpa
 *    memuat ulang, jadi alamatnya bisa dibagikan.
 * 2. Cari acara. Kotak `[data-cari-acara]` menyaring `[data-acara-layar]`
 *    menurut `data-cari` (kode, nomor, KU, babak, putra/putri; huruf kecil).
 *    Setiap kata harus ada; spasi boleh dilewati ("ku10"). Selama ada teks
 *    cari semua hari ikut dicari (`data-mencari`) dan judul hari tetap tampil.
 * 3. Tombol Sekarang (hanya pada hari lomba, menurut tanggal WIB): memilih
 *    tab hari ini, mengosongkan cari, menggulir ke acara dengan jam terdekat
 *    sebelum atau sama dengan jam sekarang (WIB), lalu menyorotnya sebentar.
 * 4. Pratinjau hanya saat diminta (K301 butir 4). HTML tidak berisi `iframe`.
 *    Tombol `[data-pratinjau-acara]` membuat gambar kecil semua slide acara
 *    itu (alamat slide `?pratinjau=1`, F15-23) di `[data-pratinjau-tempat]`,
 *    paling banyak `SEKALIGUS` bingkai yang sedang dimuat. Satu acara terbuka
 *    sekaligus; menutupnya (atau membuka acara lain) melepas semua bingkai.
 *    Bingkai tidak bisa diklik atau difokus; klik jatuh ke tautan di
 *    sekelilingnya yang membuka slide di tab baru.
 * 5. Tombol Salin alamat. Tombol `[data-salin-alamat]` tersembunyi tanpa
 *    skrip; ditampilkan bila peramban bisa menyalin ke papan klip. Klik
 *    menyalin alamat; tombol diberi `data-tersalin` sebentar supaya ikonnya
 *    hijau, label tersembunyinya berubah "Tersalin", dan pesan untuk pembaca
 *    layar ditulis di `[data-salin-status]`.
 */
(function () {
    'use strict';

    var ZONA = 'Asia/Jakarta';
    var SEKALIGUS = 4;
    var bagian = document.querySelector('[data-daftar-hari]');

    // ---------- Waktu WIB ----------
    function bagianWaktu(opsi, lokal) {
        try {
            return new Intl.DateTimeFormat(lokal, Object.assign({ timeZone: ZONA }, opsi)).format(new Date());
        } catch (e) {
            return '';
        }
    }

    function tanggalWib() {
        // en-CA menulis YYYY-MM-DD.
        return bagianWaktu({ year: 'numeric', month: '2-digit', day: '2-digit' }, 'en-CA');
    }

    function menitWib() {
        var teks = bagianWaktu({ hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }, 'en-GB');
        return keMenit(teks);
    }

    function keMenit(teks) {
        var m = /(\d{1,2})[.:](\d{2})/.exec(teks || '');
        return m ? Number(m[1]) * 60 + Number(m[2]) : null;
    }

    function normal(teks) {
        return (teks || '').toLowerCase().replace(/\s+/g, ' ').trim();
    }

    if (bagian) {
        var semuaHari = Array.prototype.slice.call(bagian.querySelectorAll('[data-hari-layar]'));
        var tabHari = Array.prototype.slice.call(bagian.querySelectorAll('[data-tab-hari-layar] a[data-hari]'));
        var daftarTanggal = semuaHari.map(function (h) { return h.getAttribute('data-hari-layar'); });
        var kotakCari = bagian.querySelector('[data-cari-acara]');
        var tombolSekarang = bagian.querySelector('[data-sekarang]');
        var statusCari = bagian.querySelector('[data-cari-status]');
        var kosongCari = bagian.querySelector('[data-cari-kosong]');
        var alatCari = bagian.querySelector('[data-alat-cari]');
        var aktif = null;

        // ---------- Tab hari ----------
        var pilihHari = function (tanggal, tulisAlamat) {
            if (daftarTanggal.indexOf(tanggal) < 0) {
                return;
            }
            aktif = tanggal;
            semuaHari.forEach(function (h) {
                h.toggleAttribute('data-hari-aktif', h.getAttribute('data-hari-layar') === tanggal);
            });
            tabHari.forEach(function (t) {
                if (t.getAttribute('data-hari') === tanggal) {
                    t.setAttribute('aria-current', 'true');
                } else {
                    t.removeAttribute('aria-current');
                }
            });
            if (tulisAlamat && window.history && history.replaceState) {
                var url = new URL(window.location.href);
                url.searchParams.delete('hari');
                url.hash = 'hari-' + tanggal;
                history.replaceState(null, '', url.toString());
            }
        };

        var hariDariAlamat = function () {
            var hash = /^#hari-(\d{4}-\d{2}-\d{2})$/.exec(window.location.hash);
            if (hash && daftarTanggal.indexOf(hash[1]) >= 0) {
                return hash[1];
            }
            var kueri = new URLSearchParams(window.location.search).get('hari');
            return kueri && daftarTanggal.indexOf(kueri) >= 0 ? kueri : null;
        };

        if (semuaHari.length) {
            pilihHari(hariDariAlamat() || bagian.getAttribute('data-hari-bawaan') || daftarTanggal[0], false);
            bagian.setAttribute('data-tab-siap', '');
            // Alamat `#hari-…` membuat peramban melompat ke panel; kembalikan ke awal bagian.
            if (hariDariAlamat() && /^#hari-/.test(window.location.hash)) {
                requestAnimationFrame(function () {
                    bagian.scrollIntoView({ block: 'start' });
                });
            }
        }

        tabHari.forEach(function (t) {
            t.addEventListener('click', function (e) {
                e.preventDefault();
                if (kotakCari && kotakCari.value !== '') {
                    kotakCari.value = '';
                    saring();
                }
                pilihHari(t.getAttribute('data-hari'), true);
            });
        });

        window.addEventListener('hashchange', function () {
            var tanggal = hariDariAlamat();
            if (tanggal && tanggal !== aktif) {
                pilihHari(tanggal, false);
            }
        });

        // ---------- Cari acara ----------
        var semuaAcara = Array.prototype.slice.call(bagian.querySelectorAll('[data-acara-layar]'));

        var cocok = function (acara, kata) {
            var teks = acara.getAttribute('data-cari') || '';
            var rapat = teks.replace(/\s+/g, '');
            return kata.every(function (k) {
                return teks.indexOf(k) >= 0 || rapat.indexOf(k) >= 0;
            });
        };

        var saring = function () {
            var teks = normal(kotakCari ? kotakCari.value : '');
            if (teks === '') {
                bagian.removeAttribute('data-mencari');
                semuaAcara.forEach(function (a) { a.hidden = false; });
                semuaHari.forEach(function (h) { h.hidden = false; });
                if (statusCari) statusCari.textContent = '';
                if (kosongCari) kosongCari.hidden = true;
                return;
            }
            var kata = teks.split(' ');
            var jumlah = 0;
            bagian.setAttribute('data-mencari', '');
            semuaHari.forEach(function (h) {
                var ada = 0;
                h.querySelectorAll('[data-acara-layar]').forEach(function (a) {
                    var ya = cocok(a, kata);
                    a.hidden = !ya;
                    if (ya) ada++;
                });
                h.hidden = ada === 0;
                jumlah += ada;
            });
            if (statusCari) {
                statusCari.textContent = jumlah ? jumlah + ' acara cocok di semua hari.' : '';
            }
            if (kosongCari) kosongCari.hidden = jumlah > 0;
        };

        if (kotakCari) {
            kotakCari.addEventListener('input', saring);
        }

        // ---------- Sekarang ----------
        var hariIni = tanggalWib();

        if (tombolSekarang && daftarTanggal.indexOf(hariIni) >= 0) {
            tombolSekarang.hidden = false;
            tombolSekarang.addEventListener('click', function () {
                var tanggal = tanggalWib();
                if (daftarTanggal.indexOf(tanggal) < 0) {
                    return;
                }
                if (kotakCari) {
                    kotakCari.value = '';
                    saring();
                }
                pilihHari(tanggal, true);
                var kini = menitWib();
                var panel = semuaHari[daftarTanggal.indexOf(tanggal)];
                var acara = Array.prototype.slice.call(panel.querySelectorAll('[data-acara-layar]'));
                var tujuan = null;
                acara.forEach(function (a) {
                    var jam = keMenit(a.getAttribute('data-jam'));
                    if (jam !== null && kini !== null && jam <= kini) {
                        tujuan = a;
                    }
                });
                tujuan = tujuan || acara[0];
                if (!tujuan) {
                    return;
                }
                var reduksi = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                tujuan.scrollIntoView({ block: 'center', behavior: reduksi ? 'auto' : 'smooth' });
                tujuan.focus({ preventScroll: true });
                tujuan.setAttribute('data-sorot', '');
                setTimeout(function () {
                    tujuan.removeAttribute('data-sorot');
                }, 3000);
            });
        }

        if (alatCari) {
            alatCari.hidden = false;
        }

        // ---------- Pratinjau saat diminta ----------
        var lebar = bagian.getAttribute('data-lebar') || 'w-44';
        var aspek = bagian.getAttribute('data-aspek') || 'aspect-video';
        var antre = [];
        var dimuat = 0;
        var generasi = 0;
        var terbuka = null;

        var lanjut = function () {
            while (dimuat < SEKALIGUS && antre.length) {
                pasang(antre.shift());
            }
        };

        var pasang = function (tempat) {
            var bingkai = document.createElement('iframe');
            var milik = generasi;
            var selesai = false;
            var beres = function () {
                if (selesai || milik !== generasi) {
                    return;
                }
                selesai = true;
                dimuat--;
                tempat.setAttribute('data-pratinjau-dimuat', '');
                lanjut();
            };

            dimuat++;
            bingkai.className = 'pointer-events-none block size-full border-0';
            bingkai.setAttribute('tabindex', '-1');
            bingkai.setAttribute('aria-hidden', 'true');
            bingkai.setAttribute('title', 'Pratinjau slide');
            bingkai.addEventListener('load', beres);
            bingkai.addEventListener('error', beres);
            // Bila bingkai tidak pernah selesai, antrean tetap jalan.
            setTimeout(beres, 15000);
            bingkai.src = tempat.getAttribute('data-pratinjau-layar');
            tempat.appendChild(bingkai);
        };

        var tutup = function () {
            if (!terbuka) {
                return;
            }
            generasi++;
            antre = [];
            dimuat = 0;
            terbuka.tempat.textContent = '';
            terbuka.tempat.hidden = true;
            terbuka.tombol.setAttribute('aria-expanded', 'false');
            var label = terbuka.tombol.querySelector('[data-pratinjau-teks]');
            if (label) label.textContent = 'Pratinjau';
            terbuka = null;
        };

        var buka = function (tombol, tempat, acara) {
            tutup();
            acara.querySelectorAll('[data-tautan-layar]').forEach(function (t) {
                var a = t.querySelector('a');
                var nomor = t.querySelector('[data-nomor-tampilan]');
                if (!a) {
                    return;
                }
                var alamat = new URL(a.href);
                alamat.searchParams.set('pratinjau', '1');
                var kartu = document.createElement('a');
                kartu.href = a.href;
                kartu.target = '_blank';
                kartu.rel = 'noopener';
                kartu.className = 'grid ' + lebar + ' grid-cols-[auto_minmax(0,1fr)] items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-50 p-1.5 text-sm leading-tight font-semibold break-words text-primary-800 hover:border-primary-300 focus:outline-none focus:ring-4 focus:ring-primary-300';
                var gambar = document.createElement('span');
                gambar.className = 'col-span-2 block overflow-hidden rounded-md bg-black ' + aspek;
                gambar.setAttribute('data-pratinjau-layar', alamat.toString());
                gambar.setAttribute('aria-hidden', 'true');
                var no = document.createElement('span');
                no.className = 'layar-nomor';
                no.textContent = nomor ? nomor.textContent : '';
                var label = document.createElement('span');
                label.textContent = t.getAttribute('data-label-penuh') || a.textContent;
                var baru = document.createElement('span');
                baru.className = 'sr-only';
                baru.textContent = ' (membuka tab baru)';
                kartu.appendChild(gambar);
                kartu.appendChild(no);
                kartu.appendChild(label);
                kartu.appendChild(baru);
                tempat.appendChild(kartu);
                antre.push(gambar);
            });
            tempat.hidden = false;
            tombol.setAttribute('aria-expanded', 'true');
            var teks = tombol.querySelector('[data-pratinjau-teks]');
            if (teks) teks.textContent = 'Tutup';
            terbuka = { tombol: tombol, tempat: tempat };
            lanjut();
        };

        bagian.querySelectorAll('[data-pratinjau-acara]').forEach(function (tombol) {
            var acara = tombol.closest('[data-acara-layar]');
            var tempat = acara && acara.querySelector('[data-pratinjau-tempat]');
            if (!tempat) {
                return;
            }
            tombol.hidden = false;
            tombol.addEventListener('click', function () {
                if (terbuka && terbuka.tombol === tombol) {
                    tutup();
                } else {
                    buka(tombol, tempat, acara);
                }
            });
        });
    }

    // ---------- Salin alamat ----------
    if (!navigator.clipboard || !window.isSecureContext) {
        return;
    }

    var status = document.querySelector('[data-salin-status]');

    document.querySelectorAll('[data-salin-alamat]').forEach(function (tombol) {
        var label = tombol.querySelector('span');
        var pewaktu = null;

        tombol.classList.remove('hidden');
        tombol.classList.add('inline-flex');
        tombol.addEventListener('click', function () {
            navigator.clipboard.writeText(tombol.getAttribute('data-salin-alamat')).then(function () {
                if (label) {
                    label.textContent = 'Tersalin';
                }
                tombol.setAttribute('data-tersalin', '');
                if (status) {
                    status.textContent = 'Alamat tersalin.';
                }
                clearTimeout(pewaktu);
                pewaktu = setTimeout(function () {
                    if (label) {
                        label.textContent = 'Salin';
                    }
                    tombol.removeAttribute('data-tersalin');
                }, 2000);
            }).catch(function () {
                if (status) {
                    status.textContent = 'Alamat belum tersalin. Pilih alamatnya lalu salin manual.';
                }
            });
        });
    });
})();
