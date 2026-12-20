<?php

namespace App\Filament\Resources\NurseCredentials\Tables;

use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NurseCredentialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nurse.name')->label(Labels::titleCase('Jururawat'))->searchable(),
                TextColumn::make('procedure_name')->label(Labels::titleCase('Prosedur')),
                TextColumn::make('privilege_level')->label(Labels::titleCase('Tahap'))
                    ->formatStateUsing(fn (?string $state): string => Labels::privilege($state)),
                TextColumn::make('reassessment_date')->label(Labels::titleCase('Penilaian semula'))->date(),
                TextColumn::make('status')->label(Labels::titleCase('Status'))->badge(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
