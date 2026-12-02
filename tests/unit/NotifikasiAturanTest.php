<?php

use App\Commands\KunciNotifikasi;
use App\Libraries\Notifikasi\IsiNotifikasi;
use App\Libraries\Notifikasi\KunciVapid;
use App\Libraries\Notifikasi\LanggananNotifikasi;
use App\Libraries\Notifikasi\PengirimPush;
use App\Libraries\Notifikasi\PengirimWebPush;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Notifikasi;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Tests\Support\NotifikasiUji;

/**
 * Aturan notifikasi web push (F12-05, K201) tanpa basis data dan tanpa
 * jaringan: kunci VAPID, isian panel, alamat langganan yang diterima,
 * penulisan `.env` oleh `notifikasi:kunci`, dan pengirim `minishlink/web-push`
 * dengan jawaban layanan push tiruan (Guzzle `MockHandler`).
 *
 * @internal
 */
final class NotifikasiAturanTest extends CIUnitTestCase
{
    use NotifikasiUji;

    // ---------- Kunci VAPID ----------

    public function testKunciKosongAtauRusakMematikanFitur(): void
    {
        $config = self::configKosong();
        $this->assertFalse(KunciVapid::aktif($config));
        $this->assertNull(KunciVapid::publik($config));

        $kunci = KunciVapid::buat();

        foreach ([[$kunci['publik'], ''], ['', $kunci['rahasia']], ['bukan base64!', $kunci['rahasia']], [$kunci['rahasia'], $kunci['publik']]] as [$publik, $rahasia]) {
            $config->vapidPublik  = $publik;
            $config->vapidRahasia = $rahasia;
            $this->assertFalse(KunciVapid::aktif($config), $publik . ' / ' . $rahasia);
        }

        $config->vapidPublik  = $kunci['publik'];
        $config->vapidRahasia = $kunci['rahasia'];
        $this->assertTrue(KunciVapid::aktif($config));
        $this->assertSame($kunci['publik'], KunciVapid::publik($config));
        $this->assertSame(65, strlen((string) KunciVapid::urai($kunci['publik'])));
        $this->assertSame(32, strlen((string) KunciVapid::urai($kunci['rahasia'])));
    }

    public function testSubjekBawaanAlamatSitus(): void
    {
        $config = self::configKosong();
        $this->assertSame(self::akar() . '/', KunciVapid::subjek($config));

        $config->subjek = 'mailto:panitia@contoh.example';
        $this->assertSame('mailto:panitia@contoh.example', KunciVapid::subjek($config));
    }

    public function testIsiEnvMenggantiAtauMenambahBaris(): void
    {
        $isian = ['notifikasi.vapidPublik' => 'PUB', 'notifikasi.vapidRahasia' => 'RAHASIA', 'notifikasi.subjek' => 'https://contoh.example/'];
        $awal  = "app.baseURL = 'http://milklife.test/'\n\n# notifikasi.vapidPublik =\nnotifikasi.vapidRahasia = 'lama'\n\nlogger.threshold = 9\n";

        $hasil = KunciNotifikasi::isiEnv($awal, $isian);

        $this->assertSame(
            "app.baseURL = 'http://milklife.test/'\n\nnotifikasi.vapidPublik = 'PUB'\nnotifikasi.vapidRahasia = 'RAHASIA'\n\nlogger.threshold = 9\nnotifikasi.subjek = 'https://contoh.example/'\n",
            $hasil,
        );
        $this->assertSame($hasil, KunciNotifikasi::isiEnv($hasil, $isian), 'Dijalankan dua kali tidak menggandakan baris.');
        $this->assertSame("notifikasi.vapidPublik = 'PUB'\nnotifikasi.vapidRahasia = 'RAHASIA'\nnotifikasi.subjek = 'https://contoh.example/'\n", KunciNotifikasi::isiEnv('', $isian));
    }

    // ---------- Isian panel ----------

