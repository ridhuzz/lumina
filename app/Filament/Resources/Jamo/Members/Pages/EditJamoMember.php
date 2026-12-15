<?php

namespace App\Filament\Resources\Jamo\Members\Pages;

use App\Filament\Resources\Jamo\Members\JamoMemberResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditJamoMember extends EditRecord
{
    protected static string $resource = JamoMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
