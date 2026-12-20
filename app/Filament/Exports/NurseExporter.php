<?php

namespace App\Filament\Exports;

use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\AuditLogger;
use App\Support\Labels;
use App\Support\LicenseRules;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class NurseExporter extends Exporter
{
    protected static ?string $model = Nurse::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('staff_no')->label(Labels::titleCase('No. staf')),
            ExportColumn::make('name')->label(Labels::titleCase('Nama')),
            ExportColumn::make('ic_no')->label(Labels::titleCase('No. KP'))
                ->formatStateUsing(fn (?string $state, Nurse $record): string => AccessScope::maskIc($state, auth()->user(), $record)),
            ExportColumn::make('grade.name')->label(Labels::titleCase('Gred')),
            ExportColumn::make('ward.name')->label(Labels::titleCase('Wad')),
            ExportColumn::make('employment_status')->label(Labels::titleCase('Taraf')),
            ExportColumn::make('license')->label(Labels::titleCase('Lesen'))
                ->state(fn (Nurse $record): string => LicenseRules::statusLabel($record)),
            ExportColumn::make('completeness_score')->label(Labels::titleCase('Kelengkapan')),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        AuditLogger::log('export', Nurse::class, meta: ['export_id' => $export->id, 'rows' => $export->successful_rows]);

        $body = 'Eksport jururawat selesai. '.$export->successful_rows.' baris dieksport.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.$failedRowsCount.' baris gagal.';
        }

        return $body;
    }
}
