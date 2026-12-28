<?php

namespace App\Filament\Pages;

use App\Filament\Exports\DataQualityNurseExporter;
use App\Filament\Resources\Nurses\NurseResource;
use App\Filament\Widgets\IncompleteFacilities;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\Labels;
use App\Support\SpmjmMenu;
use App\Support\StatisticsDataQuality;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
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

class KualitiData extends Page implements HasTable
{
    use InteractsWithTable;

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
        $this->resetTable();
    }

    /**
     * @return array{active: int, with_issues: int, incomplete_facilities: int, issues: array<string, int>}
     */
    public function getSummary(): array
    {
        return StatisticsDataQuality::summary(auth()->user()) + [
            'incomplete_facilities' => StatisticsDataQuality::incompleteFacilities(auth()->user())->count(),
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [
            IncompleteFacilities::class,
        ];
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => StatisticsDataQuality::nursesWithIssue(auth()->user(), $this->issue))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('name')
                    ->label(Labels::titleCase('Nama'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Nurse $record): string => $record->staff_no),
                TextColumn::make('facility.name')
                    ->label(Labels::titleCase('Fasiliti'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('issues')
                    ->label(Labels::titleCase('Isu'))
                    ->badge()
                    ->state(fn (Nurse $record): array => StatisticsDataQuality::issueLabelsOn($record))
                    ->color(fn (string $state): string => StatisticsDataQuality::issueColorForLabel($state))
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('facility_id')
                    ->label(Labels::titleCase('Fasiliti'))
                    ->relationship('facility', 'name', fn (Builder $query): Builder => $query->kkm())
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->label('Lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (Nurse $record): string => NurseResource::getUrl('view', ['record' => $record])),
            ])
            ->headerActions([
                ExportAction::make()
                    ->exporter(DataQualityNurseExporter::class)
                    ->label(Labels::titleCase('Eksport jururawat'))
                    ->modalHeading(Labels::titleCase('Eksport jururawat'))
                    ->visible(fn (): bool => AccessScope::canExport(auth()->user())),
            ])
            ->defaultSort('name')
            ->emptyStateHeading('Tiada rekod jururawat aktif dengan isu ini.');
    }
}
