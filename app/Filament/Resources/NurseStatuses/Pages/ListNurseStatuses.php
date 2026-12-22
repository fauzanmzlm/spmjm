<?php

namespace App\Filament\Resources\NurseStatuses\Pages;

use App\Filament\Resources\NurseStatuses\NurseStatusResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNurseStatuses extends ListRecords
{
    protected static string $resource = NurseStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
