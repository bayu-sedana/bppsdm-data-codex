<?php

namespace App\Services;

use App\Models\ApiClient;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;
use stdClass;

class OutboundJwtService
{
    /** @return array{token: string, expired: int} */
    public function issue(ApiClient $client): array
    {
        $issuedAt = now()->timestamp;
        $expiresAt = $issuedAt + max(60, (int) config('outbound_api.jwt_ttl'));
        $payload = [
            'iss' => config('outbound_api.jwt_issuer'),
            'aud' => config('outbound_api.jwt_audience'),
            'iat' => $issuedAt,
            'nbf' => $issuedAt,
            'exp' => $expiresAt,
            'sub' => (string) $client->getKey(),
            'username' => $client->username,
        ];

        return [
            'token' => JWT::encode($payload, $this->secret(), 'HS256'),
            'expired' => $expiresAt,
        ];
    }

    public function decode(string $token): stdClass
    {
        return JWT::decode($token, new Key($this->secret(), 'HS256'));
    }

    private function secret(): string
    {
        $secret = (string) config('outbound_api.jwt_secret');

        if (str_starts_with($secret, 'base64:')) {
            $decoded = base64_decode(substr($secret, 7), true);
            $secret = $decoded === false ? '' : $decoded;
        }

        if (strlen($secret) < 32) {
            throw new RuntimeException('OUTBOUND_API_JWT_SECRET atau APP_KEY harus berisi minimal 32 byte.');
        }

        return $secret;
    }
}
