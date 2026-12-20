<?php

namespace App\Filament\Exports;

use App\Models\Nurse;
use App\Support\AccessScope;
use App\Support\AuditLogger;
use App\Support\Labels;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;

class ConfirmedDeathExporter extends Exporter
{
    protected static ?string $model = Nurse::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('staff_no')->label(Labels::titleCase('No. staf')),
            ExportColumn::make('name')->label(Labels::titleCase('Nama')),
            ExportColumn::make('ic_no')->label(Labels::titleCase('No. KP'))
                ->formatStateUsing(fn (?string $state, Nurse $record): string => AccessScope::maskIc($state, auth()->user(), $record)),
            ExportColumn::make('grade.name')->label(Labels::titleCase('Gred jawatan')),
            ExportColumn::make('died_on')->label(Labels::titleCase('Tarikh meninggal')),
            ExportColumn::make('death_notes')->label(Labels::titleCase('Keterangan')),
        ];
    }

    public static function modifyQuery(Builder $query): Builder
    {
        if (! $query->getModel() instanceof Nurse) {
            $query = Nurse::query();
        }

        return $query->with('grade')->where('current_status', 'meninggal');
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        AuditLogger::log('export', Nurse::class, meta: ['export_id' => $export->id, 'rows' => $export->successful_rows, 'report' => 'meninggal']);

        $body = 'Eksport rekod meninggal dunia selesai. '.$export->successful_rows.' baris dieksport.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.$failedRowsCount.' baris gagal.';
        }

        return $body;
    }
}
