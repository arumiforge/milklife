<?php

namespace App\Libraries\Asisten;

use CodeIgniter\HTTP\CURLRequest;
use JsonException;
use RuntimeException;
use Throwable;

/**
 * Klien API chat kompatibel OpenAI (`{alamat dasar}/chat/completions`) untuk
 * asisten (F14-16, K255), lewat cURL CodeIgniter tanpa pustaka baru dan
 * tanpa streaming. Uji mengganti `service('curlrequest')` dengan tiruan.
 *
 *     $jawab = (new KlienAi($alamat, $model, $kunci, 0.3, 400, 20))->obrolan($pesan);
 *     // ['teks' => '…', 'token' => 321, 'token_perkiraan' => false]
 *
 * Galat (batas waktu, 4xx/5xx, JSON rusak) dilempar sebagai `RuntimeException`
 * dengan pesan yang mudah dipahami admin, tanpa isi kunci.
 *
 * Pindai lembar wasit (F17-08) mengirim `content` berupa daftar bagian
 * (`[['type' => 'text', …], ['type' => 'image_url', …]]`) dan bisa meminta
 * jawaban JSON (`$formatJson`); perkiraan token hanya menghitung teksnya.
 */
final class KlienAi
{
    public function __construct(
        private readonly string $alamatDasar,
        private readonly string $model,
        private readonly string $kunci,
        private readonly float $suhu,
        private readonly int $tokenJawaban,
        private readonly int $batasWaktu,
        private readonly ?CURLRequest $http = null,
        private readonly bool $formatJson = false,
    ) {
    }

    /**
     * @param list<array{role: string, content: string|list<array<string, mixed>>}> $pesan
     *
     * @return array{teks: string, token: int, token_perkiraan: bool}
     *
     * @throws RuntimeException
     */
    public function obrolan(array $pesan): array
    {
        $alamat = rtrim($this->alamatDasar, '/') . '/chat/completions';
        $badan  = json_encode([
            'model'       => $this->model,
            'messages'    => $pesan,
            'temperature' => $this->suhu,
            'max_tokens'  => $this->tokenJawaban,
            'stream'      => false,
        ] + ($this->formatJson ? ['response_format' => ['type' => 'json_object']] : []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $jawaban = ($this->http ?? service('curlrequest'))->post($alamat, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->kunci,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ],
                'body'            => $badan,
                'timeout'         => $this->batasWaktu,
                'connect_timeout' => min(10, $this->batasWaktu),
                'http_errors'     => false,
            ]);
        } catch (Throwable $e) {
            throw new RuntimeException('Layanan penjawab tidak menjawab dalam ' . $this->batasWaktu . ' detik atau tidak bisa dihubungi (' . $this->tanpaKunci($e->getMessage()) . ').', 0, $e);
        }

        $status = $jawaban->getStatusCode();
        $isi    = (string) $jawaban->getBody();

        if ($status >= 400) {
            throw new RuntimeException(self::pesanStatus($status, $this->pesanGalat($isi)));
        }

        try {
            $json = json_decode($isi, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException('Jawaban layanan penjawab bukan JSON yang bisa dibaca. Periksa alamat layanan (biasanya berakhiran /v1).');
        }

        $teks = is_array($json) ? ($json['choices'][0]['message']['content'] ?? null) : null;

        if (! is_string($teks) || trim($teks) === '') {
            throw new RuntimeException('Jawaban layanan penjawab kosong atau tidak berbentuk chat/completions. Periksa alamat layanan dan nama model.');
        }

        $token = is_array($json['usage'] ?? null) && is_numeric($json['usage']['total_tokens'] ?? null) ? (int) $json['usage']['total_tokens'] : null;

        return [
            'teks'            => $teks,
            'token'           => $token ?? self::perkiraanToken(implode(' ', array_map(self::teksIsi(...), array_column($pesan, 'content'))) . $teks),
            'token_perkiraan' => $token === null,
        ];
    }

    /**
     * Perkiraan token bila `usage` tidak ada: 4 huruf = 1 token.
     */
    public static function perkiraanToken(string $teks): int
    {
        return (int) ceil(mb_strlen($teks) / 4);
    }

    /**
     * Teks satu isi pesan: string apa adanya, atau gabungan bagian `text`
     * (gambar tidak dihitung).
     *
     * @param string|list<array<string, mixed>> $isi
     */
    private static function teksIsi(string|array $isi): string
    {
        if (is_string($isi)) {
            return $isi;
        }

        return implode(' ', array_map(static fn (array $b): string => ($b['type'] ?? '') === 'text' ? (string) ($b['text'] ?? '') : '', $isi));
    }

    public static function pesanStatus(int $status, string $rinci = ''): string
    {
        $pesan = match (true) {
            $status === 401, $status === 403 => 'Kunci layanan ditolak. Periksa kuncinya dan hak aksesnya.',
            $status === 404                  => 'Alamat atau model tidak ditemukan. Periksa alamat layanan (biasanya berakhiran /v1) dan nama model.',
            $status === 429                  => 'Layanan penjawab menolak karena kuota atau batas permintaan akun habis. Periksa saldo atau batas di penyedia.',
            $status >= 500                   => 'Layanan penjawab sedang bermasalah (galat ' . $status . '). Coba lagi nanti.',
            default                          => 'Layanan penjawab menolak permintaan (galat ' . $status . ').',
        };

        return $rinci === '' ? $pesan : $pesan . ' Pesan penyedia: ' . $rinci;
    }

    private function pesanGalat(string $isi): string
    {
        $json  = json_decode($isi, true);
        $pesan = is_array($json) ? ($json['error']['message'] ?? $json['message'] ?? '') : '';

        return is_string($pesan) ? mb_substr($this->tanpaKunci(trim($pesan)), 0, 200) : '';
    }

    /**
     * Buang kunci dari teks galat sebelum dicatat atau ditampilkan.
     */
    private function tanpaKunci(string $teks): string
    {
        return $this->kunci === '' ? $teks : str_replace($this->kunci, '[kunci]', $teks);
    }
}
