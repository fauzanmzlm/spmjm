<?php

namespace Tests\Feature;

use App\Models\Nurse;
use App\Models\NurseLicense;
use App\Models\NurseTrainingTranscript;
use App\Models\TrainingTranscriptItem;
use App\Models\User;
use App\Support\NurseProfilePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestView;
use Tests\TestCase;

class NurseProfilePdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();
    }

    public function test_viewer_opens_the_pdf_in_the_browser_and_the_export_is_audited(): void
    {
        $nurse = $this->nurse('N001');

        $response = $this->actingAs($this->user('admin@profiling.demo'))
            ->get(route('nurses.pdf', $nurse))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=profil-N001.pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'export',
            'target_type' => Nurse::class,
            'target_id' => $nurse->id,
        ]);
    }

    public function test_brief_pdf_stays_on_one_page_for_a_nurse_with_alerts_and_a_long_history(): void
    {
        $nurse = $this->nurse('N004');
        $nurse->cpdRecords()->createMany(array_fill(0, 40, ['title' => 'Kursus lanjutan', 'hours' => 2, 'status' => 'sah']));

        $response = $this->actingAs($this->user('admin@profiling.demo'))
            ->get(route('nurses.pdf', ['nurse' => $nurse, 'versi' => 'ringkas']))
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename=profil-N004-ringkas.pdf');

        $this->assertSame(1, preg_match_all('~/Type\s*/Page\b~', $response->getContent()));
    }

    public function test_brief_pdf_masks_identity_and_leaves_out_detailed_records(): void
    {
        $this->view('reports.nurse-profile', NurseProfilePdf::data($this->nurse('N001'), $this->user('auditor@profiling.demo'), isBrief: true))
            ->assertSee('Profil Ringkas')
            ->assertSee('APC-1001')
            ->assertSee('********5678')
            ->assertDontSee('900101145678')
            ->assertDontSee('Cuti Sakit')
            ->assertDontSee('Disahkan oleh');
    }

    public function test_nurse_cannot_download_another_nurses_pdf(): void
    {
        $this->actingAs($this->user('jururawat@profiling.demo'))
            ->get(route('nurses.pdf', $this->nurse('N002')))
            ->assertForbidden();
    }

    public function test_pdf_shows_records_from_every_profile_section(): void
    {
        $this->pdfView('N001', 'admin@profiling.demo')
            ->assertSeeInOrder([
                'Boleh amal',
                'Maklumat Peribadi', '900101145678',
                'Hubungan dan Kecemasan', 'Waris Aina Rahman',
                'Perkhidmatan dan Pendaftaran', 'LJM-N001',
                'Maklumat Latihan',
                'Kelayakan Ikhtisas', 'Penjagaan Rapi',
                'Kelayakan Akademik', 'Diploma Kejururawatan',
                'Rekod Lesen (APC/RON/TPC)', 'APC-1001',
                'Sejarah Penempatan', 'Lantikan pertama',
                'Pengalaman Bekerja',
                'Majikan',
                'Credentialing', 'Pengurusan ventilator',
                'Continuing Professional Development (CPD)', 'BLS 2026', 'Jumlah jam: 8',
                'Cuti Sakit', 'Demam dan selesema', 'Jumlah hari: 3',
                'Latihan Transkrip',
                'Dokumen', 'Letter of Good Standing',
            ]);
    }

    public function test_auditor_pdf_masks_identity_address_and_disciplinary_field(): void
    {
        $this->nurse('N001')->update([
            'address' => 'No. 12 Jalan Rahsia',
            'address_postcode' => '54200',
            'address_city' => 'Setiawangsa',
        ]);

        $this->pdfView('N001', 'auditor@profiling.demo')
            ->assertSee('********5678')
            ->assertSee('Dilindungi')
            ->assertDontSee('900101145678')
            ->assertDontSee('Jalan Rahsia')
            ->assertDontSee('54200')
            ->assertDontSee('Setiawangsa')
            ->assertDontSee('Tatatertib');
    }

    public function test_license_past_its_expiry_is_printed_as_expired_even_if_stored_as_active(): void
    {
        $nurse = $this->nurse('N001');
        NurseLicense::query()->where('nurse_id', $nurse->id)->update([
            'status' => 'aktif',
            'expires_at' => now()->subDay(),
        ]);

        $licenses = collect(NurseProfilePdf::data($nurse, $this->user('admin@profiling.demo'))['sections'])
            ->firstWhere('title', 'Rekod Lesen (APC/RON/TPC)');

        $this->assertSame(['text' => 'Luput', 'tone' => 'danger'], last($licenses['rows'][0]));
    }

    public function test_transcript_items_are_listed_only_after_a_duration_is_recorded(): void
    {
        $item = TrainingTranscriptItem::query()->orderBy('sort_order')->first();

        $this->pdfView('N001', 'admin@profiling.demo')->assertDontSee($item->name);

        NurseTrainingTranscript::query()->updateOrCreate(
            ['nurse_id' => $this->nurse('N001')->id, 'training_transcript_item_id' => $item->id],
            ['recorded_duration' => 97],
        );

        $this->pdfView('N001', 'admin@profiling.demo')->assertSee($item->name)->assertSee('Jumlah teori: 97');
    }

    public function test_photo_is_embedded_and_falls_back_to_initials_when_the_file_is_missing(): void
    {
        $nurse = $this->nurse('N001');
        $nurse->update(['photo_path' => UploadedFile::fake()->image('foto.png', 30, 36)->store('foto', 'public')]);

        $this->pdfView('N001', 'admin@profiling.demo')->assertSee('data:image/png;base64,', false);

        Storage::disk('public')->delete($nurse->photo_path);

        $this->pdfView('N001', 'admin@profiling.demo')
            ->assertDontSee('data:image', false)
            ->assertSee('<div class="initials">AR</div>', false);
    }

    private function pdfView(string $staffNo, string $email): TestView
    {
        return $this->view('reports.nurse-profile', NurseProfilePdf::data($this->nurse($staffNo), $this->user($email)));
    }

    private function nurse(string $staffNo): Nurse
    {
        return Nurse::query()->where('staff_no', $staffNo)->firstOrFail();
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
