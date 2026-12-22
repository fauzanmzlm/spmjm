<?php

namespace App\Filament\Resources\TrainingInstitutions\Tables;

use App\Support\Labels;
use App\Support\NurseProfileLookupCatalog;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrainingInstitutionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(Labels::titleCase('Kod'))->searchable(),
                TextColumn::make('name')->label(Labels::titleCase('Nama'))->searchable(),
                TextColumn::make('type')
                    ->label(Labels::titleCase('Jenis'))
                    ->formatStateUsing(fn (int|string $state): string => Labels::titleCase(
                        NurseProfileLookupCatalog::institutionTypes()[(int) $state] ?? (string) $state
                    )),
                IconColumn::make('is_active')->label(Labels::titleCase('Aktif'))->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
