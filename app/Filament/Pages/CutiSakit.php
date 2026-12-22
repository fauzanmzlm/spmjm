<?php

namespace App\Filament\Pages;

use App\Models\Grade;
use App\Models\Nurse;
use App\Models\NurseSickLeave;
use App\Support\AccessScope;
use App\Support\AuditLogger;
use App\Support\IdentityNumber;
use App\Support\Labels;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CutiSakit extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'cuti-sakit';

    protected string $view = 'filament.pages.cuti-sakit';

    protected static ?string $navigationLabel = 'Cuti Sakit';

    protected static ?string $title = 'Cuti Sakit';

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 8;

    public string $icNo = '';

    public ?int $selectedNurseId = null;

    public ?string $description = null;

    public ?string $startedOn = null;

    public ?string $endedOn = null;

    public static function canAccess(): bool
    {
        return AccessScope::canViewSickLeaveRecords(auth()->user());
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Cari jururawat dan rekod cuti sakit. Status jururawat tidak berubah.';
    }

    public function canManage(): bool
    {
        return AccessScope::canManageRecords(auth()->user());
    }

    public function cari(): void
    {
        $this->resetErrorBag();
        $this->selectedNurseId = null;
        $this->clearForm();

        $this->validate([
            'icNo' => ['required', 'string', 'max:30'],
        ], [
            'icNo.required' => 'No. KP wajib diisi.',
        ]);

        $matches = $this->matchingNurses($this->icNo);

        if ($matches->isEmpty()) {
            throw ValidationException::withMessages([
                'icNo' => 'Jururawat dengan No. KP ini tidak dijumpai.',
            ]);
        }

        if ($matches->count() > 1) {
            throw ValidationException::withMessages([
                'icNo' => 'Lebih daripada satu rekod dijumpai untuk No. KP ini.',
            ]);
        }

        $this->selectNurse($matches->first()->id);
    }

    public function setSemula(): void
    {
        $this->resetErrorBag();
        $this->icNo = '';
        $this->selectedNurseId = null;
        $this->clearForm();
    }

    public function simpan(): void
    {
        abort_unless($this->canManage(), 403);

        Gate::authorize('create', NurseSickLeave::class);

        $this->validate([
            'selectedNurseId' => ['required', 'integer'],
            'description' => ['required', 'string', 'max:255'],
            'startedOn' => ['required', 'date'],
            'endedOn' => ['required', 'date', 'after_or_equal:startedOn'],
        ], [
            'selectedNurseId.required' => 'Cari No. KP dahulu.',
            'description.required' => 'Keterangan wajib diisi.',
            'startedOn.required' => 'Tarikh Mula wajib diisi.',
            'endedOn.required' => 'Tarikh Tamat wajib diisi.',
            'endedOn.after_or_equal' => 'Tarikh Tamat mesti pada atau selepas Tarikh Mula.',
        ]);

        $nurse = $this->selectedNurse();

        if (! $nurse) {
            throw ValidationException::withMessages([
                'icNo' => 'Jururawat dengan No. KP ini tidak dijumpai.',
            ]);
        }

        $record = NurseSickLeave::query()->create([
            'nurse_id' => $nurse->id,
            'description' => $this->description,
            'started_on' => $this->startedOn,
            'ended_on' => $this->endedOn,
        ]);

        AuditLogger::log('create', $record);

        $this->clearForm();
        $this->resetTable();

        Notification::make()
            ->title('Rekod cuti sakit disimpan.')
            ->success()
            ->send();
    }

    public function selectedNurse(): ?Nurse
    {
        if (! $this->selectedNurseId) {
            return null;
        }

        return $this->scopedNurses()
            ->with(['grade', 'ward'])
            ->whereKey($this->selectedNurseId)
            ->first();
    }

    public function statusLabel(?string $status): string
    {
        return Labels::nurseStatus($status);
    }

    public function durationDays(): ?int
    {
        if (! filled($this->startedOn) || ! filled($this->endedOn)) {
            return null;
        }

        if ($this->endedOn < $this->startedOn) {
            return null;
        }

        return NurseSickLeave::inclusiveDurationDays($this->startedOn, $this->endedOn);
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->query(
                $this->scopedSickLeaves()
                    ->with(['nurse.grade'])
            )
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('nurse.name')
                    ->label(Labels::titleCase('Nama'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->toggleable(),
                TextColumn::make('nurse.ic_no')
                    ->label(Labels::titleCase('No. KP'))
                    ->formatStateUsing(fn (?string $state, NurseSickLeave $record): string => AccessScope::maskIc($state, auth()->user(), $record->nurse))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('nurse.grade.name')
                    ->label(Labels::titleCase('Gred jawatan'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('description')
                    ->label(Labels::titleCase('Keterangan'))
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('started_on')
                    ->label(Labels::titleCase('Tarikh Mula'))
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('ended_on')
                    ->label(Labels::titleCase('Tarikh Tamat'))
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('duration_days')
                    ->label(Labels::titleCase('Tempoh (Hari)'))
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('grade_id')
                    ->label(Labels::titleCase('Gred jawatan'))
                    ->options(fn (): array => Grade::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(function (Builder $query, array $data): void {
                        $gradeId = $data['value'] ?? null;

                        if (filled($gradeId)) {
                            $query->whereHas('nurse', fn (Builder $nurse): Builder => $nurse->where('grade_id', $gradeId));
                        }
                    }),
                $this->startedOnFilter(),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalHeading(Labels::titleCase('Kemaskini cuti sakit'))
                    ->schema($this->sickLeaveForm())
                    ->visible(fn (): bool => $this->canManage())
                    ->authorize(fn (NurseSickLeave $record): bool => $this->canManageRecord($record, 'update'))
                    ->after(function (NurseSickLeave $record): void {
                        AuditLogger::log('update', $record);
                    }),
                DeleteAction::make()
                    ->modalHeading(Labels::titleCase('Padam cuti sakit'))
                    ->visible(fn (): bool => $this->canManage())
                    ->authorize(fn (NurseSickLeave $record): bool => $this->canManageRecord($record, 'delete'))
                    ->before(function (NurseSickLeave $record): void {
                        AuditLogger::log('delete', $record);
                    }),
            ])
            ->defaultSort('started_on', 'desc')
            ->emptyStateHeading('Tiada rekod cuti sakit.');
    }

    /**
     * @return array<int, TextInput|DatePicker>
     */
    private function sickLeaveForm(): array
    {
        return [
            TextInput::make('description')
                ->label(Labels::titleCase('Keterangan'))
                ->required()
                ->maxLength(255),
            DatePicker::make('started_on')
                ->label(Labels::titleCase('Tarikh Mula'))
                ->required(),
            DatePicker::make('ended_on')
                ->label(Labels::titleCase('Tarikh Tamat'))
                ->required()
                ->afterOrEqual('started_on')
                ->validationMessages([
                    'after_or_equal' => 'Tarikh Tamat mesti pada atau selepas Tarikh Mula.',
                ]),
        ];
    }

    private function startedOnFilter(): Filter
    {
        return Filter::make('started_on')
            ->label(Labels::titleCase('Tarikh Mula'))
            ->schema([
                DatePicker::make('dari')
                    ->label(Labels::titleCase('Dari'))
                    ->displayFormat('d/m/Y'),
                DatePicker::make('hingga')
                    ->label(Labels::titleCase('Hingga'))
                    ->displayFormat('d/m/Y'),
            ])
            ->query(function (Builder $query, array $data): void {
                $query
                    ->when(
                        $data['dari'] ?? null,
                        fn (Builder $query, string $date): Builder => $query->whereDate('started_on', '>=', $date),
                    )
                    ->when(
                        $data['hingga'] ?? null,
                        fn (Builder $query, string $date): Builder => $query->whereDate('started_on', '<=', $date),
                    );
            })
            ->indicateUsing(function (array $data): array {
                $indicators = [];

                if (filled($data['dari'] ?? null)) {
                    $indicators[] = Indicator::make(Labels::titleCase('Dari').' '.Carbon::parse($data['dari'])->format('d/m/Y'))
                        ->removeField('dari');
                }

                if (filled($data['hingga'] ?? null)) {
                    $indicators[] = Indicator::make(Labels::titleCase('Hingga').' '.Carbon::parse($data['hingga'])->format('d/m/Y'))
                        ->removeField('hingga');
                }

                return $indicators;
            });
    }

    private function canManageRecord(NurseSickLeave $record, string $ability): bool
    {
        abort_unless($this->canManage(), 403);

        $nurse = $record->nurse;

        abort_unless($nurse && AccessScope::canViewNurse(auth()->user(), $nurse), 404);

        return Gate::allows($ability, $record);
    }

    private function selectNurse(int $nurseId): void
    {
        $nurse = $this->scopedNurses()->with(['grade', 'ward'])->whereKey($nurseId)->first();

        abort_unless($nurse, 404);

        $this->selectedNurseId = $nurse->id;
        $this->icNo = (string) $nurse->ic_no;
        $this->clearForm();
    }

    private function clearForm(): void
    {
        $this->description = null;
        $this->startedOn = null;
        $this->endedOn = null;
    }

    /**
     * @return Collection<int, Nurse>
     */
    private function matchingNurses(string $icNo): Collection
    {
        $trimmed = trim($icNo);
        $normalized = IdentityNumber::normalize($trimmed);

        return $this->scopedNurses()
            ->with(['grade', 'ward'])
            ->where(function (Builder $query) use ($trimmed, $normalized): void {
                $query->where('ic_no', $trimmed)
                    ->orWhere('ic_no', $normalized);
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Nurses in the user's region (their facility, their state's JKN, or the whole country).
     */
    private function scopedNurses(): Builder
    {
        return AccessScope::nurses(Nurse::query(), auth()->user());
    }

    private function scopedSickLeaves(): Builder
    {
        return NurseSickLeave::query()
            ->whereHas('nurse', fn (Builder $nurse): Builder => AccessScope::nurses($nurse, auth()->user()));
    }
}
