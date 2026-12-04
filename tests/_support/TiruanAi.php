<?php

namespace Tests\Support;

use CodeIgniter\HTTP\URI;
use CodeIgniter\Test\Mock\MockCURLRequest;
use RuntimeException;

/**
 * Tiruan API chat kompatibel OpenAI untuk uji asisten (F14-16), tanpa
 * panggilan jaringan. Pasang dengan `Services::injectMock('curlrequest', $tiruan)`.
 *
 * - `$teks`: isi `choices[0].message.content` yang dijawab.
 * - `$status`: kode HTTP (bawaan 200); selain 2xx berupa galat penyedia.
 * - `$putus`: lempar galat seperti batas waktu cURL.
 * - `$mentah`: badan jawaban apa adanya (misalnya JSON rusak).
 * - `$tanpaUsage`: jawaban tanpa `usage` (token diperkirakan).
 *
 * Setiap kiriman dicatat di `$kiriman` (JSON terurai) dan pilihan cURL-nya di `$pilihan`.
 */
final class TiruanAi extends MockCURLRequest
{
    public string $teks = 'Lomba diadakan di Stadion Karangan. Lihat [Waktu dan tempat](http://example.com/#lokasi).';

    public int $status = 200;

    public bool $putus = false;

    public ?string $mentah = null;

    public bool $tanpaUsage = false;

    /**
     * @var list<array<string, mixed>>
     */
    public array $kiriman = [];

    /**
     * @var list<array<int, mixed>>
     */
    public array $pilihan = [];

    public function __construct()
    {
        parent::__construct(config('App'), new URI('https://ai.contoh.test/'), service('response'));
    }

    /**
     * @param array<int, mixed> $curlOptions
     */
    protected function sendRequest(array $curlOptions = []): string
    {
        $this->response  = clone $this->responseOrig;
        $this->pilihan[] = $curlOptions;
        $isi             = json_decode((string) ($curlOptions[CURLOPT_POSTFIELDS] ?? ''), true);
        $this->kiriman[] = is_array($isi) ? $isi : [];

        if ($this->putus) {
            throw new RuntimeException('Operation timed out after 20001 milliseconds (tiruan).');
        }

        $badan = $this->mentah ?? json_encode([
            'id'      => 'chatcmpl-karangan',
            'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => $this->teks], 'finish_reason' => 'stop']],
        ] + ($this->tanpaUsage ? [] : ['usage' => ['prompt_tokens' => 900, 'completion_tokens' => 100, 'total_tokens' => 1000]]));

        $teksStatus = $this->status === 200 ? 'OK' : 'Galat';

        return "HTTP/1.1 {$this->status} {$teksStatus}\r\nContent-Type: application/json\r\n\r\n" . $badan;
    }
}
