<?php

namespace App\Filament\Resources\ApcTypes\Pages;

use App\Filament\Resources\ApcTypes\ApcTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditApcType extends EditRecord
{
    protected static string $resource = ApcTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
