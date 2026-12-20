<?php
declare(strict_types=1);
namespace OpiCalc;

final class Client
{
    private const BASE = 'https://www.opicalc.com/api/v1';
    private readonly string $key;
    private readonly \Closure $transport;

    /** The optional transport is intended for testing. Keep API keys server-side. */
    public function __construct(string $apiKey, ?callable $transport = null)
    {
        $apiKey = trim($apiKey);
        if ($apiKey === '' || str_contains($apiKey, "\r") || str_contains($apiKey, "\n")) {
            throw new \InvalidArgumentException('A valid API key is required.');
        }
        $this->key = $apiKey;
        $this->transport = $transport === null ? self::http(...) : \Closure::fromCallable($transport);
    }

    private static function http(string $url, string $method, array $headers, ?string $body): array
    {
        $options = [
            'method' => $method, 'header' => implode("\r\n", $headers),
            'timeout' => 15, 'ignore_errors' => true, 'follow_location' => 0,
        ];
        if ($body !== null) $options['content'] = $body;
        $context = stream_context_create([
            'http' => $options,
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $stream = @fopen($url, 'rb', false, $context);
        if ($stream === false) throw new \RuntimeException('OpiCalc transport failed.');
        $meta = stream_get_meta_data($stream);
        $content = stream_get_contents($stream, 8388609);
        fclose($stream);
        if ($content === false || strlen($content) > 8388608) throw new \RuntimeException('Invalid or oversized API response.');
        $lines = $meta['wrapper_data'] ?? [];
        $status = 0;
        $responseHeaders = [];
        foreach ($lines as $line) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $m)) $status = (int)$m[1];
            elseif (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $responseHeaders[strtolower(trim($name))] = trim($value);
            }
        }
        return [$status, $responseHeaders, $content];
    }

    private function request(string $method, string $path, array $query = [], array|object|null $body = null): array
    {
        $url = self::BASE . $path . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
        $headers = ['Accept: application/json', 'Authorization: Bearer ' . $this->key];
        $encoded = null;
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            $encoded = json_encode($body, JSON_THROW_ON_ERROR);
        }
        [$status, $responseHeaders, $raw] = ($this->transport)($url, $method, $headers, $encoded);
        $data = json_decode($raw, true);
        if ($status < 200 || $status >= 300) {
            $error = is_array($data['error'] ?? null) ? $data['error'] : [];
            throw new ApiException($status, $error['message'] ?? 'OpiCalc request failed.',
                $error['code'] ?? null, $error['request_id'] ?? $responseHeaders['x-request-id'] ?? null,
                $responseHeaders['retry-after'] ?? null);
        }
        if (!is_array($data)) throw new \RuntimeException('Invalid OpiCalc JSON response.');
        return $data;
    }

    public function searchDrugs(string $query, int $limit = 10): array
    {
        if (strlen(trim($query)) < 2 || $limit < 1 || $limit > 50) throw new \InvalidArgumentException('Invalid search parameters.');
        return $this->request('GET', '/drugs/search', ['q' => $query, 'limit' => $limit]);
    }

    public function drug(string $slug, array $fields = []): array
    {
        self::slug($slug);
        return $this->request('GET', '/drugs/' . $slug, $fields ? ['fields' => implode(',', $fields)] : []);
    }

    public function interaction(string $first, string $second): array
    {
        if (trim($first) === '' || trim($second) === '') throw new \InvalidArgumentException('Two drug names are required.');
        return $this->request('GET', '/drugs/interactions', ['drug1' => $first, 'drug2' => $second]);
    }

    public function screen(array $drugs): array
    {
        if (count($drugs) < 2 || count($drugs) > 20) throw new \InvalidArgumentException('Provide 2 to 20 drugs.');
        return $this->request('POST', '/drugs/interactions/batch', [], ['drugs' => array_values($drugs)]);
    }

    public function compute(string $calculator, array $inputs): array
    {
        self::slug($calculator);
        return $this->request('POST', '/calculators/compute', [], ['calculator' => $calculator, 'inputs' => (object)$inputs]);
    }

    public function guidelines(string $query, ?string $country = null): array
    {
        return $this->request('GET', '/guidelines', array_filter(['q' => $query, 'country' => $country], static fn($v) => $v !== null));
    }

    public function laboratory(string $id, array $inputs): array
    {
        self::slug($id);
        return $this->request('POST', '/lab/' . $id, [], (object)$inputs);
    }

    public function imaging(string $id, array $inputs): array
    {
        self::slug($id);
        return $this->request('POST', '/imaging/' . $id, [], (object)$inputs);
    }

    public function usage(): array { return $this->request('GET', '/usage'); }

    private static function slug(string $value): void
    {
        if (strlen($value) > 120 || !preg_match('/^[a-z0-9][a-z0-9-]*$/D', $value)) {
            throw new \InvalidArgumentException('Invalid resource identifier.');
        }
    }
}
