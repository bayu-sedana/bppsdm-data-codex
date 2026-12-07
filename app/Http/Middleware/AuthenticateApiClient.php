<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use App\Services\OutboundJwtService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuthenticateApiClient
{
    public function __construct(private readonly OutboundJwtService $jwt) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return $this->unauthenticated();
        }

        try {
            $payload = $this->jwt->decode($token);
            if (($payload->iss ?? null) !== config('outbound_api.jwt_issuer')
                || ($payload->aud ?? null) !== config('outbound_api.jwt_audience')) {
                return $this->unauthenticated();
            }
            $client = ApiClient::query()->find($payload->sub ?? null);
        } catch (Throwable) {
            return $this->unauthenticated();
        }

        if (! $client?->is_active) {
            return $this->unauthenticated();
        }

        $request->attributes->set('api_client', $client);

        return $next($request);
    }

    private function unauthenticated(): JsonResponse
    {
        return response()->json([
            'status' => 401,
            'message' => 'Token Bearer tidak valid atau telah kedaluwarsa.',
            'data' => null,
        ], 401);
    }
}
