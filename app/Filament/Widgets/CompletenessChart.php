<?php

namespace App\Filament\Widgets;

use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

class CompletenessChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected static ?bool $isLazyLoaded = false;

    public function getHeading(): string|Htmlable|null
    {
        return Labels::titleCase('Kelengkapan profil');
    }

    protected ?string $emptyStateHeading = 'Tiada rekod kelengkapan';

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

        $complete = $nurses->where('completeness_score', 100)->count();

        return [
            'datasets' => [
                [
                    'label' => 'Jururawat',
                    'data' => [
                        $complete,
                        $nurses->count() - $complete,
                    ],
                    'backgroundColor' => ['#16a34a', '#d97706'],
                ],
            ],
            'labels' => ['Lengkap', 'Tidak lengkap'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
