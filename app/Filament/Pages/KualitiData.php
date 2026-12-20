<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Facilities\FacilityResource;
use App\Filament\Resources\Nurses\NurseResource;
use App\Models\Facility;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\SpmjmMenu;
use App\Support\StatisticsDataQuality;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class KualitiData extends Page
{
    public const ROW_LIMIT = 200;

    protected string $view = 'filament.pages.kualiti-data';

    protected static ?string $slug = 'kualiti-data';

    protected static ?string $navigationLabel = 'Kualiti Data';

    protected static ?string $title = 'Kualiti Data Statistik';

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?int $navigationSort = 8;

    public string $issue = 'semua';

    public static function canAccess(): bool
    {
        return SpmjmMenu::canSeeStaffModules(auth()->user());
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Rekod jururawat aktif dan fasiliti yang perlu dibetulkan supaya statistik reten AHK tepat. Skop: '
            .auth()->user()?->regionLabel().'.';
    }

    public function setIssue(string $issue): void
    {
        if ($issue !== 'semua' && ! array_key_exists($issue, StatisticsDataQuality::ISSUES)) {
            return;
        }

        $this->issue = $issue;
    }

    /**
     * @return array{active: int, with_issues: int, issues: array<string, int>}
     */
    public function getSummary(): array
    {
        return StatisticsDataQuality::summary(auth()->user());
    }

    /**
     * @return array{rows: list<array{name: string, staff_no: string, facility: string|null, issues: list<string>, url: string}>, total: int}
     */
    public function getNurseRows(): array
    {
        $query = StatisticsDataQuality::activeNurses(auth()->user());

        $query = $this->issue === 'semua'
            ? StatisticsDataQuality::applyAnyIssue($query)
            : StatisticsDataQuality::applyIssue($query, $this->issue);

        $total = (clone $query)->count();

        $nurses = $query->with('facility')
            ->orderBy('name')
            ->limit(self::ROW_LIMIT)
            ->get();

        $issuesByNurse = StatisticsDataQuality::issuesFor($nurses->modelKeys());

        return [
            'total' => $total,
            'rows' => $nurses
                ->map(fn (Nurse $nurse): array => [
                    'name' => $nurse->name,
                    'staff_no' => $nurse->staff_no,
                    'facility' => $nurse->facility?->name,
                    'issues' => array_map(
                        fn (string $issue): string => StatisticsDataQuality::ISSUES[$issue],
                        $issuesByNurse[$nurse->id] ?? [],
                    ),
                    'url' => NurseResource::getUrl('view', ['record' => $nurse]),
                ])
                ->all(),
        ];
    }

    /**
     * @return list<array{code: string, name: string, missing: list<string>, url: string|null}>
     */
    public function getFacilityRows(): array
    {
        $canEdit = AccessScope::canManageSettings(auth()->user());

        return StatisticsDataQuality::incompleteFacilities(auth()->user())
            ->orderBy('name')
            ->get()
            ->map(fn (Facility $facility): array => [
                'code' => $facility->code,
                'name' => $facility->name,
                'missing' => array_values(array_filter([
                    blank($facility->state_id) ? 'Negeri' : null,
                    blank($facility->type) ? 'Jenis' : null,
                    blank($facility->sector) ? 'Sektor' : null,
                ])),
                'url' => $canEdit ? FacilityResource::getUrl('edit', ['record' => $facility]) : null,
            ])
            ->all();
    }
}
