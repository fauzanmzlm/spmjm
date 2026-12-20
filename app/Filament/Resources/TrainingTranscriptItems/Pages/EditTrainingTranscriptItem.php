<?php

namespace App\Filament\Resources\TrainingTranscriptItems\Pages;

use App\Filament\Resources\TrainingTranscriptItems\TrainingTranscriptItemResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTrainingTranscriptItem extends EditRecord
{
    protected static string $resource = TrainingTranscriptItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
