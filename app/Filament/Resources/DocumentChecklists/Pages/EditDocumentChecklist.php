<?php

namespace App\Filament\Resources\DocumentChecklists\Pages;

use App\Filament\Resources\DocumentChecklists\DocumentChecklistResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDocumentChecklist extends EditRecord
{
    protected static string $resource = DocumentChecklistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
