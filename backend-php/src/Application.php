<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Framework-free REST application. handle() is a pure function of (method, path, headers, body)
 * so it is fully unit-testable without a web server.
 */
final class Application
{
    /** @param array<string, mixed> $catalog decoded data/cities.json */
    public function __construct(
        private readonly PDO $db,
        private readonly MlClientInterface $ml,
        private readonly Token $tokens,
        private readonly array $catalog,
        private readonly string $corsOrigin = '*',
    ) {
    }

    /**
     * @param array<string, string> $headers lower-cased request headers
     * @param array<string, mixed>|null $body decoded JSON body (null when absent or invalid)
     * @return array{status:int, headers:array<string,string>, body:array<string, mixed>|list<mixed>}
     */
    public function handle(string $method, string $path, array $headers = [], ?array $body = null): array
    {
        $cors = [
            'Access-Control-Allow-Origin' => $this->corsOrigin,
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
            'Access-Control-Max-Age' => '600',
        ];
        $result = $method === 'OPTIONS' ? [204, []] : $this->route($method, $this->normalize($path), $headers, $body);
        return ['status' => $result[0], 'headers' => $cors, 'body' => $result[1]];
    }

    private function normalize(string $path): string
    {
        $path = (string) parse_url($path, PHP_URL_PATH);
        $path = preg_replace('#^/api#', '', $path) ?? '';
        return '/' . trim($path, '/');
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $body
     * @return array{0:int, 1:array<string, mixed>|list<mixed>}
     */
    private function route(string $method, string $path, array $headers, ?array $body): array
    {
        if ($method === 'GET' && $path === '/health') {
            $ml = $this->ml->health();
            return [200, ['status' => 'ok', 'service' => 'php-backend', 'ml_service' => $ml === null ? 'down' : 'up']];
        }
        if ($method === 'GET' && $path === '/cities') {
            return [200, ['model' => $this->catalog['model'] ?? [], 'cities' => $this->catalog['cities'] ?? []]];
        }
        if ($method === 'GET' && preg_match('#^/cities/([a-z0-9-]+)$#', $path, $m) === 1) {
            return $this->city($m[1]);
        }
        if ($method === 'POST' && $path === '/register') {
            return $this->register($body);
        }
        if ($method === 'POST' && $path === '/login') {
            return $this->login($body);
        }
        if ($path === '/predict' || $path === '/predictions') {
            $uid = $this->authenticate($headers);
            if ($uid === null) {
                return [401, ['error' => 'Authentication required']];
            }
            if ($method === 'POST' && $path === '/predict') {
                return $this->predict($uid, $body);
            }
            if ($method === 'GET' && $path === '/predictions') {
                return $this->history($uid);
            }
        }
        return [404, ['error' => 'Not found']];
    }

    /** @return array{0:int, 1:array<string, mixed>} */
    private function city(string $id): array
    {
        foreach ($this->catalog['cities'] ?? [] as $city) {
            if (is_array($city) && ($city['id'] ?? null) === $id) {
                return [200, $city];
            }
        }
        return [404, ['error' => 'City not found']];
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array{0:int, 1:array<string, mixed>}
     */
    private function credentials(?array $body): ?array
    {
        $email = is_string($body['email'] ?? null) ? strtolower(trim($body['email'])) : '';
        $password = is_string($body['password'] ?? null) ? $body['password'] : '';
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < 8) {
            return null;
        }
        return [$email, $password];
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array{0:int, 1:array<string, mixed>}
     */
    private function register(?array $body): array
    {
        $cred = $this->credentials($body);
        if ($cred === null) {
            return [422, ['error' => 'Valid email and a password of at least 8 characters are required']];
        }
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$cred[0]]);
        if ($stmt->fetch() !== false) {
            return [409, ['error' => 'Email already registered']];
        }
        $this->db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)')
            ->execute([$cred[0], password_hash($cred[1], PASSWORD_DEFAULT)]);
        return [201, ['message' => 'Registered', 'email' => $cred[0]]];
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array{0:int, 1:array<string, mixed>}
     */
    private function login(?array $body): array
    {
        $cred = $this->credentials($body);
        if ($cred !== null) {
            $stmt = $this->db->prepare('SELECT id, password_hash FROM users WHERE email = ?');
            $stmt->execute([$cred[0]]);
            $row = $stmt->fetch();
            if (is_array($row) && password_verify($cred[1], (string) $row['password_hash'])) {
                return [200, ['token' => $this->tokens->issue((int) $row['id']), 'email' => $cred[0]]];
            }
        }
        return [401, ['error' => 'Invalid email or password']];
    }

    /** @param array<string, string> $headers */
    private function authenticate(array $headers): ?int
    {
        $auth = $headers['authorization'] ?? '';
        if (preg_match('/^Bearer\s+(\S+)$/i', $auth, $m) !== 1) {
            return null;
        }
        return $this->tokens->verify($m[1]);
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array{0:int, 1:array<string, mixed>}
     */
    private function predict(int $uid, ?array $body): array
    {
        if ($body === null || !isset($body['city']) || !is_string($body['city'])) {
            return [422, ['error' => 'JSON body with all model features (including city) is required']];
        }
        $res = $this->ml->predict($body);
        if ($res['status'] === 200) {
            $rp = $res['body']['rain_probability'] ?? null;
            $this->db->prepare('INSERT INTO predictions (user_id, city, prediction, rain_probability) VALUES (?, ?, ?, ?)')
                ->execute([
                    $uid,
                    $body['city'],
                    (int) ($res['body']['prediction'] ?? 0),
                    is_numeric($rp) ? (float) $rp : null,
                ]);
        }
        return [$res['status'], $res['body']];
    }

    /** @return array{0:int, 1:array<string, mixed>} */
    private function history(int $uid): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, city, prediction, rain_probability, created_at FROM predictions
             WHERE user_id = ? ORDER BY id DESC LIMIT 50'
        );
        $stmt->execute([$uid]);
        return [200, ['predictions' => $stmt->fetchAll()]];
    }
}
