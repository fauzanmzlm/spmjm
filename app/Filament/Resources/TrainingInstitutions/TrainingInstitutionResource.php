<?php

namespace App\Filament\Resources\TrainingInstitutions;

use App\Filament\Resources\TrainingInstitutions\Pages\CreateTrainingInstitution;
use App\Filament\Resources\TrainingInstitutions\Pages\EditTrainingInstitution;
use App\Filament\Resources\TrainingInstitutions\Pages\ListTrainingInstitutions;
use App\Filament\Resources\TrainingInstitutions\Schemas\TrainingInstitutionForm;
use App\Filament\Resources\TrainingInstitutions\Tables\TrainingInstitutionsTable;
use App\Models\TrainingInstitution;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TrainingInstitutionResource extends Resource
{
    protected static ?string $model = TrainingInstitution::class;

    protected static ?string $navigationLabel = 'Kolej/Institusi';

    protected static ?string $modelLabel = 'Kolej/Institusi';

    protected static ?string $pluralModelLabel = 'Kolej/Institusi';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 23;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return TrainingInstitutionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TrainingInstitutionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTrainingInstitutions::route('/'),
            'create' => CreateTrainingInstitution::route('/create'),
            'edit' => EditTrainingInstitution::route('/{record}/edit'),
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
