<?php

namespace Tests\Feature;

use App\Filament\Pages\Kelengkapan;
use App\Models\Nurse;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KelengkapanPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_staff_sees_completeness_summary_and_incomplete_nurses_first(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/kelengkapan')
            ->assertOk()
            ->assertSee('Dokumen & Pematuhan')
            ->assertSee('Jumlah Jururawat')
            ->assertSee('Tidak lengkap')
            ->assertSee('Farah Idris')
            ->assertSee('Mei Ling Tan')
            ->assertSee('Salinan Sijil Amalan Kejururawatan')
            ->assertSee('Buka Profil');
    }

    public function test_incomplete_filter_hides_complete_nurses(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $farah = Nurse::query()->where('staff_no', 'N004')->first();
        $meiLing = Nurse::query()->where('staff_no', 'N003')->first();
        $aina = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($admin)
            ->test(Kelengkapan::class)
            ->call('setStatus', 'tidak-lengkap')
            ->assertCanSeeTableRecords([$farah, $meiLing])
            ->assertCanNotSeeTableRecords([$aina]);
    }

    public function test_complete_filter_hides_incomplete_nurses(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $aina = Nurse::query()->where('staff_no', 'N001')->first();
        $farah = Nurse::query()->where('staff_no', 'N004')->first();

        Livewire::actingAs($admin)
            ->test(Kelengkapan::class)
            ->call('setStatus', 'lengkap')
            ->assertCanSeeTableRecords([$aina])
            ->assertCanNotSeeTableRecords([$farah]);
    }

    public function test_nurse_query_shows_only_the_selected_profile(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N004')->first();

        $this->actingAs($admin)
            ->get('/admin/kelengkapan?nurse='.$nurse->id)
            ->assertOk()
            ->assertSee('Farah Idris')
            ->assertDontSee('Aina Rahman');
    }

    public function test_matron_does_not_see_nurses_from_another_ward(): void
    {
        $matron = User::query()->where('email', 'matron@profiling.demo')->first();

        $this->actingAs($matron)
            ->get('/admin/kelengkapan')
            ->assertOk()
            ->assertSee('Aina Rahman')
            ->assertDontSee('Farah Idris');
    }
}
