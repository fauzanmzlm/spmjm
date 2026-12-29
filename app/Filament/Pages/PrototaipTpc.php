<?php

namespace App\Filament\Pages;

use App\Support\SpmjmMenu;
use App\Support\Tpc\Prototype;
use App\Support\Tpc\QuotaAccess;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;

/**
 * One screen of a module that is not built yet, shown with fictional data. Nothing here reads or writes records.
 *
 * @phpstan-import-type PrototypeScreen from Prototype
 */
class PrototaipTpc extends Page
{
    protected string $view = 'filament.tpc.prototype';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'prototaip-tpc/{modul}/{skrin?}';

    #[Locked]
    public string $modul = '';

    #[Locked]
    public string $skrin = '';

    public static function canAccess(): bool
    {
        return Prototype::enabled() && QuotaAccess::canViewModule(auth()->user());
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'prototaip-tpc';
    }

    public function mount(string $modul, string $skrin = Prototype::DEFAULT_SCREEN): void
    {
        abort_unless(Prototype::covers($modul) && array_key_exists($skrin, Prototype::screens($modul)), 404);
        abort_unless(Prototype::canOpen(auth()->user(), $modul), 403);

        $this->modul = $modul;
        $this->skrin = $skrin;
    }

    public function getTitle(): string|Htmlable
    {
        return $this->screen()['title'];
    }

    public function moduleLabel(): string
    {
        return SpmjmMenu::findItem($this->modul)['label'];
    }

    /**
     * @return PrototypeScreen
     */
    public function screen(): array
    {
        return Prototype::screens($this->modul)[$this->skrin];
    }
}
