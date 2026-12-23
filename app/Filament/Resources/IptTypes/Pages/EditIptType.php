<?php

namespace App\Filament\Resources\IptTypes\Pages;

use App\Filament\Resources\IptTypes\IptTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditIptType extends EditRecord
{
    protected static string $resource = IptTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
