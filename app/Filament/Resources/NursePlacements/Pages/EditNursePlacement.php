<?php

namespace App\Filament\Resources\NursePlacements\Pages;

use App\Filament\Resources\NursePlacements\NursePlacementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNursePlacement extends EditRecord
{
    protected static string $resource = NursePlacementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
