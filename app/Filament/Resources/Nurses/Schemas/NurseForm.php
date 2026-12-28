<?php

namespace App\Filament\Resources\Nurses\Schemas;

use App\Models\Country;
use App\Models\Nurse;
use App\Models\Race;
use App\Models\Religion;
use App\Models\Sponsorship;
use App\Models\State;
use App\Models\TrainingInstitution;
use App\Support\Labels;
use App\Support\LookupOptions;
use App\Support\NurseProfileLookupCatalog;
use App\Support\NurseStatusCatalog;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class NurseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(Labels::titleCase('Identiti'))
                    ->description('Nama, pengenalan, dan cara dihubungi.')
                    ->schema([
                        FileUpload::make('photo_path')
                            ->label(Labels::titleCase('Gambar profil'))
                            ->avatar()
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->disk('public')
                            ->directory('jururawat')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->placeholder(fn (): string => self::profilePhotoPlaceholder())
                            ->alignCenter()
                            ->columnSpanFull()
                            ->extraFieldWrapperAttributes(['class' => 'fi-nurse-profile-photo']),
                        Group::make([
                            TextInput::make('staff_no')->label(Labels::titleCase('No. staf'))->required(),
                            TextInput::make('name')->label(Labels::titleCase('Nama'))->required(),
                            TextInput::make('ic_no')->label(Labels::titleCase('No. KP')),
                            TextInput::make('passport_no')->label(Labels::titleCase('No. pasport')),
                            TextInput::make('army_no')->label(Labels::titleCase('No. tentera')),
                            DatePicker::make('date_of_birth')->label(Labels::titleCase('Tarikh lahir')),
                            TextInput::make('place_of_birth')->label(Labels::titleCase('Tempat lahir')),
                            Select::make('gender')->label(Labels::titleCase('Jantina'))->options(['Perempuan' => 'Perempuan', 'Lelaki' => 'Lelaki']),
                            Select::make('race_id')
                                ->label(Labels::titleCase('Bangsa'))
                                ->options(fn ($record): array => LookupOptions::active(Race::class, $record?->race_id))
                                ->searchable(),
                            Select::make('religion_id')
                                ->label(Labels::titleCase('Agama'))
                                ->options(fn ($record): array => LookupOptions::active(Religion::class, $record?->religion_id))
                                ->searchable(),
                            Select::make('nationality_country_id')
                                ->label(Labels::titleCase('Warganegara'))
                                ->options(fn (): array => LookupOptions::active(Country::class))
                                ->searchable(),
                            Checkbox::make('is_permanent_resident')->label(Labels::titleCase('Penduduk tetap')),
                            Select::make('marital_status_id')
                                ->label(Labels::titleCase('Taraf perkahwinan'))
                                ->options(fn ($record): array => LookupOptions::maritalStatuses($record?->marital_status_id))
                                ->searchable(),
                            TextInput::make('phone')->label(Labels::titleCase('No. telefon bimbit')),
                            TextInput::make('home_phone')->label(Labels::titleCase('No. telefon rumah')),
                            TextInput::make('email')->label(Labels::titleCase('E-mel'))->email(),
                            Textarea::make('address')->label(Labels::titleCase('Alamat tetap'))->columnSpanFull(),
                            TextInput::make('address_postcode')->label(Labels::titleCase('Poskod')),
                            TextInput::make('address_city')->label(Labels::titleCase('Bandar')),
                            Select::make('address_country_id')
                                ->label(Labels::titleCase('Negara'))
                                ->options(fn (): array => LookupOptions::active(Country::class))
                                ->searchable(),
                            Textarea::make('mailing_address')->label(Labels::titleCase('Alamat surat-menyurat'))->columnSpanFull(),
                            TextInput::make('mailing_postcode')->label(Labels::titleCase('Poskod surat-menyurat')),
                            TextInput::make('mailing_city')->label(Labels::titleCase('Bandar surat-menyurat')),
                            Select::make('mailing_state_id')
                                ->label(Labels::titleCase('Negeri surat menyurat'))
                                ->options(fn (): array => LookupOptions::active(State::class))
                                ->searchable(),
                        ])
                            ->columns(['md' => 2])
                            ->columnSpanFull(),
                    ]),
                Section::make(Labels::titleCase('Waris kecemasan'))
                    ->description('Hubungan yang dihubungi jika berlaku kecemasan.')
                    ->columns(['md' => 3])
                    ->schema([
                        TextInput::make('emergency_name')->label(Labels::titleCase('Nama waris')),
                        TextInput::make('emergency_relation')->label(Labels::titleCase('Hubungan waris')),
                        TextInput::make('emergency_phone')->label(Labels::titleCase('Telefon waris')),
                    ]),
                Section::make(Labels::titleCase('Maklumat latihan'))
                    ->description('Kolej, tajaan, dan sesi latihan asas.')
                    ->columns(['md' => 2])
                    ->schema([
                        Radio::make('training_institution_type')
                            ->label(Labels::titleCase('Kolej/institusi'))
                            ->options(NurseProfileLookupCatalog::institutionTypes())
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('training_institution_id', null))
                            ->columnSpanFull(),
                        Select::make('training_institution_id')
                            ->label(Labels::titleCase('Nama kolej/institusi'))
                            ->options(fn (Get $get, $record): array => self::institutionOptions(
                                $get('training_institution_type'),
                                $record?->training_institution_id,
                            ))
                            ->searchable()
                            ->required(),
                        Select::make('sponsorship_id')
                            ->label(Labels::titleCase('Tajaan'))
                            ->options(fn ($record): array => LookupOptions::active(Sponsorship::class, $record?->sponsorship_id))
                            ->searchable()
                            ->required(),
                        Select::make('intake_month')
                            ->label(Labels::titleCase('Bulan sesi pengambilan'))
                            ->options(NurseProfileLookupCatalog::months())
                            ->required(),
                        Select::make('intake_year')
                            ->label(Labels::titleCase('Tahun sesi pengambilan'))
                            ->options(NurseProfileLookupCatalog::years())
                            ->required(),
                        DatePicker::make('training_started_on')->label(Labels::titleCase('Tarikh mula latihan')),
                        DatePicker::make('training_ended_on')->label(Labels::titleCase('Tarikh tamat latihan')),
                        DatePicker::make('board_exam_on')->label(Labels::titleCase('Tarikh peperiksaan lembaga'))->required(),
                    ]),
                Section::make(Labels::titleCase('Perkhidmatan'))
                    ->description('Gred, penempatan semasa, dan status jawatan.')
                    ->columns(['md' => 2])
                    ->schema([
                        Select::make('grade_id')->label(Labels::titleCase('Gred'))->relationship('grade', 'name')->searchable(),
                        TextInput::make('category')->label(Labels::titleCase('Kategori')),
                        Select::make('employment_status')->label(Labels::titleCase('Taraf jawatan'))->options([
                            'tetap' => 'Tetap',
                            'kontrak' => 'Kontrak',
                            'sementara' => 'Sementara',
                        ]),
                        Select::make('current_status')
                            ->label(Labels::titleCase('Status semasa'))
                            ->options(fn (?Nurse $record): array => $record?->isDeceased()
                                ? [NurseStatusCatalog::MENINGGAL => Labels::nurseStatus(NurseStatusCatalog::MENINGGAL)]
                                : LookupOptions::nurseStatuses($record?->current_status))
                            ->default(NurseStatusCatalog::AKTIF)
                            ->disabled(fn (?Nurse $record): bool => $record?->isDeceased() ?? false)
                            ->dehydrated(fn (?Nurse $record): bool => ! ($record?->isDeceased() ?? false)),
                        Select::make('facility_id')->label(Labels::titleCase('Fasiliti'))->relationship('facility', 'name', fn (Builder $query): Builder => $query->kkm())->searchable(),
                        Select::make('ward_id')->label(Labels::titleCase('Wad / unit'))->relationship('ward', 'name')->searchable(),
                        DatePicker::make('appointed_at')->label(Labels::titleCase('Tarikh lantikan')),
                    ]),
                Section::make(Labels::titleCase('Pendaftaran'))
                    ->description('Nombor LJM dan keperluan TPC.')
                    ->columns(['md' => 2])
                    ->schema([
                        TextInput::make('ljm_no')->label(Labels::titleCase('No. LJM')),
                        DatePicker::make('registration_date')->label(Labels::titleCase('Tarikh daftar')),
                        Toggle::make('requires_tpc')->label(Labels::titleCase('Memerlukan TPC')),
                    ]),
                Section::make(Labels::titleCase('Tatatertib'))
                    ->description('Bendera dan catatan dalaman untuk rekod rasmi.')
                    ->columns(['md' => 2])
                    ->schema([
                        Toggle::make('disciplinary_flag')->label(Labels::titleCase('Bendera tatatertib')),
                        Textarea::make('disciplinary_notes')->label(Labels::titleCase('Catatan tatatertib'))->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function institutionOptions(int|string|null $type, ?int $currentId = null): array
    {
        return TrainingInstitution::query()
            ->where(function (Builder $query) use ($currentId): void {
                $query->where('is_active', true);

                if ($currentId) {
                    $query->orWhereKey($currentId);
                }
            })
            ->when(filled($type), fn (Builder $query): Builder => $query->where('type', $type))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    private static function profilePhotoPlaceholder(): string
    {
        $icon = svg('heroicon-o-camera', 'fi-nurse-profile-photo-icon')->toHtml();

        return '<span class="fi-nurse-profile-photo-idle">'.$icon.'<span>Seret gambar atau pilih fail</span></span>';
    }
}
