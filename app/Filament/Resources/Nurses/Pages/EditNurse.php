<?php

namespace App\Filament\Resources\Nurses\Pages;

use App\Filament\Resources\Nurses\NurseResource;
use App\Models\AcademicQualification;
use App\Models\Country;
use App\Models\JobTitle;
use App\Models\Nurse;
use App\Models\NurseEmployer;
use App\Models\NurseQualification;
use App\Models\NurseSickLeave;
use App\Models\NurseWorkExperience;
use App\Models\QualificationLevel;
use App\Models\WorkField;
use App\Support\AccessScope;
use App\Support\AuditLogger;
use App\Support\Labels;
use App\Support\LookupOptions;
use App\Support\NurseProfile;
use App\Support\TrainingTranscript;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class EditNurse extends EditRecord
{
    protected static string $resource = NurseResource::class;

    /**
     * @var array<int|string, int|string|null>
     */
    public array $masaCatit = [];

    public function mount(int|string $record): void
    {
        abort_unless(AccessScope::canManageRecords(auth()->user()), 403);
        parent::mount($record);
        $this->loadTranscriptState();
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
        return $schema
            ->components([
                $this->getFormContentComponent(),
                View::make('filament.nurses.qualification-cards')
                    ->viewData(fn (): array => [
                        'profile' => NurseProfile::present($this->nurseRecord(), auth()->user()),
                        'qualificationActions' => true,
                    ]),
                $this->getRelationManagersContentComponent(),
            ]);
    }

    public function kiraTranskrip(): void
    {
        abort_unless($this->canManageQualifications(), 403);

        TrainingTranscript::sync($this->nurseRecord(), $this->masaCatit);
        $this->nurseRecord()->unsetRelation('trainingTranscripts');
        $this->loadTranscriptState();
        Notification::make()->title('Masa catit dikira.')->success()->send();
    }

    public function tambahIkhtisasAction(): Action
    {
        return Action::make('tambahIkhtisas')
            ->label(Labels::titleCase('Tambah'))
            ->modalHeading(Labels::titleCase('Tambah kelayakan ikhtisas'))
            ->modalSubmitActionLabel(Labels::titleCase('Simpan'))
            ->schema($this->professionalForm())
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $data, Action $action): void {
                $qualification = $this->resolveLookup(QualificationLevel::class, $data['qualification_level_id'] ?? null);

                if (! $qualification) {
                    Notification::make()->title('Tahap kelayakan tidak aktif.')->danger()->send();
                    $action->halt();
                }

                $record = $this->nurseRecord()->qualifications()->create([
                    'kind' => NurseQualification::KIND_IKHTISAS,
                    'qualification_level_id' => $qualification->id,
                    'name' => $qualification->name,
                    'field' => $data['field'] ?? null,
                    'qualified_at' => $data['qualified_at'] ?? null,
                    'year' => filled($data['qualified_at'] ?? null) ? (int) substr((string) $data['qualified_at'], 0, 4) : null,
                ]);

                AuditLogger::log('create', $record);
                $this->refreshQualifications();
                Notification::make()->title('Rekod kelayakan ikhtisas disimpan.')->success()->send();
            });
    }

    public function kemaskiniIkhtisasAction(): Action
    {
        return Action::make('kemaskiniIkhtisas')
            ->label(Labels::titleCase('Kemaskini'))
            ->modalHeading(Labels::titleCase('Kemaskini kelayakan ikhtisas'))
            ->modalSubmitActionLabel(Labels::titleCase('Simpan'))
            ->schema(function (array $arguments): array {
                $currentId = null;

                if (is_numeric($arguments['qualification'] ?? null)) {
                    $currentId = $this->qualificationForCurrentNurse($arguments['qualification'], NurseQualification::KIND_IKHTISAS)
                        ->qualification_level_id;
                }

                return $this->professionalForm($currentId);
            })
            ->fillForm(function (array $arguments): array {
                $qualification = $this->qualificationForCurrentNurse($arguments['qualification'] ?? null, NurseQualification::KIND_IKHTISAS);

                return [
                    'qualification_level_id' => $qualification->qualification_level_id,
                    'field' => $qualification->field,
                    'qualified_at' => $qualification->qualified_at?->toDateString(),
                ];
            })
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $data, array $arguments, Action $action): void {
                $record = $this->qualificationForCurrentNurse($arguments['qualification'] ?? null, NurseQualification::KIND_IKHTISAS);
                $qualification = $this->resolveLookup(
                    QualificationLevel::class,
                    $data['qualification_level_id'] ?? null,
                    $record->qualification_level_id,
                );

                if (! $qualification) {
                    Notification::make()->title('Tahap kelayakan tidak aktif.')->danger()->send();
                    $action->halt();
                }

                $record->update([
                    'qualification_level_id' => $qualification->id,
                    'name' => $qualification->name,
                    'field' => $data['field'] ?? null,
                    'qualified_at' => $data['qualified_at'] ?? null,
                    'year' => filled($data['qualified_at'] ?? null) ? (int) substr((string) $data['qualified_at'], 0, 4) : null,
                ]);

                AuditLogger::log('update', $record);
                $this->refreshQualifications();
                Notification::make()->title('Rekod kelayakan ikhtisas dikemaskini.')->success()->send();
            });
    }

    public function padamIkhtisasAction(): Action
    {
        return $this->deleteQualificationAction('padamIkhtisas', NurseQualification::KIND_IKHTISAS, 'kelayakan ikhtisas');
    }

    public function tambahAkademikAction(): Action
    {
        return Action::make('tambahAkademik')
            ->label(Labels::titleCase('Tambah'))
            ->modalHeading(Labels::titleCase('Tambah kelayakan akademik'))
            ->modalSubmitActionLabel(Labels::titleCase('Simpan'))
            ->schema($this->academicForm())
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $data, Action $action): void {
                $qualification = $this->resolveLookup(AcademicQualification::class, $data['academic_qualification_id'] ?? null);

                if (! $qualification) {
                    Notification::make()->title('Kelayakan akademik tidak aktif.')->danger()->send();
                    $action->halt();
                }

                $record = $this->nurseRecord()->qualifications()->create([
                    'kind' => NurseQualification::KIND_AKADEMIK,
                    'academic_qualification_id' => $qualification->id,
                    'name' => $qualification->name,
                    'qualified_at' => $data['qualified_at'] ?? null,
                    'year' => filled($data['qualified_at'] ?? null) ? (int) substr((string) $data['qualified_at'], 0, 4) : null,
                ]);

                AuditLogger::log('create', $record);
                $this->refreshQualifications();
                Notification::make()->title('Rekod kelayakan akademik disimpan.')->success()->send();
            });
    }

    public function kemaskiniAkademikAction(): Action
    {
        return Action::make('kemaskiniAkademik')
            ->label(Labels::titleCase('Kemaskini'))
            ->modalHeading(Labels::titleCase('Kemaskini kelayakan akademik'))
            ->modalSubmitActionLabel(Labels::titleCase('Simpan'))
            ->schema(function (array $arguments): array {
                $currentId = null;

                if (is_numeric($arguments['qualification'] ?? null)) {
                    $currentId = $this->qualificationForCurrentNurse($arguments['qualification'], NurseQualification::KIND_AKADEMIK)
                        ->academic_qualification_id;
                }

                return $this->academicForm($currentId);
            })
            ->fillForm(function (array $arguments): array {
                $qualification = $this->qualificationForCurrentNurse($arguments['qualification'] ?? null, NurseQualification::KIND_AKADEMIK);

                return [
                    'academic_qualification_id' => $qualification->academic_qualification_id,
                    'qualified_at' => $qualification->qualified_at?->toDateString(),
                ];
            })
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $data, array $arguments, Action $action): void {
                $record = $this->qualificationForCurrentNurse($arguments['qualification'] ?? null, NurseQualification::KIND_AKADEMIK);
                $qualification = $this->resolveLookup(
                    AcademicQualification::class,
                    $data['academic_qualification_id'] ?? null,
                    $record->academic_qualification_id,
                );

                if (! $qualification) {
                    Notification::make()->title('Kelayakan akademik tidak aktif.')->danger()->send();
                    $action->halt();
                }

                $record->update([
                    'academic_qualification_id' => $qualification->id,
                    'name' => $qualification->name,
                    'qualified_at' => $data['qualified_at'] ?? null,
                    'year' => filled($data['qualified_at'] ?? null) ? (int) substr((string) $data['qualified_at'], 0, 4) : null,
                ]);

                AuditLogger::log('update', $record);
                $this->refreshQualifications();
                Notification::make()->title('Rekod kelayakan akademik dikemaskini.')->success()->send();
            });
    }

    public function padamAkademikAction(): Action
    {
        return $this->deleteQualificationAction('padamAkademik', NurseQualification::KIND_AKADEMIK, 'kelayakan akademik');
    }

    public function tambahPengalamanAction(): Action
    {
        return Action::make('tambahPengalaman')
            ->label(Labels::titleCase('Tambah'))
            ->modalHeading(Labels::titleCase('Tambah pengalaman bekerja'))
            ->modalSubmitActionLabel(Labels::titleCase('Simpan'))
            ->schema($this->workExperienceForm())
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $data): void {
                $record = $this->nurseRecord()->workExperiences()->create($data);
                AuditLogger::log('create', $record);
                $this->refreshWorkExperiences();
                Notification::make()->title('Rekod pengalaman bekerja disimpan.')->success()->send();
            });
    }

    public function kemaskiniPengalamanAction(): Action
    {
        return Action::make('kemaskiniPengalaman')
            ->label(Labels::titleCase('Kemaskini'))
            ->modalHeading(Labels::titleCase('Kemaskini pengalaman bekerja'))
            ->modalSubmitActionLabel(Labels::titleCase('Simpan'))
            ->schema(function (array $arguments): array {
                $record = is_numeric($arguments['experience'] ?? null)
                    ? $this->workExperienceForCurrentNurse($arguments['experience'])
                    : null;

                return $this->workExperienceForm($record?->work_field_id, $record?->job_title_id);
            })
            ->fillForm(function (array $arguments): array {
                $record = $this->workExperienceForCurrentNurse($arguments['experience'] ?? null);

                return [
                    'started_on' => $record->started_on?->toDateString(),
                    'ended_on' => $record->ended_on?->toDateString(),
                    'work_field_id' => $record->work_field_id,
                    'job_title_id' => $record->job_title_id,
                ];
            })
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $data, array $arguments): void {
                $record = $this->workExperienceForCurrentNurse($arguments['experience'] ?? null);
                $record->update($data);
                AuditLogger::log('update', $record);
                $this->refreshWorkExperiences();
                Notification::make()->title('Rekod pengalaman bekerja dikemaskini.')->success()->send();
            });
    }

    public function padamPengalamanAction(): Action
    {
        return Action::make('padamPengalaman')
            ->label(Labels::titleCase('Padam'))
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(Labels::titleCase('Padam pengalaman bekerja'))
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $arguments): void {
                $record = $this->workExperienceForCurrentNurse($arguments['experience'] ?? null);
                AuditLogger::log('delete', $record);
                $record->delete();
                $this->refreshWorkExperiences();
                Notification::make()->title('Rekod pengalaman bekerja dipadam.')->success()->send();
            });
    }

    public function tambahMajikanAction(): Action
    {
        return Action::make('tambahMajikan')
            ->label(Labels::titleCase('Tambah'))
            ->modalHeading(Labels::titleCase('Tambah majikan'))
            ->modalSubmitActionLabel(Labels::titleCase('Simpan'))
            ->schema($this->employerForm())
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $data): void {
                $record = $this->nurseRecord()->employers()->create($data);
                AuditLogger::log('create', $record);
                $this->refreshEmployers();
                Notification::make()->title('Rekod majikan disimpan.')->success()->send();
            });
    }

    public function kemaskiniMajikanAction(): Action
    {
        return Action::make('kemaskiniMajikan')
            ->label(Labels::titleCase('Kemaskini'))
            ->modalHeading(Labels::titleCase('Kemaskini majikan'))
            ->modalSubmitActionLabel(Labels::titleCase('Simpan'))
            ->schema($this->employerForm())
            ->fillForm(function (array $arguments): array {
                $record = $this->employerForCurrentNurse($arguments['employer'] ?? null);

                return [
                    'employer_name' => $record->employer_name,
                    'valid_from' => $record->valid_from?->toDateString(),
                    'expires_at' => $record->expires_at?->toDateString(),
                ];
            })
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $data, array $arguments): void {
                $record = $this->employerForCurrentNurse($arguments['employer'] ?? null);
                $record->update($data);
                AuditLogger::log('update', $record);
                $this->refreshEmployers();
                Notification::make()->title('Rekod majikan dikemaskini.')->success()->send();
            });
    }

    public function padamMajikanAction(): Action
    {
        return Action::make('padamMajikan')
            ->label(Labels::titleCase('Padam'))
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(Labels::titleCase('Padam majikan'))
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $arguments): void {
                $record = $this->employerForCurrentNurse($arguments['employer'] ?? null);
                AuditLogger::log('delete', $record);
                $record->delete();
                $this->refreshEmployers();
                Notification::make()->title('Rekod majikan dipadam.')->success()->send();
            });
    }

    public function tambahCutiSakitAction(): Action
    {
        return Action::make('tambahCutiSakit')
            ->label(Labels::titleCase('Tambah'))
            ->modalHeading(Labels::titleCase('Tambah cuti sakit'))
            ->modalSubmitActionLabel(Labels::titleCase('Simpan'))
            ->schema($this->sickLeaveForm())
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $data): void {
                $record = $this->nurseRecord()->sickLeaves()->create($data);
                AuditLogger::log('create', $record);
                $this->refreshSickLeaves();
                Notification::make()->title('Rekod cuti sakit disimpan.')->success()->send();
            });
    }

    public function kemaskiniCutiSakitAction(): Action
    {
        return Action::make('kemaskiniCutiSakit')
            ->label(Labels::titleCase('Kemaskini'))
            ->modalHeading(Labels::titleCase('Kemaskini cuti sakit'))
            ->modalSubmitActionLabel(Labels::titleCase('Simpan'))
            ->schema($this->sickLeaveForm())
            ->fillForm(function (array $arguments): array {
                $record = $this->sickLeaveForCurrentNurse($arguments['sickLeave'] ?? null);

                return [
                    'description' => $record->description,
                    'started_on' => $record->started_on?->toDateString(),
                    'ended_on' => $record->ended_on?->toDateString(),
                ];
            })
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $data, array $arguments): void {
                $record = $this->sickLeaveForCurrentNurse($arguments['sickLeave'] ?? null);
                $record->update($data);
                AuditLogger::log('update', $record);
                $this->refreshSickLeaves();
                Notification::make()->title('Rekod cuti sakit dikemaskini.')->success()->send();
            });
    }

    public function padamCutiSakitAction(): Action
    {
        return Action::make('padamCutiSakit')
            ->label(Labels::titleCase('Padam'))
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(Labels::titleCase('Padam cuti sakit'))
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $arguments): void {
                $record = $this->sickLeaveForCurrentNurse($arguments['sickLeave'] ?? null);
                AuditLogger::log('delete', $record);
                $record->delete();
                $this->refreshSickLeaves();
                Notification::make()->title('Rekod cuti sakit dipadam.')->success()->send();
            });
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
            $data['current_status'] = 'meninggal';
        } elseif (($data['current_status'] ?? null) === 'meninggal') {
            $data['current_status'] = $record->current_status;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->refreshCompleteness();
        AuditLogger::log('update', $this->record);
    }

    /**
     * @return list<Select|TextInput|DatePicker>
     */
    private function professionalForm(?int $currentId = null): array
    {
        return [
            Select::make('qualification_level_id')
                ->label(Labels::titleCase('Tahap kelayakan'))
                ->options(fn (): array => LookupOptions::qualificationLevels($currentId))
                ->searchable()
                ->required(),
            TextInput::make('field')->label(Labels::titleCase('Bidang'))->maxLength(255),
            DatePicker::make('qualified_at')->label(Labels::titleCase('Tarikh kelayakan')),
        ];
    }

    /**
     * @return list<Select|DatePicker>
     */
    private function academicForm(?int $currentId = null): array
    {
        return [
            Select::make('academic_qualification_id')
                ->label(Labels::titleCase('Nama kelayakan'))
                ->options(fn (): array => LookupOptions::active(AcademicQualification::class, $currentId))
                ->searchable()
                ->required(),
            DatePicker::make('qualified_at')->label(Labels::titleCase('Tarikh kelayakan')),
        ];
    }

    /**
     * @return list<DatePicker|Select>
     */
    private function workExperienceForm(?int $currentFieldId = null, ?int $currentTitleId = null): array
    {
        return [
            DatePicker::make('started_on')->label(Labels::titleCase('Dari'))->required(),
            DatePicker::make('ended_on')->label(Labels::titleCase('Hingga')),
            Select::make('work_field_id')
                ->label(Labels::titleCase('Bidang'))
                ->options(fn (): array => LookupOptions::active(WorkField::class, $currentFieldId))
                ->searchable()
                ->required(),
            Select::make('job_title_id')
                ->label(Labels::titleCase('Sebagai'))
                ->options(fn (): array => LookupOptions::active(JobTitle::class, $currentTitleId))
                ->searchable()
                ->required(),
        ];
    }

    /**
     * @return list<TextInput|DatePicker>
     */
    private function employerForm(): array
    {
        return [
            TextInput::make('employer_name')->label(Labels::titleCase('Nama majikan'))->required()->maxLength(255),
            DatePicker::make('valid_from')->label(Labels::titleCase('Tempoh sah laku')),
            DatePicker::make('expires_at')->label(Labels::titleCase('Tarikh tamat')),
        ];
    }

    /**
     * @return list<TextInput|DatePicker>
     */
    private function sickLeaveForm(): array
    {
        return [
            TextInput::make('description')->label(Labels::titleCase('Keterangan'))->required()->maxLength(255),
            DatePicker::make('started_on')->label(Labels::titleCase('Tarikh Mula'))->required(),
            DatePicker::make('ended_on')
                ->label(Labels::titleCase('Tarikh Tamat'))
                ->required()
                ->afterOrEqual('started_on')
                ->validationMessages([
                    'after_or_equal' => 'Tarikh Tamat mesti pada atau selepas Tarikh Mula.',
                ]),
        ];
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  class-string<TModel>  $modelClass
     * @return TModel|null
     */
    private function resolveLookup(string $modelClass, mixed $id, ?int $currentId = null): mixed
    {
        if (! is_numeric($id)) {
            return null;
        }

        $record = $modelClass::query()->find((int) $id);

        if (! $record) {
            return null;
        }

        if ($record->is_active || (int) $record->id === (int) $currentId) {
            return $record;
        }

        return null;
    }

    private function deleteQualificationAction(string $name, string $kind, string $label): Action
    {
        return Action::make($name)
            ->label(Labels::titleCase('Padam'))
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(Labels::titleCase('Padam '.$label))
            ->visible(fn (): bool => $this->canManageQualifications())
            ->authorize(fn (): bool => $this->canManageQualifications())
            ->action(function (array $arguments) use ($kind, $label): void {
                $record = $this->qualificationForCurrentNurse($arguments['qualification'] ?? null, $kind);
                AuditLogger::log('delete', $record);
                $record->delete();
                $this->refreshQualifications();
                Notification::make()->title('Rekod '.$label.' dipadam.')->success()->send();
            });
    }

    private function qualificationForCurrentNurse(mixed $qualificationId, string $kind): NurseQualification
    {
        abort_unless(is_numeric($qualificationId), 404);

        $qualification = NurseQualification::query()
            ->whereKey((int) $qualificationId)
            ->where('nurse_id', $this->nurseRecord()->id)
            ->where('kind', $kind)
            ->first();

        abort_unless($qualification, 404);

        return $qualification;
    }

    private function workExperienceForCurrentNurse(mixed $experienceId): NurseWorkExperience
    {
        abort_unless(is_numeric($experienceId), 404);

        $record = NurseWorkExperience::query()
            ->whereKey((int) $experienceId)
            ->where('nurse_id', $this->nurseRecord()->id)
            ->first();

        abort_unless($record, 404);

        return $record;
    }

    private function employerForCurrentNurse(mixed $employerId): NurseEmployer
    {
        abort_unless(is_numeric($employerId), 404);

        $record = NurseEmployer::query()
            ->whereKey((int) $employerId)
            ->where('nurse_id', $this->nurseRecord()->id)
            ->first();

        abort_unless($record, 404);

        return $record;
    }

    private function sickLeaveForCurrentNurse(mixed $sickLeaveId): NurseSickLeave
    {
        abort_unless(is_numeric($sickLeaveId), 404);

        $record = NurseSickLeave::query()
            ->whereKey((int) $sickLeaveId)
            ->where('nurse_id', $this->nurseRecord()->id)
            ->first();

        abort_unless($record, 404);

        return $record;
    }

    private function nurseRecord(): Nurse
    {
        $record = $this->getRecord();
        abort_unless($record instanceof Nurse, 404);

        return $record;
    }

    private function canManageQualifications(): bool
    {
        return AccessScope::canManageRecords(auth()->user());
    }

    private function refreshQualifications(): void
    {
        $nurse = $this->nurseRecord();
        $nurse->unsetRelation('qualifications');
        $nurse->load(['qualifications.academicQualification', 'qualifications.qualificationLevel']);
    }

    private function refreshWorkExperiences(): void
    {
        $nurse = $this->nurseRecord();
        $nurse->unsetRelation('workExperiences');
        $nurse->load(['workExperiences.workField', 'workExperiences.jobTitle']);
    }

    private function refreshEmployers(): void
    {
        $nurse = $this->nurseRecord();
        $nurse->unsetRelation('employers');
        $nurse->load('employers');
    }

    private function refreshSickLeaves(): void
    {
        $nurse = $this->nurseRecord();
        $nurse->unsetRelation('sickLeaves');
        $nurse->load('sickLeaves');
    }

    private function loadTranscriptState(): void
    {
        $this->masaCatit = [];

        foreach (TrainingTranscript::present($this->nurseRecord())['rows'] as $row) {
            $this->masaCatit[$row['item']->id] = $row['recorded'];
        }
    }
}
