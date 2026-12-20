<?php

namespace App\Filament\Resources\ApcTypes\Pages;

use App\Filament\Resources\ApcTypes\ApcTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListApcTypes extends ListRecords
{
    protected static string $resource = ApcTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
