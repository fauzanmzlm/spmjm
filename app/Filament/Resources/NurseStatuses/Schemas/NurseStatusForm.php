<?php

namespace App\Filament\Resources\NurseStatuses\Schemas;

use App\Models\NurseStatus;
use App\Support\Labels;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class NurseStatusForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(Labels::titleCase('Kod'))
                ->required()
                ->disabled(fn (?NurseStatus $record): bool => $record?->isSystem() ?? false)
                ->dehydrated(fn (?NurseStatus $record): bool => ! ($record?->isSystem() ?? false)),
            TextInput::make('name')->label(Labels::titleCase('Nama'))->required(),
            TextInput::make('sort_order')->label(Labels::titleCase('Susunan'))->integer()->required()->default(0),
            Toggle::make('is_active')->label(Labels::titleCase('Aktif'))->default(true),
        ]);
    }
}
