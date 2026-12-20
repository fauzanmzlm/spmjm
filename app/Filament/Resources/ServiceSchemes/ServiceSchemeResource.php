<?php

namespace App\Filament\Resources\ServiceSchemes;

use App\Filament\Resources\ServiceSchemes\Pages\CreateServiceScheme;
use App\Filament\Resources\ServiceSchemes\Pages\EditServiceScheme;
use App\Filament\Resources\ServiceSchemes\Pages\ListServiceSchemes;
use App\Filament\Resources\ServiceSchemes\Schemas\ServiceSchemeForm;
use App\Filament\Resources\ServiceSchemes\Tables\ServiceSchemesTable;
use App\Models\ServiceScheme;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ServiceSchemeResource extends Resource
{
    protected static ?string $model = ServiceScheme::class;

    protected static ?string $navigationLabel = 'Skim Perkhidmatan';

    protected static ?string $modelLabel = 'Skim Perkhidmatan';

    protected static ?string $pluralModelLabel = 'Skim Perkhidmatan';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ServiceSchemeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServiceSchemesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceSchemes::route('/'),
            'create' => CreateServiceScheme::route('/create'),
            'edit' => EditServiceScheme::route('/{record}/edit'),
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
