<?php

namespace App\Filament\Resources\Nurses\RelationManagers;

use App\Filament\Resources\Nurses\RelationManagers\Concerns\ViewsNurseRelation;
use App\Support\Labels;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployersRelationManager extends RelationManager
{
    use ViewsNurseRelation;

    protected static string $relationship = 'employers';

    protected static ?string $title = 'Majikan';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedBuildingOffice2;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('employer_name')
                    ->label(Labels::titleCase('Nama majikan'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('valid_from')
                    ->label(Labels::titleCase('Tempoh sah laku'))
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('expires_at')
                    ->label(Labels::titleCase('Tarikh tamat'))
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('expiry_state')
                    ->label(Labels::titleCase('Tarikh tamat'))
                    ->options([
                        'sah' => 'Masih sah',
                        'tamat' => 'Sudah tamat',
                    ])
                    ->query(function (Builder $query, array $data): void {
                        $value = $data['value'] ?? null;

                        if ($value === 'sah') {
                            $query->where(function (Builder $query): void {
                                $query->whereNull('expires_at')
                                    ->orWhereDate('expires_at', '>=', now()->toDateString());
                            });
                        }

                        if ($value === 'tamat') {
                            $query->whereDate('expires_at', '<', now()->toDateString());
                        }
                    }),
            ])
            ->defaultSort('valid_from', 'desc')
            ->emptyStateHeading('Tiada rekod majikan.');
    }
}
