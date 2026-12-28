<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Models\User;
use App\Support\Tpc\QuotaPeriods;
use App\Support\Tpc\QuotaWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * What an approved application does to the facility's quota once the letter is sent.
 */
class TpcQuotaPeriodsTest extends TestCase
{
    use RefreshDatabase;

    private Facility $hospital;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->hospital = Facility::factory()->privateHospital()->create();
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function newQuotaDates(): array
    {
        return [
            'surat dihantar seminggu kemudian' => ['2026-12-28', '2027-01-05', '2029-12-27'],
            'tahun lompat' => ['2028-02-29', '2028-02-29', '2031-02-28'],
        ];
    }

    #[DataProvider('newQuotaDates')]
    public function test_new_quota_runs_three_years_from_the_decision(string $decidedOn, string $sentOn, string $expiresOn): void
    {
        $application = $this->decided('NK', $decidedOn);

        $this->sendLetter($application, $sentOn);

        $this->assertPeriods([[$decidedOn, $expiresOn, 10, false]]);
        $this->assertSame($application->reference_no, TpcQuota::query()->value('letter_no'));
    }

    public function test_renewal_continues_from_the_end_of_the_running_quota(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['count' => 12, 'starts_on' => '2024-04-01', 'expires_on' => '2027-03-31']);

        $this->sendLetter($this->decided('RK', '2027-01-10'), '2027-01-12');

        $this->assertPeriods([
            ['2024-04-01', '2027-03-31', 12, false],
            ['2027-04-01', '2030-03-31', 10, false],
        ]);
    }

    public function test_renewal_decided_on_the_last_day_still_continues_from_it(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['starts_on' => '2024-01-11', 'expires_on' => '2027-01-10']);

        $this->sendLetter($this->decided('RK', '2027-01-10'), '2027-01-12');

        $this->assertPeriods([
            ['2024-01-11', '2027-01-10', 10, false],
            ['2027-01-11', '2030-01-10', 10, false],
        ]);
    }

    public function test_renewal_of_an_expired_quota_starts_at_the_decision(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['starts_on' => '2023-12-02', 'expires_on' => '2026-12-01']);

        $this->sendLetter($this->decided('RK', '2027-01-10'), '2027-01-12');

        $this->assertPeriods([
            ['2023-12-02', '2026-12-01', 10, false],
            ['2027-01-10', '2030-01-09', 10, false],
        ]);
    }

    public function test_addition_raises_the_count_and_keeps_the_expiry(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['count' => 10, 'starts_on' => '2026-01-01', 'expires_on' => '2028-12-31']);

        $this->sendLetter($this->decided('AK', '2027-01-10', ['approved_count' => 5]), '2027-01-12');

        $this->assertPeriods([['2026-01-01', '2028-12-31', 15, false]]);
    }

    public function test_addition_also_raises_a_renewed_period_that_has_not_started(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['count' => 10, 'starts_on' => '2024-04-01', 'expires_on' => '2027-03-31']);
        TpcQuota::factory()->for($this->hospital)->create(['count' => 8, 'starts_on' => '2027-04-01', 'expires_on' => '2030-03-31']);

        $this->sendLetter($this->decided('AK', '2027-01-10', ['approved_count' => 5]), '2027-01-12');

        $this->assertPeriods([
            ['2024-04-01', '2027-03-31', 15, false],
            ['2027-04-01', '2030-03-31', 13, false],
        ]);
    }

    public function test_addition_approved_on_the_last_day_applies_even_when_the_letter_is_sent_later(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['count' => 10, 'starts_on' => '2024-01-11', 'expires_on' => '2027-01-10']);

        $this->sendLetter($this->decided('AK', '2027-01-10', ['approved_count' => 5]), '2027-01-12');

        $this->assertPeriods([['2024-01-11', '2027-01-10', 15, false]]);
    }

    public function test_addition_to_an_older_quota_records_that_quota_with_the_new_total(): void
    {
        $application = $this->decided('AK', '2027-01-10', [
            'approved_count' => 5, 'legacy_letter_no' => 'KKM-88', 'legacy_count' => 10, 'legacy_expires_on' => '2027-06-30',
        ]);

        $this->sendLetter($application, '2027-01-12');

        $this->assertPeriods([[null, '2027-06-30', 15, true]]);
        $this->assertSame('KKM-88', TpcQuota::query()->value('letter_no'));
    }

    public function test_renewal_of_an_older_quota_records_both_periods(): void
    {
        $application = $this->decided('RK', '2027-01-10', [
            'legacy_letter_no' => 'KKM-88', 'legacy_count' => 6, 'legacy_expires_on' => '2027-06-30',
        ]);

        $this->sendLetter($application, '2027-01-12');

        $this->assertPeriods([
            [null, '2027-06-30', 6, true],
            ['2027-07-01', '2030-06-30', 10, false],
        ]);
    }

    public function test_rejection_changes_no_quota(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['count' => 10, 'starts_on' => '2026-01-01', 'expires_on' => '2028-12-31']);

        $this->sendLetter($this->decided('AK', '2027-01-10', decision: 'tidak_lulus'), '2027-01-12');

        $this->assertPeriods([['2026-01-01', '2028-12-31', 10, false]]);
    }

    public function test_preview_shows_the_period_without_saving_it(): void
    {
        TpcQuota::factory()->for($this->hospital)->create(['count' => 10, 'starts_on' => '2024-04-01', 'expires_on' => '2027-03-31']);

        $renewal = QuotaPeriods::preview($this->decided('RK', '2027-01-10'));
        $addition = QuotaPeriods::preview($this->decided('AK', '2027-01-10', ['approved_count' => 5]));

        $this->assertSame(['2027-04-01', '2030-03-31', 10], [$renewal->starts_on->toDateString(), $renewal->expires_on->toDateString(), $renewal->count]);
        $this->assertSame(['2027-03-31', 15], [$addition->expires_on->toDateString(), $addition->count]);
        $this->assertNull(QuotaPeriods::preview($this->decided('NK', '2027-01-10', decision: 'tidak_lulus')));
        $this->assertPeriods([['2024-04-01', '2027-03-31', 10, false]]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function decided(string $type, string $decidedOn, array $attributes = [], string $decision = 'lulus'): TpcQuotaApplication
    {
        return TpcQuotaApplication::factory()->for($this->hospital)->state(['type' => $type])->ready()->decided($decision)
            ->create(['decided_at' => "{$decidedOn} 16:30:00", ...$attributes]);
    }

    private function sendLetter(TpcQuotaApplication $application, string $on): void
    {
        $this->travelTo("{$on} 08:15:00");
        QuotaWorkflow::sendLetter(User::factory()->unitTpc()->create(), $application);
    }

    /**
     * @param  list<array{0: string|null, 1: string, 2: int, 3: bool}>  $expected
     */
    private function assertPeriods(array $expected): void
    {
        $actual = TpcQuota::query()->where('facility_id', $this->hospital->id)->orderBy('expires_on')->get()
            ->map(fn (TpcQuota $quota): array => [
                $quota->starts_on?->toDateString(), $quota->expires_on->toDateString(), $quota->count, $quota->is_legacy,
            ])
            ->all();

        $this->assertSame($expected, $actual);
    }
}
