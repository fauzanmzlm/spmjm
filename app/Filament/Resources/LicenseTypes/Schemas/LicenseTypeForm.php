<?php

namespace App\Filament\Resources\LicenseTypes\Schemas;

use App\Support\Labels;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LicenseTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(Labels::titleCase('Kod'))->required(),
            TextInput::make('name')->label(Labels::titleCase('Nama'))->required(),
            Toggle::make('requires_tpc')->label(Labels::titleCase('Jenis TPC')),
            Toggle::make('is_active')->label(Labels::titleCase('Aktif'))->default(true),
        ]);
    }
}
