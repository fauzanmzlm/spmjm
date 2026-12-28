<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\Tpc\QuotaEligibility;
use App\Support\Tpc\QuotaWorkflow;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TpcQuotaWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    private User $applicant;

    private User $unitTpc;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 09:00:00');

        $this->hospital = Facility::factory()->privateHospital()->create(['name' => 'Hospital Seri Damai']);
        $this->applicant = User::factory()->facilityUser($this->hospital)->create();
        $this->unitTpc = User::factory()->unitTpc()->create();
        $this->registrar = User::factory()->registrar()->create(['name' => 'Puan Pendaftar']);
    }

    public function test_full_path_from_submission_to_receipt(): void
    {
        $application = $this->application();

        QuotaWorkflow::submit($this->applicant, $application);
        $this->assertSame('menunggu_semakan', $application->fresh()->status);
        $this->assertNotified($this->unitTpc, 'Permohonan kuota untuk disemak', 'TPC-NK-2027-0001 · Hospital Seri Damai');

        QuotaWorkflow::forward($this->unitTpc, $application, 8);
        $this->assertSame(['menunggu_kelulusan', 8], [$application->fresh()->status, $application->fresh()->approved_count]);
        $this->assertNotified($this->registrar, 'Permohonan kuota lengkap untuk kelulusan', 'TPC-NK-2027-0001 · Hospital Seri Damai');

        QuotaWorkflow::approve($this->registrar, $application);
        $application->refresh();
        $this->assertSame(['diputuskan', 'lulus', 'Puan Pendaftar', $this->registrar->id], [
            $application->status, $application->decision, $application->registrar_name, $application->decided_by,
        ]);
        $this->assertNotified($this->unitTpc, 'Surat kuota diluluskan', 'TPC-NK-2027-0001 · Hospital Seri Damai');
        $this->assertSame(0, $this->applicant->notifications()->count(), 'Fasiliti hanya tahu selepas surat dihantar.');
        $this->assertSame(0, TpcQuota::query()->count());

        QuotaWorkflow::sendLetter($this->unitTpc, $application);
        $application->refresh();
        $this->assertSame('selesai', $application->status);
        $this->assertTrue($application->letter_sent_at->equalTo(now()));
        Storage::disk('local')->assertExists($application->letter_path);
        $this->assertSame(8, TpcQuota::currentFor($this->hospital->id)->count);
        $this->assertNotified($this->applicant, 'Surat keputusan kuota diterima', 'TPC-NK-2027-0001 · Hospital Seri Damai');

        QuotaWorkflow::markReceived($this->applicant, $application);
        QuotaWorkflow::markReceived($this->applicant, $application);
        $this->assertTrue($application->fresh()->received_at->equalTo(now()));

        $this->assertSame(['01', '05', '06', '07', '08'], $this->steps($application));
        $this->assertSame(['06'], $application->events()->where('is_internal', true)->pluck('step')->all());
    }

    public function test_incomplete_application_goes_back_and_returns_with_the_same_number(): void
    {
        $application = $this->application();
        QuotaWorkflow::submit($this->applicant, $application);

        QuotaWorkflow::returnIncomplete($this->unitTpc, $application, '  Salinan APC bagi 3 jururawat tiada. ');

        $application->refresh();
        $this->assertSame('tidak_lengkap', $application->status);
        $this->assertFalse($application->declaration_accepted, 'Fasiliti mesti mengaku semula selepas membetulkan.');
        $this->assertSame('Salinan APC bagi 3 jururawat tiada.', $application->events()->where('step', '03')->value('note'));
        $this->assertNotified(
            $this->applicant,
            'Permohonan kuota tidak lengkap',
            'TPC-NK-2027-0001 · Hospital Seri Damai: Salinan APC bagi 3 jururawat tiada.',
        );

        $this->assertSame(
            ['declaration_accepted'],
            array_keys($this->validationErrors(fn () => QuotaWorkflow::submit($this->applicant, $application))),
        );

        QuotaWorkflow::saveDraft($this->applicant, $application, ['declaration_accepted' => true]);
        QuotaWorkflow::submit($this->applicant, $application);
        QuotaWorkflow::forward($this->unitTpc, $application, 10);

        $this->assertSame('TPC-NK-2027-0001', $application->fresh()->reference_no);
        $this->assertSame(['01', '03', '04', '05'], $this->steps($application));
        $this->assertSame(2, $this->unitTpc->notifications()->count());
    }

    public function test_rejection_reaches_the_facility_as_a_letter(): void
    {
        $application = $this->application(fn ($factory) => $factory->awaitingDecision());

        QuotaWorkflow::reject($this->registrar, $application, 'Laporan iklan tidak mencukupi.');

        $application->refresh();
        $this->assertSame(['diputuskan', 'tidak_lulus', 'Laporan iklan tidak mencukupi.', null], [
            $application->status, $application->decision, $application->decision_reason, $application->approved_count,
        ]);
        $this->assertNotified(
            $this->unitTpc,
            'Permohonan kuota tidak diluluskan',
            "{$application->reference_no} · Hospital Seri Damai: Laporan iklan tidak mencukupi.",
        );

        QuotaWorkflow::sendLetter($this->unitTpc, $application);

        $this->assertSame('selesai', $application->fresh()->status);
        $this->assertSame(0, TpcQuota::query()->count());
        $this->assertSame(1, $this->applicant->notifications()->count());
        $this->assertSame('NK', QuotaWorkflow::start($this->applicant, 'NK')->type, 'Fasiliti boleh memohon semula.');
    }

    public function test_registrar_sends_a_letter_back_to_the_unit(): void
    {
        $application = $this->application(fn ($factory) => $factory->awaitingDecision());

        QuotaWorkflow::sendBackToUnit($this->registrar, $application, 'Bilangan perlu disemak.');

        $this->assertSame('menunggu_semakan', $application->fresh()->status);
        $this->assertNull($application->fresh()->decision);
        $this->assertTrue($application->events()->sole()->is_internal);
        $this->assertNotified(
            $this->unitTpc,
            'Surat kuota dikembalikan',
            "{$application->reference_no} · Hospital Seri Damai: Bilangan perlu disemak.",
        );

        QuotaWorkflow::forward($this->unitTpc, $application, 9);
        $this->assertSame(['06', '05'], $this->steps($application));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function actionsNeedingAReason(): array
    {
        return [
            'tidak lengkap' => ['returnIncomplete', 'inReview', 'unitTpc'],
            'tidak lulus' => ['reject', 'awaitingDecision', 'registrar'],
            'kembalikan surat' => ['sendBackToUnit', 'awaitingDecision', 'registrar'],
        ];
    }

    #[DataProvider('actionsNeedingAReason')]
    public function test_blank_reason_is_refused(string $action, string $state, string $actor): void
    {
        $application = $this->application(fn ($factory) => $factory->{$state}());
        $status = $application->status;

        foreach (['', '   ', "\n\t"] as $reason) {
            $this->assertSame(
                ['reason' => ['Nyatakan alasan.']],
                $this->validationErrors(fn () => QuotaWorkflow::{$action}($this->{$actor}, $application, $reason)),
            );
        }

        $this->assertSame($status, $application->fresh()->status);
        $this->assertSame([], $this->steps($application));
    }

    public function test_approved_count_must_be_between_one_and_the_requested_count(): void
    {
        foreach ([0, -1, 11] as $count) {
            $application = $this->application(fn ($factory) => $factory->inReview());

            $this->assertSame(
                ['approved_count' => ['Bilangan diluluskan mesti antara 1 hingga 10.']],
                $this->validationErrors(fn () => QuotaWorkflow::forward($this->unitTpc, $application, $count)),
            );
            $this->assertSame('menunggu_semakan', $application->fresh()->status);
        }

        foreach ([1, 10] as $count) {
            $application = $this->application(fn ($factory) => $factory->inReview());
            QuotaWorkflow::forward($this->unitTpc, $application, $count);

            $this->assertSame($count, $application->fresh()->approved_count);
        }
    }

    /**
     * @return array<string, array{0: string, 1: list<mixed>, 2: string, 3: string}>
     */
    public static function roleActions(): array
    {
        return [
            // action, extra arguments, status state, only role allowed
            'pulangkan' => ['returnIncomplete', ['Sebab'], 'inReview', 'unit_tpc'],
            'jana surat' => ['forward', [10], 'inReview', 'unit_tpc'],
            'lulus' => ['approve', [], 'awaitingDecision', 'pendaftar'],
            'tidak lulus' => ['reject', ['Sebab'], 'awaitingDecision', 'pendaftar'],
            'kembalikan surat' => ['sendBackToUnit', ['Sebab'], 'awaitingDecision', 'pendaftar'],
            'hantar surat' => ['sendLetter', [], 'decided', 'unit_tpc'],
            'terima surat' => ['markReceived', [], 'done', 'fasiliti'],
        ];
    }

    /**
     * @param  list<mixed>  $arguments
     */
    #[DataProvider('roleActions')]
    public function test_only_the_right_role_acts(string $action, array $arguments, string $state, string $allowedRole): void
    {
        $application = $this->application(fn ($factory) => $factory->{$state}());
        $can = 'can'.ucfirst($action);
        $status = $application->status;

        foreach ([
            $this->applicant,
            $this->unitTpc,
            $this->registrar,
            User::factory()->create(['role' => 'admin']),
            User::factory()->create(['role' => 'auditor']),
            User::factory()->create(['role' => 'hr']),
            User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create(),
        ] as $user) {
            $isAllowed = $user->role === $allowedRole && ($allowedRole !== 'fasiliti' || $user->is($this->applicant));

            $this->assertSame($isAllowed, QuotaWorkflow::{$can}($user, $application), $user->role);

            if (! $isAllowed) {
                $this->assertThrows(
                    fn () => QuotaWorkflow::{$action}($user, $application, ...$arguments),
                    fn (HttpException $exception): bool => $exception->getStatusCode() === 403,
                );
            }
        }

        $this->assertSame($status, $application->fresh()->status);
        $this->assertSame([], $this->steps($application));
    }

    public function test_actions_are_offered_only_at_their_own_step(): void
    {
        $draft = $this->application();
        $review = $this->application(fn ($factory) => $factory->inReview());

        $this->assertFalse(QuotaWorkflow::canForward($this->unitTpc, $draft));
        $this->assertFalse(QuotaWorkflow::canSendLetter($this->unitTpc, $review));
        $this->assertFalse(QuotaWorkflow::canApprove($this->registrar, $review));
        $this->assertFalse(QuotaWorkflow::canMarkReceived($this->applicant, $review));
    }

    public function test_only_the_first_of_two_decisions_counts(): void
    {
        $application = $this->application(fn ($factory) => $factory->awaitingDecision());
        $copyA = TpcQuotaApplication::query()->findOrFail($application->id);
        $copyB = TpcQuotaApplication::query()->findOrFail($application->id);

        QuotaWorkflow::approve($this->registrar, $copyA);

        $this->assertSame(
            ['status' => ['Permohonan ini telah dikemas kini. Muat semula halaman.']],
            $this->validationErrors(fn () => QuotaWorkflow::reject($this->registrar, $copyB, 'Sebab')),
        );
        $this->assertSame('lulus', $application->fresh()->decision);
        $this->assertSame(['06'], $this->steps($application));
    }

    public function test_letter_sent_twice_grants_one_quota(): void
    {
        $application = $this->application(fn ($factory) => $factory->decided());
        $stale = TpcQuotaApplication::query()->findOrFail($application->id);

        QuotaWorkflow::sendLetter($this->unitTpc, $application);

        $this->assertNotEmpty($this->validationErrors(fn () => QuotaWorkflow::sendLetter($this->unitTpc, $stale)));
        $this->assertSame(1, TpcQuota::query()->count());
    }

    /**
     * @return array<string, array{0: bool}>
     */
    public static function quotaSources(): array
    {
        return ['kuota dalam sistem' => [false], 'kuota lama' => [true]];
    }

    #[DataProvider('quotaSources')]
    public function test_expired_quota_cannot_be_topped_up_at_approval(bool $isLegacy): void
    {
        $this->travelTo('2026-12-31 10:00:00');
        if (! $isLegacy) {
            TpcQuota::factory()->for($this->hospital)->expiringOn('2026-12-31')->create();
        }

        $application = $this->application(fn ($factory) => $factory->addition()->awaitingDecision(), $isLegacy
            ? ['legacy_letter_no' => 'KKM-1', 'legacy_count' => 10, 'legacy_expires_on' => '2026-12-31']
            : []);

        $this->travelTo('2027-01-01 10:00:00');

        $this->assertSame(
            ['kelayakan' => ['Kuota telah tamat pada 31/12/2026 dan tidak boleh ditambah.']],
            $this->validationErrors(fn () => QuotaWorkflow::approve($this->registrar, $application)),
        );
        $this->assertSame('menunggu_kelulusan', $application->fresh()->status);

        QuotaWorkflow::sendBackToUnit($this->registrar, $application, 'Kuota sudah tamat.');
        QuotaWorkflow::forward($this->unitTpc, $application, 5);
        QuotaWorkflow::reject($this->registrar, $application, 'Kuota sudah tamat.');

        $this->assertSame('tidak_lulus', $application->fresh()->decision);
    }

    #[DataProvider('quotaSources')]
    public function test_returned_top_up_can_still_be_closed_after_its_quota_expires(bool $isLegacy): void
    {
        if (! $isLegacy) {
            TpcQuota::factory()->for($this->hospital)->expiringOn('2027-01-10')->create(['count' => 10]);
        }

        $application = $this->application(fn ($factory) => $factory->addition(), $isLegacy
            ? ['legacy_letter_no' => 'KKM-1', 'legacy_count' => 10, 'legacy_expires_on' => '2027-01-10']
            : []);

        if ($isLegacy) {
            $path = "tpc/kuota/{$application->id}/surat_terdahulu.pdf";
            $application->update(['attachments' => [...$application->attachments, 'surat_terdahulu' => [$path]]]);
        }

        QuotaWorkflow::submit($this->applicant, $application);
        QuotaWorkflow::returnIncomplete($this->unitTpc, $application, 'Salinan APC tiada.');

        $this->travelTo('2027-01-12 10:00:00');
        $application->update(['declaration_accepted' => true]);
        QuotaWorkflow::submit($this->applicant, $application);

        $this->assertSame(['menunggu_semakan', 10], [$application->fresh()->status, $application->fresh()->base_quota_count]);

        QuotaWorkflow::forward($this->unitTpc, $application, 5);
        QuotaWorkflow::reject($this->registrar, $application, 'Kuota sudah tamat.');
        QuotaWorkflow::sendLetter($this->unitTpc, $application);

        $this->assertNull(QuotaEligibility::blockReason($this->hospital, 'RK'), 'Fasiliti mesti boleh memperbaharui kuotanya.');
    }

    public function test_nothing_is_granted_when_the_letter_cannot_be_saved(): void
    {
        Exceptions::fake();
        $application = $this->application(fn ($factory) => $factory->decided());
        Storage::disk('local')->makeDirectory($application->storageDirectory().'/surat-keputusan.pdf');

        $this->assertSame(
            ['status' => ['Surat tidak dapat disimpan, jadi ia belum dihantar. Cuba lagi atau hubungi pentadbir sistem.']],
            $this->validationErrors(fn () => QuotaWorkflow::sendLetter($this->unitTpc, $application)),
        );

        $this->assertSame(['diputuskan', null], [$application->fresh()->status, $application->fresh()->letter_path]);
        $this->assertSame(0, TpcQuota::query()->count());
        $this->assertSame(0, $this->applicant->notifications()->count());
        Exceptions::assertReported(RuntimeException::class);

        Storage::disk('local')->deleteDirectory($application->storageDirectory().'/surat-keputusan.pdf');
        QuotaWorkflow::sendLetter($this->unitTpc, $application);

        $this->assertSame('selesai', $application->fresh()->status);
    }

    public function test_inactive_accounts_are_not_notified(): void
    {
        $inactive = User::factory()->unitTpc()->create(['is_active' => false]);
        $application = $this->application();

        QuotaWorkflow::submit($this->applicant, $application);

        $this->assertSame(0, $inactive->notifications()->count());
        $this->assertSame(1, $this->unitTpc->notifications()->count());
    }

    private function application(?Closure $state = null, array $attributes = []): TpcQuotaApplication
    {
        $factory = TpcQuotaApplication::factory()->for($this->hospital)->ready();

        return ($state ? $state($factory) : $factory)->create($attributes);
    }

    /**
     * @return list<string>
     */
    private function steps(TpcQuotaApplication $application): array
    {
        return $application->events()->orderBy('id')->pluck('step')->all();
    }

    private function assertNotified(User $user, string $title, string $body): void
    {
        $data = $user->notifications()->reorder()->orderByDesc('created_at')->get()->pluck('data')
            ->firstWhere('title', $title);

        $this->assertNotNull($data, "{$user->role} tidak menerima \"{$title}\".");
        $this->assertSame($body, $data['body']);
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
