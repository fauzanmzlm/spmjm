<?php

namespace App\Support;

use App\Models\Nurse;
use App\Models\NurseAcademicQualification;
use App\Models\NurseCpdRecord;
use App\Models\NurseCredential;
use App\Models\NurseDocument;
use App\Models\NurseEmployer;
use App\Models\NurseLicense;
use App\Models\NursePlacement;
use App\Models\NurseProfessionalQualification;
use App\Models\NurseSickLeave;
use App\Models\NurseWorkExperience;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;

/**
 * Printable version of the nurse profile page. It shows what the viewer may see on screen, with the same masking.
 *
 * @phpstan-type Cell string|array{text: string, tone: 'success'|'warning'|'danger'|'muted'}
 * @phpstan-type FieldSection array{type: 'fields', title: string, fields: array<string, string>}
 * @phpstan-type TableSection array{type: 'table', title: string, columns: array<string, int>, rows: list<list<Cell>>, summary: string|null}
 */
class NurseProfilePdf
{
    private const FOOTER_COLOR = [0.42, 0.45, 0.5];

    public static function make(Nurse $nurse, User $user, bool $isBrief = false): PdfDocument
    {
        $pdf = Pdf::loadView('reports.nurse-profile', self::data($nurse, $user, $isBrief))->setPaper('a4');
        $pdf->render();

        $canvas = $pdf->getDomPDF()->getCanvas();
        $font = $pdf->getDomPDF()->getFontMetrics()->getFont('Helvetica');
        $textWidth = $pdf->getDomPDF()->getFontMetrics()->getTextWidth('Halaman 1 / 1', $font, 7);
        $canvas->page_text($canvas->get_width() - 31.5 - $textWidth, $canvas->get_height() - 29, 'Halaman {PAGE_NUM} / {PAGE_COUNT}', $font, 7, self::FOOTER_COLOR);

        return $pdf;
    }

    /**
     * @return array{
     *     profile: array<string, mixed>,
     *     nurse: Nurse,
     *     isBrief: bool,
     *     photo: string|null,
     *     sections: list<FieldSection|TableSection>,
     *     printedBy: string,
     *     printedAt: string
     * }
     */
    public static function data(Nurse $nurse, User $user, bool $isBrief = false): array
    {
        $profile = NurseProfile::present($nurse, $user);
        $nurse->loadMissing([
            'placements.supervisor',
            'credentials.specialization',
            'credentials.ward',
            'cpdRecords.trainingType',
        ]);

        return [
            'profile' => $profile,
            'nurse' => $nurse,
            'isBrief' => $isBrief,
            'photo' => self::photo($nurse),
            'sections' => $isBrief ? self::briefSections($nurse, $profile) : self::sections($nurse, $profile),
            'printedBy' => $user->name.' ('.Labels::role($user->role).')',
            'printedAt' => now()->format('d/m/Y, H:i'),
        ];
    }

