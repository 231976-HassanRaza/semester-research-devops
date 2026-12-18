<?php

declare(strict_types=1);

namespace App;

/** HTTP client for the internal Python/Flask research model (reached over the Docker network). */
final class MlClient implements MlClientInterface
{
    public function __construct(private readonly string $baseUrl, private readonly int $timeout = 30)
    {
    }

    public function health(): ?array
    {
        [$status, $body] = $this->request('GET', '/health', null);
        return $status === 200 ? $body : null;
    }

    public function predict(array $features): array
    {
        [$status, $body] = $this->request('POST', '/predict', $features);
        if ($status === 0) {
            return ['status' => 502, 'body' => ['error' => 'ML service unreachable']];
        }
        return ['status' => $status, 'body' => $body];
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array{0:int, 1:array<string, mixed>}
     */
    private function request(string $method, string $path, ?array $payload): array
    {
        $ch = curl_init(rtrim($this->baseUrl, '/') . $path);
        if ($ch === false) {
            return [0, []];
        }
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_CUSTOMREQUEST => $method,
        ];
        if ($payload !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload);
            $opts[CURLOPT_HTTPHEADER] = ['Content-Type: application/json'];
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if (!is_string($raw)) {
            return [0, []];
        }
        $decoded = json_decode($raw, true);
        return [$status, is_array($decoded) ? $decoded : []];
    }
}
