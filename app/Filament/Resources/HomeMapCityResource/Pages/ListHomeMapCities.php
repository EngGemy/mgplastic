<?php

namespace App\Filament\Resources\HomeMapCityResource\Pages;

use App\Filament\Resources\HomeMapCityResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListHomeMapCities extends ListRecords
{
    protected static string $resource = HomeMapCityResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
