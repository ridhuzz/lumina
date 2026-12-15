<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Bentuk JSON sama dengan YearlyStatement.fromJson di aplikasi JAMO. */
class YearlyStatementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'year' => $this->year,
            'number' => $this->membership->number,
            'type' => $this->membership->type,
            'size' => $this->size,
            'uploaded_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
