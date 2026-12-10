<?php

use App\Libraries\KunciSesi;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class KunciSesiTest extends CIUnitTestCase
{
    public function testSelamaMengembalikanHasilKerja(): void
    {
        $this->assertSame(42, KunciSesi::selama(static fn (): int => 42));
    }

    public function testSelamaMeneruskanGalat(): void
    {
        $this->expectException(RuntimeException::class);

        KunciSesi::selama(static function (): never {
            throw new RuntimeException('gagal');
        });
    }

    public function testLepasTanpaSesiAktifAman(): void
    {
        KunciSesi::lepas();

        $this->assertNotSame(PHP_SESSION_ACTIVE, session_status());
    }
}
