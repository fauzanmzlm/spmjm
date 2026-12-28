<?php

namespace App\Filament\Resources\NurseLicenses;

use App\Filament\Resources\NurseLicenses\Pages\CreateNurseLicense;
use App\Filament\Resources\NurseLicenses\Pages\EditNurseLicense;
use App\Filament\Resources\NurseLicenses\Pages\ListNurseLicenses;
use App\Filament\Resources\NurseLicenses\Schemas\NurseLicenseForm;
use App\Filament\Resources\NurseLicenses\Tables\NurseLicensesTable;
use App\Models\NurseLicense;
use App\Support\AccessScope;
use App\Support\NavigationBadges;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NurseLicenseResource extends Resource
{
    protected static ?string $model = NurseLicense::class;

    protected static ?string $navigationLabel = 'Rekod APC, RON & TPC';

    protected static ?string $modelLabel = 'Lesen';

    protected static ?string $pluralModelLabel = 'Rekod APC, RON & TPC';

    protected static string|\UnitEnum|null $navigationGroup = 'Pendaftaran dan APC';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return NurseLicenseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NurseLicensesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNurseLicenses::route('/'),
            'create' => CreateNurseLicense::route('/create'),
            'edit' => EditNurseLicense::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['nurse', 'licenseType']);
        $user = auth()->user();
        if ($user?->isRole('matron')) {
            $query->whereHas('nurse', fn (Builder $nurse) => $nurse->where('ward_id', $user->ward_id));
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

    public static function getNavigationBadge(): ?string
    {
        return NavigationBadges::licensesNeedingAttention();
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Lesen luput atau hampir luput';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
