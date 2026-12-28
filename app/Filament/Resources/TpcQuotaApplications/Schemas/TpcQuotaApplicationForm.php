<?php

namespace App\Filament\Resources\TpcQuotaApplications\Schemas;

use App\Models\TpcQuotaApplication;
use App\Support\Labels;
use App\Support\Tpc\QuotaEligibility;
use App\Support\Tpc\QuotaFormCatalog;
use App\Support\Tpc\QuotaRatio;
use App\Support\Tpc\QuotaSubmission;
use App\Support\Workflow\AttachmentField;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * The facility's quota form. Drafts may be half finished, so required fields are only marked here and are checked by
 * QuotaSubmission when the form is submitted.
 */
class TpcQuotaApplicationForm
{
    /**
     * @var array<string, string>
     */
    private const REQUESTED_LABELS = [
        'NK' => 'Bilangan JTWA dipohon',
        'RK' => 'Jumlah kuota dipohon bagi tempoh baharu',
        'AK' => 'Bilangan tambahan dipohon',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components(fn (TpcQuotaApplication $record): array => [
                self::returnedNotice($record),
                self::detailsSection($record),
                self::legacyQuotaSection($record),
                self::staffSection($record),
                self::attachmentsSection($record),
                self::declarationSection(),
            ]);
    }

    private static function returnedNotice(TpcQuotaApplication $record): Component
    {
        $return = $record->lastReturn();

        return Callout::make($return ? "Dipulangkan {$return->created_at->format('d/m/Y')}" : null)
            ->description($return?->note)
            ->warning()
            ->visible($return !== null);
    }

    private static function detailsSection(TpcQuotaApplication $record): Section
    {
        $labels = array_diff_key(QuotaFormCatalog::DETAILS[$record->form], ['asing_sedia_ada' => true]);

        return Section::make('Maklumat Fasiliti')
            ->description("Borang {$record->form}")
            ->columns(2)
            ->schema(array_map(
                fn (string $field, string $label): Field => self::detailField($field, $label),
                array_keys($labels),
                $labels,
            ));
    }

    private static function detailField(string $field, string $label): Field
    {
        $name = "form_data.{$field}";

        return match ($field) {
            'alamat' => Textarea::make($name)->label(Labels::titleCase($label))->rows(3)->maxLength(1000)->markAsRequired()->columnSpanFull(),
            'lesen_tarikh' => DatePicker::make($name)->label(Labels::titleCase($label))->markAsRequired(),
            'katil_diluluskan', 'katil_beroperasi' => self::countField($name, $label)->markAsRequired(),
            'bor' => TextInput::make($name)->label(Labels::titleCase($label))->numeric()->minValue(0)->maxValue(100)->markAsRequired()
                ->validationMessages(['numeric' => 'Isi nombor.', 'min' => 'Nilai minimum ialah :min.', 'max' => 'Nilai maksimum ialah :max.']),
            default => TextInput::make($name)->label(Labels::titleCase($label))->maxLength(255)->markAsRequired($field !== 'faks'),
        };
    }

    private static function legacyQuotaSection(TpcQuotaApplication $record): Section
    {
        return Section::make('Kuota Terdahulu')
            ->description('Kuota fasiliti ini belum direkod dalam sistem. Isi butiran daripada surat kelulusan terdahulu.')
            ->visible(self::usesLegacyQuota($record))
            ->columns(3)
            ->schema([
                TextInput::make('legacy_letter_no')->label(Labels::titleCase('No. surat kelulusan'))->maxLength(255)->markAsRequired(),
                self::countField('legacy_count', 'Bilangan diluluskan')->markAsRequired()->live(onBlur: true),
                DatePicker::make('legacy_expires_on')->label(Labels::titleCase('Tarikh tamat'))->markAsRequired(),
            ]);
    }

