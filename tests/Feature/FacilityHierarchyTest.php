<?php

namespace Tests\Feature;

use App\Filament\Resources\Facilities\Pages\CreateFacility;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Facility;
use App\Models\State;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FacilityHierarchyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_creates_a_clinic_under_a_pkd_with_state_and_sector(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $kedah = State::query()->where('code', 'KDH')->firstOrFail();
        $pkd = Facility::query()->where('code', 'PKDKS')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(CreateFacility::class)
            ->fillForm([
                'code' => 'KKKK',
                'name' => 'Klinik Kesihatan Kuala Kedah',
                'state_id' => $kedah->id,
                'type' => 'klinik_kesihatan',
                'sector' => 'kesihatan_awam',
                'parent_id' => $pkd->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $clinic = Facility::query()->where('code', 'KKKK')->firstOrFail();
        $this->assertSame($kedah->id, $clinic->state_id);
        $this->assertSame('kesihatan_awam', $clinic->sector);
        $this->assertSame($pkd->id, $clinic->parent_id);
        $this->assertContains($clinic->id, Facility::selfAndDescendantIds($pkd->id));
    }

    public function test_facility_form_requires_state_type_and_sector(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(CreateFacility::class)
            ->fillForm(['code' => 'X1', 'name' => 'Fasiliti Tanpa Hierarki'])
            ->call('create')
            ->assertHasFormErrors(['state_id' => 'required', 'type' => 'required', 'sector' => 'required']);
    }

    public function test_admin_limits_a_user_to_one_state(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->firstOrFail();
        $kedah = State::query()->where('code', 'KDH')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $auditor->getRouteKey()])
            ->fillForm(['state_id' => $kedah->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $auditor->refresh();
        $this->assertSame('negeri', $auditor->regionLevel());
        $this->assertSame('JKN: Kedah', $auditor->regionLabel());
    }
}
