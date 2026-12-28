<?php

namespace Tests\Feature;

use App\Filament\Resources\TpcQuotaApplications\Pages\ListTpcQuotaApplications;
use App\Filament\Resources\TpcQuotaApplications\Pages\ViewTpcQuotaApplication;
use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\Facility;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\Tpc\QuotaWorkflow;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcQuotaViewTest extends TestCase
{
    use RefreshDatabase;

    private const ACTIONS = ['kemaskiniBorang', 'pulangkan', 'janaSurat', 'lihatSurat', 'lulus', 'tidakLulus', 'kembalikanSurat', 'hantarSurat'];

    private Facility $hospital;

    /**
     * @var array<string, User>
     */
    private array $users;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
        $this->users = [
            'fasiliti' => User::factory()->facilityUser($this->hospital)->create(['name' => 'Pegawai Hospital']),
            'unit_tpc' => User::factory()->unitTpc()->create(['name' => 'Pegawai Unit']),
            'pendaftar' => User::factory()->registrar()->create(['name' => 'Puan Pendaftar']),
            'admin' => User::factory()->create(['role' => 'admin']),
            'auditor' => User::factory()->create(['role' => 'auditor']),
        ];
    }

    /**
     * Actions each role may take in each status. Anyone who may open the letter is offered it.
     *
     * @return array<string, array{0: string, 1: array<string, list<string>>}>
     */
    public static function actionsByStatus(): array
    {
        return [
            'draf' => ['draf', ['fasiliti' => ['kemaskiniBorang']]],
            'menunggu semakan' => ['menunggu_semakan', ['fasiliti' => [], 'unit_tpc' => ['pulangkan', 'janaSurat'], 'pendaftar' => [], 'admin' => [], 'auditor' => []]],
            'tidak lengkap' => ['tidak_lengkap', ['fasiliti' => ['kemaskiniBorang'], 'unit_tpc' => [], 'pendaftar' => [], 'admin' => [], 'auditor' => []]],
            'menunggu kelulusan' => ['menunggu_kelulusan', [
                'fasiliti' => [],
                'unit_tpc' => ['lihatSurat'],
                'pendaftar' => ['lihatSurat', 'lulus', 'tidakLulus', 'kembalikanSurat'],
                'admin' => ['lihatSurat'],
                'auditor' => ['lihatSurat'],
            ]],
            'diputuskan' => ['diputuskan', [
                'fasiliti' => [],
                'unit_tpc' => ['lihatSurat', 'hantarSurat'],
                'pendaftar' => ['lihatSurat'],
                'admin' => ['lihatSurat'],
                'auditor' => ['lihatSurat'],
            ]],
            'selesai' => ['selesai', [
                'fasiliti' => ['lihatSurat'],
                'unit_tpc' => ['lihatSurat'],
                'pendaftar' => ['lihatSurat'],
                'admin' => ['lihatSurat'],
                'auditor' => ['lihatSurat'],
            ]],
        ];
    }

    /**
     * @param  array<string, list<string>>  $expected
     */
    #[DataProvider('actionsByStatus')]
    public function test_each_role_is_offered_only_its_own_actions(string $status, array $expected): void
    {
        $application = $this->applicationIn($status);

        foreach ($expected as $role => $visible) {
            $page = $this->open($role, $application);

            foreach (self::ACTIONS as $action) {
                in_array($action, $visible, true)
                    ? $page->assertActionVisible($action)
                    : $page->assertActionHidden($action);
            }
        }
    }

    public function test_unit_returns_an_incomplete_application_with_a_reason(): void
    {
        $application = $this->applicationIn('menunggu_semakan');

        $this->open('unit_tpc', $application)
            ->callAction('pulangkan', ['reason' => '   '])
            ->assertHasFormErrors(['reason']);
        $this->assertSame('menunggu_semakan', $application->fresh()->status);

        $this->open('unit_tpc', $application)
            ->callAction('pulangkan', ['reason' => 'Salinan APC bagi 3 jururawat tiada.'])
            ->assertHasNoFormErrors()
            ->assertNotified('Permohonan dipulangkan kepada fasiliti');
        $this->assertSame('tidak_lengkap', $application->fresh()->status);

        foreach (['fasiliti', 'unit_tpc'] as $role) {
            $this->open($role, $application)->assertSee('Dipulangkan 04/01/2027')->assertSee('Salinan APC bagi 3 jururawat tiada.');
        }
    }

    public function test_return_notice_disappears_once_the_application_is_sent_again(): void
    {
        $application = $this->applicationIn('menunggu_semakan');
        QuotaWorkflow::returnIncomplete($this->users['unit_tpc'], $application, 'APC tiada.');
        QuotaWorkflow::saveDraft($this->users['fasiliti'], $application, ['declaration_accepted' => true]);
        QuotaWorkflow::submit($this->users['fasiliti'], $application);

        $this->open('fasiliti', $application)->assertDontSee('Dipulangkan 04/01/2027')->assertSee('APC tiada.');
    }

    public function test_unit_generates_the_letter_for_the_requested_count_or_less(): void
    {
        $application = $this->applicationIn('menunggu_semakan');

        $this->open('unit_tpc', $application)
            ->mountAction('janaSurat')
            ->assertSchemaStateSet(['approved_count' => 10])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Surat dijana dan dihantar kepada Pendaftar');
        $this->assertSame(['menunggu_kelulusan', 10], [$application->fresh()->status, $application->fresh()->approved_count]);

        $other = $this->applicationIn('menunggu_semakan', Facility::factory()->privateHospital()->create());

        foreach ([0, 11, null] as $invalid) {
            $this->open('unit_tpc', $other)->callAction('janaSurat', ['approved_count' => $invalid])->assertHasFormErrors(['approved_count']);
        }

        $this->assertSame('menunggu_semakan', $other->fresh()->status);
    }

    public function test_registrar_approves_and_the_unit_sends_the_letter(): void
    {
        $application = $this->applicationIn('menunggu_kelulusan');

        $this->open('pendaftar', $application)->callAction('lulus')->assertNotified('Permohonan diluluskan');
        $this->assertSame(['diputuskan', 'lulus'], [$application->fresh()->status, $application->fresh()->decision]);

        $this->open('unit_tpc', $application->fresh())
            ->callAction('hantarSurat')
            ->assertNotified('Surat keputusan dihantar kepada fasiliti')
            ->assertRedirect(TpcQuotaApplicationResource::getUrl('view', ['record' => $application]));
        $this->assertSame('selesai', $application->fresh()->status);
        $this->assertSame(10, TpcQuota::currentFor($this->hospital->id)->count);
    }

    public function test_registrar_rejects_only_with_a_reason(): void
    {
        $application = $this->applicationIn('menunggu_kelulusan');

        $this->open('pendaftar', $application)->callAction('tidakLulus', ['reason' => null])->assertHasFormErrors(['reason']);
        $this->open('pendaftar', $application)
            ->callAction('tidakLulus', ['reason' => 'Laporan iklan tidak mencukupi.'])
            ->assertNotified('Permohonan tidak diluluskan');

        $this->assertSame(['tidak_lulus', 'Laporan iklan tidak mencukupi.'], [$application->fresh()->decision, $application->fresh()->decision_reason]);
    }

    public function test_registrar_returns_the_letter_and_the_unit_sees_why(): void
    {
        $application = $this->applicationIn('menunggu_kelulusan', approvedCount: 7);

        $this->open('pendaftar', $application)->callAction('kembalikanSurat', ['reason' => ''])->assertHasFormErrors(['reason']);
        $this->open('pendaftar', $application)
            ->callAction('kembalikanSurat', ['reason' => 'Semak semula bilangan.'])
            ->assertNotified('Surat dikembalikan kepada Unit TPC');
        $this->assertSame('menunggu_semakan', $application->fresh()->status);

        $this->open('unit_tpc', $application->fresh())
            ->assertSee('Surat dikembalikan oleh Pendaftar 04/01/2027')
            ->assertSee('Semak semula bilangan.')
            ->mountAction('janaSurat')
            ->assertSchemaStateSet(['approved_count' => 7]);

        $this->open('fasiliti', $application->fresh())->assertDontSee('Surat dikembalikan')->assertDontSee('Semak semula bilangan.');
    }

    public function test_action_on_an_application_already_handled_elsewhere_changes_nothing(): void
    {
        $application = $this->applicationIn('menunggu_kelulusan');
        $openTab = $this->open('pendaftar', $application)->mountAction('lulus');

        QuotaWorkflow::sendBackToUnit($this->users['pendaftar'], $application->fresh(), 'Semak bilangan.');
        $openTab->callMountedAction();

        $this->assertSame(['menunggu_semakan', null], [$application->fresh()->status, $application->fresh()->decision]);
    }

    public function test_approval_blocked_by_an_expired_quota_is_explained(): void
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->addition()->ready()->awaitingDecision()->create();
        TpcQuota::factory()->for($this->hospital)->expiringOn('2027-01-03')->create();

        $this->open('pendaftar', $application)
            ->callAction('lulus')
            ->assertNotified('Kuota telah tamat pada 03/01/2027 dan tidak boleh ditambah.');

        $this->assertSame('menunggu_kelulusan', $application->fresh()->status);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string|null}>
     */
    public static function currentSteps(): array
    {
        return [
            'draf' => ['draf', 'fasiliti', '01'],
            'menunggu semakan' => ['menunggu_semakan', 'unit_tpc', '02'],
            'tidak lengkap' => ['tidak_lengkap', 'fasiliti', '02'],
            'menunggu kelulusan' => ['menunggu_kelulusan', 'pendaftar', '06'],
            'diputuskan' => ['diputuskan', 'unit_tpc', '07'],
            'diputuskan, fasiliti belum tahu' => ['diputuskan', 'fasiliti', '06'],
            'surat dihantar' => ['selesai', 'fasiliti', '08'],
            'surat diterima' => ['diterima', 'fasiliti', null],
        ];
    }

    #[DataProvider('currentSteps')]
    public function test_step_bar_marks_the_current_step(string $status, string $role, ?string $current): void
    {
        $html = $this->open($role, $this->applicationIn($status))->html();

        $this->assertSame(['01', '02', '05', '06', '07', '08'], $this->findAll('/data-step="(\d\d)"/', $html));
        $this->assertSame(array_filter([$current]), $this->findAll('/data-step="(\d\d)"\s+aria-current="step"/', $html));
    }

    public function test_ratio_and_disagreeing_figures_are_shown_to_the_deciders(): void
    {
        $application = $this->applicationIn('menunggu_kelulusan');
        $application->update(['requested_count' => 20, 'approved_count' => 20, 'form_data' => [...$application->form_data, 'asing_sedia_ada' => 21]]);

        foreach (['unit_tpc', 'pendaftar'] as $role) {
            $this->open($role, $application)
                ->assertSee('Tempatan 90 · Had asing 36 · Selepas lulus 41')
                ->assertSee('Melebihi had sebanyak 5 orang')
                ->assertSee('jumlah dalam taburan disiplin ialah 20');
        }

        $this->open('fasiliti', $application)
            ->assertSee('Melebihi had sebanyak 5 orang')
            ->assertDontSee('jumlah dalam taburan disiplin ialah 20');
    }

    public function test_deciders_see_the_ratio_for_the_reduced_count_and_the_facility_does_not(): void
    {
        $application = $this->applicationIn('menunggu_kelulusan', approvedCount: 15);
        $application->update(['requested_count' => 20]);

        $this->open('pendaftar', $application)
            ->assertSee('Selepas lulus 35')
            ->assertDontSee('Melebihi had')
            ->mountAction('lulus')
            ->assertMountedActionModalSee('Luluskan 15 orang untuk Hospital Seri Damai?')
            ->assertMountedActionModalSee('Had 40%: Dalam had (Tempatan 90 · Had asing 36 · Selepas lulus 35).');

        $this->open('fasiliti', $application)
            ->assertSee('Selepas lulus 40')
            ->assertDontSee('Selepas lulus 35');
    }

    public function test_declaration_names_who_made_it_and_when_it_was_last_made(): void
    {
        $application = $this->applicationIn('draf');
        QuotaWorkflow::submit($this->users['fasiliti'], $application);

        $this->open('unit_tpc', $application)
            ->assertSeeInOrder(['Pengakuan', 'Aminah binti Yusof', 'Ketua Sumber Manusia', '04/01/2027']);

        QuotaWorkflow::returnIncomplete($this->users['unit_tpc'], $application, 'Salinan APC tiada.');
        $this->travelTo('2027-01-06 09:00:00');
        $application->update(['declaration_accepted' => true, 'declaration_name' => 'Badrul bin Hashim']);
        QuotaWorkflow::submit($this->users['fasiliti'], $application);

        foreach (['unit_tpc', 'pendaftar', 'fasiliti'] as $role) {
            $this->open($role, $application)->assertSeeInOrder(['Pengakuan', 'Badrul bin Hashim', 'Ketua Sumber Manusia', '06/01/2027']);
        }
    }

    public function test_facility_does_not_learn_the_decision_before_the_letter(): void
    {
        $application = $this->applicationIn('menunggu_kelulusan', approvedCount: 7);
        QuotaWorkflow::reject($this->users['pendaftar'], $application, 'Nisbah tidak dipatuhi.');

        $page = $this->open('fasiliti', $application)
            ->assertSee('Menunggu kelulusan')
            ->assertDontSee('Diputuskan')
            ->assertDontSee('Tidak diluluskan')
            ->assertDontSee('Bilangan diluluskan')
            ->assertDontSee('Nisbah tidak dipatuhi.')
            ->assertDontSee('Puan Pendaftar');
        $this->assertStringNotContainsString('tidak_lulus', $page->html().json_encode($page->snapshot));

        $this->open('unit_tpc', $application)->assertSee('Tidak diluluskan')->assertSee('Nisbah tidak dipatuhi.')->assertSee('Puan Pendaftar');

        QuotaWorkflow::sendLetter($this->users['unit_tpc'], $application);

        $this->open('fasiliti', $application)->assertSee('Tidak diluluskan')->assertSee('Nisbah tidak dipatuhi.');
    }

    public function test_history_names_the_step_the_person_and_the_time(): void
    {
        $application = $this->applicationIn('menunggu_semakan');
        $this->travelTo('2027-01-05 10:30:00');
        QuotaWorkflow::returnIncomplete($this->users['unit_tpc'], $application, 'APC tiada.');

        $this->open('fasiliti', $application)
            ->assertSee('BF-SJ-TPC-NK-03')
            ->assertSee('Permohonan tidak lengkap')
            ->assertSee('Pegawai Unit')
            ->assertSee('05/01/2027 10:30')
            ->assertSee('APC tiada.');
    }

    public function test_attachments_are_counted_and_linked(): void
    {
        $application = $this->applicationIn('menunggu_semakan');

        $this->open('unit_tpc', $application)
            ->assertSee('Lampiran (5/5)')
            ->assertSee('Fail lesen.pdf')
            ->assertSee(route('tpc.quota.attachment', [$application, 'lesen', 0]));

        $application->update(['attachments' => array_diff_key($application->attachments, ['iklan' => true])]);
        $this->open('unit_tpc', $application)->assertSee('Lampiran (4/5)')->assertSee('Belum dimuat naik');
    }

    public function test_older_quota_is_shown_for_the_unit_to_verify(): void
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->addition()->ready()->inReview()->create([
            'legacy_letter_no' => 'KKM/LAMA/12', 'legacy_count' => 40, 'legacy_expires_on' => '2028-06-30', 'base_quota_count' => 40,
        ]);
        $application->update(['attachments' => [...$application->attachments, 'surat_terdahulu' => ["tpc/kuota/{$application->id}/lama.pdf"]]]);

        $this->open('unit_tpc', $application)
            ->assertSee('Lampiran (6/6)')
            ->assertSee('KKM/LAMA/12')
            ->assertSee('40 orang · sah hingga 30/06/2028')
            ->assertSee('Diisi oleh fasiliti. Sahkan dengan surat kelulusan terdahulu.');
    }

    public function test_quota_on_record_links_to_its_own_letter(): void
    {
        $first = $this->applicationIn('menunggu_kelulusan');
        QuotaWorkflow::approve($this->users['pendaftar'], $first);
        QuotaWorkflow::sendLetter($this->users['unit_tpc'], $first);
        $renewal = TpcQuotaApplication::factory()->for($this->hospital)->renewal()->ready()->inReview()->create();

        $page = $this->open('unit_tpc', $renewal)
            ->assertSee('Lampiran (5/5)')
            ->assertSee('10 orang · sah hingga 03/01/2030')
            ->assertSee(route('tpc.quota.letter', $first))
            ->assertDontSee('Diisi oleh fasiliti.');

        // The renewed period must not be mistaken for the one it follows.
        QuotaWorkflow::forward($this->users['unit_tpc'], $renewal, 9);
        QuotaWorkflow::approve($this->users['pendaftar'], $renewal);
        QuotaWorkflow::sendLetter($this->users['unit_tpc'], $renewal);
        $this->open('unit_tpc', $renewal)->assertSee('10 orang · sah hingga 03/01/2030');
    }

    public function test_institution_form_lists_its_teachers(): void
    {
        $college = Facility::factory()->college()->create();
        $application = TpcQuotaApplication::factory()->college($college)->ready()->inReview()->create();

        $this->open('unit_tpc', $application)
            ->assertSee('Tenaga Akademik Kejururawatan Tetap')
            ->assertSee('Pengajar 12')
            ->assertSee('Bahasa Inggeris')
            ->assertSee('Lampiran (6/6)')
            ->assertDontSee('Taburan Mengikut Disiplin');
    }

    public function test_auditor_sees_masked_identity_numbers(): void
    {
        $application = $this->applicationIn('menunggu_semakan');

        $this->open('unit_tpc', $application)->assertSee('P0000020');
        $this->open('auditor', $application)->assertDontSee('P0000020')->assertSee('***0020');
    }

    public function test_page_is_closed_to_other_facilities_and_drafts_to_the_ministry(): void
    {
        $url = TpcQuotaApplicationResource::getUrl('view', ['record' => $this->applicationIn('draf')]);
        $stranger = User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create();

        $this->actingAs($stranger)->get($url)->assertNotFound();
        $this->actingAs($this->users['unit_tpc'])->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'hr']))->get($url)->assertNotFound();
        $this->actingAs($this->users['fasiliti'])->get($url)->assertOk();
    }

    public function test_list_and_notification_lead_to_the_application(): void
    {
        $application = $this->applicationIn('menunggu_semakan');
        $viewUrl = TpcQuotaApplicationResource::getUrl('view', ['record' => $application]);

        Livewire::actingAs($this->users['unit_tpc'])->test(ListTpcQuotaApplications::class)->assertSee($viewUrl);

        QuotaWorkflow::returnIncomplete($this->users['unit_tpc'], $application, 'APC tiada.');
        Livewire::actingAs($this->users['fasiliti'])->test(ListTpcQuotaApplications::class)
            ->assertSee(TpcQuotaApplicationResource::getUrl('edit', ['record' => $application]));

        $action = $this->users['fasiliti']->notifications()->sole()->data['actions'][0];
        $this->assertSame(['Lihat permohonan', parse_url($viewUrl, PHP_URL_PATH)], [$action['label'], $action['url']]);
        $this->assertTrue($action['shouldMarkAsRead']);
    }

    /**
     * The registrar signs for the number they read, not for one that was changed while the question was open.
     */
    public function test_approval_is_refused_when_the_count_changed_meanwhile(): void
    {
        $application = $this->applicationIn('menunggu_kelulusan', approvedCount: 7);
        $openTab = $this->open('pendaftar', $application)->mountAction('lulus');

        $application->update(['approved_count' => 9]);
        $openTab->callMountedAction()->assertNotified('Bilangan telah diubah kepada 9 orang. Semak surat semula.');
        $this->assertSame('menunggu_kelulusan', $application->fresh()->status);

        $this->open('pendaftar', $application->fresh())->callAction('lulus')->assertNotified('Permohonan diluluskan');
    }

    public function test_lists_show_how_many_they_hold(): void
    {
        $this->open('unit_tpc', $this->applicationIn('menunggu_semakan'))
            ->assertSeeInOrder(['Kecemasan', 'Jumlah', '100', '90', '20', 'Senarai Jururawat Asing (20)']);

        $application = TpcQuotaApplication::factory()->college(Facility::factory()->college()->create())->ready()->inReview()->create();
        $this->open('unit_tpc', $application)
            ->assertSee('Tenaga Akademik Kejururawatan Tetap (6)')
            ->assertSee('Instruktor Klinikal (4)');
    }

    private function applicationIn(string $status, ?Facility $facility = null, ?int $approvedCount = null): TpcQuotaApplication
    {
        $factory = TpcQuotaApplication::factory()->for($facility ?? $this->hospital)->ready();

        $application = match ($status) {
            'draf' => $factory->create(),
            'menunggu_semakan' => $factory->inReview()->create(),
            'tidak_lengkap' => $factory->incomplete()->create(),
            'menunggu_kelulusan' => $factory->awaitingDecision()->create(),
            'diputuskan' => $factory->decided()->create(),
            'selesai' => $factory->done()->create(),
            'diterima' => $factory->done()->create(['received_at' => now()]),
        };

        if ($approvedCount !== null) {
            $application->update(['approved_count' => $approvedCount]);
        }

        return $application;
    }

    private function open(string $role, TpcQuotaApplication $application): Testable
    {
        return Livewire::actingAs($this->users[$role])->test(ViewTpcQuotaApplication::class, ['record' => $application->id]);
    }

    /**
     * @return list<string>
     */
    private function findAll(string $pattern, string $html): array
    {
        preg_match_all($pattern, $html, $found);

        return $found[1];
    }
}
