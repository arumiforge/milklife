<?php

namespace Tests\Support;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Kelas dasar uji halaman dan rute (tanpa basis data).
 *
 * Halaman di bawah `/admin` selalu dibuka dengan `SESI_ADMIN`, supaya uji
 * tetap lulus setelah penjaga halaman admin (F1-04) terpasang:
 *
 *     $hasil = $this->withSession(self::SESI_ADMIN)->get('admin/dasbor');
 *
 * Uji halaman yang juga butuh basis data memakai `UjiBasisData` dan
 * menambahkan `use FeatureTestTrait;` (atau `use KirimFormulir;`) sendiri.
 *
 * Pengaturan (`setting()`) disimpan di memori, kosong di awal setiap uji,
 * tanpa basis data (`PengaturanBersih`). Sidik kata sandi di sesi admin
 * diperiksa dengan tiruan (`SesiAdminUji`).
 */
abstract class UjiHalaman extends CIUnitTestCase
{
    use FeatureTestTrait;
    use PengaturanBersih;
    use TampilanBersih;
    use GambarCodexKosong;
    use SesiAdminUji;

    /**
     * Isi sesi admin yang sudah masuk. Sidiknya diterima `SesiAdminTiruan`
     * yang dipasang `SesiAdminUji` di setiap uji.
     */
    public const SESI_ADMIN = ['admin_id' => 1, 'admin_nama' => 'Admin Uji', 'admin_sidik' => SesiAdminTiruan::SIDIK];

    /**
     * Isi sesi akun juri yang sudah masuk (F11-16): hanya Lembar juri dan Akun.
     */
    public const SESI_JURI = ['admin_id' => 2, 'admin_nama' => 'Juri Uji', 'admin_sidik' => SesiAdminTiruan::SIDIK, 'admin_peran' => 'juri'];

    /**
     * Isi sesi akun wasit yang sudah masuk (F13-02, K223): hanya Isian wasit dan Akun.
     */
    public const SESI_WASIT = ['admin_id' => 3, 'admin_nama' => 'Wasit Uji', 'admin_sidik' => SesiAdminTiruan::SIDIK, 'admin_peran' => 'wasit'];
}
