<?php

namespace Tests\Feature;

use App\Filament\Pages\MeninggalDunia;
use App\Filament\Pages\StatusPermintaan;
use App\Filament\Resources\ApprovalRequests\ApprovalRequestResource;
use App\Filament\Resources\NurseCredentials\NurseCredentialResource;
use App\Filament\Resources\NurseLicenses\NurseLicenseResource;
use App\Filament\Resources\NursePlacements\NursePlacementResource;
use App\Filament\Resources\Nurses\NurseResource;
use App\Filament\Resources\Religions\ReligionResource;
use App\Models\ApprovalRequest;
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
        $this->assertSame('2', ApprovalRequestResource::getNavigationBadge());
        $this->assertSame('3', NurseLicenseResource::getNavigationBadge());
        $this->assertSame('2', NurseCredentialResource::getNavigationBadge());
        $this->assertSame('2', MeninggalDunia::getNavigationBadge());
        $this->assertSame('warning', NurseResource::getNavigationBadgeColor());
        $this->assertSame('Profil belum lengkap', NurseResource::getNavigationBadgeTooltip());
        $this->assertSame('Permintaan menunggu pengesahan', ApprovalRequestResource::getNavigationBadgeTooltip());
        $this->assertSame('Lesen luput atau hampir luput', NurseLicenseResource::getNavigationBadgeTooltip());
        $this->assertSame('Penilaian semula dalam 90 hari', NurseCredentialResource::getNavigationBadgeTooltip());
        $this->assertSame('Calon kematian menunggu pengesahan', MeninggalDunia::getNavigationBadgeTooltip());
    }

    public function test_matron_pending_approval_badge_counts_only_own_ward(): void
    {
        $matron = User::query()->where('email', 'matron@profiling.demo')->firstOrFail();
        $icuNurse = Nurse::query()->where('staff_no', 'N001')->firstOrFail();
        $otNurse = Nurse::query()->where('staff_no', 'N003')->firstOrFail();

        ApprovalRequest::query()->update(['status' => 'approved']);
        $this->pendingApproval($icuNurse, $matron);
        $this->pendingApproval($otNurse, $matron);
        Nurse::query()->update(['completeness_score' => 100]);
        $icuNurse->update(['completeness_score' => 40]);
        $otNurse->update(['completeness_score' => 40]);

        $this->actingAs($matron);

        $this->assertSame('1', ApprovalRequestResource::getNavigationBadge());
        $this->assertSame('1', NurseResource::getNavigationBadge());
    }

    public function test_nurse_sees_own_pending_request_badge(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->firstOrFail();

        $this->actingAs($nurse);

        $this->assertSame('1', StatusPermintaan::getNavigationBadge());
        $this->assertSame('Permintaan menunggu pengesahan', StatusPermintaan::getNavigationBadgeTooltip());
        $this->assertSame('warning', StatusPermintaan::getNavigationBadgeColor());
    }

    public function test_navigation_badges_are_hidden_when_no_actionable_records(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        $this->clearActionableRecords();

        $this->actingAs($admin);

        $this->assertNull(NurseResource::getNavigationBadge());
        $this->assertNull(ApprovalRequestResource::getNavigationBadge());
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

    public function test_staff_sidebar_shows_pending_approval_badge(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();
        ApprovalRequest::query()->update(['status' => 'approved']);
        $this->pendingApproval(Nurse::query()->where('staff_no', 'N001')->firstOrFail(), $admin);
        $this->pendingApproval(Nurse::query()->where('staff_no', 'N002')->firstOrFail(), $admin);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('fi-sidebar-item-badge-ctn', false)
            ->assertSee('Permintaan menunggu pengesahan')
            ->assertSee('2');
    }

    public function test_nurse_sidebar_shows_own_pending_request_badge(): void
    {
        $nurse = User::query()->where('email', 'jururawat@profiling.demo')->firstOrFail();

        $this->actingAs($nurse)
            ->get('/admin/profil-saya')
            ->assertOk()
            ->assertSee('Status Permintaan')
            ->assertSee('fi-sidebar-item-badge-ctn', false)
            ->assertSee('Permintaan menunggu pengesahan')
            ->assertDontSee('Profil belum lengkap');
    }

    private function arrangeActionableRecords(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->firstOrFail();

        Nurse::query()->update(['completeness_score' => 100]);
        Nurse::query()->whereIn('staff_no', ['N001', 'N002', 'N003'])->update(['completeness_score' => 40]);

        ApprovalRequest::query()->update(['status' => 'approved']);
        $this->pendingApproval(Nurse::query()->where('staff_no', 'N001')->firstOrFail(), $admin);
        $this->pendingApproval(Nurse::query()->where('staff_no', 'N004')->firstOrFail(), $admin);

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
        ApprovalRequest::query()->update(['status' => 'approved']);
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

    private function pendingApproval(Nurse $nurse, User $maker): void
    {
        ApprovalRequest::query()->create([
            'nurse_id' => $nurse->id,
            'maker_id' => $maker->id,
            'request_type' => 'profile',
            'payload_diff' => [
                'phone' => ['old' => $nurse->phone, 'new' => '0120000000'],
            ],
            'status' => 'pending',
        ]);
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
