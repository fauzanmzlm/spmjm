<?php

namespace App\Filament\Resources\IptTypes\Pages;

use App\Filament\Resources\IptTypes\IptTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListIptTypes extends ListRecords
{
    protected static string $resource = IptTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
