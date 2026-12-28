<?php

namespace Tests\Feature;

use App\Models\ApcType;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Models\Ward;
use App\Support\PaymentLedger;
use App\Support\Registration\RegistrationWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RegistrationReviewTest extends TestCase
{
    use RefreshDatabase;

    private const CHECKS = ['perkhidmatan' => true, 'cpd' => true, 'dokumen' => true];

    private Nurse $nurse;

    private User $applicant;

    private User $matron;

    private User $unitApc;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-08-02 09:00');

        $facility = Facility::factory()->create();
        $ward = Ward::query()->create(['facility_id' => $facility->id, 'code' => 'W-1', 'name' => 'Wad 1']);
        $this->nurse = Nurse::factory()->create(['facility_id' => $facility->id, 'ward_id' => $ward->id]);
        NurseLicense::factory()->for($this->nurse)->apc(2027)->create(['facility_id' => $facility->id]);

        $this->applicant = User::factory()->nurseUser($this->nurse)->create();
        $this->matron = User::factory()->matron($ward)->create();
        $this->unitApc = User::factory()->unitApc()->create();
    }

    public function test_a_free_renewal_goes_from_draft_to_the_registrar(): void
    {
        $application = $this->readyRenewal();

        RegistrationWorkflow::submit($this->applicant, $application);
        $this->assertSame(['menunggu_semakan', 'PA-NA-2027-0001', 'pembaharuan'], [$application->status, $application->reference_no, $application->category]);

        RegistrationWorkflow::confirm($this->matron, $application, self::CHECKS);

        $this->assertSame('menunggu_kelulusan', $application->status);
        $this->assertSame(0, $application->payments()->count());
        $this->assertSame(['01', '05'], $this->steps($application));
        $this->assertSame([$this->matron->id, 22], [$application->reviewed_by, $application->review_data['mata_cpd']]);
    }

    public function test_a_late_renewal_gets_one_bill_with_the_fine(): void
    {
        $this->travelTo('2027-10-01 09:00');
        $application = $this->readyRenewal();
        RegistrationWorkflow::submit($this->applicant, $application);
        RegistrationWorkflow::confirm($this->matron, $application, self::CHECKS);

        $bill = $application->payments()->sole();
        $this->assertSame('menunggu_bayaran', $application->status);
        $this->assertSame(['APC', 1000], [$bill->code, $bill->amount_sen]);
        $this->assertSame(['01', '05', '07'], $this->steps($application));
    }

    public function test_a_ron_is_reviewed_by_the_apc_unit_and_billed_per_year(): void
    {
        $application = $this->readyRon(years: 3);
        RegistrationWorkflow::submit($this->applicant, $application);

        $this->assertForbidden(fn () => RegistrationWorkflow::confirm($this->matron, $application, ['dokumen' => true]));
        RegistrationWorkflow::confirm($this->unitApc, $application, ['dokumen' => true]);

        $this->assertSame(['menunggu_bayaran', 'PA-NR-2027-0001'], [$application->status, $application->reference_no]);
        $this->assertSame(['RON', 7500], [$application->payments()->sole()->code, $application->payments()->sole()->amount_sen]);
        $this->assertSame(['01', '03', '05'], $this->steps($application));
    }

    public function test_start_prefills_a_draft_and_opens_it_again_next_time(): void
    {
        $draft = RegistrationWorkflow::start($this->applicant, 'NA');

        $this->assertSame(['draf', 2028, 'pembaharuan', $this->nurse->ljm_no], [$draft->status, $draft->year, $draft->category, $draft->ljm_no]);
        $this->assertSame($this->nurse->phone, $draft->form_data['telefon']);
        $this->assertTrue(RegistrationWorkflow::start($this->applicant, 'NA')->is($draft));
        $this->assertFalse(RegistrationWorkflow::start($this->applicant, 'NR')->is($draft));
    }

    public function test_an_account_without_a_nurse_record_cannot_start(): void
    {
        $this->assertForbidden(fn () => RegistrationWorkflow::start($this->unitApc, 'NA'));
    }

    public function test_a_blocked_nurse_can_neither_start_nor_submit(): void
    {
        $application = $this->readyRenewal();
        $this->nurse->update(['disciplinary_flag' => true]);

        $this->assertSame(['kelayakan'], $this->errorKeys(fn () => RegistrationWorkflow::start($this->applicant, 'NA')));
        $this->assertSame(['kelayakan'], $this->errorKeys(fn () => RegistrationWorkflow::submit($this->applicant, $application)));
        $this->assertSame('draf', $application->fresh()->status);
    }

    public function test_a_second_running_application_is_refused(): void
    {
        $apc = $this->readyRenewal();
        RegistrationWorkflow::submit($this->applicant, $this->readyRon());

        $this->assertSame(['kelayakan'], $this->errorKeys(fn () => RegistrationWorkflow::submit($this->applicant, $apc)));
    }

    public function test_submission_lists_every_missing_field_and_attachment(): void
    {
        $draft = RegistrationWorkflow::start($this->applicant, 'NA');

        $this->assertEqualsCanonicalizing(
            ['apc_type_id', 'form_data.jawatan', 'form_data.pernah_tatatertib', 'form_data.mata_tambahan', 'attachments.cpd_lb', 'declaration_accepted'],
            $this->errorKeys(function () use ($draft): void {
                $draft->update(['apc_type_id' => null]);
                RegistrationWorkflow::submit($this->applicant, $draft);
            }),
        );
    }

    public function test_saving_works_out_the_category_and_keeps_known_fields_only(): void
    {
        $draft = RegistrationWorkflow::start($this->applicant, 'NA');
        $this->nurse->licenses()->delete();

        RegistrationWorkflow::saveDraft($this->applicant, $draft, [
            'year' => 2027,
            'status' => 'selesai',
            'nurse_name' => 'Orang Lain',
            'form_data' => ['telefon' => '012-9999999', 'tahun_apc_terakhir' => 2021, 'no_apc_terakhir' => '100/2021', 'rahsia' => 'x'],
        ]);

        $this->assertSame(['draf', $this->nurse->name, 2027, 'tidak_aktif'], [$draft->status, $draft->nurse_name, $draft->year, $draft->category]);
        $this->assertEqualsCanonicalizing(['telefon', 'no_apc_terakhir', 'tahun_apc_terakhir'], array_keys($draft->form_data));
    }

    public function test_a_year_that_is_not_open_cannot_be_saved(): void
    {
        $draft = RegistrationWorkflow::start($this->applicant, 'NA');

        $this->assertSame(['year'], $this->errorKeys(fn () => RegistrationWorkflow::saveDraft($this->applicant, $draft, ['year' => 2030])));
    }

    public function test_attachments_must_belong_to_the_application(): void
    {
        $draft = RegistrationWorkflow::start($this->applicant, 'NA');

        $this->assertSame(['attachments.cpd_lb'], $this->errorKeys(fn () => RegistrationWorkflow::saveDraft($this->applicant, $draft, [
            'attachments' => ['cpd_lb' => ['pendaftaran/999/cpd_lb.pdf']],
        ])));
    }

    public function test_returned_application_is_corrected_without_moving_the_first_submission_date(): void
    {
        $this->travelTo('2027-09-29 09:00');
        $application = $this->readyRenewal();
        RegistrationWorkflow::submit($this->applicant, $application);
        RegistrationWorkflow::returnForCorrection($this->matron, $application, 'Borang CPD-LB tidak jelas');
        $this->assertSame(['tidak_lengkap', false], [$application->status, $application->declaration_accepted]);

        $this->travelTo('2027-10-04 09:00');
        RegistrationWorkflow::saveDraft($this->applicant, $application, ['declaration_accepted' => true]);
        RegistrationWorkflow::submit($this->applicant, $application);

        $this->assertSame(['menunggu_semakan', '2027-09-29', 'PA-NA-2027-0001'], [$application->status, $application->submitted_at->toDateString(), $application->reference_no]);
        $this->assertSame(['01', '05', '06'], $this->steps($application));

        RegistrationWorkflow::confirm($this->matron, $application, self::CHECKS);
        $this->assertSame('menunggu_kelulusan', $application->status);
    }

    public function test_returning_needs_a_reason(): void
    {
        $application = $this->readyRenewal();
        RegistrationWorkflow::submit($this->applicant, $application);

        $this->assertSame(['reason'], $this->errorKeys(fn () => RegistrationWorkflow::returnForCorrection($this->matron, $application, ' ')));
    }

    public function test_confirming_needs_every_check(): void
    {
        $application = $this->readyRenewal();
        RegistrationWorkflow::submit($this->applicant, $application);

        $this->assertSame(
            ['checks.cpd', 'checks.dokumen'],
            $this->errorKeys(fn () => RegistrationWorkflow::confirm($this->matron, $application, ['perkhidmatan' => true, 'dokumen' => false])),
        );
        $this->assertSame('menunggu_semakan', $application->fresh()->status);
    }

    public function test_two_reviewers_cannot_both_confirm(): void
    {
        $this->travelTo('2027-10-01 09:00');
        $application = $this->readyRenewal();
        RegistrationWorkflow::submit($this->applicant, $application);
        $openedEarlier = RegistrationApplication::query()->find($application->id);

        RegistrationWorkflow::confirm($this->matron, $application, self::CHECKS);

        $this->assertSame(['status'], $this->errorKeys(fn () => RegistrationWorkflow::confirm($this->matron, $openedEarlier, self::CHECKS)));
        $this->assertSame(1, $application->payments()->count());
    }

    public function test_a_nurse_who_changed_facility_must_update_the_form_first(): void
    {
        $application = $this->readyRenewal();
        RegistrationWorkflow::submit($this->applicant, $application);
        $this->nurse->update(['facility_id' => Facility::factory()->create()->id]);
        $nationalHr = User::factory()->hr()->create();

        try {
            RegistrationWorkflow::confirm($nationalHr, $application, self::CHECKS);
            $this->fail('Pengesahan sepatutnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertSame('Fasiliti jururawat telah berubah. Pulangkan permohonan untuk dikemas kini.', $exception->getMessage());
        }

        RegistrationWorkflow::returnForCorrection($nationalHr, $application, 'Fasiliti berubah');
        RegistrationWorkflow::saveDraft($this->applicant, $application, ['declaration_accepted' => true]);
        $this->assertSame($this->nurse->facility_id, $application->facility_id);
    }

    public function test_applicant_may_withdraw_until_payment(): void
    {
        $this->travelTo('2027-10-01 09:00');
        $application = $this->readyRenewal();
        $this->assertFalse(RegistrationWorkflow::canWithdraw($this->applicant, $application));

        RegistrationWorkflow::submit($this->applicant, $application);
        $this->assertTrue(RegistrationWorkflow::canWithdraw($this->applicant, $application));
        $this->assertFalse(RegistrationWorkflow::canWithdraw($this->matron, $application));

        RegistrationWorkflow::confirm($this->matron, $application, self::CHECKS);
        $this->assertTrue(RegistrationWorkflow::canWithdraw($this->applicant, $application));

        PaymentLedger::settle($application->payments()->sole(), $this->applicant, 'simulasi');
        $application->update(['status' => 'tidak_lengkap']);
        $this->assertFalse(RegistrationWorkflow::canWithdraw($this->applicant, $application));
        $this->assertSame(['status'], $this->errorKeys(fn () => RegistrationWorkflow::withdraw($this->applicant, $application)));
    }

    public function test_withdrawing_closes_the_application_so_another_can_start(): void
    {
        $application = $this->readyRenewal();
        RegistrationWorkflow::submit($this->applicant, $application);

        RegistrationWorkflow::withdraw($this->applicant, $application);

        $this->assertSame(['ditutup', 'Ditarik balik oleh pemohon.'], [$application->status, $application->outcome_reason]);
        $this->assertSame('draf', RegistrationWorkflow::start($this->applicant, 'NA')->status);
    }

    public function test_what_was_paid_for_can_no_longer_be_changed(): void
    {
        $application = $this->readyRon(years: 2);
        $this->assertSame([], RegistrationWorkflow::lockedFields($application));

        RegistrationWorkflow::submit($this->applicant, $application);
        RegistrationWorkflow::confirm($this->unitApc, $application, ['dokumen' => true]);
        PaymentLedger::settle($application->payments()->sole(), $this->applicant, 'simulasi');
        $application->update(['status' => 'tidak_lengkap']);

        RegistrationWorkflow::saveDraft($this->applicant, $application, [
            'years' => 3,
            'apc_type_id' => ApcType::query()->where('code', 'JM')->sole()->id,
        ]);

        $this->assertSame(['year', 'years', 'apc_type_id'], RegistrationWorkflow::lockedFields($application));
        $this->assertSame([2, 'JB'], [$application->years, $application->apcType->code]);
    }

    public function test_deleting_a_draft_removes_its_files(): void
    {
        $application = $this->readyRenewal();
        Storage::disk('local')->assertExists("pendaftaran/{$application->id}/cpd_lb.pdf");

        $this->assertForbidden(fn () => RegistrationWorkflow::deleteDraft($this->matron, $application));
        RegistrationWorkflow::deleteDraft($this->applicant, $application);

        $this->assertModelMissing($application);
        Storage::disk('local')->assertDirectoryEmpty('pendaftaran');
    }

    public function test_only_a_draft_can_be_deleted(): void
    {
        $application = $this->readyRenewal();
        RegistrationWorkflow::submit($this->applicant, $application);

        $this->assertFalse(RegistrationWorkflow::canDelete($this->applicant, $application));
        $this->assertSame(['status'], $this->errorKeys(fn () => RegistrationWorkflow::deleteDraft($this->applicant, $application)));
    }

    public function test_nobody_edits_or_submits_for_someone_else(): void
    {
        $application = $this->readyRenewal();
        $colleague = User::factory()->nurseUser(Nurse::factory()->create())->create();

        foreach ([$colleague, $this->matron, $this->unitApc] as $user) {
            $this->assertFalse(RegistrationWorkflow::canEdit($user, $application));
            $this->assertForbidden(fn () => RegistrationWorkflow::saveDraft($user, $application, []));
            $this->assertForbidden(fn () => RegistrationWorkflow::submit($user, $application));
        }
    }

    private function readyRenewal(): RegistrationApplication
    {
        return RegistrationApplication::factory()->for($this->nurse->fresh())->ready()->create(['year' => 2028]);
    }

    private function readyRon(int $years = 1): RegistrationApplication
    {
        return RegistrationApplication::factory()->for($this->nurse->fresh())->ron($years)->ready()->create();
    }

    /**
     * @return list<string>
     */
    private function steps(RegistrationApplication $application): array
    {
        return $application->events()->orderBy('id')->pluck('step')->all();
    }

    /**
     * @return list<string>
     */
    private function errorKeys(callable $action): array
    {
        try {
            $action();
        } catch (ValidationException $exception) {
            return array_keys($exception->errors());
        }

        $this->fail('Tindakan ini sepatutnya ditolak.');
    }

    private function assertForbidden(callable $action): void
    {
        try {
            $action();
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());

            return;
        }

        $this->fail('Tindakan ini sepatutnya dilarang.');
    }
}
