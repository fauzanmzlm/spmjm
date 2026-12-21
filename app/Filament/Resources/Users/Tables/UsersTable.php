<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use App\Support\Labels;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['ward', 'state', 'facility']))
            ->columns([
                TextColumn::make('name')->label(Labels::titleCase('Nama'))->searchable(),
                TextColumn::make('email')->label(Labels::titleCase('E-mel'))->searchable(),
                TextColumn::make('role')->label(Labels::titleCase('Peranan'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Labels::role($state)),
                TextColumn::make('ward.name')->label(Labels::titleCase('Wad')),
                TextColumn::make('region')->label(Labels::titleCase('Skop'))
                    ->state(fn (User $record): string => $record->regionLabel()),
            ])
            ->recordActions([EditAction::make()]);
    }
}
