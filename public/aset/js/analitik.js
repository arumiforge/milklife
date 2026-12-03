/**
 * Analitik admin (F13-13). Halaman `admin/analitik` berisi empat tab; data
 * setiap tab (JSON dari `AnalitikBagian`: angka, grafik, tabel) diambil dari
 * `data-alamat` panel saat tab pertama kali dibuka, lalu digambar di sini:
 *
 * - kartu angka di `[data-angka-bagian]`;
 * - grafik ApexCharts (`aset/vendor/apexcharts`) di `[data-grafik-bagian]`,
 *   gaya dan warna sama dengan grafik dasbor lama (`gambarLentur()`,
 *   `jarangkan()`: label sumbu dijarangkan dan grafik digambar ulang saat
 *   batas ponsel 640 px dilewati). Jenis grafik dari server: kolom, batang
 *   (mendatar, untuk label panjang), donat, garis, peta (heatmap), dan
 *   sebaran (pilih nomor: histogram dan kotak per babak);
 * - tabel data di `[data-tabel-bagian]`, satu `<details>` per tabel, sel
 *   ditulis lewat `TabelAdmin.bentuk.*` lalu diurus `TabelAdmin.buatKlien()`
 *   (urut, cari, halaman). Tabel inilah pengganti teks grafik; tautan
 *   "Lihat tabel" di kartu grafik membuka tabelnya. Tombol Excel membawa
 *   saringan yang sama.
 *
 * Saringan `#saringan-analitik` ditulis ke alamat halaman (`?ku=…`) dan
 * membuat semua tab dimuat ulang. Tab aktif ada di `#<bagian>`. Tombol Muat
 * ulang data mengirim `segar=1` (melewati tembolok server 60 detik).
 */
