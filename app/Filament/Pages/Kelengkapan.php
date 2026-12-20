<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Nurses\NurseResource;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Completeness;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class Kelengkapan extends Page
{
    protected string $view = 'filament.pages.kelengkapan';

    protected static ?string $navigationLabel = 'Dokumen & Pematuhan';

    protected static ?string $title = 'Dokumen & Pematuhan';

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 3;

    public ?int $nurse = null;

    public string $status = 'semua';

    public static function canAccess(): bool
    {
        return auth()->user()?->isRole('nurse', 'matron', 'hr', 'auditor', 'admin') ?? false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return ! auth()->user()?->isRole('nurse');
    }

    public function mount(): void
    {
        $requestedNurseId = request()->integer('nurse');
        $this->nurse = $requestedNurseId ?: auth()->user()?->nurse_id;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Pantau kelengkapan dokumen wajib dan lesen sah bagi setiap jururawat.';
    }

    public function setStatus(string $status): void
    {
        if (! in_array($status, ['semua', 'tidak-lengkap', 'lengkap'], true)) {
            return;
        }

        $this->status = $status;
    }

    /**
     * @return array{total: int, lengkap: int, tidak_lengkap: int, purata: int}
     */
    public function getSummary(): array
    {
        $rows = $this->allRows();
        $total = count($rows);
        $lengkap = count(array_filter($rows, fn (array $row): bool => $row['score'] === 100));

        return [
            'total' => $total,
            'lengkap' => $lengkap,
            'tidak_lengkap' => $total - $lengkap,
            'purata' => $total === 0 ? 0 : (int) round(array_sum(array_column($rows, 'score')) / $total),
        ];
    }

    /**
     * @return list<array{id: int, name: string, staff_no: string, ward: string|null, score: int, missing: list<string>, url: string}>
     */
    public function getRows(): array
    {
        $rows = $this->allRows();

        $filtered = match ($this->status) {
            'tidak-lengkap' => array_filter($rows, fn (array $row): bool => $row['score'] < 100),
            'lengkap' => array_filter($rows, fn (array $row): bool => $row['score'] === 100),
            default => $rows,
        };

        return array_values($filtered);
    }

    /**
     * @return list<array{id: int, name: string, staff_no: string, ward: string|null, score: int, missing: list<string>, url: string}>
     */
    private function allRows(): array
    {
        $query = AccessScope::nurses(
            Nurse::query()->with(['documents.documentType', 'licenses.licenseType', 'ward', 'grade']),
            auth()->user(),
        );

        if ($this->nurse) {
            $query->whereKey($this->nurse);
        }

        return $query
            ->orderBy('completeness_score')
            ->orderBy('name')
            ->get()
            ->map(fn (Nurse $nurse): array => [
                'id' => $nurse->id,
                'name' => $nurse->name,
                'staff_no' => $nurse->staff_no,
                'ward' => $nurse->ward?->name,
                'score' => $nurse->completeness_score,
                'missing' => Completeness::missing($nurse),
                'url' => NurseResource::getUrl('view', ['record' => $nurse]),
            ])
            ->all();
    }
}
