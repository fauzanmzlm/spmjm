<?php

namespace App\Filament\Resources\TpcCertificateApplications;

use App\Filament\Resources\TpcCertificateApplications\Pages\EditTpcCertificateApplication;
use App\Filament\Resources\TpcCertificateApplications\Pages\ListTpcCertificateApplications;
use App\Filament\Resources\TpcCertificateApplications\Pages\PayTpcCertificateApplication;
use App\Filament\Resources\TpcCertificateApplications\Pages\ViewTpcCertificateApplication;
use App\Filament\Resources\TpcCertificateApplications\Schemas\TpcCertificateApplicationForm;
use App\Filament\Resources\TpcCertificateApplications\Tables\TpcCertificateApplicationsTable;
use App\Models\TpcCertificateApplication;
use App\Support\NavigationBadges;
use App\Support\SpmjmMenu;
use App\Support\Tpc\CertificateAccess;
use App\Support\Tpc\CertificateWorkflow;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

use function Filament\Support\original_request;

/**
 * One resource behind three menu items: new certificates (NT), renewals (RT) and elective placements (ET).
 */
class TpcCertificateApplicationResource extends Resource
{
    /**
     * The quota's three menu items come first.
     */
    private const FIRST_POSITION = 4;

    protected static ?string $model = TpcCertificateApplication::class;

    protected static ?string $slug = 'permohonan-tpc';

    protected static ?string $modelLabel = 'Permohonan TPC';

    protected static ?string $pluralModelLabel = 'Permohonan TPC';

    public static function form(Schema $schema): Schema
    {
        return TpcCertificateApplicationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TpcCertificateApplicationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTpcCertificateApplications::route('/'),
            'view' => ViewTpcCertificateApplication::route('/{record}'),
            'edit' => EditTpcCertificateApplication::route('/{record}/edit'),
            'bayar' => PayTpcCertificateApplication::route('/{record}/bayar'),
        ];
    }

    public static function listUrl(string $type): string
    {
        return static::getUrl('index', ['jenis' => $type]);
    }

    /**
     * @return Builder<TpcCertificateApplication>
     */
    public static function getEloquentQuery(): Builder
    {
        return CertificateAccess::applications(parent::getEloquentQuery()->with('facility'), auth()->user());
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return CertificateAccess::canViewModule(auth()->user());
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof TpcCertificateApplication && CertificateAccess::canView(auth()->user(), $record);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof TpcCertificateApplication && CertificateWorkflow::canEdit(auth()->user(), $record);
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        $items = [];

        foreach (array_keys(TpcCertificateApplication::TYPES) as $index => $type) {
            $items[] = NavigationItem::make(TpcCertificateApplication::TYPES[$type])
                ->key(static::class.':'.$type)
                ->group('TPC')
                ->icon(SpmjmMenu::icon('identification'))
                ->sort(self::FIRST_POSITION + $index)
                ->url(static::listUrl($type))
                ->badge(NavigationBadges::pendingCertificateApplications($type), color: 'warning')
                ->badgeTooltip('Menunggu tindakan anda')
                ->isActiveWhen(fn (): bool => static::openType() === $type);
        }

        return $items;
    }

    /**
     * Type shown on the current page, from the list's address or from the open application.
     */
    private static function openType(): ?string
    {
        $request = original_request();

        if (! $request->routeIs(static::getRouteBaseName().'.*')) {
            return null;
        }

        $record = $request->route('record');

        return $record === null
            ? ListTpcCertificateApplications::typeFrom($request->query('jenis'))
            : once(fn (): ?string => TpcCertificateApplication::query()->whereKey($record)->value('type'));
    }
}
