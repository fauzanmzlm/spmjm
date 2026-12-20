<?php

namespace App\Filament\Resources\ApprovalRequests\Tables;

use App\Support\Labels;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ApprovalRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nurse.name')->label(Labels::titleCase('Jururawat'))->searchable(),
                TextColumn::make('request_type')->label(Labels::titleCase('Jenis'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Labels::requestType($state)),
                TextColumn::make('maker.name')->label(Labels::titleCase('Pemohon')),
                TextColumn::make('status')->label(Labels::titleCase('Status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Labels::approvalStatus($state)),
                TextColumn::make('created_at')->label(Labels::titleCase('Dihantar'))->dateTime(),
            ])
            ->filters([
                SelectFilter::make('status')->label(Labels::titleCase('Status'))->options([
                    'pending' => 'Menunggu',
                    'approved' => 'Lulus',
                    'rejected' => 'Ditolak',
                ]),
            ])
            ->recordActions([
                ViewAction::make()->label('Semak'),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
