<?php

namespace Tests\Feature;

use App\Filament\Resources\QualificationLevels\Pages\ListQualificationLevels;
use App\Models\Nurse;
use App\Models\NurseQualification;
use App\Models\QualificationLevel;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QualificationLevelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_sees_seeded_qualification_levels_in_screenshot_order(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/qualification-levels')
            ->assertOk()
            ->assertSee('Tahap Kelayakan')
            ->assertSee('SIJIL')
            ->assertSee('DIPLOMA')
            ->assertSee('DIPLOMA LANJUTAN')
            ->assertSee('SARJANA MUDA')
            ->assertSee('SARJANA')
            ->assertSee('PHD')
            ->assertSee('POS BASIK');

        $this->assertSame(
            ['SIJIL', 'DIPLOMA', 'DIPLOMA LANJUTAN', 'SARJANA MUDA', 'SARJANA', 'PHD', 'POS BASIK'],
            QualificationLevel::query()->orderBy('sort_order')->pluck('name')->all(),
        );

        Livewire::actingAs($admin)
            ->test(ListQualificationLevels::class)
            ->assertSee('DIPLOMA LANJUTAN')
            ->searchTable('POS BASIK')
            ->assertSee('POS BASIK');
    }

    public function test_seeded_post_basic_records_appear_as_ikhtisas_pos_basik(): void
    {
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $qualification = NurseQualification::query()
            ->where('nurse_id', $nurse->id)
            ->where('kind', NurseQualification::KIND_IKHTISAS)
            ->first();

        $this->assertNotNull($qualification);
        $this->assertSame('POS BASIK', $qualification->name);
        $this->assertSame('Penjagaan Rapi', $qualification->field);
        $this->assertSame(
            QualificationLevel::query()->where('code', 'POS_BASIK')->value('id'),
            $qualification->qualification_level_id,
        );
        $this->assertSame(0, NurseQualification::query()->where('kind', NurseQualification::KIND_POS_BASIK)->count());
    }

    public function test_hr_can_open_qualification_level_list(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        $this->actingAs($hr)
            ->get('/admin/qualification-levels')
            ->assertOk()
            ->assertSee('Tahap Kelayakan')
            ->assertSee('SARJANA MUDA');
    }

    public function test_nurse_cannot_open_qualification_level_list(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin/qualification-levels')
            ->assertForbidden();
    }

    #[DataProvider('qualificationLevelPolicyMatrix')]
    public function test_qualification_level_policy_matches_role_permissions(string $email, bool $canManage): void
    {
        $user = User::query()->where('email', $email)->first();
        $level = QualificationLevel::query()->where('code', 'SIJIL')->first();

        $this->assertSame($canManage, $user->can('viewAny', QualificationLevel::class));
        $this->assertSame($canManage, $user->can('create', QualificationLevel::class));
        $this->assertSame($canManage, $user->can('update', $level));
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function qualificationLevelPolicyMatrix(): array
    {
        return [
            'hr' => ['hr@profiling.demo', true],
            'admin' => ['admin@profiling.demo', true],
            'auditor' => ['auditor@profiling.demo', false],
            'matron' => ['matron@profiling.demo', false],
            'nurse' => ['jururawat@profiling.demo', false],
        ];
    }
}
