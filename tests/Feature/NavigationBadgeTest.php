<?php

namespace Tests\Feature;

use App\Filament\Pages\MeninggalDunia;
use App\Filament\Resources\NurseCredentials\NurseCredentialResource;
use App\Filament\Resources\NurseLicenses\NurseLicenseResource;
use App\Filament\Resources\NursePlacements\NursePlacementResource;
use App\Filament\Resources\Nurses\NurseResource;
use App\Filament\Resources\Religions\ReligionResource;
use App\Models\DeathCandidate;
use App\Models\Nurse;
use App\Models\NurseCredential;
use App\Models\NurseLicense;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-22 12:00:00');
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_navigation_badges_count_actionable_records(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $this->arrangeActionableRecords();

        $this->actingAs($admin);

        $this->assertSame('3', NurseResource::getNavigationBadge());
        $this->assertSame('3', NurseLicenseResource::getNavigationBadge());
        $this->assertSame('2', NurseCredentialResource::getNavigationBadge());
        $this->assertSame('2', MeninggalDunia::getNavigationBadge());
        $this->assertSame('warning', NurseResource::getNavigationBadgeColor());
        $this->assertSame('Profil belum lengkap', NurseResource::getNavigationBadgeTooltip());
        $this->assertSame('Lesen luput atau hampir luput', NurseLicenseResource::getNavigationBadgeTooltip());
        $this->assertSame('Penilaian semula dalam 90 hari', NurseCredentialResource::getNavigationBadgeTooltip());
        $this->assertSame('Calon kematian menunggu pengesahan', MeninggalDunia::getNavigationBadgeTooltip());
    }

    public function test_matron_incomplete_profile_badge_counts_only_own_ward(): void
    {
        $matron = User::query()->where('email', 'matron@profiling.demo')->firstOrFail();
        $icuNurse = Nurse::query()->where('staff_no', 'N001')->firstOrFail();
        $otNurse = Nurse::query()->where('staff_no', 'N003')->firstOrFail();

        Nurse::query()->update(['completeness_score' => 100]);
        $icuNurse->update(['completeness_score' => 40]);
        $otNurse->update(['completeness_score' => 40]);

        $this->actingAs($matron);

        $this->assertSame('1', NurseResource::getNavigationBadge());
    }

    public function test_navigation_badges_are_hidden_when_no_actionable_records(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $this->clearActionableRecords();

        $this->actingAs($admin);

        $this->assertNull(NurseResource::getNavigationBadge());
        $this->assertNull(NurseLicenseResource::getNavigationBadge());
        $this->assertNull(NurseCredentialResource::getNavigationBadge());
        $this->assertNull(MeninggalDunia::getNavigationBadge());
    }

    public function test_lookup_and_placement_menus_have_no_navigation_badge(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();

        $this->actingAs($admin);

        $this->assertNull(ReligionResource::getNavigationBadge());
        $this->assertNull(NursePlacementResource::getNavigationBadge());
    }

    public function test_staff_sidebar_does_not_show_approval_request_menu(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('Pengesahan & Permintaan')
            ->assertDontSee('Permintaan menunggu pengesahan');
    }

    public function test_nurse_sidebar_does_not_show_status_permintaan(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->firstOrFail();

        $this->actingAs($nurse)
            ->get('/admin/profil-saya')
            ->assertOk()
            ->assertDontSee('Status Permintaan')
            ->assertDontSee('Permintaan menunggu pengesahan')
            ->assertDontSee('Profil belum lengkap');
    }

    private function arrangeActionableRecords(): void
    {
        Nurse::query()->update(['completeness_score' => 100]);
        Nurse::query()->whereIn('staff_no', ['N001', 'N002', 'N003'])->update(['completeness_score' => 40]);

        NurseLicense::query()->update([
            'expires_at' => now()->addDays(200)->toDateString(),
            'status' => 'aktif',
        ]);
        NurseLicense::query()->where('license_no', 'APC-1002')->update([
            'expires_at' => now()->addDays(20)->toDateString(),
            'status' => 'aktif',
        ]);
        NurseLicense::query()->where('license_no', 'APC-1004')->update([
            'expires_at' => now()->subDays(5)->toDateString(),
            'status' => 'luput',
        ]);
        NurseLicense::query()->where('license_no', 'APC-1006')->update([
            'expires_at' => now()->addDays(50)->toDateString(),
            'status' => 'aktif',
        ]);

        NurseCredential::query()->update([
            'status' => 'aktif',
            'reassessment_date' => now()->addDays(180)->toDateString(),
        ]);
        NurseCredential::query()
            ->whereIn('id', NurseCredential::query()->orderBy('id')->limit(2)->pluck('id'))
            ->update([
                'reassessment_date' => now()->addDays(30)->toDateString(),
            ]);

        $this->pendingDeathCandidate(Nurse::query()->where('staff_no', 'N004')->firstOrFail());
        $this->pendingDeathCandidate(Nurse::query()->where('staff_no', 'N005')->firstOrFail());
    }

    private function clearActionableRecords(): void
    {
        Nurse::query()->update(['completeness_score' => 100]);
        NurseLicense::query()->update([
            'expires_at' => now()->addDays(200)->toDateString(),
            'status' => 'aktif',
        ]);
        NurseCredential::query()->update([
            'status' => 'aktif',
            'reassessment_date' => now()->addDays(180)->toDateString(),
        ]);
        DeathCandidate::query()->delete();
    }

    private function pendingDeathCandidate(Nurse $nurse): void
    {
        DeathCandidate::query()->create([
            'nurse_id' => $nurse->id,
            'ic_no' => $nurse->ic_no,
            'source' => DeathCandidate::SOURCE_MANUAL,
            'source_name' => $nurse->name,
            'died_on' => '2026-12-01',
            'status' => DeathCandidate::STATUS_PENDING,
        ]);
    }
}
