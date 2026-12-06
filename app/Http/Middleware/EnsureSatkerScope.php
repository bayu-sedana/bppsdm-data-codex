<?php

namespace App\Http\Middleware;

use App\Models\Satker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSatkerScope
{
    public function handle(Request $request, Closure $next, string $parameter = 'satker'): Response
    {
        $user = $request->user();
        $routeValue = $request->route($parameter);
        $satkerId = $routeValue instanceof Satker ? $routeValue->getKey() : (int) $routeValue;

        if ($user?->role === 'pusat') {
            abort_unless($user->satker_id !== null && (int) $user->satker_id === $satkerId, 403);
        }

        return $next($request);
    }
}
