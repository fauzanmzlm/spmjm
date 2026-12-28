<?php

namespace Tests\Feature;

use App\Filament\Resources\NurseLicenses\NurseLicenseResource;
use App\Filament\Resources\RegistrationApplications\Pages\EditRegistrationApplication;
use App\Filament\Resources\RegistrationApplications\Pages\ListRegistrationApplications;
use App\Filament\Resources\RegistrationApplications\RegistrationApplicationResource;
use App\Models\ApcType;
use App\Models\Facility;
use App\Models\LicenseType;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Models\Ward;
use App\Support\Registration\RegistrationWorkflow;
use App\Support\SpmjmMenu;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationScreensTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    private Ward $ward;

    private Nurse $nurse;

    private User $applicant;

    private User $matron;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-08-02 09:00');
        config(['livewire.temporary_file_upload.cleanup' => false]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        LicenseType::query()->create(['code' => 'APC', 'name' => 'Sijil Amalan Perawat']);
        $this->facility = Facility::factory()->create(['name' => 'Hospital Damai']);
        $this->ward = Ward::query()->create(['facility_id' => $this->facility->id, 'code' => 'W-1', 'name' => 'Wad 1']);
        $this->nurse = Nurse::factory()->create(['ic_no' => '900101145555', 'facility_id' => $this->facility->id, 'ward_id' => $this->ward->id]);
        $this->applicant = User::factory()->nurseUser($this->nurse)->create();
        $this->matron = User::factory()->matron($this->ward)->create();
    }

    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function menus(): array
    {
        $both = ['Permohonan APC', 'Permohonan RON'];

        return [
            'nurse' => ['nurse', $both],
            'retired nurse' => ['retired', $both],
            'matron who is a nurse on record' => ['matronNurse', $both],
            'matron' => ['matron', ['Permohonan APC']],
            'HR' => ['hr', ['Permohonan APC']],
            'APC unit' => ['unitApc', $both],
            'registrar' => ['registrar', $both],
            'admin' => ['admin', $both],
            'TPC unit' => ['unitTpc', []],
            'private facility' => ['facility', []],
        ];
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('menus')]
    public function test_the_menu_offers_only_the_kinds_an_account_can_see(string $account, array $expected): void
    {
        $user = $this->account($account);
        $this->actingAs($user);

        $navigation = array_map(
            fn (NavigationItem $item): string => $item->getLabel(),
            array_filter(RegistrationApplicationResource::getNavigationItems(), fn (NavigationItem $item): bool => $item->isVisible()),
        );
        $dashboard = collect(SpmjmMenu::dashboardModules($user))->flatMap(fn (array $module): array => array_column($module['items'], 'label'));

        $this->assertSame($expected, array_values($navigation));
        $this->assertSame($expected, $dashboard->intersect(['Permohonan APC', 'Permohonan RON'])->values()->all());

        foreach (['NA' => 'Permohonan APC', 'NR' => 'Permohonan RON'] as $kind => $label) {
            $this->get(RegistrationApplicationResource::listUrl($kind))->assertStatus(in_array($label, $expected, true) ? 200 : 403);
        }
    }

    public function test_the_licence_register_keeps_its_own_menu(): void
    {
        $this->actingAs($this->matron);

        $this->assertSame('Rekod APC, RON & TPC', NurseLicenseResource::getNavigationLabel());
        $this->get('/admin')->assertOk()->assertSeeInOrder(['Permohonan APC', 'Rekod APC, RON &amp; TPC'], false);
    }

    public function test_only_nurses_on_record_can_start_an_application(): void
    {
        $this->hold(2027);

        $this->list($this->matron, 'NA')->assertActionHidden('mohon');
        $this->list($this->account('matronNurse'), 'NA')->assertActionVisible('mohon');
        $this->list($this->account('unitApc'), 'NR')->assertActionHidden('mohon');

        $this->list($this->applicant, 'NA')
            ->assertActionEnabled('mohon')
            ->callAction('mohon')
            ->assertRedirect(RegistrationApplicationResource::getUrl('edit', ['record' => RegistrationApplication::query()->sole()]));

        $draft = RegistrationApplication::query()->sole();
        $this->assertSame(['NA', 'draf', 2028], [$draft->kind, $draft->status, $draft->year]);
    }

    public function test_a_blocked_nurse_reads_why(): void
    {
        $this->nurse->update(['disciplinary_flag' => true]);

        foreach (['NA', 'NR'] as $kind) {
            $this->list($this->applicant, $kind)
                ->assertActionDisabled('mohon')
                ->assertSee('Permohonan baharu tidak dibenarkan sekarang: Permohonan tidak dibenarkan kerana terdapat tindakan tatatertib. Hubungi Unit APC.');
        }

        $this->list($this->matron, 'NA')->assertDontSee('tindakan tatatertib');
    }

    public function test_the_list_shows_one_kind_and_only_what_the_user_may_see(): void
    {
        $draft = $this->application()->create();
        $apc = $this->application()->withStatus('menunggu_semakan')->create();
        $ron = $this->application()->ron(2)->withStatus('menunggu_semakan')->create();
        $elsewhere = RegistrationApplication::factory()->withStatus('menunggu_semakan')->create();

        $this->list($this->applicant, 'NA')->assertCanSeeTableRecords([$draft, $apc])->assertCanNotSeeTableRecords([$ron, $elsewhere]);
        $this->list($this->matron, 'NA')->assertCanSeeTableRecords([$apc])->assertCanNotSeeTableRecords([$draft, $elsewhere]);
        $this->list($this->account('unitApc'), 'NR')->assertCanSeeTableRecords([$ron])->assertCanNotSeeTableRecords([$apc])->assertSee('2027–2028');
        $this->list($this->account('registrar'), 'XX')->assertCanSeeTableRecords([$apc, $elsewhere])->assertCanNotSeeTableRecords([$ron]);
    }

    public function test_auditors_see_and_search_only_a_masked_ic_number(): void
    {
        $application = $this->application()->withStatus('menunggu_semakan')->create(['ic_no' => '900101145555']);

        $this->list($this->account('auditor'), 'NA')
            ->assertTableColumnFormattedStateSet('ic_no', '********5555', $application)
            ->assertDontSee('900101145555')
            ->searchTable('900101145555')
            ->assertCanNotSeeTableRecords([$application]);
        $this->list($this->matron, 'NA')->searchTable('900101145555')->assertCanSeeTableRecords([$application]);
    }

    public function test_the_required_attachments_follow_the_answers(): void
    {
        $this->travelTo('2027-02-01');
        $draft = $this->draft('NA');

        $page = $this->edit($draft)
            ->assertSee('Kali pertama')
            ->assertFormFieldVisible('attachments.surat_lantikan_spa')
            ->assertFormFieldHidden('attachments.cpd_lb')
            ->assertFormFieldHidden('form_data.mata_tambahan')
            ->fillForm(['form_data.no_apc_terakhir' => '55/2026', 'form_data.tahun_apc_terakhir' => 2026])
            ->assertSee('Pembaharuan')
            ->assertFormFieldHidden('attachments.surat_lantikan_spa')
            ->assertFormFieldVisible('attachments.cpd_lb')
            ->assertFormFieldVisible('attachments.apc_terakhir')
            ->assertFormFieldVisible('form_data.mata_tambahan');

        $page->fillForm(['form_data.tahun_apc_terakhir' => 2020])
            ->assertSee('Tidak aktif')
            ->assertFormFieldHidden('attachments.cpd_lb')
            ->assertFormFieldVisible('attachments.surat_majikan');
    }

    public function test_the_ron_reason_decides_what_else_is_asked(): void
    {
        $this->hold(2027);

        $this->edit($this->draft('NR'))
            ->assertFormFieldHidden('form_data.butiran_sebab')
            ->fillForm(['form_data.sebab' => 'cuti_sakit'])
            ->assertFormFieldVisible('form_data.butiran_sebab')
            ->assertSee('Penyakit')
            ->assertFormFieldVisible('attachments.surat_cuti_sakit')
            ->assertFormFieldHidden('attachments.surat_peletakan_jawatan')
            ->fillForm(['form_data.sebab' => 'tidak_bekerja'])
            ->assertFormFieldHidden('form_data.butiran_sebab')
            ->assertFormFieldHidden('attachments.surat_cuti_sakit')
            ->assertFormFieldVisible('attachments.surat_peletakan_jawatan')
            ->fillForm(['years' => 3, 'apc_type_id' => $this->typeId('JB')])
            ->assertSee('Yuran RON 3 tahun: RM75.00')
            ->assertSee('APC anda akan dibatalkan apabila RON diluluskan.');
    }

    public function test_the_year_and_the_recorded_points_are_explained(): void
    {
        config(['spmjm.tpc.payment_simulation' => true]);
        $this->travelTo('2027-02-01');
        $this->edit($this->draft('NA'))->assertSee('Jika APC 2027 anda belum ada dalam rekod, minta HR rekodkannya dahulu.');
        RegistrationApplication::query()->delete();

        $this->travelTo('2027-10-05');
        $this->hold(2027);
        $this->nurse->cpdRecords()->create(['title' => 'Kursus', 'completed_at' => '2027-02-01', 'points' => 17, 'status' => 'sah']);

        $this->edit($this->draft('NA'))
            ->assertFormFieldExists('year', fn (Select $field): bool => $field->getOptions() === [2028 => '2028'])
            ->assertDontSee('minta HR rekodkannya dahulu')
            ->assertSee('17 daripada 20 mata')
            ->assertSee('01/09/2026 hingga 31/08/2027')
            ->assertSee('Denda lewat pembaharuan APC: RM10.00')
            ->assertDontSee('Pembayaran dalam talian belum tersedia');

        config(['spmjm.tpc.payment_simulation' => false]);
        $this->edit(RegistrationApplication::query()->sole())
            ->assertSee('Pembayaran dalam talian belum tersedia. Permohonan ini akan menunggu di langkah Bayaran.');
    }

    public function test_a_half_finished_draft_is_kept_when_the_submission_is_refused(): void
    {
        $this->hold(2027);
        $draft = $this->draft('NA');

        $this->edit($draft)
            ->fillForm(['form_data.telefon' => '012-3456789', 'form_data.mata_tambahan' => 5])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Draf disimpan')
            ->fillForm(['form_data.jawatan' => 'Jururawat U9'])
            ->callAction('hantar')
            ->assertHasErrors(['data.form_data.pernah_tatatertib', 'data.form_data.mata_tambahan', 'data.attachments.cpd_lb', 'data.declaration_accepted'])
            ->assertHasNoErrors(['data.form_data.telefon', 'data.year'])
            ->assertActionNotMounted()
            ->assertNoRedirect()
            ->assertNotified('Permohonan belum lengkap');

        $draft->refresh();
        $this->assertSame(['draf', '012-3456789', 'Jururawat U9'], [$draft->status, $draft->form_data['telefon'], $draft->form_data['jawatan']]);
    }

    public function test_a_complete_form_with_uploads_is_submitted(): void
    {
        $this->hold(2027);
        $draft = $this->draft('NA');

        $this->edit($draft)
            ->fillForm([
                'apc_type_id' => $this->typeId('JB'),
                'form_data.alamat_surat' => 'No. 1, Jalan Damai',
                'form_data.telefon' => '012-3456789',
                'form_data.emel' => 'aisyah@contoh.test',
                'form_data.jawatan' => 'Jururawat U9',
                'form_data.mata_tambahan' => 20,
                'form_data.pernah_tatatertib' => 'tidak',
                'attachments.cpd_lb' => [UploadedFile::fake()->create('CPD-LB.pdf', 20, 'application/pdf')],
                'declaration_accepted' => true,
            ])
            ->callAction('hantar')
            ->assertHasNoErrors()
            ->assertNotified('Permohonan dihantar')
            ->assertRedirect(RegistrationApplicationResource::getUrl('view', ['record' => $draft]));

        $draft->refresh();
        [$path] = $draft->attachments['cpd_lb'];
        $this->assertSame(['menunggu_semakan', 'PA-NA-2027-0001', [$path => 'CPD-LB.pdf']], [$draft->status, $draft->reference_no, $draft->attachment_names['cpd_lb']]);
        $this->assertStringStartsWith("pendaftaran/{$draft->id}/", $path);
        Storage::disk('local')->assertExists($path);
        $this->actingAs($this->applicant)->get(RegistrationApplicationResource::getUrl('edit', ['record' => $draft]))->assertForbidden();
    }

    public function test_what_was_paid_for_can_no_longer_be_changed(): void
    {
        $application = $this->application()->ron(2)->ready()->create();
        RegistrationWorkflow::submit($this->applicant, $application);
        $unitApc = $this->account('unitApc');
        RegistrationWorkflow::confirm($unitApc, $application, ['dokumen' => true]);
        RegistrationWorkflow::confirmPayment($this->applicant, $application, 'simulasi');
        RegistrationWorkflow::sendBack($this->account('registrar'), $application, 'Alamat tidak lengkap');

        $this->edit($application)
            ->assertSee('Alamat tidak lengkap')
            ->assertFormFieldDisabled('years')
            ->assertFormFieldDisabled('apc_type_id')
            ->assertFormFieldEnabled('form_data.alamat_surat')
            ->fillForm(['form_data.alamat_surat' => 'No. 2, Jalan Damai', 'declaration_accepted' => true])
            ->callAction('hantar')
            ->assertHasNoErrors();

        $this->assertSame(['menunggu_semakan', 2], [$application->fresh()->status, $application->fresh()->years]);
    }

    public function test_a_draft_can_be_discarded(): void
    {
        $draft = $this->draft('NR');

        $this->edit($draft)->callAction('padamDraf')->assertRedirect(RegistrationApplicationResource::listUrl('NR'));

        $this->assertModelMissing($draft);
    }

    public function test_badges_and_the_dashboard_count_what_waits_for_each_role(): void
    {
        $this->application()->withStatus('menunggu_semakan')->create();
        $this->application()->ron()->withStatus('menunggu_semakan')->create();
        $this->application()->ron()->withStatus('menunggu_kelulusan')->create();

        foreach (['matron' => ['1', null], 'hr' => ['1', null], 'unitApc' => [null, '1'], 'registrar' => [null, '1'], 'admin' => [null, null]] as $account => $badges) {
            $user = $this->account($account);
            $this->actingAs($user);

            $this->assertSame($badges, array_map(fn (NavigationItem $item): ?string => $item->getBadge(), RegistrationApplicationResource::getNavigationItems()), $account);
            $response = $this->get('/admin')->assertOk();

            $account === 'admin' ? $response->assertDontSee('Perlu Tindakan Anda') : $response->assertSee('Perlu Tindakan Anda');
        }
    }

    private function list(User $user, string $kind): Testable
    {
        $this->actingAs($user);

        return Livewire::withQueryParams(['jenis' => $kind])->test(ListRegistrationApplications::class);
    }

    private function edit(RegistrationApplication $application): Testable
    {
        $this->actingAs($this->applicant);

        return Livewire::test(EditRegistrationApplication::class, ['record' => $application->id]);
    }

    private function draft(string $kind): RegistrationApplication
    {
        return RegistrationWorkflow::start($this->applicant->fresh(), $kind);
    }

    private function application(): mixed
    {
        return RegistrationApplication::factory()->for($this->nurse);
    }

    private function hold(int $year): NurseLicense
    {
        return NurseLicense::factory()->for($this->nurse)->apc($year)->create(['facility_id' => $this->facility->id]);
    }

    private function typeId(string $code): int
    {
        return ApcType::query()->where('code', $code)->sole()->id;
    }

    private function account(string $account): User
    {
        return match ($account) {
            'nurse' => $this->applicant,
            'retired' => User::factory()->nurseUser(Nurse::factory()->create(['current_status' => 'bersara_wajib']))->create(),
            'matron' => $this->matron,
            'matronNurse' => User::factory()->matron($this->ward)->create(['nurse_id' => Nurse::factory()->create(['facility_id' => $this->facility->id, 'ward_id' => $this->ward->id])->id]),
            'hr' => User::factory()->hr($this->facility)->create(),
            'unitApc' => User::factory()->unitApc()->create(),
            'registrar' => User::factory()->registrar()->create(),
            'unitTpc' => User::factory()->unitTpc()->create(),
            'facility' => User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create(),
            default => User::factory()->create(['role' => $account]),
        };
    }
}
