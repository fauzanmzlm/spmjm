<?php

namespace Tests\Feature;

use App\Filament\Resources\TpcCertificateApplications\Pages\EditTpcCertificateApplication;
use App\Filament\Resources\TpcCertificateApplications\Pages\ListTpcCertificateApplications;
use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\SpmjmMenu;
use App\Support\Tpc\CertificateNotifier;
use App\Support\Tpc\CertificateWorkflow;
use Database\Factories\TpcCertificateApplicationFactory;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class TpcCertificateScreensTest extends TestCase
{
    use RefreshDatabase;

    private const MENU = ['Pendaftaran Baharu TPC', 'Pembaharuan TPC', 'Pendaftaran Elektif TPC', 'Sijil TPC'];

    private Facility $hospital;

    private User $applicant;

    private User $unitTpc;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');
        // Livewire would take files uploaded "today" for leftovers, because the clock above is ahead of the disk's.
        config(['livewire.temporary_file_upload.cleanup' => false]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
        $this->applicant = User::factory()->facilityUser($this->hospital)->create();
        $this->unitTpc = User::factory()->unitTpc()->create();
    }

    public function test_certificate_menu_is_shown_to_those_who_take_part_or_oversee(): void
    {
        foreach ([
            $this->applicant,
            $this->unitTpc,
            User::factory()->registrar()->create(),
            User::factory()->create(['role' => 'admin']),
            User::factory()->create(['role' => 'auditor']),
        ] as $user) {
            $this->actingAs($user);

            $this->assertSame(self::MENU, array_values(array_intersect(self::MENU, $this->dashboardItems($user))), $user->role);
            $this->get('/admin')->assertOk()->assertSeeInOrder(['Penambahan Kuota JTWA', ...self::MENU]);
            $this->get(TpcCertificateApplicationResource::listUrl('RT'))->assertOk()->assertSee('Pembaharuan TPC');
        }
    }

    public function test_certificate_menu_is_hidden_from_other_staff(): void
    {
        $matron = User::factory()->create(['role' => 'matron']);
        $this->actingAs($matron);

        $this->assertSame([], array_intersect(self::MENU, $this->dashboardItems($matron)));
        $this->get('/admin')->assertOk()->assertDontSee('Pendaftaran Baharu TPC');
        $this->get(TpcCertificateApplicationResource::listUrl('NT'))->assertForbidden();
    }

    public function test_menu_badges_and_the_active_menu_follow_the_type(): void
    {
        $new = $this->application()->withStatus(TpcCertificateApplication::STATUS_REVIEW)->create();
        $this->application()->withStatus(TpcCertificateApplication::STATUS_GENERATION)->create();
        $this->application()->renewal()->withStatus(TpcCertificateApplication::STATUS_PROCESSING_FEE)->create();

        $this->actingAs($this->unitTpc);
        $this->assertSame(['2', null, null], $this->navigation(fn (NavigationItem $item): ?string => $item->getBadge()));

        $this->actingAs($this->applicant);
        $this->assertSame([null, '1', null], $this->navigation(fn (NavigationItem $item): ?string => $item->getBadge()));

        foreach ([
            TpcCertificateApplicationResource::getUrl() => [true, false, false],
            TpcCertificateApplicationResource::listUrl('RT') => [false, true, false],
            TpcCertificateApplicationResource::getUrl('view', ['record' => $new]) => [true, false, false],
        ] as $url => $active) {
            $this->get($url)->assertOk();
            $this->assertSame($active, $this->navigation(fn (NavigationItem $item): bool => $item->isActive()));
        }
    }

    public function test_list_shows_one_type_and_only_what_the_user_may_see(): void
    {
        $draft = $this->application()->create();
        $new = $this->application()->withStatus(TpcCertificateApplication::STATUS_REVIEW)->create();
        $renewal = $this->application()->renewal()->withStatus(TpcCertificateApplication::STATUS_REVIEW)->create();
        $elsewhere = TpcCertificateApplication::factory()->withStatus(TpcCertificateApplication::STATUS_REVIEW)->create();

        $this->list($this->applicant, 'NT')->assertCanSeeTableRecords([$draft, $new])->assertCanNotSeeTableRecords([$renewal, $elsewhere]);
        $this->list($this->unitTpc, 'NT')->assertCanSeeTableRecords([$new, $elsewhere])->assertCanNotSeeTableRecords([$draft, $renewal]);
        $this->list($this->unitTpc, 'RT')->assertCanSeeTableRecords([$renewal])->assertCanNotSeeTableRecords([$new]);
        $this->list($this->unitTpc, 'XX')->assertCanSeeTableRecords([$new])->assertSee('Pendaftaran Baharu TPC');
    }

    public function test_auditor_sees_only_the_end_of_a_passport_number(): void
    {
        $application = $this->application()->withStatus(TpcCertificateApplication::STATUS_REVIEW)->create(['passport_no' => 'P1234567A']);

        $this->list(User::factory()->create(['role' => 'auditor']), 'NT')
            ->assertTableColumnFormattedStateSet('passport_no', '***4567', $application)
            ->assertDontSee('P1234567A');
        $this->list($this->unitTpc, 'NT')->assertTableColumnFormattedStateSet('passport_no', 'P1234567A', $application);
    }

    public function test_auditor_cannot_find_a_nurse_by_passport_number(): void
    {
        $application = $this->application()->withStatus(TpcCertificateApplication::STATUS_REVIEW)->create(['passport_no' => 'P1234567A']);

        $this->list(User::factory()->create(['role' => 'auditor']), 'NT')->searchTable('P1234567A')->assertCanNotSeeTableRecords([$application]);
        $this->list($this->unitTpc, 'NT')->searchTable('P1234567A')->assertCanSeeTableRecords([$application]);
    }

    public function test_facility_sees_how_much_of_its_quota_is_left(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['count' => 10]);
        TpcCertificate::factory()->for($this->hospital)->count(2)->create();
        $this->application()->withStatus(TpcCertificateApplication::STATUS_REVIEW)->create();

        $this->list($this->applicant, 'NT')
            ->assertSee('Kuota 10 · digunakan 3 · baki 7. Jururawat asing yang belum dimasukkan ke dalam sistem tidak dikira.');
        $this->list($this->unitTpc, 'NT')->assertDontSee('baki 7')->assertActionHidden('mohon');
    }

    public function test_facility_starts_a_new_application_from_the_list(): void
    {
        TpcQuota::factory()->for($this->hospital)->create();

        $this->list($this->applicant, 'NT')
            ->assertActionEnabled('mohon')
            ->assertActionHidden('mohonKuota')
            ->callAction('mohon')
            ->assertRedirect(TpcCertificateApplicationResource::getUrl('edit', ['record' => TpcCertificateApplication::query()->sole()]));

        $this->assertSame(['NT', 'draf'], [TpcCertificateApplication::query()->value('type'), TpcCertificateApplication::query()->value('status')]);
    }

    public function test_blocked_facility_is_told_why_and_where_to_go(): void
    {
        $this->list($this->applicant, 'NT')
            ->assertActionDisabled('mohon')
            ->assertSee('Permohonan baharu tidak dibenarkan sekarang: Tiada kuota JTWA aktif. Mohon kuota dahulu.')
            ->assertActionHasUrl('mohonKuota', TpcQuotaApplicationResource::listUrl('NK'));

        $quota = TpcQuota::factory()->for($this->hospital)->create(['count' => 1]);
        TpcCertificate::factory()->for($this->hospital)->create();
        $reason = 'Kuota penuh: 1 daripada 1 digunakan. Mohon Penambahan Kuota dahulu.';

        $this->list($this->applicant, 'NT')
            ->assertActionDisabled('mohon')
            ->assertActionExists('mohon', fn (Action $action): bool => $action->getTooltip() === $reason)
            ->assertActionHasUrl('mohonKuota', TpcQuotaApplicationResource::listUrl('AK'));
        $this->list($this->applicant, 'RT')->assertActionEnabled('mohon')->assertActionHidden('mohonKuota');

        $quota->update(['starts_on' => '2023-12-28', 'expires_on' => '2026-12-27']);
        $this->list($this->applicant, 'RT')->assertActionDisabled('mohon')->assertActionHasUrl('mohonKuota', TpcQuotaApplicationResource::listUrl('RK'));

        $this->list(User::factory()->facilityUser(null)->create(), 'NT')
            ->assertActionDisabled('mohon')
            ->assertActionHidden('mohonKuota')
            ->assertSee('Fasiliti ini tidak layak memohon TPC.');
    }

    public function test_renewal_offers_the_nurses_whose_certificate_is_ending(): void
    {
        TpcQuota::factory()->for($this->hospital)->create();
        $ending = $this->nurseCertifiedFrom('2026-03-01');
        $this->nurseCertifiedFrom('2026-12-01');

        $this->list($this->applicant, 'RT')
            ->mountAction('mohon')
            ->assertFormFieldExists('nurse', fn (Select $field): bool => array_keys($field->getOptions()) === ['lama', $ending->id])
            ->setActionData(['nurse' => $ending->id])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertRedirect(TpcCertificateApplicationResource::getUrl('edit', ['record' => TpcCertificateApplication::query()->sole()]));

        $draft = TpcCertificateApplication::query()->sole();
        $this->assertSame(['RT', $ending->id], [$draft->type, $draft->tpc_nurse_id]);

        $this->edit($draft)
            ->assertFormFieldDisabled('form_data.nama')
            ->assertFormFieldDisabled('form_data.warganegara')
            ->assertFormFieldDisabled('form_data.jantina')
            ->assertFormFieldDisabled('form_data.tarikh_lahir')
            ->assertFormFieldEnabled('form_data.pasport')
            ->assertFormFieldHidden('legacy_tpc_no')
            ->assertFormFieldDoesNotExist('form_data.lembaga_asal')
            ->assertSchemaStateSet(['form_data.nama' => $ending->name, 'form_data.warganegara' => 'Filipina'])
            ->fillForm(['form_data.telefon' => '019-1'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$ending->name, '019-1'], [$draft->fresh()->form_data['nama'], $draft->fresh()->form_data['telefon']]);
    }

    public function test_renewal_of_a_nurse_not_yet_in_the_system_asks_for_the_older_certificate(): void
    {
        TpcQuota::factory()->for($this->hospital)->create();

        $this->list($this->applicant, 'RT')->callAction('mohon', ['nurse' => null])->assertHasActionErrors(['nurse']);
        $this->list($this->applicant, 'RT')->callAction('mohon', ['nurse' => 'lama'])->assertHasNoActionErrors();

        $draft = TpcCertificateApplication::query()->sole();
        $this->assertNull($draft->tpc_nurse_id);

        $this->edit($draft)
            ->assertSee('Sijil Terdahulu')
            ->assertFormFieldVisible('legacy_tpc_no')
            ->assertFormFieldEnabled('form_data.nama')
            ->assertFormFieldVisible('attachments.kad_lama');
    }

    public function test_renewal_of_a_nurse_of_another_facility_is_refused(): void
    {
        TpcQuota::factory()->for($this->hospital)->create();
        $elsewhere = TpcNurse::factory()->create();
        TpcCertificate::factory()->for($elsewhere, 'nurse')->startingOn('2026-03-01')->create();

        $this->list($this->applicant, 'RT')->callAction('mohon', ['nurse' => $elsewhere->id])->assertHasActionErrors(['nurse']);

        $this->assertSame(0, TpcCertificateApplication::query()->count());
    }

    public function test_half_finished_draft_is_saved(): void
    {
        $draft = $this->draft();

        $this->edit($draft)
            ->fillForm(['xpats_ref' => 'XP-0001', 'form_data.nama' => 'Maria Santos', 'form_data.pasport' => 'p 1234-567a', 'form_data.warganegara' => 'Filipina'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Draf disimpan');

        $draft->refresh();
        $this->assertSame(['XP-0001', 'Maria Santos', 'P1234567A', 'Filipina', 'draf'], [
            $draft->xpats_ref, $draft->nurse_name, $draft->passport_no, $draft->nationality, $draft->status,
        ]);
    }

    public function test_nationality_is_picked_from_one_spelling_and_never_malaysian(): void
    {
        $this->edit($this->draft())
            ->assertFormFieldExists('form_data.warganegara', fn (Select $field): bool => isset($field->getOptions()['Filipina'], $field->getOptions()['Myanmar'])
                && ! isset($field->getOptions()['Malaysia']))
            ->fillForm(['form_data.warganegara' => 'Philippines'])
            ->call('save')
            ->assertHasFormErrors(['form_data.warganegara']);
    }

    public function test_photo_and_documents_are_stored_privately(): void
    {
        $draft = $this->draft();

        $this->edit($draft)
            ->fillForm([
                'attachments.gambar' => UploadedFile::fake()->image('wajah.png', 413, 531),
                'attachments.testimoni' => [UploadedFile::fake()->create('T1.pdf', 20, 'application/pdf'), UploadedFile::fake()->create('T2.pdf', 20, 'application/pdf')],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $draft->refresh();
        [$photo] = $draft->attachments['gambar'];
        $this->assertSame([$photo => 'wajah.png'], $draft->attachment_names['gambar']);
        $this->assertSame(['T1.pdf', 'T2.pdf'], array_values($draft->attachment_names['testimoni']));

        foreach ([$photo, ...$draft->attachments['testimoni']] as $path) {
            $this->assertStringStartsWith("tpc/sijil/{$draft->id}/", $path);
            Storage::disk('local')->assertExists($path);
        }

        // Saving again keeps the uploads and their names.
        $this->edit($draft)->fillForm(['form_data.telefon' => '012-1'])->call('save')->assertHasNoFormErrors();
        $this->assertSame([$draft->attachments, $draft->attachment_names], [$draft->fresh()->attachments, $draft->fresh()->attachment_names]);
    }

    public function test_photo_must_be_a_passport_sized_picture(): void
    {
        $draft = $this->draft();

        foreach ([
            'Gunakan gambar ukuran pasport (35 × 45 mm).' => UploadedFile::fake()->image('segi-empat.png', 500, 500),
            'Gambar mesti dalam format JPG atau PNG.' => UploadedFile::fake()->create('gambar.pdf', 20, 'application/pdf'),
        ] as $message => $file) {
            $this->edit($draft)
                ->fillForm(['attachments.gambar' => $file])
                ->call('save')
                ->assertHasFormErrors(['attachments.gambar'])
                ->assertSee($message);
        }

        $this->assertNull($draft->fresh()->attachments['gambar'] ?? null);
    }

    public function test_submitting_an_incomplete_form_marks_the_missing_fields(): void
    {
        $draft = $this->draft();

        $this->edit($draft)
            ->fillForm(['form_data.telefon' => '03-1'])
            ->callAction('hantar')
            ->assertHasErrors(['data.form_data.nama', 'data.attachments.gambar', 'data.attachments.lesen_amalan', 'data.declaration_accepted'])
            ->assertHasNoErrors(['data.form_data.telefon', 'data.form_data.pos_basik'])
            ->assertActionNotMounted()
            ->assertNoRedirect()
            ->assertNotified('Permohonan belum lengkap');

        $this->assertSame(['draf', '03-1'], [$draft->fresh()->status, $draft->fresh()->form_data['telefon']]);
    }

    public function test_complete_form_is_submitted_and_leads_to_the_payment(): void
    {
        TpcQuota::factory()->for($this->hospital)->create();
        $draft = $this->application()->ready()->create();
        $this->storeAttachments($draft);

        $this->edit($draft)
            ->callAction('hantar')
            ->assertHasNoErrors()
            ->assertNotified('Permohonan dihantar')
            // An upload field that still holds files asks for them again, which the closed form refuses with an error.
            ->assertSet('data.attachments', null)
            ->assertRedirect(TpcCertificateApplicationResource::getUrl('view', ['record' => $draft]));

        $this->assertCount(1, $draft->fresh()->attachments['pasport']);
        $this->assertSame(['menunggu_bayaran_proses', 'TPC-NT-2027-0001'], [$draft->fresh()->status, $draft->fresh()->reference_no]);
    }

    public function test_block_that_appeared_after_the_draft_was_started_is_explained(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['count' => 1]);
        $draft = $this->application()->ready()->create();
        $this->storeAttachments($draft);
        TpcCertificate::factory()->for($this->hospital)->create();

        $this->edit($draft)->callAction('hantar')->assertNotified('Kuota penuh: 1 daripada 1 digunakan. Mohon Penambahan Kuota dahulu.');

        $this->assertSame('draf', $draft->fresh()->status);
    }

    public function test_college_is_also_asked_for_the_teaching_certificate(): void
    {
        $college = Facility::factory()->college()->create();
        $draft = TpcCertificateApplication::factory()->college($college)->create();

        Livewire::actingAs(User::factory()->facilityUser($college)->create())
            ->test(EditTpcCertificateApplication::class, ['record' => $draft->id])
            ->assertFormFieldVisible('attachments.sijil_mengajar');
        $this->edit($this->draft())->assertFormFieldDoesNotExist('attachments.sijil_mengajar');
    }

    public function test_only_what_the_facility_fills_in_is_sent_to_the_browser(): void
    {
        $returned = $this->application()->ready()->reviewed()->withStatus(TpcCertificateApplication::STATUS_INCOMPLETE)->create(['review_data' => ['exam_outcome' => 'lulus']]);

        $this->assertEqualsCanonicalizing(CertificateWorkflow::DRAFT_FIELDS, array_keys($this->edit($returned)->get('data')));
    }

    public function test_returned_application_shows_what_to_correct(): void
    {
        $application = $this->application()->ready()->withStatus(TpcCertificateApplication::STATUS_REVIEW)->create();
        CertificateWorkflow::returnIncomplete($this->unitTpc, $application, 'Transkrip tidak jelas.');

        $this->edit($application)->assertSee('Dipulangkan 04/01/2027')->assertSee('Transkrip tidak jelas.')->assertActionHidden('padamDraf');
    }

    public function test_form_is_closed_to_others_and_after_submission(): void
    {
        TpcQuota::factory()->for($this->hospital)->create();
        $draft = $this->application()->ready()->create();
        $url = TpcCertificateApplicationResource::getUrl('edit', ['record' => $draft]);

        $this->actingAs(User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create())->get($url)->assertNotFound();
        $this->actingAs($this->unitTpc)->get($url)->assertNotFound();
        $this->actingAs($this->applicant)->get($url)->assertOk();

        $openTab = $this->edit($draft)->fillForm(['form_data.telefon' => '019-9']);
        CertificateWorkflow::submit($this->applicant, $draft);

        $openTab->call('save')->assertForbidden();
        $this->actingAs($this->applicant)->get($url)->assertForbidden();
        $this->actingAs($this->unitTpc)->get($url)->assertForbidden();
    }

    public function test_draft_can_be_discarded(): void
    {
        $draft = $this->draft();

        $this->edit($draft)->callAction('padamDraf')->assertRedirect(TpcCertificateApplicationResource::listUrl('NT'));

        $this->assertModelMissing($draft);
    }

    public function test_notifications_lead_to_the_application(): void
    {
        $application = $this->application()->withStatus(TpcCertificateApplication::STATUS_REVIEW)->create();

        CertificateNotifier::readyForReview($application);

        $this->assertSame(
            TpcCertificateApplicationResource::getUrl('view', ['record' => $application], isAbsolute: false),
            $this->unitTpc->notifications()->sole()->data['actions'][0]['url'],
        );
    }

    private function application(): TpcCertificateApplicationFactory
    {
        return TpcCertificateApplication::factory()->for($this->hospital);
    }

    private function draft(): TpcCertificateApplication
    {
        return $this->application()->create(['nurse_name' => null, 'passport_no' => null, 'nationality' => null]);
    }

    private function nurseCertifiedFrom(string $date): TpcNurse
    {
        $nurse = TpcNurse::factory()->create();
        TpcCertificate::factory()->for($nurse, 'nurse')->for($this->hospital)->startingOn($date)->create();

        return $nurse;
    }

    private function list(User $user, string $type): Testable
    {
        return Livewire::withQueryParams(['jenis' => $type])->actingAs($user)->test(ListTpcCertificateApplications::class);
    }

    private function edit(TpcCertificateApplication $application): Testable
    {
        return Livewire::actingAs($this->applicant)->test(EditTpcCertificateApplication::class, ['record' => $application->id]);
    }

    private function storeAttachments(TpcCertificateApplication $application): void
    {
        foreach ($application->attachments as $kind => $paths) {
            if ($kind !== 'gambar') {
                Storage::disk('local')->put($paths[0], '%PDF');
            }
        }
    }

    /**
     * @template TValue
     *
     * @param  callable(NavigationItem): TValue  $read
     * @return list<TValue>
     */
    private function navigation(callable $read): array
    {
        return array_map($read, TpcCertificateApplicationResource::getNavigationItems());
    }

    /**
     * @return list<string>
     */
    private function dashboardItems(User $user): array
    {
        return array_column(array_merge(...array_column(SpmjmMenu::dashboardModules($user), 'items') ?: [[]]), 'label');
    }
}
