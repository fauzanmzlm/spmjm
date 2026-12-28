<?php

namespace Tests\Feature;

use App\Filament\Resources\RegistrationApplications\Pages\PayRegistrationApplication;
use App\Filament\Resources\RegistrationApplications\Pages\ViewRegistrationApplication;
use App\Filament\Resources\RegistrationApplications\RegistrationApplicationResource;
use App\Models\Facility;
use App\Models\LicenseType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Models\Ward;
use App\Support\Registration\RegistrationWorkflow;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationViewTest extends TestCase
{
    use RefreshDatabase;

    private const ACTIONS = ['kemaskini', 'tarikBalik', 'bayar', 'dokumen', 'pulangkan', 'tolak', 'sahkan', 'luluskan'];

    private Facility $facility;

    private Nurse $nurse;

    /**
     * @var array<string, User>
     */
    private array $users;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-08-02 09:00');
        config(['spmjm.tpc.payment_simulation' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        LicenseType::query()->create(['code' => 'APC', 'name' => 'Sijil Amalan Perawat']);
        $this->facility = Facility::factory()->create(['name' => 'Hospital Damai']);
        $ward = Ward::query()->create(['facility_id' => $this->facility->id, 'code' => 'W-1', 'name' => 'Wad 1']);
        $this->nurse = Nurse::factory()->create(['name' => 'Nur Aisyah', 'ic_no' => '900101145555', 'facility_id' => $this->facility->id, 'ward_id' => $ward->id]);
        $this->users = [
            'pemohon' => User::factory()->nurseUser($this->nurse)->create(),
            'matron' => User::factory()->matron($ward)->create(),
            'unit_apc' => User::factory()->unitApc()->create(),
            'pendaftar' => User::factory()->registrar()->create(['name' => 'Puan Pendaftar']),
            'admin' => User::factory()->create(['role' => 'admin']),
            'auditor' => User::factory()->create(['role' => 'auditor']),
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<string, list<string>>}>
     */
    public static function actionsByStatus(): array
    {
        $nobody = ['pemohon' => [], 'matron' => [], 'unit_apc' => [], 'pendaftar' => [], 'admin' => [], 'auditor' => []];
        $ronNobody = array_diff_key($nobody, ['matron' => true]);

        return [
            'APC draf' => ['NA', 'draf', ['pemohon' => ['kemaskini']]],
            'APC menunggu semakan' => ['NA', 'menunggu_semakan', [...$nobody, 'pemohon' => ['tarikBalik'], 'matron' => ['pulangkan', 'sahkan']]],
            'APC perlu dibetulkan' => ['NA', 'tidak_lengkap', [...$nobody, 'pemohon' => ['kemaskini', 'tarikBalik']]],
            'APC menunggu bayaran' => ['NA', 'menunggu_bayaran', [...$nobody, 'pemohon' => ['tarikBalik', 'bayar']]],
            'APC menunggu kelulusan' => ['NA', 'menunggu_kelulusan', [...$nobody, 'pendaftar' => ['dokumen', 'pulangkan', 'tolak', 'luluskan']]],
            'APC selesai' => ['NA', 'selesai', [...$nobody, 'pemohon' => ['dokumen'], 'matron' => ['dokumen'], 'unit_apc' => ['dokumen'], 'pendaftar' => ['dokumen']]],
            'APC ditolak' => ['NA', 'ditolak', $nobody],
            'RON menunggu semakan' => ['NR', 'menunggu_semakan', [...$ronNobody, 'pemohon' => ['tarikBalik'], 'unit_apc' => ['pulangkan', 'sahkan']]],
            'RON menunggu kelulusan' => ['NR', 'menunggu_kelulusan', [...$ronNobody, 'pendaftar' => ['dokumen', 'pulangkan', 'tolak', 'luluskan']]],
            'RON ditutup' => ['NR', 'ditutup', $ronNobody],
        ];
    }

    /**
     * @param  array<string, list<string>>  $expected
     */
    #[DataProvider('actionsByStatus')]
    public function test_each_role_sees_only_its_actions_in_each_status(string $kind, string $status, array $expected): void
    {
        $application = RegistrationApplication::factory()
            ->for($this->nurse)
            ->when($kind === 'NR', fn ($factory) => $factory->ron())
            ->withStatus($status)
            ->create();

        if ($status === 'menunggu_bayaran') {
            $application->payments()->create(['code' => 'APC', 'description' => 'Denda', 'amount_sen' => 1000, 'bill_no' => 'BIL-1']);
        }

        if ($status === 'selesai') {
            NurseLicense::factory()->for($this->nurse)->apc(2028)->create(['registration_application_id' => $application->id]);
        }

        foreach ($expected as $role => $visible) {
            $page = $this->open($role, $application);

            foreach (self::ACTIONS as $action) {
                in_array($action, $visible, true)
                    ? $page->assertActionVisible($action)
                    : $page->assertActionHidden($action);
            }
        }
    }

    public function test_matron_confirms_after_ticking_every_statement(): void
    {
        $application = $this->submittedApc(recordedPoints: 17, declaredPoints: 3);

        $page = $this->open('matron', $application)
            ->assertSee('17 mata dalam sistem + 3 mata diisi pemohon')
            ->callAction('sahkan', ['checks' => ['perkhidmatan' => true, 'cpd' => false, 'dokumen' => true]])
            ->assertHasActionErrors(['checks.cpd']);
        $this->assertSame('menunggu_semakan', $application->fresh()->status);

        $page->setActionData(['checks' => ['cpd' => true]])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('Permohonan disahkan dan dihantar kepada Pendaftar');

        $this->assertSame('menunggu_kelulusan', $application->fresh()->status);
        $this->open('pendaftar', $application)
            ->assertSee('Mata CPD (20) telah disemak dengan rekod myCPD atau borang CPD-LB.');
    }

    public function test_a_returned_application_tells_the_applicant_why(): void
    {
        $application = $this->submittedApc();

        $this->open('matron', $application)
            ->callAction('pulangkan', ['reason' => ''])
            ->assertHasActionErrors(['reason'])
            ->setActionData(['reason' => 'Borang CPD-LB tidak jelas'])
            ->callMountedAction()
            ->assertNotified('Permohonan dipulangkan kepada pemohon');

        $this->assertSame('tidak_lengkap', $application->fresh()->status);
        $this->open('pemohon', $application)->assertSee('Dipulangkan 02/08/2027')->assertSee('Borang CPD-LB tidak jelas');
    }

    public function test_the_registrar_returns_rejects_or_approves(): void
    {
        $returned = $this->awaitingApproval();
        $this->open('pendaftar', $returned)->callAction('pulangkan', ['reason' => 'Alamat tidak lengkap']);
        $this->assertSame('tidak_lengkap', $returned->fresh()->status);
        $returned->update(['status' => 'ditutup']);

        $rejected = $this->awaitingApproval();
        $this->open('pendaftar', $rejected)
            ->callAction('tolak', ['reason' => ''])
            ->assertHasActionErrors(['reason'])
            ->setActionData(['reason' => 'Dokumen palsu'])
            ->callMountedAction()
            ->assertNotified('Permohonan ditolak');
        $this->open('pemohon', $rejected)->assertSee('Dokumen palsu');

        $approved = $this->awaitingApproval();
        $this->open('pendaftar', $approved)->callAction('luluskan')->assertNotified('Permohonan diluluskan. APC 1/2028 dikeluarkan');
        $this->open('pemohon', $approved)->assertSee('1/2028')->assertSee('01/01/2028 hingga 31/12/2028');
    }

    public function test_observers_see_neither_the_ron_reason_nor_the_attachments(): void
    {
        $application = RegistrationApplication::factory()->for($this->nurse)->ron(2)->ready([
            'sebab' => 'cuti_sakit',
            'butiran_sebab' => 'Penyakit buah pinggang',
        ])->create();
        RegistrationWorkflow::submit($this->users['pemohon'], $application);
        RegistrationWorkflow::returnForCorrection($this->users['unit_apc'], $application, 'Surat hospital tidak jelas');

        foreach (['unit_apc', 'pendaftar', 'pemohon'] as $role) {
            $this->open($role, $application)->assertSee('Penyakit buah pinggang')->assertSee('Surat cuti sakit')->assertSee('Surat hospital tidak jelas');
        }

        foreach (['admin', 'auditor'] as $role) {
            $this->open($role, $application)
                ->assertSee('Nur Aisyah')
                ->assertSee('Dipulangkan untuk dibetulkan')
                ->assertDontSee('Cuti sakit panjang')
                ->assertDontSee('Penyakit buah pinggang')
                ->assertDontSee('Surat cuti sakit')
                ->assertDontSee('Surat hospital tidak jelas');
        }

        $this->open('admin', $application)->assertSee('900101145555');
        $this->open('auditor', $application)->assertDontSee('900101145555')->assertSee('********5555');
    }

    public function test_the_applicant_sees_the_bill_and_that_it_is_not_refunded(): void
    {
        $application = $this->awaitingRonPayment(years: 3);

        $this->open('pemohon', $application)
            ->assertSee('Bayar RM75.00')
            ->assertSee('Bayaran tidak akan dikembalikan jika permohonan ditolak.');

        config(['spmjm.tpc.payment_simulation' => false]);
        $this->open('pemohon', $application)
            ->assertActionHidden('bayar')
            ->assertSee('Pembayaran dalam talian belum tersedia')
            ->assertSee('Permohonan ini menunggu di langkah ini sehingga pembayaran dibuka.');
        $this->get(RegistrationApplicationResource::getUrl('bayar', ['record' => $application]))->assertNotFound();
    }

    public function test_the_applicant_is_told_why_a_bill_can_no_longer_be_paid(): void
    {
        $application = $this->awaitingRonPayment(years: 1);
        $this->travelTo('2028-01-03 09:00');

        $this->open('pemohon', $application)
            ->assertActionHidden('bayar')
            ->assertActionVisible('tarikBalik')
            ->assertSee('Bil ini tidak boleh dibayar')
            ->assertSee('Tahun yang dimohon telah tamat. Tarik balik permohonan ini dan mohon semula.');
        Livewire::test(PayRegistrationApplication::class, ['record' => $application->id])
            ->assertRedirect(RegistrationApplicationResource::getUrl('view', ['record' => $application]));
    }

    public function test_a_failed_payment_followed_by_a_good_one_gives_one_receipt(): void
    {
        $application = $this->awaitingRonPayment(years: 1);

        $this->actingAs($this->users['pemohon']);
        Livewire::test(PayRegistrationApplication::class, ['record' => $application->id])
            ->assertSee('RM25.00')
            ->assertSee('Bayaran tidak akan dikembalikan jika permohonan ditolak.')
            ->callAction('gagal')
            ->assertNotified('Bayaran tidak berjaya')
            ->callAction('berjaya')
            ->assertNotified('Bayaran RM25.00 diterima');

        $this->assertSame('menunggu_kelulusan', $application->fresh()->status);
        $this->assertSame([1, 1], [$application->payments()->count(), $application->payments()->sole()->failed_attempts]);

        Livewire::test(PayRegistrationApplication::class, ['record' => $application->id])
            ->assertRedirect(RegistrationApplicationResource::getUrl('view', ['record' => $application]));
        $this->actingAs($this->users['unit_apc'])->get(RegistrationApplicationResource::getUrl('bayar', ['record' => $application]))->assertForbidden();
    }

    public function test_a_ron_applicant_with_a_valid_apc_is_warned_that_it_ends(): void
    {
        $warning = 'APC anda akan dibatalkan apabila RON diluluskan. Anda tidak boleh mengamal selepas itu.';
        $application = RegistrationApplication::factory()->for($this->nurse)->ron()->withStatus('menunggu_semakan')->create();
        $this->open('pemohon', $application)->assertDontSee($warning);

        NurseLicense::factory()->for($this->nurse)->apc(2027)->create(['license_no' => '77/2027']);

        $this->open('pemohon', $application)->assertSee($warning);
        $this->open('unit_apc', $application)->assertSee('APC 77/2027 akan dibatalkan apabila permohonan ini diluluskan.');
    }

    public function test_the_applicant_withdraws(): void
    {
        $application = $this->submittedApc();

        $this->open('pemohon', $application)->callAction('tarikBalik')->assertNotified('Permohonan ditarik balik');

        $this->assertSame('ditutup', $application->fresh()->status);
    }

    public function test_the_page_is_not_found_for_those_who_may_not_see_it(): void
    {
        $ron = RegistrationApplication::factory()->for($this->nurse)->ron()->withStatus('menunggu_semakan')->create();
        $url = RegistrationApplicationResource::getUrl('view', ['record' => $ron]);

        $this->actingAs($this->users['matron'])->get($url)->assertNotFound();
        $this->actingAs($this->users['pemohon'])->get($url)->assertOk();
    }

    private function open(string $role, RegistrationApplication $application): Testable
    {
        $this->actingAs($this->users[$role]);

        return Livewire::test(ViewRegistrationApplication::class, ['record' => $application->id]);
    }

    private function submittedApc(int $recordedPoints = 0, int $declaredPoints = 20): RegistrationApplication
    {
        if (! $this->nurse->licenses()->exists()) {
            NurseLicense::factory()->for($this->nurse)->apc(2027)->create(['facility_id' => $this->facility->id]);
        }

        if ($recordedPoints > 0) {
            $this->nurse->cpdRecords()->create(['title' => 'Kursus', 'completed_at' => '2027-02-01', 'points' => $recordedPoints, 'status' => 'sah']);
        }

        $application = RegistrationApplication::factory()->for($this->nurse->fresh())->ready(['mata_tambahan' => $declaredPoints])->create();
        RegistrationWorkflow::submit($this->users['pemohon'], $application);

        return $application;
    }

    private function awaitingApproval(): RegistrationApplication
    {
        return tap($this->submittedApc(), fn (RegistrationApplication $application) => RegistrationWorkflow::confirm(
            $this->users['matron'],
            $application,
            ['perkhidmatan' => true, 'cpd' => true, 'dokumen' => true],
        ));
    }

    private function awaitingRonPayment(int $years): RegistrationApplication
    {
        $application = RegistrationApplication::factory()->for($this->nurse)->ron($years)->ready()->create();
        RegistrationWorkflow::submit($this->users['pemohon'], $application);
        RegistrationWorkflow::confirm($this->users['unit_apc'], $application, ['dokumen' => true]);

        return $application;
    }
}