(function () {
    'use strict';

    var konfigurasi = document.getElementById('data-analitik');
    var akar = document.getElementById('analitik');

    if (!konfigurasi || !akar) {
        return;
    }

    // ApexCharts menyisipkan <style>; nonce CSP supaya tidak ditolak (F7-32, K127).
    var nonceGaya = konfigurasi.getAttribute('data-nonce-gaya') || undefined;
    var formulir = document.getElementById('saringan-analitik');
    var panel = Array.prototype.slice.call(akar.querySelectorAll('[data-bagian]'));
    var tombolTab = Array.prototype.slice.call(akar.querySelectorAll('[data-tab-analitik]'));

    var WARNA = {
        biru: '#234987',
        biruTua: '#021F7B',
        oranye: '#E85F31',
        biruMuda: '#9BCCEC',
        hijau: '#0E9F6E',
        toska: '#12ADBD',
        ungu: '#7E3AF2',
        merahMuda: '#E74694',
        kuning: '#E3A008',
        merah: '#E02424',
        abu: '#9CA3AF',
        garis: '#EEF2F7',
        label: '#6B7280'
    };
    var URUT_WARNA = ['biru', 'oranye', 'toska', 'ungu', 'merahMuda', 'hijau', 'kuning', 'biruMuda', 'merah', 'abu'];

    var LEBAR = {
        penuh: 'lg:col-span-6',
        separuh: 'lg:col-span-3',
        sepertiga: 'lg:col-span-2'
    };

    var angkaId = new Intl.NumberFormat('id-ID');

    function angka(n) {
        return angkaId.format(Number(n || 0));
    }

    function rupiah(n) {
        return 'Rp ' + angka(Math.round(n || 0));
    }

    function rupiahRingkas(n) {
        n = Number(n || 0);
        if (n >= 1e9) { return 'Rp ' + (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M'; }
        if (n >= 1e6) { return 'Rp ' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt'; }
        if (n >= 1e3) { return 'Rp ' + (n / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb'; }
        return 'Rp ' + angka(n);
    }

    function escape(teks) {
        return window.TabelAdmin ? window.TabelAdmin.escape(teks) : String(teks === null || teks === undefined ? '' : teks)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function jumlah(daftar) {
        return (daftar || []).reduce(function (a, b) { return a + Number(b || 0); }, 0);
    }

    function warna(nama, i) {
        return WARNA[nama] || WARNA[URUT_WARNA[i % URUT_WARNA.length]];
    }

    function gabung(a, b) {
        var hasil = Array.isArray(a) ? a.slice() : Object.assign({}, a);
        Object.keys(b).forEach(function (k) {
            var nilai = b[k];
            if (nilai && typeof nilai === 'object' && !Array.isArray(nilai) && hasil[k] && typeof hasil[k] === 'object' && !Array.isArray(hasil[k])) {
                hasil[k] = gabung(hasil[k], nilai);
            } else {
                hasil[k] = nilai;
            }
        });
        return hasil;
    }

    // Pengaturan bersama, sama dengan grafik dasbor lama.
    var dasar = {
        chart: {
            nonce: nonceGaya,
            fontFamily: 'inherit',
            foreColor: WARNA.label,
            toolbar: { show: false },
            zoom: { enabled: false },
            animations: { enabled: true, speed: 400 },
            parentHeightOffset: 0
        },
        dataLabels: { enabled: false },
        grid: { show: true, borderColor: WARNA.garis, strokeDashArray: 4, padding: { left: 8, right: 8, top: 0, bottom: 0 } },
        legend: { fontSize: '13px', fontWeight: 500, position: 'top', horizontalAlign: 'left', markers: { size: 6, shape: 'circle' }, itemMargin: { horizontal: 10 } },
        tooltip: { style: { fontSize: '13px' } },
        noData: { text: 'Belum ada data', style: { color: WARNA.label, fontSize: '14px' } },
        states: { hover: { filter: { type: 'darken', value: 0.9 } } }
    };

    // ---------- Ponsel (F11-10): label dijarangkan, grafik digambar ulang saat lebar berubah ----------
    var mediaSempit = window.matchMedia ? window.matchMedia('(max-width: 639px)') : null;

    function sempit() {
        return !!(mediaSempit && mediaSempit.matches);
    }

    /** Kategori dengan hanya tiap ke-n label terisi, paling banyak `paling` label tampil. */
    function jarangkan(kategori, paling) {
        var n = Math.max(1, Math.ceil(kategori.length / paling));
        return kategori.map(function (k, i) {
            return i % n === 0 ? k : '';
        });
    }

    /** Tooltip judul memakai label lengkap, bukan label yang dijarangkan. */
    function judulTooltip(kategori) {
        return { formatter: function (v, o) { return o && kategori[o.dataPointIndex] !== undefined ? kategori[o.dataPointIndex] : v; } };
    }

    var grafik = {};
    var penyusun = {};

    function gambar(id, opsi) {
        var el = document.getElementById(id);
        if (!el) { return null; }
        var kerangka = el.querySelector('[data-kerangka]');
        if (kerangka) { kerangka.remove(); }
        if (typeof window.ApexCharts !== 'function') {
            el.innerHTML = '<p class="py-12 text-center text-sm text-gray-500" data-grafik-gagal>Grafik tidak bisa dimuat. Muat ulang halaman. Datanya tetap ada di tabel di bawah.</p>';
            return null;
        }
        if (grafik[id]) {
            grafik[id].destroy();
        }
        var g = new window.ApexCharts(el, gabung(dasar, opsi));
        g.render();
        grafik[id] = g;
        return g;
    }

    /** Gambar grafik yang opsinya bergantung lebar layar; digambar ulang saat batas ponsel dilewati. */
    function gambarLentur(id, susun) {
        penyusun[id] = susun;
        return gambar(id, susun());
    }

    function buang(awalan) {
        Object.keys(grafik).forEach(function (id) {
            if (id.indexOf(awalan) === 0) {
                grafik[id].destroy();
                delete grafik[id];
                delete penyusun[id];
            }
        });
    }

    if (mediaSempit) {
        var gantiLebar = function () {
            Object.keys(penyusun).forEach(function (id) {
                if (document.getElementById(id)) {
                    gambar(id, penyusun[id]());
                }
            });
        };
        if (mediaSempit.addEventListener) {
            mediaSempit.addEventListener('change', gantiLebar);
        } else if (mediaSempit.addListener) {
            mediaSempit.addListener(gantiLebar);
        }
    }

    // ---------- Opsi per jenis grafik ----------
    function pemformat(g) {
        if (g.satuan === 'rupiah') {
            return { sumbu: rupiahRingkas, isi: rupiah };
        }
        var kata = g.satuan ? ' ' + g.satuan : '';
        return {
            sumbu: function (v) { return angka(Math.round(v)); },
            isi: function (v) { return v === null || v === undefined ? '–' : angka(v) + kata; }
        };
    }

    function seriApex(g) {
        return g.seri.map(function (s, i) {
            var hasil = { name: s.nama, data: s.data, color: warna(s.warna, i) };
            if (s.jenis) {
                hasil.type = s.jenis === 'kolom' ? 'column' : 'area';
            }
            return hasil;
        });
    }

    function adaData(g) {
        if (g.jenis === 'sebaran') {
            return (g.nomor || []).length > 0;
        }
        return g.kategori.length > 0 && g.seri.some(function (s) { return jumlah(s.data) > 0; });
    }

    function opsiKolom(g) {
        var f = pemformat(g);
        var banyak = g.kategori.length;
        var paling = sempit() ? 6 : 16;
        return {
            chart: { type: 'bar', height: 320, stacked: !!g.tumpuk },
            series: seriApex(g),
            plotOptions: { bar: { columnWidth: banyak > 20 ? '80%' : '55%', borderRadius: 4, borderRadiusApplication: 'end', borderRadiusWhenStacked: 'last' } },
            xaxis: {
                categories: banyak > paling ? jarangkan(g.kategori, paling) : g.kategori,
                labels: { rotate: 0, hideOverlappingLabels: false, trim: false, style: { fontSize: '12px' } },
                axisBorder: { show: false },
                axisTicks: { show: false },
                tooltip: { enabled: false }
            },
            yaxis: { min: 0, forceNiceScale: true, labels: { formatter: f.sumbu } },
            tooltip: { shared: true, intersect: false, x: judulTooltip(g.kategori), y: { formatter: f.isi } }
        };
    }

    function opsiBatang(g) {
        var f = pemformat(g);
        return {
            chart: { type: 'bar', height: Math.max(240, 30 * g.kategori.length + 90), stacked: !!g.tumpuk },
            series: seriApex(g),
            plotOptions: { bar: { horizontal: true, barHeight: '62%', borderRadius: 4, borderRadiusApplication: 'end', borderRadiusWhenStacked: 'last' } },
            xaxis: { categories: g.kategori, axisBorder: { show: false }, axisTicks: { show: false }, labels: { formatter: f.sumbu, hideOverlappingLabels: true } },
            yaxis: { labels: { maxWidth: sempit() ? 140 : 280, style: { fontSize: '12px' } } },
            grid: { xaxis: { lines: { show: true } }, yaxis: { lines: { show: false } } },
            tooltip: { shared: true, intersect: false, x: judulTooltip(g.kategori), y: { formatter: f.isi } }
        };
    }

    function opsiDonat(g) {
        var f = pemformat(g);
        var data = (g.seri[0] || { data: [] }).data;
        var total = jumlah(data);
        return {
            chart: { type: 'donut', height: 300 },
            series: data,
            labels: g.kategori,
            colors: g.kategori.map(function (_, i) { return warna((g.warna || [])[i], i); }),
            stroke: { colors: ['#fff'], width: 3 },
            legend: { position: 'bottom', horizontalAlign: 'center' },
            plotOptions: {
                pie: {
                    donut: {
                        size: '70%',
                        labels: {
                            show: true,
                            name: { show: true, fontSize: '13px', offsetY: 18 },
                            value: { show: true, fontSize: g.satuan === 'rupiah' ? '18px' : '26px', fontWeight: 700, color: WARNA.biruTua, offsetY: -14, formatter: function (v) { return g.satuan === 'rupiah' ? rupiahRingkas(v) : angka(v); } },
                            total: { show: true, showAlways: true, label: 'Semua', fontSize: '13px', color: WARNA.label, formatter: function () { return g.satuan === 'rupiah' ? rupiahRingkas(total) : angka(total); } }
                        }
                    }
                }
            },
            tooltip: { y: { formatter: function (v) { return f.isi(v) + (total > 0 ? ' (' + Math.round(v / total * 100) + '%)' : ''); } } }
        };
    }

    function opsiGaris(g) {
        var f = pemformat(g);
        var campur = g.seri.some(function (s) { return !!s.jenis; });
        var paling = sempit() ? 5 : 12;
        return {
            chart: { type: campur ? 'line' : 'area', height: 320 },
            series: seriApex(g),
            stroke: { curve: 'smooth', width: campur ? g.seri.map(function (s) { return s.jenis === 'kolom' ? 0 : 3; }) : 3 },
            fill: campur
                ? { type: g.seri.map(function (s) { return s.jenis === 'kolom' ? 'solid' : 'gradient'; }), gradient: { opacityFrom: 0.35, opacityTo: 0 } }
                : { type: 'gradient', gradient: { opacityFrom: 0.4, opacityTo: 0, stops: [0, 95, 100] } },
            plotOptions: { bar: { columnWidth: '55%', borderRadius: 3, borderRadiusApplication: 'end' } },
            markers: { size: g.kategori.length === 1 ? 5 : 0, strokeColors: '#fff', hover: { sizeOffset: 4 } },
            xaxis: {
                categories: g.kategori.length > paling ? jarangkan(g.kategori, paling) : g.kategori,
                labels: { rotate: 0, hideOverlappingLabels: true, style: { fontSize: '12px' } },
                axisBorder: { show: false },
                axisTicks: { show: false },
                tooltip: { enabled: false }
            },
            yaxis: { min: 0, forceNiceScale: true, labels: { formatter: f.sumbu } },
            tooltip: { shared: true, intersect: false, x: judulTooltip(g.kategori), y: { formatter: f.isi } }
        };
    }

    function opsiPeta(g) {
        var f = pemformat(g);
        // ApexCharts menggambar seri dari bawah ke atas; dibalik supaya urutannya sama dengan tabel.
        var seri = g.seri.slice().reverse().map(function (s) {
            return { name: s.nama, data: s.data.map(function (n, i) { return { x: g.kategori[i], y: n }; }) };
        });
        return {
            chart: { type: 'heatmap', height: Math.max(240, 26 * seri.length + 90) },
            series: seri,
            colors: [WARNA.biru],
            dataLabels: { enabled: !sempit() || g.kategori.length <= 6, style: { fontSize: '11px' }, formatter: function (v) { return v ? angka(v) : ''; } },
            plotOptions: { heatmap: { radius: 3, enableShades: true, shadeIntensity: 0.6, colorScale: { ranges: [{ from: 0, to: 0, color: '#F3F4F6', name: 'Tidak ada' }] } } },
            stroke: { width: 1, colors: ['#fff'] },
            legend: { show: false },
            xaxis: { type: 'category', position: 'top', labels: { style: { fontSize: '12px' } }, axisBorder: { show: false }, axisTicks: { show: false }, tooltip: { enabled: false } },
            yaxis: { labels: { maxWidth: sempit() ? 110 : 220, style: { fontSize: '12px' } } },
            grid: { show: false },
            tooltip: { y: { formatter: f.isi } }
        };
    }

    // ---------- Sebaran prestasi: histogram dan kotak per babak ----------
    function histogram(nilai) {
        if (!nilai.length) {
            return { label: [], data: [] };
        }
        var kecil = Math.min.apply(null, nilai);
        var besar = Math.max.apply(null, nilai);
        var banyak = Math.max(1, Math.min(12, Math.ceil(Math.sqrt(nilai.length))));
        var lebar = (besar - kecil) / banyak || 1;
        var data = [];
        var label = [];
        for (var i = 0; i < banyak; i++) {
            data.push(0);
            var a = kecil + i * lebar;
            label.push(a.toLocaleString('id-ID', { maximumFractionDigits: 2 }) + '–' + (a + lebar).toLocaleString('id-ID', { maximumFractionDigits: 2 }));
        }
        nilai.forEach(function (v) {
            data[Math.min(banyak - 1, Math.floor((v - kecil) / lebar))]++;
        });
        return { label: label, data: data };
    }

    function gambarSebaran(id, g) {
        var wadah = document.getElementById(id);
        if (!wadah) { return; }
        var kerangka = wadah.querySelector('[data-kerangka]');
        if (kerangka) { kerangka.remove(); }

        var pilih = document.createElement('select');
        pilih.id = id + '-pilih';
        pilih.className = 'block min-h-11 w-full rounded-lg border border-gray-300 bg-white p-2.5 text-base text-gray-900 focus:border-primary-600 focus:ring-4 focus:ring-primary-100 sm:max-w-md sm:text-sm';
        g.nomor.forEach(function (n, i) {
            var o = document.createElement('option');
            o.value = String(i);
            o.textContent = n.label + ' (' + angka(n.nilai.length) + ' prestasi)';
            pilih.appendChild(o);
        });
        var label = document.createElement('label');
        label.className = 'mb-1.5 block text-sm font-semibold text-gray-900';
        label.setAttribute('for', pilih.id);
        label.textContent = 'Nomor lomba';

        var dua = document.createElement('div');
        dua.className = 'mt-3 grid grid-cols-1 gap-4 xl:grid-cols-2';
        dua.innerHTML = '<div class="min-w-0"><p class="text-sm font-semibold text-gray-700">Histogram</p><div id="' + id + '-histogram" class="min-h-[300px] min-w-0"></div></div>'
            + '<div class="min-w-0"><p class="text-sm font-semibold text-gray-700">Kotak per babak</p><div id="' + id + '-kotak" class="min-h-[300px] min-w-0"></div></div>';

        wadah.appendChild(label);
        wadah.appendChild(pilih);
        wadah.appendChild(dua);

        function gambarNomor() {
            var n = g.nomor[Number(pilih.value) || 0];
            var satuan = ' ' + n.satuan;
            var desimal = function (v) { return Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + satuan; };
            var h = histogram(n.nilai);
            gambarLentur(id + '-histogram', function () {
                return {
                    chart: { type: 'bar', height: 300 },
                    series: [{ name: 'Peserta', data: h.data, color: WARNA.biru }],
                    plotOptions: { bar: { columnWidth: '92%', borderRadius: 2 } },
                    xaxis: {
                        categories: sempit() && h.label.length > 4 ? jarangkan(h.label, 4) : h.label,
                        title: { text: n.satuan === 'detik' ? 'Waktu (detik), makin kiri makin cepat' : (n.satuan === 'meter' ? 'Jarak (meter), makin kanan makin jauh' : 'Poin, makin kanan makin tinggi'), style: { fontSize: '12px', fontWeight: 500 } },
                        labels: { rotate: 0, hideOverlappingLabels: true, style: { fontSize: '11px' } },
                        axisTicks: { show: false },
                        tooltip: { enabled: false }
                    },
                    yaxis: { min: 0, forceNiceScale: true, labels: { formatter: function (v) { return angka(Math.round(v)); } } },
                    tooltip: { x: judulTooltip(h.label.map(function (l) { return l + satuan; })), y: { formatter: function (v) { return angka(v) + ' peserta'; } } }
                };
            });
            gambarLentur(id + '-kotak', function () {
                return {
                    chart: { type: 'boxPlot', height: 300 },
                    series: [{ name: 'Prestasi', type: 'boxPlot', data: n.babak.map(function (b) { return { x: b.nama + ' (' + b.n + ')', y: b.kotak }; }) }],
                    plotOptions: { bar: { horizontal: true, barHeight: '45%' }, boxPlot: { colors: { upper: WARNA.biruMuda, lower: WARNA.toska } } },
                    stroke: { colors: [WARNA.biruTua] },
                    xaxis: { labels: { formatter: function (v) { return Number(v).toLocaleString('id-ID', { maximumFractionDigits: 1 }); } } },
                    yaxis: { labels: { maxWidth: sempit() ? 110 : 200 } },
                    tooltip: {
                        custom: function (o) {
                            var b = n.babak[o.dataPointIndex];
                            if (!b) { return ''; }
                            return '<div class="px-3 py-2 text-sm"><p class="font-semibold">' + escape(b.nama) + ' · ' + angka(b.n) + ' prestasi</p>'
                                + '<p>Terendah ' + escape(desimal(b.kotak[0])) + '</p><p>Kuartil bawah ' + escape(desimal(b.kotak[1])) + '</p>'
                                + '<p>Median ' + escape(desimal(b.kotak[2])) + '</p><p>Kuartil atas ' + escape(desimal(b.kotak[3])) + '</p>'
                                + '<p>Tertinggi ' + escape(desimal(b.kotak[4])) + '</p></div>';
                        }
                    }
                };
            });
        }

        pilih.addEventListener('change', gambarNomor);
        gambarNomor();
    }

    var OPSI = { kolom: opsiKolom, batang: opsiBatang, donat: opsiDonat, garis: opsiGaris, peta: opsiPeta };

    // ---------- Susun isi panel ----------
    function kartuAngka(a) {
        var nilai = a.jenis === 'rupiah' ? rupiah(a.nilai) : angka(a.nilai);
        return '<div class="min-w-0 rounded-2xl border border-gray-200 bg-white p-3 sm:px-4" data-angka-analitik>'
            + '<p class="text-sm font-medium text-gray-600">' + escape(a.label) + '</p>'
            + '<p class="mt-1 break-words font-extrabold tabular-nums text-gray-900 ' + (a.jenis === 'rupiah' ? 'text-lg sm:text-xl' : 'text-2xl') + '" data-nilai>' + escape(nilai) + '</p>'
            + (a.keterangan ? '<p class="mt-0.5 text-xs text-gray-600">' + escape(a.keterangan) + '</p>' : '')
            + '</div>';
    }

    function idTabel(bagian, kunci) {
        return 'tabel-' + bagian + '-' + kunci.replace(/_/g, '-');
    }

    function kartuGrafik(bagian, kunci, g, data) {
        var id = 'grafik-' + bagian + '-' + kunci.replace(/_/g, '-');
        var tabel = g.tabel && data.tabel[g.tabel] ? data.tabel[g.tabel] : null;
        var kartu = document.createElement('div');
        kartu.className = 'flex min-w-0 flex-col rounded-2xl border border-gray-200 bg-white p-4 shadow-lembut sm:p-5 ' + (LEBAR[g.lebar] || LEBAR.separuh);
        kartu.setAttribute('data-grafik-analitik', kunci);
        kartu.innerHTML = '<div class="mb-2 min-w-0"><h3 class="text-base font-bold text-gray-900">' + escape(g.judul) + '</h3>'
            + '<p class="text-sm text-gray-600">' + escape(g.keterangan) + '</p></div>'
            + '<div id="' + id + '" class="min-h-[240px] min-w-0 flex-1" role="img" aria-label="' + escape('Grafik ' + g.judul + (tabel ? '. Datanya ada di tabel ' + tabel.judul + '.' : '')) + '"></div>'
            + (tabel ? '<a class="mt-2 inline-flex min-h-11 items-center gap-1 self-start text-sm font-semibold text-primary-700 hover:underline" href="#' + idTabel(bagian, g.tabel) + '" data-buka-tabel>Lihat tabel data<span aria-hidden="true">↓</span></a>' : '');
        var templat = document.getElementById('kerangka-grafik');
        var wadah = kartu.querySelector('#' + id);
        if (!adaData(g)) {
            wadah.removeAttribute('role');
            wadah.removeAttribute('aria-label');
            wadah.className = 'flex min-h-[160px] flex-1 items-center justify-center rounded-xl border border-dashed border-gray-300';
            wadah.innerHTML = '<p class="px-4 text-center text-sm text-gray-600" data-grafik-kosong>Belum ada data untuk grafik ini.</p>';
        } else if (templat && templat.content) {
            wadah.appendChild(templat.content.cloneNode(true));
        }
        return { kartu: kartu, id: id };
    }

    function kunciAlat(alamat, tambahan) {
        var kueri = new URLSearchParams(kueriSaringan());
        Object.keys(tambahan || {}).forEach(function (k) { kueri.set(k, tambahan[k]); });
        var teks = kueri.toString();
        return alamat + (teks ? '?' + teks : '');
    }

    var KOLOM_SARING = ['kelompok_umur', 'kabupaten', 'status', 'jenjang', 'keadaan', 'jenis', 'daftar_ulang', 'jenis_hasil', 'dikunci', 'berlaku'];

    function sel(kolom, nilai, baris) {
        var bentuk = window.TabelAdmin && window.TabelAdmin.bentuk[kolom.jenis] ? window.TabelAdmin.bentuk[kolom.jenis] : null;
        var isi = bentuk ? bentuk(nilai, baris) : escape(nilai);
        if (kolom.jenis === 'teks') {
            return '<td class="px-4 py-3">' + isi + '</td>';
        }
        return '<td class="whitespace-nowrap px-4 py-3 text-end tabular-nums" data-order="' + escape(nilai === null ? '' : nilai) + '">' + isi + '</td>';
    }

    function kartuTabel(bagian, kunci, t, alamatExcel) {
        var id = idTabel(bagian, kunci);
        var kolom = Object.keys(t.kolom);
        var rinci = document.createElement('details');
        rinci.id = id;
        rinci.className = 'group min-w-0 rounded-2xl border border-gray-200 bg-white shadow-lembut';
        rinci.setAttribute('data-tabel-analitik', kunci);

        var kepala = '<summary class="flex min-h-11 cursor-pointer list-none flex-wrap items-center gap-x-3 gap-y-1 p-4 sm:px-5">'
            + '<h3 class="text-base font-bold text-gray-900">' + escape(t.judul) + '</h3>'
            + '<span class="text-sm text-gray-600">' + angka(t.baris.length) + ' baris</span>'
            + '<span class="ms-auto text-sm font-semibold text-primary-700"><span class="group-open:hidden">Tampilkan</span><span class="hidden group-open:inline">Sembunyikan</span></span>'
            + '</summary>';

        var isi = '<div class="space-y-3 border-t border-gray-100 p-4 sm:px-5">';
        isi += '<div class="flex flex-wrap items-start justify-between gap-2">'
            + (t.keterangan ? '<p class="min-w-0 flex-1 basis-60 text-sm text-gray-600">' + escape(t.keterangan) + '</p>' : '<span></span>')
            + '<a class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 text-sm font-semibold text-gray-800 hover:bg-gray-100" data-excel-tabel href="' + escape(kunciAlat(alamatExcel, { tabel: kunci })) + '">Unduh Excel</a>'
            + '</div>';

        if (!t.baris.length) {
            isi += '<p class="py-4 text-center text-gray-600" data-tabel-kosong>Belum ada data untuk tabel ini.</p>';
        } else {
            isi += '<div class="relative overflow-x-auto rounded-xl border border-gray-200"><table class="w-full text-left text-sm text-gray-700" data-tabel-klien>'
                + '<caption class="sr-only">' + escape(t.judul) + '</caption>'
                + '<thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-700"><tr><th scope="col" class="px-4 py-3 text-end" data-bentuk="nomor">No</th>';
            kolom.forEach(function (k) {
                var c = t.kolom[k];
                var saring = c.jenis === 'teks' && KOLOM_SARING.indexOf(k) !== -1 ? ' data-saring-kolom' : '';
                isi += '<th scope="col" class="whitespace-nowrap px-4 py-3' + (c.jenis === 'teks' ? '' : ' text-end') + '"' + saring + '>' + escape(c.judul) + '</th>';
            });
            isi += '</tr></thead><tbody>';
            t.baris.forEach(function (b, i) {
                isi += '<tr class="border-t border-gray-100 hover:bg-gray-50"><td class="px-4 py-3 text-end text-gray-500">' + (i + 1) + '</td>';
                kolom.forEach(function (k) { isi += sel(t.kolom[k], b[k], b); });
                isi += '</tr>';
            });
            isi += '</tbody>';
            if (t.jumlah) {
                isi += '<tfoot class="border-t-2 border-gray-200 bg-gray-50 font-semibold text-gray-900"><tr><td class="px-4 py-3"></td>';
                kolom.forEach(function (k) { isi += sel(t.kolom[k], t.jumlah[k], t.jumlah); });
                isi += '</tr></tfoot>';
            }
            isi += '</table></div>';
        }
        isi += '</div>';
        rinci.innerHTML = kepala + isi;
        return rinci;
    }

    function susun(p, data) {
        var bagian = p.getAttribute('data-bagian');
        buang('grafik-' + bagian + '-');

        var keterangan = p.querySelector('[data-keterangan-bagian]');
        var teks = 'Data pukul ' + data.diperbarui + ' WIB.';
        if (data.saringan && data.saringan.length) {
            teks += ' Saringan: ' + data.saringan.join(', ') + '.';
        }
        if (data.catatan) {
            teks += ' ' + data.catatan;
        }
        keterangan.textContent = teks;

        p.querySelector('[data-angka-bagian]').innerHTML = (data.angka || []).map(kartuAngka).join('');

        var wadahGrafik = p.querySelector('[data-grafik-bagian]');
        wadahGrafik.innerHTML = '';
        var antre = [];
        Object.keys(data.grafik || {}).forEach(function (kunci) {
            var g = data.grafik[kunci];
            var k = kartuGrafik(bagian, kunci, g, data);
            wadahGrafik.appendChild(k.kartu);
            if (adaData(g)) {
                antre.push([k.id, g]);
            }
        });

        var wadahTabel = p.querySelector('[data-tabel-bagian]');
        wadahTabel.innerHTML = '<h3 class="text-lg font-bold text-gray-900">Tabel data</h3>';
        var alamatExcel = p.getAttribute('data-excel');
        Object.keys(data.tabel || {}).forEach(function (kunci) {
            var t = kartuTabel(bagian, kunci, data.tabel[kunci], alamatExcel);
            wadahTabel.appendChild(t);
            var tabel = t.querySelector('table[data-tabel-klien]');
            if (tabel && window.TabelAdmin) {
                window.TabelAdmin.buatKlien(tabel);
            }
        });

        // Grafik digambar satu per satu supaya halaman tetap tanggap.
        (function berikut() {
            var satu = antre.shift();
            if (!satu) { return; }
            if (satu[1].jenis === 'sebaran') {
                gambarSebaran(satu[0], satu[1]);
            } else {
                var g = satu[1];
                gambarLentur(satu[0], function () { return OPSI[g.jenis](g); });
            }
            window.requestAnimationFrame(berikut);
        }());
    }

    // ---------- Muat data ----------
    var dimuat = {};
    var permintaan = {};

    function kueriSaringan() {
        var hasil = {};
        if (!formulir) { return hasil; }
        new FormData(formulir).forEach(function (nilai, nama) {
            if (nilai !== '') { hasil[nama] = String(nilai); }
        });
        return hasil;
    }

    function muat(p, segar) {
        var bagian = p.getAttribute('data-bagian');
        if (dimuat[bagian] && !segar) {
            return;
        }
        var nomor = (permintaan[bagian] || 0) + 1;
        permintaan[bagian] = nomor;
        dimuat[bagian] = true;
        p.setAttribute('aria-busy', 'true');
        if (window.Kemajuan) { window.Kemajuan.mulai(); }

        fetch(kunciAlat(p.getAttribute('data-alamat'), segar ? { segar: '1' } : {}), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok || (r.headers.get('Content-Type') || '').indexOf('json') === -1) {
                    throw new Error('galat');
                }
                return r.json();
            })
            .then(function (data) {
                if (permintaan[bagian] === nomor) {
                    susun(p, data);
                }
            })
            .catch(function () {
                if (permintaan[bagian] !== nomor) { return; }
                dimuat[bagian] = false;
                p.querySelector('[data-grafik-bagian]').innerHTML = '<div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-semibold text-red-800 lg:col-span-6" data-analitik-galat>'
                    + 'Data tidak bisa dimuat. Periksa sambungan internet atau masuk lagi bila sesi sudah berakhir, lalu tekan Muat ulang data.</div>';
            })
            .then(function () {
                if (permintaan[bagian] === nomor) {
                    p.removeAttribute('aria-busy');
                }
                if (window.Kemajuan) { window.Kemajuan.selesai(); }
            });
    }

    // ---------- Tab ----------
    function aktifkan(bagian, fokus) {
        var ada = false;
        tombolTab.forEach(function (t) {
            var kini = t.getAttribute('data-tab-analitik') === bagian;
            ada = ada || kini;
            t.setAttribute('aria-selected', kini ? 'true' : 'false');
            t.setAttribute('tabindex', kini ? '0' : '-1');
            if (kini && fokus) { t.focus(); }
        });
        if (!ada) { return; }
        panel.forEach(function (p) {
            var kini = p.getAttribute('data-bagian') === bagian;
            p.hidden = !kini;
            if (kini) {
                muat(p, false);
            }
        });
        // Grafik yang digambar saat panel lain tampil mengukur ulang lebarnya.
        window.dispatchEvent(new Event('resize'));
        try {
            window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search + '#' + bagian);
        } catch (e) {
            // Peramban menolak: alamat tidak diperbarui.
        }
    }

    tombolTab.forEach(function (t, i) {
        t.addEventListener('click', function () { aktifkan(t.getAttribute('data-tab-analitik'), false); });
        t.addEventListener('keydown', function (e) {
            var ke = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tombolTab.length - 1 }[e.key];
            if (ke === undefined) { return; }
            e.preventDefault();
            var tujuan = tombolTab[(ke + tombolTab.length) % tombolTab.length];
            aktifkan(tujuan.getAttribute('data-tab-analitik'), true);
        });
    });

    panel.forEach(function (p) {
        var tombol = p.querySelector('[data-muat-ulang]');
        if (tombol) {
            tombol.addEventListener('click', function () { muat(p, true); });
        }
    });

    // "Lihat tabel data" membuka <details> tabelnya.
    akar.addEventListener('click', function (e) {
        var tautan = e.target.closest ? e.target.closest('a[data-buka-tabel]') : null;
        if (!tautan) { return; }
        var tujuan = document.getElementById(tautan.getAttribute('href').slice(1));
        if (tujuan) {
            e.preventDefault();
            tujuan.open = true;
            tujuan.scrollIntoView({ behavior: 'smooth', block: 'start' });
            var ringkas = tujuan.querySelector('summary');
            if (ringkas) { ringkas.focus({ preventScroll: true }); }
        }
    });

    // ---------- Saringan ----------
    function perbaruiAlamatUnduh() {
        panel.forEach(function (p) {
            var semua = p.querySelector('[data-excel-semua]');
            if (semua) {
                semua.setAttribute('href', kunciAlat(p.getAttribute('data-excel'), {}));
            }
        });
    }

    if (formulir) {
        var gantiSaringan = function () {
            var kueri = new URLSearchParams(kueriSaringan()).toString();
            try {
                window.history.replaceState(window.history.state, '', window.location.pathname + (kueri ? '?' + kueri : '') + window.location.hash);
            } catch (e) {
                // Abaikan.
            }
            perbaruiAlamatUnduh();
            dimuat = {};
            panel.forEach(function (p) {
                if (!p.hidden) { muat(p, false); }
            });
        };
        formulir.addEventListener('change', gantiSaringan);
        formulir.addEventListener('submit', function (e) {
            e.preventDefault();
            gantiSaringan();
        });
        var kosongkan = formulir.querySelector('[data-kosongkan-saringan]');
        if (kosongkan) {
            kosongkan.addEventListener('click', function (e) {
                e.preventDefault();
                formulir.querySelectorAll('select').forEach(function (s) { s.value = ''; });
                gantiSaringan();
            });
        }
    }

    perbaruiAlamatUnduh();
    var awal = window.location.hash.replace('#', '');
    aktifkan(tombolTab.some(function (t) { return t.getAttribute('data-tab-analitik') === awal; }) ? awal : tombolTab[0].getAttribute('data-tab-analitik'), false);
}());
