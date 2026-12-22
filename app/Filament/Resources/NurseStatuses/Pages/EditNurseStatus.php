<?php

namespace App\Filament\Resources\NurseStatuses\Pages;

use App\Filament\Resources\NurseStatuses\NurseStatusResource;
use App\Models\NurseStatus;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNurseStatus extends EditRecord
{
    protected static string $resource = NurseStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => $this->getRecord() instanceof NurseStatus && auth()->user()?->can('delete', $this->getRecord())),
        ];
    }
}
