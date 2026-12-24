<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Nurse;
use App\Models\User;
use App\Support\StatisticsDataQuality;
use Database\Seeders\StatisticsDataQualitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatisticsDataQualitySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_active_nurses_for_every_quality_issue(): void
    {
        $this->travelTo('2026-12-24');
        $this->seed();
        $this->seed(StatisticsDataQualitySeeder::class);

        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $summary = StatisticsDataQuality::summary($admin);
        $issuesByStaffNo = Nurse::query()
            ->whereIn('staff_no', ['QD001', 'QD002', 'QD003', 'QD004', 'QD005', 'QD006', 'QD007', 'QD008', 'QD009', 'QD010'])
            ->get()
            ->mapWithKeys(fn (Nurse $nurse): array => [
                $nurse->staff_no => StatisticsDataQuality::issuesFor([$nurse->id])[$nurse->id],
            ]);

        $this->assertSame(15, $summary['active']);
        $this->assertSame(9, $summary['with_issues']);
        $this->assertSame(2, $summary['issues']['tiada_gred']);
        $this->assertSame(1, $summary['issues']['tiada_fasiliti']);
        $this->assertSame(1, $summary['issues']['fasiliti_tidak_lengkap']);
        $this->assertSame(3, $summary['issues']['tiada_jantina']);
        $this->assertSame(2, $summary['issues']['tiada_bangsa']);
        $this->assertSame(1, $summary['issues']['tiada_tarikh_lahir']);
        $this->assertSame(1, $summary['issues']['melepasi_umur_bersara']);
        $this->assertSame(['tiada_gred'], $issuesByStaffNo['QD001']);
        $this->assertSame(['tiada_fasiliti'], $issuesByStaffNo['QD002']);
        $this->assertSame(['fasiliti_tidak_lengkap'], $issuesByStaffNo['QD003']);
        $this->assertSame(['tiada_jantina'], $issuesByStaffNo['QD004']);
        $this->assertSame(['tiada_jantina'], $issuesByStaffNo['QD005']);
        $this->assertSame(['tiada_bangsa'], $issuesByStaffNo['QD006']);
        $this->assertSame(['tiada_tarikh_lahir'], $issuesByStaffNo['QD007']);
        $this->assertSame(['melepasi_umur_bersara'], $issuesByStaffNo['QD008']);
        $this->assertSame(['tiada_gred', 'tiada_jantina', 'tiada_bangsa'], $issuesByStaffNo['QD009']);
        $this->assertSame('tidak_aktif', Nurse::query()->where('staff_no', 'QD010')->value('current_status'));
        $this->assertSame(4, Facility::query()->whereIn('code', ['QD-NEG', 'QD-JEN', 'QD-SEK', 'QD-ALL'])->count());
        $this->assertDatabaseHas('facilities', ['code' => 'QD-NEG', 'state_id' => null]);
        $this->assertDatabaseHas('facilities', ['code' => 'QD-JEN', 'type' => null]);
        $this->assertDatabaseHas('facilities', ['code' => 'QD-SEK', 'sector' => null]);
        $this->assertDatabaseHas('facilities', ['code' => 'QD-ALL', 'state_id' => null, 'type' => null, 'sector' => null]);
        $this->assertSame('Hafizah Ismail', Nurse::query()->where('staff_no', 'QD001')->value('name'));
        $this->assertSame('Klinik Kesihatan Merbok', Facility::query()->where('code', 'QD-NEG')->value('name'));
        $this->assertSame('Hospital Jelebu', Facility::query()->where('code', 'QD-JEN')->value('name'));
        $this->assertSame('Hospital Banting', Facility::query()->where('code', 'QD-SEK')->value('name'));
        $this->assertSame('Klinik Desa Labu', Facility::query()->where('code', 'QD-ALL')->value('name'));

        $issueWords = ['Tiada', 'Demo', 'Kosong', 'Bersara', 'Pelbagai', 'Lengkap', 'Kawalan'];
        $seededNames = Nurse::query()->where('staff_no', 'like', 'QD%')->pluck('name')
            ->merge(Facility::query()->where('code', 'like', 'QD-%')->pluck('name'));

        foreach ($seededNames as $name) {
            foreach ($issueWords as $issueWord) {
                $this->assertStringNotContainsString($issueWord, $name);
            }
        }
    }

    public function test_seeder_can_run_twice_without_duplicating_demo_rows(): void
    {
        $this->seed();
        $this->seed(StatisticsDataQualitySeeder::class);
        $this->seed(StatisticsDataQualitySeeder::class);

        $this->assertSame(10, Nurse::query()->where('staff_no', 'like', 'QD%')->count());
        $this->assertSame(4, Facility::query()->where('code', 'like', 'QD-%')->count());
    }
}
