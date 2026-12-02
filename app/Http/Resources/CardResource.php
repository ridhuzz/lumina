<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Bentuk JSON sama dengan BankCard.fromJson di aplikasi Flutter. */
class CardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'number' => $this->number,
            'expiry' => $this->expiryLabel(),
            'holder_name' => $this->holder_name,
            // Relatif terhadap base URL API; null = aplikasi memakai gambar bawaan.
            'image_url' => $this->imageUrlPath(),
        ];
    }
}
