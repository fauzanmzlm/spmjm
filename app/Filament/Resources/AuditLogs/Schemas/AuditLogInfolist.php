<?php

namespace App\Filament\Resources\AuditLogs\Schemas;

use App\Models\AuditLog;
use App\Support\Labels;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AuditLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('created_at')->label(Labels::titleCase('Masa'))->dateTime(),
            TextEntry::make('actor.name')->label(Labels::titleCase('Pengguna')),
            TextEntry::make('action')->label(Labels::titleCase('Tindakan'))
                ->formatStateUsing(fn (?string $state): string => Labels::auditAction($state)),
            TextEntry::make('target_type')->label(Labels::titleCase('Sasaran'))
                ->formatStateUsing(fn (?string $state): string => Labels::auditTarget($state)),
            TextEntry::make('target_id')->label(Labels::titleCase('ID')),
            TextEntry::make('ip_address')->label(Labels::titleCase('IP')),
            TextEntry::make('meta')->label(Labels::titleCase('Meta'))
                ->state(fn (AuditLog $record): string => json_encode($record->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
                ->columnSpanFull(),
        ]);
    }
}
