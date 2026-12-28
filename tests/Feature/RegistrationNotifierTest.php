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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationNotifierTest extends TestCase
{
    use RefreshDatabase;

    private const CHECKS = ['perkhidmatan' => true, 'cpd' => true, 'dokumen' => true];

    private Facility $facility;

    private Ward $ward;

    private Nurse $nurse;

    private User $applicant;

    private User $matron;

    private User $hr;

    private User $unitApc;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-08-02 09:00');

        LicenseType::query()->create(['code' => 'APC', 'name' => 'Sijil Amalan Perawat']);
        $this->facility = Facility::factory()->create();
        $this->ward = Ward::query()->create(['facility_id' => $this->facility->id, 'code' => 'W-1', 'name' => 'Wad 1']);
        $this->nurse = Nurse::factory()->create(['name' => 'Nur Aisyah', 'facility_id' => $this->facility->id, 'ward_id' => $this->ward->id]);
        NurseLicense::factory()->for($this->nurse)->apc(2027)->create(['facility_id' => $this->facility->id]);
        $this->applicant = User::factory()->nurseUser($this->nurse)->create();
        $this->matron = User::factory()->matron($this->ward)->create();
        $this->hr = User::factory()->hr($this->facility)->create();
        $this->unitApc = User::factory()->unitApc()->create();
        $this->registrar = User::factory()->registrar()->create();
    }

    public function test_an_apc_tells_whoever_acts_next(): void
    {
        $application = $this->submitted();
        $this->assertSame(['Permohonan APC untuk disahkan'], $this->bell($this->matron));
        $this->assertSame("{$application->reference_no} · Nur Aisyah", $this->matron->notifications()->sole()->data['body']);
        $this->assertStringContainsString("/permohonan-pendaftaran/{$application->id}", $this->matron->notifications()->sole()->data['actions'][0]['url']);

        RegistrationWorkflow::returnForCorrection($this->matron, $application, 'Borang CPD-LB tidak jelas');
        $this->assertSame(['Permohonan APC perlu dibetulkan'], $this->bell($this->applicant));
        $this->assertStringContainsString('Borang CPD-LB tidak jelas', $this->applicant->notifications()->sole()->data['body']);

        RegistrationWorkflow::saveDraft($this->applicant, $application, ['declaration_accepted' => true]);
        RegistrationWorkflow::submit($this->applicant, $application);
        RegistrationWorkflow::confirm($this->matron, $application, self::CHECKS);
        $this->assertSame(['Permohonan APC untuk disahkan', 'Permohonan APC untuk disahkan'], $this->bell($this->matron));
        $this->assertSame(['Permohonan APC untuk diluluskan'], $this->bell($this->registrar));

        RegistrationWorkflow::approve($this->registrar, $application);
        $this->assertSame(['Permohonan APC perlu dibetulkan', 'Permohonan APC diluluskan'], $this->bell($this->applicant));

        $this->assertSame([[], []], [$this->bell($this->hr), $this->bell($this->unitApc)]);
    }

    public function test_a_ron_tells_the_apc_unit_and_never_says_why_it_is_asked_for(): void
    {
        $application = RegistrationApplication::factory()->for($this->nurse)->ron(3)->ready(['sebab' => 'cuti_sakit', 'butiran_sebab' => 'Penyakit buah pinggang'])->create();
        RegistrationWorkflow::submit($this->applicant, $application);
        $this->assertSame(['Permohonan RON untuk disemak'], $this->bell($this->unitApc));

        RegistrationWorkflow::returnForCorrection($this->unitApc, $application, 'Penyakit buah pinggang tiada dalam surat');
        RegistrationWorkflow::saveDraft($this->applicant, $application, ['declaration_accepted' => true]);
        RegistrationWorkflow::submit($this->applicant, $application);
        RegistrationWorkflow::confirm($this->unitApc, $application, ['dokumen' => true]);
        $this->assertSame([], $this->bell($this->registrar));

        RegistrationWorkflow::confirmPayment($this->applicant, $application, 'simulasi');
        $this->assertSame(['Permohonan RON untuk diluluskan'], $this->bell($this->registrar));

        RegistrationWorkflow::reject($this->registrar, $application, 'Penyakit buah pinggang tidak disahkan');
        $this->assertSame(['Permohonan RON perlu dibetulkan', 'Permohonan RON lengkap, sila bayar RM75.00', 'Permohonan RON ditolak'], $this->bell($this->applicant));

        foreach ([$this->applicant, $this->unitApc, $this->registrar] as $user) {
            foreach ($user->notifications as $notification) {
                $this->assertStringNotContainsStringIgnoringCase('sakit', json_encode($notification->data));
            }
        }

        $this->assertSame([[], []], [$this->bell($this->matron), $this->bell($this->hr)]);
    }

    public function test_the_registrar_returning_an_application_tells_the_applicant(): void
    {
        $application = $this->submitted();
        RegistrationWorkflow::confirm($this->matron, $application, self::CHECKS);

        RegistrationWorkflow::sendBack($this->registrar, $application, 'Alamat tidak lengkap');

        $this->assertSame(['Permohonan APC perlu dibetulkan'], $this->bell($this->applicant));
    }

    public function test_hr_is_told_when_the_ward_has_no_other_active_matron(): void
    {
        $this->matron->update(['is_active' => false]);
        $otherHr = User::factory()->hr(Facility::factory()->create())->create();
        $national = User::factory()->hr()->create();

        $this->submitted();

        $this->assertSame(['Permohonan APC untuk disahkan'], $this->bell($this->hr));
        $this->assertSame([[], [], []], [$this->bell($this->matron), $this->bell($otherHr), $this->bell($national)]);
    }

    public function test_hr_is_told_when_neither_the_nurse_nor_a_matron_has_a_ward(): void
    {
        $this->nurse->update(['ward_id' => null]);
        $this->matron->update(['ward_id' => null]);

        $this->submitted();

        $this->assertSame([[], ['Permohonan APC untuk disahkan']], [$this->bell($this->matron), $this->bell($this->hr)]);
    }

    public function test_a_matron_who_applies_is_reviewed_by_hr(): void
    {
        $this->applicant->delete();
        $this->matron->update(['nurse_id' => $this->nurse->id]);
        $this->applicant = $this->matron;

        $this->submitted();

        $this->assertSame([[], ['Permohonan APC untuk disahkan']], [$this->bell($this->matron), $this->bell($this->hr)]);
    }

    public function test_state_hr_is_told_when_the_facility_has_none(): void
    {
        $this->matron->delete();
        $this->hr->delete();
        $state = User::factory()->hr()->create(['state_id' => $this->facility->state_id]);
        $national = User::factory()->hr()->create();

        $this->submitted();

        $this->assertSame([['Permohonan APC untuk disahkan'], []], [$this->bell($state), $this->bell($national)]);
    }

    public function test_an_application_closed_by_a_separation_is_explained_but_nobody_writes_to_the_dead(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->submitted();
        RecordNurseSeparation::handle($this->nurse, $admin, 'bersara_wajib', '2027-08-02');
        $this->assertSame(['Permohonan APC ditutup'], $this->bell($this->applicant));

        $ron = RegistrationApplication::factory()->for($this->nurse)->ron()->withStatus('menunggu_semakan')->create();
        RecordNurseDeath::handle($this->nurse->fresh(), '2027-08-02', 'Ujian');

        $this->assertSame('ditutup', $ron->fresh()->status);
        $this->assertSame(['Permohonan APC ditutup'], $this->bell($this->applicant));
    }

    private function submitted(): RegistrationApplication
    {
        $application = RegistrationApplication::factory()->for($this->nurse->fresh())->ready()->create();
        RegistrationWorkflow::submit($this->applicant, $application);

        return $application;
    }

    /**
     * Titles in the order they were sent.
     *
     * @return list<string>
     */
    private function bell(User $user): array
    {
        return DB::table('notifications')->where('notifiable_id', $user->id)->orderByRaw('rowid')->pluck('data')
            ->map(fn (string $data): string => json_decode($data, true)['title'])
            ->all();
    }
}
