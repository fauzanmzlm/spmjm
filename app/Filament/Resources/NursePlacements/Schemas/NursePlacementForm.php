<?php

namespace App\Filament\Resources\NursePlacements\Schemas;

use App\Support\Labels;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class NursePlacementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('nurse_id')->label(Labels::titleCase('Jururawat'))->relationship('nurse', 'name')->searchable()->required(),
            Select::make('facility_id')->label(Labels::titleCase('Fasiliti'))->relationship('facility', 'name', fn (Builder $query): Builder => $query->kkm())->required(),
            Select::make('ward_id')->label(Labels::titleCase('Wad'))->relationship('ward', 'name')->required(),
            Select::make('supervisor_id')->label(Labels::titleCase('Penyelia'))->relationship('supervisor', 'name')->searchable(),
            DatePicker::make('start_date')->label(Labels::titleCase('Mula'))->required(),
            DatePicker::make('end_date')->label(Labels::titleCase('Tamat')),
            TextInput::make('reason')->label(Labels::titleCase('Sebab')),
            TagsInput::make('skill_mix_tags')->label(Labels::titleCase('Skill-mix')),
            Toggle::make('is_current')->label(Labels::titleCase('Semasa')),
        ]);
    }
}
