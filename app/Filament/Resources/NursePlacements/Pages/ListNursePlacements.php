<?php

namespace App\Filament\Resources\NursePlacements\Pages;

use App\Filament\Resources\NursePlacements\NursePlacementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNursePlacements extends ListRecords
{
    protected static string $resource = NursePlacementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
