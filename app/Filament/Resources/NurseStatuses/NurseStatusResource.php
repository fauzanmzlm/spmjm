<?php

namespace App\Filament\Resources\NurseStatuses;

use App\Filament\Resources\NurseStatuses\Pages\CreateNurseStatus;
use App\Filament\Resources\NurseStatuses\Pages\EditNurseStatus;
use App\Filament\Resources\NurseStatuses\Pages\ListNurseStatuses;
use App\Filament\Resources\NurseStatuses\Schemas\NurseStatusForm;
use App\Filament\Resources\NurseStatuses\Tables\NurseStatusesTable;
use App\Models\NurseStatus;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class NurseStatusResource extends Resource
{
    protected static ?string $model = NurseStatus::class;

    protected static ?string $navigationLabel = 'Status Jururawat';

    protected static ?string $modelLabel = 'Status Jururawat';

    protected static ?string $pluralModelLabel = 'Status Jururawat';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static ?int $navigationSort = 19;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return NurseStatusForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NurseStatusesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNurseStatuses::route('/'),
            'create' => CreateNurseStatus::route('/create'),
            'edit' => EditNurseStatus::route('/{record}/edit'),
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
