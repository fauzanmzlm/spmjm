<?php

namespace App\Filament\Resources\NurseCredentials\Pages;

use App\Filament\Resources\NurseCredentials\NurseCredentialResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNurseCredential extends EditRecord
{
    protected static string $resource = NurseCredentialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
