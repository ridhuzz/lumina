<?php

namespace App\Models;

use App\Support\CurrentApp;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Pengaturan aplikasi (key-value), dibaca lewat cache.
 *
 * Identitas merek (nama aplikasi, nama perusahaan, logo) disimpan di sini supaya
 * satu kode bisa dipakai banyak perusahaan: tiap server punya identitasnya sendiri,
 * dan aplikasi mobile mengambilnya dari server yang dituju.
 *
 * Tiap aplikasi mobile (lihat CurrentApp) punya identitasnya sendiri. Kunci
 * Lumina disimpan polos ("app_name"), aplikasi lain berawalan kuncinya
 * ("jamo.app_name"). Tanpa argumen $app, yang dipakai aplikasi yang sedang
 * dilayani.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    public const CACHE_KEY = 'app_settings';

    public const DISK = 'local';

    public const LOGO_DIRECTORY = 'branding';

    public const LOGO_MAX_KB = 1024;

    /** Nilai bawaan bila belum diatur admin. */
    public const DEFAULTS = [
        'app_name' => 'Lumina',
        'company_name' => 'Lumina Digital',
        'logo_path' => null,
        'logo_white_path' => null,
    ];

    /** Nilai bawaan aplikasi selain Lumina (menimpa DEFAULTS). */
    public const APP_DEFAULTS = [
        'jamo' => [
            'app_name' => 'JAMO',
            'company_name' => 'JAMO Jaminan Pekerja',
        ],
    ];

    /** @return array<string, ?string> */
    public static function defaults(?string $app = null): array
    {
        return array_merge(self::DEFAULTS, self::APP_DEFAULTS[$app ?? CurrentApp::get()] ?? []);
    }

    /** Awalan kunci di tabel untuk sebuah aplikasi. */
    private static function prefix(?string $app): string
    {
        $app ??= CurrentApp::get();

        return $app === CurrentApp::DEFAULT ? '' : $app.'.';
    }

    /** @return array<string, ?string> */
    public static function values(?string $app = null): array
    {
        try {
            $stored = Cache::rememberForever(self::CACHE_KEY,
                fn () => static::query()->pluck('value', 'key')->all());
        } catch (Throwable) {
            $stored = []; // tabel belum dimigrasi
        }

        $prefix = self::prefix($app);
        $values = self::defaults($app);
        foreach (array_keys(self::DEFAULTS) as $key) {
            if (array_key_exists($prefix.$key, $stored)) {
                $values[$key] = $stored[$prefix.$key];
            }
        }

        return $values;
    }

    public static function get(string $key, ?string $app = null): ?string
    {
        return static::values($app)[$key] ?? null;
    }

    /** @param array<string, ?string> $values */
    public static function put(array $values, ?string $app = null): void
    {
        $prefix = self::prefix($app);
        foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
            static::query()->updateOrCreate(['key' => $prefix.$key], ['value' => $value]);
        }
        Cache::forget(self::CACHE_KEY);
    }

    public static function appName(?string $app = null): string
    {
        return trim((string) static::get('app_name', $app)) ?: self::defaults($app)['app_name'];
    }

    public static function companyName(?string $app = null): string
    {
        return trim((string) static::get('company_name', $app)) ?: static::appName($app);
    }

    /**
     * Path logo di disk; null bila belum diunggah atau filenya hilang.
     * $key: 'logo_path' (berwarna, untuk latar terang) atau 'logo_white_path'
     * (putih, untuk latar berwarna).
     */
    public static function logoPath(string $key = 'logo_path', ?string $app = null): ?string
    {
        $path = static::get($key, $app);

        return $path && Storage::disk(self::DISK)->exists($path) ? $path : null;
    }

    /** Versi untuk cache-busting URL logo (berubah tiap logo diganti). */
    public static function logoVersion(string $key = 'logo_path', ?string $app = null): ?string
    {
        $path = static::logoPath($key, $app);

        return $path ? substr(md5($path), 0, 8) : null;
    }
}
