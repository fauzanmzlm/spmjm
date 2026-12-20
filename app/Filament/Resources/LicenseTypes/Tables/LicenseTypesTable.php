<?php

namespace App\Filament\Resources\LicenseTypes\Tables;

use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LicenseTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(Labels::titleCase('Kod')),
                TextColumn::make('name')->label(Labels::titleCase('Nama')),
                IconColumn::make('requires_tpc')->label(Labels::titleCase('TPC'))->boolean(),
                IconColumn::make('is_active')->label(Labels::titleCase('Aktif'))->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
