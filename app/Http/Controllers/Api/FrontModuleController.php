<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FrontModule;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Modul halaman depan aplikasi. Publik (tanpa token): tampil sebelum masuk. */
class FrontModuleController extends Controller
{
    /** GET /api/front-menu — modul aktif per bagian, sudah berurutan. */
    public function index(): JsonResponse
    {
        $modules = FrontModule::query()->where('is_active', true)->ordered()->get()->groupBy('section');
        $items = fn (string $section): array => ($modules[$section] ?? collect())
            ->map->toMenuItem()->values()->all();

        return response()->json([
            'data' => [
                'quick' => $items('quick'),
                'services' => $items('service'),
            ],
        ]);
    }

    /** GET /api/front-modules/{id}/icon — ikon unggahan modul aktif. */
    public function icon(int $id): StreamedResponse
    {
        $module = FrontModule::anyApp()->where('is_active', true)->find($id);
        abort_unless(
            $module && $module->icon_path && Storage::disk(FrontModule::DISK)->exists($module->icon_path),
            404
        );

        return Storage::disk(FrontModule::DISK)->response($module->icon_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
