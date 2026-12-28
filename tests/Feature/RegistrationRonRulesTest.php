<?php

namespace Tests\Feature;

use App\Models\ApcType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use App\Support\Registration\ApplicationKind;
use App\Support\Registration\RegistrationSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationRonRulesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $nurse
     */
    #[DataProvider('blocks')]
    public function test_ron_opens_from_january_to_september_and_after_the_last_one_ends(string $today, ?string $expected, array $nurse = [], ?int $ronYears = null, ?string $submittedAt = null): void
    {
        $this->travelTo($today);
        $retired = Nurse::factory()->create(['current_status' => 'bersara_wajib', ...$nurse]);

        if ($ronYears !== null) {
            NurseLicense::factory()->for($retired)->ron(2027, $ronYears)->create();
        }

        $current = $submittedAt === null ? null : RegistrationApplication::factory()->for($retired)->ron()->create([
            'status' => 'tidak_lengkap',
            'submitted_at' => $submittedAt,
        ]);

        $this->assertSame($expected, ApplicationKind::for('NR')->block($retired, $current));
    }

    /**
     * @return array<string, array<int|string, mixed>>
     */
    public static function blocks(): array
    {
        $closed = 'Permohonan RON dibuka dari 1 Januari hingga 30 September.';

        return [
            'first day' => ['2027-01-01 00:00', null],
            'last day' => ['2027-09-30 23:59', null],
            'after the closing date' => ['2027-10-01 00:00', $closed],
            'correcting after the closing date' => ['2027-10-05', null, 'submittedAt' => '2027-09-29 10:00:00'],
            'RON still valid' => ['2027-05-01', 'RON anda sah hingga 31/12/2029. Permohonan berikutnya dibuka pada 1 Januari 2030.', 'ronYears' => 3],
            'RON still valid after the closing date' => ['2027-11-01', 'RON anda sah hingga 31/12/2027. Permohonan berikutnya dibuka pada 1 Januari 2028.', 'ronYears' => 1],
            'RON ended last year' => ['2028-01-01', null, 'ronYears' => 1],
            'disciplinary flag' => ['2027-05-01', 'Permohonan tidak dibenarkan kerana terdapat tindakan tatatertib. Hubungi Unit APC.', 'nurse' => ['disciplinary_flag' => true]],
        ];
    }

    /**
     * @param  array{0: string, 1: int}  $expected
     */
    #[DataProvider('fees')]
    public function test_fee_is_charged_per_year_by_nurse_category(string $type, int $years, array $expected): void
    {
        $application = $this->application(['years' => $years, 'apc_type_id' => $this->typeId($type)]);

        $this->assertSame($expected, ApplicationKind::for('NR')->fee($application));
    }

    /**
     * @return list<array{0: string, 1: int, 2: array{0: string, 1: int}}>
     */
    public static function fees(): array
    {
        return [
            ['JB', 3, ['Yuran RON 3 tahun', 7500]],
            ['JB', 1, ['Yuran RON 1 tahun', 2500]],
            ['JM', 2, ['Yuran RON 2 tahun', 2000]],
            ['PJ', 2, ['Yuran RON 2 tahun', 2000]],
            ['BD', 2, ['Yuran RON 2 tahun', 2000]],
        ];
    }

    public function test_a_ron_runs_from_approval_to_the_end_of_its_last_year(): void
    {
        $period = ApplicationKind::for('NR')->period($this->application(['year' => 2027, 'years' => 3]), now()->parse('2027-04-12 15:00'));

        $this->assertSame(['2027-04-12', '2029-12-31'], array_map(fn ($date): string => $date->toDateString(), $period));
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('requiredAttachments')]
    public function test_a_first_ron_needs_proof_of_its_reason(string $reason, array $expected, ?int $lastApcYear = null, ?int $lastRonYear = null): void
    {
        $this->travelTo('2027-05-01');
        $application = $this->application(['form_data' => ['sebab' => $reason]]);

        if ($lastApcYear !== null) {
            NurseLicense::factory()->for($application->nurse)->apc($lastApcYear)->create();
        }

        if ($lastRonYear !== null) {
            NurseLicense::factory()->for($application->nurse)->ron($lastRonYear)->create();
        }

        $application->fill(ApplicationKind::for('NR')->snapshot($application));
        $attachments = ApplicationKind::for('NR')->attachments($application);

        $this->assertSame(
            ['perakuan_pendaftaran', ...$expected],
            array_keys(array_filter($attachments, fn (array $attachment): bool => $attachment['isRequired'])),
        );
    }

    /**
     * @return array<string, array<int|string, mixed>>
     */
    public static function requiredAttachments(): array
    {
        return [
            'studying abroad' => ['belajar_luar_negara', ['surat_tawaran_universiti']],
            'sick leave' => ['cuti_sakit', ['surat_cuti_sakit']],
            'retired' => ['pesara', ['surat_pencen']],
            'working abroad, APC last year' => ['kerja_luar_negara', ['surat_peletakan_jawatan'], 'lastApcYear' => 2026],
            'other work, APC this year' => ['kerja_bidang_lain', ['surat_peletakan_jawatan'], 'lastApcYear' => 2027],
            'not working, older APC' => ['tidak_bekerja', [], 'lastApcYear' => 2025],
            'other reason, never held an APC' => ['lain_lain', []],
            'renewal' => ['pesara', [], 'lastRonYear' => 2026],
            'back in practice since the last RON' => ['pesara', ['surat_pencen'], 'lastApcYear' => 2026, 'lastRonYear' => 2024],
        ];
    }

    /**
     * @param  array<string, mixed>  $change
     */
    #[DataProvider('invalidForms')]
    public function test_an_incomplete_form_is_refused(string $field, array $change): void
    {
        $this->travelTo('2027-05-01');
        $application = $this->application([
            'years' => 2,
            'apc_type_id' => $this->typeId('JB'),
            'form_data' => [
                'alamat_surat' => 'No. 1, Jalan Damai, 50450 Kuala Lumpur',
                'telefon' => '012-3000000',
                'emel' => 'aisyah@contoh.test',
                'sebab' => 'pesara',
                'pernah_tatatertib' => 'tidak',
            ],
            'attachments' => array_fill_keys(['perakuan_pendaftaran', 'surat_pencen', 'surat_cuti_sakit', 'surat_tawaran_universiti'], ['pendaftaran/1/fail.pdf']),
            'declaration_accepted' => true,
        ]);
        RegistrationSubmission::validate($application);

        $application->fill([...$change, 'form_data' => [...$application->form_data, ...($change['form_data'] ?? [])]]);

        try {
            RegistrationSubmission::validate($application);
            $this->fail('Borang sepatutnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertSame([$field], $exception->validator->errors()->keys());
        }
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>}>
     */
    public static function invalidForms(): array
    {
        return [
            'no years' => ['years', ['years' => 0]],
            'four years' => ['years', ['years' => 4]],
            'no reason' => ['form_data.sebab', ['form_data' => ['sebab' => null]]],
            'unknown reason' => ['form_data.sebab', ['form_data' => ['sebab' => 'bercuti']]],
            'illness not named' => ['form_data.butiran_sebab', ['form_data' => ['sebab' => 'cuti_sakit']]],
            'country not named' => ['form_data.butiran_sebab', ['form_data' => ['sebab' => 'belajar_luar_negara']]],
        ];
    }

    public function test_the_application_is_for_the_year_it_was_first_submitted_in(): void
    {
        $this->travelTo('2027-05-01');
        $kind = ApplicationKind::for('NR');

        $this->assertSame(2027, $kind->snapshot($this->application(['year' => null]))['year']);

        $submitted = $this->application(['submitted_at' => '2027-09-29 10:00:00']);
        $this->travelTo('2028-01-03');
        $this->assertSame(2027, $kind->snapshot($submitted)['year']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function application(array $attributes = []): RegistrationApplication
    {
        return RegistrationApplication::factory()->ron()->create(['category' => 'baharu', ...$attributes]);
    }

    private function typeId(string $code): int
    {
        return ApcType::query()->where('code', $code)->sole()->id;
    }
}
