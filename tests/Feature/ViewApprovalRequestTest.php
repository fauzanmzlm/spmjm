<?php

namespace Tests\Feature;

use App\Filament\Resources\ApprovalRequests\Pages\ViewApprovalRequest;
use App\Models\ApprovalRequest;
use App\Models\Nurse;
use App\Models\NurseDocument;
use App\Models\User;
use App\Support\ApprovalService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ViewApprovalRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_sees_readable_profile_changes_on_pending_request(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $request = ApprovalRequest::query()->where('status', 'pending')->first();

        $this->actingAs($admin)
            ->get('/admin/approval-requests/'.$request->id)
            ->assertOk()
            ->assertSee('Aina Rahman')
            ->assertSee('No. Telefon Bimbit')
            ->assertSee('0112233445')
            ->assertSee('0123456789')
            ->assertSee('Lama')
            ->assertSee('Baharu')
            ->assertSee('Menunggu Pengesahan')
            ->assertSee('Lulus')
            ->assertSee('Tolak')
            ->assertDontSee('payload_diff')
            ->assertDontSee('"phone"', false)
            ->assertDontSee('{ "phone"', false);
    }

    public function test_admin_sees_document_title_and_download_on_document_request(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $document = NurseDocument::query()
            ->where('nurse_id', $nurse->id)
            ->where('title', 'Foto')
            ->first();
        $request = ApprovalService::submitDocument($document, $nurseUser);

        $this->actingAs($admin)
            ->get('/admin/approval-requests/'.$request->id)
            ->assertOk()
            ->assertSee('Dokumen')
            ->assertSee('Foto')
            ->assertSee('Muat Turun')
            ->assertSee(route('documents.download', $document), false)
            ->assertDontSee('document_id')
            ->assertDontSee($document->file_path);
    }

    public function test_auditor_sees_masked_address_on_profile_request(): void
    {
        $auditor = User::query()->where('email', 'auditor@profiling.demo')->first();
        $nurse = Nurse::query()->where('staff_no', 'N001')->first();
        $request = ApprovalRequest::query()->where('nurse_id', $nurse->id)->where('status', 'pending')->first();
        $request->forceFill([
            'payload_diff' => [
                'address' => ['old' => 'Jalan Bukit Bintang', 'new' => 'Shah Alam'],
            ],
        ])->save();

        $this->actingAs($auditor)
            ->get('/admin/approval-requests/'.$request->id)
            ->assertOk()
            ->assertSee('Alamat')
            ->assertSee('Dilindungi')
            ->assertDontSee('Jalan Bukit Bintang')
            ->assertDontSee('Shah Alam')
            ->assertDontSee('Lulus')
            ->assertDontSee('Tolak');
    }

    public function test_approved_request_shows_checker_and_remarks_without_decision_actions(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $request = ApprovalRequest::query()->where('status', 'pending')->first();

        ApprovalService::decide($request, $admin, 'approved', 'Nombor telefon dikemas kini.');

        $this->actingAs($admin)
            ->get('/admin/approval-requests/'.$request->id)
            ->assertOk()
            ->assertSee('Lulus')
            ->assertSee('Admin Profiling')
            ->assertSee('Nombor telefon dikemas kini.')
            ->assertSee('Keputusan')
            ->assertDontSee('Tolak')
            ->assertDontSee('Menunggu Pengesahan');

        Livewire::actingAs($admin)
            ->test(ViewApprovalRequest::class, ['record' => $request->getRouteKey()])
            ->assertActionHidden('lulus')
            ->assertActionHidden('tolak');
    }

    public function test_review_page_escapes_profile_change_values(): void
    {
        $admin = User::query()->where('email', 'admin@profiling.demo')->first();
        $request = ApprovalRequest::query()->where('status', 'pending')->first();
        $request->forceFill([
            'payload_diff' => [
                'phone' => ['old' => '0112233445', 'new' => '<script>alert(1)</script>'],
            ],
        ])->save();

        $this->actingAs($admin)
            ->get('/admin/approval-requests/'.$request->id)
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
