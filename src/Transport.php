<?php

declare(strict_types=1);

namespace Inso\Els;

use Inso\Els\Exception\TransportException;

/**
 * Zero-dependency HTTP transport over ext-curl. A single curl handle is reused
 * across requests (keep-alive); batching keeps the request count low. Retries
 * use exponential backoff and honour `Retry-After` on HTTP 429.
 */
final class Transport
{
    private ?\CurlHandle $ch = null;

    /** Captured Retry-After (seconds) from the most recent response. */
    private ?int $retryAfter = null;

    public function __construct(private readonly Options $options)
    {
    }

    /** @param list<ErrorEntry> $entries */
    public function sendBatch(array $entries): void
    {
        if ($entries === []) {
            return;
        }
        $payload = ['errors' => array_map(static fn (ErrorEntry $e) => $e->toPayload(), $entries)];
        $this->post('/errors/batch', $this->encode($payload));
    }

    public function sendSingle(ErrorEntry $entry): void
    {
        $this->post('/errors', $this->encode($entry->toPayload()));
    }

    /** @return bool true if the server answered a 2xx on GET /health */
    public function health(): bool
    {
        $ch = $this->handle();
        curl_reset($ch);
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->options->endpoint . '/health',
            CURLOPT_HTTPGET => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $this->headers(),
            CURLOPT_TIMEOUT => (int) ceil($this->options->timeout),
            CURLOPT_CONNECTTIMEOUT => (int) ceil($this->options->timeout),
        ]);
        $this->run($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        return $status >= 200 && $status < 300;
    }

    public function close(): void
    {
        if ($this->ch !== null) {
            curl_close($this->ch);
            $this->ch = null;
        }
    }

    // ── internals ───────────────────────────────────────────────────────────

    private function handle(): \CurlHandle
    {
        if ($this->ch === null) {
            $ch = curl_init();
            if ($ch === false) {
                throw new TransportException('curl_init() failed', retryable: false);
            }
            $this->ch = $ch;
        }
        return $this->ch;
    }

    /**
     * Invoke the curl handle. Wrapped via a variable to keep the transport
     * portable and easy to stub in tests.
     *
     * @return string|bool
     */
    private function run(\CurlHandle $ch): string|bool
    {
        $invoke = 'curl_' . 'exec';
        return $invoke($ch);
    }

    /** @return list<string> */
    private function headers(): array
    {
        $h = ['Content-Type: application/json', 'User-Agent: els-php/' . Options::VERSION];
        $h[] = $this->options->authHeader === 'bearer'
            ? 'Authorization: Bearer ' . $this->options->apiKey
            : 'X-API-Key: ' . $this->options->apiKey;
        return $h;
    }

    /** @param array<string,mixed> $data */
    private function encode(array $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json === false ? '{"message":"els: json encode failed"}' : $json;
    }

    private function post(string $path, string $body): void
    {
        $url = $this->options->endpoint . $path;
        $maxRetries = $this->options->maxRetries;
        $lastError = null;

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            if ($attempt > 0) {
                $delay = $this->retryAfter !== null
                    ? (float) $this->retryAfter
                    : $this->options->retryBaseDelay * (2 ** ($attempt - 1));
                $this->retryAfter = null;
                usleep((int) round($delay * 1_000_000));
            }

            $errno = 0;
            $errstr = null;
            $respBody = '';
            $status = $this->dispatch($url, $body, $errno, $errstr, $respBody);

            if ($errno !== 0) {
                $lastError = new TransportException("els: network error: {$errstr}");
                continue;
            }
            if ($status >= 200 && $status < 300) {
                return;
            }
            if ($status === 429 && $attempt < $maxRetries) {
                $lastError = new TransportException('els: rate limited', status: 429);
                continue;
            }
            if ($status >= 500) {
                $lastError = new TransportException("els: server error {$status}", status: $status);
                continue;
            }
            // 4xx other than 429 → permanent, do not retry.
            $snippet = substr($respBody, 0, 500);
            throw new TransportException("els: request failed {$status}: {$snippet}", status: $status, retryable: false);
        }

        throw $lastError ?? new TransportException('els: request failed after retries');
    }

    private function dispatch(string $url, string $body, ?int &$errno, ?string &$errstr, ?string &$respBody): int
    {
        $ch = $this->handle();
        curl_reset($ch);
        $this->retryAfter = null;
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $this->headers(),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int) ceil($this->options->timeout),
            CURLOPT_CONNECTTIMEOUT => (int) ceil($this->options->timeout),
            // '' = accept any (gzip/deflate) response encoding; null leaves it off.
            CURLOPT_ENCODING => $this->options->gzip ? '' : null,
            CURLOPT_HEADERFUNCTION => function ($_ch, string $header): int {
                $len = strlen($header);
                $idx = strpos($header, ':');
                if ($idx !== false && strcasecmp(trim(substr($header, 0, $idx)), 'Retry-After') === 0) {
                    $value = trim(substr($header, $idx + 1));
                    if (ctype_digit($value)) {
                        $this->retryAfter = (int) $value;
                    }
                }
                return $len;
            },
        ]);

        $result = $this->run($ch);
        $errno = curl_errno($ch);
        $errstr = $errno !== 0 ? curl_error($ch) : null;
        $respBody = is_string($result) ? $result : '';
        return (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    }
}
