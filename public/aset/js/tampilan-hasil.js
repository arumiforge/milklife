// Pilihan tampilan halaman hasil per nomor (F15-16, K274 butir 6): lembar
// resmi (bawaan) atau tampilan biasa. Dimuat di `<head>` tanpa `defer`, jadi
// pilihan yang tersimpan sudah terpasang di `<html data-tampilan-hasil>`
// sebelum halaman tergambar dan lembar yang tidak dipilih tidak berkedip.
// CSS-nya di `masukan.css` blok F15-16. Tombol `[data-ganti-tampilan]`
// menyimpan pilihan di `localStorage` lalu memindah fokus ke tombol di
// tampilan yang baru terbuka.
(() => {
    'use strict';

    const KUNCI = 'milklife-tampilan-hasil';
    const akar = document.documentElement;

    const pasang = (nilai) => {
        if (nilai === 'biasa') {
            akar.dataset.tampilanHasil = 'biasa';
        } else {
            delete akar.dataset.tampilanHasil;
        }
    };

    try {
        pasang(localStorage.getItem(KUNCI));
    } catch {
        // Penyimpanan peramban ditolak: tetap lembar resmi.
    }

    document.addEventListener('click', (peristiwa) => {
        const tombol = peristiwa.target instanceof Element ? peristiwa.target.closest('[data-ganti-tampilan]') : null;

        if (!tombol) {
            return;
        }

        const ke = tombol.dataset.gantiTampilan === 'biasa' ? 'biasa' : 'resmi';

        try {
            localStorage.setItem(KUNCI, ke);
        } catch {
            // Pilihan hanya berlaku sampai halaman ditutup.
        }

        pasang(ke);
        document.querySelector(`[data-tampilan="${ke}"] [data-ganti-tampilan]`)?.focus();
    });
})();
