<?php

namespace Tests\Feature;

use App\Filament\Pages\Perjawatan;
use App\Filament\Pages\Statistik;
use App\Models\AuditLog;
use App\Models\Establishment;
use App\Models\EstablishmentLine;
use App\Models\Facility;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PerjawatanPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_state_hr_saves_posts_for_a_facility_in_their_state(): void
    {
        $kedahHr = $this->user('hr.kedah@profiling.demo');
        $hospital = Facility::query()->where('code', 'HSB')->firstOrFail();
        $u41 = EstablishmentLine::query()->where('code', 'U41')->firstOrFail();

        Livewire::actingAs($kedahHr)
            ->test(Perjawatan::class)
            ->set('facilityId', $hospital->id)
            ->assertSee('Jururawat U9 (U41)')
            ->set("posts.{$u41->id}", 6)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet("posts.{$u41->id}", 6);

        $establishment = Establishment::query()->where('facility_id', $hospital->id)->where('establishment_line_id', $u41->id)->firstOrFail();
        $this->assertSame(6, $establishment->posts);
        $this->assertSame($kedahHr->id, $establishment->updated_by);
        $this->assertSame(1, Establishment::query()->where('facility_id', $hospital->id)->count());
        $this->assertTrue(AuditLog::query()->where('target_type', Facility::class)->where('target_id', $hospital->id)->exists());
    }

    public function test_state_hr_cannot_open_a_facility_in_another_state(): void
    {
        $kualaLumpur = Facility::query()->where('code', 'HKL')->firstOrFail();

        Livewire::actingAs($this->user('hr.kedah@profiling.demo'))
            ->test(Perjawatan::class)
            ->set('facilityId', $kualaLumpur->id)
            ->assertSet('facilityId', null)
            ->assertSet('posts', []);
    }

    public function test_negative_posts_are_rejected(): void
    {
        $u41 = EstablishmentLine::query()->where('code', 'U41')->firstOrFail();

        $hospitalId = Facility::query()->where('code', 'HSB')->value('id');

        Livewire::actingAs($this->user('admin@profiling.demo'))
            ->test(Perjawatan::class)
            ->set('facilityId', $hospitalId)
            ->set("posts.{$u41->id}", -1)
            ->call('save')
            ->assertHasErrors("posts.{$u41->id}");

        $this->assertFalse(Establishment::query()->where('facility_id', $hospitalId)->exists());
    }

    public function test_auditor_can_view_but_not_save_posts(): void
    {
        Livewire::actingAs($this->user('auditor@profiling.demo'))
            ->test(Perjawatan::class)
            ->set('facilityId', Facility::query()->where('code', 'HSB')->value('id'))
            ->assertDontSee('Simpan perjawatan')
            ->call('save')
            ->assertForbidden();
    }

    public function test_matron_cannot_open_perjawatan_or_establishment_reports(): void
    {
        $matron = $this->user('matron@profiling.demo');

        $this->actingAs($matron)->get('/admin/perjawatan')->assertForbidden();

        Livewire::actingAs($matron)
            ->test(Statistik::class)
            ->call('setReport', 'ahk2')
            ->assertSet('report', 'ringkasan')
            ->assertDontSee('AHK 2');
    }

    public function test_statistik_shows_establishment_reports(): void
    {
        $page = Livewire::actingAs($this->user('admin@profiling.demo'))->test(Statistik::class);

        $page->call('setReport', 'ahk2')->assertOk()->assertSee('BKJ-BOR-AHK 2')->assertSee('Jururawat U5/U6/U7');
        $page->call('setReport', 'ahk3')->assertOk()->assertSee('BKJ-BOR-AHK 3')->assertSee('Hospital Sultanah Bahiyah');
        $page->call('setReport', 'ahk4')->assertOk()->assertSee('BKJ-BOR-AHK 4')->assertSee('Kontrak Interim');
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
