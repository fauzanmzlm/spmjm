<?php

namespace Tests\Feature;

use App\Filament\Pages\DashboardSistem;
use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Filament\Resources\TpcCertificates\Pages\ListTpcCertificates;
use App\Filament\Resources\TpcCertificates\TpcCertificateResource;
use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\SpmjmMenu;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class TpcCertificateRegisterTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    private User $applicant;

    private User $unitTpc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-15 09:00:00');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
        TpcQuota::factory()->for($this->hospital)->create(['count' => 10]);
        $this->applicant = User::factory()->facilityUser($this->hospital)->create();
        $this->unitTpc = User::factory()->unitTpc()->create();
    }

    public function test_menu_opens_the_list_for_those_who_take_part_or_oversee(): void
    {
        foreach ([$this->applicant, $this->unitTpc, User::factory()->registrar()->create(), User::factory()->create(['role' => 'auditor'])] as $user) {
            $this->actingAs($user);
            $this->assertContains('Sijil TPC', $this->dashboardItems($user), $user->role);
            $this->get('/admin')->assertOk()->assertSeeInOrder(['Pembaharuan TPC', 'Sijil TPC']);
            $this->get(TpcCertificateResource::getUrl())->assertOk()->assertSee('Sijil TPC');
        }

        $matron = User::factory()->create(['role' => 'matron']);
        $this->actingAs($matron);
        $this->assertNotContains('Sijil TPC', $this->dashboardItems($matron));
        $this->get(TpcCertificateResource::getUrl())->assertForbidden();
    }

    public function test_facility_sees_its_own_nurses_and_the_quota_that_is_left(): void
    {
        $own = $this->certificate('2026-06-01', ['name' => 'Maria Santos', 'tpc_no' => 'T2468']);
        $elsewhere = $this->certificate('2026-06-01', ['name' => 'Anand Kumar', 'tpc_no' => 'T2451'], Facility::factory()->privateHospital()->create(['name' => 'Hospital Lain']));

        $this->list($this->applicant)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$elsewhere])
            ->assertSee('Kuota 10 · digunakan 1 · baki 9')
            ->assertTableColumnStateSet('tpc_no', 'T2468', $own)
            ->assertTableColumnStateSet('nurse.name', 'Maria Santos', $own)
            ->assertTableColumnFormattedStateSet('expires_on', '31/05/2027', $own)
            ->assertTableColumnHidden('facility.name');

        $this->list($this->unitTpc)
            ->assertCanSeeTableRecords([$own, $elsewhere])
            ->assertTableColumnVisible('facility.name')
            ->assertDontSee('digunakan')
            ->searchTable('T2451')
            ->assertCanSeeTableRecords([$elsewhere])
            ->assertCanNotSeeTableRecords([$own]);
    }

    public function test_status_tells_which_certificates_need_attention(): void
    {
        $nearlyOver = $this->certificate('2026-03-16');
        $valid = $this->certificate('2026-03-17');
        $cancelled = TpcCertificate::factory()->for($this->hospital)->startingOn('2026-06-01')->cancelled()->create();
        $over = $this->certificate('2025-12-01');
        $upcoming = $this->certificate('2027-02-01');

        $list = $this->list($this->unitTpc)
            // What ends soonest comes first, and what is over comes last.
            ->assertCanSeeTableRecords([$nearlyOver, $valid, $upcoming, $over, $cancelled], inOrder: true);

        foreach ([
            'Hampir tamat' => $nearlyOver,
            'Sah' => $valid,
            'Belum bermula' => $upcoming,
            'Tamat' => $over,
            'Dibatalkan' => $cancelled,
        ] as $label => $certificate) {
            $list->assertTableColumnFormattedStateSet('status', $label, $certificate);
        }
    }

    public function test_certificates_that_were_replaced_are_shown_on_request(): void
    {
        $nurse = TpcNurse::factory()->create();
        $replaced = $this->certificateOf($nurse, '2025-06-01');
        $running = $this->certificateOf($nurse, '2026-06-01');
        $lapsed = $this->certificate('2025-06-01');

        // Still valid, although the renewal is already approved.
        $renewedEarly = TpcNurse::factory()->create();
        $current = $this->certificateOf($renewedEarly, '2026-02-01');
        $next = $this->certificateOf($renewedEarly, '2027-02-01');

        $this->list($this->applicant)
            ->assertCanSeeTableRecords([$running, $lapsed, $current, $next])
            ->assertCanNotSeeTableRecords([$replaced])
            ->filterTable('sijil_lama', ['tunjuk' => true])
            ->assertCanSeeTableRecords([$replaced, $running, $lapsed, $current, $next]);
    }

    public function test_row_opens_the_application_behind_the_certificate(): void
    {
        $application = TpcCertificateApplication::factory()->for($this->hospital)->withStatus('selesai')->create();
        $certificate = $this->certificate('2026-06-01');
        $certificate->update(['tpc_certificate_application_id' => $application->id]);

        $this->list($this->applicant)->assertSee(TpcCertificateApplicationResource::getUrl('view', ['record' => $application]));
    }

    public function test_facility_renews_from_the_list(): void
    {
        $certificate = $this->certificate('2026-03-01', ['name' => 'Maria Santos']);

        $this->list($this->applicant)
            ->callAction(TestAction::make('perbaharui')->table($certificate))
            ->assertRedirect(TpcCertificateApplicationResource::getUrl('edit', ['record' => TpcCertificateApplication::query()->sole()]));

        $draft = TpcCertificateApplication::query()->sole();
        $this->assertSame(['RT', 'draf', $certificate->tpc_nurse_id], [$draft->type, $draft->status, $draft->tpc_nurse_id]);

        // The same button leads back to the draft instead of starting another.
        $this->list($this->applicant)
            ->callAction(TestAction::make('perbaharui')->table($certificate))
            ->assertRedirect(TpcCertificateApplicationResource::getUrl('edit', ['record' => $draft]));
        $this->assertSame(1, TpcCertificateApplication::query()->count());
    }

    public function test_renewing_is_offered_only_when_it_is_possible(): void
    {
        $renewable = $this->certificate('2026-03-01');
        $lapsed = $this->certificate('2025-12-01');

        $tooEarly = $this->certificate('2026-10-01');
        $cancelled = TpcCertificate::factory()->for($this->hospital)->startingOn('2026-02-15')->cancelled()->create();
        $renewed = TpcNurse::factory()->create();
        $current = $this->certificateOf($renewed, '2026-02-01');
        $next = $this->certificateOf($renewed, '2027-02-01');
        $inProgress = $this->certificate('2026-02-10');
        TpcCertificateApplication::factory()->for($this->hospital)->renewal($inProgress->nurse)->withStatus('menunggu_semakan')->create();

        $list = $this->list($this->applicant);

        foreach ([$renewable, $lapsed] as $certificate) {
            $list->assertActionVisible(TestAction::make('perbaharui')->table($certificate));
        }

        foreach ([$tooEarly, $cancelled, $current, $next, $inProgress] as $certificate) {
            $list->assertActionHidden(TestAction::make('perbaharui')->table($certificate));
        }

        $this->list($this->unitTpc)->assertActionHidden(TestAction::make('perbaharui')->table($renewable));
    }

    public function test_renewing_without_a_running_quota_is_explained(): void
    {
        $certificate = $this->certificate('2026-03-01');
        TpcQuota::query()->update(['expires_on' => '2027-01-14']);

        $this->list($this->applicant)
            ->callAction(TestAction::make('perbaharui')->table($certificate))
            ->assertNotified('Tiada kuota JTWA aktif. Mohon kuota dahulu.')
            ->assertNoRedirect();

        $this->assertSame(0, TpcCertificateApplication::query()->count());
    }

    public function test_unit_cancels_a_certificate_with_a_date_and_a_reason(): void
    {
        $certificate = $this->certificate('2026-06-01', ['name' => 'Maria Santos', 'tpc_no' => 'T2468']);
        $cancel = TestAction::make('batalkan')->table($certificate);

        $this->list($this->unitTpc)
            ->mountAction($cancel)
            ->assertMountedActionModalSee('Batalkan sijil T2468 Maria Santos?')
            ->assertSchemaStateSet(['cancelled_on' => '2027-01-15'])
            ->fillForm(['cancelled_on' => '2027-01-16', 'reason' => ' '])
            ->callMountedAction()
            ->assertHasFormErrors(['cancelled_on', 'reason'])
            ->assertMountedActionModalSee('Tarikh tidak boleh pada masa hadapan.');
        $this->list($this->unitTpc)
            ->callAction($cancel, ['cancelled_on' => '2026-05-31', 'reason' => 'Tamat perkhidmatan.'])
            ->assertHasFormErrors(['cancelled_on'])
            ->assertMountedActionModalSee('Tarikh tidak boleh sebelum sijil dikeluarkan.');
        $this->assertNull($certificate->fresh()->cancelled_on);

        $this->list($this->unitTpc)
            ->callAction($cancel, ['cancelled_on' => '2027-01-10', 'reason' => 'Tamat perkhidmatan.'])
            ->assertHasNoFormErrors()
            ->assertNotified('Sijil TPC dibatalkan')
            ->assertActionHidden($cancel);

        $certificate->refresh();
        $this->assertSame(
            ['2027-01-10', 'Tamat perkhidmatan.', $this->unitTpc->id],
            [$certificate->cancelled_on->toDateString(), $certificate->cancelled_reason, $certificate->cancelled_by],
        );
    }

    public function test_only_the_unit_cancels_and_only_what_is_still_in_force(): void
    {
        $valid = $this->certificate('2026-06-01');
        $over = $this->certificate('2025-06-01');

        $this->list($this->unitTpc)->assertActionHidden(TestAction::make('batalkan')->table($over));

        foreach ([$this->applicant, User::factory()->registrar()->create(), User::factory()->create(['role' => 'admin']), User::factory()->create(['role' => 'auditor'])] as $user) {
            $this->list($user)->assertActionHidden(TestAction::make('batalkan')->table($valid));
        }
    }

    public function test_certificate_already_cancelled_in_another_tab_is_explained(): void
    {
        $certificate = $this->certificate('2026-06-01');
        $openTab = $this->list($this->unitTpc)
            ->mountAction(TestAction::make('batalkan')->table($certificate))
            ->fillForm(['cancelled_on' => '2027-01-12', 'reason' => 'Kali kedua.']);

        $certificate->update(['cancelled_on' => '2027-01-10', 'cancelled_reason' => 'Kali pertama.']);
        $openTab->callMountedAction();

        $this->assertSame(['2027-01-10', 'Kali pertama.'], [$certificate->fresh()->cancelled_on->toDateString(), $certificate->fresh()->cancelled_reason]);
    }

    public function test_name_under_the_number_is_escaped(): void
    {
        $this->certificate('2026-06-01', ['name' => '<b>Maria</b>', 'tpc_no' => 'T2468']);

        $this->list($this->unitTpc)->assertSee('T2468')->assertDontSee('<b>Maria</b>', false);
    }

    public function test_card_opens_straight_from_the_list_for_those_who_may_see_it(): void
    {
        $application = TpcCertificateApplication::factory()->for($this->hospital)->withStatus('selesai')->create();
        $certificate = TpcCertificate::factory()->for($this->hospital)->create(['tpc_certificate_application_id' => $application->id]);
        $card = TestAction::make('kad')->table($certificate);

        $this->list($this->applicant)->assertActionVisible($card)->assertActionHasUrl($card, route('tpc.certificate.card', $application));
        $this->list($this->unitTpc)->assertActionVisible($card);
        $this->list(User::factory()->create(['role' => 'auditor']))->assertActionHidden($card);

        $certificate->update(['cancelled_on' => '2027-01-10', 'cancelled_reason' => 'Tamat perkhidmatan.']);
        $this->list($this->applicant)->assertActionHidden($card);
    }

    public function test_dashboard_tells_each_role_what_is_waiting_for_them(): void
    {
        TpcCertificateApplication::factory()->for($this->hospital)->withStatus('menunggu_semakan')->count(2)->create();
        TpcQuotaApplication::factory()->for($this->hospital)->renewal()->ready()->awaitingDecision()->create();
        $registrar = User::factory()->registrar()->create();

        $this->assertSame(['Pendaftaran Baharu TPC' => 2], $this->pendingOnDashboard($this->unitTpc));
        $this->assertSame(['Pembaharuan Kuota JTWA' => 1], $this->pendingOnDashboard($registrar));
        $this->assertSame([], $this->pendingOnDashboard($this->applicant));

        $this->actingAs($this->unitTpc)->get('/admin')->assertOk()->assertSee('Perlu Tindakan Anda');
        $this->actingAs($this->applicant)->get('/admin')->assertOk()->assertSee('Tiada permohonan menunggu tindakan anda.');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertOk()->assertDontSee('Perlu Tindakan Anda');
    }

    /**
     * @return array<string, int>
     */
    private function pendingOnDashboard(User $user): array
    {
        return array_column(Livewire::actingAs($user)->test(DashboardSistem::class)->instance()->getPendingTasks(), 'count', 'label');
    }

    /**
     * @param  array<string, mixed>  $nurse
     */
    private function certificate(string $startsOn, array $nurse = [], ?Facility $facility = null): TpcCertificate
    {
        return $this->certificateOf(TpcNurse::factory()->create($nurse), $startsOn, $facility);
    }

    private function certificateOf(TpcNurse $nurse, string $startsOn, ?Facility $facility = null): TpcCertificate
    {
        return TpcCertificate::factory()->for($nurse, 'nurse')->for($facility ?? $this->hospital)->startingOn($startsOn)->create();
    }

    private function list(User $user): Testable
    {
        return Livewire::actingAs($user)->test(ListTpcCertificates::class);
    }

    /**
     * @return list<string>
     */
    private function dashboardItems(User $user): array
    {
        return array_column(array_merge(...array_column(SpmjmMenu::dashboardModules($user), 'items') ?: [[]]), 'label');
    }
}
