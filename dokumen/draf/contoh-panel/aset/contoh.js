/*
 * Perilaku contoh tampilan F18-04 (bukan kode panel). Usulan untuk
 * F18-05 sampai F18-07 dan F18-11:
 * - lipat menu kiri dan kolom kanan di layar lebar, diingat per perangkat
 *   (localStorage, dibungkus try/catch);
 * - kolom kanan sebagai laci di bawah 1280 px dan laci umum (Sesi & UPP,
 *   Impor Excel, Beri kode): Esc, klik di luar, fokus dijaga dan kembali;
 * - menu ⋮ dan menu unduh (papan ketik: panah, Home, End, Esc);
 * - jendela konfirmasi, termasuk "ketik HAPUS";
 * - bilah simpan menempel dan peringatan tinggalkan halaman;
 * - Pasal DQ hanya bila Ket. = DQ; segmen status menyaring baris.
 * Dimuat di <head> supaya pilihan lipat terpasang sebelum halaman tampil.
 */
(function () {
    'use strict';

    var akar = document.documentElement;
    var LEBAR_KANAN = '(min-width: 80rem)';

    function baca(kunci) {
        try {
            return window.localStorage.getItem(kunci);
        } catch (e) {
            return null;
        }
    }

    function simpan(kunci, nilai) {
        try {
            window.localStorage.setItem(kunci, nilai);
        } catch (e) {
            // Tanpa penyimpanan: tetap jalan, hanya tidak diingat.
        }
    }

    if (baca('contoh-sidebar') === 'lipat') {
        akar.setAttribute('data-sidebar-lipat', '');
    }
    if (baca('contoh-kolom-kanan') === 'lipat') {
        akar.setAttribute('data-kanan-lipat', '');
    }

    function semua(pilih, dalam) {
        return Array.prototype.slice.call((dalam || document).querySelectorAll(pilih));
    }

    var BISA_FOKUS = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), summary, [tabindex]:not([tabindex="-1"])';

    function terlihat(el) {
        return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
    }

    /* ---------- Pesan singkat ---------- */
    var waktuPesan;
    function pesan(teks) {
        var el = document.querySelector('[data-pesan-singkat]');
        if (!el) {
            return;
        }
        el.textContent = teks;
        el.hidden = false;
        clearTimeout(waktuPesan);
        waktuPesan = setTimeout(function () {
            el.hidden = true;
        }, 2600);
    }

    /* ---------- Laci: menu kiri (ponsel), kolom kanan (<1280 px), laci umum ---------- */
    var laciTerbuka = null;
    var pemicuLaci = null;

    function latar() {
        return document.querySelector('[data-latar]');
    }

    function bukaLaci(el, pemicu) {
        if (laciTerbuka && laciTerbuka !== el) {
            tutupLaci(true);
        }
        laciTerbuka = el;
        pemicuLaci = pemicu || document.activeElement;
        if (el.hasAttribute('data-laci')) {
            el.hidden = false;
        } else {
            el.setAttribute('data-terbuka', '');
        }
        if (latar()) {
            latar().hidden = false;
        }
        if (pemicu) {
            pemicu.setAttribute('aria-expanded', 'true');
        }
        document.body.classList.add('overflow-hidden');
        setTimeout(function () {
            var pertama = semua(BISA_FOKUS, el).filter(terlihat)[0];
            (pertama || el).focus();
        }, 30);
    }

    function tutupLaci(tanpaFokus) {
        var el = laciTerbuka;
        if (!el) {
            return;
        }
        if (el.hasAttribute('data-laci')) {
            el.hidden = true;
        } else {
            el.removeAttribute('data-terbuka');
        }
        if (latar()) {
            latar().hidden = true;
        }
        semua('[aria-expanded="true"][data-buka-kanan], [aria-expanded="true"][data-buka-laci], [aria-expanded="true"][data-buka-menu]').forEach(function (b) {
            b.setAttribute('aria-expanded', 'false');
        });
        document.body.classList.remove('overflow-hidden');
        laciTerbuka = null;
        if (!tanpaFokus && pemicuLaci && pemicuLaci.focus) {
            pemicuLaci.focus();
        }
    }

    function bukaKanan(slot, pemicu) {
        var kanan = document.getElementById('kolom-kanan');
        if (!kanan) {
            return;
        }
        var bagian = slot ? document.getElementById('kanan-' + slot) : null;
        if (bagian) {
            bagian.open = true;
        }
        if (window.matchMedia(LEBAR_KANAN).matches) {
            if (akar.hasAttribute('data-kanan-lipat')) {
                aturKanan(false);
            }
        } else {
            bukaLaci(kanan, pemicu);
        }
        if (bagian) {
            setTimeout(function () {
                kanan.scrollTop = Math.max(0, bagian.offsetTop - 64);
            }, 40);
        }
    }

    function aturKanan(lipat) {
        if (lipat) {
            akar.setAttribute('data-kanan-lipat', '');
        } else {
            akar.removeAttribute('data-kanan-lipat');
        }
        semua('[data-lipat-kanan]').forEach(function (t) {
            t.setAttribute('aria-pressed', lipat ? 'true' : 'false');
        });
        simpan('contoh-kolom-kanan', lipat ? 'lipat' : 'buka');
    }

    /* ---------- Menu ⋮ dan menu unduh ---------- */
    var menuTerbuka = null;

    function tutupMenu(kembalikanFokus) {
        if (!menuTerbuka) {
            return;
        }
        var m = menuTerbuka;
        m.isi.hidden = true;
        m.pemicu.setAttribute('aria-expanded', 'false');
        menuTerbuka = null;
        if (kembalikanFokus) {
            m.pemicu.focus();
        }
    }

    function letakkanMenu(pemicu, isi) {
        var r = pemicu.getBoundingClientRect();
        isi.style.top = '0px';
        isi.style.left = '0px';
        var lebar = isi.offsetWidth;
        var tinggi = isi.offsetHeight;
        var kiri = Math.min(Math.max(8, r.right - lebar), window.innerWidth - lebar - 8);
        var atas = r.bottom + 4;
        if (atas + tinggi > window.innerHeight - 8 && r.top - tinggi - 4 > 8) {
            atas = r.top - tinggi - 4;
        }
        isi.style.left = kiri + 'px';
        isi.style.top = atas + 'px';
    }

    function butirMenu(isi) {
        return semua('[role^="menuitem"]', isi);
    }

    function bukaMenu(pemicu) {
        var isi = pemicu.parentElement.querySelector('[data-menu-aksi-isi]');
        tutupMenu(false);
        isi.hidden = false;
        pemicu.setAttribute('aria-expanded', 'true');
        letakkanMenu(pemicu, isi);
        menuTerbuka = { pemicu: pemicu, isi: isi };
        var butir = butirMenu(isi).filter(function (b) {
            return !b.hasAttribute('data-kertas');
        });
        if (butir[0]) {
            butir[0].focus();
        }
    }

    /* ---------- Jendela konfirmasi ---------- */
    function konfirmasi(sumber, lanjut) {
        var dialog = document.getElementById('jendela-konfirmasi');
        if (!dialog || typeof dialog.showModal !== 'function') {
            if (window.confirm(sumber.getAttribute('data-konfirmasi'))) {
                lanjut();
            }
            return;
        }
        var setuju = dialog.querySelector('[data-konfirmasi-setuju]');
        var ketikWadah = dialog.querySelector('[data-konfirmasi-ketik-wadah]');
        var ketik = dialog.querySelector('[data-konfirmasi-ketik]');
        var kata = sumber.getAttribute('data-konfirmasi-ketik');
        var utama = sumber.getAttribute('data-konfirmasi-jenis') === 'utama';

        dialog.querySelector('#jendela-konfirmasi-judul').textContent = sumber.getAttribute('data-konfirmasi-judul') || 'Lanjutkan?';
        dialog.querySelector('#jendela-konfirmasi-isi').textContent = sumber.getAttribute('data-konfirmasi');
        setuju.textContent = sumber.getAttribute('data-konfirmasi-tombol') || 'Lanjutkan';
        setuju.className = setuju.className.replace(/bg-\S+|hover:bg-\S+|focus:ring-red-300|focus:ring-primary-300/g, '').trim()
            + (utama ? ' bg-primary-900 hover:bg-primary-800 focus:ring-primary-300' : ' bg-red-700 hover:bg-red-800 focus:ring-red-300');
        ketikWadah.hidden = !kata;
        ketik.value = '';
        setuju.disabled = !!kata;
        if (kata) {
            dialog.querySelector('[data-konfirmasi-kata]').textContent = kata;
            ketik.oninput = function () {
                setuju.disabled = ketik.value.trim().toUpperCase() !== kata;
            };
        }
        dialog.returnValue = '';
        dialog.onclose = function () {
            if (dialog.returnValue === 'ya') {
                lanjut();
            }
            if (sumber.focus) {
                sumber.focus();
            }
        };
        dialog.showModal();
        if (kata) {
            ketik.focus();
        }
    }

    function jalankanAksi(sumber) {
        var aksi = sumber.getAttribute('data-aksi') || '';
        if (aksi.indexOf('kosongkan:') === 0) {
            var kotak = aksi.split(':')[1];
            semua('[data-kotak="' + kotak + '"]').forEach(function (i) {
                i.value = '';
                i.dispatchEvent(new Event('input', { bubbles: true }));
            });
            pesan('Kolom dikosongkan. Tekan Simpan hasil untuk menyimpan.');
            return;
        }
        pesan('Contoh: tidak ada data yang diubah.');
    }

    /* ---------- Bilah simpan menempel ---------- */
    function nilaiIsian(el) {
        return el.type === 'checkbox' || el.type === 'radio' ? (el.checked ? '1' : '0') : el.value;
    }

    function pasangBilahSimpan() {
        var bilah = document.querySelector('[data-bilah-simpan]');
        var formulir = semua('[data-formulir-simpan]');
        if (!bilah || !formulir.length) {
            return;
        }
        var awal = new Map();
        var aktif = null;

        function catat() {
            formulir.forEach(function (f) {
                semua('input, select, textarea', f).forEach(function (el) {
                    awal.set(el, nilaiIsian(el));
                });
            });
        }

        function periksa() {
            var ada = false;
            formulir.forEach(function (f) {
                var berubahF = false;
                semua('[data-bagian-formulir]', f).forEach(function (b) {
                    var berubah = semua('input, select, textarea', b).some(function (el) {
                        return awal.get(el) !== nilaiIsian(el);
                    });
                    var tanda = b.querySelector('[data-tanda-diubah]');
                    if (tanda) {
                        tanda.hidden = !berubah;
                    }
                    berubahF = berubahF || berubah;
                });
                if (!f.querySelector('[data-bagian-formulir]')) {
                    berubahF = semua('input, select, textarea', f).some(function (el) {
                        return awal.get(el) !== nilaiIsian(el);
                    });
                    var tandaF = f.querySelector('[data-tanda-diubah]');
                    if (tandaF) {
                        tandaF.hidden = !berubahF;
                    }
                }
                if (berubahF) {
                    aktif = f;
                }
                ada = ada || berubahF;
            });
            bilah.hidden = !ada;
            if (ada) {
                document.body.setAttribute('data-ada-perubahan', '');
                var tombol = bilah.querySelector('[data-bilah-simpan-tombol]');
                var label = aktif.getAttribute('data-label-simpan');
                tombol.lastChild.textContent = label || 'Simpan';
            } else {
                document.body.removeAttribute('data-ada-perubahan');
            }
        }

        function selesaiSimpan(e) {
            if (e) {
                e.preventDefault();
            }
            catat();
            periksa();
            pesan('Tersimpan (contoh: tidak ada data yang dikirim).');
        }

        catat();
        formulir.forEach(function (f) {
            f.addEventListener('input', periksa);
            f.addEventListener('change', periksa);
            f.addEventListener('submit', selesaiSimpan);
            f.addEventListener('reset', function () {
                setTimeout(periksa, 0);
            });
        });
        bilah.querySelector('[data-bilah-simpan-tombol]').addEventListener('click', function () {
            selesaiSimpan();
        });
        window.addEventListener('beforeunload', function (e) {
            if (document.body.hasAttribute('data-ada-perubahan')) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    }

    /* ---------- Pasang ---------- */
    function pasang() {
        semua('[data-lipat-sidebar]').forEach(function (t) {
            t.setAttribute('aria-pressed', akar.hasAttribute('data-sidebar-lipat') ? 'true' : 'false');
            t.addEventListener('click', function () {
                var lipat = !akar.hasAttribute('data-sidebar-lipat');
                if (lipat) {
                    akar.setAttribute('data-sidebar-lipat', '');
                } else {
                    akar.removeAttribute('data-sidebar-lipat');
                }
                t.setAttribute('aria-pressed', lipat ? 'true' : 'false');
                simpan('contoh-sidebar', lipat ? 'lipat' : 'buka');
            });
        });

        semua('[data-lipat-kanan]').forEach(function (t) {
            t.setAttribute('aria-pressed', akar.hasAttribute('data-kanan-lipat') ? 'true' : 'false');
            t.addEventListener('click', function () {
                aturKanan(!akar.hasAttribute('data-kanan-lipat'));
            });
        });

        semua('[data-buka-menu]').forEach(function (t) {
            t.addEventListener('click', function () {
                bukaLaci(document.getElementById('menu-laci'), t);
            });
        });
        semua('[data-tutup-menu], [data-tutup-laci]').forEach(function (t) {
            t.addEventListener('click', function () {
                tutupLaci();
            });
        });
        semua('[data-tutup-kanan]').forEach(function (t) {
            t.addEventListener('click', function () {
                if (window.matchMedia(LEBAR_KANAN).matches) {
                    aturKanan(true);
                } else {
                    tutupLaci();
                }
            });
        });
        semua('[data-buka-kanan]').forEach(function (t) {
            t.addEventListener('click', function () {
                bukaKanan(t.getAttribute('data-buka-kanan'), t);
            });
        });
        semua('[data-buka-kanan-tautan]').forEach(function (t) {
            t.addEventListener('click', function (e) {
                e.preventDefault();
                bukaKanan(t.getAttribute('data-buka-kanan-tautan'), t);
            });
        });
        semua('[data-buka-laci]').forEach(function (t) {
            t.addEventListener('click', function () {
                bukaLaci(document.getElementById(t.getAttribute('data-buka-laci')), t);
            });
        });
        if (latar()) {
            latar().addEventListener('click', function () {
                tutupLaci();
            });
        }
        window.matchMedia(LEBAR_KANAN).addEventListener('change', function (m) {
            if (m.matches && laciTerbuka && laciTerbuka.id === 'kolom-kanan') {
                tutupLaci(true);
            }
        });

        // Menu ⋮ dan menu unduh.
        semua('[data-menu-aksi-pemicu]').forEach(function (p) {
            p.addEventListener('click', function (e) {
                e.stopPropagation();
                if (menuTerbuka && menuTerbuka.pemicu === p) {
                    tutupMenu(false);
                } else {
                    bukaMenu(p);
                }
            });
        });
        document.addEventListener('click', function (e) {
            if (menuTerbuka && !menuTerbuka.isi.contains(e.target)) {
                tutupMenu(false);
            }
        });
        window.addEventListener('scroll', function () {
            tutupMenu(false);
        }, true);
        window.addEventListener('resize', function () {
            tutupMenu(false);
        });
        semua('[data-menu-aksi-isi]').forEach(function (isi) {
            isi.addEventListener('keydown', function (e) {
                var butir = butirMenu(isi);
                var i = butir.indexOf(document.activeElement);
                var ke = { ArrowDown: i + 1, ArrowUp: i - 1, Home: 0, End: butir.length - 1 }[e.key];
                if (ke !== undefined) {
                    e.preventDefault();
                    butir[(ke + butir.length) % butir.length].focus();
                } else if (e.key === 'Tab') {
                    tutupMenu(false);
                }
            });
            semua('[role="menuitem"]', isi).forEach(function (b) {
                b.addEventListener('click', function (e) {
                    var lipatan = b.getAttribute('data-buka-lipatan');
                    if (lipatan) {
                        e.preventDefault();
                        tutupMenu(false);
                        var d = document.getElementById(lipatan);
                        d.open = true;
                        d.scrollIntoView({ block: 'start', behavior: 'smooth' });
                        d.querySelector('summary').focus({ preventScroll: true });
                        return;
                    }
                    if (b.hasAttribute('data-contoh-unduh')) {
                        e.preventDefault();
                        tutupMenu(true);
                        pesan('Contoh: unduhan tidak dibuat.');
                    }
                });
            });
            semua('[data-kertas]', isi).forEach(function (k) {
                k.addEventListener('click', function (e) {
                    e.stopPropagation();
                    semua('[data-kertas]', isi).forEach(function (lain) {
                        var pilih = lain === k;
                        lain.setAttribute('aria-checked', pilih ? 'true' : 'false');
                        lain.classList.toggle('border-gray-900', pilih);
                        lain.classList.toggle('text-gray-900', pilih);
                        lain.classList.toggle('border-gray-200', !pilih);
                    });
                });
            });
        });

        // Konfirmasi (di menu ⋮, laci, atau tombol biasa).
        semua('[data-konfirmasi]').forEach(function (b) {
            b.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                tutupMenu(false);
                konfirmasi(b, function () {
                    jalankanAksi(b);
                });
            });
        });

        // Tautan dan tombol yang belum punya contoh.
        semua('[data-contoh-tautan]').forEach(function (t) {
            t.addEventListener('click', function (e) {
                e.preventDefault();
                tutupMenu(false);
                pesan('Contoh: halaman ini tidak termasuk contoh.');
            });
        });
        semua('[data-contoh-unduh]').forEach(function (t) {
            if (!t.closest('[data-menu-aksi-isi]')) {
                t.addEventListener('click', function (e) {
                    e.preventDefault();
                    pesan('Contoh: unduhan tidak dibuat.');
                });
            }
        });
        semua('[data-contoh-simpan]').forEach(function (t) {
            t.addEventListener('click', function () {
                pesan('Tersimpan (contoh: tidak ada data yang dikirim).');
            });
        });
        semua('[data-contoh-sakelar]').forEach(function (t) {
            t.addEventListener('change', function () {
                pesan(t.checked ? 'Halaman Jadwal tampil untuk umum (contoh).' : 'Halaman Jadwal disembunyikan (contoh).');
            });
        });

        // Tab hari (di panel tautan biasa; di contoh hanya penanda).
        semua('[data-contoh-tab]').forEach(function (t) {
            t.addEventListener('click', function (e) {
                e.preventDefault();
                semua('a', t.closest('nav')).forEach(function (lain) {
                    var pilih = lain === t;
                    lain.classList.toggle('border-primary-900', pilih);
                    lain.classList.toggle('text-gray-900', pilih);
                    lain.classList.toggle('border-transparent', !pilih);
                    lain.classList.toggle('text-gray-600', !pilih);
                    if (pilih) {
                        lain.setAttribute('aria-current', 'page');
                    } else {
                        lain.removeAttribute('aria-current');
                    }
                });
                if (t.textContent.indexOf('Rabu') === -1) {
                    pesan('Contoh: hanya hari Rabu yang berisi baris.');
                }
            });
        });

        // Isi berurutan dan Saringan lanjutan: buka-tutup panel.
        semua('[data-buka-isi-berurutan], [data-buka-saringan-lanjutan]').forEach(function (t) {
            t.addEventListener('click', function () {
                var panel = document.getElementById(t.getAttribute('aria-controls'));
                panel.hidden = !panel.hidden;
                t.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
            });
        });
        semua('[data-centang-babak], [data-centang-kelompok]').forEach(function (c) {
            c.addEventListener('change', function () {
                if (c.hasAttribute('data-centang-kelompok')) {
                    var wadah = c.closest('[data-kelompok-sesi]') || c.closest('section');
                    semua('[data-centang-babak]', wadah).forEach(function (b) {
                        b.checked = c.checked;
                    });
                }
                var jumlah = semua('[data-centang-babak]').filter(function (b) {
                    return b.checked;
                }).length;
                semua('[data-jumlah-centang]').forEach(function (j) {
                    j.textContent = jumlah;
                });
            });
        });

        // Pasal DQ hanya bila Ket. = DQ (K391 butir 3); isinya tidak dihapus.
        semua('[data-kotak="keterangan"]').forEach(function (s) {
            s.addEventListener('change', function () {
                var pasal = s.parentElement.querySelector('[data-pasal]');
                pasal.hidden = s.value !== 'DQ';
                if (!pasal.hidden) {
                    pasal.querySelector('input').focus();
                }
            });
        });

        // Isi peringkat dari prestasi (contoh sederhana per heat).
        semua('[data-contoh-isi-peringkat]').forEach(function (t) {
            t.addEventListener('click', function () {
                tutupMenu(false);
                var perHeat = {};
                semua('[data-baris-hasil]').forEach(function (tr) {
                    var heat = tr.cells[0].textContent.trim();
                    var prestasi = parseFloat((tr.querySelector('.kotak-prestasi').value || '').replace(',', '.'));
                    var ket = tr.querySelector('[data-kotak="keterangan"]').value;
                    (perHeat[heat] = perHeat[heat] || []).push({ tr: tr, p: ket || isNaN(prestasi) ? null : prestasi });
                });
                Object.keys(perHeat).forEach(function (h) {
                    var urut = perHeat[h].filter(function (x) {
                        return x.p !== null;
                    }).sort(function (a, b) {
                        return a.p - b.p;
                    });
                    perHeat[h].forEach(function (x) {
                        var kotak = x.tr.querySelector('[data-kotak="peringkat"]');
                        kotak.value = x.p === null ? '' : String(urut.indexOf(x) + 1);
                        kotak.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                });
                pesan('Peringkat diisi dari prestasi. Periksa, lalu Simpan hasil.');
            });
        });

        // Segmen status menyaring baris tabel Rekap.
        semua('[data-segmen-status] button').forEach(function (b) {
            b.addEventListener('click', function () {
                var nilai = b.getAttribute('data-nilai');
                semua('button', b.parentElement).forEach(function (lain) {
                    lain.setAttribute('aria-pressed', lain === b ? 'true' : 'false');
                });
                var no = 0;
                semua('[data-baris-rekap]').forEach(function (tr) {
                    var tampil = !nilai || tr.getAttribute('data-status') === nilai;
                    tr.hidden = !tampil;
                    if (tampil) {
                        no += 1;
                        tr.querySelector('[data-no]').textContent = no;
                    }
                });
                var info = document.querySelector('[data-info-tabel]');
                var total = b.querySelector('span') ? b.querySelector('span').textContent : '';
                if (info) {
                    info.textContent = 'Menampilkan 1–' + no + ' dari ' + total + ' baris';
                }
            });
        });
        semua('[data-cari-tabel]').forEach(function (c) {
            c.addEventListener('input', function () {
                var kata = c.value.trim().toLowerCase();
                semua('[data-baris-rekap]').forEach(function (tr) {
                    tr.hidden = kata !== '' && tr.textContent.toLowerCase().indexOf(kata) === -1;
                });
            });
        });

        pasangBilahSimpan();

        // Esc menutup menu lalu laci; Tab tetap di dalam laci yang terbuka.
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (menuTerbuka) {
                    tutupMenu(true);
                } else if (laciTerbuka) {
                    tutupLaci();
                }
                return;
            }
            if (e.key === 'Tab' && laciTerbuka) {
                var daftar = semua(BISA_FOKUS, laciTerbuka).filter(terlihat);
                if (!daftar.length) {
                    return;
                }
                var awal = daftar[0];
                var akhir = daftar[daftar.length - 1];
                if (e.shiftKey && document.activeElement === awal) {
                    e.preventDefault();
                    akhir.focus();
                } else if (!e.shiftKey && document.activeElement === akhir) {
                    e.preventDefault();
                    awal.focus();
                } else if (!laciTerbuka.contains(document.activeElement)) {
                    e.preventDefault();
                    awal.focus();
                }
            }
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                var cari = document.getElementById('cari-menu');
                if (cari && terlihat(cari)) {
                    e.preventDefault();
                    cari.focus();
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasang);
    } else {
        pasang();
    }
}());
