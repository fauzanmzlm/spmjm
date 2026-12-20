<?php

namespace App\Filament\Resources\Nurses\Pages;

use App\Filament\Resources\Nurses\NurseResource;
use App\Support\AuditLogger;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateNurse extends CreateRecord
{
    protected static string $resource = NurseResource::class;

    protected static ?string $title = 'Daftar jururawat';

    protected function handleRecordCreation(array $data): Model
    {
        if (($data['current_status'] ?? null) === 'meninggal') {
            $data['current_status'] = 'aktif';
        }

        $record = parent::handleRecordCreation($data);
        $record->refreshCompleteness();
        AuditLogger::log('create', $record);

        return $record;
    }
}
