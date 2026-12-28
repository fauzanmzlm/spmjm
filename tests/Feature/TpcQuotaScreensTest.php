<?php

namespace Tests\Feature;

use App\Filament\Resources\TpcQuotaApplications\Pages\EditTpcQuotaApplication;
use App\Filament\Resources\TpcQuotaApplications\Pages\ListTpcQuotaApplications;
use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\Facility;
use App\Models\State;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\SpmjmMenu;
use App\Support\Tpc\QuotaWorkflow;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcQuotaScreensTest extends TestCase
{
    use RefreshDatabase;

    private const MENU = ['Kuota Baharu JTWA', 'Pembaharuan Kuota JTWA', 'Penambahan Kuota JTWA'];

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

    public function test_quota_menu_is_shown_to_those_who_take_part_or_oversee(): void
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
            $this->get('/admin')->assertOk()->assertSeeInOrder(self::MENU);
            $this->get(TpcQuotaApplicationResource::listUrl('NK'))->assertOk();
        }
    }

    public function test_quota_menu_is_hidden_from_other_staff(): void
    {
        foreach ([
            User::factory()->create(['role' => 'hr']),
            User::factory()->create(['role' => 'matron']),
            User::factory()->create(['role' => 'auditor', 'state_id' => State::factory()->create()->id]),
        ] as $user) {
            $this->actingAs($user);

            $this->assertSame([], array_intersect(self::MENU, $this->dashboardItems($user)), $user->role);
            $this->get('/admin')->assertOk()->assertDontSee('Kuota Baharu JTWA');
            $this->get(TpcQuotaApplicationResource::listUrl('NK'))->assertForbidden();
        }
    }

    public function test_menu_badges_count_what_waits_for_the_user(): void
    {
        TpcQuotaApplication::factory()->for($this->hospital)->ready()->inReview()->create();
        TpcQuotaApplication::factory()->ready()->inReview()->create();
        TpcQuotaApplication::factory()->renewal()->ready()->decided()->create();
        $this->actingAs($this->unitTpc);

        $badges = array_map(fn (NavigationItem $item): ?string => $item->getBadge(), TpcQuotaApplicationResource::getNavigationItems());

        $this->assertSame(['2', '1', null], $badges);
    }

    public function test_only_the_menu_of_the_open_type_is_active(): void
    {
        $renewal = TpcQuotaApplication::factory()->for($this->hospital)->renewal()->ready()->create();
        $this->actingAs($this->applicant);

        foreach ([
            TpcQuotaApplicationResource::listUrl('AK') => [false, false, true],
            TpcQuotaApplicationResource::getUrl() => [true, false, false],
            TpcQuotaApplicationResource::getUrl('edit', ['record' => $renewal]) => [false, true, false],
        ] as $url => $active) {
            $this->get($url)->assertOk();

            $this->assertSame($active, array_map(
                fn (NavigationItem $item): bool => $item->isActive(),
                TpcQuotaApplicationResource::getNavigationItems(),
            ));
        }
    }

    public function test_list_shows_one_type_and_falls_back_to_new_quotas(): void
    {
        $new = TpcQuotaApplication::factory()->for($this->hospital)->ready()->done()->create();
        $renewal = TpcQuotaApplication::factory()->for($this->hospital)->renewal()->ready()->inReview()->create();

        $this->list($this->unitTpc, 'NK')->assertCanSeeTableRecords([$new])->assertCanNotSeeTableRecords([$renewal])->assertSee('Kuota Baharu JTWA');
        $this->list($this->unitTpc, 'RK')->assertCanSeeTableRecords([$renewal])->assertCanNotSeeTableRecords([$new])->assertSee('Pembaharuan Kuota JTWA');
        $this->list($this->unitTpc, 'XX')->assertCanSeeTableRecords([$new])->assertCanNotSeeTableRecords([$renewal]);
    }

    public function test_list_does_not_reveal_a_decision_to_the_facility(): void
    {
        $decided = TpcQuotaApplication::factory()->for($this->hospital)->ready()->decided()->create();

        $this->list($this->applicant, 'NK')
            ->assertCanSeeTableRecords([$decided])
            ->assertTableColumnFormattedStateSet('status', 'Menunggu kelulusan', $decided)
            ->assertTableFilterHidden('status');

        $this->list($this->unitTpc, 'NK')
            ->assertTableColumnFormattedStateSet('status', 'Diputuskan', $decided)
            ->assertTableFilterVisible('status');
    }

    public function test_facility_sees_its_current_quota(): void
    {
        $this->list($this->applicant, 'AK')->assertSee('Tiada kuota aktif dalam sistem.');

        TpcQuota::factory()->for($this->hospital)->create(['count' => 10, 'starts_on' => '2026-12-28', 'expires_on' => '2029-12-27']);
        $this->list($this->applicant, 'AK')->assertSee('Kuota semasa: 10 orang · sah hingga 27/12/2029');

        TpcQuota::factory()->for($this->hospital)->create(['count' => 12, 'starts_on' => '2029-12-28', 'expires_on' => '2032-12-27']);
        $this->list($this->applicant, 'AK')->assertSee('Tempoh baharu: 12 orang mulai 28/12/2029');

        $this->list($this->unitTpc, 'AK')->assertDontSee('Kuota semasa');
    }

    public function test_facility_starts_an_application_from_the_list(): void
    {
        $this->list($this->applicant, 'NK')
            ->assertActionEnabled('mohon')
            ->callAction('mohon')
            ->assertRedirect(TpcQuotaApplicationResource::getUrl('edit', ['record' => TpcQuotaApplication::query()->sole()]));

        $this->assertSame(['NK', 'draf'], [TpcQuotaApplication::query()->value('type'), TpcQuotaApplication::query()->value('status')]);

        $this->list($this->unitTpc, 'NK')->assertActionHidden('mohon');
    }

    public function test_blocked_facility_is_told_why(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['starts_on' => '2026-12-28', 'expires_on' => '2029-12-27']);
        $reason = 'Kuota semasa sah hingga 27/12/2029. Gunakan Pembaharuan atau Penambahan Kuota.';

        $this->list($this->applicant, 'NK')
            ->assertActionDisabled('mohon')
            ->assertActionExists('mohon', fn (Action $action): bool => $action->getTooltip() === $reason)
            ->assertSee("Permohonan baharu tidak dibenarkan sekarang: {$reason}");

        $this->list(User::factory()->facilityUser(null)->create(), 'NK')
            ->assertActionDisabled('mohon')
            ->assertSee('Fasiliti ini tidak layak memohon kuota JTWA.');
    }

    public function test_half_finished_draft_is_saved(): void
    {
        $draft = QuotaWorkflow::start($this->applicant, 'NK');

        $this->edit($draft)
            ->fillForm(['form_data.lesen_no' => 'LSN-9', 'requested_count' => 4])
            ->call('save')
            ->assertHasNoFormErrors();

        $draft->refresh();
        $this->assertSame(['LSN-9', 4, 'draf'], [$draft->form_data['lesen_no'], $draft->requested_count, $draft->status]);
        $this->assertCount(10, $draft->form_data['disiplin']);
    }

    public function test_attachments_are_stored_privately_with_their_original_names(): void
    {
        $draft = QuotaWorkflow::start($this->applicant, 'NK');

        $this->edit($draft)
            ->fillForm(['attachments.iklan' => [
                UploadedFile::fake()->create('Iklan Berita.pdf', 200, 'application/pdf'),
                UploadedFile::fake()->create('Iklan Jobstreet.png', 200, 'image/png'),
            ]])
            ->call('save')
            ->assertHasNoFormErrors();

        $draft->refresh();
        $this->assertCount(2, $draft->attachments['iklan']);
        $this->assertSame(['Iklan Berita.pdf', 'Iklan Jobstreet.png'], array_values($draft->attachment_names['iklan']));

        foreach ($draft->attachments['iklan'] as $path) {
            $this->assertStringStartsWith("tpc/kuota/{$draft->id}/", $path);
            Storage::disk('local')->assertExists($path);
        }

        // Saving again keeps the uploaded files.
        $this->edit($draft)->fillForm(['requested_count' => 5])->call('save')->assertHasNoFormErrors();
        $this->assertCount(2, $draft->fresh()->attachments['iklan']);
        $this->assertSame($draft->attachment_names, $draft->fresh()->attachment_names);
    }

    /**
     * @return array<string, array{0: string, 1: mixed}>
     */
    public static function invalidDraftValues(): array
    {
        return [
            'bilangan negatif' => ['requested_count', -1],
            'bilangan terlalu besar' => ['requested_count', 100000],
            'katil negatif' => ['form_data.katil_beroperasi', -5],
            'BOR melebihi 100' => ['form_data.bor', 120],
        ];
    }

    public function test_submitting_invalid_figures_closes_the_confirmation_and_marks_them(): void
    {
        $draft = QuotaWorkflow::start($this->applicant, 'NK');

        $this->edit($draft)
            ->fillForm(['form_data.bor' => 120])
            ->callAction('hantar')
            ->assertHasErrors(['data.form_data.bor'])
            ->assertActionNotMounted()
            ->assertSee('Nilai maksimum ialah 100.')
            ->assertNotified('Semak semula isian');

        $this->assertNull($draft->fresh()->form_data['bor'] ?? null);
    }

    #[DataProvider('invalidDraftValues')]
    public function test_invalid_figures_are_refused_even_in_a_draft(string $field, mixed $value): void
    {
        $draft = QuotaWorkflow::start($this->applicant, 'NK');

        $this->edit($draft)->fillForm([$field => $value])->call('save')->assertHasFormErrors([$field]);
    }

    public function test_unsuitable_files_are_refused(): void
    {
        $draft = QuotaWorkflow::start($this->applicant, 'NK');

        foreach ([
            'Fail mesti dalam format PDF, JPG atau PNG.' => UploadedFile::fake()->create('program.exe', 10, 'application/x-msdownload'),
            'Saiz fail tidak boleh melebihi 10 MB.' => UploadedFile::fake()->create('besar.pdf', 11 * 1024, 'application/pdf'),
        ] as $message => $file) {
            $this->edit($draft)
                ->fillForm(['attachments.lesen' => [$file]])
                ->call('save')
                ->assertHasFormErrors(['attachments.lesen'])
                ->assertSee($message);
        }

        $this->assertNull($draft->fresh()->attachments['lesen'] ?? null);
    }

    public function test_submitting_an_incomplete_form_marks_the_missing_fields(): void
    {
        $draft = QuotaWorkflow::start($this->applicant, 'NK');

        $this->edit($draft)
            ->fillForm(['form_data.telefon' => '03-1'])
            ->callAction('hantar')
            ->assertHasErrors(['data.form_data.lesen_no', 'data.attachments.lesen', 'data.declaration_accepted', 'data.requested_count'])
            ->assertHasNoErrors(['data.form_data.telefon'])
            ->assertActionNotMounted()
            ->assertNoRedirect()
            ->assertNotified('Permohonan belum lengkap');

        $this->assertSame('draf', $draft->fresh()->status);
        $this->assertSame('03-1', $draft->fresh()->form_data['telefon'], 'Isian mesti disimpan walaupun belum lengkap.');
    }

    public function test_errors_inside_a_list_are_shown_on_their_own_row(): void
    {
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->ready()->create();
        $formData = $draft->form_data;
        $formData['senarai_asing'][3]['pasport'] = null;
        $draft->update(['form_data' => $formData]);

        $page = $this->edit($draft)->callAction('hantar');
        $rowKey = array_keys($page->get('data.form_data.senarai_asing'))[3];

        $page->assertHasErrors(["data.form_data.senarai_asing.{$rowKey}.pasport"]);
    }

    public function test_complete_form_is_submitted_and_returns_to_the_list(): void
    {
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->ready()->create();
        $this->storeAttachments($draft);

        $this->edit($draft)
            ->callAction('hantar')
            ->assertHasNoErrors()
            ->assertNotified('Permohonan dihantar')
            ->assertRedirect(TpcQuotaApplicationResource::listUrl('NK'));

        $this->assertSame(['menunggu_semakan', 'TPC-NK-2027-0001'], [$draft->fresh()->status, $draft->fresh()->reference_no]);
    }

    public function test_block_that_appeared_after_the_draft_was_started_is_explained(): void
    {
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->ready()->create();
        $this->storeAttachments($draft);
        TpcQuota::factory()->for($this->hospital)->create(['starts_on' => '2026-12-28', 'expires_on' => '2029-12-27']);

        $this->edit($draft)
            ->callAction('hantar')
            ->assertNotified('Kuota semasa sah hingga 27/12/2029. Gunakan Pembaharuan atau Penambahan Kuota.');

        $this->assertSame('draf', $draft->fresh()->status);
    }

    public function test_ratio_follows_the_figures_being_typed(): void
    {
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->ready()->create();

        $this->edit($draft)
            ->assertSee('Tempatan 90 · Had asing 36 · Selepas lulus 30')
            ->assertSee('Dalam had')
            ->fillForm(['requested_count' => 20])
            ->assertSee('Tempatan 90 · Had asing 36 · Selepas lulus 40')
            ->assertSee('Melebihi had sebanyak 4 orang');
    }

    public function test_institution_form_asks_for_teachers_instead_of_disciplines(): void
    {
        $college = Facility::factory()->college()->create();
        $draft = TpcQuotaApplication::factory()->college($college)->ready()->create();

        Livewire::actingAs(User::factory()->facilityUser($college)->create())
            ->test(EditTpcQuotaApplication::class, ['record' => $draft->id])
            ->assertFormFieldExists('form_data.tenaga_tetap')
            ->assertFormFieldExists('form_data.tenaga_separuh_masa')
            ->assertFormFieldExists('form_data.instruktor_klinikal')
            ->assertFormFieldExists('form_data.bukan_kejururawatan')
            ->assertFormFieldExists('requested_count')
            ->assertFormFieldDoesNotExist('form_data.disiplin')
            ->assertFormFieldDoesNotExist('attachments.lesen')
            ->assertSee('Tempatan 9 · Had asing 3 · Selepas lulus 6');
    }

    public function test_older_quota_details_are_asked_only_when_the_system_has_none(): void
    {
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->addition()->ready()->create();

        $this->edit($draft)
            ->assertFormFieldVisible('legacy_letter_no')
            ->assertFormFieldVisible('attachments.surat_terdahulu')
            ->fillForm(['legacy_count' => 20, 'requested_count' => 17])
            ->assertSee('Melebihi had sebanyak 1 orang');

        TpcQuota::factory()->for($this->hospital)->expiringOn('2027-06-30')->create();

        $this->edit($draft)->assertFormFieldHidden('legacy_letter_no')->assertFormFieldHidden('attachments.surat_terdahulu');
    }

    public function test_workflow_fields_are_not_sent_to_the_browser(): void
    {
        $returned = TpcQuotaApplication::factory()->for($this->hospital)->ready()->incomplete()->create(['approved_count' => 7]);

        $this->assertEqualsCanonicalizing([
            'form_data', 'requested_count', 'attachments', 'attachment_names', 'legacy_letter_no', 'legacy_count', 'legacy_expires_on',
            'declaration_name', 'declaration_position', 'declaration_accepted',
        ], array_keys($this->edit($returned)->get('data')));
    }

    public function test_form_is_closed_to_others_and_after_submission(): void
    {
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->ready()->create();
        $url = TpcQuotaApplicationResource::getUrl('edit', ['record' => $draft]);

        $this->actingAs(User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create())->get($url)->assertNotFound();
        $this->actingAs($this->unitTpc)->get($url)->assertNotFound();
        $this->actingAs($this->applicant)->get($url)->assertOk();

        $openTab = $this->edit($draft)->fillForm(['requested_count' => 9]);
        QuotaWorkflow::submit($this->applicant, $draft);

        $openTab->call('save')->assertForbidden();
        $this->assertSame(10, $draft->fresh()->requested_count);
        $this->actingAs($this->applicant)->get($url)->assertForbidden();
        $this->actingAs($this->unitTpc)->get($url)->assertForbidden();
    }

    public function test_draft_can_be_discarded_but_a_returned_application_cannot(): void
    {
        $returned = TpcQuotaApplication::factory()->for($this->hospital)->ready()->incomplete()->create();
        $this->edit($returned)->assertActionHidden('padamDraf');
        $returned->delete();

        $draft = QuotaWorkflow::start($this->applicant, 'NK');
        $this->edit($draft)
            ->callAction('padamDraf')
            ->assertRedirect(TpcQuotaApplicationResource::listUrl('NK'));

        $this->assertModelMissing($draft);
    }

    public function test_empty_form_does_not_claim_to_be_within_the_limit(): void
    {
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->create();

        $this->edit($draft)
            ->assertSee('Isi bilangan jururawat untuk melihat had')
            ->assertDontSee('Dalam had');
    }

    private function list(User $user, string $type): Testable
    {
        return Livewire::withQueryParams(['jenis' => $type])->actingAs($user)->test(ListTpcQuotaApplications::class);
    }

    private function edit(TpcQuotaApplication $application): Testable
    {
        return Livewire::actingAs($this->applicant)->test(EditTpcQuotaApplication::class, ['record' => $application->id]);
    }

    private function storeAttachments(TpcQuotaApplication $application): void
    {
        foreach ($application->attachments as $paths) {
            foreach ($paths as $path) {
                Storage::disk('local')->put($path, '%PDF');
            }
        }
    }

    /**
     * @return list<string>
     */
    private function dashboardItems(User $user): array
    {
        return array_column(array_merge(...array_column(SpmjmMenu::dashboardModules($user), 'items') ?: [[]]), 'label');
    }
}
