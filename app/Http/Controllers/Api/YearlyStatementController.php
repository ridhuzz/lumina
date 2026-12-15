<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\YearlyStatementResource;
use App\Models\YearlyStatement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Laporan tahunan (RSJHT) nasabah di aplikasi JAMO. */
class YearlyStatementController extends Controller
{
    /** GET /api/yearly-statements — tahun terbaru dulu; ?number= untuk satu No. KPJ. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $request->user()->yearlyStatements()->with('membership')
            ->orderByDesc('year')->orderBy('yearly_statements.id');

        if ($request->filled('number')) {
            $query->where('memberships.number', $request->string('number'));
        }

        return YearlyStatementResource::collection($query->get());
    }

    /** GET /api/yearly-statements/{id}/file — PDF, hanya untuk pemiliknya. */
    public function file(Request $request, int $id): StreamedResponse
    {
        // Dicari lewat kepesertaan milik user: laporan orang lain = 404.
        $statement = $request->user()->yearlyStatements()->with('membership')->find($id);
        abort_unless(
            $statement && Storage::disk(YearlyStatement::DISK)->exists($statement->file_path),
            404,
            __('Laporan tidak ditemukan.'),
        );

        return Storage::disk(YearlyStatement::DISK)->response(
            $statement->file_path,
            $statement->downloadName(),
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store'],
        );
    }
}
