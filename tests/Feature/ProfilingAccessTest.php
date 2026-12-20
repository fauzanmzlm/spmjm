<?php

namespace Tests\Feature;

use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\LicenseAlertLog;
use App\Models\Nurse;
use App\Models\User;
use App\Support\ApprovalService;
use App\Support\Completeness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilingAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_nurse_cannot_open_another_profile(): void
    {
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();
        $other = Nurse::query()->where('staff_no', 'N002')->first();

        $response = $this->actingAs($nurseUser)->get('/admin/jururawat/'.$other->id);

        $this->assertContains($response->status(), [403, 404]);
    }

    public function test_nurse_can_open_own_profile(): void
    {
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();
        $own = Nurse::query()->where('staff_no', 'N001')->first();

        $this->actingAs($nurseUser)
            ->get('/admin/jururawat/'.$own->id)
            ->assertOk();
    }

    public function test_matron_sees_only_own_ward(): void
    {
        $matron = User::query()->where('email', 'matron@profiling.demo')->first();
        $icuNurse = Nurse::query()->where('staff_no', 'N001')->first();
        $otNurse = Nurse::query()->where('staff_no', 'N003')->first();

        $this->actingAs($matron)
            ->get('/admin/jururawat/'.$icuNurse->id)
            ->assertOk();

        $response = $this->actingAs($matron)->get('/admin/jururawat/'.$otNurse->id);
        $this->assertContains($response->status(), [403, 404]);
    }

    public function test_auditor_cannot_approve(): void
    {
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $request = ApprovalRequest::query()->first();

        $this->expectException(\RuntimeException::class);
        ApprovalService::decide($request, $auditor, 'approved', 'Tidak dibenarkan');
    }

    public function test_tpc_nurse_requires_the_shared_document_checklist(): void
    {
        $tpcNurse = Nurse::query()->where('staff_no', 'N003')->first();
        $missing = Completeness::missing($tpcNurse);

        $this->assertNotContains('Salinan APC', $missing);
        $this->assertNotContains('Salinan TPC', $missing);
        $this->assertContains('Salinan Sijil Amalan Kejururawatan', $missing);
        $this->assertContains('Letter of Good Standing', $missing);
        $this->assertNotContains('Salinan Pasport', $missing);
    }

    public function test_expiry_command_is_idempotent(): void
    {
        $this->artisan('licenses:notify-expiry')->assertSuccessful();
        $first = LicenseAlertLog::query()->count();

        $this->artisan('licenses:notify-expiry')->assertSuccessful();
        $this->assertSame($first, LicenseAlertLog::query()->count());
        $this->assertGreaterThan(0, $first);
    }

    public function test_sensitive_export_writes_audit_row(): void
    {
        $hr = User::query()->where('email', 'hr@profiling.demo')->first();

        $this->actingAs($hr)
            ->get('/laporan/csv')
            ->assertOk();

        $this->assertTrue(
            AuditLog::query()->where('action', 'export')->where('actor_id', $hr->id)->exists()
        );
    }
}
