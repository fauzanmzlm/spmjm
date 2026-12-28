<?php

namespace Tests\Feature;

use App\Filament\Pages\DokumenSaya;
use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Filament\Resources\Nurses\RelationManagers\DocumentsRelationManager;
use App\Models\AuditLog;
use App\Models\DocumentType;
use App\Models\Nurse;
use App\Models\NurseDocument;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NurseDocumentStorageTest extends TestCase
{
    use RefreshDatabase;

    private const UPLOAD_TITLE = 'Dokumen ujian muat naik';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function uploadScreens(): array
    {
        return [
            'nurse self-service page' => ['dokumen-saya'],
            'documents tab on the nurse record' => ['rekod-jururawat'],
        ];
    }

    #[DataProvider('uploadScreens')]
    public function test_uploaded_document_is_stored_on_the_private_disk_only(string $screen): void
    {
        $this->upload($screen, UploadedFile::fake()->create('sijil.pdf', 120, 'application/pdf'))
            ->assertHasNoActionErrors();

        $document = NurseDocument::query()->where('title', self::UPLOAD_TITLE)->sole();
        $this->assertStringStartsWith('dokumen/', $document->file_path);
        Storage::disk('local')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($document->file_path);
    }

    #[DataProvider('uploadScreens')]
    public function test_upload_rejects_files_that_are_not_pdf_jpg_or_png(string $screen): void
    {
        $this->upload($screen, UploadedFile::fake()->create('halaman.html', 10, 'text/html'))
            ->assertHasActionErrors(['file_path' => 'Fail mesti dalam format PDF, JPG atau PNG.']);

        $this->assertDatabaseMissing('nurse_documents', ['title' => self::UPLOAD_TITLE]);
    }

    #[DataProvider('uploadScreens')]
    public function test_upload_rejects_files_larger_than_10_mb(string $screen): void
    {
        $this->upload($screen, UploadedFile::fake()->create('besar.pdf', 10241, 'application/pdf'))
            ->assertHasActionErrors(['file_path' => 'Saiz fail tidak boleh melebihi 10 MB.']);

        $this->assertDatabaseMissing('nurse_documents', ['title' => self::UPLOAD_TITLE]);
    }

    #[DataProvider('uploadScreens')]
    public function test_upload_rejects_the_path_of_a_file_already_on_the_disk(string $screen): void
    {
        $otherNurseDocument = $this->storedDocument('N002');

        $this->upload($screen, $otherNurseDocument->file_path)
            ->assertHasActionErrors(['file_path' => 'Fail tidak sah. Sila muat naik semula.']);

        $this->assertDatabaseMissing('nurse_documents', ['title' => self::UPLOAD_TITLE]);
    }

    public function test_nurse_downloads_own_document_and_the_download_is_audited(): void
    {
        $document = $this->storedDocument('N001', ['original_name' => 'Sijil saya.pdf']);
        $nurseUser = $this->demoUser('jururawat@profiling.demo');

        $response = $this->actingAs($nurseUser)->get(route('documents.download', $document));

        $response->assertOk()->assertDownload('Sijil saya.pdf');
        $this->assertSame('Kandungan sulit', $response->streamedContent());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'download',
            'actor_id' => $nurseUser->id,
            'target_type' => NurseDocument::class,
            'target_id' => $document->id,
        ]);
    }

    public function test_document_name_with_a_slash_can_be_downloaded(): void
    {
        $document = $this->storedDocument('N001', ['original_name' => 'Sijil Pengajar (Kolej)/Teaching Methodology']);

        $this->actingAs($this->demoUser('jururawat@profiling.demo'))
            ->get(route('documents.download', $document))
            ->assertOk()
            ->assertDownload('Sijil Pengajar (Kolej)-Teaching Methodology');
    }

    public function test_nurse_is_forbidden_from_downloading_another_nurses_document(): void
    {
        $document = $this->storedDocument('N002');

        $this->actingAs($this->demoUser('jururawat@profiling.demo'))
            ->get(route('documents.download', $document))
            ->assertForbidden();

        $this->assertFalse(AuditLog::query()->where('action', 'download')->exists());
    }

    public function test_returns_401_when_a_guest_requests_a_document(): void
    {
        $document = $this->storedDocument('N001');

        $this->getJson(route('documents.download', $document))->assertUnauthorized();
    }

    public function test_document_cannot_be_opened_through_its_storage_url(): void
    {
        $document = $this->storedDocument('N001');

        $this->get('/storage/'.$document->file_path)->assertForbidden();
    }

    public function test_demo_documents_are_seeded_on_the_private_disk(): void
    {
        $paths = NurseDocument::query()->pluck('file_path');

        $this->assertNotEmpty($paths);
        Storage::disk('local')->assertExists($paths->all());
        $this->assertSame([], Storage::disk('public')->allFiles('dokumen'));
    }

    public function test_document_checklist_migration_puts_demo_documents_on_the_private_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        (require database_path('migrations/2026_12_20_003626_replace_document_types_with_registration_checklist.php'))->up();

        $this->assertNotEmpty(Storage::disk('local')->allFiles('dokumen'));
        $this->assertSame([], Storage::disk('public')->allFiles('dokumen'));
    }

    private function upload(string $screen, UploadedFile|string $file): Testable
    {
        $data = [
            'document_type_id' => DocumentType::query()->where('code', 'AMALAN')->value('id'),
            'title' => self::UPLOAD_TITLE,
            'file_path' => is_string($file) ? [$file] : $file,
        ];

        if ($screen === 'dokumen-saya') {
            return Livewire::actingAs($this->demoUser('jururawat@profiling.demo'))
                ->test(DokumenSaya::class)
                ->callAction('muatNaik', data: $data);
        }

        return Livewire::actingAs($this->demoUser('hr@profiling.demo'))
            ->test(DocumentsRelationManager::class, [
                'ownerRecord' => Nurse::query()->where('staff_no', 'N001')->firstOrFail(),
                'pageClass' => EditNurse::class,
            ])
            ->callTableAction('create', data: $data);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function storedDocument(string $staffNo, array $attributes = []): NurseDocument
    {
        $path = "dokumen/ujian-{$staffNo}.pdf";
        Storage::disk('local')->put($path, 'Kandungan sulit');

        return NurseDocument::query()->create([
            'nurse_id' => Nurse::query()->where('staff_no', $staffNo)->value('id'),
            'document_type_id' => DocumentType::query()->where('code', 'PASPORT')->value('id'),
            'title' => 'Salinan Pasport',
            'file_path' => $path,
            'original_name' => 'pasport.pdf',
            'verification_status' => 'verified',
            ...$attributes,
        ]);
    }

    private function demoUser(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
