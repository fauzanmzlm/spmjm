<?php

namespace App\Filament\Resources\Nurses\Pages;

use App\Filament\Pages\ProfilSaya;
use App\Filament\Resources\Nurses\NurseResource;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Actions\CreateAction;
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

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label(Labels::titleCase('Daftar jururawat')),
        ];
    }
}
