<?php

namespace App\Filament\Resources\NurseLicenses\Pages;

use App\Filament\Resources\NurseLicenses\NurseLicenseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNurseLicenses extends ListRecords
{
    protected static string $resource = NurseLicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
