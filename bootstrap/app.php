<?php

use App\Http\Middleware\AuthenticateApiClient;
use App\Http\Middleware\EnsureSatkerScope;
use App\Http\Middleware\EnsureUserHasRole;
use App\Support\UploadLimit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'satker.scope' => EnsureSatkerScope::class,
            'api.client' => AuthenticateApiClient::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            $message = UploadLimit::postTooLargeMessage(UploadLimit::keyForPath($request->path()));

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            return redirect()->to(UploadLimit::backUrl($request));
        });
    })->create();
