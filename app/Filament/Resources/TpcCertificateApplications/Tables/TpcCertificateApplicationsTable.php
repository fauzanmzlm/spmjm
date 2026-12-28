<?php

namespace App\Filament\Resources\TpcCertificateApplications\Tables;

use App\Filament\Resources\TpcCertificateApplications\Pages\ListTpcCertificateApplications;
use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Filament\Resources\TpcCertificates\Tables\PhoneLine;
use App\Models\TpcCertificateApplication;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class TpcCertificateApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->description(fn (ListTpcCertificateApplications $livewire): ?string => self::blockNotice($livewire))
            ->columns([
                TextColumn::make('reference_no')->label(Labels::titleCase('No. rujukan'))->placeholder('Belum dihantar')->weight('bold')->searchable()
                    ->description(fn (TpcCertificateApplication $record): ?HtmlString => PhoneLine::make($record->nurse_name)),
                TextColumn::make('nurse_name')->label(Labels::titleCase('Jururawat'))->placeholder('Belum diisi')->searchable()->wrap()->visibleFrom('md'),
                // Auditors see the number masked, so they may not look for it in full either.
                TextColumn::make('passport_no')->label(Labels::titleCase('No. pasport'))->placeholder('-')->visibleFrom('lg')
                    ->formatStateUsing(fn (string $state): string => self::isAuditor() ? AccessScope::maskIc($state, auth()->user()) : $state)
                    ->searchable(condition: fn (): bool => ! self::isAuditor()),
                TextColumn::make('facility.name')->label(Labels::titleCase('Fasiliti'))->searchable()->wrap()->visibleFrom('md')
                    ->hidden(fn (): bool => self::isFacility()),
                TextColumn::make('status')->label(Labels::titleCase('Status'))->badge()
                    ->formatStateUsing(fn (TpcCertificateApplication $record): string => $record->statusLabel())
                    ->color(fn (TpcCertificateApplication $record): string => $record->statusColor()),
                TextColumn::make('submitted_at')->label(Labels::titleCase('Dihantar'))->date('d/m/Y')->placeholder('-')->sortable()->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('status')->label(Labels::titleCase('Status'))
                    ->options(fn (): array => self::isFacility()
                        ? TpcCertificateApplication::STATUSES
                        : array_diff_key(TpcCertificateApplication::STATUSES, [TpcCertificateApplication::STATUS_DRAFT => true])),
            ])
            ->recordUrl(fn (TpcCertificateApplication $record): string => TpcCertificateApplicationResource::getUrl(
                TpcCertificateApplicationResource::canEdit($record) ? 'edit' : 'view',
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
    private static function blockNotice(ListTpcCertificateApplications $livewire): ?string
    {
        $reason = self::isFacility() ? $livewire->blockReason() : null;

        return $reason ? "Permohonan baharu tidak dibenarkan sekarang: {$reason}" : null;
    }

    private static function isFacility(): bool
    {
        return auth()->user()?->isRole('fasiliti') ?? true;
    }

    private static function isAuditor(): bool
    {
        return auth()->user()?->isRole('auditor') ?? true;
    }
}
