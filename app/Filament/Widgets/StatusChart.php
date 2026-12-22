<?php

namespace App\Filament\Widgets;

use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\NurseStatusCatalog;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

class StatusChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static ?bool $isLazyLoaded = false;

    public function getHeading(): string|Htmlable|null
    {
        return Labels::titleCase('Status semasa');
    }

    protected ?string $emptyStateHeading = 'Tiada rekod status';

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return ! auth()->user()?->isRole('nurse');
    }

    protected function getData(): array
    {
        $nurses = AccessScope::nurses(Nurse::query(), auth()->user())->get();

        if ($nurses->isEmpty()) {
            return [];
        }

        $statuses = NurseStatusCatalog::ordered();
        $colors = [
            NurseStatusCatalog::AKTIF => '#16a34a',
            NurseStatusCatalog::TIDAK_AKTIF => '#94a3b8',
            NurseStatusCatalog::DIGANTUNG => '#dc2626',
            NurseStatusCatalog::MENINGGAL => '#6b7280',
            NurseStatusCatalog::TATATERTIB => '#d97706',
            NurseStatusCatalog::BERSARA_WAJIB => '#7c3aed',
            NurseStatusCatalog::DISENARAI_HITAM => '#111827',
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Jururawat',
                    'data' => array_map(
                        fn (array $status): int => $nurses->where('current_status', $status['code'])->count(),
                        $statuses,
                    ),
                    'backgroundColor' => array_map(
                        fn (array $status): string => $colors[$status['code']] ?? '#64748b',
                        $statuses,
                    ),
                ],
            ],
            'labels' => array_column($statuses, 'name'),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
