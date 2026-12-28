<?php

namespace App\Filament\Pages;

use App\Filament\Exports\ConfirmedDeathExporter;
use App\Filament\Exports\PendingDeathExporter;
use App\Filament\Imports\DeathCandidateImporter;
use App\Models\DeathCandidate;
use App\Models\JpnSyncRun;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\CancelNurseDeath;
use App\Support\IdentityNumber;
use App\Support\Labels;
use App\Support\NavigationBadges;
use App\Support\RecordNurseDeath;
use App\Support\ReviewDeathCandidate;
use App\Support\SyncJpnDeaths;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Validation\ValidationException;

class MeninggalDunia extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'meninggal-dunia';

    protected string $view = 'filament.pages.meninggal-dunia';

    protected static ?string $navigationLabel = 'Meninggal Dunia';

    protected static ?string $title = 'Meninggal Dunia';

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?int $navigationSort = 8;

    public string $icNo = '';

    public ?int $selectedNurseId = null;

    public ?string $diedOn = null;

    public ?string $deathNotes = null;

    public string $activeTab = 'disahkan';

    public static function canAccess(): bool
    {
        return AccessScope::canViewDeathRecords(auth()->user());
    }

    public static function getNavigationBadge(): ?string
    {
        return NavigationBadges::pendingDeathCandidates();
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Calon kematian menunggu pengesahan';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function mount(): void
    {
        if ($this->scopedCandidates()->pending()->exists()) {
            $this->activeTab = 'menunggu';
        }
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Semak JPN, import senarai, sahkan calon, atau rekod kematian secara manual.';
    }

    public function canManage(): bool
    {
        return AccessScope::canManageDeathRecords(auth()->user());
    }

    public function canExport(): bool
    {
        return AccessScope::canExport(auth()->user());
    }

    /**
     * @return array{pending: int, deceasedThisMonth: int, lastSync: string}
     */
    public function summary(): array
    {
        $lastSync = JpnSyncRun::query()
            ->where('status', JpnSyncRun::STATUS_COMPLETED)
            ->latest('finished_at')
            ->first();

        return [
            'pending' => $this->scopedCandidates()->pending()->count(),
            'deceasedThisMonth' => $this->scopedNurses()
                ->where('current_status', 'meninggal')
                ->whereMonth('died_on', now()->month)
                ->whereYear('died_on', now()->year)
                ->count(),
            'lastSync' => $lastSync?->finished_at?->format('d/m/Y H:i') ?? 'Belum disemak',
        ];
    }

    public function updatedActiveTab(): void
    {
        $this->resetTable();
    }

    public function showTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['menunggu', 'disahkan'], true) ? $tab : 'disahkan';
        $this->resetTable();
    }

    /**
     * @return array<int, Action|ExportAction|ImportAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('semakJpn')
                ->label('Semak JPN Sekarang')
                ->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn (): bool => $this->canManage())
                ->authorize(fn (): bool => $this->canManage())
                ->action(function (SyncJpnDeaths $sync): void {
                    abort_unless($this->canManage(), 403);

                    $run = $sync->handle();
                    $this->activeTab = $run->created_count > 0 ? 'menunggu' : $this->activeTab;
                    $this->resetTable();

                    Notification::make()
                        ->title('Semakan JPN selesai.')
                        ->body($run->created_count.' calon baharu menunggu pengesahan.')
                        ->success()
                        ->send();
                }),
            ImportAction::make()
                ->importer(DeathCandidateImporter::class)
                ->label(Labels::titleCase('Import'))
                ->visible(fn (): bool => $this->canManage())
                ->authorize(fn (): bool => $this->canManage()),
            Action::make('muatTurunTemplat')
                ->label(Labels::titleCase('Muat turun templat'))
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->url(route('deaths.template'))
                ->visible(fn (): bool => $this->canManage())
                ->authorize(fn (): bool => $this->canManage()),
            ExportAction::make('eksportDisahkan')
                ->exporter(ConfirmedDeathExporter::class)
                ->label(Labels::titleCase('Eksport rekod'))
                ->visible(fn (): bool => $this->canExport())
                ->authorize(fn (): bool => $this->canExport())
                ->modifyQueryUsing(fn (): Builder => $this->scopedNurses()->with('grade')->where('current_status', 'meninggal')),
            ExportAction::make('eksportMenunggu')
                ->exporter(PendingDeathExporter::class)
                ->label(Labels::titleCase('Eksport menunggu'))
                ->visible(fn (): bool => $this->canExport())
                ->authorize(fn (): bool => $this->canExport())
                ->modifyQueryUsing(fn (): Builder => $this->scopedCandidates()->with('nurse')->pending()),
        ];
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        if ($this->activeTab === 'menunggu') {
            return $this->pendingTable($table);
        }

        return $this->confirmedTable($table);
    }

    public function cari(): void
    {
        $this->resetErrorBag();
        $this->selectedNurseId = null;
        $this->diedOn = null;
        $this->deathNotes = null;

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
        $this->diedOn = null;
        $this->deathNotes = null;
    }

    public function pilih(int $nurseId): void
    {
        $this->resetErrorBag();
        $this->selectNurse($nurseId);
    }

    public function simpan(): void
    {
        abort_unless($this->canManage(), 403);

        $this->validate([
            'selectedNurseId' => ['required', 'integer'],
            'diedOn' => ['required', 'date', 'before_or_equal:today'],
            'deathNotes' => ['required', 'string', 'max:1000'],
        ], [
            'selectedNurseId.required' => 'Cari No. KP dahulu.',
            'diedOn.required' => 'Tarikh Meninggal wajib diisi.',
            'diedOn.before_or_equal' => 'Tarikh Meninggal tidak boleh melebihi hari ini.',
            'deathNotes.required' => 'Keterangan wajib diisi.',
        ]);

        $nurse = $this->selectedNurse();

        if (! $nurse) {
            throw ValidationException::withMessages([
                'icNo' => 'Jururawat dengan No. KP ini tidak dijumpai.',
            ]);
        }

        if ($nurse->date_of_birth && $this->diedOn < $nurse->date_of_birth->toDateString()) {
            throw ValidationException::withMessages([
                'diedOn' => 'Tarikh Meninggal tidak boleh sebelum tarikh lahir.',
            ]);
        }

        $alreadyDeceased = $nurse->isDeceased();

        RecordNurseDeath::handle($nurse, (string) $this->diedOn, (string) $this->deathNotes);

        DeathCandidate::query()
            ->where('nurse_id', $nurse->id)
            ->pending()
            ->update([
                'status' => DeathCandidate::STATUS_CONFIRMED,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

        $this->selectNurse($nurse->id);
        $this->activeTab = 'disahkan';
        $this->resetTable();

        Notification::make()
            ->title($alreadyDeceased ? 'Rekod kematian dikemaskini.' : 'Rekod kematian disimpan.')
            ->success()
            ->send();
    }

    public function batalkanKematianAction(): Action
    {
        return Action::make('batalkanKematian')
            ->label(Labels::titleCase('Batalkan kematian'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (): bool => $this->canManage() && ($this->selectedNurse()?->isDeceased() ?? false))
            ->authorize(fn (): bool => $this->canManage())
            ->modalHeading(Labels::titleCase('Batalkan kematian'))
            ->modalDescription('Status sebelumnya, APC/RON/TPC yang diluputkan kerana kematian, dan akaun log masuk akan dipulihkan.')
            ->modalSubmitActionLabel(Labels::titleCase('Batalkan kematian'))
            ->schema($this->cancelDeathForm())
            ->action(function (array $data): void {
                $nurse = $this->selectedNurse();

                abort_unless($nurse, 404);

                $this->cancelDeath($nurse, (string) ($data['cancel_reason'] ?? ''));
            });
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

    private function pendingTable(Table $table): Table
    {
        return $table
            ->query(
                $this->scopedCandidates()
                    ->with(['nurse.grade'])
                    ->pending()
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
                TextColumn::make('ic_no')
                    ->label(Labels::titleCase('No. KP'))
                    ->formatStateUsing(fn (?string $state, DeathCandidate $record): string => AccessScope::maskIc($state, auth()->user(), $record->nurse))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('source')
                    ->label(Labels::titleCase('Sumber'))
                    ->formatStateUsing(fn (?string $state): string => Labels::deathSource($state))
                    ->badge()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('died_on')
                    ->label(Labels::titleCase('Tarikh meninggal'))
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('name_warning')
                    ->label(Labels::titleCase('Amaran nama'))
                    ->state(fn (DeathCandidate $record): string => $record->nameDiffers() ? 'Nama tidak sepadan' : '-')
                    ->badge()
                    ->color(fn (DeathCandidate $record): string => $record->nameDiffers() ? 'warning' : 'gray')
                    ->toggleable(),
                TextColumn::make('notes')
                    ->label(Labels::titleCase('Keterangan'))
                    ->placeholder('-')
                    ->searchable()
                    ->wrap()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('source')
                    ->label(Labels::titleCase('Sumber'))
                    ->options([
                        DeathCandidate::SOURCE_JPN => Labels::deathSource(DeathCandidate::SOURCE_JPN),
                        DeathCandidate::SOURCE_IMPORT => Labels::deathSource(DeathCandidate::SOURCE_IMPORT),
                        DeathCandidate::SOURCE_MANUAL => Labels::deathSource(DeathCandidate::SOURCE_MANUAL),
                    ]),
                $this->diedOnFilter(),
                TernaryFilter::make('name_warning')
                    ->label(Labels::titleCase('Amaran nama'))
                    ->trueLabel('Ya')
                    ->falseLabel('Tidak')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->nameWarning(true),
                        false: fn (Builder $query): Builder => $query->nameWarning(false),
                    ),
            ])
            ->recordActions([
                Action::make('sahkan')
                    ->label(Labels::titleCase('Sahkan'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (): bool => $this->canManage())
                    ->authorize(fn (): bool => $this->canManage())
                    ->modalHeading(Labels::titleCase('Sahkan kematian'))
                    ->modalContent(fn (DeathCandidate $record): View => view('filament.pages.death-candidate-review', [
                        'candidate' => $record->loadMissing(['nurse.grade']),
                    ]))
                    ->modalSubmitActionLabel(Labels::titleCase('Sahkan'))
                    ->action(function (DeathCandidate $record): void {
                        ReviewDeathCandidate::confirm($record, auth()->user());
                        $this->resetTable();

                        Notification::make()
                            ->title('Kematian disahkan.')
                            ->success()
                            ->send();
                    }),
                Action::make('tolak')
                    ->label(Labels::titleCase('Tolak'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManage())
                    ->authorize(fn (): bool => $this->canManage())
                    ->schema([
                        Textarea::make('reject_reason')
                            ->label(Labels::titleCase('Sebab tolak'))
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (DeathCandidate $record, array $data): void {
                        ReviewDeathCandidate::reject($record, auth()->user(), (string) $data['reject_reason']);
                        $this->resetTable();

                        Notification::make()
                            ->title('Calon kematian ditolak.')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('sahkanPukal')
                    ->label(Labels::titleCase('Sahkan pukal'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (): bool => $this->canManage())
                    ->authorize(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalHeading(Labels::titleCase('Sahkan pukal'))
                    ->modalDescription('Rekod yang dipilih akan ditanda meninggal dunia, APC/RON/TPC diluputkan, dan akaun dinyahaktif.')
                    ->action(function (SupportCollection $records): void {
                        $confirmed = ReviewDeathCandidate::confirmMany($records, auth()->user());
                        $this->resetTable();

                        Notification::make()
                            ->title($confirmed.' rekod kematian disahkan.')
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('died_on', 'desc')
            ->emptyStateHeading('Tiada rekod menunggu pengesahan.');
    }

    private function confirmedTable(Table $table): Table
    {
        return $table
            ->query(
                $this->scopedNurses()
                    ->with('grade')
                    ->where('current_status', 'meninggal')
            )
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('name')
                    ->label(Labels::titleCase('Nama'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->toggleable(),
                TextColumn::make('ic_no')
                    ->label(Labels::titleCase('No. KP'))
                    ->formatStateUsing(fn (?string $state, Nurse $record): string => AccessScope::maskIc($state, auth()->user(), $record))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('grade.name')
                    ->label(Labels::titleCase('Gred jawatan'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('died_on')
                    ->label(Labels::titleCase('Tarikh meninggal'))
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('death_notes')
                    ->label(Labels::titleCase('Keterangan'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('grade_id')
                    ->label(Labels::titleCase('Gred jawatan'))
                    ->relationship('grade', 'name'),
                $this->diedOnFilter(),
            ])
            ->recordActions([
                Action::make('pilih')
                    ->label(Labels::titleCase('Pilih'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->action(function (Nurse $record): void {
                        $this->pilih($record->id);
                    }),
                Action::make('batalkanKematianRekod')
                    ->label(Labels::titleCase('Batalkan kematian'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManage())
                    ->authorize(fn (): bool => $this->canManage())
                    ->modalHeading(Labels::titleCase('Batalkan kematian'))
                    ->modalDescription('Status sebelumnya, APC/RON/TPC yang diluputkan kerana kematian, dan akaun log masuk akan dipulihkan.')
                    ->modalSubmitActionLabel(Labels::titleCase('Batalkan kematian'))
                    ->schema($this->cancelDeathForm())
                    ->action(function (Nurse $record, array $data): void {
                        $this->cancelDeath($record, (string) ($data['cancel_reason'] ?? ''));
                    }),
            ])
            ->recordAction('pilih')
            ->defaultSort('died_on', 'desc')
            ->emptyStateHeading('Tiada rekod meninggal dunia.');
    }

    private function diedOnFilter(): Filter
    {
        return Filter::make('died_on')
            ->label(Labels::titleCase('Tarikh meninggal'))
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
                        fn (Builder $query, string $date): Builder => $query->whereDate('died_on', '>=', $date),
                    )
                    ->when(
                        $data['hingga'] ?? null,
                        fn (Builder $query, string $date): Builder => $query->whereDate('died_on', '<=', $date),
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

    /**
     * @return array<int, Textarea>
     */
    private function cancelDeathForm(): array
    {
        return [
            Textarea::make('cancel_reason')
                ->label(Labels::titleCase('Sebab batal'))
                ->required()
                ->maxLength(1000),
        ];
    }

    private function cancelDeath(Nurse $nurse, string $reason): void
    {
        abort_unless($this->canManage(), 403);

        CancelNurseDeath::handle($nurse, auth()->user(), $reason);

        if ((int) $this->selectedNurseId === (int) $nurse->id) {
            $this->setSemula();
        }

        $this->resetTable();

        Notification::make()
            ->title('Rekod kematian dibatalkan.')
            ->success()
            ->send();
    }

    private function selectNurse(int $nurseId): void
    {
        $nurse = $this->scopedNurses()->with(['grade', 'ward'])->whereKey($nurseId)->first();

        abort_unless($nurse, 404);

        $this->selectedNurseId = $nurse->id;
        $this->icNo = (string) $nurse->ic_no;
        $this->diedOn = $nurse->died_on?->toDateString();
        $this->deathNotes = $nurse->death_notes;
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

    /**
     * Death candidates whose matched nurse is in the user's region; a national user also sees unmatched candidates.
     */
    private function scopedCandidates(): Builder
    {
        $user = auth()->user();
        $query = DeathCandidate::query();

        if ($user?->regionLevel() === 'kebangsaan') {
            return $query;
        }

        return $query->whereHas('nurse', fn (Builder $nurse): Builder => AccessScope::nurses($nurse, $user));
    }
}
