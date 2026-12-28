<?php

namespace App\Filament\Resources\TpcCertificates;

use App\Filament\Resources\TpcCertificates\Pages\ListTpcCertificates;
use App\Filament\Resources\TpcCertificates\Tables\TpcCertificatesTable;
use App\Models\TpcCertificate;
use App\Support\SpmjmMenu;
use App\Support\Tpc\CertificateAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Certificates that have been issued. They only come from approved applications, so nothing is created or edited here.
 */
class TpcCertificateResource extends Resource
{
    protected static ?string $model = TpcCertificate::class;

    protected static ?string $slug = 'sijil-tpc';

    protected static ?string $modelLabel = 'Sijil TPC';

    protected static ?string $pluralModelLabel = 'Sijil TPC';

    protected static ?string $navigationLabel = 'Sijil TPC';

    protected static string|UnitEnum|null $navigationGroup = 'TPC';

    protected static ?int $navigationSort = 7;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return SpmjmMenu::icon('identification');
    }

    public static function table(Table $table): Table
    {
        return TpcCertificatesTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => ListTpcCertificates::route('/')];
    }

    /**
     * @return Builder<TpcCertificate>
     */
    public static function getEloquentQuery(): Builder
    {
        return CertificateAccess::certificates(parent::getEloquentQuery()->with(['nurse', 'facility', 'application']), auth()->user());
    }

    public static function canViewAny(): bool
    {
        return CertificateAccess::canViewModule(auth()->user());
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof TpcCertificate && CertificateAccess::canViewCertificate(auth()->user(), $record);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
