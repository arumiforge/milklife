/*
 * Grafik Pengaturan > Asisten AI > Pemakaian (F14-16, K255): kolom bertumpuk
 * pertanyaan per hari (dijawab AI dan arahan) 30 hari terakhir dari
 * `#data-asisten`, dengan tombol unduh PNG berlatar putih
 * (`asisten-pemakaian_<YYYY-MM-DD>.png`). Tanpa JavaScript, tabel tersembunyi
 * untuk pembaca layar tetap berisi angkanya.
 */
(function () {
    'use strict';

    var sumber = document.getElementById('data-asisten');
    var wadah = document.querySelector('[data-grafik-asisten]');

    if (!sumber || !wadah || typeof window.ApexCharts !== 'function') {
        return;
    }

    var data;

    try {
        data = JSON.parse(sumber.textContent || '{}');
    } catch (e) {
        return;
    }

    var grafik = new window.ApexCharts(wadah, {
        chart: {
            type: 'bar',
            stacked: true,
            height: 300,
            fontFamily: 'Inter, sans-serif',
            toolbar: { show: false },
            animations: { enabled: !window.matchMedia('(prefers-reduced-motion: reduce)').matches },
            nonce: sumber.getAttribute('data-nonce-gaya') || undefined
        },
        series: [
            { name: 'Dijawab lengkap', data: data.ai || [] },
            { name: 'Arahan (tautan saja)', data: data.arahan || [] }
        ],
        colors: ['#234987', '#E85F31'],
        xaxis: {
            categories: data.tanggal || [],
            labels: { rotate: -45, hideOverlappingLabels: true, style: { colors: '#6B7280' } }
        },
        yaxis: { labels: { formatter: function (v) { return Math.round(v).toLocaleString('id-ID'); }, style: { colors: '#6B7280' } } },
        dataLabels: { enabled: false },
        legend: { position: 'top', horizontalAlign: 'left' },
        grid: { borderColor: '#EEF2F7' },
        plotOptions: { bar: { columnWidth: '60%', borderRadius: 2 } }
    });

    grafik.render().then(function () {
        var tombol = document.querySelector('[data-unduh-grafik-asisten]');

        if (!tombol) {
            return;
        }

        tombol.hidden = false;
        tombol.addEventListener('click', function () {
            grafik.dataURI({ scale: 2 }).then(function (hasil) {
                var gambar = new Image();

                gambar.onload = function () {
                    var kanvas = document.createElement('canvas');
                    kanvas.width = gambar.width;
                    kanvas.height = gambar.height;
                    var konteks = kanvas.getContext('2d');
                    konteks.fillStyle = '#FFFFFF';
                    konteks.fillRect(0, 0, kanvas.width, kanvas.height);
                    konteks.drawImage(gambar, 0, 0);
                    var tautan = document.createElement('a');
                    tautan.href = kanvas.toDataURL('image/png');
                    tautan.download = 'asisten-pemakaian_' + new Date().toISOString().slice(0, 10) + '.png';
                    document.body.appendChild(tautan);
                    tautan.click();
                    tautan.remove();
                };
                gambar.src = hasil.imgURI;
            });
        });
    });
})();
