<?php

namespace App\Filament\Resources\TpcQuotaApplications\Tables;

use App\Filament\Resources\TpcCertificates\Tables\PhoneLine;
use App\Filament\Resources\TpcQuotaApplications\Pages\ListTpcQuotaApplications;
use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\TpcQuotaApplication;
use App\Support\Labels;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class TpcQuotaApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->description(fn (ListTpcQuotaApplications $livewire): ?string => self::blockNotice($livewire))
            ->columns([
                TextColumn::make('reference_no')->label(Labels::titleCase('No. rujukan'))->placeholder('Belum dihantar')->weight('bold')->searchable()
                    ->description(fn (TpcQuotaApplication $record): ?HtmlString => self::isFacility() ? null : PhoneLine::make($record->facility->name)),
                TextColumn::make('facility.name')->label(Labels::titleCase('Fasiliti'))->searchable()->wrap()->visibleFrom('md')
                    ->hidden(fn (): bool => self::isFacility()),
                TextColumn::make('requested_count')->label(Labels::titleCase('Dipohon'))->numeric()->placeholder('-')->visibleFrom('md'),
                TextColumn::make('status')->label(Labels::titleCase('Status'))->badge()
                    ->formatStateUsing(fn (TpcQuotaApplication $record): string => $record->statusLabelFor(auth()->user()))
                    ->color(fn (TpcQuotaApplication $record): string => $record->statusColorFor(auth()->user())),
                TextColumn::make('submitted_at')->label(Labels::titleCase('Dihantar'))->date('d/m/Y')->placeholder('-')->sortable()->visibleFrom('md'),
            ])
            ->filters([
                // Filtering by "Diputuskan" would tell a facility about a decision before its letter is sent.
                SelectFilter::make('status')->label(Labels::titleCase('Status'))
                    ->options(array_diff_key(TpcQuotaApplication::STATUSES, [TpcQuotaApplication::STATUS_DRAFT => true]))
                    ->hidden(fn (): bool => self::isFacility()),
            ])
            ->recordUrl(fn (TpcQuotaApplication $record): string => TpcQuotaApplicationResource::getUrl(
                TpcQuotaApplicationResource::canEdit($record) ? 'edit' : 'view',
                ['record' => $record],
            ))
            ->emptyStateIcon(Heroicon::OutlinedInbox)
            ->emptyStateHeading('Tiada permohonan')
            ->emptyStateDescription(fn (): string => self::isFacility()
                ? 'Permohonan anda akan disenaraikan di sini.'
                : 'Permohonan disenaraikan di sini selepas dihantar oleh fasiliti.')
            ->defaultSort('id', 'desc');
    }

    /**
     * The reason is also in the disabled button's tooltip, which cannot be read on a phone.
     */
    private static function blockNotice(ListTpcQuotaApplications $livewire): ?string
    {
        $reason = self::isFacility() ? $livewire->blockReason() : null;

        return $reason ? "Permohonan baharu tidak dibenarkan sekarang: {$reason}" : null;
    }

    private static function isFacility(): bool
    {
        return auth()->user()?->isRole('fasiliti') ?? true;
    }
}
