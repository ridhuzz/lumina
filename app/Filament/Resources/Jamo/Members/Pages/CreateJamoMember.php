<?php

namespace App\Filament\Resources\Jamo\Members\Pages;

use App\Filament\Resources\Jamo\Members\JamoMemberResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateJamoMember extends CreateRecord
{
    protected static string $resource = JamoMemberResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(fn () => JamoMemberResource::createMember($data));
    }

    /** Langsung ke detail peserta untuk mengisi kepesertaannya. */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
