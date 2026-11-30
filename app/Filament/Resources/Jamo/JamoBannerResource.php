<?php

namespace App\Filament\Resources\Jamo;

use App\Filament\Resources\Banners\BannerResource;
use UnitEnum;

/** Banner JAMO untuk aplikasi JAMO (menu "JAMO Apps"); isinya terpisah dari Lumina. */
class JamoBannerResource extends BannerResource
{
    protected static string|UnitEnum|null $navigationGroup = 'JAMO Apps';

    protected static ?string $navigationLabel = 'Banner JAMO';

    protected static ?string $slug = 'jamo/banner';

    protected static ?int $navigationSort = 4;

    public static function getPages(): array
    {
        return [
            'index' => ManageJamoBanners::route('/'),
        ];
    }
}
