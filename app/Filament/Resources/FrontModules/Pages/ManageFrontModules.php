<?php

namespace App\Filament\Resources\FrontModules\Pages;

use App\Filament\Resources\FrontModules\FrontModuleResource;
use App\Models\FrontModule;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFrontModules extends ManageRecords
{
    protected static string $resource = FrontModuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah modul depan')
                // Urutan kosong = ditaruh paling akhir.
                ->mutateDataUsing(function (array $data): array {
                    if (($data['sort_order'] ?? null) === null || $data['sort_order'] === '') {
                        $data['sort_order'] = (int) FrontModule::max('sort_order') + 1;
                    }

                    return $data;
                }),
        ];
    }
}
