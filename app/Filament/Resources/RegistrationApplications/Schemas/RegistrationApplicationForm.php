<?php

namespace App\Filament\Resources\RegistrationApplications\Schemas;

use App\Models\ApcType;
use App\Models\Payment;
use App\Models\RegistrationApplication;
use App\Support\Labels;
use App\Support\PaymentLedger;
use App\Support\Registration\ApcYears;
use App\Support\Registration\ApplicationKind;
use App\Support\Registration\CpdPoints;
use App\Support\Registration\RegistrationPresenter;
use App\Support\Registration\RegistrationWorkflow;
use App\Support\Registration\RonKind;
use App\Support\Workflow\AttachmentField;
use Closure;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * The nurse's own form. Drafts may be half finished, so required fields are only marked here and are checked by
 * RegistrationSubmission when the form is submitted. What is asked follows the answers, worked out by the same rules.
 */
class RegistrationApplicationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components(function (RegistrationApplication $record): array {
                $record->loadMissing('nurse.licenses.licenseType');

                return [
                    ...self::notices($record),
                    self::requestSection($record),
                    self::applicantSection($record),
                    ...($record->kind === 'NA' ? [self::lastApcSection($record), self::cpdSection($record)] : [self::reasonSection()]),
                    self::disciplineSection($record),
                    self::attachmentsSection($record),
                    self::declarationSection(),
                ];
            });
    }

    /**
     * @return list<Component>
     */
    private static function notices(RegistrationApplication $record): array
    {
        $presenter = new RegistrationPresenter($record, auth()->user());
        $return = $presenter->notice();

        return [
            ...($return ? [Callout::make($return['title'])->description($return['note'])->warning()] : []),
            ...array_map(fn (string $warning): Callout => Callout::make('Perhatian')->description($warning)->warning(), $presenter->warnings()),
        ];
    }

    private static function requestSection(RegistrationApplication $record): Section
    {
        return Section::make('Permohonan')
            ->columns(2)
            ->schema([
                $record->kind === 'NA' ? self::yearField($record) : self::yearsField($record),
                Select::make('apc_type_id')
                    ->label(Labels::titleCase('Kategori jururawat'))
                    ->options(fn (): array => ApcType::query()->where('is_active', true)->orderBy('id')->pluck('name', 'id')->all())
                    ->live()
                    ->markAsRequired()
                    ->disabled(self::isLocked($record, 'apc_type_id')),
                TextEntry::make('jenis')
                    ->label(Labels::titleCase('Jenis permohonan'))
                    ->state(fn (Get $get): string => self::summary($record, $get)['Jenis permohonan'] ?? '-'),
                TextEntry::make('bayaran')
                    ->label('Bayaran')
                    ->state(fn (Get $get): string => self::feeText($record, $get))
                    ->helperText(self::when($record, fn (RegistrationApplication $preview): ?string => ! $record->isPaid()
                        && ! PaymentLedger::simulationEnabled()
                        && ApplicationKind::for($record->kind)->fee($preview) !== null
                            ? 'Pembayaran dalam talian belum tersedia. Permohonan ini akan menunggu di langkah Bayaran.'
                            : null)),
            ]);
    }

    private static function yearField(RegistrationApplication $record): Select
    {
        $years = array_filter(array_unique([...ApplicationKind::for('NA')->openYears($record->nurse), $record->year]));
        sort($years);
        $thisYear = now()->year;

        return Select::make('year')
            ->label('Tahun APC')
            ->options(array_combine($years, array_map(strval(...), $years)))
            ->helperText(ApcYears::covering($record->nurse, 'APC', $thisYear)->isEmpty()
                ? "Jika APC {$thisYear} anda belum ada dalam rekod, minta HR rekodkannya dahulu."
                : null)
            ->live()
            ->markAsRequired()
            ->disabled(self::isLocked($record, 'year'));
    }

    private static function yearsField(RegistrationApplication $record): Select
    {
        $lengths = range(1, RonKind::MAX_YEARS);

        return Select::make('years')
            ->label('Tempoh RON')
            ->options(array_combine($lengths, array_map(
                fn (int $years): string => "{$years} tahun (hingga 31/12/".($record->year + $years - 1).')',
                $lengths,
            )))
            ->live()
            ->markAsRequired()
            ->disabled(self::isLocked($record, 'years'));
    }

    private static function applicantSection(RegistrationApplication $record): Section
    {
        $nurse = $record->nurse;

        return Section::make('Pemohon')
            ->description('Nama, No. KP, No. Pendaftaran LJM dan fasiliti diambil daripada profil anda. Minta HR kemas kini jika tidak betul.')
            ->columns(2)
            ->schema([
                TextEntry::make('nama')->label('Nama')->state($nurse->name),
                TextEntry::make('no_kp')->label('No. KP')->state($nurse->ic_no),
                TextEntry::make('no_ljm')->label('No. Pendaftaran LJM')->state($nurse->ljm_no),
                TextEntry::make('fasiliti')->label('Fasiliti')->state($nurse->facility?->name ?? '-'),
                self::text($record, 'alamat_surat', Textarea::class)->rows(3)->maxLength(500)->columnSpanFull(),
                self::text($record, 'telefon')->maxLength(30),
                self::text($record, 'emel')->email()->maxLength(255)->validationMessages(['email' => 'E-mel tidak sah.']),
                ...($record->kind === 'NA' ? [self::text($record, 'jawatan')->maxLength(150)] : []),
            ]);
    }

    /**
     * Without this question a nurse whose old APCs were never recorded would pass for a first-time applicant.
     */
    private static function lastApcSection(RegistrationApplication $record): Section
    {
        return Section::make('APC Terakhir')
            ->description('APC tahun sebelumnya tiada dalam rekod. Isi APC terakhir anda, atau biarkan kosong jika anda tidak pernah memegang APC.')
            ->visible(self::when($record, fn (RegistrationApplication $preview): bool => $preview->year !== null && ApcYears::asksForLastApc($preview->nurse, $preview->year)))
            ->columns(2)
            ->schema([
                self::text($record, 'no_apc_terakhir')->markAsRequired(false)->maxLength(50),
                self::text($record, 'tahun_apc_terakhir')->markAsRequired(false)->integer()->live(onBlur: true)
                    ->validationMessages(['integer' => 'Isi nombor bulat.']),
            ]);
    }

    private static function cpdSection(RegistrationApplication $record): Section
    {
        return Section::make('Mata CPD')
            ->visible(self::when($record, fn (RegistrationApplication $preview): bool => $preview->year !== null && CpdPoints::isRequired($preview)))
            ->columns(2)
            ->schema([
                TextEntry::make('mata_direkod')
                    ->label(Labels::titleCase('Mata dalam sistem'))
                    ->state(self::when($record, function (RegistrationApplication $preview): string {
                        [$from, $to] = CpdPoints::window($preview->year);

                        return CpdPoints::recorded($preview->nurse, $preview->year).' daripada '.CpdPoints::REQUIRED
                            ." mata yang diperlukan, bagi {$from->format('d/m/Y')} hingga {$to->format('d/m/Y')}";
                    })),
                self::text($record, 'mata_tambahan')->markAsRequired(false)->integer()->minValue(0)->maxValue(100)
                    ->helperText('Mata dalam borang CPD-LB yang belum ada dalam sistem. Majikan akan menyemaknya.')
                    ->validationMessages(['integer' => 'Isi nombor bulat.', 'min' => 'Nilai minimum ialah :min.', 'max' => 'Nilai maksimum ialah :max.']),
            ]);
    }

    private static function reasonSection(): Section
    {
        $detailLabel = fn (Get $get): ?string => RonKind::detailLabel($get('form_data.sebab'));

        return Section::make('Sebab Memohon RON')
            ->description('Matron dan HR tidak melihat permohonan RON anda.')
            ->columns(2)
            ->schema([
                Select::make('form_data.sebab')->label('Sebab')->options(RonKind::REASONS)->live()->markAsRequired(),
                TextInput::make('form_data.butiran_sebab')
                    ->label(fn (Get $get): ?string => Labels::titleCase($detailLabel($get) ?? 'Butiran'))
                    ->visible(fn (Get $get): bool => $detailLabel($get) !== null)
                    ->maxLength(500)
                    ->markAsRequired(),
            ]);
    }

    private static function disciplineSection(RegistrationApplication $record): Section
    {
        $fields = ApplicationKind::for($record->kind)->fields();

        return Section::make('Tatatertib')
            ->schema([
                Radio::make('form_data.pernah_tatatertib')
                    ->label($fields['pernah_tatatertib'])
                    ->options(['tidak' => 'Tidak', 'ya' => 'Ya'])
                    ->inline()
                    ->live()
                    ->markAsRequired(),
                self::text($record, 'butiran_tatatertib', Textarea::class)
                    ->rows(3)
                    ->maxLength(1000)
                    ->visible(fn (Get $get): bool => $get('form_data.pernah_tatatertib') === 'ya'),
            ]);
    }

    private static function attachmentsSection(RegistrationApplication $record): Section
    {
        return Section::make('Lampiran')
            ->description('Semua salinan mesti diakui sah. PDF, JPG atau PNG, maksimum 10 MB sefail. Setiap lampiran boleh mengandungi beberapa fail.')
            ->columns(2)
            ->schema(array_map(
                fn (string $name): FileUpload => self::attachmentField($record, $name),
                ApplicationKind::for($record->kind)->attachmentNames(),
            ));
    }

    /**
     * Every attachment the kind may ask for is on the form, but only those the answers call for are shown and saved.
     */
    private static function attachmentField(RegistrationApplication $record, string $name): FileUpload
    {
        $attachment = self::when($record, fn (RegistrationApplication $preview): ?array => ApplicationKind::for($preview->kind)->attachments($preview)[$name] ?? null);

        return AttachmentField::make("attachments.{$name}", $record->storageDirectory())
            ->label(fn (Get $get): string => $attachment($get)['label'] ?? '')
            ->visible(fn (Get $get): bool => $attachment($get) !== null)
            ->markAsRequired(fn (Get $get): bool => $attachment($get)['isRequired'] ?? false)
            ->multiple()
            ->storeFileNamesIn("attachment_names.{$name}")
            ->preventFilePathTampering();
    }

    private static function declarationSection(): Section
    {
        return Section::make('Pengakuan')
            ->schema([
                Checkbox::make('declaration_accepted')
                    ->label('Saya mengaku bahawa semua maklumat dan lampiran yang diberikan adalah benar.')
                    ->helperText('Tarikh pengakuan direkod semasa permohonan dihantar.')
                    ->markAsRequired(),
            ]);
    }

    /**
     * @param  class-string<Field>  $type
     */
    private static function text(RegistrationApplication $record, string $field, string $type = TextInput::class): Field
    {
        return $type::make("form_data.{$field}")
            ->label(Labels::titleCase(ApplicationKind::for($record->kind)->fields()[$field]))
            ->markAsRequired();
    }

    private static function isLocked(RegistrationApplication $record, string $field): bool
    {
        return in_array($field, RegistrationWorkflow::lockedFields($record), true);
    }

    /**
     * @return array<string, string|null>
     */
    private static function summary(RegistrationApplication $record, Get $get): array
    {
        $preview = self::preview($record, $get);

        return ApplicationKind::for($record->kind)->summary($preview);
    }

    private static function feeText(RegistrationApplication $record, Get $get): string
    {
        if ($record->isPaid()) {
            return 'Sudah dibayar';
        }

        $preview = self::preview($record, $get);

        if ($preview->apc_type_id === null) {
            return 'Pilih kategori jururawat dahulu';
        }

        $fee = ApplicationKind::for($record->kind)->fee($preview);

        return $fee === null ? 'Tiada bayaran' : "{$fee[0]}: ".(new Payment(['amount_sen' => $fee[1]]))->amountLabel();
    }

    /**
     * A closure for a component that depends on what the application would be with the answers now on the form.
     *
     * @template T
     *
     * @param  Closure(RegistrationApplication): T  $callback
     * @return Closure(Get): T
     */
    private static function when(RegistrationApplication $record, Closure $callback): Closure
    {
        return fn (Get $get): mixed => $callback(self::preview($record, $get));
    }

    private static function preview(RegistrationApplication $record, Get $get): RegistrationApplication
    {
        $preview = (clone $record)->unsetRelation('apcType')->fill([
            'year' => $record->kind === 'NA' ? $get('year') : $record->year,
            'years' => $get('years') ?? $record->years,
            'apc_type_id' => $get('apc_type_id'),
            'form_data' => $get('form_data') ?? [],
        ]);

        return $preview->fill(ApplicationKind::for($record->kind)->snapshot($preview));
    }
}
