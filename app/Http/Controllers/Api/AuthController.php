<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Services\OutboundJwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request, OutboundJwtService $jwt): JsonResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $client = ApiClient::query()->where('username', $credentials['username'])->first();

        if (! $client?->is_active || ! Hash::check($credentials['password'], $client->password)) {
            return response()->json([
                'status' => 401,
                'message' => 'Username atau password tidak valid.',
                'data' => null,
            ], 401);
        }

        $token = $jwt->issue($client);
        $client->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'status' => 200,
            'message' => 'Berhasil',
            'data' => $token,
        ]);
    }
}
