<?php

namespace App\Filament\Imports;

use App\Models\Nurse;
use App\Support\Labels;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;

class NurseImporter extends Importer
{
    protected static ?string $model = Nurse::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('staff_no')->label(Labels::titleCase('No. staf'))->requiredMapping()->rules(['required', 'max:255']),
            ImportColumn::make('name')->label(Labels::titleCase('Nama'))->requiredMapping()->rules(['required', 'max:255']),
            ImportColumn::make('ic_no')->label(Labels::titleCase('No. KP')),
            ImportColumn::make('ljm_no')->label(Labels::titleCase('No. LJM')),
            ImportColumn::make('category')->label(Labels::titleCase('Kategori')),
            ImportColumn::make('employment_status')->label(Labels::titleCase('Taraf')),
            ImportColumn::make('requires_tpc')->label(Labels::titleCase('TPC'))->boolean(),
        ];
    }

    public function resolveRecord(): Nurse
    {
        return Nurse::query()->firstOrNew([
            'staff_no' => $this->data['staff_no'],
        ]);
    }

    protected function afterSave(): void
    {
        $this->record->refreshCompleteness();
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import jururawat selesai. '.Number::format($import->successful_rows).' baris berjaya.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' baris gagal.';
        }

        return $body;
    }
}
