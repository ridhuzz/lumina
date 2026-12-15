<?php

namespace App\Http\Controllers;

use App\Models\YearlyStatement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Membuka PDF laporan tahunan dari panel admin (tab baru). */
class AdminYearlyStatementController extends Controller
{
    public function __invoke(Request $request, YearlyStatement $statement): StreamedResponse
    {
        abort_unless($request->user()?->is_admin, 403);
        abort_unless(Storage::disk(YearlyStatement::DISK)->exists($statement->file_path), 404);

        return Storage::disk(YearlyStatement::DISK)->response(
            $statement->file_path,
            $statement->downloadName(),
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store'],
        );
    }
}
