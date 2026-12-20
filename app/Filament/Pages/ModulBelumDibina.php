<?php

namespace App\Filament\Pages;

use App\Support\SpmjmMenu;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;

class ModulBelumDibina extends Page
{
    protected string $view = 'filament.pages.modul-belum-dibina';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'modul/{modul}';

    protected static ?string $title = 'Belum dibina';

    public string $modul = '';

    public string $modulLabel = '';

    public string $kumpulan = '';

    public static function canAccess(): bool
    {
        return SpmjmMenu::canSeeStaffModules(auth()->user());
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'modul';
    }

    public function mount(string $modul): void
    {
        $item = SpmjmMenu::findItem($modul);

        abort_unless($item, 404);

        if (! SpmjmMenu::isPlaceholder($item)) {
            $this->redirect(SpmjmMenu::urlFor($item));

            return;
        }

        $this->modul = $modul;
        $this->modulLabel = $item['label'];
        $this->kumpulan = $item['group'];
    }

    public function getTitle(): string|Htmlable
    {
        return $this->modulLabel !== '' ? $this->modulLabel : 'Belum dibina';
    }

    public function getHeading(): string|Htmlable
    {
        return 'Belum dibina';
    }
}