    public function testIsianPanelSah(): void
    {
        [$data, $galat] = IsiNotifikasi::periksa(['judul' => "  Jadwal  hari\nkedua ", 'isi' => 'Lari 60 m mulai pukul 08.00.', 'tautan' => '/jadwal?hari=2026-12-07']);

        $this->assertSame([], $galat);
        $this->assertSame('Jadwal hari kedua', $data['judul']);
        $this->assertSame(self::akar() . '/jadwal?hari=2026-12-07', $data['tautan']);

        [$data] = IsiNotifikasi::periksa(['judul' => 'A', 'isi' => 'B', 'tautan' => '']);
        $this->assertNull($data['tautan']);

        // Skema dan huruf besar host mengikuti situs; skema ditulis ulang sesuai app.baseURL.
        $host = strtoupper(self::host());
        [$data] = IsiNotifikasi::periksa(['judul' => 'A', 'isi' => 'B', 'tautan' => 'HTTP://' . $host . self::port() . '/hasil']);
        $this->assertSame(parse_url(self::akar(), PHP_URL_SCHEME) . '://' . $host . self::port() . '/hasil', $data['tautan']);

        $this->assertSame(
            '{"judul":"A","isi":"B","tautan":"' . self::akar() . '/"}',
            IsiNotifikasi::muatan(['judul' => 'A', 'isi' => 'B', 'tautan' => null]),
        );
    }

    public function testIsianPanelSalah(): void
    {
        [, $galat] = IsiNotifikasi::periksa([]);
        $this->assertSame(['judul', 'isi'], array_keys($galat));

        [, $galat] = IsiNotifikasi::periksa(['judul' => str_repeat('é', 61), 'isi' => str_repeat('a', 181)]);
        $this->assertStringContainsString('61 huruf', $galat['judul']);
        $this->assertStringContainsString('181 huruf', $galat['isi']);

        [$data] = IsiNotifikasi::periksa(['judul' => str_repeat('é', 60), 'isi' => str_repeat('a', 180)]);
        $this->assertSame(60, mb_strlen($data['judul']));

        foreach ([
            'https://jahat.example/jadwal',
            '//jahat.example/jadwal',
            'javascript:alert(1)',
            'http://' . self::host() . '.jahat.example/',
            'http://' . self::host() . ':1/',
            'http://orang@' . self::host() . self::port() . '/',
            "/jadwal\nLocation: x",
            'jadwal',
        ] as $tautan) {
            [$data, $galat] = IsiNotifikasi::periksa(['judul' => 'A', 'isi' => 'B', 'tautan' => $tautan]);
            $this->assertArrayHasKey('tautan', $galat, $tautan);
            $this->assertNull($data['tautan'], $tautan);
        }
    }

    // ---------- Alamat langganan ----------

    public function testLanggananHanyaDariLayananPushDikenal(): void
    {
        $langganan = new LanggananNotifikasi(null, new Notifikasi());

        foreach ([
            'https://fcm.googleapis.com/fcm/send/abc',
            'https://updates.push.services.mozilla.com/wpush/v2/abc',
            'https://web.push.apple.com/QGabc',
            'https://wns2-par02p.notify.windows.com/w/?token=abc',
            'https://fcm.googleapis.com:443/fcm/send/abc',
        ] as $alamat) {
            [$data, $pesan] = $langganan->periksa(self::langgananContoh($alamat));
            $this->assertNull($pesan, $alamat);
            $this->assertSame($alamat, $data['endpoint']);
        }

        foreach ([
            'http://fcm.googleapis.com/fcm/send/abc',
            'https://fcm.googleapis.com.jahat.example/abc',
            'https://jahatfcm.googleapis.com.example/abc',
            'https://127.0.0.1/abc',
            'https://localhost/abc',
            'https://fcm.googleapis.com:8443/abc',
            'https://orang@fcm.googleapis.com/abc',
        ] as $alamat) {
            [$data, $pesan] = $langganan->periksa(self::langgananContoh($alamat));
            $this->assertNull($data, $alamat);
            $this->assertSame(LanggananNotifikasi::PESAN_LAYANAN, $pesan, $alamat);
        }
    }

    public function testLanggananDenganKunciRusakDitolak(): void
    {
        $langganan = new LanggananNotifikasi(null, new Notifikasi());
        $sah       = self::langgananContoh();

        $rusak = [
            null,
            'teks',
            ['endpoint' => $sah['endpoint']],
            ['endpoint' => $sah['endpoint'], 'keys' => ['p256dh' => $sah['keys']['p256dh']]],
            ['endpoint' => $sah['endpoint'], 'keys' => ['p256dh' => self::base64url("\x05" . random_bytes(64)), 'auth' => $sah['keys']['auth']]],
            ['endpoint' => $sah['endpoint'], 'keys' => ['p256dh' => $sah['keys']['p256dh'], 'auth' => self::base64url(random_bytes(8))]],
            ['endpoint' => $sah['endpoint'], 'keys' => ['p256dh' => $sah['keys']['p256dh'] . '!', 'auth' => $sah['keys']['auth']]],
            ['endpoint' => 'https://fcm.googleapis.com/' . str_repeat('a', 1000), 'keys' => $sah['keys']],
        ];

        foreach ($rusak as $i => $kiriman) {
            [$data, $pesan] = $langganan->periksa($kiriman);
            $this->assertNull($data, (string) $i);
            $this->assertSame(LanggananNotifikasi::PESAN_TIDAK_SAH, $pesan, (string) $i);
        }
    }

