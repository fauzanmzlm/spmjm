<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use App\Support\Labels;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(Labels::titleCase('Masa'))->dateTime()->sortable(),
                TextColumn::make('actor.name')->label(Labels::titleCase('Pengguna')),
                TextColumn::make('action')->label(Labels::titleCase('Tindakan'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Labels::auditAction($state)),
                TextColumn::make('target_type')->label(Labels::titleCase('Sasaran'))
                    ->formatStateUsing(fn (?string $state): string => Labels::auditTarget($state)),
                TextColumn::make('target_id')->label(Labels::titleCase('ID')),
                TextColumn::make('ip_address')->label(Labels::titleCase('IP')),
            ])
            ->filters([
                SelectFilter::make('action')->label(Labels::titleCase('Tindakan'))->options([
                    'view' => 'Lihat',
                    'view_sensitive' => 'Lihat sensitif',
                    'update' => 'Kemaskini',
                    'export' => 'Eksport',
                    'download' => 'Muat turun',
                    'approved' => 'Lulus',
                    'rejected' => 'Tolak',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
