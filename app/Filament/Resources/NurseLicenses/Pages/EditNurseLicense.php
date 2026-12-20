<?php

namespace App\Filament\Resources\NurseLicenses\Pages;

use App\Filament\Resources\NurseLicenses\NurseLicenseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNurseLicense extends EditRecord
{
    protected static string $resource = NurseLicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
