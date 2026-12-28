<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\Tpc\QuotaEligibility;
use App\Support\Tpc\QuotaSubmission;
use App\Support\Tpc\QuotaWorkflow;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TpcQuotaSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 09:00:00');

        $this->hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
        $this->user = User::factory()->facilityUser($this->hospital)->create();
    }

    public function test_facility_starts_one_draft_with_the_form_for_its_kind(): void
    {
        $draft = QuotaWorkflow::start($this->user, 'NK');

        $this->assertSame(['NK', 'GLO-1', 'draf', $this->hospital->id, $this->user->id], [
            $draft->type, $draft->form, $draft->status, $draft->facility_id, $draft->created_by,
        ]);
        $this->assertSame('Hospital Seri Damai', $draft->form_data['nama']);
        $this->assertCount(10, $draft->form_data['disiplin']);

        $this->assertSame(['Satu permohonan kuota masih berjalan.'], $this->validationErrors(fn () => QuotaWorkflow::start($this->user, 'NK'))['kelayakan']);
        $this->assertSame(1, TpcQuotaApplication::query()->count());

        $collegeUser = User::factory()->facilityUser(Facility::factory()->college()->create())->create();
        $this->assertSame('GLO-2', QuotaWorkflow::start($collegeUser, 'NK')->form);
    }

    public function test_only_accounts_of_an_eligible_facility_can_start_an_application(): void
    {
        $this->assertForbidden(fn () => QuotaWorkflow::start(User::factory()->unitTpc()->create(), 'NK'));

        foreach ([null, Facility::factory()->create()] as $facility) {
            $user = User::factory()->facilityUser($facility)->create();
            $errors = $this->validationErrors(fn () => QuotaWorkflow::start($user, 'NK'));

            $this->assertSame(['Fasiliti ini tidak layak memohon kuota JTWA.'], $errors['kelayakan']);
        }

        $this->assertSame(0, TpcQuotaApplication::query()->count());
    }

    /**
     * @return array<string, array{0: string, 1: list<array{0: string|null, 1: string}>, 2: string|null}>
     */
    public static function eligibility(): array
    {
        $running = ['2025-01-01', '2027-12-31'];
        $ended = ['2023-12-01', '2026-11-30'];
        $renewed = ['2028-01-01', '2030-12-31'];

        return [
            // type, quota periods [starts, expires], block reason (today is 2027-01-04)
            'NK tanpa kuota' => ['NK', [], null],
            'NK selepas kuota tamat' => ['NK', [$ended], null],
            'NK dengan kuota aktif' => ['NK', [$running], 'Kuota semasa sah hingga 31/12/2027. Gunakan Pembaharuan atau Penambahan Kuota.'],
            'RK dengan kuota aktif' => ['RK', [$running], null],
            'RK selepas kuota tamat' => ['RK', [$ended], null],
            'RK tanpa rekod dalam sistem' => ['RK', [], null],
            'RK sekali lagi selepas diperbaharui' => ['RK', [$running, $renewed], 'Kuota telah diperbaharui. Tempoh baharu bermula 01/01/2028.'],
            'AK dengan kuota aktif' => ['AK', [$running], null],
            'AK selepas kuota tamat' => ['AK', [$ended], 'Kuota telah tamat pada 30/11/2026. Gunakan Pembaharuan Kuota.'],
            'AK tanpa rekod dalam sistem' => ['AK', [], null],
        ];
    }

    /**
     * @param  list<array{0: string|null, 1: string}>  $periods
     */
    #[DataProvider('eligibility')]
    public function test_eligibility(string $type, array $periods, ?string $reason): void
    {
        foreach ($periods as [$starts, $expires]) {
            TpcQuota::factory()->for($this->hospital)->create(['starts_on' => $starts, 'expires_on' => $expires]);
        }

        $this->assertSame($reason, QuotaEligibility::blockReason($this->hospital, $type));
        $this->assertSame($type !== 'NK' && $periods === [], QuotaEligibility::usesLegacyQuota($this->hospital, $type));
    }

    public function test_a_finished_application_does_not_block_the_next_one(): void
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->ready()->decided('tidak_lulus')->create();
        $this->assertSame('Satu permohonan kuota masih berjalan.', QuotaEligibility::blockReason($this->hospital, 'NK'));
        $this->assertNull(QuotaEligibility::blockReason($this->hospital, 'NK', except: $application));

        $application->update(['status' => TpcQuotaApplication::STATUS_DONE]);
        $this->assertNull(QuotaEligibility::blockReason($this->hospital, 'NK'));
    }

    public function test_inactive_facility_is_blocked(): void
    {
        $this->hospital->update(['is_active' => false]);

        $this->assertSame('Fasiliti ini tidak layak memohon kuota JTWA.', QuotaEligibility::blockReason($this->hospital, 'NK'));
    }

    public function test_submission_lists_everything_that_is_missing_from_an_employer_form(): void
    {
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->create();

        $errors = $this->validationErrors(fn () => QuotaWorkflow::submit($this->user, $draft));

        $this->assertEqualsCanonicalizing([
            'requested_count',
            'form_data.nama', 'form_data.alamat', 'form_data.telefon', 'form_data.lesen_no', 'form_data.lesen_tarikh',
            'form_data.katil_diluluskan', 'form_data.katil_beroperasi', 'form_data.bor', 'form_data.asing_sedia_ada', 'form_data.disiplin',
            'attachments.lesen', 'attachments.iklan', 'attachments.laporan_iklan', 'attachments.senarai_tempatan', 'attachments.surat_rasmi',
            'declaration_name', 'declaration_position', 'declaration_accepted',
        ], array_keys($errors));
        $this->assertSame(['Medan ini wajib diisi.'], $errors['form_data.lesen_no']);
        $this->assertSame(['Muat naik lampiran ini.'], $errors['attachments.lesen']);
        $this->assertSame('draf', $draft->fresh()->status);
        $this->assertNull($draft->fresh()->reference_no);
    }

    public function test_submission_lists_everything_that_is_missing_from_an_institution_form(): void
    {
        $college = Facility::factory()->college()->create();
        $draft = TpcQuotaApplication::factory()->college($college)->create();

        $errors = $this->validationErrors(fn () => QuotaWorkflow::submit(User::factory()->facilityUser($college)->create(), $draft));

        $this->assertEqualsCanonicalizing([
            'requested_count',
            'form_data.nama', 'form_data.alamat', 'form_data.telefon', 'form_data.nama_kolej', 'form_data.nama_program',
            'form_data.asing_sedia_ada', 'form_data.tenaga_tetap',
            'attachments.iklan', 'attachments.laporan_iklan', 'attachments.senarai_tempatan',
            'attachments.teaching_methodology', 'attachments.teaching_permit', 'attachments.surat_rasmi',
            'declaration_name', 'declaration_position', 'declaration_accepted',
        ], array_keys($errors));
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidEmployerForms(): array
    {
        return [
            'BOR melebihi 100' => [['bor' => 101], 'form_data.bor'],
            'katil negatif' => [['katil_beroperasi' => -1], 'form_data.katil_beroperasi'],
            'taburan kosong' => [['disiplin' => [['kod' => 'wad_am', 'perlu_ada' => 0]]], 'form_data.disiplin'],
            'disiplin tidak dikenali' => [['disiplin' => [['kod' => 'lain', 'perlu_ada' => 3]]], 'form_data.disiplin.0.kod'],
            'nama jururawat asing tiada' => [['senarai_asing' => []], 'form_data.senarai_asing'],
            'pasport tiada' => [['senarai_asing' => [['nama' => 'A', 'warganegara' => 'Filipina']]], 'form_data.senarai_asing.0.pasport'],
        ];
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    #[DataProvider('invalidEmployerForms')]
    public function test_submission_refuses_invalid_employer_figures(array $formData, string $field): void
    {
        $draft = $this->readyDraft();
        $draft->update(['form_data' => [...$draft->form_data, ...$formData]]);

        $this->assertSame([$field], array_keys($this->validationErrors(fn () => QuotaWorkflow::submit($this->user, $draft))));
    }

    public function test_foreign_nurse_list_is_not_needed_when_there_are_none(): void
    {
        $draft = $this->readyDraft();
        $draft->update(['form_data' => [...$draft->form_data, 'asing_sedia_ada' => 0, 'senarai_asing' => []]]);

        QuotaWorkflow::submit($this->user, $draft);

        $this->assertSame('menunggu_semakan', $draft->fresh()->status);
    }

    public function test_each_listed_teacher_needs_a_name_and_an_identity_number(): void
    {
        $college = Facility::factory()->college()->create();
        $draft = TpcQuotaApplication::factory()->college($college)->ready()->create();
        $draft->update(['form_data' => [...$draft->form_data, 'instruktor_klinikal' => [['nama' => 'Pengajar Baharu']]]]);

        $errors = $this->validationErrors(fn () => QuotaWorkflow::submit(User::factory()->facilityUser($college)->create(), $draft));

        $this->assertSame(['form_data.instruktor_klinikal.0.no_kp'], array_keys($errors));
    }

    public function test_submission_assigns_the_reference_number_of_its_type_and_year(): void
    {
        $first = $this->readyDraft();
        QuotaWorkflow::submit($this->user, $first);

        $otherHospital = Facility::factory()->privateHospital()->create();
        $otherUser = User::factory()->facilityUser($otherHospital)->create();
        $second = TpcQuotaApplication::factory()->for($otherHospital)->ready()->create();
        QuotaWorkflow::submit($otherUser, $second);

        $renewingHospital = Facility::factory()->privateHospital()->create();
        TpcQuota::factory()->for($renewingHospital)->expiringOn('2027-03-31')->create();
        $renewal = TpcQuotaApplication::factory()->for($renewingHospital)->renewal()->ready()->create();
        QuotaWorkflow::submit(User::factory()->facilityUser($renewingHospital)->create(), $renewal);

        $this->assertSame('TPC-NK-2027-0001', $first->fresh()->reference_no);
        $this->assertSame('TPC-NK-2027-0002', $second->fresh()->reference_no);
        $this->assertSame('TPC-RK-2027-0001', $renewal->fresh()->reference_no);

        $first->refresh();
        $this->assertSame('menunggu_semakan', $first->status);
        $this->assertTrue($first->submitted_at->equalTo(now()));
        $this->assertSame('01', $first->events()->latest('id')->value('step'));
        $this->assertDatabaseHas('audit_logs', ['target_type' => TpcQuotaApplication::class, 'target_id' => $first->id, 'action' => 'update']);
    }

    public function test_reference_numbers_continue_past_four_digits(): void
    {
        TpcQuotaApplication::factory()->ready()->done()->create(['reference_no' => 'TPC-NK-2027-9999']);
        TpcQuotaApplication::factory()->ready()->done()->create(['reference_no' => 'TPC-NK-2027-10000']);
        $draft = $this->readyDraft();

        QuotaWorkflow::submit($this->user, $draft);

        $this->assertSame('TPC-NK-2027-10001', $draft->fresh()->reference_no);
    }

    public function test_resubmission_keeps_the_reference_number_and_first_submission_date(): void
    {
        $application = TpcQuotaApplication::factory()->for($this->hospital)->ready()->incomplete()
            ->create(['reference_no' => 'TPC-NK-2026-0007', 'submitted_at' => '2026-12-20 10:00:00']);

        QuotaWorkflow::submit($this->user, $application);

        $application->refresh();
        $this->assertSame('TPC-NK-2026-0007', $application->reference_no);
        $this->assertSame('2026-12-20', $application->submitted_at->toDateString());
        $this->assertSame('menunggu_semakan', $application->status);
        $this->assertSame('04', $application->events()->value('step'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function typesBuiltOnAnExistingQuota(): array
    {
        return ['RK' => ['RK'], 'AK' => ['AK']];
    }

    #[DataProvider('typesBuiltOnAnExistingQuota')]
    public function test_previous_letter_is_required_only_for_a_quota_the_system_does_not_know(string $type): void
    {
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->state(['type' => $type])->ready()->create();

        $this->assertEqualsCanonicalizing(
            ['legacy_letter_no', 'legacy_count', 'legacy_expires_on', 'attachments.surat_terdahulu'],
            array_keys($this->validationErrors(fn () => QuotaWorkflow::submit($this->user, $draft))),
        );

        TpcQuota::factory()->for($this->hospital)->expiringOn('2027-06-30')->create();
        QuotaWorkflow::submit($this->user, $draft);

        $this->assertSame('menunggu_semakan', $draft->fresh()->status);
    }

    public function test_top_up_of_an_expired_older_quota_is_refused(): void
    {
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->addition()->ready()
            ->create(['legacy_letter_no' => 'KKM-1', 'legacy_count' => 10, 'legacy_expires_on' => '2027-01-03']);

        $errors = $this->validationErrors(fn () => QuotaWorkflow::submit($this->user, $draft));

        $this->assertSame(['Kuota terdahulu telah tamat. Gunakan Pembaharuan Kuota.'], $errors['kelayakan']);
    }

    public function test_top_up_freezes_the_quota_it_builds_on(): void
    {
        TpcQuota::factory()->for($this->hospital)->expiringOn('2027-06-30')->create(['count' => 12]);
        $draft = TpcQuotaApplication::factory()->for($this->hospital)->addition()->ready()->create();

        QuotaWorkflow::submit($this->user, $draft);

        $this->assertSame(12, $draft->fresh()->base_quota_count);
    }

    public function test_saving_after_submission_is_refused(): void
    {
        $application = $this->readyDraft();
        $stale = TpcQuotaApplication::query()->findOrFail($application->id);
        QuotaWorkflow::submit($this->user, $application);

        $errors = $this->validationErrors(fn () => QuotaWorkflow::saveDraft($this->user, $stale, ['requested_count' => 999]));

        $this->assertSame([['Permohonan ini telah dikemas kini. Muat semula halaman.']], array_values($errors));
        $this->assertSame(10, $application->fresh()->requested_count);
    }

    public function test_draft_can_be_saved_half_finished(): void
    {
        $draft = QuotaWorkflow::start($this->user, 'NK');

        QuotaWorkflow::saveDraft($this->user, $draft, [
            'requested_count' => null,
            'form_data' => ['nama' => 'Hospital Seri Damai', 'senarai_asing' => ['uuid-1' => ['nama' => 'Maria']]],
            'attachments' => ['iklan' => ["tpc/kuota/{$draft->id}/iklan.pdf"], 'lesen' => []],
            'attachment_names' => ['iklan' => ["tpc/kuota/{$draft->id}/iklan.pdf" => 'Iklan 2027.pdf']],
        ]);

        $draft->refresh();
        $this->assertSame([['nama' => 'Maria']], $draft->form_data['senarai_asing']);
        $this->assertSame(['iklan' => ["tpc/kuota/{$draft->id}/iklan.pdf"]], $draft->attachments);
        $this->assertSame('draf', $draft->status);
    }

    public function test_attachment_paths_outside_the_application_are_refused(): void
    {
        $own = $this->readyDraft();
        $other = TpcQuotaApplication::factory()->ready()->inReview()->create();
        $before = $own->fresh()->attachments;

        foreach ([
            "tpc/kuota/{$other->id}/surat_rasmi.pdf",
            "tpc/kuota/{$own->id}/../{$other->id}/surat_rasmi.pdf",
            "tpc/kuota/{$own->id}5/surat_rasmi.pdf",
            '.env',
            ['bersarang'],
        ] as $path) {
            $errors = $this->validationErrors(fn () => QuotaWorkflow::saveDraft($this->user, $own, ['attachments' => ['surat_rasmi' => [$path]]]));

            $this->assertSame(['attachments.surat_rasmi'], array_keys($errors));
        }

        $this->assertSame(['attachments.lain'], array_keys($this->validationErrors(
            fn () => QuotaWorkflow::saveDraft($this->user, $own, ['attachments' => ['lain' => ["tpc/kuota/{$own->id}/a.pdf"]]]),
        )));
        $this->assertSame($before, $own->fresh()->attachments);
    }

    public function test_saving_ignores_workflow_fields(): void
    {
        $draft = $this->readyDraft();

        QuotaWorkflow::saveDraft($this->user, $draft, [
            'requested_count' => 8,
            'status' => 'selesai',
            'approved_count' => 99,
            'facility_id' => Facility::factory()->privateHospital()->create()->id,
            'letter_path' => '.env',
            'base_quota_count' => 1,
        ]);

        $draft->refresh();
        $this->assertSame([8, 'draf', null, $this->hospital->id, null, null], [
            $draft->requested_count, $draft->status, $draft->approved_count, $draft->facility_id, $draft->letter_path, $draft->base_quota_count,
        ]);
    }

    public function test_another_facility_cannot_save_submit_or_delete(): void
    {
        $draft = $this->readyDraft();

        foreach ([
            User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create(),
            User::factory()->unitTpc()->create(),
            User::factory()->create(['role' => 'admin']),
        ] as $user) {
            $this->assertFalse(QuotaWorkflow::canEdit($user, $draft));
            $this->assertForbidden(fn () => QuotaWorkflow::saveDraft($user, $draft, ['requested_count' => 1]));
            $this->assertForbidden(fn () => QuotaWorkflow::submit($user, $draft));
            $this->assertForbidden(fn () => QuotaWorkflow::deleteDraft($user, $draft));
        }

        $this->assertSame('draf', $draft->fresh()->status);
        $this->assertTrue(QuotaWorkflow::canEdit($this->user, $draft));
    }

    public function test_only_an_unsent_draft_can_be_deleted(): void
    {
        Storage::fake('local');
        $draft = $this->readyDraft();
        Storage::disk('local')->put("tpc/kuota/{$draft->id}/lesen.pdf", 'lesen');
        Storage::disk('local')->put('tpc/kuota/999/lesen.pdf', 'lain');

        QuotaWorkflow::deleteDraft($this->user, $draft);

        $this->assertModelMissing($draft);
        Storage::disk('local')->assertMissing("tpc/kuota/{$draft->id}/lesen.pdf");
        Storage::disk('local')->assertExists('tpc/kuota/999/lesen.pdf');

        $returned = TpcQuotaApplication::factory()->for($this->hospital)->ready()->incomplete()->create();
        $this->assertNotEmpty($this->validationErrors(fn () => QuotaWorkflow::deleteDraft($this->user, $returned)));
        $this->assertModelExists($returned);
    }

    public function test_declared_quota_cannot_run_for_centuries(): void
    {
        $application = TpcQuotaApplication::factory()->addition()->ready()->create([
            'legacy_letter_no' => 'KKM/LAMA/12', 'legacy_count' => 40, 'legacy_expires_on' => '2207-06-30', 'base_quota_count' => 40,
        ]);

        try {
            QuotaSubmission::validate($application);
            $this->fail('The application was accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(['Semak semula tahun. Kuota diluluskan untuk 3 tahun sahaja.'], $exception->errors()['legacy_expires_on'] ?? []);
        }
    }

    private function readyDraft(): TpcQuotaApplication
    {
        return TpcQuotaApplication::factory()->for($this->hospital)->ready()->create();
    }

    private function assertForbidden(Closure $action): void
    {
        $this->assertThrows($action, fn (HttpException $exception): bool => $exception->getStatusCode() === 403);
    }

    /**
     * @return array<string, list<string>>
     */
    private function validationErrors(Closure $action): array
    {
        try {
            $action();
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        $this->fail('Tindakan sepatutnya ditolak dengan ValidationException.');
    }
}
