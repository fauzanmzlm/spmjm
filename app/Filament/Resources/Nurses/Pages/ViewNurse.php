<?php

namespace App\Filament\Resources\Nurses\Pages;

use App\Filament\Pages\Kelengkapan;
use App\Filament\Resources\Nurses\NurseResource;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\AuditLogger;
use App\Support\Labels;
use App\Support\NurseCard;
use App\Support\NurseProfile;
use App\Support\NurseProfileTabs;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class ViewNurse extends ViewRecord
{
    protected static string $resource = NurseResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var Nurse $nurse */
        $nurse = $this->getRecord();
        abort_unless(AccessScope::canViewNurse(auth()->user(), $nurse), 403);
        AuditLogger::log('view', $nurse);

        if (AccessScope::canSeeSensitive(auth()->user(), $nurse)) {
            AuditLogger::log('view_sensitive', $nurse, meta: ['field' => 'ic_no']);
        }
    }

    public function getRecord(): Model
    {
        $record = parent::getRecord();

        if ($record instanceof Nurse && ! AccessScope::canSeeSensitive(auth()->user(), $record)) {
            $record->makeHidden(['ic_no', 'address', 'disciplinary_notes']);
        }

        return $record;
    }

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    public function content(Schema $schema): Schema
    {
        /** @var Nurse $nurse */
        $nurse = $this->getRecord();

        return $schema
            ->components(NurseProfileTabs::components(
                $nurse,
                NurseProfile::present($nurse, auth()->user()),
                static::class,
            ));
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label(Labels::titleCase('Kemaskini'))->color('warning')->visible(fn (): bool => AccessScope::canManageRecords(auth()->user())),
            Action::make('kelengkapan')
                ->label('Kelengkapan')
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->color('info')
                ->url(fn (): string => Kelengkapan::getUrl(['nurse' => $this->getRecord()->id])),
            Action::make('kadDigital')
                ->label(Labels::titleCase('Kad digital'))
                ->icon(Heroicon::OutlinedIdentification)
                ->color('teal')
                ->modalHeading(fn (): string => 'Kad Digital '.$this->getRecord()->name)
                ->modalWidth(Width::Screen)
                ->modalContent(fn (): View => view('filament.nurses.digital-card', [
                    'card' => NurseCard::present($this->getRecord()),
                ]))
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->extraModalWindowAttributes(['class' => 'fi-nurse-card-window']),
            ActionGroup::make([
                Action::make('cetakRingkas')
                    ->label(Labels::titleCase('Ringkas (1 halaman)'))
                    ->icon(Heroicon::OutlinedDocument)
                    ->color('gray')
                    ->url(fn (): string => route('nurses.pdf', ['nurse' => $this->getRecord(), 'versi' => 'ringkas']))
                    ->openUrlInNewTab(),
                Action::make('cetak')
                    ->label(Labels::titleCase('Penuh'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (): string => route('nurses.pdf', $this->getRecord()))
                    ->openUrlInNewTab(),
            ])
                ->label('Cetak PDF')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->button()
                ->visible(fn (): bool => AccessScope::canExport(auth()->user()) || AccessScope::canViewNurse(auth()->user(), $this->getRecord())),
        ];
    }
}
