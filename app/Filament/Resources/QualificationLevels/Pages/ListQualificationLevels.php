<?php

namespace App\Filament\Resources\QualificationLevels\Pages;

use App\Filament\Resources\QualificationLevels\QualificationLevelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQualificationLevels extends ListRecords
{
    protected static string $resource = QualificationLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
