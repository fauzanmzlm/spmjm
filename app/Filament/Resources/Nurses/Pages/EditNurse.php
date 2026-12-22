<?php

namespace App\Filament\Resources\Nurses\Pages;

use App\Filament\Resources\Nurses\NurseResource;
use App\Filament\Resources\Nurses\RelationManagers\AcademicQualificationsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\EmployersRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\ProfessionalQualificationsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\SickLeavesRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\WorkExperiencesRelationManager;
use App\Livewire\Nurses\TrainingTranscriptTable;
use App\Models\Country;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\AuditLogger;
use App\Support\NurseProfileTabs;
use App\Support\NurseStatusCatalog;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class EditNurse extends EditRecord
{
    protected static string $resource = NurseResource::class;

    public function mount(int|string $record): void
    {
        abort_unless(AccessScope::canManageRecords(auth()->user()), 403);
        parent::mount($record);
    }

    public function getTitle(): string
    {
        return 'Kemaskini '.$this->getRecord()->name;
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var Nurse $nurse */
        $nurse = $this->getRecord();
        $nurse->loadMissing(['grade', 'ward', 'facility']);

        return collect([
            $nurse->staff_no,
            $nurse->grade?->name,
            $nurse->ward?->name,
            $nurse->facility?->name,
        ])->filter()->implode(' / ');
    }

    public function content(Schema $schema): Schema
    {
        $nurse = $this->getRecord();
        abort_unless($nurse instanceof Nurse, 404);

        return $schema
            ->components([
                $this->getFormContentComponent(),
                NurseProfileTabs::relationManager($nurse, static::class, ProfessionalQualificationsRelationManager::class),
                NurseProfileTabs::relationManager($nurse, static::class, AcademicQualificationsRelationManager::class),
                NurseProfileTabs::relationManager($nurse, static::class, WorkExperiencesRelationManager::class),
                Livewire::make(TrainingTranscriptTable::class, [
                    'nurseId' => $nurse->id,
                    'editable' => true,
                ])->key('training-transcript-edit-'.$nurse->id),
                NurseProfileTabs::relationManager($nurse, static::class, EmployersRelationManager::class),
                NurseProfileTabs::relationManager($nurse, static::class, SickLeavesRelationManager::class),
                $this->getRelationManagersContentComponent(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (filled($data['nationality_country_id'] ?? null)) {
            $data['nationality'] = Country::query()->whereKey($data['nationality_country_id'])->value('name');
        }

        /** @var Nurse $record */
        $record = $this->getRecord();

        if ($record->isDeceased()) {
            $data['current_status'] = NurseStatusCatalog::MENINGGAL;
        } elseif (($data['current_status'] ?? null) === NurseStatusCatalog::MENINGGAL) {
            $data['current_status'] = $record->current_status;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->refreshCompleteness();
        AuditLogger::log('update', $this->record);
    }
}
