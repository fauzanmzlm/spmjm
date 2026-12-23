<?php

namespace App\Filament\Resources\StudyModes;

use App\Filament\Resources\StudyModes\Pages\CreateStudyMode;
use App\Filament\Resources\StudyModes\Pages\EditStudyMode;
use App\Filament\Resources\StudyModes\Pages\ListStudyModes;
use App\Filament\Resources\StudyModes\Schemas\StudyModeForm;
use App\Filament\Resources\StudyModes\Tables\StudyModesTable;
use App\Models\StudyMode;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class StudyModeResource extends Resource
{
    protected static ?string $model = StudyMode::class;

    protected static ?string $navigationLabel = 'Mode Pengajian';

    protected static ?string $modelLabel = 'Mode Pengajian';

    protected static ?string $pluralModelLabel = 'Mode Pengajian';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 25;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return StudyModeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StudyModesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudyModes::route('/'),
            'create' => CreateStudyMode::route('/create'),
            'edit' => EditStudyMode::route('/{record}/edit'),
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
