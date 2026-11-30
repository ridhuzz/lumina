<?php

namespace App\Filament\Resources\Jamo;

use App\Filament\Resources\Modules\ModuleResource;
use UnitEnum;

/** Modul Menu JAMO untuk aplikasi JAMO (menu "JAMO Apps"); isinya terpisah dari Lumina. */
class JamoModuleResource extends ModuleResource
{
    protected static string|UnitEnum|null $navigationGroup = 'JAMO Apps';

    protected static ?string $navigationLabel = 'Modul Menu JAMO';

    protected static ?string $slug = 'jamo/modul-menu';

    protected static ?int $navigationSort = 2;

    public static function getPages(): array
    {
        return [
            'index' => ManageJamoModules::route('/'),
        ];
    }
}
