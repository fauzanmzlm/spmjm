<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\State;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcQuota;
use App\Models\User;
use App\Support\Tpc\CertificateAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TpcCertificateAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;

    private User $userB;

    private TpcCertificateApplication $draftA;

    private TpcCertificateApplication $sentB;

    private TpcCertificate $certificateB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 09:00:00');

        $hospitalA = Facility::factory()->privateHospital()->create();
        $hospitalB = Facility::factory()->privateHospital()->create();
        $this->userA = User::factory()->facilityUser($hospitalA)->create();
        $this->userB = User::factory()->facilityUser($hospitalB)->create();
        $this->draftA = TpcCertificateApplication::factory()->for($hospitalA)->create();
        $this->sentB = TpcCertificateApplication::factory()->for($hospitalB)->withStatus('menunggu_semakan')->create();
        $this->certificateB = TpcCertificate::factory()->for($hospitalB)->create();
    }

    public function test_facility_sees_only_its_own_records(): void
    {
        $this->assertSame([[$this->draftA->id], []], $this->visibleTo($this->userA));
        $this->assertSame([[$this->sentB->id], [$this->certificateB->id]], $this->visibleTo($this->userB));
        $this->assertFalse(CertificateAccess::canView($this->userA, $this->sentB));
        $this->assertFalse(CertificateAccess::canViewCertificate($this->userA, $this->certificateB));
        $this->assertTrue(CertificateAccess::canOpenFiles($this->userB, $this->sentB));
        $this->assertFalse(CertificateAccess::canOpenFiles($this->userA, $this->sentB));
    }

    public function test_ministry_sees_everything_except_drafts_and_auditors_cannot_open_files(): void
    {
        foreach ([
            [User::factory()->unitTpc()->create(), true],
            [User::factory()->registrar()->create(), true],
            [User::factory()->create(['role' => 'admin']), true],
            [User::factory()->create(['role' => 'auditor']), false],
        ] as [$user, $canOpenFiles]) {
            $this->assertSame([[$this->sentB->id], [$this->certificateB->id]], $this->visibleTo($user), $user->role);
            $this->assertFalse(CertificateAccess::canView($user, $this->draftA), $user->role);
            $this->assertSame($canOpenFiles, CertificateAccess::canOpenFiles($user, $this->sentB), $user->role);
        }
    }

    public function test_other_staff_guests_and_accounts_without_a_facility_see_nothing(): void
    {
        foreach ([
            null,
            User::factory()->create(['role' => 'matron']),
            User::factory()->create(['role' => 'auditor', 'state_id' => State::factory()->create()->id]),
            User::factory()->facilityUser(null)->create(),
            User::factory()->facilityUser(Facility::factory()->create())->create(),
        ] as $user) {
            $this->assertSame([[], []], $this->visibleTo($user), $user->role ?? 'tetamu');
            $this->assertFalse(CertificateAccess::canOpenFiles($user, $this->sentB));
            $this->assertSame(0, CertificateAccess::pendingCount($user, 'NT'));
        }
    }

    public function test_pending_count_follows_whose_turn_it_is(): void
    {
        foreach (array_keys(TpcCertificateApplication::STATUSES) as $status) {
            TpcCertificateApplication::factory()->for($this->userA->facility)->withStatus($status)->create();
        }

        foreach ([[], ['printed_at' => now()], ['cancelled_on' => '2027-01-02']] as $state) {
            TpcCertificate::factory()->for($this->userA->facility)
                ->for(TpcCertificateApplication::factory()->for($this->userA->facility)->withStatus('selesai'), 'application')
                ->create($state);
        }

        $this->assertSame(4, CertificateAccess::pendingCount($this->userA, 'NT'), 'dua bayaran, satu pembetulan dan satu kad belum dicetak');
        $this->assertSame(3, CertificateAccess::pendingCount(User::factory()->unitTpc()->create(), 'NT'), 'dua semakan dan satu sijil untuk dijana');
        $this->assertSame(1, CertificateAccess::pendingCount(User::factory()->registrar()->create(), 'NT'));
        $this->assertSame(0, CertificateAccess::pendingCount(User::factory()->create(['role' => 'admin']), 'NT'));
        $this->assertSame(0, CertificateAccess::pendingCount($this->userA, 'RT'));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function certificateDays(): array
    {
        return [
            'sehari sebelum mula' => ['2026-12-14', 'belum_bermula', false],
            'hari mula' => ['2026-12-15', 'sah', false],
            'dua bulan sebelum tamat' => ['2027-10-14', 'sah', true],
            'hari akhir' => ['2027-12-14', 'sah', true],
            'sehari selepas tamat' => ['2027-12-15', 'tamat', false],
        ];
    }

    #[DataProvider('certificateDays')]
    public function test_certificate_status_by_date(string $today, string $status, bool $isExpiringSoon): void
    {
        $certificate = TpcCertificate::factory()->startingOn('2026-12-15')->create();
        $this->travelTo("{$today} 23:30:00");

        $this->assertSame('2027-12-14', $certificate->expires_on->toDateString());
        $this->assertSame($status, $certificate->status());
        $this->assertSame($isExpiringSoon, $certificate->isExpiringSoon());

        $certificate->cancelled_on = '2026-12-15';
        $this->assertSame('dibatalkan', $certificate->status());
        $this->assertFalse($certificate->isExpiringSoon());
    }

    public function test_facility_with_tpc_records_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $withQuota = Facility::factory()->privateHospital()->create();
        TpcQuota::factory()->for($withQuota)->create();

        foreach ([$this->userA->facility, $this->userB->facility, $withQuota] as $facility) {
            $this->assertFalse(Gate::forUser($admin)->allows('delete', $facility));
        }
    }

    /**
     * @return array{0: list<int>, 1: list<int>}
     */
    private function visibleTo(?User $user): array
    {
        return [
            CertificateAccess::applications(TpcCertificateApplication::query(), $user)->pluck('id')->all(),
            CertificateAccess::certificates(TpcCertificate::query(), $user)->pluck('id')->all(),
        ];
    }
}
