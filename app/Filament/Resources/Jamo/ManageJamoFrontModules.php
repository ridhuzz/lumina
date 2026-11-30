<?php

namespace App\Filament\Resources\Jamo;

use App\Filament\Resources\FrontModules\Pages\ManageFrontModules;

class ManageJamoFrontModules extends ManageFrontModules
{
    protected static string $resource = JamoFrontModuleResource::class;

    protected static string $mobileApp = 'jamo';
}
