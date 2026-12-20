<?php

namespace Tests\Feature;

use App\Models\TrainingTranscriptItem;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingTranscriptItemMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_sees_latihan_transkrip_menu_and_seeded_catalog(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Latihan Transkrip')
            ->assertSee('Jenis Latihan');

        $this->actingAs($admin)
            ->get('/admin/training-transcript-items')
            ->assertOk()
            ->assertSee('Latihan Transkrip')
            ->assertSee('HS-Anatomy, Physiology & Biochemistry')
            ->assertSee('Bil.')
            ->assertSee('Masa LJM');
    }

    public function test_nurse_cannot_open_latihan_transkrip_list(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin/training-transcript-items')
            ->assertForbidden();
    }

    public function test_admin_can_open_latihan_transkrip_edit_form(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $item = TrainingTranscriptItem::query()->where('sort_order', 1)->first();

        $this->actingAs($admin)
            ->get('/admin/training-transcript-items/'.$item->id.'/edit')
            ->assertOk()
            ->assertSee('HS-Anatomy, Physiology & Biochemistry')
            ->assertSee('Kumpulan');
    }
}
