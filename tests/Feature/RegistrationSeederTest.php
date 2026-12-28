<?php

namespace Tests\Feature;

use App\Models\NurseLicense;
use App\Models\RegistrationApplication;
use App\Models\User;
use App\Support\Registration\ApplicationKind;
use App\Support\Registration\RegistrationAccess;
use Database\Seeders\RegistrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RegistrationSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    #[TestWith(['2027-01-04 09:00'])]
    #[TestWith(['2027-06-15 09:00'])]
    #[TestWith(['2027-12-28 09:00'])]
    public function test_demo_data_covers_the_main_states_all_year_and_can_run_twice(string $today): void
    {
        $this->travelTo($today);
        $this->seed();
        $this->assertSame(0, RegistrationApplication::query()->count());

        foreach (range(1, 2) as $run) {
            $this->seed(RegistrationSeeder::class);
        }

        $this->assertSame([
            'NA' => ['menunggu_semakan', 'tidak_lengkap', 'menunggu_bayaran', 'menunggu_kelulusan', 'selesai', 'ditolak'],
            'NR' => ['menunggu_semakan', 'menunggu_bayaran', 'menunggu_kelulusan', 'selesai'],
        ], RegistrationApplication::query()->orderBy('id')->get()->groupBy('kind')->map->pluck('status')->toArray());
        $this->assertTrue(now()->isSameDay($today));

        foreach (RegistrationApplication::query()->get() as $application) {
            Storage::disk('local')->assertExists(array_merge(...array_values($application->attachments)));
        }

        $issued = NurseLicense::query()->whereNotNull('registration_application_id')->get();
        $this->assertCount(2, $issued);
        Storage::disk('local')->assertExists($issued->pluck('document_path')->all());
    }

    public function test_every_part_of_the_workflow_has_an_account_with_work_waiting(): void
    {
        $this->travelTo('2027-06-15 09:00');
        $this->seed();
        $this->seed(RegistrationSeeder::class);

        $waiting = fn (string $email, string $kind): int => RegistrationAccess::pendingCount(User::query()->where('email', $email)->sole(), $kind);

        $this->assertSame(
            [1, 1, 1, 1],
            [$waiting('matron@profiling.demo', 'NA'), $waiting('unit.apc@profiling.demo', 'NR'), $waiting('pendaftar@profiling.demo', 'NA'), $waiting('pendaftar@profiling.demo', 'NR')],
        );
        $this->assertNull(ApplicationKind::for('NA')->block(User::query()->where('email', 'jururawat@profiling.demo')->sole()->nurse));
    }

    public function test_the_apc_unit_account_is_made_without_the_demo_applications(): void
    {
        $this->seed();

        $unitApc = User::query()->where('email', 'unit.apc@profiling.demo')->sole();
        $this->assertSame(['unit_apc', true], [$unitApc->role, $unitApc->hasRole('unit_apc')]);
    }
}
