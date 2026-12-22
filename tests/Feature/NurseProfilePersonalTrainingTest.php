<?php

namespace Tests\Feature;

use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Models\Nurse;
use App\Models\TrainingInstitution;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NurseProfilePersonalTrainingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_sees_personal_service_and_training_tabs(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Maklumat Peribadi')
            ->assertSee('Perkhidmatan dan Pendaftaran')
            ->assertSee('Maklumat Latihan')
            ->assertSee('Latihan Transkrip')
            ->assertSee('No. Telefon Bimbit')
            ->assertSee('No. Telefon Rumah')
            ->assertSee('No. Tentera')
            ->assertSee('Bangsa')
            ->assertSee('Agama')
            ->assertSee('Negeri Surat Menyurat')
            ->assertSee('ILKKM Bukit Mertajam, Pulau Pinang (Kejururawatan)')
            ->assertSee('Kerajaan')
            ->assertSee('Julai 1995')
            ->assertSee('01/07/1995')
            ->assertSee('01/06/1998')
            ->assertSee('KKM');
    }

    public function test_admin_sees_profile_lookup_menus(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Bangsa')
            ->assertSee('Agama')
            ->assertSee('Kolej/Institusi')
            ->assertSee('Tajaan');

        $this->actingAs($admin)
            ->get('/admin/races')
            ->assertOk()
            ->assertSee('Melayu');

        $this->actingAs($admin)
            ->get('/admin/religions')
            ->assertOk()
            ->assertSee('Islam');

        $this->actingAs($admin)
            ->get('/admin/training-institutions')
            ->assertOk()
            ->assertSee('ILKKM Bukit Mertajam, Pulau Pinang (Kejururawatan)')
            ->assertSee('Kerajaan');

        $this->assertSame(1, TrainingInstitution::query()->where('code', 'ILKKM_BM')->first()?->type);

        $this->actingAs($admin)
            ->get('/admin/sponsorships')
            ->assertOk()
            ->assertSee('KKM');
    }

    public function test_nurse_cannot_open_profile_lookup_lists(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin/races')
            ->assertForbidden();
    }

    public function test_edit_form_rejects_missing_required_training_fields(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(EditNurse::class, ['record' => $nurse->getRouteKey()])
            ->fillForm([
                'training_institution_type' => null,
                'training_institution_id' => null,
                'sponsorship_id' => null,
                'intake_month' => null,
                'intake_year' => null,
                'board_exam_on' => null,
            ])
            ->call('save')
            ->assertHasFormErrors([
                'training_institution_type' => 'required',
                'training_institution_id' => 'required',
                'sponsorship_id' => 'required',
                'intake_month' => 'required',
                'intake_year' => 'required',
                'board_exam_on' => 'required',
            ]);

        $this->assertNull($nurse->fresh()->army_no);
    }

    public function test_hr_can_save_personal_phone_and_training_dates(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($hr)
            ->test(EditNurse::class, ['record' => $nurse->getRouteKey()])
            ->assertSee('Kerajaan')
            ->fillForm([
                'army_no' => 'T12345',
                'home_phone' => '034567890',
                'phone' => '0121112222',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $nurse->refresh();
        $this->assertSame('T12345', $nurse->army_no);
        $this->assertSame('034567890', $nurse->home_phone);
        $this->assertSame('0121112222', $nurse->phone);
        $this->assertSame(1, $nurse->training_institution_type);
        $this->assertSame('1998-06-01', $nurse->board_exam_on?->toDateString());
    }
}
