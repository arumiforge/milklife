<?php

declare(strict_types=1);

use App\Core\ErrorReporting\ScrubPersonalData;
use Sentry\Breadcrumb;
use Sentry\Event;
use Sentry\ExceptionDataBag;
use Sentry\UserDataBag;

it('removes personal data from an error event', function (): void {
    $event = Event::createEvent();
    $event->setUser(new UserDataBag(id: 42, email: 'sari.wulandari@contoh.id', ipAddress: '203.0.113.9', username: 'sari'));
    $event->setRequest([
        'method' => 'POST',
        'url' => 'https://lintasan.org/athletes?nisn=0012345678',
        'query_string' => 'nisn=0012345678',
        'data' => ['name' => 'Sari Wulandari', 'nik' => '3201010101010001'],
        'cookies' => ['lintasan_session' => 'abc'],
        'headers' => ['Accept' => 'text/html', 'Cookie' => 'lintasan_session=abc', 'X-XSRF-TOKEN' => 'abc', 'CF-Connecting-IP' => '203.0.113.9'],
        'env' => ['REMOTE_ADDR' => '203.0.113.9'],
    ]);
    $event->setMessage('Mail to sari.wulandari@contoh.id failed, phone 0812-3456-7890');
    $event->setExtra(['athlete' => ['nama' => 'Sari', 'kelas' => 'U16'], 'note' => 'NIK 3201010101010001']);
    $event->setExceptions([new ExceptionDataBag(new RuntimeException('No athlete with NISN 0012345678 from 198.51.100.4'))]);
    $event->setBreadcrumb([new Breadcrumb('info', 'default', 'query', 'select * from athletes where email = ?', ['email' => 'a@b.id', 'rows' => 1])]);

    $clean = ScrubPersonalData::beforeSend($event);
    $json = json_encode([
        $clean->getUser()?->getEmail(), $clean->getUser()?->getIpAddress(), $clean->getUser()?->getUsername(),
        $clean->getRequest(), $clean->getMessage(), $clean->getExtra(),
        array_map(fn (ExceptionDataBag $e): string => $e->getValue(), $clean->getExceptions()),
        array_map(fn (Breadcrumb $b): array => [$b->getMessage(), $b->getMetadata()], $clean->getBreadcrumbs()),
    ], JSON_THROW_ON_ERROR);

    expect($clean->getUser()?->getId())->toBe(42)
        ->and($json)->not->toContain('sari.wulandari')
        ->not->toContain('Sari')
        ->not->toContain('3201010101010001')
        ->not->toContain('0012345678')
        ->not->toContain('3456')
        ->not->toContain('203.0.113.9')
        ->not->toContain('198.51.100.4')
        ->not->toContain('a@b.id')
        ->not->toContain('lintasan_session')
        ->and($clean->getRequest())->not->toHaveKeys(['data', 'cookies', 'env'])
        ->and($clean->getRequest()['headers']['Accept'])->toBe('text/html')
        ->and($clean->getExtra()['athlete']['kelas'])->toBe('U16')
        ->and($clean->getBreadcrumbs()[0]->getMetadata()['rows'])->toBe(1);
});

it('keeps the error-tracker settings that protect personal data', function (): void {
    expect(config('sentry.send_default_pii'))->toBeFalse()
        ->and(config('sentry.max_request_body_size'))->toBe('never')
        ->and(config('sentry.breadcrumbs.sql_bindings'))->toBeFalse()
        ->and(config('sentry.before_send'))->toBe([ScrubPersonalData::class, 'beforeSend']);
});
