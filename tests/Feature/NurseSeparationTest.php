<?php

namespace Tests\Feature;

use App\Filament\Pages\MeninggalDunia;
use App\Filament\Pages\PemisahanPerkhidmatan;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\NurseGradeHistory;
use App\Models\NurseSeparation;
use App\Models\User;
use App\Support\CancelNurseSeparation;
use App\Support\NursingGradeCatalog;
use App\Support\RecordNurseDeath;
use App\Support\RecordNurseSeparation;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class NurseSeparationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Nurse $aina;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->admin = $this->user('admin@profiling.demo');
        $this->aina = Nurse::query()->where('name', 'Aina Rahman')->firstOrFail();
    }

    public function test_recording_a_separation_marks_the_nurse_inactive_and_disables_login(): void
    {
        $separation = RecordNurseSeparation::handle($this->aina, $this->admin, 'bersara_pilihan', now()->toDateString());

        $this->assertSame('tidak_aktif', $this->aina->fresh()->current_status);
        $this->assertFalse($this->user('jururawat@profiling.demo')->is_active);
        $this->assertSame($this->aina->grade_id, $separation->grade_id);
        $this->assertSame($this->aina->facility_id, $separation->facility_id);
        $this->assertSame('aktif', $separation->previous_status);
    }

    public function test_cancelling_a_separation_restores_status_and_login(): void
    {
        $separation = RecordNurseSeparation::handle($this->aina, $this->admin, 'letak_jawatan', now()->toDateString());

        CancelNurseSeparation::handle($separation, $this->admin, 'Salah rekod');

        $this->assertSame('aktif', $this->aina->fresh()->current_status);
        $this->assertTrue($this->user('jururawat@profiling.demo')->is_active);
        $this->assertFalse(NurseSeparation::query()->exists());
    }

    public function test_a_deceased_or_already_separated_nurse_cannot_be_separated_again(): void
    {
        RecordNurseSeparation::handle($this->aina, $this->admin, 'letak_jawatan', now()->toDateString());

        try {
            RecordNurseSeparation::handle($this->aina, $this->admin, 'bersara_wajib', now()->toDateString());
            $this->fail('Pemisahan kedua sepatutnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame(1, NurseSeparation::query()->count());
        }

        $other = Nurse::query()->where('name', 'Farah Idris')->firstOrFail();
        RecordNurseDeath::handle($other, now()->toDateString(), 'Ujian');

        $this->expectException(ValidationException::class);
        RecordNurseSeparation::handle($other, $this->admin, 'bersara_wajib', now()->toDateString());
    }

    public function test_future_effective_date_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        RecordNurseSeparation::handle($this->aina, $this->admin, 'bersara_wajib', now()->addDay()->toDateString());
    }

    public function test_state_hr_cannot_separate_a_nurse_outside_their_state(): void
    {
        $this->expectException(HttpException::class);

        RecordNurseSeparation::handle($this->aina, $this->user('hr.kedah@profiling.demo'), 'bersara_wajib', now()->toDateString());
    }

    public function test_grade_changes_are_recorded_but_the_first_grade_is_not(): void
    {
        $newNurse = Nurse::query()->create(['staff_no' => 'N9100', 'name' => 'Baharu', 'current_status' => 'aktif']);
        $newNurse->update(['grade_id' => NursingGradeCatalog::grade('JURURAWAT', 'U5')->id]);
        $previousGradeId = $this->aina->grade_id;
        $promotedGradeId = NursingGradeCatalog::grade('JURURAWAT', 'U9-U42')->id;

        $this->actingAs($this->admin);
        $this->aina->update(['grade_id' => $promotedGradeId]);

        $this->assertFalse(NurseGradeHistory::query()->where('nurse_id', $newNurse->id)->exists());
        $history = NurseGradeHistory::query()->where('nurse_id', $this->aina->id)->sole();
        $this->assertSame($previousGradeId, $history->from_grade_id);
        $this->assertSame($promotedGradeId, $history->to_grade_id);
        $this->assertSame($this->admin->id, $history->recorded_by);
    }

    public function test_hr_records_a_separation_from_the_page_and_state_hr_does_not_see_it(): void
    {
        Livewire::actingAs($this->user('hr@profiling.demo'))
            ->test(PemisahanPerkhidmatan::class)
            ->callAction('rekodPemisahan', data: [
                'nurse_id' => $this->aina->id,
                'reason' => 'bersara_wajib',
                'effective_on' => now()->toDateString(),
            ])
            ->assertHasNoActionErrors();

        $this->assertSame('bersara_wajib', $this->aina->fresh()->current_status);

        $separation = NurseSeparation::query()->where('nurse_id', $this->aina->id)->sole();

        Livewire::actingAs($this->admin)
            ->test(PemisahanPerkhidmatan::class)
            ->assertCanSeeTableRecords([$separation]);

        Livewire::actingAs($this->user('hr.kedah@profiling.demo'))
            ->test(PemisahanPerkhidmatan::class)
            ->assertCanNotSeeTableRecords([$separation]);
    }

    public function test_matron_cannot_open_the_separations_page(): void
    {
        $this->actingAs($this->user('matron@profiling.demo'))
            ->get('/admin/pemisahan-perkhidmatan')
            ->assertForbidden();
    }

    public function test_state_hr_only_sees_deaths_in_their_state(): void
    {
        $kedahNurse = Nurse::query()->create([
            'staff_no' => 'K9001',
            'name' => 'Jururawat Kedah',
            'facility_id' => Facility::query()->where('code', 'HSB')->value('id'),
            'current_status' => 'aktif',
        ]);
        RecordNurseDeath::handle($this->aina, now()->toDateString(), 'Ujian');
        RecordNurseDeath::handle($kedahNurse, now()->toDateString(), 'Ujian');

        Livewire::actingAs($this->user('hr.kedah@profiling.demo'))
            ->test(MeninggalDunia::class)
            ->assertCanSeeTableRecords([$kedahNurse])
            ->assertCanNotSeeTableRecords([$this->aina]);
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
