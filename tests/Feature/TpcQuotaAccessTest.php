<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\State;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\Tpc\QuotaAccess;
use App\Support\Tpc\QuotaRatio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class TpcQuotaAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;

    private User $userB;

    private TpcQuotaApplication $draftA;

    private TpcQuotaApplication $sentB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 09:00:00');

        $hospitalA = Facility::factory()->privateHospital()->create();
        $hospitalB = Facility::factory()->privateHospital()->create();
        $this->userA = User::factory()->facilityUser($hospitalA)->create();
        $this->userB = User::factory()->facilityUser($hospitalB)->create();
        $this->draftA = TpcQuotaApplication::factory()->for($hospitalA)->create();
        $this->sentB = TpcQuotaApplication::factory()->for($hospitalB)->ready()->inReview()->create();
    }

    public function test_facility_sees_only_its_own_applications(): void
    {
        $this->assertSame([$this->draftA->id], $this->visibleTo($this->userA));
        $this->assertSame([$this->sentB->id], $this->visibleTo($this->userB));

        $this->assertTrue(QuotaAccess::canView($this->userB, $this->sentB));
        $this->assertFalse(QuotaAccess::canView($this->userA, $this->sentB));
    }

    public function test_ministry_roles_see_every_application_except_drafts(): void
    {
        foreach ([
            User::factory()->unitTpc()->create(),
            User::factory()->registrar()->create(),
            User::factory()->create(['role' => 'admin']),
            User::factory()->create(['role' => 'auditor']),
        ] as $user) {
            $this->assertTrue(QuotaAccess::canViewModule($user), $user->role);
            $this->assertSame([$this->sentB->id], $this->visibleTo($user), $user->role);
            $this->assertFalse(QuotaAccess::canView($user, $this->draftA), $user->role);
        }
    }

    public function test_other_staff_and_guests_see_nothing(): void
    {
        $stateAuditor = User::factory()->create(['role' => 'auditor', 'state_id' => State::factory()->create()->id]);

        foreach ([
            null,
            $stateAuditor,
            User::factory()->create(['role' => 'hr']),
            User::factory()->create(['role' => 'matron']),
            User::factory()->create(['role' => 'nurse']),
        ] as $user) {
            $this->assertFalse(QuotaAccess::canViewModule($user), $user->role ?? 'tetamu');
            $this->assertSame([], $this->visibleTo($user), $user->role ?? 'tetamu');
            $this->assertFalse(QuotaAccess::canView($user, $this->sentB), $user->role ?? 'tetamu');
        }
    }

    public function test_facility_account_without_an_eligible_facility_sees_nothing(): void
    {
        $kkmHospital = Facility::factory()->create();
        TpcQuotaApplication::factory()->for($kkmHospital)->ready()->inReview()->create();

        foreach ([null, $kkmHospital] as $facility) {
            $user = User::factory()->facilityUser($facility)->create();

            $this->assertSame([], $this->visibleTo($user));
            $this->assertSame(0, QuotaAccess::pendingCount($user, 'NK'));
        }
    }

    public function test_facility_does_not_see_the_decision_before_the_letter_is_sent(): void
    {
        $decided = TpcQuotaApplication::factory()->for($this->userA->facility)->ready()->decided()->create();
        $unitTpc = User::factory()->unitTpc()->create();

        $this->assertSame('Menunggu kelulusan', $decided->statusLabelFor($this->userA));
        $this->assertSame('Diputuskan', $decided->statusLabelFor($unitTpc));
        $this->assertFalse(QuotaAccess::canSeeDecision($this->userA, $decided));
        $this->assertTrue(QuotaAccess::canSeeDecision($unitTpc, $decided));

        $done = TpcQuotaApplication::factory()->for($this->userA->facility)->ready()->done()->create();

        $this->assertSame('Selesai', $done->statusLabelFor($this->userA));
        $this->assertTrue(QuotaAccess::canSeeDecision($this->userA, $done));
        $this->assertFalse(QuotaAccess::canSeeDecision($this->userB, $done));
    }

    public function test_pending_count_follows_whose_turn_it_is(): void
    {
        $hospital = $this->userA->facility;
        TpcQuotaApplication::factory()->for($hospital)->ready()->awaitingDecision()->create();
        TpcQuotaApplication::factory()->for($hospital)->ready()->awaitingDecision()->create();
        TpcQuotaApplication::factory()->for($hospital)->ready()->decided()->create();
        TpcQuotaApplication::factory()->for($hospital)->ready()->incomplete()->create();
        TpcQuotaApplication::factory()->for($hospital)->ready()->done()->create();
        TpcQuotaApplication::factory()->for($hospital)->ready()->done()->create(['received_at' => now()]);
        TpcQuotaApplication::factory()->for($hospital)->ready()->renewal()->inReview()->create();

        $unitTpc = User::factory()->unitTpc()->create();

        $this->assertSame(2, QuotaAccess::pendingCount($unitTpc, 'NK'), 'satu untuk disemak dan satu surat untuk dihantar');
        $this->assertSame(1, QuotaAccess::pendingCount($unitTpc, 'RK'));
        $this->assertSame(0, QuotaAccess::pendingCount($unitTpc, 'AK'));
        $this->assertSame(2, QuotaAccess::pendingCount(User::factory()->registrar()->create(), 'NK'));
        $this->assertSame(2, QuotaAccess::pendingCount($this->userA, 'NK'), 'satu untuk dibetulkan dan satu surat belum dibuka');
        $this->assertSame(0, QuotaAccess::pendingCount($this->userB, 'NK'));
        $this->assertSame(0, QuotaAccess::pendingCount(User::factory()->create(['role' => 'admin']), 'NK'));
    }

    public function test_facility_with_an_application_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->assertFalse(Gate::forUser($admin)->allows('delete', $this->draftA->facility));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', Facility::factory()->create()));
    }

    public function test_current_quota_is_the_period_covering_today(): void
    {
        $facility = $this->userA->facility;
        $active = TpcQuota::factory()->for($facility)->create(['starts_on' => '2024-01-01', 'expires_on' => '2026-12-28']);
        $renewed = TpcQuota::factory()->for($facility)->create(['starts_on' => '2026-12-29', 'expires_on' => '2029-12-28']);
        TpcQuota::factory()->for($this->userB->facility)->expiringOn('2030-01-01')->create();

        $this->assertTrue(TpcQuota::currentFor($facility->id)->is($active), 'masih sah pada hari terakhir');
        $this->assertTrue(TpcQuota::latestFor($facility->id)->is($renewed));

        $this->travelTo('2026-12-29 00:30:00');
        $this->assertTrue(TpcQuota::currentFor($facility->id)->is($renewed));

        $this->travelTo('2029-12-29 00:30:00');
        $this->assertNull(TpcQuota::currentFor($facility->id));
        $this->assertTrue(TpcQuota::latestFor($facility->id)->is($renewed));
    }

    public function test_top_up_ratio_uses_the_current_quota_until_the_application_freezes_it(): void
    {
        $facility = $this->userA->facility;
        $quota = TpcQuota::factory()->for($facility)->expiringOn('2028-01-01')->create(['count' => 10]);
        $application = TpcQuotaApplication::factory()->for($facility)->ready()->addition()->create(['requested_count' => 5]);

        $this->assertSame(15, QuotaRatio::for($application)->projected);

        $application->update(['base_quota_count' => 10]);
        $quota->update(['count' => 15]);

        $this->assertSame(15, QuotaRatio::for($application->fresh())->projected);
    }

    public function test_top_up_ratio_of_an_older_quota_uses_the_declared_count(): void
    {
        $application = TpcQuotaApplication::factory()->for($this->userA->facility)->ready()->addition()
            ->create(['requested_count' => 5, 'legacy_count' => 12]);

        $this->assertSame(17, QuotaRatio::for($application)->projected);
    }

    public function test_mismatched_foreign_nurse_figures_are_reported(): void
    {
        $this->assertSame([], QuotaRatio::mismatches($this->sentB));

        $formData = $this->sentB->form_data;
        $formData['asing_sedia_ada'] = 40;
        $this->sentB->update(['form_data' => $formData]);

        $this->assertSame([
            'Jururawat asing sedia ada ialah 40, tetapi jumlah dalam taburan disiplin ialah 20.',
            'Jururawat asing sedia ada ialah 40, tetapi senarai nama mengandungi 20 orang.',
        ], QuotaRatio::mismatches($this->sentB->fresh()));
    }

    public function test_more_foreign_teachers_than_listed_teachers_is_reported(): void
    {
        $application = TpcQuotaApplication::factory()->college()->ready()->create();
        $this->assertSame([], QuotaRatio::mismatches($application));

        $application->update(['form_data' => [...$application->form_data, 'asing_sedia_ada' => 20]]);

        $this->assertSame(
            ['Pengajar asing sedia ada ialah 20, tetapi senarai tenaga pengajar kejururawatan hanya mengandungi 12 orang.'],
            QuotaRatio::mismatches($application->fresh()),
        );
    }

    /**
     * @return list<int>
     */
    private function visibleTo(?User $user): array
    {
        return QuotaAccess::applications(TpcQuotaApplication::query(), $user)->orderBy('id')->pluck('id')->all();
    }
}
