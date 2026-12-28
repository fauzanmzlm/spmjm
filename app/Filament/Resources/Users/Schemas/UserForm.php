<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Facility;
use App\Support\Labels;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(Labels::titleCase('Nama'))->required(),
            TextInput::make('email')->label(Labels::titleCase('E-mel'))->email()->required(),
            TextInput::make('password')->label(Labels::titleCase('Kata laluan'))->password()->dehydrated(fn (?string $state): bool => filled($state)),
            Select::make('role')->label(Labels::titleCase('Peranan'))->options(Labels::ROLES)->required()->live(),
            Select::make('nurse_id')->label(Labels::titleCase('Rekod jururawat'))->relationship('nurse', 'name')->searchable(),
            Select::make('ward_id')->label(Labels::titleCase('Wad'))->relationship('ward', 'name')->searchable(),
            Select::make('state_id')->label(Labels::titleCase('Skop negeri (JKN)'))
                ->relationship('state', 'name')
                ->helperText('Kosongkan skop negeri dan fasiliti untuk akses seluruh negara (KKM).')
                ->searchable()
                ->preload(),
            Select::make('facility_id')->label(Labels::titleCase('Skop fasiliti'))
                ->relationship(
                    'facility',
                    'name',
                    fn (Builder $query, Get $get): Builder => $get('role') === 'fasiliti' ? $query->quotaApplicants() : $query->kkm(),
                )
                ->helperText(fn (Get $get): string => $get('role') === 'fasiliti'
                    ? 'Hospital swasta atau institusi pengajian yang diwakili akaun ini.'
                    : 'Hadkan akses kepada satu fasiliti dan fasiliti di bawahnya (contoh: PKD dan klinik kesihatan).')
                ->required(fn (Get $get): bool => $get('role') === 'fasiliti')
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(function (mixed $state, Set $set): void {
                    if (filled($state)) {
                        $set('state_id', Facility::query()->whereKey($state)->value('state_id'));
                    }
                }),
        ]);
    }
}
