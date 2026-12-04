<?php

namespace App\Libraries\Flyer;

use RuntimeException;

/**
 * Flyer tidak bisa dibuat (hasil belum terbit, heat belum dikunci, belum ada
 * juara). Pesannya untuk admin, siap ditampilkan.
 */
final class FlyerDitolak extends RuntimeException
{
}
