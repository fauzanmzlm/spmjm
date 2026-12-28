<?php

namespace App\Filament\Pages;

use App\Models\Facility;
use App\Models\State;
use App\Support\AccessScope;
use App\Support\EstablishmentStatistics;
use App\Support\NursingStatistics;
use App\Support\SpmjmMenu;
use App\Support\WorkforceMovementStatistics;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class Statistik extends Page
{
    public const AHK6_ROW_LIMIT = 200;

    /**
     * Reports built from warrant posts, hidden from users who may not see them.
     *
     * @var list<string>
     */
    public const ESTABLISHMENT_REPORTS = ['ahk2', 'ahk3', 'ahk4'];

    /**
     * @var array<string, string>
     */
    public const REPORTS = [
        'ringkasan' => 'Ringkasan',
        'ahk1' => 'AHK 1 · Persaraan & Pemisahan',
        'ahk2' => 'AHK 2 · Perjawatan Mengikut Gred',
        'ahk3' => 'AHK 3 · Perjawatan Mengikut Fasiliti',
        'ahk4' => 'AHK 4 · Jawatan U41/U42',
        'ahk5' => 'AHK 5 · Jantina, Bangsa & Umur',
        'ahk7' => 'AHK 7 · Pos Basik',
        'ahk13' => 'AHK 13 · Ijazah & Pascasiswazah',
        'ahk6' => 'AHK 6 · Senarai Kelayakan',
        'gainlost' => 'Gain & Lost',
    ];

    /**
     * Reports of staff movements within one month, which show the month filter.
     *
     * @var list<string>
     */
    public const MONTHLY_REPORTS = ['ahk1', 'gainlost'];

    protected string $view = 'filament.pages.statistik';

    protected static ?string $slug = 'statistik';

    protected static ?string $navigationLabel = 'Statistik';

    protected static ?string $title = 'Statistik Kejururawatan';

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 6;

    public string $report = 'ringkasan';

    public ?int $stateId = null;

    public ?string $sector = null;

    public ?int $facilityId = null;

    private ?NursingStatistics $statistics = null;

    private ?EstablishmentStatistics $establishment = null;

    private ?WorkforceMovementStatistics $movements = null;

    /**
     * Reporting month of AHK 1 and Gain & Lost, as YYYY-MM.
     */
    public string $month = '';

    public static function canAccess(): bool
    {
        return SpmjmMenu::canSeeStaffModules(auth()->user());
    }

    public function mount(): void
    {
        $this->stateId = auth()->user()?->state_id;
        $this->month = now()->format('Y-m');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Dikira terus daripada rekod jururawat aktif pada '.now()->format('d.m.Y').'. Skop: '
            .auth()->user()?->regionLabel().'.';
    }

    public function setReport(string $report): void
    {
        if (array_key_exists($report, $this->getReports())) {
            $this->report = $report;
        }
    }

    public function updated(string $property): void
    {
        if ($property === 'stateId') {
            $this->facilityId = null;
        }

        if (! $this->canChooseState()) {
            $this->stateId = auth()->user()?->state_id;
        }

        $this->sector = array_key_exists((string) $this->sector, Facility::SECTORS) ? $this->sector : null;

        if ($this->facilityId && ! array_key_exists($this->facilityId, $this->getFacilityOptions())) {
            $this->facilityId = null;
        }

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month)) {
            $this->month = now()->format('Y-m');
        }

        $this->statistics = null;
        $this->establishment = null;
        $this->movements = null;
    }

    /**
     * Reports the user may open.
     *
     * @return array<string, string>
     */
    public function getReports(): array
    {
        $hidden = [
            ...(EstablishmentStatistics::canView(auth()->user()) ? [] : self::ESTABLISHMENT_REPORTS),
            ...(AccessScope::canViewWorkforceMovements(auth()->user()) ? [] : self::MONTHLY_REPORTS),
        ];

        return array_diff_key(self::REPORTS, array_flip($hidden));
    }

    public function canChooseState(): bool
    {
        return auth()->user()?->regionLevel() === 'kebangsaan';
    }

    /**
     * @return array<int, string>
     */
    public function getStateOptions(): array
    {
        return State::query()
            ->when(! $this->canChooseState(), fn (Builder $query): Builder => $query->whereKey(auth()->user()?->state_id))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Facilities the user may filter by: within their region and the chosen state.
     *
     * @return array<int, string>
     */
    public function getFacilityOptions(): array
    {
        $user = auth()->user();

        return Facility::query()
            ->kkm()
            ->when($user?->regionLevel() === 'fasiliti', fn (Builder $query): Builder => $query->whereKey(Facility::selfAndDescendantIds((int) $user->facility_id)))
            ->when($this->stateId, fn (Builder $query): Builder => $query->where('state_id', $this->stateId))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public function statistics(): NursingStatistics
    {
        return $this->statistics ??= new NursingStatistics(
            auth()->user(),
            $this->stateId,
            $this->sector,
            $this->facilityId,
        );
    }

    public function movements(): WorkforceMovementStatistics
    {
        return $this->movements ??= new WorkforceMovementStatistics(
            auth()->user(),
            $this->month,
            $this->stateId,
            $this->sector,
            $this->facilityId,
        );
    }

    public function monthLabel(): string
    {
        return Carbon::createFromFormat('!Y-m', $this->month)->locale('ms')->translatedFormat('F Y');
    }

    public function establishment(): EstablishmentStatistics
    {
        return $this->establishment ??= new EstablishmentStatistics(
            auth()->user(),
            $this->stateId,
            $this->sector,
            $this->facilityId,
        );
    }
}
