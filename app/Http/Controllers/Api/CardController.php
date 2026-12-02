<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CardResource;
use App\Models\Card;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Kartu nasabah (tab "Kartu" di Informasi Rekening aplikasi). */
class CardController extends Controller
{
    /** GET /api/cards — kartu milik nasabah yang sedang login. */
    public function index(Request $request): AnonymousResourceCollection
    {
        return CardResource::collection(
            $request->user()->cards()->orderBy('id')->get()
        );
    }

    /**
     * GET /api/cards/{id}/image — gambar kartu (publik, seperti gambar banner,
     * karena Image.network di aplikasi tidak mengirim token). Hanya gambarnya;
     * nomor, masa berlaku, dan nama hanya lewat GET /api/cards yang butuh login.
     */
    public function image(int $id): StreamedResponse
    {
        $card = Card::find($id);
        abort_unless(
            $card && $card->image_path && Storage::disk(Card::DISK)->exists($card->image_path),
            404
        );

        return Storage::disk(Card::DISK)->response($card->image_path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
