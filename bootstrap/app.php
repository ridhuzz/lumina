<?php

use App\Http\Middleware\RestoreAuthorizationHeader;
use App\Http\Middleware\SetAppFromHeader;
use App\Http\Middleware\SetLocaleFromHeader;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Pesan API ikut bahasa aplikasi (header Accept-Language).
        // Token cadangan X-Authorization bila server membuang header Authorization.
        $middleware->api(prepend: [
            RestoreAuthorizationHeader::class,
            SetLocaleFromHeader::class,
            // Aplikasi mana yang meminta (header X-App): Lumina atau JAMO.
            SetAppFromHeader::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
