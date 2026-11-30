<?php

namespace App\Models\Concerns;

use App\Support\CurrentApp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Baris milik satu aplikasi (kolom `app`). Query biasa hanya melihat baris
 * aplikasi yang sedang dilayani; baris baru otomatis milik aplikasi itu.
 */
trait BelongsToApp
{
    public static function bootBelongsToApp(): void
    {
        static::addGlobalScope('app', function (Builder $q): void {
            $q->where($q->getModel()->getTable().'.app', CurrentApp::get());
        });

        static::creating(function (Model $m): void {
            if (! $m->getAttribute('app')) {
                $m->setAttribute('app', CurrentApp::get());
            }
        });
    }

    /** Query lintas aplikasi, mis. menyajikan gambar berdasarkan ID. */
    public static function anyApp(): Builder
    {
        return static::query()->withoutGlobalScope('app');
    }
}
