<?php

namespace App\Filament\Resources\ApcTypes;

use App\Filament\Resources\ApcTypes\Pages\CreateApcType;
use App\Filament\Resources\ApcTypes\Pages\EditApcType;
use App\Filament\Resources\ApcTypes\Pages\ListApcTypes;
use App\Filament\Resources\ApcTypes\Schemas\ApcTypeForm;
use App\Filament\Resources\ApcTypes\Tables\ApcTypesTable;
use App\Models\ApcType;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ApcTypeResource extends Resource
{
    protected static ?string $model = ApcType::class;

    protected static ?string $navigationLabel = 'Jenis APC';

    protected static ?string $modelLabel = 'Jenis APC';

    protected static ?string $pluralModelLabel = 'Jenis APC';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return ApcTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApcTypesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApcTypes::route('/'),
            'create' => CreateApcType::route('/create'),
            'edit' => EditApcType::route('/{record}/edit'),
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
