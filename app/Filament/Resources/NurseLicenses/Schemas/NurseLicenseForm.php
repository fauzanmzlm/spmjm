<?php

namespace App\Filament\Resources\NurseLicenses\Schemas;

use App\Models\NurseLicense;
use App\Support\Labels;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class NurseLicenseForm
{
    public static function configure(Schema $schema): Schema
    {
        $fields = [
            Select::make('nurse_id')->label(Labels::titleCase('Jururawat'))->relationship('nurse', 'name')->searchable()->required(),
            Select::make('license_type_id')->label(Labels::titleCase('Jenis'))->relationship('licenseType', 'name')->required(),
            TextInput::make('license_no')->label(Labels::titleCase('Nombor'))->required(),
            DatePicker::make('issued_at')->label(Labels::titleCase('Dikeluarkan')),
            DatePicker::make('starts_at')->label(Labels::titleCase('Mula Sah')),
            DatePicker::make('expires_at')->label(Labels::titleCase('Luput')),
            Select::make('status')->label(Labels::titleCase('Status'))->options(
                fn (?NurseLicense $record): array => $record?->isIssued() ? NurseLicense::ISSUED_STATUSES : NurseLicense::STATUSES,
            )->required(),
            TextInput::make('year')->label(Labels::titleCase('Tahun'))->integer()->minValue(1950)->maxValue(now()->year + 1),
            TextInput::make('practice_place')->label(Labels::titleCase('Tempat Amalan'))->maxLength(255),
            Select::make('facility_id')->label(Labels::titleCase('Fasiliti'))->relationship('facility', 'name')->searchable(),
            TextInput::make('fax')->label(Labels::titleCase('Fax'))->maxLength(255),
            Select::make('apc_type_id')->label(Labels::titleCase('Jenis APC'))->relationship(
                'apcType',
                'name',
                fn (Builder $query): Builder => $query->where('is_active', true),
            ),
            TextInput::make('cpd_points')->label(Labels::titleCase('CPD Point'))->integer()->minValue(0),
            KeyValue::make('metadata_json')->label(Labels::titleCase('Maklumat TPC'))->columnSpanFull(),
        ];

        foreach ($fields as $field) {
            if ($field->getName() !== 'status') {
                $field->disabled(fn (?NurseLicense $record): bool => $record?->isIssued() ?? false);
            }
        }

        return $schema->components($fields);
    }
}
