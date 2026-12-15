<?php

namespace App\Filament\Resources\Jamo\Members\Pages;

use App\Filament\Resources\Jamo\Members\JamoMemberResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListJamoMembers extends ListRecords
{
    protected static string $resource = JamoMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah peserta'),
        ];
    }
}