    private static function staffSection(TpcQuotaApplication $record): Section
    {
        $isInstitution = $record->form === 'GLO-2';

        return Section::make($isInstitution ? 'Tenaga Pengajar' : 'Jururawat')
            ->columns(2)
            ->schema([
                self::countField('form_data.asing_sedia_ada', QuotaFormCatalog::DETAILS[$record->form]['asing_sedia_ada'])
                    ->markAsRequired()
                    ->live(onBlur: true),
                self::countField('requested_count', self::REQUESTED_LABELS[$record->type])
                    ->minValue(1)
                    ->markAsRequired()
                    ->live(onBlur: true),
                self::ratioNotice(),
                ...($isInstitution ? self::institutionLists() : self::employerLists()),
            ]);
    }

    /**
     * The 40% limit applied to the figures as they are being typed. It warns but never stops the application.
     */
    private static function ratioNotice(): Callout
    {
        $ratio = function (Get $get, TpcQuotaApplication $record): QuotaRatio {
            $typed = clone $record;

            return QuotaRatio::for($typed->forceFill([
                'form_data' => $get('form_data') ?? [],
                'requested_count' => (int) $get('requested_count'),
                'legacy_count' => (int) $get('legacy_count'),
            ]));
        };

        $isReady = fn (Get $get, TpcQuotaApplication $record): bool => $ratio($get, $record)->local > 0 && filled($get('requested_count'));

        return Callout::make(fn (Get $get, TpcQuotaApplication $record): string => $isReady($get, $record)
            ? 'Had 40%: '.$ratio($get, $record)->verdict()
            : 'Isi bilangan jururawat untuk melihat had')
            ->description(fn (Get $get, TpcQuotaApplication $record): string => match (true) {
                ! $isReady($get, $record) => 'Jururawat asing dihadkan kepada 40% daripada jururawat tempatan.',
                $ratio($get, $record)->isWithinLimit() => $ratio($get, $record)->summary(),
                default => "{$ratio($get, $record)->summary()}. Permohonan masih boleh dihantar.",
            })
            ->status(fn (Get $get, TpcQuotaApplication $record): string => match (true) {
                ! $isReady($get, $record) => 'info',
                $ratio($get, $record)->isWithinLimit() => 'success',
                default => 'warning',
            })
            ->columnSpanFull();
    }

    /**
     * @return list<Component>
     */
    private static function employerLists(): array
    {
        return [
            Repeater::make('form_data.disiplin')
                ->label(Labels::titleCase('Taburan mengikut disiplin'))
                // Equal columns, or one with a short heading has no room for its numbers.
                ->extraAttributes(['class' => 'fi-tpc-disciplines'])
                ->table([
                    TableColumn::make(Labels::titleCase('Disiplin'))->width('16%'),
                    ...array_map(fn (string $label): TableColumn => TableColumn::make($label)->wrapHeader()->width('10.5%'), array_values(QuotaFormCatalog::DISCIPLINE_COLUMNS)),
                ])
                ->schema([
                    Hidden::make('kod'),
                    Text::make(fn (Get $get): string => QuotaFormCatalog::DISCIPLINES[$get('kod')] ?? '-'),
                    ...array_map(
                        fn (string $column, string $label): TextInput => self::countField($column, $label)
                            ->live(onBlur: true, condition: $column === 'sedia_ada_malaysia'),
                        array_keys(QuotaFormCatalog::DISCIPLINE_COLUMNS),
                        QuotaFormCatalog::DISCIPLINE_COLUMNS,
                    ),
                ])
                ->addable(false)
                ->deletable(false)
                ->reorderable(false)
                ->markAsRequired()
                ->columnSpanFull(),
            self::peopleTable('senarai_asing', 'Senarai jururawat asing', QuotaFormCatalog::FOREIGN_NURSE_COLUMNS, 'Tambah jururawat asing'),
        ];
    }

    /**
     * @return list<Component>
     */
    private static function institutionLists(): array
    {
        return [
            ...array_map(
                fn (string $list, string $label): Repeater => Repeater::make("form_data.{$list}")
                    ->label(Labels::titleCase($label))
                    ->schema(self::teacherFields())
                    ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
                    ->itemLabel(fn (array $state): ?string => $state['nama'] ?? null)
                    ->collapsible()
                    ->defaultItems(0)
                    ->reorderable(false)
                    ->addActionLabel('Tambah pengajar')
                    ->columnSpanFull(),
                array_keys(QuotaFormCatalog::TEACHER_LISTS),
                QuotaFormCatalog::TEACHER_LISTS,
            ),
            self::peopleTable('bukan_kejururawatan', 'Pengajar bukan kejururawatan', QuotaFormCatalog::OTHER_TEACHER_COLUMNS, 'Tambah pengajar'),
        ];
    }

