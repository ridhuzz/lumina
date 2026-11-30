<?php

namespace App\Models;

use App\Support\CurrentApp;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Modul halaman depan aplikasi (sebelum login): baris akses cepat di atas
 * tombol Login dan kartu "Layanan Lain" di bawahnya. Modul nonaktif tidak
 * tampil di aplikasi.
 */
#[Fillable(['app', 'section', 'code', 'name', 'name_en', 'icon', 'icon_path', 'sort_order', 'is_active'])]
class FrontModule extends Model
{
    use Concerns\BelongsToApp;

    public const DISK = Module::DISK;

    public const DIRECTORY = 'front-modules';

    /** Bagian halaman depan (kunci => keterangan untuk admin). */
    public const SECTIONS = [
        'quick' => 'Akses cepat (di atas tombol Login)',
        'service' => 'Layanan Lain',
    ];

    /** Ikon bawaan yang dikenal aplikasi (kunci => keterangan untuk admin). */
    public const ICONS = [
        'emoney' => 'e-Money (kartu)',
        'nfc' => 'NFC Pay (gelombang)',
        'scan_qris' => 'Scan QRIS (pindai)',
        'qris_transfer' => 'QRIS Transfer (kode QR)',
        'home_loan' => 'KPR (rumah)',
        'insurance' => 'Asuransi (perisai)',
        'life' => 'Life (hati)',
        'digital' => 'Digital (ponsel)',
        'savings' => 'Investasi (celengan)',
        'transfer' => 'Transfer (pesawat kertas)',
        'payment' => 'Bayar (struk)',
        'products' => 'Produk Bank (gedung bank)',
        'more' => 'Lainnya (kotak-kotak)',
    ];

    /** Ikon bawaan untuk aplikasi yang sedang dikelola. */
    public static function icons(): array
    {
        return CurrentApp::is('jamo') ? Module::JAMO_ICONS : self::ICONS;
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Buang file ikon lama saat diganti/dihapus, atau saat modul dihapus.
        static::updated(function (FrontModule $m): void {
            $old = $m->getOriginal('icon_path');
            if ($m->wasChanged('icon_path') && $old) {
                Storage::disk(self::DISK)->delete($old);
            }
        });
        static::deleted(function (FrontModule $m): void {
            if ($m->icon_path) {
                Storage::disk(self::DISK)->delete($m->icon_path);
            }
        });
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderBy('id');
    }

    /** Path ikon unggahan relatif terhadap base URL API; null = ikon bawaan. */
    public function iconUrlPath(): ?string
    {
        return $this->icon_path
            ? "front-modules/{$this->id}/icon?v=".$this->updated_at?->timestamp
            : null;
    }

    /** Bentuk untuk aplikasi (GET /api/front-menu). */
    public function toMenuItem(): array
    {
        return [
            'id' => $this->code,
            'label' => app()->getLocale() === 'en' && filled($this->name_en) ? $this->name_en : $this->name,
            'icon' => $this->icon,
            'icon_url' => $this->iconUrlPath(),
        ];
    }
}
