<?php

namespace Tests\Feature;

use App\Filament\Resources\Grades\Pages\ListGrades;
use App\Models\Grade;
use App\Models\Nurse;
use App\Models\ServiceScheme;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceSchemeGradeCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_sees_service_scheme_and_grade_menus_with_ssm_and_sspa_codes(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Skim Perkhidmatan')
            ->assertSee('Gred');

        $this->actingAs($admin)
            ->get('/admin/service-schemes')
            ->assertOk()
            ->assertSee('Jururawat')
            ->assertSee('Jururawat Kontrak')
            ->assertSee('Jururawat Masyarakat')
            ->assertSee('Penolong Jururawat')
            ->assertSee('Bidan Terlatih')
            ->assertSee('PPP')
            ->assertSee('JSPS');

        $this->actingAs($admin)
            ->get('/admin/grades')
            ->assertOk()
            ->assertSee('Kod SSM')
            ->assertSee('Kod SSPA')
            ->assertSee('Pengarah')
            ->assertSee('JUSA C');

        Livewire::actingAs($admin)
            ->test(ListGrades::class)
            ->searchTable('U5 (U29)')
            ->assertSee('Jururawat U5 (U29)')
            ->assertSee('U29')
            ->assertSee('U5');

        $this->assertSame(7, ServiceScheme::query()->count());
        $this->assertSame(35, Grade::query()->count());
        $this->assertDatabaseHas('grades', [
            'code' => 'U5',
            'ssm_code' => 'U29',
            'sspa_code' => 'U5',
            'name' => 'Jururawat U5 (U29)',
        ]);
        $this->assertDatabaseHas('grades', [
            'code' => 'U1',
            'ssm_code' => 'U19',
            'sspa_code' => 'U1',
            'name' => 'Jururawat Masyarakat U1 (U19)',
        ]);
    }

    public function test_nurse_cannot_open_service_scheme_or_grade_lists(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin/service-schemes')
            ->assertForbidden();

        $this->actingAs($nurse)
            ->get('/admin/grades')
            ->assertForbidden();
    }

    public function test_demo_nurses_keep_matching_ssm_grades_after_catalog_seed(): void
    {
        $aina = Nurse::query()->where('staff_no', 'N001')->first();
        $siti = Nurse::query()->where('staff_no', 'N002')->first();
        $kumar = Nurse::query()->where('staff_no', 'N005')->first();

        $this->assertSame('U29', $aina->grade?->ssm_code);
        $this->assertSame('U5', $aina->grade?->sspa_code);
        $this->assertSame('Jururawat U5 (U29)', $aina->grade?->name);

        $this->assertSame('U32', $siti->grade?->ssm_code);
        $this->assertSame('U6', $siti->grade?->sspa_code);
        $this->assertSame('Jururawat U6 (U32)', $siti->grade?->name);

        $this->assertSame('U36', $kumar->grade?->ssm_code);
        $this->assertSame('U7', $kumar->grade?->sspa_code);
        $this->assertSame('Jururawat U7 (U36)', $kumar->grade?->name);
    }
}
