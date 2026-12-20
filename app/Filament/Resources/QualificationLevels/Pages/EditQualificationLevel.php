<?php

namespace App\Filament\Resources\QualificationLevels\Pages;

use App\Filament\Resources\QualificationLevels\QualificationLevelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditQualificationLevel extends EditRecord
{
    protected static string $resource = QualificationLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
