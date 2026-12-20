<?php

namespace App\Filament\Resources\Nurses\RelationManagers;

use App\Filament\Resources\Nurses\RelationManagers\Concerns\ViewsNurseRelation;
use App\Models\NurseDocument;
use App\Support\AccessScope;
use App\Support\ApprovalService;
use App\Support\AuditLogger;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DocumentsRelationManager extends RelationManager
{
    use ViewsNurseRelation;

    protected static string $relationship = 'documents';

    protected static ?string $title = 'Dokumen';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedDocumentText;

    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('document_type_id')->label(Labels::titleCase('Jenis'))->relationship('documentType', 'name')->required(),
            TextInput::make('title')->label(Labels::titleCase('Tajuk'))->required(),
            FileUpload::make('file_path')->label(Labels::titleCase('Fail'))->disk('public')->directory('dokumen')->required(),
            DatePicker::make('issued_at')->label(Labels::titleCase('Dikeluarkan')),
            DatePicker::make('expires_at')->label(Labels::titleCase('Luput')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('documentType'))
            ->columns([
                TextColumn::make('row_index')
                    ->label(Labels::titleCase('Bil.'))
                    ->rowIndex(),
                TextColumn::make('documentType.name')
                    ->label(Labels::titleCase('Jenis'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('title')
                    ->label(Labels::titleCase('Tajuk'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('expires_at')
                    ->label(Labels::titleCase('Luput'))
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('verification_status')
                    ->label(Labels::titleCase('Status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Labels::verification($state))
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('document_type_id')
                    ->label(Labels::titleCase('Jenis'))
                    ->relationship('documentType', 'name'),
                SelectFilter::make('verification_status')
                    ->label(Labels::titleCase('Status'))
                    ->options([
                        'pending' => 'Menunggu',
                        'verified' => 'Disahkan',
                        'rejected' => 'Ditolak',
                    ]),
            ])
            ->defaultSort('expires_at')
            ->emptyStateHeading('Tiada rekod dokumen.')
            ->headerActions([
                CreateAction::make()
                    ->visible(fn (): bool => AccessScope::canManageRecords(auth()->user()) || (auth()->user()?->isRole('nurse') ?? false))
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['verification_status'] = 'pending';
                        $data['original_name'] = $data['title'] ?? null;

                        return $data;
                    })
                    ->after(function (NurseDocument $record): void {
                        if (AccessScope::canManageRecords(auth()->user())) {
                            $record->forceFill([
                                'verification_status' => 'verified',
                                'verified_by' => auth()->id(),
                                'verified_at' => now(),
                            ])->save();
                            AuditLogger::log('update', $record, meta: ['direct' => true]);
                        } else {
                            ApprovalService::submitDocument($record, auth()->user());
                        }
                        $record->nurse?->refreshCompleteness();
                    }),
            ])
            ->recordActions([
                Action::make('muatTurun')
                    ->label(Labels::titleCase('Muat turun'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->url(fn (NurseDocument $record): ?string => $record->file_path ? route('documents.download', $record) : null)
                    ->openUrlInNewTab()
                    ->visible(fn (NurseDocument $record): bool => filled($record->file_path) && AccessScope::canViewNurse(auth()->user(), $record->nurse)),
            ]);
    }
}
