<?php

namespace Tests\Feature;

use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Filament\Resources\Nurses\RelationManagers\EmployersRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\WorkExperiencesRelationManager;
use App\Livewire\Nurses\TrainingTranscriptTable;
use App\Models\JobTitle;
use App\Models\MaritalStatus;
use App\Models\Nurse;
use App\Models\NurseEmployer;
use App\Models\NurseTrainingTranscript;
use App\Models\NurseWorkExperience;
use App\Models\TrainingTranscriptItem;
use App\Models\User;
use App\Models\WorkField;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NurseProfileLookupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_sees_new_maintenance_menus_and_seeded_lookups(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Tahap Kelayakan')
            ->assertDontSee('Kelayakan Ikhtisas')
            ->assertSee('Kelayakan Akademik')
            ->assertSee('Bidang Kerja')
            ->assertSee('Jawatan')
            ->assertSee('Negara')
            ->assertSee('Negeri')
            ->assertSee('Taraf Perkahwinan')
            ->assertSee('Status Jururawat');

        $this->actingAs($admin)
            ->get('/admin/countries')
            ->assertOk()
            ->assertSee('Malaysia');

        $this->actingAs($admin)
            ->get('/admin/states')
            ->assertOk()
            ->assertSee('Selangor')
            ->assertSee('W.P. Putrajaya');

        $this->actingAs($admin)
            ->get('/admin/marital-statuses')
            ->assertOk()
            ->assertSee('Berkahwin')
            ->assertSee('Duda')
            ->assertSee('Janda')
            ->assertSee('Balu')
            ->assertDontSee('Bercerai');

        $this->assertSame(3, MaritalStatus::query()->where('code', 'DUDA')->first()?->id);
        $this->assertSame(4, MaritalStatus::query()->where('code', 'JANDA')->first()?->id);
        $this->assertSame(5, MaritalStatus::query()->where('code', 'BALU')->first()?->id);

        $this->assertSame(55, TrainingTranscriptItem::query()->count());
    }

    public function test_seeder_creates_work_fields_and_job_titles_with_fixed_ids(): void
    {
        $this->assertSame(85, WorkField::query()->count());
        $this->assertSame(1, WorkField::query()->where('code', '1')->first()?->id);
        $this->assertSame('PERUBATAN AM', WorkField::query()->whereKey(1)->value('name'));
        $this->assertSame(50, WorkField::query()->where('code', '50')->first()?->id);
        $this->assertSame('INTENSIVE CARE UNIT (ICU)', WorkField::query()->whereKey(50)->value('name'));
        $this->assertSame(64, WorkField::query()->where('code', '64')->first()?->id);
        $this->assertSame('EAR NOSE & THROAT', WorkField::query()->whereKey(64)->value('name'));
        $this->assertSame(85, WorkField::query()->where('code', '85')->first()?->id);
        $this->assertSame('CARDIOTHORACIC', WorkField::query()->whereKey(85)->value('name'));

        $this->assertSame(6, JobTitle::query()->count());
        $this->assertSame(1, JobTitle::query()->where('code', '1')->first()?->id);
        $this->assertSame('JURURAWAT', JobTitle::query()->whereKey(1)->value('name'));
        $this->assertSame(2, JobTitle::query()->where('code', '2')->first()?->id);
        $this->assertSame('INSTRUKTOR KLINIKAL', JobTitle::query()->whereKey(2)->value('name'));
        $this->assertSame(3, JobTitle::query()->where('code', '3')->first()?->id);
        $this->assertSame('PENGAJAR', JobTitle::query()->whereKey(3)->value('name'));
        $this->assertSame(4, JobTitle::query()->where('code', '4')->first()?->id);
        $this->assertSame('PAKAR RUJUK', JobTitle::query()->whereKey(4)->value('name'));
        $this->assertSame(5, JobTitle::query()->where('code', 'VOLUNTEER_NURSE')->first()?->id);
        $this->assertSame('VOLUNTEER NURSE', JobTitle::query()->whereKey(5)->value('name'));
        $this->assertSame(6, JobTitle::query()->where('code', 'LAIN_LAIN')->first()?->id);
        $this->assertSame('LAIN-LAIN', JobTitle::query()->whereKey(6)->value('name'));
    }

    public function test_admin_sees_seeded_work_fields_and_job_titles_on_maintenance_pages(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/work-fields')
            ->assertOk()
            ->assertSee('PERUBATAN AM')
            ->assertSee('BAYI MENYUSU(NURSERI)');

        $this->actingAs($admin)
            ->get('/admin/job-titles')
            ->assertOk()
            ->assertSee('JURURAWAT')
            ->assertSee('INSTRUKTOR KLINIKAL')
            ->assertSee('PENGAJAR')
            ->assertSee('PAKAR RUJUK')
            ->assertSee('VOLUNTEER NURSE')
            ->assertSee('LAIN-LAIN');
    }

    public function test_nurse_cannot_open_new_maintenance_lists(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin/countries')
            ->assertForbidden();

        $this->actingAs($nurse)
            ->get('/admin/marital-statuses')
            ->assertForbidden();

        $this->actingAs($nurse)
            ->get('/admin/nurse-statuses')
            ->assertForbidden();

        $this->actingAs($nurse)
            ->get('/admin/qualification-levels')
            ->assertForbidden();

        $this->actingAs($nurse)
            ->get('/admin/work-fields')
            ->assertForbidden();

        $this->actingAs($nurse)
            ->get('/admin/job-titles')
            ->assertForbidden();
    }

    public function test_admin_sees_personal_fields_and_transcript_catalog_on_nurse_profile(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('No. Pasport')
            ->assertSee('Tempat Lahir')
            ->assertSee('Umur')
            ->assertSee('Penduduk Tetap')
            ->assertSee('Alamat Tetap')
            ->assertSee('Alamat Surat-menyurat')
            ->assertSee('HS-Anatomy, Physiology & Biochemistry')
            ->assertSee('Jumlah Teori')
            ->assertSee('Jumlah Amali')
            ->assertSee('Nursing Sciences')
            ->assertDontSee('Kira');
    }

    public function test_hr_can_save_work_experience_employer_and_transcript_hours(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $field = WorkField::query()->findOrFail(50);
        $title = JobTitle::query()->findOrFail(1);
        $item = TrainingTranscriptItem::query()->where('sort_order', 1)->first();

        Livewire::actingAs($hr)
            ->test(WorkExperiencesRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('create', data: [
                'started_on' => '2015-01-01',
                'ended_on' => '2018-12-31',
                'work_field_id' => $field->id,
                'job_title_id' => $title->id,
            ])
            ->assertHasNoTableActionErrors();

        Livewire::actingAs($hr)
            ->test(EmployersRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('create', data: [
                'employer_name' => 'Hospital Kuala Lumpur',
                'valid_from' => '2015-01-01',
                'expires_at' => '2026-12-31',
            ])
            ->assertHasNoTableActionErrors();

        Livewire::actingAs($hr)
            ->test(TrainingTranscriptTable::class, [
                'nurseId' => $nurse->id,
                'editable' => true,
            ])
            ->assertSee('Kira')
            ->set('masaCatit.'.$item->id, 100)
            ->call('kiraTranskrip')
            ->assertSee('100');

        $this->assertDatabaseHas('nurse_work_experiences', [
            'nurse_id' => $nurse->id,
            'work_field_id' => $field->id,
            'job_title_id' => $title->id,
        ]);
        $this->assertDatabaseHas('nurse_employers', [
            'nurse_id' => $nurse->id,
            'employer_name' => 'Hospital Kuala Lumpur',
        ]);
        $this->assertSame(100, NurseTrainingTranscript::query()
            ->where('nurse_id', $nurse->id)
            ->where('training_transcript_item_id', $item->id)
            ->value('recorded_duration'));
        $this->assertSame(1, NurseWorkExperience::query()->where('nurse_id', $nurse->id)->count());
        $this->assertSame(1, NurseEmployer::query()->where('nurse_id', $nurse->id)->count());
    }
}
