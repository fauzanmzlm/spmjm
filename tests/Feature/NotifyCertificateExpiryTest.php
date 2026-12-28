<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\User;
use Closure;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NotifyCertificateExpiryTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    private TpcNurse $nurse;

    private User $applicant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-15 08:00:00');
        $this->hospital = Facility::factory()->privateHospital()->create();
        $this->nurse = TpcNurse::factory()->create(['name' => 'Maria Santos', 'tpc_no' => 'T2468']);
        $this->applicant = User::factory()->facilityUser($this->hospital)->create();
    }

    public function test_facility_is_reminded_once_two_months_before_a_certificate_ends(): void
    {
        $others = [
            User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create(),
            User::factory()->facilityUser($this->hospital)->create(['is_active' => false]),
            User::factory()->unitTpc()->create(),
        ];
        $certificate = $this->certificateUntil('2027-03-15');

        $this->remind();
        $this->travelTo('2027-01-16 08:00:00');
        $this->remind();

        $notification = $this->applicant->notifications()->sole()->data;
        $this->assertSame('Sijil TPC akan tamat', $notification['title']);
        $this->assertSame('T2468 · Maria Santos: tamat pada 15/03/2027. Mohon pembaharuan sebelum tarikh itu.', $notification['body']);
        $this->assertSame('/admin/sijil-tpc', $notification['actions'][0]['url']);
        $this->assertSame('2027-01-15 08:00:00', $certificate->fresh()->reminded_at->toDateTimeString());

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
        $this->certificateUntil($expiresOn);

        $this->remind();

        $this->assertSame($expected, $this->applicant->notifications()->count());
    }

    /**
     * @return array<string, array{0: Closure(self, TpcCertificate): mixed}>
     */
    public static function needless(): array
    {
        return [
            'sudah diperbaharui' => [fn (self $test) => TpcCertificate::factory()
                ->for($test->nurse, 'nurse')->for($test->hospital)->startingOn('2027-03-02')->create()],
            'pembaharuan sedang berjalan' => [fn (self $test) => TpcCertificateApplication::factory()
                ->for($test->hospital)->renewal($test->nurse)->withStatus('menunggu_semakan')->create()],
            'dibatalkan' => [fn (self $test, TpcCertificate $certificate) => $certificate->update(['cancelled_on' => '2027-01-10'])],
        ];
    }

    #[DataProvider('needless')]
    public function test_certificate_that_needs_no_action_is_not_mentioned(Closure $arrange): void
    {
        $arrange($this, $this->certificateUntil('2027-03-01'));

        $this->remind();

        $this->assertSame(0, $this->applicant->notifications()->count());
    }

    public function test_facility_is_reminded_when_its_renewal_was_closed(): void
    {
        $this->certificateUntil('2027-03-01');
        $renewal = TpcCertificateApplication::factory()->for($this->hospital)->renewal($this->nurse)->withStatus('menunggu_semakan')->create();
        $this->remind();
        $this->assertSame(0, $this->applicant->notifications()->count());

        $renewal->update(['status' => 'ditutup']);
        $this->remind();
        $this->assertSame(1, $this->applicant->notifications()->count());
    }

    public function test_draft_renewal_still_needs_a_reminder(): void
    {
        $this->certificateUntil('2027-03-01');
        TpcCertificateApplication::factory()->for($this->hospital)->renewal($this->nurse)->create();

        $this->remind();

        $this->assertSame(1, $this->applicant->notifications()->count());
    }

    public function test_reminder_waits_until_the_facility_has_an_account(): void
    {
        $this->applicant->update(['is_active' => false]);
        $certificate = $this->certificateUntil('2027-03-01');

        $this->remind();
        $this->assertNull($certificate->fresh()->reminded_at);

        $this->applicant->update(['is_active' => true]);
        $this->remind();
        $this->assertSame(1, $this->applicant->notifications()->count());
    }

    public function test_reminder_runs_every_day(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'tpc:notify-certificate-expiry'));

        $this->assertSame(['0 0 * * *', true, true], [$event?->expression, $event?->withoutOverlapping, $event?->onOneServer]);
    }

    private function certificateUntil(string $expiresOn): TpcCertificate
    {
        return TpcCertificate::factory()->for($this->nurse, 'nurse')->for($this->hospital)->create([
            'starts_on' => '2026-01-01', 'issued_on' => '2026-01-01', 'expires_on' => $expiresOn,
        ]);
    }

    private function remind(): void
    {
        $this->artisan('tpc:notify-certificate-expiry')->assertSuccessful();
    }
}
