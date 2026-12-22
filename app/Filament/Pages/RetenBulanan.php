<?php

namespace App\Filament\Pages;

use App\Models\State;
use App\Models\StatisticsReturn;
use App\Support\Labels;
use App\Support\MonthlyReturnWorkbook;
use App\Support\MonthlyReturnWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RetenBulanan extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'reten-bulanan';

    protected string $view = 'filament.pages.reten-bulanan';

    protected static ?string $navigationLabel = 'Reten Bulanan';

    protected static ?string $title = 'Reten Bulanan AHK';

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?int $navigationSort = 7;

    /**
     * Reporting month, as YYYY-MM.
     */
    public string $month = '';

    /**
     * Returns of the chosen month keyed by state ID.
     *
     * @var Collection<int, StatisticsReturn>|null
     */
    private ?Collection $returns = null;

    public static function canAccess(): bool
    {
        return MonthlyReturnWorkflow::canView(auth()->user());
    }

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Reten BKJ-BOR-AHK dijana terus daripada sistem, disahkan oleh pegawai kedua JKN dan dihantar ke KKM. Skop: '
            .auth()->user()?->regionLabel().'.';
    }

    public function updatedMonth(): void
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month) || $this->month > now()->format('Y-m')) {
            $this->month = now()->format('Y-m');
        }

        $this->returns = null;
        $this->resetTable();
    }

    public function monthLabel(): string
    {
        return Carbon::createFromFormat('!Y-m', $this->month)->locale('ms')->translatedFormat('F Y');
    }

    public function isNational(): bool
    {
        return auth()->user()?->regionLevel() === 'kebangsaan';
    }

    /**
     * Current workflow step for a state officer, or null when states can sit at different statuses.
     */
    public function activeWorkflowStep(): ?int
    {
        $user = auth()->user();

        if ($user === null || $this->isNational() || $user->state_id === null) {
            return null;
        }

        return match ($this->returnFor((int) $user->state_id)?->status) {
            StatisticsReturn::STATUS_DRAFT => 2,
            StatisticsReturn::STATUS_SUBMITTED => 3,
            default => 1,
        };
    }

    /**
     * Number of states in scope per status for the chosen month, with not-yet-generated states under null.
     *
     * @return array{states: int, belum: int, draf: int, dihantar: int, dikembalikan: int}
     */
    public function progress(): array
    {
        $states = $this->states()->pluck('id');
        $counts = ['states' => $states->count(), 'belum' => 0] + array_fill_keys(array_keys(StatisticsReturn::STATUSES), 0);

        foreach ($states as $stateId) {
            $status = $this->returnFor($stateId)?->status;
            $counts[$status ?? 'belum']++;
        }

        return $counts;
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->query($this->states())
            ->columns([
                TextColumn::make('name')
                    ->label(Labels::titleCase('Negeri'))
                    ->weight('bold'),
                TextColumn::make('status')
                    ->label(Labels::titleCase('Status'))
                    ->badge()
                    ->state(fn (State $record): string => $this->returnFor($record->id)?->statusLabel() ?? 'Belum dijana')
                    ->color(fn (State $record): string => match ($this->returnFor($record->id)?->status) {
                        StatisticsReturn::STATUS_SUBMITTED => 'success',
                        StatisticsReturn::STATUS_DRAFT => 'warning',
                        StatisticsReturn::STATUS_RETURNED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('prepared')
                    ->label(Labels::titleCase('Disediakan oleh'))
                    ->state(fn (State $record): ?string => $this->returnFor($record->id)?->preparer?->name)
                    ->description(fn (State $record): ?string => $this->returnFor($record->id)?->generated_at?->format('d.m.Y H:i'))
                    ->placeholder('-'),
                TextColumn::make('submitted')
                    ->label(Labels::titleCase('Disahkan oleh'))
                    ->state(fn (State $record): ?string => $this->returnFor($record->id)?->submitter?->name)
                    ->description(fn (State $record): ?string => $this->returnFor($record->id)?->submitted_at?->format('d.m.Y H:i'))
                    ->placeholder('-'),
                TextColumn::make('remarks')
                    ->label(Labels::titleCase('Catatan KKM'))
                    ->state(fn (State $record): ?string => $this->returnFor($record->id)?->return_remarks)
                    ->placeholder('-')
                    ->wrap(),
            ])
            ->recordActions([
                $this->prepareAction(),
                $this->submitAction(),
                $this->sendBackAction(),
                $this->downloadAction(),
            ])
            ->paginated(false)
            ->emptyStateHeading('Tiada negeri dalam skop anda.');
    }

    private function prepareAction(): Action
    {
        $allowed = fn (State $record): bool => MonthlyReturnWorkflow::canPrepare(auth()->user(), $record, $this->month, $this->returnFor($record->id));

        return Action::make('jana')
            ->label(fn (State $record): string => Labels::titleCase($this->returnFor($record->id) ? 'Jana semula' : 'Jana reten'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->visible($allowed)
            ->authorize($allowed)
            ->requiresConfirmation()
            ->modalHeading(fn (): string => 'Jana reten '.$this->monthLabel())
            ->modalDescription('Kiraan semasa semua borang AHK akan dibekukan sebagai draf. Pegawai lain JKN perlu mengesahkan sebelum dihantar ke KKM.')
            ->action(function (State $record): void {
                MonthlyReturnWorkflow::prepare(auth()->user(), $record, $this->month);
                $this->returns = null;

                Notification::make()->title('Draf reten '.$record->name.' dijana.')->success()->send();
            });
    }

    private function submitAction(): Action
    {
        $allowed = fn (State $record): bool => ($return = $this->returnFor($record->id)) !== null
            && MonthlyReturnWorkflow::canSubmit(auth()->user(), $return);

        return Action::make('sahkan')
            ->label(Labels::titleCase('Sahkan & hantar'))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible($allowed)
            ->authorize($allowed)
            ->requiresConfirmation()
            ->modalHeading(fn (): string => 'Sahkan reten '.$this->monthLabel())
            ->modalDescription('Saya telah menyemak draf ini. Selepas dihantar, reten dikunci dan hanya KKM boleh mengembalikannya untuk pembetulan.')
            ->action(function (State $record): void {
                MonthlyReturnWorkflow::submit(auth()->user(), $this->returnFor($record->id));
                $this->returns = null;

                Notification::make()->title('Reten '.$record->name.' dihantar ke KKM.')->success()->send();
            });
    }

    private function sendBackAction(): Action
    {
        $allowed = fn (State $record): bool => ($return = $this->returnFor($record->id)) !== null
            && MonthlyReturnWorkflow::canSendBack(auth()->user(), $return);

        return Action::make('kembalikan')
            ->label(Labels::titleCase('Kembalikan'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->visible($allowed)
            ->authorize($allowed)
            ->modalHeading(fn (State $record): string => 'Kembalikan reten '.$record->name)
            ->schema([
                Textarea::make('return_remarks')
                    ->label(Labels::titleCase('Sebab dikembalikan'))
                    ->required()
                    ->maxLength(1000),
            ])
            ->action(function (State $record, array $data): void {
                MonthlyReturnWorkflow::sendBack(auth()->user(), $this->returnFor($record->id), (string) ($data['return_remarks'] ?? ''));
                $this->returns = null;

                Notification::make()->title('Reten '.$record->name.' dikembalikan kepada JKN.')->success()->send();
            });
    }

    private function downloadAction(): Action
    {
        $allowed = fn (State $record): bool => ($return = $this->returnFor($record->id)) !== null
            && MonthlyReturnWorkflow::canDownload(auth()->user(), $return);

        return Action::make('muatTurun')
            ->label(Labels::titleCase('Excel'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible($allowed)
            ->authorize($allowed)
            ->action(function (State $record): BinaryFileResponse {
                $return = $this->returnFor($record->id)->loadMissing(['state', 'preparer', 'submitter']);
                $path = tempnam(sys_get_temp_dir(), 'reten').'.xlsx';

                (new MonthlyReturnWorkbook($return))->write($path);

                return response()->download($path, MonthlyReturnWorkbook::fileName($return))->deleteFileAfterSend();
            });
    }

    /**
     * States the user may see: every state nationally, their own state otherwise.
     */
    private function states(): Builder
    {
        $user = auth()->user();

        return State::query()
            ->when($user?->regionLevel() !== 'kebangsaan', fn (Builder $query): Builder => $query->whereKey($user?->state_id ?? 0))
            ->orderBy('name');
    }

    private function returnFor(int $stateId): ?StatisticsReturn
    {
        $this->returns ??= StatisticsReturn::query()
            ->with(['preparer', 'submitter'])
            ->where('period', $this->month)
            ->get()
            ->keyBy('state_id');

        return $this->returns->get($stateId);
    }
}
