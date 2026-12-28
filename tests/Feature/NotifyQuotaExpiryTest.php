<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NotifyQuotaExpiryTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    private User $applicant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-15 08:00:00');
        $this->hospital = Facility::factory()->privateHospital()->create();
        $this->applicant = User::factory()->facilityUser($this->hospital)->create();
    }

    public function test_facility_is_reminded_once_two_months_before_its_quota_ends(): void
    {
        $others = [
            User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create(),
            User::factory()->facilityUser($this->hospital)->create(['is_active' => false]),
            User::factory()->unitTpc()->create(),
        ];
        $quota = TpcQuota::factory()->for($this->hospital)->expiringOn('2027-03-15')->create(['count' => 10]);

        $this->artisan('tpc:notify-quota-expiry')->assertSuccessful();
        $this->travelTo('2027-01-16 08:00:00');
        $this->artisan('tpc:notify-quota-expiry')->assertSuccessful();

        $notification = $this->applicant->notifications()->sole()->data;
        $this->assertSame('Kuota JTWA akan tamat', $notification['title']);
        $this->assertSame('Kuota 10 orang tamat pada 15/03/2027. Mohon pembaharuan sebelum tarikh itu.', $notification['body']);
        $this->assertSame('/admin/kuota-jtwa?jenis=RK', $notification['actions'][0]['url']);
        $this->assertSame('2027-01-15 08:00:00', $quota->fresh()->reminded_at->toDateTimeString());

        foreach ($others as $user) {
            $this->assertSame(0, $user->notifications()->count());
        }
    }

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public static function expiryDates(): array
    {
        return [
            'lebih dua bulan' => ['2027-03-16', 0],
            'jadual terlepas' => ['2027-02-20', 1],
            'tamat hari ini' => ['2027-01-15', 1],
            'sudah tamat' => ['2027-01-14', 0],
        ];
    }

    #[DataProvider('expiryDates')]
    public function test_reminder_depends_on_the_days_left(string $expiresOn, int $expected): void
    {
        TpcQuota::factory()->for($this->hospital)->expiringOn($expiresOn)->create();

        $this->artisan('tpc:notify-quota-expiry')->assertSuccessful();

        $this->assertSame($expected, $this->applicant->notifications()->count());
    }

    public function test_renewed_quota_needs_no_reminder(): void
    {
        TpcQuota::factory()->for($this->hospital)->expiringOn('2027-03-01')->create();
        TpcQuota::factory()->for($this->hospital)->expiringOn('2030-03-01')->create();

        $this->artisan('tpc:notify-quota-expiry')->assertSuccessful();

        $this->assertSame(0, $this->applicant->notifications()->count());
    }

    public function test_reminder_waits_until_the_facility_has_an_account(): void
    {
        $this->applicant->update(['is_active' => false]);
        $quota = TpcQuota::factory()->for($this->hospital)->expiringOn('2027-03-01')->create();

        $this->artisan('tpc:notify-quota-expiry')->assertSuccessful();
        $this->assertNull($quota->fresh()->reminded_at);

        $this->applicant->update(['is_active' => true]);
        $this->artisan('tpc:notify-quota-expiry')->assertSuccessful();
        $this->assertSame(1, $this->applicant->notifications()->count());
    }

    public function test_reminder_runs_every_day(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'tpc:notify-quota-expiry'));

        $this->assertSame(['0 0 * * *', true, true], [$event?->expression, $event?->withoutOverlapping, $event?->onOneServer]);
    }

    public function test_reminder_waits_while_a_renewal_is_being_processed(): void
    {
        TpcQuota::factory()->for($this->hospital)->expiringOn('2027-03-01')->create();
        $renewal = TpcQuotaApplication::factory()->for($this->hospital)->renewal()->ready()->inReview()->create();

        $this->artisan('tpc:notify-quota-expiry')->assertSuccessful();
        $this->assertSame(0, $this->applicant->notifications()->count());

        // Turned down, so the facility has to apply again before the quota ends.
        $renewal->update(['status' => 'selesai', 'decision' => 'tidak_lulus']);
        $this->artisan('tpc:notify-quota-expiry')->assertSuccessful();
        $this->assertSame(1, $this->applicant->notifications()->count());
    }
}
