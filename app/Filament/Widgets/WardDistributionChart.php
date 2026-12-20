<?php

namespace App\Filament\Widgets;

use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

class WardDistributionChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected static ?bool $isLazyLoaded = false;

    public function getHeading(): string|Htmlable|null
    {
        return Labels::titleCase('Taburan wad');
    }

    protected ?string $emptyStateHeading = 'Tiada taburan wad';

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return ! auth()->user()?->isRole('nurse');
    }

    protected function getData(): array
    {
        $counts = AccessScope::nurses(Nurse::query()->with('ward'), auth()->user())
            ->get()
            ->groupBy(fn (Nurse $nurse): string => $nurse->ward?->name ?? 'Tiada wad')
            ->map->count()
            ->sortKeys();

        if ($counts->isEmpty()) {
            return [];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jururawat',
                    'data' => $counts->values()->all(),
                    'backgroundColor' => '#2563eb',
                ],
            ],
            'labels' => $counts->keys()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}
