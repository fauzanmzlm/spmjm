<?php

namespace App\Filament\Resources\Nurses;

use App\Filament\Resources\Nurses\Pages\CreateNurse;
use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Filament\Resources\Nurses\Pages\ListNurses;
use App\Filament\Resources\Nurses\Pages\ViewNurse;
use App\Filament\Resources\Nurses\RelationManagers\CpdRecordsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\CredentialsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\PlacementsRelationManager;
use App\Filament\Resources\Nurses\Schemas\NurseForm;
use App\Filament\Resources\Nurses\Tables\NursesTable;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\NavigationBadges;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NurseResource extends Resource
{
    protected static ?string $model = Nurse::class;

    protected static ?string $slug = 'jururawat';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Jururawat';

    protected static ?string $pluralModelLabel = 'Jururawat';

    protected static ?string $navigationLabel = 'Jururawat';

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return NurseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NursesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            CredentialsRelationManager::class,
            CpdRecordsRelationManager::class,
            PlacementsRelationManager::class,
            DocumentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNurses::route('/'),
            'create' => CreateNurse::route('/create'),
            'view' => ViewNurse::route('/{record}'),
            'edit' => EditNurse::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return AccessScope::nurses(parent::getEloquentQuery()->with(['grade', 'ward', 'facility', 'licenses.licenseType', 'placements.ward', 'placements.facility']), auth()->user());
    }

    public static function shouldRegisterNavigation(): bool
    {
        return AccessScope::canSearchDirectory(auth()->user());
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return AccessScope::canSearchDirectory($user) || ($user?->isRole('nurse') ?? false);
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof Nurse && AccessScope::canViewNurse(auth()->user(), $record);
    }

    public static function canCreate(): bool
    {
        return AccessScope::canManageRecords(auth()->user());
    }

    public static function canEdit(Model $record): bool
    {
        return AccessScope::canManageRecords(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->isRole('admin') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        return NavigationBadges::incompleteNurses();
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Profil belum lengkap';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
