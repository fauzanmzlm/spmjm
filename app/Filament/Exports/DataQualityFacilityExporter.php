<?php

namespace App\Filament\Exports;

use App\Models\Facility;
use App\Support\AuditLogger;
use App\Support\Labels;
use App\Support\StatisticsDataQuality;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class DataQualityFacilityExporter extends Exporter
{
    protected static ?string $model = Facility::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('code')->label(Labels::titleCase('Kod')),
            ExportColumn::make('name')->label(Labels::titleCase('Nama')),
            ExportColumn::make('missing')->label(Labels::titleCase('Maklumat belum lengkap'))
                ->state(fn (Facility $record): string => implode(', ', array_map(
                    fn (string $field): string => 'Tiada '.strtolower($field),
                    StatisticsDataQuality::missingFacilityFields($record),
                ))),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        AuditLogger::log('export', Facility::class, meta: ['export_id' => $export->id, 'rows' => $export->successful_rows, 'report' => 'kualiti-data-fasiliti']);

        $body = 'Eksport fasiliti belum lengkap selesai. '.$export->successful_rows.' baris dieksport.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.$failedRowsCount.' baris gagal.';
        }

        return $body;
    }
}
