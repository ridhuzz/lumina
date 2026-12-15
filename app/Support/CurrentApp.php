<?php

namespace App\Support;

/**
 * Aplikasi mobile yang sedang dilayani. Satu backend dipakai beberapa
 * aplikasi (Lumina, JAMO): identitas, modul menu, modul depan, banner, dan
 * penggunanya (nasabah bank vs peserta JAMO, kolom users.app) dipisah per
 * aplikasi.
 *
 * API: dari header X-App (lihat SetAppFromHeader). Panel admin: halaman
 * menu "JAMO Apps" memilih 'jamo', halaman lain 'lumina'.
 */
final class CurrentApp
{
    public const DEFAULT = 'lumina';

    /** Kunci => nama untuk admin. */
    public const APPS = [
        'lumina' => 'Lumina',
        'jamo' => 'JAMO',
    ];

    private const BINDING = 'current_app';

    public static function get(): string
    {
        return app()->bound(self::BINDING) ? app(self::BINDING) : self::DEFAULT;
    }

    public static function set(?string $app): void
    {
        app()->instance(self::BINDING, self::normalize($app));
    }

    public static function is(string $app): bool
    {
        return self::get() === $app;
    }

    /** Kunci yang tidak dikenal dianggap aplikasi bawaan. */
    public static function normalize(?string $app): string
    {
        $app = strtolower(trim((string) $app));

        return array_key_exists($app, self::APPS) ? $app : self::DEFAULT;
    }
}
