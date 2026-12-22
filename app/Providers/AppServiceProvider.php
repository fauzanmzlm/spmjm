<?php

namespace App\Providers;

use App\Contracts\JpnDeathRegistry;
use App\Contracts\MyCpdRegistry;
use App\Support\Jpn\FakeJpnDeathRegistry;
use App\Support\MyCpd\FakeMyCpdRegistry;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(JpnDeathRegistry::class, FakeJpnDeathRegistry::class);
        $this->app->bind(MyCpdRegistry::class, FakeMyCpdRegistry::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        CreateAction::configureUsing(fn (CreateAction $action): CreateAction => $action
            ->icon(Heroicon::OutlinedPlus)
            ->color('primary'));
        EditAction::configureUsing(fn (EditAction $action): EditAction => $action
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('warning'));
        DeleteAction::configureUsing(fn (DeleteAction $action): DeleteAction => $action
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger'));
        ViewAction::configureUsing(fn (ViewAction $action): ViewAction => $action
            ->icon(Heroicon::OutlinedEye)
            ->color('gray'));
        ImportAction::configureUsing(fn (ImportAction $action): ImportAction => $action
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray'));
        ExportAction::configureUsing(fn (ExportAction $action): ExportAction => $action
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray'));

        Action::configureUsing(function (Action $action): void {
            $icon = match ($action->getName()) {
                'save', 'submit' => Heroicon::OutlinedCheck,
                'cancel' => Heroicon::OutlinedXMark,
                'create', 'createAnother' => Heroicon::OutlinedPlus,
                default => null,
            };

            if ($icon !== null && ! $action->hasIcon()) {
                $action->icon($icon);
            }

            $color = match ($action->getName()) {
                'save', 'submit', 'create', 'createAnother', 'authenticate', 'hantar', 'muatNaik', 'applyFilters' => 'primary',
                'edit' => 'warning',
                'delete', 'tolak' => 'danger',
                'lulus' => 'success',
                'kelengkapan' => 'info',
                'cancel', 'view', 'lihat', 'lihatPenuh', 'import', 'export', 'muatTurun', 'pdf', 'csv', 'cetak' => 'gray',
                default => null,
            };

            if ($color !== null) {
                $action->color($color);
            }
        });

        Table::configureUsing(function (Table $table): void {
            $table->modifyUngroupedRecordActionsUsing(
                fn (Action $action): Action => $action->button(),
            );
        });
    }
}
