<?php

namespace App\Filament\Resources\Users\Tables;

use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(Labels::titleCase('Nama'))->searchable(),
                TextColumn::make('email')->label(Labels::titleCase('E-mel'))->searchable(),
                TextColumn::make('role')->label(Labels::titleCase('Peranan'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Labels::role($state)),
                TextColumn::make('ward.name')->label(Labels::titleCase('Wad')),
            ])
            ->recordActions([EditAction::make()]);
    }
}
