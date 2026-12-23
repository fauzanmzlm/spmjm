<?php

namespace App\Filament\Resources\StudyModes\Pages;

use App\Filament\Resources\StudyModes\StudyModeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStudyModes extends ListRecords
{
    protected static string $resource = StudyModeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
