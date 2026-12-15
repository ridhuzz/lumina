<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\CurrentApp;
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
        $card = Setting::logoVersion('card_bg_path');
        $icon = Setting::logoVersion('card_icon_path');
        // Gambar dimuat tanpa header X-App, jadi alamatnya menyebut aplikasinya.
        $app = CurrentApp::is(CurrentApp::DEFAULT) ? '' : '&app='.CurrentApp::get();

        return response()->json([
            'data' => [
                'name' => Setting::appName(),
                'company' => Setting::companyName(),
                'logo' => $version ? "app-config/logo?v={$version}{$app}" : null, // relatif terhadap base URL API
                // Versi putih untuk latar biru; null = aplikasi memakai logo berwarna.
                'logo_white' => $white ? "app-config/logo-white?v={$white}{$app}" : null,
                // Kartu digital (hanya aplikasi JAMO): gambar latar (null = kartu bawaan), judul, warna teks, data yang ditulis.
                ...(CurrentApp::is('jamo') ? ['card' => [
                    'background' => $card ? "app-config/card-background?v={$card}{$app}" : null,
                    // Ikon kartu di daftar "Pilih Kartu Kepesertaan Anda"; null = ikon bawaan.
                    'icon' => $icon ? "app-config/card-icon?v={$icon}{$app}" : null,
                    ...Setting::card(),
                ]] : []),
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

    /** GET /api/app-config/card-background */
    public function cardBackground(): StreamedResponse
    {
        return $this->serve(Setting::logoPath('card_bg_path'));
    }

    /** GET /api/app-config/card-icon */
    public function cardIcon(): StreamedResponse
    {
        return $this->serve(Setting::logoPath('card_icon_path'));
    }

    private function serve(?string $path): StreamedResponse
    {
        abort_unless($path, 404);

        return Storage::disk(Setting::DISK)->response($path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
