<?php

namespace App\Filament\Resources\Races;

use App\Filament\Resources\Races\Pages\CreateRace;
use App\Filament\Resources\Races\Pages\EditRace;
use App\Filament\Resources\Races\Pages\ListRaces;
use App\Filament\Resources\Races\Schemas\RaceForm;
use App\Filament\Resources\Races\Tables\RacesTable;
use App\Models\Race;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RaceResource extends Resource
{
    protected static ?string $model = Race::class;

    protected static ?string $navigationLabel = 'Bangsa';

    protected static ?string $modelLabel = 'Bangsa';

    protected static ?string $pluralModelLabel = 'Bangsa';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 21;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return RaceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RacesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRaces::route('/'),
            'create' => CreateRace::route('/create'),
            'edit' => EditRace::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return AccessScope::canManageSettings(auth()->user());
    }

    public static function canViewAny(): bool
    {
        return AccessScope::canManageSettings(auth()->user());
    }
}
