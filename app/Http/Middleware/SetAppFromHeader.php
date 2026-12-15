<?php

namespace App\Http\Middleware;

use App\Support\CurrentApp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplikasi mobile menyebut dirinya lewat header X-App ("jamo"); tanpa header
 * (atau nilai tak dikenal) berarti aplikasi bawaan, Lumina. Untuk alamat
 * gambar, parameter ?app= dipakai bila header tidak ada.
 */
class SetAppFromHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        // Gambar (logo, latar kartu) dimuat aplikasi tanpa header, jadi alamatnya
        // membawa ?app=jamo sebagai gantinya.
        CurrentApp::set($request->header('X-App') ?? $request->query('app'));

        return $next($request);
    }
}
