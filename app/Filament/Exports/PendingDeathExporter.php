<?php

namespace App\Filament\Exports;

use App\Models\DeathCandidate;
use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\AuditLogger;
use App\Support\Labels;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class PendingDeathExporter extends Exporter
{
    protected static ?string $model = DeathCandidate::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('nurse.name')->label(Labels::titleCase('Nama')),
            ExportColumn::make('ic_no')->label(Labels::titleCase('No. KP'))
                ->formatStateUsing(function (?string $state, DeathCandidate $record): string {
                    $nurse = $record->nurse instanceof Nurse ? $record->nurse : null;

                    return AccessScope::maskIc($state, auth()->user(), $nurse);
                }),
            ExportColumn::make('source')->label(Labels::titleCase('Sumber'))
                ->formatStateUsing(fn (?string $state): string => Labels::deathSource($state)),
            ExportColumn::make('source_name')->label(Labels::titleCase('Nama sumber')),
            ExportColumn::make('died_on')->label(Labels::titleCase('Tarikh meninggal')),
            ExportColumn::make('notes')->label(Labels::titleCase('Keterangan')),
        ];
    }

    public static function modifyQuery(Builder $query): Builder
    {
        if (! $query->getModel() instanceof DeathCandidate) {
            $query = DeathCandidate::query();
        }

        return $query->with('nurse')->where('status', DeathCandidate::STATUS_PENDING);
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        AuditLogger::log('export', DeathCandidate::class, meta: ['export_id' => $export->id, 'rows' => $export->successful_rows, 'report' => 'menunggu']);

        $body = 'Eksport senarai menunggu selesai. '.$export->successful_rows.' baris dieksport.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.$failedRowsCount.' baris gagal.';
        }

        return $body;
    }
}
