<?php

namespace App\Filament\Resources\DocumentChecklists\Pages;

use App\Filament\Resources\DocumentChecklists\DocumentChecklistResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDocumentChecklists extends ListRecords
{
    protected static string $resource = DocumentChecklistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
