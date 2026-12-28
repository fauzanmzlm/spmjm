<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\LicenseType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Models\Ward;
use App\Support\RecordNurseDeath;
use App\Support\RecordNurseSeparation;
use App\Support\Registration\RegistrationWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RegistrationApprovalTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    private Nurse $nurse;

    private User $applicant;

    private User $matron;

    private User $unitApc;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-08-02 09:00');

        LicenseType::query()->create(['code' => 'APC', 'name' => 'Sijil Amalan Perawat']);
        $this->facility = Facility::factory()->create();
        $ward = Ward::query()->create(['facility_id' => $this->facility->id, 'code' => 'W-1', 'name' => 'Wad 1']);
        $this->nurse = Nurse::factory()->create(['facility_id' => $this->facility->id, 'ward_id' => $ward->id]);
        $this->applicant = User::factory()->nurseUser($this->nurse)->create();
        $this->matron = User::factory()->matron($ward)->create();
        $this->unitApc = User::factory()->unitApc()->create();
        $this->registrar = User::factory()->registrar()->create(['name' => 'Puan Pendaftar']);
    }

    public function test_approval_issues_next_years_apc_and_keeps_the_current_one(): void
    {
        $current = $this->hold('apc', 2027);
        $application = $this->awaitingApc();

        RegistrationWorkflow::approve($this->registrar, $application);

        $license = $application->license()->sole();
        $this->assertSame(['selesai', $this->registrar->id], [$application->status, $application->decided_by]);
        $this->assertSame(
            ['1/2028', '2027-08-02', '2028-01-01', '2028-12-31', 'aktif'],
            [$license->license_no, $license->issued_at->toDateString(), $license->starts_at->toDateString(), $license->expires_at->toDateString(), $license->status],
        );
        $this->assertSame(
            [2028, $this->facility->name, $this->facility->id, 22, 'JB', 'Puan Pendaftar'],
            [$license->year, $license->practice_place, $license->facility_id, $license->cpd_points, $license->apcType->code, $license->registrar_name],
        );
        $this->assertSame(32, strlen($license->verification_token));
        Storage::disk('local')->assertExists($license->document_path);
        $this->assertSame('aktif', $current->fresh()->status);
        $this->assertTrue($this->nurse->fresh()->canPractice());
        $this->assertSame(['01', '05', '09', '10'], $this->steps($application));
    }

    public function test_ron_approval_cancels_every_apc_still_in_force(): void
    {
        $lastYear = $this->hold('apc', 2026);
        $thisYear = $this->hold('apc', 2027);
        $nextYear = $this->hold('apc', 2028);
        $application = $this->awaitingRon(years: 3);
        $this->assertTrue($this->nurse->fresh()->canPractice());

        RegistrationWorkflow::approve($this->registrar, $application);

        $ron = $application->license()->sole();
        $this->assertSame(['RON-2027-0001', '2027-08-02', '2029-12-31', 'RON'], [$ron->license_no, $ron->starts_at->toDateString(), $ron->expires_at->toDateString(), $ron->licenseType->code]);

        foreach ([$thisYear, $nextYear] as $apc) {
            $apc->refresh();
            $this->assertSame(['dibatalkan', '2027-08-02', 'Digantikan oleh RON-2027-0001'], [$apc->status, $apc->cancelled_on->toDateString(), $apc->cancelled_reason]);
        }

        $this->assertSame('aktif', $lastYear->fresh()->status);
        $this->assertFalse($this->nurse->fresh()->canPractice());
        $this->assertSame(['01', '03', '05', '05', '06', '07', '07', '08'], $this->steps($application));
    }

    public function test_apc_approval_cancels_a_running_ron(): void
    {
        $ron = $this->hold('ron', 2027, 3);
        $application = $this->awaitingApc(2027);
        $this->assertSame('pemegang_ron', $application->category);

        RegistrationWorkflow::approve($this->registrar, $application);

        $this->assertSame(['dibatalkan', 'Digantikan oleh 1/2027'], [$ron->fresh()->status, $ron->fresh()->cancelled_reason]);
        $this->assertTrue($this->nurse->fresh()->canPractice());
    }

    public function test_new_employer_apc_cancels_the_same_years_apc(): void
    {
        $old = $this->hold('apc', 2027, facility: Facility::factory()->create());
        $application = $this->awaitingApc(2027);
        $this->assertSame('tukar_majikan', $application->category);

        RegistrationWorkflow::approve($this->registrar, $application);

        $this->assertSame('dibatalkan', $old->fresh()->status);
        $this->assertSame('1/2027', $this->nurse->fresh()->currentLicense()->license_no);
    }

    public function test_nothing_is_cancelled_before_approval(): void
    {
        $apc = $this->hold('apc', 2027);
        $application = $this->awaitingRon();
        $this->assertSame('aktif', $apc->fresh()->status);

        RegistrationWorkflow::reject($this->registrar, $application, 'Dokumen palsu');

        $this->assertSame(['ditolak', 'Dokumen palsu', $this->registrar->id], [$application->status, $application->outcome_reason, $application->decided_by]);
        $this->assertSame('aktif', $apc->fresh()->status);
        $this->assertSame(1, $this->nurse->licenses()->count());
    }

    public function test_approval_in_january_starts_that_day(): void
    {
        $this->hold('apc', 2027);
        $application = $this->awaitingApc();
        $this->travelTo('2028-01-09 15:00');

        RegistrationWorkflow::approve($this->registrar, $application);

        $this->assertSame('2028-01-09', $application->license->starts_at->toDateString());
        $this->assertTrue($this->nurse->fresh()->canPractice());
    }

    public function test_an_ended_year_cannot_be_approved(): void
    {
        $application = $this->awaitingApc(2027);
        $this->travelTo('2028-01-02 09:00');

        $this->assertSame('Tahun yang dimohon telah tamat. Tolak permohonan ini.', $this->refusal(fn () => RegistrationWorkflow::approve($this->registrar, $application)));
        $this->assertSame(0, $this->nurse->licenses()->count());
    }

    public function test_two_registrars_issue_one_licence(): void
    {
        $application = $this->awaitingApc(2027);
        $openedEarlier = RegistrationApplication::query()->find($application->id);

        RegistrationWorkflow::approve($this->registrar, $application);

        $stale = 'Permohonan ini telah dikemas kini. Muat semula halaman.';
        $this->assertSame($stale, $this->refusal(fn () => RegistrationWorkflow::approve(User::factory()->registrar()->create(), $openedEarlier)));
        $openedEarlier = tap(RegistrationApplication::query()->find($application->id))->forceFill(['status' => 'menunggu_kelulusan']);
        $this->assertSame($stale, $this->refusal(fn () => RegistrationWorkflow::reject($this->registrar, $openedEarlier, 'x')));
        $this->assertSame(1, $this->nurse->licenses()->count());
    }

    public function test_paying_twice_gives_one_receipt(): void
    {
        $application = $this->awaitingPayment(years: 1);
        $openedEarlier = RegistrationApplication::query()->find($application->id);
        $this->assertTrue(RegistrationWorkflow::canPay($this->applicant, $application));
        $this->assertFalse(RegistrationWorkflow::canPay($this->unitApc, $application));

        RegistrationWorkflow::failPayment($this->applicant, $application);
        $this->assertSame(['menunggu_bayaran', 1], [$application->status, RegistrationWorkflow::duePayment($application)->failed_attempts]);

        RegistrationWorkflow::confirmPayment($this->applicant, $application, 'simulasi');
        $this->assertSame('menunggu_kelulusan', $application->status);
        $this->assertNull(RegistrationWorkflow::duePayment($application));

        $this->assertSame('Permohonan ini telah dikemas kini. Muat semula halaman.', $this->refusal(fn () => RegistrationWorkflow::confirmPayment($this->applicant, $openedEarlier, 'simulasi')));
        $this->assertSame(1, $application->payments()->whereNotNull('receipt_no')->count());
    }

    public function test_registrar_cannot_approve_their_own_application(): void
    {
        $application = $this->awaitingApc(2027);
        $this->registrar->update(['nurse_id' => $this->nurse->id]);

        foreach ([
            fn () => RegistrationWorkflow::approve($this->registrar, $application),
            fn () => RegistrationWorkflow::reject($this->registrar, $application, 'x'),
            fn () => RegistrationWorkflow::sendBack($this->registrar, $application, 'x'),
            fn () => RegistrationWorkflow::approve($this->unitApc, $application),
        ] as $step) {
            try {
                $step();
                $this->fail('Tindakan ini sepatutnya dilarang.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }
    }

    public function test_a_disciplinary_case_opened_after_submission_stops_approval(): void
    {
        $application = $this->awaitingApc(2027);
        $this->nurse->update(['disciplinary_flag' => true]);

        $this->assertSame(
            'Permohonan tidak dibenarkan kerana terdapat tindakan tatatertib. Hubungi Unit APC.',
            $this->refusal(fn () => RegistrationWorkflow::approve($this->registrar, $application)),
        );

        RegistrationWorkflow::reject($this->registrar, $application, 'Tindakan tatatertib');
        $this->assertSame('ditolak', $application->status);
    }

    public function test_nothing_is_paid_for_what_can_no_longer_be_approved(): void
    {
        $application = $this->awaitingPayment(years: 1);
        $this->nurse->update(['disciplinary_flag' => true]);
        $application = $application->fresh();

        $this->assertFalse(RegistrationWorkflow::canPay($this->applicant, $application));
        $this->assertSame(
            'Permohonan tidak dibenarkan kerana terdapat tindakan tatatertib. Hubungi Unit APC.',
            $this->refusal(fn () => RegistrationWorkflow::confirmPayment($this->applicant, $application, 'simulasi')),
        );

        $this->nurse->update(['disciplinary_flag' => false]);
        $this->travelTo('2028-01-03 09:00');
        $this->assertSame(
            'Tahun yang dimohon telah tamat. Tarik balik permohonan ini dan mohon semula.',
            $this->refusal(fn () => RegistrationWorkflow::confirmPayment($this->applicant, $application->fresh(), 'simulasi')),
        );
        $this->assertNull($application->payments()->sole()->paid_at);
        $this->assertTrue(RegistrationWorkflow::canWithdraw($this->applicant, $application));
    }

    public function test_nothing_is_billed_for_what_can_no_longer_be_approved(): void
    {
        $application = RegistrationApplication::factory()->for($this->nurse)->ron()->ready()->create();
        RegistrationWorkflow::submit($this->applicant, $application);
        $this->travelTo('2028-01-03 09:00');

        $this->assertSame(
            'Tahun yang dimohon telah tamat. Pulangkan permohonan supaya jururawat menarik balik dan memohon semula.',
            $this->refusal(fn () => RegistrationWorkflow::confirm($this->unitApc, $application, ['dokumen' => true])),
        );
        $this->assertSame(0, $application->payments()->count());
    }

    /**
     * What was paid for cannot be withdrawn, so the registrar has to be able to end it.
     */
    public function test_a_paid_application_of_an_ended_year_still_reaches_the_registrar(): void
    {
        $application = $this->awaitingRon();
        RegistrationWorkflow::sendBack($this->registrar, $application, 'Alamat tidak lengkap');
        RegistrationWorkflow::saveDraft($this->applicant, $application, ['declaration_accepted' => true]);
        RegistrationWorkflow::submit($this->applicant, $application);
        $this->travelTo('2028-01-03 09:00');

        RegistrationWorkflow::confirm($this->unitApc, $application, ['dokumen' => true]);
        RegistrationWorkflow::reject($this->registrar, $application, 'Tahun telah tamat');

        $this->assertSame('ditolak', $application->status);
    }

    public function test_a_suspended_licence_cannot_be_replaced_by_a_new_application(): void
    {
        $application = $this->awaitingApc(2027);
        $suspended = $this->hold('apc', 2027, facility: Facility::factory()->create());
        $suspended->update(['license_no' => '77/2027', 'status' => 'digantung']);
        $expected = 'APC 77/2027 anda sedang digantung. Hubungi Unit APC.';

        $this->assertSame($expected, $this->refusal(fn () => RegistrationWorkflow::approve($this->registrar, $application)));

        $application->update(['status' => 'ditutup']);
        $this->assertSame($expected, $this->refusal(fn () => RegistrationWorkflow::start($this->applicant, 'NA')));

        $this->travelTo('2028-01-03 09:00');
        $this->assertSame(2028, RegistrationWorkflow::start($this->applicant, 'NA')->year);
    }

    public function test_a_corrected_name_or_ic_goes_back_before_the_certificate_is_printed(): void
    {
        $application = $this->awaitingApc(2027);
        $this->nurse->update(['ic_no' => '900101145555']);

        $this->assertSame(
            'Nama, No. KP atau No. Pendaftaran LJM jururawat telah berubah. Pulangkan permohonan untuk dikemas kini.',
            $this->refusal(fn () => RegistrationWorkflow::approve($this->registrar, $application)),
        );

        RegistrationWorkflow::sendBack($this->registrar, $application, 'No. KP berubah');
        RegistrationWorkflow::saveDraft($this->applicant, $application, ['declaration_accepted' => true]);
        $this->assertSame('900101145555', $application->ic_no);
    }

    public function test_a_nurse_who_moved_after_the_review_goes_back_to_the_new_employer(): void
    {
        $application = $this->awaitingApc(2027);
        $this->nurse->update(['facility_id' => Facility::factory()->create()->id]);

        $this->assertSame(
            'Fasiliti jururawat telah berubah. Pulangkan permohonan untuk dikemas kini.',
            $this->refusal(fn () => RegistrationWorkflow::approve($this->registrar, $application)),
        );
    }

    public function test_sent_back_after_payment_is_not_charged_again(): void
    {
        $application = $this->awaitingRon(years: 2);

        RegistrationWorkflow::sendBack($this->registrar, $application, 'Alamat tidak lengkap');
        $this->assertSame(['tidak_lengkap', false], [$application->status, $application->declaration_accepted]);

        RegistrationWorkflow::saveDraft($this->applicant, $application, ['years' => 3, 'declaration_accepted' => true]);
        RegistrationWorkflow::submit($this->applicant, $application);
        RegistrationWorkflow::confirm($this->unitApc, $application, ['dokumen' => true]);

        $this->assertSame(['menunggu_kelulusan', 2, 1], [$application->status, $application->years, $application->payments()->count()]);
    }

    public function test_failed_file_write_issues_nothing(): void
    {
        $ron = $this->hold('ron', 2027);
        $application = $this->awaitingApc(2027);
        Storage::disk('local')->makeDirectory("{$application->storageDirectory()}/dokumen.pdf");

        $this->assertSame(
            'Dokumen tidak dapat disimpan, jadi permohonan belum diluluskan. Cuba lagi atau hubungi pentadbir sistem.',
            $this->refusal(fn () => RegistrationWorkflow::approve($this->registrar, $application)),
        );

        $this->assertSame(['aktif', 'menunggu_kelulusan', 1], [$ron->fresh()->status, $application->fresh()->status, $this->nurse->licenses()->count()]);
    }

    public function test_death_closes_everything_and_separation_closes_the_apc_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $apc = $this->awaitingApc(2027);
        RecordNurseSeparation::handle($this->nurse, $admin, 'bersara_wajib', '2027-08-02');
        $this->assertSame(['ditutup', 'Jururawat telah berpisah daripada perkhidmatan.'], [$apc->refresh()->status, $apc->outcome_reason]);

        $ron = $this->awaitingPayment(years: 1);
        $other = Nurse::factory()->create();
        $otherRon = RegistrationApplication::factory()->for($other)->ron()->withStatus('menunggu_bayaran')->create();
        RecordNurseSeparation::handle($other, $admin, 'bersara_wajib', '2027-08-02');
        $this->assertSame('menunggu_bayaran', $otherRon->refresh()->status);

        RecordNurseDeath::handle($this->nurse, '2027-08-02', 'Ujian');
        $this->assertSame(['ditutup', 'Jururawat telah direkod meninggal dunia.'], [$ron->refresh()->status, $ron->outcome_reason]);
        $this->assertSame('menunggu_bayaran', $otherRon->refresh()->status);
    }

    public function test_apc_numbers_run_per_year_from_the_configured_first_number(): void
    {
        config(['spmjm.registration.first_apc_number' => 125991, 'spmjm.registration.first_apc_number_year' => 2027]);
        NurseLicense::factory()->for(Nurse::factory())->apc(2027)->create(['license_no' => '125992/2027']);

        $numbers = [];

        foreach ([2027, 2027, 2028] as $year) {
            $this->nurse = Nurse::factory()->create(['facility_id' => $this->facility->id, 'ward_id' => $this->nurse->ward_id]);
            $this->applicant = User::factory()->nurseUser($this->nurse)->create();
            $this->hold('apc', $year - 1);

            $application = $this->awaitingApc($year);
            RegistrationWorkflow::approve($this->registrar, $application);
            $numbers[] = $application->license()->sole()->license_no;
        }

        $this->assertSame(['125991/2027', '125993/2027', '1/2028'], $numbers);
    }

    public function test_a_first_number_without_a_year_applies_to_every_year(): void
    {
        config(['spmjm.registration.first_apc_number' => 125991, 'spmjm.registration.first_apc_number_year' => '']);
        $application = $this->awaitingApc(2027);

        RegistrationWorkflow::approve($this->registrar, $application);

        $this->assertSame('125991/2027', $application->license->license_no);
    }

    private function hold(string $code, int $year, int $years = 1, ?Facility $facility = null): NurseLicense
    {
        $licence = NurseLicense::factory()->for($this->nurse);

        return ($code === 'apc' ? $licence->apc($year) : $licence->ron($year, $years))
            ->create(['facility_id' => ($facility ?? $this->facility)->id]);
    }

    /**
     * An APC the employer has confirmed, with nothing left to pay.
     */
    private function awaitingApc(int $year = 2028): RegistrationApplication
    {
        $application = RegistrationApplication::factory()->for($this->nurse->fresh())->ready()->create(['year' => $year]);
        $checks = ['perkhidmatan' => true, 'cpd' => true, 'kategori' => true, 'dokumen' => true];

        RegistrationWorkflow::submit($this->applicant, $application);
        RegistrationWorkflow::confirm($this->matron, $application, $checks);

        if ($application->status === 'menunggu_bayaran') {
            RegistrationWorkflow::confirmPayment($this->applicant, $application, 'simulasi');
        }

        return $application;
    }

    private function awaitingPayment(int $years): RegistrationApplication
    {
        $application = RegistrationApplication::factory()->for($this->nurse->fresh())->ron($years)->ready()->create();
        RegistrationWorkflow::submit($this->applicant, $application);
        RegistrationWorkflow::confirm($this->unitApc, $application, ['dokumen' => true]);

        return $application;
    }

    private function awaitingRon(int $years = 1): RegistrationApplication
    {
        return tap($this->awaitingPayment($years), fn (RegistrationApplication $application) => RegistrationWorkflow::confirmPayment($this->applicant, $application, 'simulasi'));
    }

    /**
     * @return list<string>
     */
    private function steps(RegistrationApplication $application): array
    {
        return $application->events()->orderBy('id')->pluck('step')->all();
    }

    private function refusal(callable $action): string
    {
        try {
            $action();
        } catch (ValidationException $exception) {
            return $exception->getMessage();
        }

        $this->fail('Tindakan ini sepatutnya ditolak.');
    }
}
