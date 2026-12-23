<?php

namespace App\Filament\Resources\StudyModes\Pages;

use App\Filament\Resources\StudyModes\StudyModeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStudyMode extends EditRecord
{
    protected static string $resource = StudyModeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
