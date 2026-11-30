<?php

namespace App\Filament\Resources\FrontModules\Pages;

use App\Filament\Resources\FrontModules\FrontModuleResource;
use App\Models\FrontModule;
use App\Support\CurrentApp;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFrontModules extends ManageRecords
{
    protected static string $resource = FrontModuleResource::class;

    /** Aplikasi yang dikelola halaman ini; menu "JAMO Apps" menggantinya. */
    protected static string $mobileApp = 'lumina';

    public function boot(): void
    {
        CurrentApp::set(static::$mobileApp);
    }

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
