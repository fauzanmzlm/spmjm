<?php

namespace Tests\Feature;

use App\Filament\Pages\PemisahanPerkhidmatan;
use App\Filament\Resources\RegistrationApplications\Pages\EditRegistrationApplication;
use App\Filament\Resources\RegistrationApplications\Pages\ListRegistrationApplications;
use App\Filament\Resources\RegistrationApplications\Pages\PayRegistrationApplication;
use App\Filament\Resources\RegistrationApplications\Pages\ViewRegistrationApplication;
use App\Models\ApcType;
use App\Models\Facility;
use App\Models\LicenseType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\NurseSeparation;
use App\Models\Payment;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Models\Ward;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The APC and RON workflows from start to finish, on the screens the users see.
 */
class RegistrationJourneyTest extends TestCase
{
    use RefreshDatabase;

    private Nurse $nurse;

    private NurseLicense $apc;

    private User $applicant;

    private User $matron;

    private User $hr;

    private User $unitApc;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['livewire.temporary_file_upload.cleanup' => false, 'spmjm.tpc.payment_simulation' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->travelTo('2027-08-02 09:00');

        LicenseType::query()->create(['code' => 'APC', 'name' => 'Sijil Amalan Perawat']);
        $facility = Facility::factory()->create(['name' => 'Hospital Damai']);
        $ward = Ward::query()->create(['facility_id' => $facility->id, 'code' => 'W-1', 'name' => 'Wad 1']);
        $this->nurse = Nurse::factory()->create(['name' => 'Nur Aisyah', 'ic_no' => '900101145555', 'facility_id' => $facility->id, 'ward_id' => $ward->id]);
        $this->apc = NurseLicense::factory()->for($this->nurse)->apc(2027)->create(['facility_id' => $facility->id]);
        $this->applicant = User::factory()->nurseUser($this->nurse)->create();
        $this->matron = User::factory()->matron($ward)->create();
        $this->hr = User::factory()->hr($facility)->create();
        $this->unitApc = User::factory()->unitApc()->create();
        $this->registrar = User::factory()->registrar()->create(['name' => 'Puan Pendaftar']);
    }

    public function test_a_late_renewal_is_corrected_fined_and_valid_from_new_year(): void
    {
        $this->travelTo('2027-10-05 09:00');
        $application = $this->start('NA');

        // 01: the nurse adds points that are not on record yet.
        $this->fill($application, ['form_data.jawatan' => 'Jururawat U9', 'form_data.mata_tambahan' => 20], ['cpd_lb']);

        // 05–06: returned once and corrected.
        $this->open($this->matron, $application)->callAction('pulangkan', ['reason' => 'Borang CPD-LB tidak jelas.'])->assertHasNoActionErrors();
        $this->edit($application)
            ->assertSee('Borang CPD-LB tidak jelas.')
            ->fillForm(['declaration_accepted' => true])
            ->callAction('hantar')
            ->assertHasNoErrors();
        $this->open($this->matron, $application)
            ->callAction('sahkan', ['checks' => ['perkhidmatan' => true, 'cpd' => true, 'dokumen' => true]])
            ->assertNotified('Permohonan disahkan. Pemohon diminta membayar RM10.00');

        // 07–08: the first attempt to pay fails, the second goes through.
        $this->pay($application)->callAction('gagal')->callAction('berjaya');

        // 09–10: approved, printed, and checked by its code before and after it starts.
        $this->open($this->registrar, $application)->callAction('luluskan')->assertNotified('Permohonan diluluskan. APC 1/2028 dikeluarkan');
        $this->assertDocument($application);

        $license = $application->fresh()->license;
        $this->assertSame(['2028-01-01', '2028-12-31', 20], [$license->starts_at->toDateString(), $license->expires_at->toDateString(), $license->cpd_points]);
        $this->get($license->verificationUrl())->assertOk()->assertSee('BELUM BERMULA');
        $this->travelTo('2028-01-01 00:00');
        $this->get($license->verificationUrl())->assertOk()->assertSee('SAH / VALID')->assertDontSee('900101145555');

        $this->assertSame(['aktif', 1], [$this->apc->fresh()->status, Payment::query()->sole()->failed_attempts]);
        $this->assertSame(['01', '05', '06', '05', '07', '08', '08', '09', '10'], $this->steps($application));
    }

