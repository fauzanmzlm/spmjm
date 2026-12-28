<?php

namespace Tests\Feature;

use App\Filament\Pages\DashboardSistem;
use App\Filament\Resources\RegistrationApplications\RegistrationApplicationResource;
use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Filament\Resources\TpcCertificates\TpcCertificateResource;
use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Facility;
use App\Models\Nurse;
use App\Models\NurseDocument;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TpcRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function tpcRoles(): array
    {
        return [
            'fasiliti' => ['fasiliti'],
            'unit_tpc' => ['unit_tpc'],
            'pendaftar' => ['pendaftar'],
        ];
    }

    public function test_migrations_create_the_roles_for_databases_that_are_not_reseeded(): void
    {
        $this->assertSame(3, Role::query()->whereIn('name', ['fasiliti', 'unit_tpc', 'pendaftar'])->count());
    }

    #[DataProvider('tpcRoles')]
    public function test_tpc_roles_can_open_only_the_dashboard_and_the_tpc_screens(string $role): void
    {
        $this->seed();
        $this->actingAs($this->tpcUser($role));
        $panel = Filament::getPanel('admin');

        $open = array_values(array_filter(
            [...$panel->getResources(), ...$panel->getPages()],
            fn (string $screen): bool => $screen::canAccess(),
        ));

        $this->assertEqualsCanonicalizing([
            DashboardSistem::class,
            TpcQuotaApplicationResource::class,
            TpcCertificateApplicationResource::class,
            TpcCertificateResource::class,
            ...($role === 'pendaftar' ? [RegistrationApplicationResource::class] : []),
        ], $open);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard SPMJM')
            ->assertDontSee('Penyelenggaraan')
            ->assertDontSee('Kurikulum')
            ->assertDontSee('Cuti Sakit');
    }

    #[DataProvider('tpcRoles')]
    public function test_tpc_roles_cannot_download_nurse_records(string $role): void
    {
        $this->seed();
        $this->actingAs($this->tpcUser($role));

        foreach ([
            route('nurses.pdf', Nurse::query()->firstOrFail()),
            route('documents.download', NurseDocument::query()->firstOrFail()),
            route('reports.accreditation'),
            route('reports.csv'),
            route('deaths.template'),
        ] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_admin_registers_a_facility_account_for_a_private_hospital(): void
    {
        $hospital = Facility::factory()->privateHospital()->create();

        $this->createFacilityAccount($hospital->id)->assertHasNoFormErrors();

        $account = User::query()->where('email', 'hr@swasta.test')->firstOrFail();
        $this->assertSame($hospital->id, $account->facility_id);
        $this->assertTrue($account->hasRole('fasiliti'));
        $this->assertSame('Fasiliti', $account->roleLabel());
    }

    public function test_facility_account_needs_a_facility_that_may_apply_for_a_quota(): void
    {
        $this->createFacilityAccount(null)->assertHasFormErrors(['facility_id' => 'required']);
        $this->createFacilityAccount(Facility::factory()->create()->id)->assertHasFormErrors(['facility_id']);

        $this->assertFalse(User::query()->where('email', 'hr@swasta.test')->exists());
    }

    public function test_kkm_staff_cannot_be_scoped_to_a_private_hospital(): void
    {
        Role::findOrCreate('hr');

        $this->createAccount('hr', Facility::factory()->privateHospital()->create()->id)
            ->assertHasFormErrors(['facility_id']);
    }

    private function createFacilityAccount(?int $facilityId): mixed
    {
        return $this->createAccount('fasiliti', $facilityId);
    }

    private function createAccount(string $role, ?int $facilityId): mixed
    {
        return Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(CreateUser::class)
            ->fillForm([
                'name' => 'Ketua HR',
                'email' => 'hr@swasta.test',
                'password' => 'kata-laluan',
                'role' => $role,
            ])
            ->fillForm(['facility_id' => $facilityId])
            ->call('create');
    }

    private function tpcUser(string $role): User
    {
        return match ($role) {
            'fasiliti' => User::factory()->facilityUser(Facility::factory()->privateHospital()->create())->create(),
            'unit_tpc' => User::factory()->unitTpc()->create(),
            'pendaftar' => User::factory()->registrar()->create(),
        };
    }
}
