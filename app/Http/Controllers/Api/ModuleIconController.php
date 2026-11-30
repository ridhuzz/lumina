<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Module;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * GET /api/modules/{id}/icon — ikon unggahan sebuah modul (publik, seperti
 * gambar banner, karena Image.network di aplikasi tidak mengirim token).
 */
class ModuleIconController extends Controller
{
    public function __invoke(int $id): StreamedResponse
    {
        $module = Module::anyApp()->find($id);
        abort_unless(
            $module && $module->icon_path && Storage::disk(Module::DISK)->exists($module->icon_path),
            404
        );

        return Storage::disk(Module::DISK)->response($module->icon_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
