<?php

namespace App\Filament\Resources\RegistrationApplications\Tables;

use App\Filament\Resources\RegistrationApplications\Pages\ListRegistrationApplications;
use App\Filament\Resources\RegistrationApplications\RegistrationApplicationResource;
use App\Filament\Resources\TpcCertificates\Tables\PhoneLine;
use App\Models\RegistrationApplication;
use App\Support\AccessScope;
use App\Support\Labels;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class RegistrationApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->description(fn (ListRegistrationApplications $livewire): ?string => self::blockNotice($livewire))
            ->columns([
                TextColumn::make('reference_no')->label(Labels::titleCase('No. rujukan'))->placeholder('Belum dihantar')->weight('bold')->searchable()
                    ->description(fn (RegistrationApplication $record): ?HtmlString => PhoneLine::make(
                        implode(' · ', array_filter([self::isNurse() ? null : $record->nurse_name, self::years($record)])),
                    )),
                TextColumn::make('nurse_name')->label(Labels::titleCase('Jururawat'))->searchable()->wrap()->visibleFrom('md')
                    ->hidden(fn (): bool => self::isNurse()),
                // Auditors see the number masked, so they may not look for it in full either.
                TextColumn::make('ic_no')->label('No. KP')->visibleFrom('lg')
                    ->formatStateUsing(fn (string $state): string => self::isAuditor() ? AccessScope::maskIc($state, auth()->user()) : $state)
                    ->searchable(condition: fn (): bool => ! self::isAuditor())
                    ->hidden(fn (): bool => self::isNurse()),
                TextColumn::make('facility.name')->label(Labels::titleCase('Fasiliti'))->placeholder('-')->searchable()->wrap()->visibleFrom('md')
                    ->hidden(fn (): bool => self::isNurse()),
                TextColumn::make('year')->label(Labels::titleCase('Tahun'))->placeholder('-')->visibleFrom('md')
                    ->formatStateUsing(fn (RegistrationApplication $record): ?string => self::years($record)),
                TextColumn::make('status')->label(Labels::titleCase('Status'))->badge()
                    ->formatStateUsing(fn (RegistrationApplication $record): string => $record->statusLabel())
                    ->color(fn (RegistrationApplication $record): string => $record->statusColor()),
                TextColumn::make('submitted_at')->label(Labels::titleCase('Dihantar'))->date('d/m/Y')->placeholder('-')->sortable()->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('status')->label(Labels::titleCase('Status'))
                    ->options(fn (): array => auth()->user()?->nurse_id
                        ? RegistrationApplication::STATUSES
                        : array_diff_key(RegistrationApplication::STATUSES, [RegistrationApplication::STATUS_DRAFT => true])),
            ])
            ->recordUrl(fn (RegistrationApplication $record): string => RegistrationApplicationResource::getUrl(
                RegistrationApplicationResource::canEdit($record) ? 'edit' : 'view',
                ['record' => $record],
            ))
            ->emptyStateIcon(Heroicon::OutlinedInbox)
            ->emptyStateHeading('Tiada permohonan')
            ->emptyStateDescription(fn (): string => self::isNurse()
                ? 'Permohonan anda akan disenaraikan di sini.'
                : 'Permohonan disenaraikan di sini selepas dihantar oleh jururawat.')
            ->defaultSort('id', 'desc');
    }

    private static function years(RegistrationApplication $record): ?string
    {
        return match (true) {
            $record->year === null => null,
            $record->years > 1 => "{$record->year}–".($record->year + $record->years - 1),
            default => (string) $record->year,
        };
    }

    /**
     * The reason is also in the disabled button's tooltip, which cannot be read on a phone.
     */
    private static function blockNotice(ListRegistrationApplications $livewire): ?string
    {
        $reason = $livewire->blockReason();

        return $reason ? "Permohonan baharu tidak dibenarkan sekarang: {$reason}" : null;
    }

    /**
     * Whoever sees nothing but their own applications needs no columns that say whose they are.
     */
    private static function isNurse(): bool
    {
        return auth()->user()?->isRole('nurse') ?? true;
    }

    private static function isAuditor(): bool
    {
        return auth()->user()?->isRole('auditor') ?? true;
    }
}
