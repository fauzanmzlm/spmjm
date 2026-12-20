<?php

namespace App\Filament\Resources\ServiceSchemes\Pages;

use App\Filament\Resources\ServiceSchemes\ServiceSchemeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListServiceSchemes extends ListRecords
{
    protected static string $resource = ServiceSchemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
