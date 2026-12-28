<?php

namespace App\Filament\Resources\RegistrationApplications;

use App\Filament\Resources\RegistrationApplications\Pages\EditRegistrationApplication;
use App\Filament\Resources\RegistrationApplications\Pages\ListRegistrationApplications;
use App\Filament\Resources\RegistrationApplications\Pages\PayRegistrationApplication;
use App\Filament\Resources\RegistrationApplications\Pages\ViewRegistrationApplication;
use App\Filament\Resources\RegistrationApplications\Schemas\RegistrationApplicationForm;
use App\Filament\Resources\RegistrationApplications\Tables\RegistrationApplicationsTable;
use App\Models\RegistrationApplication;
use App\Support\NavigationBadges;
use App\Support\Registration\RegistrationAccess;
use App\Support\Registration\RegistrationWorkflow;
use App\Support\SpmjmMenu;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

use function Filament\Support\original_request;

/**
 * One resource behind two menu items: applications for an APC (NA) and for a RON (NR).
 */
class RegistrationApplicationResource extends Resource
{
    /**
     * The first part of the register comes before them in the menu.
     */
    private const FIRST_POSITION = 2;

    protected static ?string $model = RegistrationApplication::class;

    protected static ?string $slug = 'permohonan-pendaftaran';

    protected static ?string $modelLabel = 'Permohonan APC dan RON';

    protected static ?string $pluralModelLabel = 'Permohonan APC dan RON';

    public static function form(Schema $schema): Schema
    {
        return RegistrationApplicationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RegistrationApplicationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRegistrationApplications::route('/'),
            'view' => ViewRegistrationApplication::route('/{record}'),
            'edit' => EditRegistrationApplication::route('/{record}/edit'),
            'bayar' => PayRegistrationApplication::route('/{record}/bayar'),
        ];
    }

    public static function listUrl(string $kind): string
    {
        return static::getUrl('index', ['jenis' => $kind]);
    }

    /**
     * @return Builder<RegistrationApplication>
     */
    public static function getEloquentQuery(): Builder
    {
        return RegistrationAccess::applications(parent::getEloquentQuery()->with('facility'), auth()->user());
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return RegistrationAccess::canViewModule(auth()->user());
    }

    public static function canView(Model $record): bool
    {
        return $record instanceof RegistrationApplication && RegistrationAccess::canView(auth()->user(), $record);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof RegistrationApplication && RegistrationWorkflow::canEdit(auth()->user(), $record);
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

        foreach (array_keys(RegistrationApplication::KINDS) as $index => $kind) {
            $items[] = NavigationItem::make(RegistrationApplication::KINDS[$kind])
                ->key(static::class.':'.$kind)
                ->group('Pendaftaran dan APC')
                ->icon(SpmjmMenu::icon('clipboard-document-check'))
                ->sort(self::FIRST_POSITION + $index)
                ->url(static::listUrl($kind))
                ->visible(RegistrationAccess::canViewModule(auth()->user(), $kind))
                ->badge(NavigationBadges::pendingRegistrationApplications($kind), color: 'warning')
                ->badgeTooltip('Menunggu tindakan anda')
                ->isActiveWhen(fn (): bool => static::openKind() === $kind);
        }

        return $items;
    }

    /**
     * Kind shown on the current page, from the list's address or from the open application.
     */
    private static function openKind(): ?string
    {
        $request = original_request();

        if (! $request->routeIs(static::getRouteBaseName().'.*')) {
            return null;
        }

        $record = $request->route('record');

        return $record === null
            ? ListRegistrationApplications::kindFrom($request->query('jenis'))
            : once(fn (): ?string => RegistrationApplication::query()->whereKey($record)->value('kind'));
    }
}
