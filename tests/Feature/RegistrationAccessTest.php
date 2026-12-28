<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Nurse;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Models\Ward;
use App\Support\Registration\RegistrationAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegistrationAccessTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    private Ward $ward;

    private Nurse $nurse;

    private RegistrationApplication $apc;

    private RegistrationApplication $ron;

    protected function setUp(): void
    {
        parent::setUp();
        $this->facility = Facility::factory()->create();
        $this->ward = $this->wardOf($this->facility);
        $this->nurse = Nurse::factory()->create(['facility_id' => $this->facility->id, 'ward_id' => $this->ward->id]);
        $this->apc = RegistrationApplication::factory()->for($this->nurse)->withStatus('menunggu_semakan')->create();
        $this->ron = RegistrationApplication::factory()->for($this->nurse)->ron()->withStatus('menunggu_semakan')->create();
    }

    /**
     * @param  array{seesApc: bool, seesRon: bool, opensApcFiles: bool, reviewsApc: bool, reviewsRon: bool}  $expected
     */
    #[DataProvider('accounts')]
    public function test_each_account_sees_and_reviews_only_what_its_role_covers(string $account, array $expected): void
    {
        $user = $this->account($account);

        $this->assertSame($expected, [
            'seesApc' => RegistrationAccess::canView($user, $this->apc),
            'seesRon' => RegistrationAccess::canView($user, $this->ron),
            'opensApcFiles' => RegistrationAccess::canOpenFiles($user, $this->apc),
            'reviewsApc' => RegistrationAccess::canReview($user, $this->apc),
            'reviewsRon' => RegistrationAccess::canReview($user, $this->ron),
        ]);
    }

    /**
     * @return array<string, array{0: string, 1: array<string, bool>}>
     */
    public static function accounts(): array
    {
        $row = fn (bool $seesApc, bool $seesRon, bool $opensApcFiles, bool $reviewsApc, bool $reviewsRon): array => compact('seesApc', 'seesRon', 'opensApcFiles', 'reviewsApc', 'reviewsRon');

        return [
            'applicant' => ['applicant', $row(true, true, true, false, false)],
            'matron of the ward' => ['matron', $row(true, false, true, true, false)],
            'matron of another ward' => ['otherMatron', $row(false, false, false, false, false)],
            'HR of the facility' => ['hr', $row(true, false, true, true, false)],
            'HR of another state' => ['otherHr', $row(false, false, false, false, false)],
            'APC unit' => ['unitApc', $row(true, true, true, false, true)],
            'registrar' => ['registrar', $row(true, true, true, false, false)],
            'admin' => ['admin', $row(true, true, false, false, false)],
            'national auditor' => ['auditor', $row(true, true, false, false, false)],
            'state auditor' => ['stateAuditor', $row(false, false, false, false, false)],
            'private facility' => ['facility', $row(false, false, false, false, false)],
            'TPC unit' => ['unitTpc', $row(false, false, false, false, false)],
        ];
    }

    public function test_only_the_applicant_the_apc_unit_and_the_registrar_see_why_a_ron_is_asked_for(): void
    {
        $seen = collect(['applicant', 'unitApc', 'registrar', 'admin', 'auditor'])
            ->filter(fn (string $account): bool => RegistrationAccess::canSeeReason($this->account($account), $this->ron));

        $this->assertSame(['applicant', 'unitApc', 'registrar'], $seen->all());
    }

    #[DataProvider('staff')]
    public function test_staff_cannot_review_or_decide_their_own_application(string $account): void
    {
        $user = $this->account($account);
        $user->update(['nurse_id' => $this->nurse->id]);

        foreach ([$this->apc, $this->ron] as $application) {
            $this->assertTrue(RegistrationAccess::isApplicant($user, $application));
            $this->assertFalse(RegistrationAccess::canReview($user, $application));

            $application->update(['status' => 'menunggu_kelulusan']);
            $this->assertFalse(RegistrationAccess::canDecide($user, $application));
        }

        $this->assertSame(0, RegistrationAccess::pendingCount($user, 'NA'));
        $this->assertSame(0, RegistrationAccess::pendingCount($user, 'NR'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function staff(): array
    {
        return [
            'matron' => ['matron'],
            'HR' => ['hr'],
            'APC unit' => ['unitApc'],
            'registrar' => ['registrar'],
        ];
    }

    public function test_the_registrar_decides_only_what_waits_for_approval(): void
    {
        $registrar = $this->account('registrar');
        $this->assertFalse(RegistrationAccess::canDecide($registrar, $this->apc));

        $this->apc->update(['status' => 'menunggu_kelulusan']);

        $this->assertTrue(RegistrationAccess::canDecide($registrar, $this->apc));
        $this->assertFalse(RegistrationAccess::canDecide($this->account('unitApc'), $this->apc));
    }

    public function test_drafts_are_visible_to_the_applicant_only(): void
    {
        $this->apc->update(['status' => 'draf']);

        $this->assertTrue(RegistrationAccess::canView($this->account('applicant'), $this->apc));

        foreach (['matron', 'hr', 'unitApc', 'registrar', 'admin', 'auditor'] as $account) {
            $this->assertFalse(RegistrationAccess::canView($this->account($account), $this->apc), $account);
        }
    }

    public function test_a_moved_nurse_is_reviewed_by_the_new_matron(): void
    {
        $oldMatron = $this->account('matron');
        $newWard = $this->wardOf($this->facility);
        $newMatron = User::factory()->matron($newWard)->create();

        $this->nurse->update(['ward_id' => $newWard->id]);

        $this->assertSame([false, true], [
            RegistrationAccess::canReview($oldMatron, $this->apc),
            RegistrationAccess::canReview($newMatron, $this->apc),
        ]);
    }

    public function test_inactive_accounts_see_nothing(): void
    {
        foreach (['applicant', 'matron', 'unitApc', 'registrar', 'admin'] as $account) {
            $user = $this->account($account);
            $user->update(['is_active' => false]);

            $this->assertFalse(RegistrationAccess::canViewModule($user), $account);
            $this->assertFalse(RegistrationAccess::canView($user, $this->apc), $account);
        }

        $this->assertFalse(RegistrationAccess::canViewModule(null));
    }

    public function test_the_module_opens_for_the_kinds_an_account_can_see(): void
    {
        $kinds = fn (string $account): array => array_values(array_filter(
            ['NA', 'NR'],
            fn (string $kind): bool => RegistrationAccess::canViewModule($this->account($account), $kind),
        ));

        $this->assertSame(['NA', 'NR'], $kinds('applicant'));
        $this->assertSame(['NA'], $kinds('matron'));
        $this->assertSame(['NA'], $kinds('hr'));
        $this->assertSame(['NA', 'NR'], $kinds('unitApc'));
        $this->assertSame([], $kinds('facility'));
        $this->assertSame([], $kinds('stateAuditor'));
    }

    public function test_pending_counts_follow_who_has_to_act(): void
    {
        $count = fn (string $account): array => [
            RegistrationAccess::pendingCount($this->account($account), 'NA'),
            RegistrationAccess::pendingCount($this->account($account), 'NR'),
        ];

        $this->assertSame([1, 0], $count('matron'));
        $this->assertSame([1, 0], $count('hr'));
        $this->assertSame([0, 1], $count('unitApc'));
        $this->assertSame([0, 0], $count('registrar'));
        $this->assertSame([0, 0], $count('applicant'));
        $this->assertSame([0, 0], $count('admin'));

        $this->apc->update(['status' => 'tidak_lengkap']);
        $this->ron->update(['status' => 'menunggu_bayaran']);
        $this->assertSame([1, 1], $count('applicant'));
        $this->assertSame([0, 0], $count('matron'));

        $this->apc->update(['status' => 'menunggu_kelulusan']);
        $this->assertSame([1, 0], $count('registrar'));
    }

    public function test_migration_creates_the_unit_apc_role(): void
    {
        $this->assertTrue(Role::query()->where('name', 'unit_apc')->exists());
        $this->assertSame('Unit APC', User::factory()->unitApc()->create()->roleLabel());
    }

    private function account(string $name): User
    {
        $otherFacility = fn (): Facility => Facility::factory()->create();

        return match ($name) {
            'applicant' => User::factory()->nurseUser($this->nurse)->create(),
            'matron' => User::factory()->matron($this->ward)->create(),
            'otherMatron' => User::factory()->matron($this->wardOf($this->facility))->create(),
            'hr' => User::factory()->hr($this->facility)->create(),
            'otherHr' => User::factory()->hr()->create(['state_id' => $otherFacility()->state_id]),
            'unitApc' => User::factory()->unitApc()->create(),
            'registrar' => User::factory()->registrar()->create(),
            'admin' => User::factory()->create(['role' => 'admin']),
            'auditor' => User::factory()->create(['role' => 'auditor']),
            'stateAuditor' => User::factory()->create(['role' => 'auditor', 'state_id' => $this->facility->state_id]),
            'facility' => User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create(),
            'unitTpc' => User::factory()->unitTpc()->create(),
        };
    }

    private function wardOf(Facility $facility): Ward
    {
        return Ward::query()->create([
            'facility_id' => $facility->id,
            'code' => fake()->unique()->bothify('W-####'),
            'name' => 'Wad '.fake()->unique()->numberBetween(1, 99999),
        ]);
    }
}
