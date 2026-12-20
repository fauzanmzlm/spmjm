<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\User;
use App\Support\AccessScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegionAccessScopeTest extends TestCase
{
    use RefreshDatabase;

    private Facility $kedahHospital;

    private Nurse $kedahNurse;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->kedahHospital = Facility::query()->where('code', 'HSB')->firstOrFail();
        $this->kedahNurse = $this->makeNurse('K001', 'Zaitun Kedah', $this->kedahHospital);
    }

    public function test_state_scoped_hr_lists_only_nurses_in_their_state(): void
    {
        $this->actingAs($this->kedahHr())
            ->get('/admin/jururawat')
            ->assertOk()
            ->assertSee('Zaitun Kedah')
            ->assertDontSee('Aina Rahman');
    }

    public function test_state_scoped_hr_cannot_open_a_nurse_from_another_state(): void
    {
        $klNurse = Nurse::query()->where('staff_no', 'N001')->firstOrFail();

        $response = $this->actingAs($this->kedahHr())->get('/admin/jururawat/'.$klNurse->id);

        $this->assertContains($response->status(), [403, 404]);
    }

    public function test_national_hr_still_sees_nurses_from_every_state(): void
    {
        $nationalHr = User::query()->where('email', 'hr@profiling.demo')->firstOrFail();

        $this->actingAs($nationalHr)
            ->get('/admin/jururawat')
            ->assertOk()
            ->assertSee('Zaitun Kedah')
            ->assertSee('Aina Rahman');
    }

    public function test_facility_scope_includes_clinics_under_the_pkd_but_not_other_facilities(): void
    {
        $pkd = Facility::query()->where('code', 'PKDKS')->firstOrFail();
        $clinic = Facility::query()->where('code', 'KKBAS')->firstOrFail();
        $pkdNurse = $this->makeNurse('K002', 'Jururawat PKD', $pkd);
        $clinicNurse = $this->makeNurse('K003', 'Jururawat Klinik', $clinic);
        $pkdUser = User::factory()->create(['role' => 'hr', 'facility_id' => $pkd->id, 'state_id' => $pkd->state_id]);

        $visibleIds = AccessScope::nurses(Nurse::query(), $pkdUser)->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$pkdNurse->id, $clinicNurse->id], $visibleIds);
        $this->assertFalse(AccessScope::canViewNurse($pkdUser, $this->kedahNurse));
    }

    public function test_state_scoped_hr_does_not_see_licenses_of_other_states(): void
    {
        $license = NurseLicense::query()->where('license_no', 'APC-1001')->firstOrFail();
        NurseLicense::query()->create([
            'nurse_id' => $this->kedahNurse->id,
            'license_type_id' => $license->license_type_id,
            'license_no' => 'APC-KDH-9',
            'expires_at' => now()->addYear(),
            'status' => 'aktif',
        ]);

        $this->actingAs($this->kedahHr())
            ->get('/admin/nurse-licenses')
            ->assertOk()
            ->assertSee('APC-KDH-9')
            ->assertDontSee('APC-1001');
    }

    public function test_nurses_without_a_facility_are_hidden_from_state_scoped_staff(): void
    {
        $orphan = Nurse::query()->create(['staff_no' => 'X001', 'name' => 'Tiada Fasiliti']);

        $this->assertFalse(AccessScope::canViewNurse($this->kedahHr(), $orphan));
        $this->assertTrue(AccessScope::canViewNurse(User::query()->where('email', 'hr@profiling.demo')->firstOrFail(), $orphan));
    }

    private function kedahHr(): User
    {
        return User::query()->where('email', 'hr.kedah@profiling.demo')->firstOrFail();
    }

    private function makeNurse(string $staffNo, string $name, Facility $facility): Nurse
    {
        return Nurse::query()->create([
            'staff_no' => $staffNo,
            'name' => $name,
            'facility_id' => $facility->id,
            'current_status' => 'aktif',
        ]);
    }
}
