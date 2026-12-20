<?php

namespace App\Filament\Resources\Specializations\Schemas;

use App\Support\Labels;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SpecializationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(Labels::titleCase('Kod'))->required(),
            TextInput::make('name')->label(Labels::titleCase('Nama'))->required(),
            Toggle::make('is_active')->label(Labels::titleCase('Aktif'))->default(true),
        ]);
    }
}
