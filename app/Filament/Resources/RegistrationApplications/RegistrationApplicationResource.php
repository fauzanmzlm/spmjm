<?php

namespace App\Filament\Resources\RegistrationApplications;

use App\Filament\Resources\RegistrationApplications\Pages\EditRegistrationApplication;
use App\Filament\Resources\RegistrationApplications\Pages\ListRegistrationApplications;
use App\Filament\Resources\RegistrationApplications\Pages\PayRegistrationApplication;
use App\Filament\Resources\RegistrationApplications\Pages\ViewRegistrationApplication;
use App\Models\RegistrationApplication;
use App\Support\Registration\RegistrationAccess;
use App\Support\Registration\RegistrationWorkflow;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One resource behind two menu items: applications for an APC (NA) and for a RON (NR).
 */
class RegistrationApplicationResource extends Resource
{
    protected static ?string $model = RegistrationApplication::class;

    protected static ?string $slug = 'permohonan-pendaftaran';

    protected static ?string $modelLabel = 'Permohonan APC dan RON';

    protected static ?string $pluralModelLabel = 'Permohonan APC dan RON';

    protected static bool $shouldRegisterNavigation = false;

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
}
