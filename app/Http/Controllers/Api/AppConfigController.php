<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Identitas aplikasi untuk mobile. Publik: dipakai sebelum nasabah masuk. */
class AppConfigController extends Controller
{
    /** GET /api/app-config */
    public function show(): JsonResponse
    {
        $version = Setting::logoVersion();
        $white = Setting::logoVersion('logo_white_path');

        return response()->json([
            'data' => [
                'name' => Setting::appName(),
                'company' => Setting::companyName(),
                'logo' => $version ? "app-config/logo?v={$version}" : null, // relatif terhadap base URL API
                // Versi putih untuk latar biru; null = aplikasi memakai logo berwarna.
                'logo_white' => $white ? "app-config/logo-white?v={$white}" : null,
            ],
        ]);
    }

    /** GET /api/app-config/logo */
    public function logo(): StreamedResponse
    {
        return $this->serve(Setting::logoPath());
    }

    /** GET /api/app-config/logo-white */
    public function logoWhite(): StreamedResponse
    {
        return $this->serve(Setting::logoPath('logo_white_path'));
    }

    private function serve(?string $path): StreamedResponse
    {
        abort_unless($path, 404);

        return Storage::disk(Setting::DISK)->response($path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
