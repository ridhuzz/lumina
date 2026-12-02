<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Kartu milik nasabah (debit/kredit), dikelola admin di tab "Kartu" pada
 * detail nasabah dan tampil di aplikasi (Informasi Rekening → Kartu).
 */
#[Fillable(['user_id', 'type', 'number', 'exp_month', 'exp_year', 'holder_name', 'image_path'])]
class Card extends Model
{
    public const DISK = 'local';

    public const DIRECTORY = 'cards';

    /** Batas ukuran gambar kartu, dalam KB. */
    public const MAX_KB = 1024;

    /** Contoh jenis kartu (saran isian; admin bebas mengetik jenis lain). */
    public const TYPES = [
        'Debit GPN',
        'Debit Platinum',
        'Debit Gold',
        'Kredit Platinum',
        'Kredit Gold',
    ];

    protected function casts(): array
    {
        return [
            'exp_month' => 'integer',
            'exp_year' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Buang file gambar lama saat diganti/dihapus, atau saat kartu dihapus.
        static::updated(function (Card $c): void {
            $old = $c->getOriginal('image_path');
            if ($c->wasChanged('image_path') && $old) {
                Storage::disk(self::DISK)->delete($old);
            }
        });
        static::deleted(function (Card $c): void {
            if ($c->image_path) {
                Storage::disk(self::DISK)->delete($c->image_path);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Masa berlaku seperti tercetak di kartu, mis. "08/29". */
    public function expiryLabel(): string
    {
        return sprintf('%02d/%02d', $this->exp_month, $this->exp_year % 100);
    }

    /** Nomor untuk tabel admin: hanya 4 digit awal dan akhir yang tampak. */
    public function maskedNumber(): string
    {
        $n = $this->number;

        return substr($n, 0, 4).' '.str_repeat('*', max(0, strlen($n) - 8)).' '.substr($n, -4);
    }

    /** Path gambar relatif terhadap base URL API; null = belum ada gambar. */
    public function imageUrlPath(): ?string
    {
        return $this->image_path
            ? "cards/{$this->id}/image?v=".$this->updated_at?->timestamp
            : null;
    }
}
