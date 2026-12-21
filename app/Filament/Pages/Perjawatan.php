<?php

namespace App\Filament\Pages;

use App\Models\Establishment;
use App\Models\EstablishmentLine;
use App\Models\Facility;
use App\Models\State;
use App\Support\AccessScope;
use App\Support\AuditLogger;
use App\Support\EstablishmentStatistics;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class Perjawatan extends Page
{
    public const MAX_POSTS = 99999;

    protected string $view = 'filament.pages.perjawatan';

    protected static ?string $slug = 'perjawatan';

    protected static ?string $navigationLabel = 'Perjawatan';

    protected static ?string $title = 'Perjawatan (Waran Jawatan)';

    protected static string|\UnitEnum|null $navigationGroup = 'Profiling';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 7;

    public ?int $stateId = null;

    public ?int $facilityId = null;

    /**
     * Posts being edited, keyed by establishment line ID.
     *
     * @var array<int, int|string|null>
     */
    public array $posts = [];

    public static function canAccess(): bool
    {
        return EstablishmentStatistics::canView(auth()->user());
    }

    public function mount(): void
    {
        $user = auth()->user();
        $this->stateId = $user?->state_id;
        $this->facilityId = $user?->regionLevel() === 'fasiliti' ? $user->facility_id : null;
        $this->loadPosts();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Bilangan jawatan diwaran bagi setiap barisan jawatan. Isi dikira terus daripada jururawat aktif. Skop: '
            .auth()->user()?->regionLabel().'.';
    }

    public function updatedStateId(): void
    {
        if (! $this->canChooseState()) {
            $this->stateId = auth()->user()?->state_id;
        }

        $this->facilityId = null;
        $this->loadPosts();
    }

    public function updatedFacilityId(): void
    {
        $this->loadPosts();
    }

    public function canChooseState(): bool
    {
        return auth()->user()?->regionLevel() === 'kebangsaan';
    }

    public function canEdit(): bool
    {
        return AccessScope::canManageRecords(auth()->user()) && $this->facility() !== null;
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
     * Facilities within the user's region and the chosen state, labelled with their type.
     *
     * @return array<int, string>
     */
    public function getFacilityOptions(): array
    {
        return (new EstablishmentStatistics(auth()->user(), $this->stateId))
            ->facilityQuery()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Facility $facility): array => [
                $facility->id => $facility->name.($facility->type ? ' · '.Facility::typeLabel($facility->type) : ''),
            ])
            ->all();
    }

    public function facility(): ?Facility
    {
        if (! $this->facilityId || ! array_key_exists($this->facilityId, $this->getFacilityOptions())) {
            return null;
        }

        return Facility::query()->find($this->facilityId);
    }

    /**
     * Post lines grouped by staff category with posts here, posts at sub-facilities, filled posts and vacancies.
     *
     * @return list<array{label: string, lines: list<array{id: int, name: string, grades: string, sub: int, filled: int}>}>
     */
    public function getGroups(): array
    {
        $facility = $this->facility();
        $totals = $facility ? EstablishmentStatistics::forFacility($facility, auth()->user()) : [];
        $lines = EstablishmentLine::query()->where('is_active', true)->with('grades')->orderBy('sort_order')->get();
        $groups = [];

        foreach (EstablishmentLine::CATEGORIES as $category => $label) {
            $categoryLines = $lines->where('category', $category);

            if ($categoryLines->isEmpty()) {
                continue;
            }

            $groups[] = [
                'label' => $label,
                'lines' => $categoryLines
                    ->map(fn (EstablishmentLine $line): array => [
                        'id' => $line->id,
                        'name' => $line->name,
                        'grades' => $line->grades->pluck('name')->join(', '),
                        'sub' => $totals[$line->id]['sub'] ?? 0,
                        'filled' => $totals[$line->id]['filled'] ?? 0,
                    ])
                    ->values()
                    ->all(),
            ];
        }

        return $groups;
    }

    public function save(): void
    {
        abort_unless($this->canEdit(), 403);

        $lineIds = EstablishmentLine::query()->where('is_active', true)->pluck('id')->all();
        $this->posts = array_intersect_key($this->posts, array_flip($lineIds));

        $this->validate(
            ['posts.*' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_POSTS]],
            attributes: ['posts.*' => 'bilangan jawatan'],
        );

        $facility = $this->facility();
        $current = Establishment::query()->where('facility_id', $facility->id)->pluck('posts', 'establishment_line_id')->all();
        $changes = [];

        DB::transaction(function () use ($facility, $current, &$changes): void {
            foreach ($this->posts as $lineId => $value) {
                $posts = (int) ($value ?? 0);

                if ($posts === (int) ($current[$lineId] ?? 0)) {
                    continue;
                }

                Establishment::query()->updateOrCreate(
                    ['facility_id' => $facility->id, 'establishment_line_id' => $lineId],
                    ['posts' => $posts, 'updated_by' => auth()->id()],
                );

                $changes[$lineId] = ['from' => (int) ($current[$lineId] ?? 0), 'to' => $posts];
            }
        });

        if ($changes !== []) {
            AuditLogger::log('update', $facility, meta: ['establishments' => $changes]);
        }

        $this->loadPosts();

        Notification::make()
            ->title($changes === [] ? 'Tiada perubahan.' : 'Perjawatan '.$facility->name.' disimpan.')
            ->success()
            ->send();
    }

    private function loadPosts(): void
    {
        $facility = $this->facility();

        if (! $facility) {
            $this->facilityId = null;
            $this->posts = [];

            return;
        }

        $saved = Establishment::query()->where('facility_id', $facility->id)->pluck('posts', 'establishment_line_id')->all();

        $this->posts = EstablishmentLine::query()
            ->where('is_active', true)
            ->pluck('id')
            ->mapWithKeys(fn (int $lineId): array => [$lineId => (int) ($saved[$lineId] ?? 0)])
            ->all();
    }
}
