<?php

namespace App\Filament\Resources\QualificationLevels;

use App\Filament\Resources\QualificationLevels\Pages\CreateQualificationLevel;
use App\Filament\Resources\QualificationLevels\Pages\EditQualificationLevel;
use App\Filament\Resources\QualificationLevels\Pages\ListQualificationLevels;
use App\Filament\Resources\QualificationLevels\Schemas\QualificationLevelForm;
use App\Filament\Resources\QualificationLevels\Tables\QualificationLevelsTable;
use App\Models\QualificationLevel;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class QualificationLevelResource extends Resource
{
    protected static ?string $model = QualificationLevel::class;

    protected static ?string $navigationLabel = 'Tahap Kelayakan';

    protected static ?string $modelLabel = 'Tahap Kelayakan';

    protected static ?string $pluralModelLabel = 'Tahap Kelayakan';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 14;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return QualificationLevelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QualificationLevelsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQualificationLevels::route('/'),
            'create' => CreateQualificationLevel::route('/create'),
            'edit' => EditQualificationLevel::route('/{record}/edit'),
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
