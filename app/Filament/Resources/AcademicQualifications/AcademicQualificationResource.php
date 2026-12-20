<?php

namespace App\Filament\Resources\AcademicQualifications;

use App\Filament\Resources\AcademicQualifications\Pages\CreateAcademicQualification;
use App\Filament\Resources\AcademicQualifications\Pages\EditAcademicQualification;
use App\Filament\Resources\AcademicQualifications\Pages\ListAcademicQualifications;
use App\Filament\Resources\AcademicQualifications\Schemas\AcademicQualificationForm;
use App\Filament\Resources\AcademicQualifications\Tables\AcademicQualificationsTable;
use App\Models\AcademicQualification;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AcademicQualificationResource extends Resource
{
    protected static ?string $model = AcademicQualification::class;

    protected static ?string $navigationLabel = 'Kelayakan Akademik';

    protected static ?string $modelLabel = 'Kelayakan Akademik';

    protected static ?string $pluralModelLabel = 'Kelayakan Akademik';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 15;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return AcademicQualificationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AcademicQualificationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAcademicQualifications::route('/'),
            'create' => CreateAcademicQualification::route('/create'),
            'edit' => EditAcademicQualification::route('/{record}/edit'),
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
