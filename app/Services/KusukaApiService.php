<?php

namespace App\Services;

use App\Exceptions\KusukaApiException;
use App\Exceptions\KusukaTransientException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class KusukaApiService
{
    private const TOKEN_CACHE_KEY = 'kusuka:api-token';

    private const TOKEN_LOCK_KEY = 'kusuka:api-token-lock';

    /** @return array<string, mixed>|null */
    public function lookup(string $nik): ?array
    {
        try {
            $response = Http::baseUrl($this->baseUrl())
                ->acceptJson()
                ->withToken($this->token())
                ->connectTimeout((int) config('services.kusuka.connect_timeout', 5))
                ->timeout((int) config('services.kusuka.timeout', 15))
                ->get('/api/kusuka/list_desil_bppsdmkp', [
                    'no_kusuka' => $nik,
                    'limit' => 10,
                    'page' => 1,
                ]);
        } catch (ConnectionException $exception) {
            throw new KusukaTransientException('Koneksi ke API KUSUKA gagal: '.$exception->getMessage(), previous: $exception);
        }

        if ($response->status() === 401) {
            Cache::forget(self::TOKEN_CACHE_KEY);
            throw new KusukaTransientException('Token API KUSUKA ditolak dan akan diperbarui.');
        }
        $this->assertSuccessful($response, 'pencarian NIK');

        return $this->firstRecord($response->json());
    }

    public function forgetToken(): void
    {
        Cache::forget(self::TOKEN_CACHE_KEY);
    }

    private function token(): string
    {
        if ($cached = Cache::get(self::TOKEN_CACHE_KEY)) {
            return (string) $cached;
        }

        try {
            return Cache::lock(self::TOKEN_LOCK_KEY, 10)->block(5, function (): string {
                if ($cached = Cache::get(self::TOKEN_CACHE_KEY)) {
                    return (string) $cached;
                }

                return $this->authenticate();
            });
        } catch (KusukaApiException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new KusukaTransientException('Gagal memperoleh kunci autentikasi API KUSUKA.', previous: $exception);
        }
    }

    private function authenticate(): string
    {
        $username = trim((string) config('services.kusuka.username'));
        $password = (string) config('services.kusuka.password');
        if ($username === '' || $password === '') {
            throw new KusukaApiException('Kredensial API KUSUKA belum dikonfigurasi.');
        }

        try {
            $response = Http::baseUrl($this->baseUrl())
                ->acceptJson()
                ->asJson()
                ->connectTimeout((int) config('services.kusuka.connect_timeout', 5))
                ->timeout((int) config('services.kusuka.timeout', 15))
                ->post('/api/auth/login', compact('username', 'password'));
        } catch (ConnectionException $exception) {
            throw new KusukaTransientException('Login API KUSUKA gagal karena gangguan jaringan.', previous: $exception);
        }

        $this->assertSuccessful($response, 'login');
        $token = data_get($response->json(), 'data.token', data_get($response->json(), 'token'));
        if (! is_string($token) || trim($token) === '') {
            throw new KusukaApiException('Respons login API KUSUKA tidak memuat token dan waktu kedaluwarsa yang valid.');
        }

        $expired = data_get($response->json(), 'data.expired')
            ?? data_get($response->json(), 'data.decoded.exp')
            ?? data_get($response->json(), 'data.decoded.expired')
            ?? data_get($response->json(), 'expired')
            ?? $this->jwtExpiration($token);
        if ($expired === null) {
            throw new KusukaApiException('Respons login API KUSUKA tidak memuat waktu kedaluwarsa token yang valid.');
        }

        $expiresAt = $this->expirationTimestamp($expired);
        $ttl = max(1, $expiresAt - now()->timestamp - 60);
        Cache::put(self::TOKEN_CACHE_KEY, $token, $ttl);

        return $token;
    }

    private function assertSuccessful(Response $response, string $operation): void
    {
        if ($response->serverError()) {
            throw new KusukaTransientException("API KUSUKA mengalami gangguan saat {$operation} (HTTP {$response->status()}).");
        }
        if ($response->failed()) {
            throw new KusukaApiException("API KUSUKA menolak {$operation} (HTTP {$response->status()}).");
        }
    }

    /** @param mixed $payload @return array<string, mixed>|null */
    private function firstRecord(mixed $payload): ?array
    {
        if (! is_array($payload)) {
            throw new KusukaApiException('Respons pencarian API KUSUKA bukan JSON yang valid.');
        }

        foreach (['data.data', 'data.items', 'data.rows', 'data.result', 'items', 'rows', 'result'] as $path) {
            $candidate = data_get($payload, $path);
            if (is_array($candidate) && array_is_list($candidate)) {
                return isset($candidate[0]) && is_array($candidate[0]) ? $candidate[0] : null;
            }
        }

        $data = data_get($payload, 'data');
        if (is_array($data)) {
            if (array_is_list($data)) {
                return isset($data[0]) && is_array($data[0]) ? $data[0] : null;
            }

            $knownKeys = ['no_kusuka', 'nama_pelaku_kp', 'kusuka_no_kusuka', 'kusuka_nama_pelaku_kp'];
            if (Arr::hasAny($data, $knownKeys)) {
                return $data;
            }
        }

        if (array_is_list($payload)) {
            return isset($payload[0]) && is_array($payload[0]) ? $payload[0] : null;
        }

        return null;
    }

    private function expirationTimestamp(mixed $expired): int
    {
        if (is_numeric($expired)) {
            $timestamp = (int) $expired;

            return $timestamp > 10_000_000_000 ? (int) floor($timestamp / 1000) : $timestamp;
        }

        try {
            return CarbonImmutable::parse((string) $expired)->timestamp;
        } catch (Throwable $exception) {
            throw new KusukaApiException('Format waktu kedaluwarsa token API KUSUKA tidak valid.', previous: $exception);
        }
    }

    private function jwtExpiration(string $token): mixed
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        $payload = $parts[1];
        $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);
        $decoded = base64_decode(strtr($payload, '-_', '+/'), true);
        if ($decoded === false) {
            return null;
        }

        $claims = json_decode($decoded, true);

        return is_array($claims) ? ($claims['exp'] ?? null) : null;
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.kusuka.base_url', 'https://portaldata.kkp.go.id'), '/');
    }
}
