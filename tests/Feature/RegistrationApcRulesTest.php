<?php

namespace Tests\Feature;

use App\Models\ApcType;
use App\Models\Facility;
use App\Models\Grade;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use App\Models\ServiceScheme;
use App\Support\Registration\ApcYears;
use App\Support\Registration\ApplicationKind;
use App\Support\Registration\CpdPoints;
use App\Support\Registration\RegistrationSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationApcRulesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $records
     * @param  list<int>  $expected
     */
    #[DataProvider('availableYears')]
    public function test_years_open_for_application(string $today, array $records, array $expected): void
    {
        $this->travelTo($today);

        $this->assertSame($expected, ApcYears::available($this->nurseWith($records)));
    }

    /**
     * @return array<string, array{0: string, 1: list<string>, 2: list<int>}>
     */
    public static function availableYears(): array
    {
        return [
            'no licence' => ['2027-08-02', [], [2027]],
            'next year before March' => ['2027-02-28 23:59', ['apc 2027'], []],
            'next year from March' => ['2027-03-01 00:00', ['apc 2027'], [2028]],
            'both years held' => ['2027-08-02', ['apc 2027', 'apc 2028'], []],
            'this year held at another facility' => ['2027-08-02', ['apc 2027 elsewhere'], [2027, 2028]],
            'this year cancelled' => ['2027-08-02', ['apc 2027 cancelled'], [2027]],
        ];
    }

    /**
     * @param  list<string>  $records
     */
    #[DataProvider('categories')]
    public function test_category_follows_the_licence_history(array $records, int $year, ?int $declaredYear, string $expected): void
    {
        $this->travelTo('2027-08-02');

        $this->assertSame($expected, ApcYears::category($this->nurseWith($records), $year, $declaredYear));
    }

    /**
     * @return array<string, array{0: list<string>, 1: int, 2: ?int, 3: string}>
     */
    public static function categories(): array
    {
        return [
            'nothing on record' => [[], 2027, null, 'pertama'],
            'last year declared' => [[], 2027, 2026, 'pembaharuan'],
            'older year declared' => [[], 2027, 2021, 'tidak_aktif'],
            'APC the year before' => [['apc 2027'], 2028, null, 'pembaharuan'],
            'older APC' => [['apc 2024'], 2027, null, 'tidak_aktif'],
            'older APC on record, last year declared' => [['apc 2024'], 2027, 2026, 'pembaharuan'],
            'RON covering the year' => [['ron 2025 3'], 2027, null, 'pemegang_ron'],
            'RON until the year before' => [['ron 2026 1'], 2027, null, 'pemegang_ron'],
            'RON after an APC' => [['apc 2026', 'ron 2027 1'], 2027, null, 'pemegang_ron'],
            'same year at another facility' => [['apc 2027 elsewhere'], 2027, null, 'tukar_majikan'],
            'cancelled APC only' => [['apc 2026 cancelled'], 2027, null, 'pertama'],
        ];
    }

    /**
     * @param  array<string, mixed>  $application
     * @param  array{0: string, 1: int}|null  $expected
     */
    #[DataProvider('fees')]
    public function test_fee_depends_on_category_date_and_the_ministry_setting(array $application, ?array $expected, ?string $lastIssuedAt = null, bool $chargesKkm = false, string $type = 'JB'): void
    {
        config(['spmjm.registration.charge_kkm_apc_fee' => $chargesKkm]);
        $nurse = $this->nurseWith(['apc 2027']);
        $nurse->licenses()->update(['issued_at' => $lastIssuedAt ?? '2026-09-01']);

        $this->assertSame($expected, ApplicationKind::for('NA')->fee($this->application($nurse, [
            'category' => 'pembaharuan',
            'apc_type_id' => ApcType::query()->where('code', $type)->sole()->id,
            ...$application,
        ])));
    }

    /**
     * @return array<string, array<int|string, mixed>>
     */
    public static function fees(): array
    {
        return [
            'renewal on the last day' => [['submitted_at' => '2027-09-30 23:59:00'], null],
            'renewal a day late' => [['submitted_at' => '2027-10-01 00:00:00'], ['Denda lewat pembaharuan APC', 1000]],
            'last APC was itself issued after the closing date' => [['submitted_at' => '2027-11-20 09:00:00'], null, 'lastIssuedAt' => '2027-11-03'],
            'returning from a RON' => [['submitted_at' => '2027-10-01 00:00:00', 'category' => 'pemegang_ron'], null],
            'fee switched on, registered nurse' => [['submitted_at' => '2027-08-02 09:00:00'], ['Yuran APC', 1000], 'chargesKkm' => true],
            'fee switched on, community nurse, late' => [['submitted_at' => '2027-10-01 00:00:00'], ['Yuran APC dan denda lewat', 1500], 'chargesKkm' => true, 'type' => 'JM'],
        ];
    }

    public function test_cpd_points_count_valid_courses_inside_the_window(): void
    {
        $nurse = $this->nurseWith(['apc 2027']);

        foreach ([['2026-09-01', 12, 'sah'], ['2027-08-31', 5, 'sah'], ['2026-08-31', 9, 'sah'], ['2027-09-01', 9, 'sah'], ['2027-01-10', 9, 'luput']] as [$completedOn, $points, $status]) {
            $nurse->cpdRecords()->create(['title' => 'Kursus', 'completed_at' => $completedOn, 'points' => $points, 'status' => $status]);
        }

        $this->assertSame(['2026-09-01', '2027-08-31'], array_map(fn ($date): string => $date->toDateString(), CpdPoints::window(2028)));
        $this->assertSame(17, CpdPoints::recorded($nurse, 2028));
        $this->assertSame(20, CpdPoints::total($this->application($nurse, ['form_data' => ['mata_tambahan' => 3]])));
    }

    public function test_cpd_is_required_for_renewals_of_nurses_registered_before_the_window(): void
    {
        $required = function (string $registeredOn, string $category): bool {
            $nurse = Nurse::factory()->create(['registration_date' => $registeredOn]);

            return CpdPoints::isRequired($this->application($nurse, ['category' => $category]));
        };

        $this->assertTrue($required('2026-08-31', 'pembaharuan'));
        $this->assertFalse($required('2026-09-01', 'pembaharuan'));
        $this->assertFalse($required('2015-06-01', 'pemegang_ron'));
    }

    /**
     * @param  list<string>  $records
     * @param  array<string, mixed>  $nurse
     */
    #[DataProvider('blocks')]
    public function test_a_blocked_nurse_is_told_why(?string $expected, array $nurse = [], array $records = [], string $today = '2027-08-02'): void
    {
        $this->travelTo($today);

        $this->assertSame($expected, ApplicationKind::for('NA')->block($this->nurseWith($records, $nurse)));
    }

    /**
     * @return array<string, array<int|string, mixed>>
     */
    public static function blocks(): array
    {
        $disciplinary = 'Permohonan tidak dibenarkan kerana terdapat tindakan tatatertib. Hubungi Unit APC.';

        return [
            'eligible' => [null, 'records' => ['apc 2027']],
            'disciplinary flag' => [$disciplinary, 'nurse' => ['disciplinary_flag' => true]],
            'status tatatertib' => [$disciplinary, 'nurse' => ['current_status' => 'tatatertib']],
            'status digantung' => [$disciplinary, 'nurse' => ['current_status' => 'digantung']],
            'status disenarai hitam' => [$disciplinary, 'nurse' => ['current_status' => 'disenarai_hitam']],
            'foreign nurse' => ['Jururawat warga asing menggunakan TPC, bukan APC atau RON.', 'nurse' => ['requires_tpc' => true]],
            'no registration number' => ['No. Pendaftaran LJM belum ada dalam profil anda. Minta HR kemas kini.', 'nurse' => ['ljm_no' => null]],
            'left the service' => ['Permohonan APC hanya untuk jururawat yang masih berkhidmat. Mohon RON jika anda tidak lagi bekerja sebagai jururawat.', 'nurse' => ['current_status' => 'tidak_aktif']],
            'no facility' => ['Fasiliti anda belum direkod. Minta HR kemas kini.', 'nurse' => ['facility_id' => null]],
            'before March' => ['APC 2027 anda masih sah. Permohonan APC 2028 dibuka pada 1 Mac 2027.', 'records' => ['apc 2027'], 'today' => '2027-02-28'],
            'next year approved' => ['APC 2028 anda sudah diluluskan.', 'records' => ['apc 2027', 'apc 2028']],
        ];
    }

    public function test_another_running_application_blocks_and_the_application_itself_does_not(): void
    {
        $this->travelTo('2027-08-02');
        $nurse = $this->nurseWith(['apc 2027']);
        $ron = RegistrationApplication::factory()->for($nurse)->ron()->withStatus('menunggu_bayaran')->create(['reference_no' => 'PA-NR-2027-0001']);

        $this->assertSame('Anda masih ada permohonan PA-NR-2027-0001 yang sedang diproses.', ApplicationKind::for('NA')->block($nurse));

        $ron->update(['status' => 'ditutup']);
        $apc = $this->application($nurse, ['status' => 'menunggu_semakan', 'submitted_at' => now()]);
        $nurse->licenses()->save(NurseLicense::factory()->apc(2028)->make());

        $this->assertNull(ApplicationKind::for('NA')->block($nurse->fresh(), $apc));
    }

    /**
     * @param  list<string>  $records
     * @param  array<string, mixed>  $application
     * @param  list<string>  $expected
     */
    #[DataProvider('requiredAttachments')]
    public function test_required_attachments_follow_the_category(string $category, array $records, array $expected, string $registeredOn = '2015-06-01'): void
    {
        $attachments = ApplicationKind::for('NA')->attachments($this->application(
            $this->nurseWith($records, ['registration_date' => $registeredOn]),
            ['category' => $category],
        ));

        $this->assertSame($expected, array_keys(array_filter($attachments, fn (array $attachment): bool => $attachment['isRequired'])));
        $this->assertFalse($attachments['lain']['isRequired']);
    }

    /**
     * @return array<string, array<int|string, mixed>>
     */
    public static function requiredAttachments(): array
    {
        return [
            'first' => ['pertama', [], ['surat_majikan', 'perakuan_pendaftaran', 'surat_lantikan_spa']],
            'renewal on record' => ['pembaharuan', ['apc 2027'], ['cpd_lb']],
            'renewal of an unrecorded APC' => ['pembaharuan', [], ['cpd_lb', 'apc_terakhir']],
            'renewal of a newly registered nurse' => ['pembaharuan', ['apc 2027'], [], 'registeredOn' => '2026-09-01'],
            'RON holder' => ['pemegang_ron', ['ron 2026 1'], ['surat_majikan']],
            'inactive' => ['tidak_aktif', ['apc 2024'], ['surat_majikan']],
            'new employer' => ['tukar_majikan', ['apc 2028 elsewhere'], ['surat_majikan']],
        ];
    }

    public function test_an_apc_runs_until_december_and_never_starts_before_approval(): void
    {
        $period = fn (string $approvedOn): array => array_map(
            fn ($date): string => $date->toDateString(),
            ApplicationKind::for('NA')->period($this->application($this->nurseWith([])), now()->parse($approvedOn)),
        );

        $this->assertSame(['2028-01-01', '2028-12-31'], $period('2027-10-05'));
        $this->assertSame(['2028-01-09', '2028-12-31'], $period('2028-01-09 15:30'));
    }

    public function test_a_draft_starts_with_what_is_already_known(): void
    {
        $this->travelTo('2027-08-02');
        $scheme = ServiceScheme::query()->where('code', 'JURURAWAT_MASYARAKAT')->sole();
        $nurse = $this->nurseWith(['apc 2027'], ['grade_id' => Grade::factory()->for($scheme)->create(['name' => 'Jururawat Masyarakat U5'])->id]);

        $defaults = ApplicationKind::for('NA')->defaults($nurse);

        $this->assertSame([2028, 'JM'], [$defaults['year'], ApcType::query()->find($defaults['apc_type_id'])->code]);
        $this->assertSame(
            [$nurse->mailing_address, $nurse->phone, $nurse->email, 'Jururawat Masyarakat U5'],
            [$defaults['form_data']['alamat_surat'], $defaults['form_data']['telefon'], $defaults['form_data']['emel'], $defaults['form_data']['jawatan']],
        );
    }

    /**
     * @param  array<string, mixed>  $change
     */
    #[DataProvider('invalidForms')]
    public function test_an_incomplete_form_is_refused(string $field, array $change, ?string $message = null): void
    {
        $this->travelTo('2027-08-02');
        $application = $this->completeApplication();
        RegistrationSubmission::validate($application);

        $application->fill([...$change, 'form_data' => [...$application->form_data, ...($change['form_data'] ?? [])]]);

        try {
            RegistrationSubmission::validate($application);
            $this->fail('Borang sepatutnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertSame([$field], $exception->validator->errors()->keys());
            $this->assertSame($message ?? $exception->validator->errors()->first($field), $exception->validator->errors()->first($field));
        }
    }

    /**
     * @return array<string, array<int|string, mixed>>
     */
    public static function invalidForms(): array
    {
        return [
            'closed year' => ['year', ['year' => 2029, 'category' => null]],
            'no year' => ['year', ['year' => null, 'category' => null]],
            'no nurse category' => ['apc_type_id', ['apc_type_id' => null]],
            'no address' => ['form_data.alamat_surat', ['form_data' => ['alamat_surat' => ' ']]],
            'bad e-mail' => ['form_data.emel', ['form_data' => ['emel' => 'bukan-emel']]],
            'last APC number without its year' => ['form_data.tahun_apc_terakhir', ['form_data' => ['no_apc_terakhir' => '100/2026']]],
            'last APC in the year applied for' => ['form_data.tahun_apc_terakhir', ['form_data' => ['no_apc_terakhir' => '100/2028', 'tahun_apc_terakhir' => 2028]]],
            'disciplinary history without details' => ['form_data.butiran_tatatertib', ['form_data' => ['pernah_tatatertib' => 'ya']]],
            'missing attachment' => ['attachments.cpd_lb', ['attachments' => []]],
            'declaration not accepted' => ['declaration_accepted', ['declaration_accepted' => false]],
            'too few CPD points' => [
                'form_data.mata_tambahan',
                ['form_data' => ['mata_tambahan' => null]],
                'message' => 'Mata CPD anda 17 daripada 20 bagi 01/09/2026 hingga 31/08/2027. Hadiri kursus CPD dahulu, atau isi mata yang belum direkod.',
            ],
        ];
    }

    /**
     * A renewal for 2028 with 17 points on record and 3 declared.
     */
    private function completeApplication(): RegistrationApplication
    {
        $nurse = $this->nurseWith(['apc 2027']);
        $nurse->cpdRecords()->create(['title' => 'Kursus', 'completed_at' => '2027-02-01', 'points' => 17, 'status' => 'sah']);

        return $this->application($nurse, [
            'category' => 'pembaharuan',
            'apc_type_id' => ApcType::query()->where('code', 'JB')->sole()->id,
            'form_data' => [
                'alamat_surat' => 'No. 1, Jalan Damai, 50450 Kuala Lumpur',
                'telefon' => '012-3000000',
                'emel' => 'aisyah@contoh.test',
                'jawatan' => 'Jururawat U9',
                'mata_tambahan' => 3,
                'pernah_tatatertib' => 'tidak',
            ],
            'attachments' => ['cpd_lb' => ['pendaftaran/1/cpd.pdf']],
            'declaration_accepted' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function application(Nurse $nurse, array $attributes = []): RegistrationApplication
    {
        return RegistrationApplication::factory()->for($nurse)->create(['year' => 2028, 'category' => 'pembaharuan', ...$attributes]);
    }

    /**
     * A nurse with licences written as "apc 2027", "apc 2027 elsewhere", "apc 2027 cancelled" or "ron 2025 3" (years).
     *
     * @param  list<string>  $records
     * @param  array<string, mixed>  $attributes
     */
    private function nurseWith(array $records, array $attributes = []): Nurse
    {
        $nurse = Nurse::factory()->create($attributes);

        foreach ($records as $record) {
            [$code, $year, $detail] = [...explode(' ', $record), null];

            NurseLicense::factory()
                ->for($nurse)
                ->when($code === 'apc', fn ($licence) => $licence->apc((int) $year), fn ($licence) => $licence->ron((int) $year, (int) $detail))
                ->create([
                    'facility_id' => $detail === 'elsewhere' ? Facility::factory() : $nurse->facility_id,
                    'status' => $detail === 'cancelled' ? 'dibatalkan' : 'aktif',
                ]);
        }

        return $nurse;
    }
}