    public function test_a_retired_nurse_keeps_the_name_on_the_register_and_later_returns(): void
    {
        // HR records the retirement. The nurse can still sign in, but no longer apply for an APC.
        Livewire::actingAs($this->hr)->test(PemisahanPerkhidmatan::class)
            ->callAction('rekodPemisahan', data: ['nurse_id' => $this->nurse->id, 'reason' => 'bersara_wajib', 'effective_on' => '2027-08-02'])
            ->assertHasNoActionErrors();
        $this->applicant->refresh();
        $this->nurse->refresh();
        $this->list('NA')->assertActionDisabled('mohon');

        $ron = $this->start('NR');
        $this->fill($ron, ['years' => 3, 'form_data.sebab' => 'pesara'], ['perakuan_pendaftaran', 'surat_pencen']);
        $this->open($this->unitApc, $ron)
            ->callAction('sahkan', ['checks' => ['dokumen' => true]])
            ->assertNotified('Permohonan disahkan. Pemohon diminta membayar RM75.00');
        $this->pay($ron)->callAction('berjaya');
        $this->open($this->registrar, $ron)->callAction('luluskan')->assertNotified('Permohonan diluluskan. RON RON-2027-0001 dikeluarkan');
        $this->assertDocument($ron);

        $retained = $ron->fresh()->license;
        $this->assertSame(['2027-08-02', '2029-12-31'], [$retained->starts_at->toDateString(), $retained->expires_at->toDateString()]);
        $this->assertSame(['dibatalkan', 'Digantikan oleh RON-2027-0001'], [$this->apc->fresh()->status, $this->apc->fresh()->cancelled_reason]);

        // Back at work: HR takes the retirement back, and a new APC ends the RON.
        Livewire::actingAs($this->hr)->test(PemisahanPerkhidmatan::class)
            ->callTableAction('batal', NurseSeparation::query()->sole(), ['cancel_reason' => 'Kembali berkhidmat'])
            ->assertHasNoTableActionErrors();
        $this->applicant->refresh();

        $apc = $this->start('NA');
        $this->assertSame([2027, 'pemegang_ron'], [$apc->year, $apc->category]);
        $this->fill($apc, ['form_data.jawatan' => 'Jururawat U9'], ['surat_majikan']);
        $this->open($this->matron, $apc)
            ->callAction('sahkan', ['checks' => ['perkhidmatan' => true, 'dokumen' => true]])
            ->assertNotified('Permohonan disahkan dan dihantar kepada Pendaftar');
        $this->open($this->registrar, $apc)->callAction('luluskan')->assertNotified('Permohonan diluluskan. APC 1/2027 dikeluarkan');

        $this->assertSame(['dibatalkan', 'Digantikan oleh 1/2027'], [$retained->fresh()->status, $retained->fresh()->cancelled_reason]);
        $this->assertSame([7500], Payment::query()->pluck('amount_sen')->all());
        $this->actingAs($this->applicant)->get(route('registration.document', $ron))->assertForbidden();
    }

    private function start(string $kind): RegistrationApplication
    {
        $this->list($kind)->callAction('mohon')->assertHasNoActionErrors()->assertRedirect();

        return RegistrationApplication::query()->latest('id')->firstOrFail();
    }

    private function list(string $kind): Testable
    {
        return Livewire::withQueryParams(['jenis' => $kind])->actingAs($this->applicant)->test(ListRegistrationApplications::class);
    }

    /**
     * Fill in, upload what the answers call for and submit.
     *
     * @param  array<string, mixed>  $answers
     * @param  list<string>  $attachments
     */
    private function fill(RegistrationApplication $application, array $answers, array $attachments): void
    {
        $page = $this->edit($application)->fillForm([
            'apc_type_id' => ApcType::query()->where('code', 'JB')->value('id'),
            'form_data.alamat_surat' => 'No. 1, Jalan Damai, 50450 Kuala Lumpur',
            'form_data.telefon' => '012-3000000',
            'form_data.emel' => 'aisyah@contoh.test',
            'form_data.pernah_tatatertib' => 'tidak',
            'declaration_accepted' => true,
            ...$answers,
        ]);

        foreach ($attachments as $attachment) {
            $page->assertFormFieldVisible("attachments.{$attachment}")
                ->fillForm(["attachments.{$attachment}" => [UploadedFile::fake()->create("{$attachment}.pdf", 20, 'application/pdf')]]);
        }

        $page->callAction('hantar')->assertHasNoErrors()->assertNotified('Permohonan dihantar');
    }

    private function edit(RegistrationApplication $application): Testable
    {
        return Livewire::actingAs($this->applicant)->test(EditRegistrationApplication::class, ['record' => $application->id]);
    }

    private function open(User $user, RegistrationApplication $application): Testable
    {
        return Livewire::actingAs($user)->test(ViewRegistrationApplication::class, ['record' => $application->id]);
    }

    private function pay(RegistrationApplication $application): Testable
    {
        return Livewire::actingAs($this->applicant)->test(PayRegistrationApplication::class, ['record' => $application->id]);
    }

    private function assertDocument(RegistrationApplication $application): void
    {
        $this->actingAs($this->applicant)
            ->get(route('registration.document', $application))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    /**
     * @return list<string>
     */
    private function steps(RegistrationApplication $application): array
    {
        return $application->events()->orderBy('id')->pluck('step')->all();
    }
}
