<?php

namespace Tests\Feature;

use App\Models\Establishment;
use App\Models\EstablishmentLine;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\State;
use App\Models\User;
use App\Support\EstablishmentStatistics;
use App\Support\NursingGradeCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EstablishmentStatisticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private State $kedah;

    private int $staffCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $this->kedah = State::query()->where('code', 'KDH')->firstOrFail();
    }

    public function test_every_catalogue_grade_fills_exactly_one_post_line(): void
    {
        $this->assertSame(
            count(NursingGradeCatalog::grades()),
            DB::table('establishment_line_grade')->distinct()->count('grade_id'),
        );
    }

    public function test_ahk2_counts_posts_filled_grades_and_vacancies_under_the_facility_sector(): void
    {
        $hospital = Facility::factory()->create(['state_id' => $this->kedah->id, 'sector' => 'perubatan']);
        $this->setPosts($hospital, 'U41', 6);
        $this->makeNurses($hospital, 'U9-POST', 3);
        $this->makeNurses($hospital, 'U9-PRE', 2);
        $this->makeNurses($hospital, 'U9-PRE', 1, status: 'tidak_aktif');

        $result = (new EstablishmentStatistics($this->admin, facilityId: $hospital->id))->ahk2();
        $line = $this->row($result, 'Jururawat U9 (U41)');
        $postReg = $this->row($result, 'Jururawat U9 (U41) Post-Reg');

        $this->assertSame(6, $line['J_perubatan']);
        $this->assertSame(5, $line['I_perubatan']);
        $this->assertSame(1, $line['K_perubatan']);
        $this->assertSame(1, $line['K_jumlah']);
        $this->assertSame(0, $line['J_kesihatan_awam']);
        $this->assertSame(3, $postReg['I_perubatan']);
        $this->assertNull($postReg['J_perubatan']);
    }

    public function test_ahk3_rolls_clinics_up_into_their_pkd(): void
    {
        $pkd = Facility::factory()->pkd()->create(['state_id' => $this->kedah->id]);
        $clinic = Facility::factory()->clinicUnder($pkd)->create();
        $this->setPosts($pkd, 'JM-U3', 4);
        $this->makeNurses($clinic, 'U3', 1, scheme: 'JURURAWAT_MASYARAKAT');
        $this->makeNurses($clinic, 'U5', 1);

        $result = (new EstablishmentStatistics($this->admin, facilityId: $pkd->id))->ahk3();
        $labels = collect($result['groups'])->flatMap(fn (array $group): array => array_column($group['rows'], 'label'))->all();
        $cells = $this->row($result, $pkd->name);

        $this->assertSame([$pkd->name], $labels);
        $this->assertSame(4, $cells['jm_J']);
        $this->assertSame(1, $cells['jm_I']);
        $this->assertSame(3, $cells['jm_K']);
        $this->assertSame(1, $cells['jururawat_I']);
        $this->assertSame(0, $cells['kontrak_I']);
        $this->assertSame(2, $cells['jumlah_K']);
    }

    public function test_ahk4_subtracts_every_grade_holding_u41_posts(): void
    {
        $hospital = Facility::factory()->create(['state_id' => $this->kedah->id]);
        $this->setPosts($hospital, 'U41', 6);
        $this->setPosts($hospital, 'U42', 2);
        $this->makeNurses($hospital, 'U9-POST', 3);
        $this->makeNurses($hospital, 'U9-PRE', 1);
        $this->makeNurses($hospital, 'U10-FLEKSI', 1);
        $this->makeNurses($hospital, 'U9-U42', 1);

        $cells = $this->row((new EstablishmentStatistics($this->admin, facilityId: $hospital->id))->ahk4(), $hospital->name);

        $this->assertSame(8, $cells['J_jumlah']);
        $this->assertSame(6, $cells['I_jumlah']);
        $this->assertSame(1, $cells['K_U41']);
        $this->assertSame(1, $cells['K_U42']);
        $this->assertSame(2, $cells['K_jumlah']);
    }

    public function test_state_user_only_sees_posts_in_their_state_and_matrons_see_none(): void
    {
        $nationalPosts = (int) Establishment::query()->sum('posts');
        $this->setPosts(Facility::factory()->create(['state_id' => $this->kedah->id]), 'U41', 6);
        $kedahHr = User::query()->where('email', 'hr.kedah@profiling.demo')->firstOrFail();
        $matron = User::query()->where('email', 'matron@profiling.demo')->firstOrFail();

        $this->assertGreaterThan(0, $nationalPosts);
        $this->assertSame(6, (new EstablishmentStatistics($kedahHr))->summary()['posts']);
        $this->assertSame($nationalPosts + 6, (new EstablishmentStatistics($this->admin))->summary()['posts']);
        $this->assertSame(0, (new EstablishmentStatistics($matron))->summary()['posts']);
    }

    public function test_nurses_without_a_facility_are_reported_as_unmapped(): void
    {
        $this->makeNurses(null, 'U5', 2);

        $this->assertSame(2, (new EstablishmentStatistics($this->admin))->summary()['unmapped']);
    }

    /**
     * @param  array{groups: list<array{rows: list<array{label: string, cells: array<string, int|null>}>}>}  $result
     * @return array<string, int|null>
     */
    private function row(array $result, string $label): array
    {
        foreach ($result['groups'] as $group) {
            foreach ($group['rows'] as $row) {
                if ($row['label'] === $label) {
                    return $row['cells'];
                }
            }
        }

        $this->fail("Baris {$label} tiada dalam jadual.");
    }

    private function setPosts(Facility $facility, string $lineCode, int $posts): void
    {
        Establishment::query()->create([
            'facility_id' => $facility->id,
            'establishment_line_id' => EstablishmentLine::query()->where('code', $lineCode)->value('id'),
            'posts' => $posts,
        ]);
    }

    private function makeNurses(?Facility $facility, string $gradeCode, int $count, string $scheme = 'JURURAWAT', string $status = 'aktif'): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->staffCounter++;

            Nurse::query()->create([
                'staff_no' => 'P'.str_pad((string) $this->staffCounter, 4, '0', STR_PAD_LEFT),
                'name' => "Jururawat {$this->staffCounter}",
                'gender' => 'Perempuan',
                'grade_id' => NursingGradeCatalog::grade($scheme, $gradeCode)->id,
                'facility_id' => $facility?->id,
                'current_status' => $status,
            ]);
        }
    }
}
