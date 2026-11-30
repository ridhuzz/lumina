<?php

namespace App\Http\Middleware;

use App\Support\CurrentApp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplikasi mobile menyebut dirinya lewat header X-App ("jamo"); tanpa header
 * (atau nilai tak dikenal) berarti aplikasi bawaan, Lumina.
 */
class SetAppFromHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        CurrentApp::set($request->header('X-App'));

        return $next($request);
    }
}
