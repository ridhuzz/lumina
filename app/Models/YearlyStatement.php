<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Laporan tahunan (RSJHT) satu kepesertaan untuk satu tahun, berupa PDF yang
 * diunggah admin (aplikasi JAMO). File disimpan di disk privat; hanya bisa
 * dibuka lewat API (pemilik) atau panel admin.
 */
#[Fillable(['membership_id', 'year', 'file_path', 'original_name', 'size'])]
class YearlyStatement extends Model
{
    public const DISK = 'local';

    public const DIRECTORY = 'yearly-statements';

    /** Batas ukuran PDF, dalam KB. */
    public const MAX_KB = 10240;

    /** Tahun paling lama yang bisa dipilih. */
    public const FIRST_YEAR = 2000;

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Ukuran file dihitung otomatis setiap file berganti.
        static::saving(function (YearlyStatement $s): void {
            if ($s->isDirty('file_path') && Storage::disk(self::DISK)->exists($s->file_path)) {
                $s->size = Storage::disk(self::DISK)->size($s->file_path);
            }
        });

        // File lama dibuang saat diganti atau saat laporan dihapus.
        static::updated(function (YearlyStatement $s): void {
            $old = $s->getOriginal('file_path');
            if ($s->wasChanged('file_path') && $old) {
                Storage::disk(self::DISK)->delete($old);
            }
        });

        static::deleted(fn (YearlyStatement $s) => Storage::disk(self::DISK)->delete($s->file_path));
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    /** Nama file saat diunduh, mis. "RSJHT-24077891166-2025.pdf". */
    public function downloadName(): string
    {
        return sprintf('RSJHT-%s-%04d.pdf', $this->membership->number, $this->year);
    }
}
