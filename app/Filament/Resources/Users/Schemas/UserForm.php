<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Support\Labels;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(Labels::titleCase('Nama'))->required(),
            TextInput::make('email')->label(Labels::titleCase('E-mel'))->email()->required(),
            TextInput::make('password')->label(Labels::titleCase('Kata laluan'))->password()->dehydrated(fn (?string $state): bool => filled($state)),
            Select::make('role')->label(Labels::titleCase('Peranan'))->options([
                'nurse' => 'Jururawat',
                'matron' => 'Matron',
                'hr' => 'HR',
                'auditor' => 'Juruaudit',
                'admin' => 'Admin',
            ])->required(),
            Select::make('nurse_id')->label(Labels::titleCase('Rekod jururawat'))->relationship('nurse', 'name')->searchable(),
            Select::make('ward_id')->label(Labels::titleCase('Wad'))->relationship('ward', 'name')->searchable(),
        ]);
    }
}
