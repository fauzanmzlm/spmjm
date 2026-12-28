<?php

namespace App\Filament\Resources\Wards\Schemas;

use App\Support\Labels;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class WardForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('facility_id')->label(Labels::titleCase('Fasiliti'))->relationship('facility', 'name', fn (Builder $query): Builder => $query->kkm())->required(),
            TextInput::make('code')->label(Labels::titleCase('Kod'))->required(),
            TextInput::make('name')->label(Labels::titleCase('Nama'))->required(),
            Toggle::make('is_active')->label(Labels::titleCase('Aktif'))->default(true),
        ]);
    }
}
