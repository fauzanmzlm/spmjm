<?php

namespace App\Filament\Resources\ServiceSchemes\Pages;

use App\Filament\Resources\ServiceSchemes\ServiceSchemeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditServiceScheme extends EditRecord
{
    protected static string $resource = ServiceSchemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
