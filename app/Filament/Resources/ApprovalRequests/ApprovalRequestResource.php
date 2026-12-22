<?php

namespace App\Filament\Resources\ApprovalRequests;

use App\Filament\Resources\ApprovalRequests\Pages\ListApprovalRequests;
use App\Filament\Resources\ApprovalRequests\Pages\ViewApprovalRequest;
use App\Filament\Resources\ApprovalRequests\Schemas\ApprovalRequestInfolist;
use App\Filament\Resources\ApprovalRequests\Tables\ApprovalRequestsTable;
use App\Models\ApprovalRequest;
use App\Support\AccessScope;
use App\Support\NavigationBadges;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ApprovalRequestResource extends Resource
{
    protected static ?string $model = ApprovalRequest::class;

    protected static ?string $navigationLabel = 'Pengesahan & Permintaan';

    protected static ?string $modelLabel = 'Permintaan';

    protected static ?string $pluralModelLabel = 'Permintaan';

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 4;

    public static function infolist(Schema $schema): Schema
    {
        return ApprovalRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApprovalRequestsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApprovalRequests::route('/'),
            'view' => ViewApprovalRequest::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['nurse.grade', 'nurse.ward', 'nurse.facility', 'maker', 'checker']);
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

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return AccessScope::canApprove(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return NavigationBadges::pendingApprovals();
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Permintaan menunggu pengesahan';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
