<?php

namespace App\Filament\Pages;

use UnitEnum;

/** Identitas aplikasi JAMO: nama, nama lembaga, dan logo (menu "JAMO Apps"). */
class JamoBrandSettings extends BrandSettings
{
    protected static string $mobileApp = 'jamo';

    protected static string|UnitEnum|null $navigationGroup = 'JAMO Apps';

    protected static ?string $navigationLabel = 'Identitas JAMO';

    protected static ?string $title = 'Identitas Aplikasi JAMO';

    protected static ?string $slug = 'jamo/identitas';

    protected static ?int $navigationSort = 1;
}
