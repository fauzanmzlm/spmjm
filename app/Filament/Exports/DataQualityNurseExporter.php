<?php

namespace App\Filament\Exports;

use App\Models\Nurse;
use App\Support\AuditLogger;
use App\Support\Labels;
use App\Support\StatisticsDataQuality;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class DataQualityNurseExporter extends Exporter
{
    protected static ?string $model = Nurse::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('staff_no')->label(Labels::titleCase('No. staf')),
            ExportColumn::make('name')->label(Labels::titleCase('Nama')),
            ExportColumn::make('facility.name')->label(Labels::titleCase('Fasiliti')),
            ExportColumn::make('issues')->label(Labels::titleCase('Isu'))
                ->state(fn (Nurse $record): string => implode(', ', StatisticsDataQuality::issueLabelsOn($record))),
        ];
    }

    public static function modifyQuery(Builder $query): Builder
    {
        return $query->with('facility');
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        AuditLogger::log('export', Nurse::class, meta: ['export_id' => $export->id, 'rows' => $export->successful_rows, 'report' => 'kualiti-data']);

        $body = 'Eksport kualiti data selesai. '.$export->successful_rows.' baris dieksport.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.$failedRowsCount.' baris gagal.';
        }

        return $body;
    }
}
