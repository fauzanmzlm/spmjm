<?php

namespace App\Filament\Resources\TpcCertificateApplications\Schemas;

use App\Models\MaritalStatus;
use App\Models\TpcCertificateApplication;
use App\Support\Labels;
use App\Support\Tpc\AttachmentField;
use App\Support\Tpc\CertificateFormCatalog;
use App\Support\Tpc\CertificateSubmission;
use App\Support\Tpc\Nationalities;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

/**
 * The facility's form for one foreign nurse. Drafts may be half finished, so required fields are only marked here and
 * are checked by CertificateSubmission when the form is submitted.
 */
class TpcCertificateApplicationForm
{
    /**
     * @var array<string, list<string>>
     */
    private const SECTIONS = [
        'Maklumat Jururawat' => [
            'nama', 'pasport', 'warganegara', 'jantina', 'tarikh_lahir', 'tempat_lahir', 'taraf_perkahwinan', 'nama_sebelum_kahwin',
            'alamat_tetap', 'alamat_surat', 'telefon', 'emel',
        ],
        'Kelayakan' => ['kelayakan', 'institusi_latihan', 'alamat_institusi', 'latihan_mula', 'latihan_tamat', 'pos_basik', 'pengalaman_tahun'],
        'Pendaftaran di Negara Asal' => ['lembaga_asal', 'no_daftar_asal', 'tarikh_daftar_asal'],
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components(fn (TpcCertificateApplication $record): array => [
                self::returnedNotice($record),
                self::legacyCertificateSection($record),
                ...self::fieldSections($record),
                self::attachmentsSection($record),
                self::declarationSection(),
            ]);
    }

    private static function returnedNotice(TpcCertificateApplication $record): Component
    {
        $return = $record->lastReturn();

        return Callout::make($return ? "Dipulangkan {$return->created_at->format('d/m/Y')}" : null)
            ->description($return?->note)
            ->warning()
            ->visible($return !== null);
    }

    private static function legacyCertificateSection(TpcCertificateApplication $record): Section
    {
        return Section::make('Sijil Terdahulu')
            ->description('Jururawat ini belum direkod dalam sistem. Isi butiran daripada kad TPC lama.')
            ->visible($record->usesLegacyCertificate())
            ->columns(3)
            ->schema([
                TextInput::make('legacy_tpc_no')->label(Labels::titleCase('No. TPC'))->placeholder('T1234')->maxLength(20)->markAsRequired(),
                DatePicker::make('legacy_first_certified_on')->label(Labels::titleCase('Tarikh TPC pertama'))->markAsRequired(),
                DatePicker::make('legacy_expires_on')->label(Labels::titleCase('Tarikh tamat sijil lama'))->markAsRequired(),
            ]);
    }

    /**
     * @return list<Section>
     */
    private static function fieldSections(TpcCertificateApplication $record): array
    {
        $asked = CertificateFormCatalog::fieldsFor($record->type);
        $sections = [];

        foreach (self::SECTIONS as $title => $fields) {
            $fields = array_values(array_intersect($fields, $asked));

            if ($fields !== []) {
                $sections[] = Section::make($title)
                    ->columns(2)
                    ->schema([
                        ...array_map(fn (string $field): Field => self::field($record, $field), $fields),
                        ...($title === 'Maklumat Jururawat' ? [self::xpatsField()] : []),
                    ]);
            }
        }

        return $sections;
    }

    private static function field(TpcCertificateApplication $record, string $field): Field
    {
        $isLocked = $record->nurse !== null && in_array($field, CertificateFormCatalog::IDENTITY_FIELDS, true);

        return self::input($field)
            ->label(Labels::titleCase(CertificateFormCatalog::FIELDS[$field]))
            ->markAsRequired(! in_array($field, CertificateFormCatalog::OPTIONAL_FIELDS, true))
            ->disabled($isLocked);
    }

