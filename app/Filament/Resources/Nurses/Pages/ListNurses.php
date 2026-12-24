<?php

namespace App\Filament\Resources\Nurses\Pages;

use App\Filament\Pages\ProfilSaya;
use App\Filament\Resources\Nurses\NurseResource;
use App\Support\AccessScope;
use Filament\Resources\Pages\ListRecords;

class ListNurses extends ListRecords
{
    protected static string $resource = NurseResource::class;

    protected static ?string $title = 'Jururawat';

    public function mount(): void
    {
        if (! AccessScope::canSearchDirectory(auth()->user())) {
            $this->redirect(ProfilSaya::getUrl());

            return;
        }

        parent::mount();
    }
}
