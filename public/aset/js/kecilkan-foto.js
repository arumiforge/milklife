/*
 * Pengecil foto di peramban, dipakai bersama (K90, K237 butir 3).
 *
 * Dipakai wizard pendaftaran (foto ofisial dan bukti transfer, lewat
 * `W.kecilkanFoto` di `pendaftaran/ofisial.js`) dan unggah bukti bayar di
 * Cek Pendaftaran (`konfirmasi.js`, kotak berkas `data-kecilkan-foto`).
 * Dimuat sebelum skrip yang memakainya.
 *
 *     KecilkanFoto.dataUrl(berkas, 1600, 1500 * 1024).then(function (dataUrl) { … });
 *     KecilkanFoto.berkas(berkas, 1600, 1500 * 1024).then(function (berkasJpeg) { … });
 */
(function () {
    'use strict';

    // Bawaan foto ofisial wizard: sisi terpanjang 800 piksel, paling besar 450 KB.
    var SISI_BAWAAN = 800;
    var BATAS_BAWAAN = 450 * 1024;

    /**
     * Perkecil foto: sisi terpanjang `sisi` piksel, JPEG berlatar putih.
     * Kualitas diturunkan bila hasilnya masih lebih dari `batas` bita.
     *
     * @param {File} berkas
     * @param {number} [sisi]
     * @param {number} [batas]
     * @returns {Promise<string>} data URL `data:image/jpeg;base64,…`
     */
    function dataUrl(berkas, sisi, batas) {
        sisi = sisi || SISI_BAWAAN;
        batas = batas || BATAS_BAWAAN;
        return new Promise(function (selesai, gagal) {
            if (!berkas || !berkas.type || berkas.type.indexOf('image/') !== 0) {
                gagal(new Error('bukan gambar'));
                return;
            }
            var alamat = URL.createObjectURL(berkas);
            var gambar = new Image();
            gambar.onload = function () {
                URL.revokeObjectURL(alamat);
                var skala = Math.min(1, sisi / Math.max(gambar.naturalWidth, gambar.naturalHeight));
                var kanvas = document.createElement('canvas');
                kanvas.width = Math.max(1, Math.round(gambar.naturalWidth * skala));
                kanvas.height = Math.max(1, Math.round(gambar.naturalHeight * skala));
                var konteks = kanvas.getContext('2d');
                konteks.fillStyle = '#fff';
                konteks.fillRect(0, 0, kanvas.width, kanvas.height);
                konteks.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);

                var kualitas = 0.82;
                var hasil = kanvas.toDataURL('image/jpeg', kualitas);
                while (hasil.length * 0.75 > batas && kualitas > 0.4) {
                    kualitas -= 0.12;
                    hasil = kanvas.toDataURL('image/jpeg', kualitas);
                }
                if (hasil.indexOf('data:image/jpeg;base64,') !== 0 || hasil.length * 0.75 > batas) {
                    gagal(new Error('terlalu besar'));
                    return;
                }
                selesai(hasil);
            };
            gambar.onerror = function () {
                URL.revokeObjectURL(alamat);
                gagal(new Error('tidak terbaca'));
            };
            gambar.src = alamat;
        });
    }

    /**
     * Seperti `dataUrl()`, tetapi hasilnya berkas JPEG untuk kotak unggah
     * biasa (nama berkas asli dengan akhiran `.jpg`).
     *
     * @param {File} berkas
     * @param {number} [sisi]
     * @param {number} [batas]
     * @returns {Promise<File>}
     */
    function jadiBerkas(berkas, sisi, batas) {
        return dataUrl(berkas, sisi, batas).then(function (hasil) {
            var biner = atob(hasil.slice(hasil.indexOf(',') + 1));
            var bita = new Uint8Array(biner.length);
            for (var i = 0; i < biner.length; i++) {
                bita[i] = biner.charCodeAt(i);
            }
            var nama = (berkas.name || 'foto').replace(/\.[^.]*$/, '') + '.jpg';

            return new File([bita], nama, { type: 'image/jpeg', lastModified: Date.now() });
        });
    }

    window.KecilkanFoto = {
        dataUrl: dataUrl,
        berkas: jadiBerkas
    };
}());
