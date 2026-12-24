<?php

namespace Tests\Feature;

use App\Filament\Resources\Nurses\Pages\ListNurses;
use App\Models\Nurse;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NurseListingTableTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_nurse_listing_shows_row_numbers_in_default_name_order(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurses = Nurse::query()->orderBy('name')->get();

        Livewire::actingAs($admin)
            ->test(ListNurses::class)
            ->assertSee('Bil.')
            ->assertCanSeeTableRecords($nurses, inOrder: true)
            ->assertSeeHtmlInOrder([
                'fi-ta-text-item fi-size-sm">1</div>',
                'Aina Rahman',
                'fi-ta-text-item fi-size-sm">2</div>',
                'Farah Idris',
                'fi-ta-text-item fi-size-sm">3</div>',
                'Kumar A/L Devi',
                'fi-ta-text-item fi-size-sm">4</div>',
                'Mei Ling Tan',
                'fi-ta-text-item fi-size-sm">5</div>',
                'Nurul Huda',
                'fi-ta-text-item fi-size-sm">6</div>',
                'Siti Aminah',
            ]);
    }

    public function test_sorting_nurses_by_name_descending_reorders_records_and_row_numbers(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurses = Nurse::query()->orderByDesc('name')->get();

        Livewire::actingAs($admin)
            ->test(ListNurses::class)
            ->sortTable('name', 'desc')
            ->assertCanSeeTableRecords($nurses, inOrder: true)
            ->assertSeeHtmlInOrder([
                'fi-ta-text-item fi-size-sm">1</div>',
                'Siti Aminah',
                'fi-ta-text-item fi-size-sm">2</div>',
                'Nurul Huda',
                'fi-ta-text-item fi-size-sm">3</div>',
                'Mei Ling Tan',
                'fi-ta-text-item fi-size-sm">4</div>',
                'Kumar A/L Devi',
                'fi-ta-text-item fi-size-sm">5</div>',
                'Farah Idris',
                'fi-ta-text-item fi-size-sm">6</div>',
                'Aina Rahman',
            ]);
    }

    public function test_sorting_nurses_by_grade_name_orders_jawatan_gred(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurses = Nurse::query()
            ->join('grades', 'grades.id', '=', 'nurses.grade_id')
            ->orderBy('grades.name')
            ->orderBy('nurses.name')
            ->select('nurses.*')
            ->get();

        Livewire::actingAs($admin)
            ->test(ListNurses::class)
            ->sortTable('grade.name')
            ->assertCanSeeTableRecords($nurses, inOrder: true)
            ->assertSeeHtmlInOrder([
                'Aina Rahman',
                'Farah Idris',
                'Mei Ling Tan',
                'Nurul Huda',
                'Siti Aminah',
                'Kumar A/L Devi',
            ]);
    }

    public function test_nurse_listing_keeps_view_and_export_without_create_or_import(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        Livewire::actingAs($admin)
            ->test(ListNurses::class)
            ->assertSee('Lihat')
            ->assertSee('Eksport')
            ->assertDontSee('Daftar Jururawat')
            ->assertDontSee('Import');
    }

    public function test_create_nurse_and_approval_request_pages_are_gone(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin/jururawat/create')
            ->assertNotFound();

        $this->actingAs($admin)
            ->get('/admin/approval-requests')
            ->assertNotFound();
    }
}