    /**
     * @return list<Field>
     */
    private static function teacherFields(): array
    {
        return array_map(
            fn (string $column, string $label): Field => match ($column) {
                'nama' => TextInput::make($column)->label(Labels::titleCase($label))->maxLength(255)->markAsRequired()->live(onBlur: true),
                'no_kp' => TextInput::make($column)->label(Labels::titleCase($label))->maxLength(20)->markAsRequired(),
                'apc_tahun' => TextInput::make($column)->label(Labels::titleCase($label))->integer()->minValue(1950)->maxValue(2100),
                'tarikh_lulus' => DatePicker::make($column)->label(Labels::titleCase($label)),
                'tm_jenis' => Select::make($column)->label(Labels::titleCase($label))->options(QuotaFormCatalog::TEACHING_METHODOLOGIES),
                default => TextInput::make($column)->label(Labels::titleCase($label))->maxLength(255),
            },
            array_keys(QuotaFormCatalog::TEACHER_COLUMNS),
            QuotaFormCatalog::TEACHER_COLUMNS,
        );
    }

    /**
     * @param  array<string, string>  $columns
     */
    private static function peopleTable(string $list, string $label, array $columns, string $addLabel): Repeater
    {
        return Repeater::make("form_data.{$list}")
            ->label(Labels::titleCase($label))
            ->table(array_map(fn (string $column): TableColumn => TableColumn::make(Labels::titleCase($column)), array_values($columns)))
            ->schema(array_map(
                fn (string $column, string $columnLabel): TextInput => TextInput::make($column)->label(Labels::titleCase($columnLabel))->maxLength(255),
                array_keys($columns),
                $columns,
            ))
            ->defaultItems(0)
            ->reorderable(false)
            ->addActionLabel($addLabel)
            ->columnSpanFull();
    }

    private static function attachmentsSection(TpcQuotaApplication $record): Section
    {
        $kinds = QuotaFormCatalog::requiredAttachments($record->form, $record->type, usesLegacyQuota: true);

        return Section::make('Lampiran')
            ->description('Semua salinan mesti diakui sah. PDF, JPG atau PNG, maksimum 10 MB sefail. Setiap lampiran boleh mengandungi beberapa fail.')
            ->columns(2)
            ->schema(array_map(
                fn (string $kind): FileUpload => self::attachmentField($record, $kind)
                    ->visible($kind !== 'surat_terdahulu' || self::usesLegacyQuota($record)),
                $kinds,
            ));
    }

    private static function attachmentField(TpcQuotaApplication $record, string $kind): FileUpload
    {
        return AttachmentField::make("attachments.{$kind}", $record->storageDirectory())
            ->label(QuotaFormCatalog::ATTACHMENTS[$kind])
            ->helperText($kind === 'iklan'
                ? 'Sekurang-kurangnya sekali seminggu selama 3 minggu berturut-turut dalam akhbar tempatan, atau 2 akhbar tempatan dan 1 jobstreet.com.'
                : null)
            ->multiple()
            ->storeFileNamesIn("attachment_names.{$kind}")
            ->preventFilePathTampering()
            ->markAsRequired();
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

    private static function countField(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label(Labels::titleCase($label))
            ->integer()
            ->minValue(0)
            ->maxValue(QuotaSubmission::MAX_COUNT)
            ->validationMessages([
                'integer' => 'Isi nombor bulat.',
                'min' => 'Nilai minimum ialah :min.',
                'max' => 'Nilai maksimum ialah :max.',
            ]);
    }

    private static function usesLegacyQuota(TpcQuotaApplication $record): bool
    {
        return QuotaEligibility::usesLegacyQuota($record->facility, $record->type);
    }
}
