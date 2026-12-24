<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Nurses\NurseResource;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Completeness;
use App\Support\Labels;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class Kelengkapan extends Page implements HasTable
{
    use InteractsWithTable;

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
        $this->resetTable();
    }

    /**
     * @return array{total: int, lengkap: int, tidak_lengkap: int, purata: int}
     */
    public function getSummary(): array
    {
        $scores = $this->scopedNursesQuery()->pluck('completeness_score');
        $total = $scores->count();
        $lengkap = $scores->filter(fn (mixed $score): bool => (int) $score === 100)->count();

        return [
            'total' => $total,
            'lengkap' => $lengkap,
            'tidak_lengkap' => $total - $lengkap,
            'purata' => $total === 0 ? 0 : (int) round((float) $scores->avg()),
        ];
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->tableQuery())
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('name')
                    ->label(Labels::titleCase('Nama'))
                    ->searchable(['name', 'staff_no'])
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Nurse $record): string => $record->staff_no),
                TextColumn::make('ward.name')
                    ->label(Labels::titleCase('Wad'))
                    ->placeholder('Tiada wad')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('completeness_score')
                    ->label(Labels::titleCase('Kelengkapan'))
                    ->suffix('%')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(Labels::titleCase('Status'))
                    ->badge()
                    ->state(fn (Nurse $record): string => $record->completeness_score === 100
                        ? 'Lengkap'
                        : 'Tidak lengkap')
                    ->color(fn (Nurse $record): string => $record->completeness_score === 100 ? 'success' : 'danger'),
                TextColumn::make('missing')
                    ->label(Labels::titleCase('Dokumen atau lesen belum lengkap'))
                    ->badge()
                    ->state(fn (Nurse $record): array => Completeness::missing($record))
                    ->color('warning')
                    ->placeholder('-')
                    ->wrap()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('ward_id')
                    ->label(Labels::titleCase('Wad'))
                    ->relationship('ward', 'name'),
            ])
            ->recordActions([
                Action::make('bukaProfil')
                    ->label(Labels::titleCase('Buka profil'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->url(fn (Nurse $record): string => NurseResource::getUrl('view', ['record' => $record])),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderBy('completeness_score')
                ->orderBy('name'))
            ->emptyStateHeading('Tiada jururawat dalam tapisan ini.');
    }

    private function tableQuery(): Builder
    {
        $query = $this->scopedNursesQuery()
            ->with(['documents.documentType', 'licenses.licenseType', 'ward', 'grade']);

        return match ($this->status) {
            'tidak-lengkap' => $query->where('completeness_score', '<', 100),
            'lengkap' => $query->where('completeness_score', 100),
            default => $query,
        };
    }

    private function scopedNursesQuery(): Builder
    {
        $query = AccessScope::nurses(Nurse::query(), auth()->user());

        if ($this->nurse) {
            $query->whereKey($this->nurse);
        }

        return $query;
    }
}
