<?php

namespace App\Filament\Resources\LicenseTypes;

use App\Filament\Resources\LicenseTypes\Pages\CreateLicenseType;
use App\Filament\Resources\LicenseTypes\Pages\EditLicenseType;
use App\Filament\Resources\LicenseTypes\Pages\ListLicenseTypes;
use App\Filament\Resources\LicenseTypes\Schemas\LicenseTypeForm;
use App\Filament\Resources\LicenseTypes\Tables\LicenseTypesTable;
use App\Models\LicenseType;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class LicenseTypeResource extends Resource
{
    protected static ?string $model = LicenseType::class;

    protected static ?string $navigationLabel = 'Jenis Lesen';

    protected static ?string $modelLabel = 'Jenis Lesen';

    protected static ?string $pluralModelLabel = 'Jenis Lesen';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return LicenseTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LicenseTypesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLicenseTypes::route('/'),
            'create' => CreateLicenseType::route('/create'),
            'edit' => EditLicenseType::route('/{record}/edit'),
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
