<?php

namespace App\Filament\Resources\Jamo\Members\Pages;

use App\Filament\Resources\Jamo\Members\JamoMemberResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/** Detail peserta JAMO: data peserta, lalu tab Kepesertaan · Laporan Tahunan. */
class ViewJamoMember extends ViewRecord
{
    protected static string $resource = JamoMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Ubah data peserta'),
        ];
    }
}
