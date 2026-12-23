<?php

namespace Tests\Feature;

use App\Models\IptType;
use App\Models\StudyMode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IptTypeLookupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_seeder_creates_ipt_types_and_study_modes_with_fixed_ids(): void
    {
        $this->assertSame(1, IptType::query()->where('code', 'IPTA')->first()?->id);
        $this->assertSame('IPTA', IptType::query()->whereKey(1)->value('name'));
        $this->assertSame(2, IptType::query()->where('code', 'IPTS')->first()?->id);
        $this->assertSame('IPTS', IptType::query()->whereKey(2)->value('name'));

        $this->assertSame(1, StudyMode::query()->where('code', 'SEPENUH_MASA')->first()?->id);
        $this->assertSame('SEPENUH MASA', StudyMode::query()->whereKey(1)->value('name'));
        $this->assertSame(2, StudyMode::query()->where('code', 'PJJ')->first()?->id);
        $this->assertSame('PJJ', StudyMode::query()->whereKey(2)->value('name'));
    }

    public function test_admin_sees_jenis_ipt_and_mode_pengajian_menus_and_seeded_rows(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Jenis IPT')
            ->assertSee('Mode Pengajian');

        $this->actingAs($admin)
            ->get('/admin/ipt-types')
            ->assertOk()
            ->assertSee('IPTA')
            ->assertSee('IPTS');

        $this->actingAs($admin)
            ->get('/admin/study-modes')
            ->assertOk()
            ->assertSee('SEPENUH MASA')
            ->assertSee('PJJ');
    }

    public function test_nurse_cannot_open_jenis_ipt_or_mode_pengajian_maintenance(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->firstOrFail();

        $this->actingAs($nurse)
            ->get('/admin/ipt-types')
            ->assertForbidden();

        $this->actingAs($nurse)
            ->get('/admin/study-modes')
            ->assertForbidden();
    }
}
