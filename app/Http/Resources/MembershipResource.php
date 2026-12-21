<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Bentuk JSON sama dengan Membership.fromJson di aplikasi JAMO. */
class MembershipResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'number' => $this->number,
            'card_number' => $this->card_number,
            'company' => $this->company,
            'employee_count' => $this->employee_count,
            'is_active' => $this->is_active,
            // Saldo JHT kepesertaan ini; null = aplikasi memakai saldo rekening.
            'jht_balance' => $this->jht_balance === null ? null : (float) $this->jht_balance,
            'joined_at' => $this->joined_at?->toDateString(),
            // Rincian untuk halaman Cek Saldo; null bila belum diisi admin.
            'last_wage' => $this->last_wage === null ? null : (float) $this->last_wage,
            // Bulan iuran terakhir (tanggal 1 bulan itu) dan tanggal pembayarannya.
            'last_contribution_period' => $this->last_contribution_period?->toDateString(),
            'last_contribution_at' => $this->last_contribution_at?->toDateString(),
            'retirement_date' => $this->retirement_date?->toDateString(),
            'jp_months' => $this->jp_months,
            'jkp_started_at' => $this->jkp_started_at?->toDateString(),
            'jkp_months' => $this->jkp_months,
            'programs' => $this->programs,
        ];
    }
}
