<?php

namespace App\Filament\Resources\ApprovalRequests\Schemas;

use App\Models\ApprovalRequest;
use App\Support\Labels;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ApprovalRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('nurse.name')->label(Labels::titleCase('Jururawat')),
            TextEntry::make('request_type')->label(Labels::titleCase('Jenis'))
                ->formatStateUsing(fn (?string $state): string => Labels::requestType($state)),
            TextEntry::make('maker.name')->label(Labels::titleCase('Pemohon')),
            TextEntry::make('status')->label(Labels::titleCase('Status'))->badge()
                ->formatStateUsing(fn (?string $state): string => Labels::approvalStatus($state)),
            TextEntry::make('payload_diff')->label(Labels::titleCase('Perubahan'))
                ->state(fn (ApprovalRequest $record): string => json_encode($record->payload_diff, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
                ->columnSpanFull(),
            TextEntry::make('remarks')->label(Labels::titleCase('Catatan')),
            TextEntry::make('checker.name')->label(Labels::titleCase('Pengesah')),
        ]);
    }
}
