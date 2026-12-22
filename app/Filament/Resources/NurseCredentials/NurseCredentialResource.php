<?php

namespace App\Filament\Resources\NurseCredentials;

use App\Filament\Resources\NurseCredentials\Pages\CreateNurseCredential;
use App\Filament\Resources\NurseCredentials\Pages\EditNurseCredential;
use App\Filament\Resources\NurseCredentials\Pages\ListNurseCredentials;
use App\Filament\Resources\NurseCredentials\Schemas\NurseCredentialForm;
use App\Filament\Resources\NurseCredentials\Tables\NurseCredentialsTable;
use App\Models\NurseCredential;
use App\Support\AccessScope;
use App\Support\NavigationBadges;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NurseCredentialResource extends Resource
{
    protected static ?string $model = NurseCredential::class;

    protected static ?string $navigationLabel = 'Credentialing';

    protected static ?string $modelLabel = 'Credentialing';

    protected static ?string $pluralModelLabel = 'Credentialing';

    protected static string|\UnitEnum|null $navigationGroup = 'Credentialing dan Privileging';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return NurseCredentialForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NurseCredentialsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNurseCredentials::route('/'),
            'create' => CreateNurseCredential::route('/create'),
            'edit' => EditNurseCredential::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['nurse', 'ward']);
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
        return NavigationBadges::credentialsDueForReview();
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Penilaian semula dalam 90 hari';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
