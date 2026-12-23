<?php

namespace App\Filament\Resources\IptTypes;

use App\Filament\Resources\IptTypes\Pages\CreateIptType;
use App\Filament\Resources\IptTypes\Pages\EditIptType;
use App\Filament\Resources\IptTypes\Pages\ListIptTypes;
use App\Filament\Resources\IptTypes\Schemas\IptTypeForm;
use App\Filament\Resources\IptTypes\Tables\IptTypesTable;
use App\Models\IptType;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class IptTypeResource extends Resource
{
    protected static ?string $model = IptType::class;

    protected static ?string $navigationLabel = 'Jenis IPT';

    protected static ?string $modelLabel = 'Jenis IPT';

    protected static ?string $pluralModelLabel = 'Jenis IPT';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 24;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return IptTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IptTypesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIptTypes::route('/'),
            'create' => CreateIptType::route('/create'),
            'edit' => EditIptType::route('/{record}/edit'),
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
