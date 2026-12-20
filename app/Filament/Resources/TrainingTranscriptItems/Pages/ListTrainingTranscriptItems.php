<?php

namespace App\Filament\Resources\TrainingTranscriptItems\Pages;

use App\Filament\Resources\TrainingTranscriptItems\TrainingTranscriptItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTrainingTranscriptItems extends ListRecords
{
    protected static string $resource = TrainingTranscriptItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
