<?php
// The transport the generated operations share (hand-written).

declare(strict_types=1);

namespace Envelope;

final class Transport
{
    public const VERSION = '0.2.0';

    private string $baseUrl;

    public function __construct(private string $apiKey, string $baseUrl, private float $timeout)
    {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('Envelope: an API key is required');
        }
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $headers
     * @throws EnvelopeException
     */
    public function request(string $method, string $path, array $query, array $headers, mixed $body, bool $binary, bool $paged): mixed
    {
        $q = [];
        foreach ($query as $k => $v) {
            if ($v === null || $v === '') {
                continue;
            }
            foreach ((array) $v as $x) {
                $q[] = rawurlencode($k) . '=' . rawurlencode(is_bool($x) ? ($x ? 'true' : 'false') : (string) $x);
            }
        }
        $url = $this->baseUrl . $path . ($q ? '?' . implode('&', $q) : '');
        $h = ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json', 'User-Agent: envelope-sdk-php/' . self::VERSION];
        foreach ($headers as $k => $v) {
            if ($v !== null && $v !== '') {
                $h[] = $k . ': ' . $v;
            }
        }
        $ch = curl_init($url);
        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT_MS => (int) ($this->timeout * 1000),
        ];
        if ($body !== null) {
            $h[] = 'Content-Type: ' . ($binary ? 'application/octet-stream' : 'application/json');
            $opts[CURLOPT_POSTFIELDS] = $binary ? (string) $body : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        }
        $opts[CURLOPT_HTTPHEADER] = $h;
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        if ($raw === false) {
            $msg = curl_error($ch);
            curl_close($ch);
            throw new EnvelopeException($msg, 0);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        $respHeaders = substr((string) $raw, 0, $headerSize);
        $doc = json_decode(substr((string) $raw, $headerSize), true);
        if ($status >= 300) {
            $code = is_array($doc) ? ($doc['code'] ?? ($doc['data']['code'] ?? null)) : null;
            $retry = preg_match('/^retry-after:\s*(\d+)/mi', $respHeaders, $m) ? (int) $m[1] : null;
            $message = is_array($doc) && isset($doc['message']) && $doc['message'] !== '' ? (string) $doc['message'] : 'HTTP ' . $status;
            throw new EnvelopeException($message, $status, is_string($code) ? $code : null, $doc, $retry);
        }
        $data = is_array($doc) ? ($doc['data'] ?? null) : null;
        if ($paged) {
            return new Page(is_array($data) ? $data : [], is_array($doc) ? ($doc['meta']['nextCursor'] ?? null) ?: null : null);
        }
        return $data;
    }
}
