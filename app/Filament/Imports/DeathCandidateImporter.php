<?php

namespace App\Filament\Imports;

use App\Models\DeathCandidate;
use App\Models\Nurse;
use App\Support\IdentityNumber;
use App\Support\Labels;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Throwable;

class DeathCandidateImporter extends Importer
{
    protected static ?string $model = DeathCandidate::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('ic_no')
                ->label(Labels::titleCase('No. KP'))
                ->requiredMapping()
                ->rules(['required', 'max:30']),
            ImportColumn::make('source_name')
                ->label(Labels::titleCase('Nama'))
                ->rules(['nullable', 'max:255']),
            ImportColumn::make('died_on')
                ->label(Labels::titleCase('Tarikh meninggal'))
                ->requiredMapping()
                ->rules(['required', 'date', 'before_or_equal:today']),
            ImportColumn::make('notes')
                ->label(Labels::titleCase('Keterangan'))
                ->rules(['nullable', 'max:1000']),
        ];
    }

    public function resolveRecord(): DeathCandidate
    {
        $icNo = IdentityNumber::normalize($this->data['ic_no'] ?? null);

        $nurses = Nurse::query()
            ->where(function ($query) use ($icNo): void {
                $query->where('ic_no', $icNo)
                    ->orWhere('ic_no', $this->data['ic_no'] ?? $icNo);
            })
            ->orderBy('id')
            ->get();

        if ($nurses->isEmpty()) {
            throw new RowImportFailedException('Jururawat dengan No. KP ini tidak dijumpai.');
        }

        if ($nurses->count() > 1) {
            throw new RowImportFailedException('Lebih daripada satu rekod dijumpai untuk No. KP ini.');
        }

        $nurse = $nurses->first();

        if ($nurse->isDeceased()) {
            throw new RowImportFailedException('Jururawat ini sudah direkodkan meninggal dunia.');
        }

        $hasPending = DeathCandidate::query()
            ->where('nurse_id', $nurse->id)
            ->pending()
            ->exists();

        if ($hasPending) {
            throw new RowImportFailedException('Jururawat ini sudah ada dalam senarai menunggu pengesahan.');
        }

        try {
            $diedOn = Carbon::parse((string) $this->data['died_on'])->toDateString();
        } catch (Throwable) {
            throw new RowImportFailedException('Tarikh Meninggal tidak sah.');
        }

        return new DeathCandidate([
            'nurse_id' => $nurse->id,
            'ic_no' => $icNo,
            'source' => DeathCandidate::SOURCE_IMPORT,
            'source_name' => filled($this->data['source_name'] ?? null) ? (string) $this->data['source_name'] : $nurse->name,
            'died_on' => $diedOn,
            'notes' => filled($this->data['notes'] ?? null) ? (string) $this->data['notes'] : null,
            'status' => DeathCandidate::STATUS_PENDING,
        ]);
    }

    protected function beforeSave(): void
    {
        $this->record->ic_no = IdentityNumber::normalize($this->record->ic_no);
        $this->record->source = DeathCandidate::SOURCE_IMPORT;
        $this->record->status = DeathCandidate::STATUS_PENDING;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import kematian selesai. '.Number::format($import->successful_rows).' baris masuk senarai menunggu.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' baris gagal.';
        }

        return $body;
    }
}
