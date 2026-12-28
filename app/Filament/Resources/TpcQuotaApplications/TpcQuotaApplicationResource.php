<?php

namespace App\Filament\Resources\TpcQuotaApplications;

use App\Filament\Resources\TpcQuotaApplications\Pages\EditTpcQuotaApplication;
use App\Filament\Resources\TpcQuotaApplications\Pages\ListTpcQuotaApplications;
use App\Filament\Resources\TpcQuotaApplications\Pages\ViewTpcQuotaApplication;
use App\Filament\Resources\TpcQuotaApplications\Schemas\TpcQuotaApplicationForm;
use App\Filament\Resources\TpcQuotaApplications\Tables\TpcQuotaApplicationsTable;
use App\Models\TpcQuotaApplication;
use App\Support\NavigationBadges;
use App\Support\SpmjmMenu;
use App\Support\Tpc\QuotaAccess;
use App\Support\Tpc\QuotaWorkflow;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

use function Filament\Support\original_request;

/**
 * One resource behind three menu items: new quotas (NK), renewals (RK) and additions (AK).
 */
class TpcQuotaApplicationResource extends Resource
{
    protected static ?string $model = TpcQuotaApplication::class;

    protected static ?string $slug = 'kuota-jtwa';

    protected static ?string $modelLabel = 'Permohonan kuota';

    protected static ?string $pluralModelLabel = 'Permohonan kuota';

    public static function form(Schema $schema): Schema
    {
        return TpcQuotaApplicationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TpcQuotaApplicationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTpcQuotaApplications::route('/'),
            'view' => ViewTpcQuotaApplication::route('/{record}'),
            'edit' => EditTpcQuotaApplication::route('/{record}/edit'),
        ];
    }

    public static function listUrl(string $type): string
    {
        return static::getUrl('index', ['jenis' => $type]);
    }

    /**
     * @return Builder<TpcQuotaApplication>
     */
    public static function getEloquentQuery(): Builder
    {
        return QuotaAccess::applications(parent::getEloquentQuery()->with('facility'), auth()->user());
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return QuotaAccess::canViewModule(auth()->user());
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof TpcQuotaApplication && QuotaAccess::canView(auth()->user(), $record);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof TpcQuotaApplication && QuotaWorkflow::canEdit(auth()->user(), $record);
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

        foreach (array_keys(TpcQuotaApplication::TYPES) as $index => $type) {
            $items[] = NavigationItem::make(TpcQuotaApplication::TYPES[$type])
                ->key(static::class.':'.$type)
                ->group('TPC')
                ->icon(SpmjmMenu::icon('identification'))
                ->sort($index + 1)
                ->url(static::listUrl($type))
                ->badge(NavigationBadges::pendingQuotaApplications($type), color: 'warning')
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
            ? ListTpcQuotaApplications::typeFrom($request->query('jenis'))
            : once(fn (): ?string => TpcQuotaApplication::query()->whereKey($record)->value('type'));
    }
}
