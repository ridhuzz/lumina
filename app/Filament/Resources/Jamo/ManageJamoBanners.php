<?php

namespace App\Filament\Resources\Jamo;

use App\Filament\Resources\Banners\Pages\ManageBanners;

class ManageJamoBanners extends ManageBanners
{
    protected static string $resource = JamoBannerResource::class;

    protected static string $mobileApp = 'jamo';
}