    private static function input(string $field): Field
    {
        $name = "form_data.{$field}";

        return match ($field) {
            'nama' => TextInput::make($name)->maxLength(255)->columnSpanFull(),
            'pasport' => TextInput::make($name)->maxLength(30),
            'warganegara' => Select::make($name)->options(Nationalities::options())->searchable(),
            'jantina' => Select::make($name)->options(CertificateFormCatalog::GENDERS),
            'taraf_perkahwinan' => Select::make($name)->options(fn (): array => MaritalStatus::query()->where('is_active', true)->orderBy('id')->pluck('name', 'name')->all()),
            'kelayakan' => Select::make($name)->options(CertificateFormCatalog::QUALIFICATIONS),
            'alamat_tetap', 'alamat_surat', 'alamat_institusi' => Textarea::make($name)->rows(3)->maxLength(1000),
            'emel' => TextInput::make($name)->email()->maxLength(255)->validationMessages(['email' => 'E-mel tidak sah.']),
            'pengalaman_tahun' => TextInput::make($name)->integer()->minValue(0)->maxValue(CertificateSubmission::MAX_EXPERIENCE_YEARS)
                ->validationMessages(['integer' => 'Isi nombor bulat.', 'min' => 'Nilai minimum ialah :min.', 'max' => 'Nilai maksimum ialah :max.']),
            'tarikh_lahir', 'latihan_mula', 'latihan_tamat', 'tarikh_daftar_asal' => DatePicker::make($name),
            default => TextInput::make($name)->maxLength(255),
        };
    }

    private static function xpatsField(): TextInput
    {
        return TextInput::make('xpats_ref')
            ->label('No. Rujukan XPats')
            ->helperText('Jika ada. Isi jika permohonan ini juga dibuat melalui XPats Gateway.')
            ->maxLength(255);
    }

    private static function attachmentsSection(TpcCertificateApplication $record): Section
    {
        $required = array_diff(CertificateFormCatalog::requiredAttachments($record), ['gambar']);

        return Section::make('Lampiran')
            ->description('Semua salinan mesti diakui sah. PDF, JPG atau PNG, maksimum 10 MB sefail. Setiap lampiran boleh mengandungi beberapa fail.'
                .($record->type === 'NT' ? ' VOR, VOT dan surat Good Standing dihantar terus oleh lembaga atau kolej asal kepada LJM.' : ''))
            ->columns(2)
            ->schema([
                self::photoField($record),
                ...array_map(fn (string $kind): FileUpload => self::attachmentField($record, $kind)->markAsRequired(), array_values($required)),
                ...array_map(fn (string $kind): FileUpload => self::attachmentField($record, $kind), CertificateFormCatalog::optionalAttachments($record)),
            ]);
    }

    /**
     * Printed on the card. The browser turns a phone's photo upright and cuts it to size before sending it.
     */
    private static function photoField(TpcCertificateApplication $record): FileUpload
    {
        return AttachmentField::make('attachments.gambar', $record->storageDirectory())
            ->label(CertificateFormCatalog::ATTACHMENTS['gambar'])
            ->helperText('JPG atau PNG. Wajah di tengah, latar belakang cerah. Gambar dipotong kepada 35 × 45 mm dan dicetak pada kad TPC.')
            ->acceptedFileTypes(['image/jpeg', 'image/png'])
            ->previewable()
            ->imagePreviewHeight('200')
            ->rule(Rule::dimensions()->ratio(35 / 45))
            ->imageAspectRatio('35:45')
            ->automaticallyCropImagesToAspectRatio()
            ->automaticallyResizeImagesMode('cover')
            ->automaticallyResizeImagesToWidth('413')
            ->automaticallyResizeImagesToHeight('531')
            ->storeFileNamesIn('attachment_names.gambar')
            ->preventFilePathTampering()
            ->validationMessages([
                'mimetypes' => 'Gambar mesti dalam format JPG atau PNG.',
                'max' => 'Saiz fail tidak boleh melebihi 10 MB.',
                'dimensions' => 'Gunakan gambar ukuran pasport (35 × 45 mm).',
            ])
            ->markAsRequired()
            ->columnSpanFull();
    }

    private static function attachmentField(TpcCertificateApplication $record, string $kind): FileUpload
    {
        return AttachmentField::make("attachments.{$kind}", $record->storageDirectory())
            ->label(CertificateFormCatalog::ATTACHMENTS[$kind])
            ->multiple()
            ->storeFileNamesIn("attachment_names.{$kind}")
            ->preventFilePathTampering();
    }

    private static function declarationSection(): Section
    {
        return Section::make('Pengakuan')
            ->columns(2)
            ->schema([
                TextInput::make('declaration_name')->label(Labels::titleCase('Nama'))->maxLength(255)->markAsRequired(),
                TextInput::make('declaration_position')->label(Labels::titleCase('Jawatan'))->maxLength(255)->markAsRequired(),
                Checkbox::make('declaration_accepted')
                    ->label('Saya mengaku bahawa semua maklumat dan lampiran yang diberikan adalah benar.')
                    ->helperText('Tarikh pengakuan direkod semasa permohonan dihantar.')
                    ->markAsRequired()
                    ->columnSpanFull(),
            ]);
    }
}
