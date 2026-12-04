/**
 * Pil langkah, pindah langkah, dan tampilan galat.
 *
 * Bagian dari wizard pendaftaran (`pendaftaran.js`, dipecah di F7-30). Semua
 * bagian dimuat berurutan oleh `app/Views/pendaftaran.php`; keadaan bersama
 * dan fungsi antarbagian ada di `window.Pendaftaran` (`dasar.js`).
 */
(function (W) {
    'use strict';

    if (!W) {
        return;
    }

    // Dari bagian yang dimuat lebih dulu.
    var akar = W.akar;
    var $ = W.$;
    var $$ = W.$$;
    var buat = W.buat;
    var simpanDraf = W.simpanDraf;

    // ------------------------------------------------------------------
    // Langkah dan pil
    // ------------------------------------------------------------------

    var penyiapLangkah = {};
    var pemeriksaLangkah = {};

    function tampilkanLangkah(nomor, fokus) {
        W.draf.langkah = nomor;
        W.draf.terjauh = Math.max(W.draf.terjauh || 1, nomor);
        simpanDraf();

        $$('.langkah', akar).forEach(function (bagian) {
            bagian.hidden = Number(bagian.getAttribute('data-langkah')) !== nomor;
        });

        perbaruiPil();

        if (penyiapLangkah[nomor]) {
            penyiapLangkah[nomor]();
        }

        if (fokus !== false) {
            var judul = $('#judul-langkah-' + nomor);
            if (judul) {
                judul.focus({ preventScroll: true });
            }
            akar.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function perbaruiPil() {
        $$('.pil', akar).forEach(function (pil) {
            var ke = Number(pil.getAttribute('data-ke-langkah'));
            var selesai = ke < W.draf.terjauh || (W.draf.tersimpan && ke < 5) || W.sudahSelesai;
            var aktif = ke === W.draf.langkah && !W.sudahSelesai;
            var terkunci = W.draf.tersimpan ? ke !== 5 : ke > W.draf.terjauh;

            pil.classList.toggle('pil-selesai', !!selesai && !aktif);
            pil.classList.toggle('pil-aktif', aktif);
            pil.disabled = terkunci;
            if (aktif) {
                pil.setAttribute('aria-current', 'step');
            } else {
                pil.removeAttribute('aria-current');
            }
            $('.pil-keadaan', pil).textContent = aktif ? '(sedang diisi)' : (selesai ? '(sudah diisi)' : '');
        });
    }

    function lanjut(dari) {
        var periksa = pemeriksaLangkah[dari];
        var hasil = periksa ? periksa() : [];

        Promise.resolve(hasil).then(function (galat) {
            if (galat === false) {
                return;
            }
            tampilkanGalat(dari, galat || []);
            if (!galat || galat.length === 0) {
                tampilkanLangkah(dari + 1);
            }
        });
    }

    // ------------------------------------------------------------------
    // Galat
    //
    // Isian salah ditandai kelas `is-invalid` (gaya) dan `aria-invalid`;
    // pesannya ditulis ke `.invalid-feedback` yang diberi id unik dan
    // ditautkan lewat `aria-describedby`, seperti `komponen/isian.php`
    // (K237 butir 4). Isian di dalam kotak (fieldset pilihan, kotak foto)
    // ikut ditandai semuanya.
    // ------------------------------------------------------------------

    var nomorGalat = 0;
    var KONTROL = 'input:not([type="hidden"]), select, textarea';

    function kontrolDari(sasaran) {
        return sasaran.matches(KONTROL) ? [sasaran] : $$(KONTROL, sasaran);
    }

    function umpanDari(sasaran) {
        return sasaran.parentElement.querySelector(':scope > .invalid-feedback')
            || (sasaran.closest('.input-group') && sasaran.closest('.input-group').querySelector('.invalid-feedback'))
            || $('.invalid-feedback', sasaran);
    }

    function idUnik(el, awalan) {
        if (!el.id) {
            nomorGalat += 1;
            el.id = awalan + nomorGalat;
        }
        return el.id;
    }

    function aturTerkait(el, id, ada) {
        var daftar = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (t) {
            return t !== '' && t !== id;
        });
        if (ada) {
            daftar.push(id);
        }
        if (daftar.length > 0) {
            el.setAttribute('aria-describedby', daftar.join(' '));
        } else {
            el.removeAttribute('aria-describedby');
        }
    }

    /**
     * Tandai satu isian (atau kotak berisi isian) salah. `umpan` diberikan
     * bila letak pesannya tidak mengikuti pola biasa (formulir atlet).
     */
    function tandaiSalah(sasaran, pesan, umpan) {
        umpan = umpan || umpanDari(sasaran);
        sasaran.classList.add('is-invalid');
        if (umpan) {
            umpan.textContent = pesan;
            idUnik(umpan, 'galat-isian-');
        }
        kontrolDari(sasaran).forEach(function (kontrol) {
            kontrol.setAttribute('aria-invalid', 'true');
            if (umpan) {
                aturTerkait(kontrol, umpan.id, true);
            }
        });
    }

    /** Kebalikan `tandaiSalah`: tanda, pesan, dan tautannya hilang. */
    function lepasSalah(sasaran, umpan) {
        umpan = umpan || umpanDari(sasaran);
        sasaran.classList.remove('is-invalid');
        if (umpan) {
            umpan.textContent = '';
        }
        kontrolDari(sasaran).forEach(function (kontrol) {
            kontrol.removeAttribute('aria-invalid');
            if (umpan && umpan.id) {
                aturTerkait(kontrol, umpan.id, false);
            }
        });
    }

    function tampak(el) {
        return !el.disabled && el.getClientRects().length > 0;
    }

    /**
     * Tempat fokus untuk isian salah: isian itu sendiri, isian pertama di
     * dalam kotaknya, atau pengganti yang tampil di sebelahnya (tombol cari
     * kabupaten di ponsel menggantikan `<select>` yang tersembunyi).
     */
    function sasaranFokus(sasaran) {
        var calon = kontrolDari(sasaran).filter(tampak)[0];
        if (!calon && sasaran.parentElement) {
            calon = $$(KONTROL + ', button', sasaran.parentElement).filter(tampak)[0];
        }
        return calon || null;
    }

    function fokuskan(el) {
        el.focus({ preventScroll: true });
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function bersihkanGalat(bagian) {
        $$('.is-invalid', bagian).forEach(function (el) { lepasSalah(el); });
        $$('[aria-invalid="true"]', bagian).forEach(function (el) { el.removeAttribute('aria-invalid'); });
        $$('.invalid-feedback', bagian).forEach(function (el) { el.textContent = ''; });
        $$('.galat-baris', bagian).forEach(function (el) { el.parentNode.removeChild(el); });
        var ringkasan = $('.ringkasan-galat', bagian);
        ringkasan.hidden = true;
        ringkasan.textContent = '';
    }

    /**
     * Ringkasan galat di atas langkah. Tiap butir bertaut ke isiannya, dan
     * fokus pindah ke isian salah pertama di halaman.
     *
     * @param {number} langkah
     * @param {Array<{jalur: string, pesan: string}>} galat
     */
    function tampilkanGalat(langkah, galat) {
        var bagian = $('#langkah-' + langkah);
        bersihkanGalat(bagian);

        if (galat.length === 0) {
            return;
        }

        var ringkasan = $('.ringkasan-galat', bagian);
        ringkasan.appendChild(buat('p', 'mb-1 font-semibold', galat.length === 1 ? 'Ada 1 isian yang perlu diperbaiki:' : 'Ada ' + galat.length + ' isian yang perlu diperbaiki:'));
        var daftar = buat('ul');
        var pertama = null;
        galat.forEach(function (g) {
            var tujuan = tandaiIsian(bagian, g.jalur, g.pesan);
            var butir = buat('li');
            if (tujuan) {
                var tautan = buat('a', W.KELAS.tautanGalat, g.pesan);
                tautan.href = '#' + idUnik(tujuan, 'isian-salah-');
                tautan.addEventListener('click', function (e) {
                    e.preventDefault();
                    fokuskan(tujuan);
                });
                butir.appendChild(tautan);
                if (!pertama || (tujuan.compareDocumentPosition(pertama) & Node.DOCUMENT_POSITION_FOLLOWING)) {
                    pertama = tujuan;
                }
            } else {
                butir.textContent = g.pesan;
            }
            daftar.appendChild(butir);
        });
        ringkasan.appendChild(daftar);
        ringkasan.hidden = false;
        if (pertama) {
            fokuskan(pertama);
        } else {
            ringkasan.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    /**
     * Isian yang ditandai salah dan mulai diisi lagi: tanda dan pesannya
     * hilang. Ringkasan di atas langkah ikut tersembunyi bila tidak ada
     * isian salah lagi. Semua isian diperiksa ulang saat Lanjut ditekan.
     */
    function hapusGalatIsian(e) {
        var isian = e.target.closest && e.target.closest('.is-invalid');
        if (!isian || !akar.contains(isian)) {
            return;
        }
        lepasSalah(isian);
        var bagian = isian.closest('.langkah');
        var ringkasan = bagian && $('.ringkasan-galat', bagian);
        if (ringkasan && !$('.is-invalid', bagian)) {
            ringkasan.hidden = true;
        }
    }

    akar.addEventListener('input', hapusGalatIsian);
    akar.addEventListener('change', hapusGalatIsian);

    /**
     * Tandai isian untuk satu galat. Hasilnya elemen yang dituju tautan
     * ringkasan dan fokus, atau `null` bila galatnya tidak punya tempat.
     */
    function tandaiIsian(bagian, jalur, pesan) {
        var sasaran = $('[data-jalur="' + jalur + '"]', bagian);

        if (!sasaran) {
            // Galat atlet dan tim ditulis di baris daftar sementara. Galat konfirmasi
            // tim susulan yang kotaknya belum tampil ditulis di kartu timnya.
            var akarJalur = jalur.split('.').slice(0, 2);
            if (akarJalur[0] === 'konfirmasi') {
                akarJalur[0] = 'beregu';
            }
            var baris = akarJalur[0] === 'turun'
                ? $('[data-turun-nomor="' + akarJalur[1] + '"]', bagian)
                : $('[data-baris-jalur="' + akarJalur.join('.') + '"]', bagian);
            if (!baris) {
                return null;
            }
            // Pesan di baris bisa difokus, supaya tautan ringkasan dan
            // pembaca layar sampai ke barisnya.
            var pesanBaris = buat('p', W.KELAS.galatBaris, pesan);
            pesanBaris.tabIndex = -1;
            baris.appendChild(pesanBaris);
            return pesanBaris;
        }

        tandaiSalah(sasaran, pesan);
        return sasaranFokus(sasaran);
    }

    // Dipakai bagian lain.
    W.lanjut = lanjut;
    W.lepasSalah = lepasSalah;
    W.pemeriksaLangkah = pemeriksaLangkah;
    W.penyiapLangkah = penyiapLangkah;
    W.perbaruiPil = perbaruiPil;
    W.sasaranFokus = sasaranFokus;
    W.tampilkanGalat = tampilkanGalat;
    W.tampilkanLangkah = tampilkanLangkah;
    W.tandaiSalah = tandaiSalah;
}(window.Pendaftaran));
