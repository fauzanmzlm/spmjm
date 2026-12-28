<?php

namespace App\Filament\Resources\Facilities\Schemas;

use App\Models\Facility;
use App\Support\Labels;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class FacilityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(Labels::titleCase('Kod'))->required(),
            TextInput::make('name')->label(Labels::titleCase('Nama'))->required(),
            Select::make('state_id')->label(Labels::titleCase('Negeri (JKN)'))
                ->relationship('state', 'name', fn (Builder $query): Builder => $query->where('is_active', true)->orderBy('name'))
                ->searchable()
                ->preload()
                ->required(),
            Select::make('ownership')->label(Labels::titleCase('Pemilikan'))
                ->options(Facility::OWNERSHIPS)
                ->default('kkm')
                ->helperText('Hanya fasiliti KKM dikira dalam reten AHK.')
                ->required()
                ->live(),
            Select::make('type')->label(Labels::titleCase('Jenis fasiliti'))
                ->options(Facility::TYPES)
                ->required()
                ->live()
                ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                    if (blank($get('sector')) && isset(Facility::DEFAULT_SECTOR_BY_TYPE[$state])) {
                        $set('sector', Facility::DEFAULT_SECTOR_BY_TYPE[$state]);
                    }

                    if ($state !== 'hospital') {
                        $set('hospital_category', null);
                    }
                }),
            Select::make('sector')->label(Labels::titleCase('Sektor'))
                ->options(Facility::SECTORS)
                ->helperText('Mengikut lajur U/P/K dalam reten BKJ-BOR-AHK 2.')
                ->visible(fn (Get $get): bool => $get('ownership') === 'kkm')
                ->required(),
            Select::make('hospital_category')->label(Labels::titleCase('Kategori hospital'))
                ->options(Facility::HOSPITAL_CATEGORIES)
                ->visible(fn (Get $get): bool => $get('ownership') === 'kkm' && $get('type') === 'hospital'),
            Select::make('parent_id')->label(Labels::titleCase('Fasiliti induk'))
                ->relationship(
                    'parent',
                    'name',
                    fn (Builder $query, ?Facility $record): Builder => $query
                        ->kkm()
                        ->whereIn('type', ['jkn', 'pkd', 'hospital'])
                        ->when($record, fn (Builder $query): Builder => $query->whereKeyNot($record->getKey()))
                        ->orderBy('name'),
                )
                ->visible(fn (Get $get): bool => $get('ownership') === 'kkm')
                ->helperText('Contoh: Klinik Kesihatan di bawah PKD. Kosongkan jika fasiliti peringkat tertinggi.')
                ->searchable()
                ->preload(),
            Toggle::make('is_active')->label(Labels::titleCase('Aktif'))->default(true),
        ]);
    }
}
