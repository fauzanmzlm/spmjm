<?php

namespace App\Filament\Resources\DocumentChecklists\Schemas;

use App\Support\Labels;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DocumentChecklistForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('document_type_id')->label(Labels::titleCase('Jenis dokumen'))->relationship('documentType', 'name')->required(),
            Select::make('grade_id')->label(Labels::titleCase('Gred'))->relationship('grade', 'name'),
            TextInput::make('category')->label(Labels::titleCase('Kategori')),
            Select::make('license_type_id')->label(Labels::titleCase('Jenis lesen'))->relationship('licenseType', 'name'),
            Toggle::make('is_required')->label(Labels::titleCase('Wajib'))->default(true),
        ]);
    }
}
