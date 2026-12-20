<?php

namespace App\Filament\Resources\WorkFields;

use App\Filament\Resources\WorkFields\Pages\CreateWorkField;
use App\Filament\Resources\WorkFields\Pages\EditWorkField;
use App\Filament\Resources\WorkFields\Pages\ListWorkFields;
use App\Filament\Resources\WorkFields\Schemas\WorkFieldForm;
use App\Filament\Resources\WorkFields\Tables\WorkFieldsTable;
use App\Models\WorkField;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class WorkFieldResource extends Resource
{
    protected static ?string $model = WorkField::class;

    protected static ?string $navigationLabel = 'Bidang Kerja';

    protected static ?string $modelLabel = 'Bidang Kerja';

    protected static ?string $pluralModelLabel = 'Bidang Kerja';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 16;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return WorkFieldForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WorkFieldsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkFields::route('/'),
            'create' => CreateWorkField::route('/create'),
            'edit' => EditWorkField::route('/{record}/edit'),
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
