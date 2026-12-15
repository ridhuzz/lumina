<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Bentuk JSON sama dengan Account.fromJson di aplikasi Flutter. */
class AccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->user->name,
            'number' => $this->number,
            'type' => $this->type,
            'balance' => (float) $this->balance,
            // Identitas untuk halaman Profil; null bila belum diisi admin.
            'id_number' => $this->user->id_number,
            'phone' => $this->user->phone,
        ];
    }
}
