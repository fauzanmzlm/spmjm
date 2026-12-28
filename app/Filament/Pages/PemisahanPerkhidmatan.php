<?php

namespace App\Filament\Pages;

use App\Models\Nurse;
use App\Models\NurseSeparation;
use App\Support\AccessScope;
use App\Support\CancelNurseSeparation;
use App\Support\Labels;
use App\Support\NurseStatusCatalog;
use App\Support\RecordNurseSeparation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class PemisahanPerkhidmatan extends Page implements HasTable
{
    use InteractsWithTable;

    public const SEARCH_LIMIT = 50;

    protected static ?string $slug = 'pemisahan-perkhidmatan';

    protected string $view = 'filament.pages.pemisahan-perkhidmatan';

    protected static ?string $navigationLabel = 'Pemisahan Perkhidmatan';

    protected static ?string $title = 'Pemisahan Perkhidmatan';

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowRightStartOnRectangle;

    protected static ?int $navigationSort = 8;

    public static function canAccess(): bool
    {
        return AccessScope::canViewWorkforceMovements(auth()->user());
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Persaraan, letak jawatan dan buang kerja untuk reten BKJ-BOR-AHK 1 dan Gain & Lost. Kematian direkod di halaman Meninggal Dunia. Skop: '
            .auth()->user()?->regionLabel().'.';
    }

    public function canManage(): bool
    {
        return AccessScope::canManageRecords(auth()->user());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rekodPemisahan')
                ->label(Labels::titleCase('Rekod pemisahan'))
                ->icon(Heroicon::OutlinedPlus)
                ->visible(fn (): bool => $this->canManage())
                ->authorize(fn (): bool => $this->canManage())
                ->modalHeading(Labels::titleCase('Rekod pemisahan perkhidmatan'))
                ->modalDescription('Jururawat akan ditandakan tidak aktif. Akaunnya dihadkan kepada profil dan permohonan sendiri.')
                ->schema([
                    Select::make('nurse_id')
                        ->label(Labels::titleCase('Jururawat'))
                        ->searchable()
                        ->required()
                        ->getSearchResultsUsing(fn (string $search): array => $this->searchNurses($search))
                        ->getOptionLabelUsing(fn (mixed $value): ?string => $this->eligibleNurses()->whereKey($value)->first()?->name),
                    Select::make('reason')
                        ->label(Labels::titleCase('Sebab'))
                        ->options(NurseSeparation::REASONS)
                        ->required(),
                    DatePicker::make('effective_on')
                        ->label(Labels::titleCase('Tarikh berkuat kuasa'))
                        ->default(now()->toDateString())
                        ->maxDate(now())
                        ->required(),
                    Textarea::make('notes')
                        ->label(Labels::titleCase('Catatan'))
                        ->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    $nurse = $this->eligibleNurses()->whereKey($data['nurse_id'] ?? 0)->firstOrFail();

                    RecordNurseSeparation::handle($nurse, auth()->user(), (string) $data['reason'], (string) $data['effective_on'], $data['notes'] ?? null);

                    $this->resetTable();

                    Notification::make()->title('Pemisahan '.$nurse->name.' direkod.')->success()->send();
                }),
        ];
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->query(
                NurseSeparation::query()
                    ->with(['nurse', 'grade', 'facility', 'recorder'])
                    ->whereHas('nurse', fn (Builder $nurse): Builder => AccessScope::nurses($nurse, auth()->user()))
            )
            ->columns([
                TextColumn::make('nurse.name')
                    ->label(Labels::titleCase('Nama'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('nurse.staff_no')
                    ->label(Labels::titleCase('No. Pekerja'))
                    ->searchable(),
                TextColumn::make('grade.name')
                    ->label(Labels::titleCase('Gred'))
                    ->placeholder('-'),
                TextColumn::make('facility.name')
                    ->label(Labels::titleCase('Tempat bertugas'))
                    ->placeholder('-')
                    ->wrap(),
                TextColumn::make('reason')
                    ->label(Labels::titleCase('Sebab'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => NurseSeparation::REASONS[$state] ?? $state),
                TextColumn::make('effective_on')
                    ->label(Labels::titleCase('Tarikh berkuat kuasa'))
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('recorder.name')
                    ->label(Labels::titleCase('Direkod oleh'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('reason')
                    ->label(Labels::titleCase('Sebab'))
                    ->options(NurseSeparation::REASONS),
                Filter::make('effective_on')
                    ->label(Labels::titleCase('Tarikh berkuat kuasa'))
                    ->schema([
                        DatePicker::make('dari')->label(Labels::titleCase('Dari')),
                        DatePicker::make('hingga')->label(Labels::titleCase('Hingga')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['dari'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('effective_on', '>=', $date))
                        ->when($data['hingga'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('effective_on', '<=', $date))),
            ])
            ->recordActions([
                Action::make('batal')
                    ->label(Labels::titleCase('Batal'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (): bool => $this->canManage())
                    ->authorize(fn (): bool => $this->canManage())
                    ->modalHeading(Labels::titleCase('Batal pemisahan'))
                    ->modalDescription('Status dan peranan akaun jururawat sebelum ini akan dipulihkan.')
                    ->schema([
                        Textarea::make('cancel_reason')
                            ->label(Labels::titleCase('Sebab batal'))
                            ->required()
                            ->maxLength(1000),
                    ])
                    ->action(function (NurseSeparation $record, array $data): void {
                        CancelNurseSeparation::handle($record, auth()->user(), (string) ($data['cancel_reason'] ?? ''));

                        $this->resetTable();

                        Notification::make()->title('Pemisahan dibatalkan.')->success()->send();
                    }),
            ])
            ->defaultSort('effective_on', 'desc')
            ->emptyStateHeading('Tiada rekod pemisahan.');
    }

    /**
     * Nurses in the user's region who are still in service and may be separated.
     */
    private function eligibleNurses(): Builder
    {
        return AccessScope::nurses(Nurse::query(), auth()->user())
            ->whereIn('current_status', NurseStatusCatalog::separationEligibleCodes())
            ->whereDoesntHave('separation');
    }

    /**
     * @return array<int, string>
     */
    private function searchNurses(string $search): array
    {
        $search = trim($search);

        return $this->eligibleNurses()
            ->where(fn (Builder $query): Builder => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('staff_no', 'like', "%{$search}%")
                ->orWhere('ic_no', 'like', "%{$search}%"))
            ->orderBy('name')
            ->limit(self::SEARCH_LIMIT)
            ->get(['id', 'name', 'staff_no'])
            ->mapWithKeys(fn (Nurse $nurse): array => [$nurse->id => "{$nurse->name} ({$nurse->staff_no})"])
            ->all();
    }
}
