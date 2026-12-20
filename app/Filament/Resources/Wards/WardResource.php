<?php

namespace App\Filament\Resources\Wards;

use App\Filament\Resources\Wards\Pages\CreateWard;
use App\Filament\Resources\Wards\Pages\EditWard;
use App\Filament\Resources\Wards\Pages\ListWards;
use App\Filament\Resources\Wards\Schemas\WardForm;
use App\Filament\Resources\Wards\Tables\WardsTable;
use App\Models\Ward;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class WardResource extends Resource
{
    protected static ?string $model = Ward::class;

    protected static ?string $navigationLabel = 'Wad / Unit';

    protected static ?string $modelLabel = 'Wad';

    protected static ?string $pluralModelLabel = 'Wad / Unit';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return WardForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WardsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWards::route('/'),
            'create' => CreateWard::route('/create'),
            'edit' => EditWard::route('/{record}/edit'),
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
