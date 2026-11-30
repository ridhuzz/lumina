<?php

namespace App\Filament\Resources\Jamo;

use App\Filament\Resources\Modules\Pages\ManageModules;

class ManageJamoModules extends ManageModules
{
    protected static string $resource = JamoModuleResource::class;

    protected static string $mobileApp = 'jamo';
}
