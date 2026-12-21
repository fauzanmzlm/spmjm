<?php

namespace App\Filament\Widgets;

use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Labels;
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

        return [
            'datasets' => [
                [
                    'label' => 'Jururawat',
                    'data' => [
                        $nurses->where('current_status', 'aktif')->count(),
                        $nurses->where('current_status', 'tidak_aktif')->count(),
                        $nurses->where('current_status', 'digantung')->count(),
                        $nurses->where('current_status', 'meninggal')->count(),
                    ],
                    'backgroundColor' => ['#16a34a', '#94a3b8', '#dc2626', '#6b7280'],
                ],
            ],
            'labels' => ['Aktif', 'Tidak aktif', 'Digantung', 'Meninggal Dunia'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
