<?php

declare(strict_types=1);

namespace App;

/** Minimal stateless HMAC-signed session token (user id + expiry). */
final class Token
{
    public function __construct(private readonly string $secret, private readonly int $ttl = 3600)
    {
    }

    public function issue(int $userId, ?int $now = null): string
    {
        $payload = base64_encode((string) json_encode(['uid' => $userId, 'exp' => ($now ?? time()) + $this->ttl]));
        return $payload . '.' . hash_hmac('sha256', $payload, $this->secret);
    }

    /** @return int|null user id, or null when the token is malformed, forged or expired */
    public function verify(string $token, ?int $now = null): ?int
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }
        if (!hash_equals(hash_hmac('sha256', $parts[0], $this->secret), $parts[1])) {
            return null;
        }
        $data = json_decode((string) base64_decode($parts[0], true), true);
        if (!is_array($data) || !isset($data['uid'], $data['exp']) || !is_int($data['uid']) || !is_int($data['exp'])) {
            return null;
        }
        return $data['exp'] >= ($now ?? time()) ? $data['uid'] : null;
    }
}
