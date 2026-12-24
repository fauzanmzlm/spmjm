<?php

namespace Tests\Feature;

use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Filament\Resources\Nurses\Pages\ViewNurse;
use App\Filament\Resources\Nurses\RelationManagers\AcademicQualificationsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\ProfessionalQualificationsRelationManager;
use App\Filament\Resources\Specializations\Pages\ListSpecializations;
use App\Models\AcademicQualification;
use App\Models\Nurse;
use App\Models\NurseAcademicQualification;
use App\Models\NurseProfessionalQualification;
use App\Models\QualificationLevel;
use App\Models\Specialization;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NurseQualificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_sees_qualification_tables_on_nurse_profile(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Kelayakan Ikhtisas')
            ->assertSee('Kelayakan Akademik')
            ->assertSee('Kelayakan profesional dan bidang berkaitan.')
            ->assertSee('Kelayakan akademik yang direkodkan.')
            ->assertSee('Tahap Kelayakan')
            ->assertSee('POS BASIK')
            ->assertDontSee('Maklumat Pos Basik')
            ->assertSee('Diploma Kejururawatan')
            ->assertSee('Penjagaan Rapi')
            ->assertDontSee("mountAction('tambahAkademik')", false)
            ->assertDontSee("mountAction('tambahIkhtisas')", false)
            ->assertDontSee("mountAction('kemaskiniAkademik'", false)
            ->assertDontSee("mountAction('kemaskiniIkhtisas'", false)
            ->assertDontSee('Cipta')
            ->assertDontSee('Pengkhususan');
    }

    public function test_hr_sees_qualification_tables_with_manage_actions_on_nurse_edit_page(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($hr)
            ->get('/admin/jururawat/'.$nurse->id.'/edit')
            ->assertOk()
            ->assertSee('Kelayakan Ikhtisas')
            ->assertSee('Kelayakan Akademik')
            ->assertSee('Kelayakan profesional dan bidang berkaitan.')
            ->assertSee('Kelayakan akademik yang direkodkan.')
            ->assertSee('Tahap Kelayakan')
            ->assertSee('POS BASIK')
            ->assertDontSee('Maklumat Pos Basik')
            ->assertSee('Diploma Kejururawatan')
            ->assertSee('Penjagaan Rapi')
            ->assertSee('Cipta')
            ->assertSee('Tapisan')
            ->assertSee('Carian')
            ->assertDontSee("mountAction('tambahAkademik')", false)
            ->assertDontSee("mountAction('tambahIkhtisas')", false);

        $qualification = NurseAcademicQualification::query()
            ->where('nurse_id', $nurse->id)
            ->first();

        Livewire::actingAs($hr)
            ->test(AcademicQualificationsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->assertTableActionVisible('create')
            ->assertTableActionVisible('edit', $qualification)
            ->assertTableActionVisible('delete', $qualification);

        Livewire::actingAs($hr)
            ->test(AcademicQualificationsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => ViewNurse::class,
            ])
            ->assertTableActionHidden('create');
    }

    public function test_nurse_sees_qualification_tables_without_manage_actions_on_own_profile(): void
    {
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurseUser)
            ->get('/admin/profil-saya')
            ->assertOk()
            ->assertSee('Kelayakan Ikhtisas')
            ->assertSee('Kelayakan Akademik')
            ->assertSee('Kelayakan profesional dan bidang berkaitan.')
            ->assertSee('Kelayakan akademik yang direkodkan.')
            ->assertSee('Tahap Kelayakan')
            ->assertSee('POS BASIK')
            ->assertDontSee('Maklumat Pos Basik')
            ->assertDontSee('Pos Basik')
            ->assertSee('Diploma Kejururawatan')
            ->assertSee('Penjagaan Rapi')
            ->assertDontSee("mountAction('tambahAkademik')", false)
            ->assertDontSee("mountAction('tambahIkhtisas')", false);
    }

    public function test_auditor_sees_qualification_tables_without_manage_actions(): void
    {
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($auditor)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('Kelayakan Ikhtisas')
            ->assertSee('Kelayakan Akademik')
            ->assertSee('Tahap Kelayakan')
            ->assertDontSee('Maklumat Pos Basik')
            ->assertDontSee("mountAction('tambahAkademik')", false)
            ->assertDontSee("mountAction('tambahIkhtisas')", false);
    }

    public function test_hr_can_create_and_update_academic_qualification_from_nurse_edit_page(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $degree = AcademicQualification::query()->create([
            'code' => 'IJZ',
            'name' => 'Ijazah Sarjana Muda Kejururawatan',
            'is_active' => true,
        ]);
        $masters = AcademicQualification::query()->create([
            'code' => 'SAR',
            'name' => 'Sarjana Kejururawatan',
            'is_active' => true,
        ]);

        Livewire::actingAs($hr)
            ->test(AcademicQualificationsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('create', data: [
                'academic_qualification_id' => $degree->id,
                'qualified_at' => '2018-06-01',
            ])
            ->assertHasNoTableActionErrors()
            ->assertSee('Ijazah Sarjana Muda Kejururawatan');

        $education = NurseAcademicQualification::query()
            ->where('nurse_id', $nurse->id)
            ->where('name', 'Ijazah Sarjana Muda Kejururawatan')
            ->first();

        $this->assertNotNull($education);
        $this->assertSame($degree->id, $education->academic_qualification_id);
        $this->assertDatabaseHas('nurse_academic_qualifications', [
            'id' => $education->id,
            'nurse_id' => $nurse->id,
            'academic_qualification_id' => $degree->id,
        ]);
        $this->assertDatabaseMissing('nurse_professional_qualifications', [
            'nurse_id' => $nurse->id,
            'name' => 'Ijazah Sarjana Muda Kejururawatan',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create',
            'target_type' => NurseAcademicQualification::class,
            'target_id' => $education->id,
        ]);

        Livewire::actingAs($hr)
            ->test(AcademicQualificationsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('edit', $education, [
                'academic_qualification_id' => $masters->id,
                'qualified_at' => '2022-06-01',
            ])
            ->assertHasNoTableActionErrors();

        $education->refresh();

        $this->assertSame('Sarjana Kejururawatan', $education->name);
        $this->assertSame($masters->id, $education->academic_qualification_id);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'target_type' => NurseAcademicQualification::class,
            'target_id' => $education->id,
        ]);
    }

    public function test_hr_can_create_and_update_ikhtisas_qualification_from_nurse_edit_page(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N004')->first();
        $diploma = QualificationLevel::query()->where('code', 'DIPLOMA')->first();
        $sarjana = QualificationLevel::query()->where('code', 'SARJANA')->first();

        Livewire::actingAs($hr)
            ->test(ProfessionalQualificationsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('create', data: [
                'qualification_level_id' => $diploma->id,
                'field' => 'Kejururawatan',
                'qualified_at' => '2019-06-01',
            ])
            ->assertHasNoTableActionErrors()
            ->assertSee('DIPLOMA');

        $qualification = NurseProfessionalQualification::query()
            ->where('nurse_id', $nurse->id)
            ->where('qualification_level_id', $diploma->id)
            ->first();

        $this->assertNotNull($qualification);
        $this->assertSame('DIPLOMA', $qualification->name);
        $this->assertSame('Kejururawatan', $qualification->field);
        $this->assertDatabaseHas('nurse_professional_qualifications', [
            'id' => $qualification->id,
            'nurse_id' => $nurse->id,
            'qualification_level_id' => $diploma->id,
        ]);
        $this->assertDatabaseMissing('nurse_academic_qualifications', [
            'nurse_id' => $nurse->id,
            'name' => 'DIPLOMA',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create',
            'target_type' => NurseProfessionalQualification::class,
            'target_id' => $qualification->id,
        ]);

        Livewire::actingAs($hr)
            ->test(ProfessionalQualificationsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('edit', $qualification, [
                'qualification_level_id' => $sarjana->id,
                'field' => 'Pentadbiran',
                'qualified_at' => '2022-06-01',
            ])
            ->assertHasNoTableActionErrors();

        $qualification->refresh();

        $this->assertSame($sarjana->id, $qualification->qualification_level_id);
        $this->assertSame('SARJANA', $qualification->name);
        $this->assertSame('Pentadbiran', $qualification->field);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'target_type' => NurseProfessionalQualification::class,
            'target_id' => $qualification->id,
        ]);
    }

    public function test_ikhtisas_create_requires_qualification_level(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $before = NurseProfessionalQualification::query()->where('nurse_id', $nurse->id)->count();

        Livewire::actingAs($hr)
            ->test(ProfessionalQualificationsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('create', data: [
                'qualification_level_id' => null,
                'field' => 'Kejururawatan',
                'qualified_at' => '2018-06-01',
            ])
            ->assertHasTableActionErrors(['qualification_level_id' => 'required']);

        $this->assertSame($before, NurseProfessionalQualification::query()->where('nurse_id', $nurse->id)->count());
    }

    public function test_academic_create_requires_qualification_name(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $before = NurseAcademicQualification::query()->where('nurse_id', $nurse->id)->count();

        Livewire::actingAs($hr)
            ->test(AcademicQualificationsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('create', data: [
                'academic_qualification_id' => null,
                'qualified_at' => '2018-06-01',
            ])
            ->assertHasTableActionErrors(['academic_qualification_id' => 'required']);

        $this->assertSame($before, NurseAcademicQualification::query()->where('nurse_id', $nurse->id)->count());
    }

    public function test_auditor_cannot_open_nurse_edit_page(): void
    {
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($auditor)
            ->get('/admin/jururawat/'.$nurse->id.'/edit')
            ->assertForbidden();
    }

    public function test_admin_cannot_run_qualification_actions_from_nurse_view_page(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();

        Livewire::actingAs($admin)
            ->test(ViewNurse::class, ['record' => $nurse->getRouteKey()])
            ->assertActionDoesNotExist('tambahAkademik')
            ->assertActionDoesNotExist('tambahIkhtisas')
            ->assertActionDoesNotExist('kemaskiniAkademik')
            ->assertActionDoesNotExist('kemaskiniIkhtisas');
    }

    public function test_hr_cannot_update_qualification_that_belongs_to_another_nurse(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $otherNurse = Nurse::query()->where('staff_no', 'N002')->first();
        $otherEducation = NurseAcademicQualification::query()
            ->where('nurse_id', $otherNurse->id)
            ->first();

        try {
            Livewire::actingAs($hr)
                ->test(AcademicQualificationsRelationManager::class, [
                    'ownerRecord' => $nurse,
                    'pageClass' => EditNurse::class,
                ])
                ->callTableAction('edit', $otherEducation, [
                    'academic_qualification_id' => $otherEducation->academic_qualification_id,
                    'qualified_at' => '2024-01-01',
                ]);
        } catch (\Throwable) {
            // The action must refuse a qualification that belongs to another nurse.
        }

        $otherEducation->refresh();

        $this->assertSame('Diploma Kejururawatan', $otherEducation->name);
        $this->assertSame($otherNurse->id, $otherEducation->nurse_id);
    }

    public function test_hr_can_delete_academic_qualification_and_writes_audit(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $education = NurseAcademicQualification::query()
            ->where('nurse_id', $nurse->id)
            ->first();

        Livewire::actingAs($hr)
            ->test(AcademicQualificationsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('delete', $education)
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseMissing('nurse_academic_qualifications', [
            'id' => $education->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'delete',
            'target_type' => NurseAcademicQualification::class,
            'target_id' => $education->id,
        ]);
    }

    public function test_hr_cannot_save_inactive_qualification_level(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N004')->first();
        $level = QualificationLevel::query()->where('code', 'DIPLOMA')->first();
        $level->forceFill(['is_active' => false])->save();
        $before = NurseProfessionalQualification::query()->where('nurse_id', $nurse->id)->count();

        Livewire::actingAs($hr)
            ->test(ProfessionalQualificationsRelationManager::class, [
                'ownerRecord' => $nurse,
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('create', data: [
                'qualification_level_id' => $level->id,
                'field' => 'Kejururawatan',
                'qualified_at' => '2019-06-01',
            ]);

        $this->assertSame($before, NurseProfessionalQualification::query()->where('nurse_id', $nurse->id)->count());
    }

    public function test_profile_escapes_academic_qualification_name(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $education = NurseAcademicQualification::query()
            ->where('nurse_id', $nurse->id)
            ->first();
        $education->forceFill(['name' => '<script>alert(1)</script>'])->save();
        $education->academicQualification?->forceFill(['name' => '<script>alert(1)</script>'])->save();

        $this->actingAs($admin)
            ->get('/admin/jururawat/'.$nurse->id)
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_admin_sees_pos_basik_menu_and_seeded_options(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Pos Basik')
            ->assertDontSee('Pengkhususan');

        $this->assertSame(34, Specialization::query()->count());

        Livewire::actingAs($admin)
            ->test(ListSpecializations::class)
            ->assertSee('Kebidanan')
            ->assertSee('Penjagaan Rapi')
            ->searchTable('Stoma')
            ->assertSee('Stoma');
    }

    public function test_hr_can_open_pos_basik_list(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        $this->actingAs($hr)
            ->get('/admin/specializations')
            ->assertOk()
            ->assertSee('Pos Basik')
            ->assertSee('Kebidanan');
    }

    public function test_nurse_cannot_open_pos_basik_list(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->first();

        $this->actingAs($nurse)
            ->get('/admin/specializations')
            ->assertForbidden();
    }

    #[DataProvider('qualificationPolicyMatrix')]
    public function test_qualification_policy_matches_role_permissions(string $email, bool $canManage): void
    {
        $user = User::query()->where('email', $email)->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $academic = NurseAcademicQualification::query()
            ->where('nurse_id', $nurse->id)
            ->first();
        $professional = NurseProfessionalQualification::query()
            ->where('nurse_id', $nurse->id)
            ->first();

        $this->assertSame($canManage, $user->can('create', NurseAcademicQualification::class));
        $this->assertSame($canManage, $user->can('update', $academic));
        $this->assertTrue($user->can('view', $academic));
        $this->assertSame($canManage, $user->can('create', NurseProfessionalQualification::class));
        $this->assertSame($canManage, $user->can('update', $professional));
        $this->assertTrue($user->can('view', $professional));
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function qualificationPolicyMatrix(): array
    {
        return [
            'hr' => ['hr@profiling.demo', true],
            'admin' => ['admin@profiling.demo', true],
            'auditor' => ['auditor@profiling.demo', false],
            'matron' => ['matron@profiling.demo', false],
            'nurse' => ['jururawat@profiling.demo', false],
        ];
    }
}
