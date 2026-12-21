<?php

namespace App\Filament\Resources\NursePlacements;

use App\Filament\Resources\NursePlacements\Pages\CreateNursePlacement;
use App\Filament\Resources\NursePlacements\Pages\EditNursePlacement;
use App\Filament\Resources\NursePlacements\Pages\ListNursePlacements;
use App\Filament\Resources\NursePlacements\Schemas\NursePlacementForm;
use App\Filament\Resources\NursePlacements\Tables\NursePlacementsTable;
use App\Models\NursePlacement;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NursePlacementResource extends Resource
{
    protected static ?string $model = NursePlacement::class;

    protected static ?string $navigationLabel = 'Penempatan & Pergerakan';

    protected static ?string $modelLabel = 'Penempatan';

    protected static ?string $pluralModelLabel = 'Penempatan';

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return NursePlacementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NursePlacementsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNursePlacements::route('/'),
            'create' => CreateNursePlacement::route('/create'),
            'edit' => EditNursePlacement::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['nurse', 'ward', 'facility']);
        $user = auth()->user();
        if ($user?->isRole('matron')) {
            $query->where('ward_id', $user->ward_id);
        } elseif ($user?->isRole('hr', 'auditor', 'admin') && $user->regionLevel() !== 'kebangsaan') {
            $query->whereHas('nurse', fn (Builder $nurse): Builder => AccessScope::withinRegion($nurse, $user));
        }

        return $query;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->isRole('matron', 'hr', 'auditor', 'admin') ?? false;
    }

    public static function canViewAny(): bool
    {
        return static::shouldRegisterNavigation();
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
}
