<?php

namespace App\Filament\Resources\Jamo;

use App\Filament\Resources\FrontModules\FrontModuleResource;
use UnitEnum;

/** Modul Depan JAMO untuk aplikasi JAMO (menu "JAMO Apps"); isinya terpisah dari Lumina. */
class JamoFrontModuleResource extends FrontModuleResource
{
    protected static string|UnitEnum|null $navigationGroup = 'JAMO Apps';

    protected static ?string $navigationLabel = 'Modul Depan JAMO';

    protected static ?string $slug = 'jamo/modul-depan';

    protected static ?int $navigationSort = 3;

    public static function getPages(): array
    {
        return [
            'index' => ManageJamoFrontModules::route('/'),
        ];
    }
}
