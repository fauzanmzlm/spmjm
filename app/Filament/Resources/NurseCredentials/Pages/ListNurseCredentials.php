<?php

namespace App\Filament\Resources\NurseCredentials\Pages;

use App\Filament\Resources\NurseCredentials\NurseCredentialResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNurseCredentials extends ListRecords
{
    protected static string $resource = NurseCredentialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
