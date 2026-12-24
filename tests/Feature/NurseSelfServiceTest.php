<?php

namespace Tests\Feature;

use App\Filament\Pages\DokumenSaya;
use App\Filament\Pages\ProfilSaya;
use App\Models\DocumentType;
use App\Models\Nurse;
use App\Models\NurseDocument;
use App\Models\User;
use App\Support\Completeness;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class NurseSelfServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_nurse_profile_update_applies_immediately(): void
    {
        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->firstOrFail();
        $nurse = Nurse::query()->where('staff_no', 'N001')->firstOrFail();

        $this->actingAs($nurseUser)
            ->get('/admin/profil-saya')
            ->assertOk()
            ->assertSee('Kemaskini')
            ->assertDontSee('Hantar Kemaskini')
            ->assertDontSee('Hantar kemaskini');

        Livewire::actingAs($nurseUser)
            ->test(ProfilSaya::class)
            ->callAction('kemaskini', data: [
                'phone' => '0198887777',
                'email' => $nurse->email,
                'address' => $nurse->address,
                'emergency_name' => $nurse->emergency_name,
                'emergency_phone' => $nurse->emergency_phone,
            ])
            ->assertHasNoActionErrors();

        $this->assertSame('0198887777', $nurse->fresh()->phone);
    }

    public function test_nurse_document_upload_counts_toward_completeness_immediately(): void
    {
        Storage::fake('public');

        $nurseUser = User::query()->where('email', 'jururawat@profiling.demo')->firstOrFail();
        $nurse = Nurse::query()->where('staff_no', 'N001')->firstOrFail();
        $type = DocumentType::query()->where('code', 'AMALAN')->firstOrFail();

        NurseDocument::query()
            ->where('nurse_id', $nurse->id)
            ->where('document_type_id', $type->id)
            ->delete();
        $nurse->refreshCompleteness();

        $this->assertContains('Salinan Sijil Amalan Kejururawatan', Completeness::missing($nurse->fresh()));
        $this->assertLessThan(100, $nurse->fresh()->completeness_score);

        Livewire::actingAs($nurseUser)
            ->test(DokumenSaya::class)
            ->callAction('muatNaik', data: [
                'document_type_id' => $type->id,
                'title' => 'Salinan Sijil Amalan Kejururawatan',
                'file_path' => UploadedFile::fake()->create('amalan.pdf', 120, 'application/pdf'),
            ])
            ->assertHasNoActionErrors();

        $document = NurseDocument::query()
            ->where('nurse_id', $nurse->id)
            ->where('document_type_id', $type->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($document);
        $this->assertSame('verified', $document->verification_status);
        $this->assertNotContains('Salinan Sijil Amalan Kejururawatan', Completeness::missing($nurse->fresh()));
        $this->assertSame(100, $nurse->fresh()->completeness_score);
    }
}
