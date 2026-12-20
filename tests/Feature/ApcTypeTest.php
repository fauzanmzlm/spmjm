<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApcTypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_sees_seeded_apc_types(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/apc-types')
            ->assertOk()
            ->assertSee('Jenis APC')
            ->assertSee('Jururawat Berdaftar')
            ->assertSee('Jururawat Masyarakat')
            ->assertSee('Penolong Jururawat')
            ->assertSee('Bidan');
    }

    public function test_nurse_cannot_open_apc_types(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin/apc-types')
            ->assertForbidden();
    }
}