    // ---------- Pengirim minishlink/web-push ----------

    public function testPengirimWebPushMembacaJawabanLayanan(): void
    {
        $config = new Notifikasi();
        $kunci  = KunciVapid::buat();
        $config->vapidPublik  = $kunci['publik'];
        $config->vapidRahasia = $kunci['rahasia'];
        $config->subjek       = 'mailto:panitia@contoh.example';

        $jawaban = [
            'https://fcm.googleapis.com/fcm/send/diterima'  => new Response(201),
            'https://fcm.googleapis.com/fcm/send/habis'     => new Response(410),
            'https://fcm.googleapis.com/fcm/send/hilang'    => new Response(404),
            'https://fcm.googleapis.com/fcm/send/rusak'     => new Response(500),
        ];
        $diminta = [];
        $handler = static function (RequestInterface $permintaan) use (&$diminta, $jawaban) {
            $alamat    = (string) $permintaan->getUri();
            $diminta[] = $permintaan;

            if (str_ends_with($alamat, '/putus')) {
                return \GuzzleHttp\Promise\Create::rejectionFor(new ConnectException('putus', $permintaan));
            }

            $balas = $jawaban[$alamat];

            return \GuzzleHttp\Promise\Create::promiseFor($balas);
        };

        $langganan = [];

        foreach ([...array_keys($jawaban), 'https://fcm.googleapis.com/fcm/send/putus'] as $i => $alamat) {
            $contoh      = self::langgananContoh($alamat);
            $langganan[] = ['id' => $i + 10, 'endpoint' => $alamat, 'p256dh' => $contoh['keys']['p256dh'], 'auth' => $contoh['keys']['auth']];
        }

        $hasil = (new PengirimWebPush($config, ['handler' => HandlerStack::create($handler)]))->kirim($langganan, '{"judul":"A","isi":"B"}');

        $this->assertSame([
            10 => PengirimPush::TERKIRIM,
            11 => PengirimPush::KEDALUWARSA,
            12 => PengirimPush::KEDALUWARSA,
            13 => PengirimPush::GAGAL,
            14 => PengirimPush::GAGAL,
        ], $hasil);
        $this->assertCount(5, $diminta);

        $pertama = $diminta[0];
        $this->assertSame('POST', $pertama->getMethod());
        $this->assertSame('aes128gcm', $pertama->getHeaderLine('Content-Encoding'));
        $this->assertSame('86400', $pertama->getHeaderLine('TTL'));
        $this->assertStringStartsWith('vapid t=', $pertama->getHeaderLine('Authorization'));
        $this->assertStringContainsString('k=' . $kunci['publik'], $pertama->getHeaderLine('Authorization'));
        $this->assertStringNotContainsString('"judul"', (string) $pertama->getBody(), 'Isi notifikasi terenkripsi.');
        $this->assertSame([], (new PengirimWebPush($config, ['handler' => new MockHandler()]))->kirim([], 'x'));
    }

    // ---------- Bantuan ----------

    /**
     * `Config\Notifikasi` tanpa kunci dan subjek, apa pun isi `.env` pengembang.
     */
    private static function configKosong(): Notifikasi
    {
        $config               = new Notifikasi();
        $config->vapidPublik  = '';
        $config->vapidRahasia = '';
        $config->subjek       = '';

        return $config;
    }

    /**
     * Alamat situs tanpa garis miring akhir, dari `app.baseURL` di `.env` uji.
     */
    private static function akar(): string
    {
        return rtrim((string) config('App')->baseURL, '/');
    }

    private static function host(): string
    {
        return (string) parse_url(self::akar(), PHP_URL_HOST);
    }

    private static function port(): string
    {
        $port = parse_url(self::akar(), PHP_URL_PORT);

        return $port === null ? '' : ':' . $port;
    }
}