    /**
     * One-page version: only sections of a fixed length, so a long history cannot push it onto a second page.
     *
     * @param  array<string, mixed>  $profile
     * @return list<FieldSection>
     */
    private static function briefSections(Nurse $nurse, array $profile): array
    {
        $license = LicenseRules::currentLicense($nurse);
        $professional = $profile['professionalQualifications']->first();
        $academic = $profile['educations']->first();

        return [
            self::fields('Maklumat Peribadi', [
                'No. KP' => $profile['icNo'],
                'No. pasport' => $profile['passportNo'],
                'Tarikh lahir' => self::date($nurse->date_of_birth),
                'Umur' => $nurse->age() === null ? null : $nurse->age().' tahun',
                'Jantina' => $nurse->gender,
                'Warganegara' => $nurse->nationalityCountry?->name ?: $nurse->nationality,
                'Telefon bimbit' => $nurse->phone,
                'E-mel' => $nurse->email,
                'Nama waris' => $nurse->emergency_name,
                'Telefon waris' => $nurse->emergency_phone,
            ]),
            self::fields('Perkhidmatan dan Pendaftaran', [
                'Kategori' => $nurse->category,
                'Gred' => $nurse->grade?->name,
                'Fasiliti' => $nurse->facility?->name,
                'Wad' => $nurse->ward?->name,
                'Tarikh lantikan' => self::date($nurse->appointed_at),
                'Status' => $profile['statusLabel'],
                'No. LJM' => $nurse->ljm_no,
                'Tarikh daftar' => self::date($nurse->registration_date),
            ]),
            self::fields('Lesen Semasa', [
                'Jenis' => $license ? self::licenseType($license) : null,
                'No. lesen' => $license?->license_no,
                'Dikeluarkan' => self::date($license?->issued_at),
                'Luput' => self::date($license?->expires_at),
            ]),
            self::fields('Kelayakan dan CPD', [
                'Ikhtisas terkini' => $professional ? implode(' · ', array_filter([$professional->qualificationName(), $professional->field])) : null,
                'Akademik terkini' => $academic?->qualificationName(),
                'Jumlah jam CPD' => self::hours($nurse->cpdRecords->sum('hours')),
                'Bilangan latihan' => $nurse->cpdRecords->count(),
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return list<FieldSection|TableSection>
     */
    private static function sections(Nurse $nurse, array $profile): array
    {
        return [
            self::personal($nurse, $profile),
            self::contact($nurse, $profile),
            self::service($nurse, $profile),
            self::training($nurse),
            self::table('Kelayakan Ikhtisas', ['Tahap kelayakan' => 28, 'Bidang' => 26, 'Institusi' => 28, 'Tarikh' => 18], $profile['professionalQualifications']
                ->map(fn (NurseProfessionalQualification $record): array => [
                    $record->qualificationName(),
                    self::text($record->field),
                    self::text($record->institution),
                    self::date($record->qualified_at, $record->year),
                ])->all()),
            self::table('Kelayakan Akademik', ['Nama kelayakan' => 54, 'Institusi' => 28, 'Tarikh' => 18], $profile['educations']
                ->map(fn (NurseAcademicQualification $record): array => [
                    $record->qualificationName(),
                    self::text($record->institution),
                    self::date($record->qualified_at, $record->year),
                ])->all()),
            self::licenses($nurse),
            self::placements($nurse),
            self::table('Pengalaman Bekerja', ['Bidang' => 36, 'Sebagai' => 36, 'Dari' => 14, 'Hingga' => 14], $profile['workExperiences']
                ->map(fn (NurseWorkExperience $record): array => [
                    self::text($record->workField?->name),
                    self::text($record->jobTitle?->name),
                    self::date($record->started_on),
                    self::date($record->ended_on),
                ])->all()),
            self::table('Majikan', ['Nama majikan' => 64, 'Tempoh sah laku' => 18, 'Tarikh tamat' => 18], $profile['employers']
                ->map(fn (NurseEmployer $record): array => [
                    self::text($record->employer_name),
                    self::date($record->valid_from),
                    self::date($record->expires_at),
                ])->all()),
            self::table('Credentialing', ['Prosedur' => 28, 'Pos Basik' => 18, 'Wad' => 18, 'Tahap' => 11, 'Penilaian semula' => 14, 'Status' => 11], $nurse->credentials
                ->sortByDesc('granted_at')
                ->map(fn (NurseCredential $record): array => [
                    self::text($record->procedure_name),
                    self::text($record->specialization?->name),
                    self::text($record->ward?->name),
                    Labels::privilege($record->privilege_level),
                    self::date($record->reassessment_date),
                    self::status($record->status, $record->status === 'aktif' ? 'success' : 'muted'),
                ])->all()),
            self::cpd($nurse),
            self::sickLeaves($profile),
            self::transcript($profile),
            self::documents($nurse),
        ];
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return FieldSection
     */
    private static function personal(Nurse $nurse, array $profile): array
    {
        $fields = [
            'Nama' => $nurse->name,
            'No. KP' => $profile['icNo'],
            'No. pasport' => $profile['passportNo'],
            'No. tentera' => $nurse->army_no,
            'Tarikh lahir' => self::date($nurse->date_of_birth),
            'Umur' => $nurse->age() === null ? null : $nurse->age().' tahun',
            'Tempat lahir' => $nurse->place_of_birth,
            'Jantina' => $nurse->gender,
            'Bangsa' => $nurse->race?->name,
            'Agama' => $nurse->religion?->name,
            'Taraf perkahwinan' => $nurse->maritalStatus?->name,
            'Warganegara' => $nurse->nationalityCountry?->name ?: $nurse->nationality,
            'Penduduk tetap' => $nurse->is_permanent_resident ? 'Ya' : 'Tidak',
        ];

        if ($profile['canSeeSensitive']) {
            $fields['Tatatertib'] = $nurse->disciplinary_flag ? 'Ada bendera' : 'Tiada';
        }

        return self::fields('Maklumat Peribadi', $fields);
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return FieldSection
     */
    private static function contact(Nurse $nurse, array $profile): array
    {
        return self::fields('Hubungan dan Kecemasan', [
            'Telefon bimbit' => $nurse->phone,
            'Telefon rumah' => $nurse->home_phone,
            'E-mel' => $nurse->email,
            'Nama waris' => $nurse->emergency_name,
            'Hubungan waris' => $nurse->emergency_relation,
            'Telefon waris' => $nurse->emergency_phone,
            'Alamat tetap' => $profile['canSeeSensitive']
                ? self::address($nurse->address, $nurse->address_postcode, $nurse->address_city, $nurse->addressCountry?->name)
                : $profile['address'],
            'Alamat surat-menyurat' => $profile['canSeeSensitive']
                ? self::address($nurse->mailing_address, $nurse->mailing_postcode, $nurse->mailing_city, $nurse->mailingState?->name)
                : $profile['mailingAddress'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return FieldSection
     */
    private static function service(Nurse $nurse, array $profile): array
    {
        $fields = [
            'No. staf' => $nurse->staff_no,
            'Kategori' => $nurse->category,
            'Gred' => $nurse->grade?->name,
            'Taraf jawatan' => $profile['employmentLabel'],
            'Fasiliti' => $nurse->facility?->name,
            'Wad' => $nurse->ward?->name,
            'Tarikh lantikan' => self::date($nurse->appointed_at),
            'Status' => $profile['statusLabel'],
            'No. LJM' => $nurse->ljm_no,
            'Tarikh daftar' => self::date($nurse->registration_date),
            'Sijil sementara' => $nurse->requires_tpc ? 'Diperlukan' : 'Tidak diperlukan',
        ];

        if ($nurse->isDeceased()) {
            $fields['Tarikh meninggal'] = $profile['diedOn'];
            $fields['Keterangan'] = $profile['deathNotes'];
        }

        return self::fields('Perkhidmatan dan Pendaftaran', $fields);
    }

    /**
     * @return FieldSection
     */
    private static function training(Nurse $nurse): array
    {
        return self::fields('Maklumat Latihan', [
            'Jenis kolej/institusi' => $nurse->trainingInstitutionTypeLabel(),
            'Kolej/institusi' => $nurse->trainingInstitution?->name,
            'Tajaan' => $nurse->sponsorship?->name,
            'Sesi pengambilan' => $nurse->intakeSessionLabel(),
            'Mula latihan' => self::date($nurse->training_started_on),
            'Tamat latihan' => self::date($nurse->training_ended_on),
            'Peperiksaan lembaga' => self::date($nurse->board_exam_on),
        ]);
    }

    /**
     * @return TableSection
     */
    private static function licenses(Nurse $nurse): array
    {
        return self::table(
            'Rekod Lesen (APC/RON/TPC)',
            ['Jenis' => 20, 'No. lesen' => 14, 'Dikeluarkan' => 12, 'Luput' => 12, 'Tempat amalan' => 23, 'Mata CPD' => 9, 'Status' => 10],
            $nurse->licenses
                ->sortBy([['expires_at', 'desc'], ['id', 'desc']])
                ->map(function (NurseLicense $record): array {
                    $isExpired = $record->status === 'aktif' && $record->expires_at?->lt(now()->startOfDay());
                    $status = $isExpired ? 'luput' : $record->status;

                    return [
                        self::licenseType($record),
                        self::text($record->license_no),
                        self::date($record->issued_at),
                        self::date($record->expires_at),
                        self::text($record->practice_place),
                        self::text($record->cpd_points),
                        self::status(Labels::licenseStatus($status), $status === 'aktif' ? 'success' : 'danger'),
                    ];
                })->all(),
        );
    }

    /**
     * @return TableSection
     */
    private static function placements(Nurse $nurse): array
    {
        return self::table(
            'Sejarah Penempatan',
            ['Fasiliti' => 25, 'Wad' => 19, 'Penyelia' => 17, 'Sebab' => 17, 'Mula' => 11, 'Tamat' => 11],
            $nurse->placements->map(fn (NursePlacement $record): array => [
                self::text($record->facility?->name),
                self::text($record->ward?->name),
                self::text($record->supervisor?->name),
                self::text($record->reason),
                self::date($record->start_date),
                $record->is_current && ! $record->end_date
                    ? self::status('Semasa', 'success')
                    : self::date($record->end_date),
            ])->all(),
        );
    }

    /**
     * @return TableSection
     */
    private static function cpd(Nurse $nurse): array
    {
        return self::table(
            'Continuing Professional Development (CPD)',
            ['Latihan' => 36, 'Jenis' => 20, 'Tarikh' => 12, 'Luput' => 12, 'Jam' => 9, 'Status' => 11],
            $nurse->cpdRecords
                ->sortByDesc('completed_at')
                ->map(fn (NurseCpdRecord $record): array => [
                    self::text($record->title),
                    self::text($record->trainingType?->name),
                    self::date($record->completed_at),
                    self::date($record->expires_at),
                    self::hours($record->hours),
                    self::status($record->status, $record->status === 'sah' ? 'success' : 'muted'),
                ])->all(),
            'Jumlah jam: '.self::hours($nurse->cpdRecords->sum('hours')),
        );
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return TableSection
     */
    private static function sickLeaves(array $profile): array
    {
        return self::table(
            'Cuti Sakit',
            ['Keterangan' => 52, 'Tarikh mula' => 17, 'Tarikh tamat' => 17, 'Tempoh (hari)' => 14],
            $profile['sickLeaves']->map(fn (NurseSickLeave $record): array => [
                self::text($record->description),
                self::date($record->started_on),
                self::date($record->ended_on),
                self::text($record->duration_days),
            ])->all(),
            'Jumlah hari: '.$profile['sickLeaves']->sum('duration_days'),
        );
    }

    /**
     * Prints the whole transcript once anything has been recorded, so an unused form does not fill a page with dashes.
     *
     * @param  array<string, mixed>  $profile
     * @return TableSection
     */
    private static function transcript(array $profile): array
    {
        $transcript = $profile['transcript'];
        $hasRecords = $transcript['rows']->contains(fn (array $row): bool => $row['recorded'] !== null);

        return self::table(
            'Latihan Transkrip',
            ['Latihan' => 64, 'Masa LJM' => 18, 'Masa catit' => 18],
            $hasRecords
                ? $transcript['rows']->map(fn (array $row): array => [
                    $row['item']->name,
                    $row['item']->ljmLabel(),
                    self::text($row['recorded']),
                ])->all()
                : [],
            "Jumlah teori: {$transcript['theoryTotal']} · Jumlah amali: {$transcript['practicalTotal']} · Nursing Sciences: {$transcript['nursingSciencesTotal']}",
        );
    }

    /**
     * @return TableSection
     */
    private static function documents(Nurse $nurse): array
    {
        $tones = ['verified' => 'success', 'pending' => 'warning', 'rejected' => 'danger'];

        return self::table(
            'Dokumen',
            ['Jenis' => 66, 'Luput' => 17, 'Status' => 17],
            $nurse->documents->map(fn (NurseDocument $record): array => [
                self::text($record->documentType?->name ?: $record->title),
                self::date($record->expires_at),
                self::status(Labels::verification($record->verification_status), $tones[$record->verification_status] ?? 'muted'),
            ])->all(),
        );
    }

    /**
     * @param  array<string, string|int|null>  $fields
     * @return FieldSection
     */
    private static function fields(string $title, array $fields): array
    {
        return [
            'type' => 'fields',
            'title' => $title,
            'fields' => array_map(self::text(...), $fields),
        ];
    }

    /**
     * @param  array<string, int>  $columns  Relative column widths keyed by label, adding up to 100.
     * @param  array<array-key, list<Cell>>  $rows
     * @return TableSection
     */
    private static function table(string $title, array $columns, array $rows, ?string $summary = null): array
    {
        return [
            'type' => 'table',
            'title' => $title,
            'columns' => $columns,
            'rows' => array_values($rows),
            'summary' => $rows === [] ? null : $summary,
        ];
    }

    /**
     * @param  'success'|'warning'|'danger'|'muted'  $tone
     * @return array{text: string, tone: 'success'|'warning'|'danger'|'muted'}
     */
    private static function status(?string $label, string $tone): array
    {
        return ['text' => filled($label) ? Labels::titleCase($label) : '-', 'tone' => $tone];
    }

    private static function licenseType(NurseLicense $license): string
    {
        return implode(' · ', array_filter([$license->licenseType?->code, $license->apcType?->name])) ?: '-';
    }

    private static function text(string|int|null $value): string
    {
        return filled($value) ? (string) $value : '-';
    }

    private static function date(?CarbonInterface $date, ?int $year = null): string
    {
        return $date?->format('d/m/Y') ?? self::text($year);
    }

    private static function hours(string|int|float|null $hours): string
    {
        return (string) round((float) $hours, 2);
    }

    private static function address(?string $address, ?string $postcode, ?string $city, ?string $region): ?string
    {
        if (! filled($address)) {
            return null;
        }

        $locality = trim($postcode.' '.$city);

        return implode(', ', array_filter([$address, $locality, $region], filled(...)));
    }

    /**
     * Embeds the photo, because the PDF renderer is not allowed to fetch URLs. Returns null when there is no usable image.
     */
    private static function photo(Nurse $nurse): ?string
    {
        $disk = Storage::disk('public');

        if (! filled($nurse->photo_path) || ! $disk->exists($nurse->photo_path)) {
            return null;
        }

        $contents = (string) $disk->get($nurse->photo_path);
        $image = @getimagesizefromstring($contents);

        return $image ? 'data:'.$image['mime'].';base64,'.base64_encode($contents) : null;
    }
}
