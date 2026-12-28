<?php

namespace Tests\Feature;

use App\Models\DocumentType;
use App\Models\Nurse;
use App\Models\NurseDocument;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Config;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Tests\TestCase;

class MoveNurseDocumentsToPrivateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed();
    }

    public function test_existing_document_is_moved_and_can_still_be_downloaded(): void
    {
        $document = $this->publicDocument('dokumen/lama.pdf', 'Kandungan pasport');

        $this->artisan('documents:move-to-private')
            ->expectsOutputToContain('Dipindahkan: 1. Gagal: 0.')
            ->assertSuccessful();

        Storage::disk('public')->assertMissing('dokumen/lama.pdf');
        $response = $this->actingAs(User::query()->where('email', 'jururawat@profiling.demo')->firstOrFail())
            ->get(route('documents.download', $document))
            ->assertOk();
        $this->assertSame('Kandungan pasport', $response->streamedContent());
    }

    public function test_file_without_a_document_record_is_moved_too(): void
    {
        Storage::disk('public')->put('dokumen/2025/tanpa-rekod.pdf', 'Fail yatim');

        $this->artisan('documents:move-to-private')->assertSuccessful();

        Storage::disk('public')->assertMissing('dokumen/2025/tanpa-rekod.pdf');
        Storage::disk('local')->assertExists('dokumen/2025/tanpa-rekod.pdf', 'Fail yatim');
    }

    public function test_profile_photos_stay_on_the_public_disk(): void
    {
        Storage::disk('public')->put('jururawat/aina.png', 'Gambar');

        $this->artisan('documents:move-to-private')->assertSuccessful();

        Storage::disk('public')->assertExists('jururawat/aina.png', 'Gambar');
        Storage::disk('local')->assertMissing('jururawat/aina.png');
    }

    public function test_running_again_changes_nothing(): void
    {
        $this->publicDocument('dokumen/lama.pdf', 'Kandungan pasport');
        $this->artisan('documents:move-to-private')->assertSuccessful();
        $filesAfterFirstRun = Storage::disk('local')->allFiles();

        $this->artisan('documents:move-to-private')
            ->expectsOutputToContain('Dipindahkan: 0. Gagal: 0.')
            ->assertSuccessful();

        $this->assertSame($filesAfterFirstRun, Storage::disk('local')->allFiles());
        Storage::disk('local')->assertExists('dokumen/lama.pdf', 'Kandungan pasport');
    }

    public function test_run_stopped_before_the_public_file_was_deleted_is_finished_by_the_next_run(): void
    {
        $this->publicDocument('dokumen/lama.pdf', 'Kandungan pasport');
        Storage::disk('local')->put('dokumen/lama.pdf', 'Kandungan pasport');

        $this->artisan('documents:move-to-private')->assertSuccessful();

        Storage::disk('public')->assertMissing('dokumen/lama.pdf');
        Storage::disk('local')->assertExists('dokumen/lama.pdf', 'Kandungan pasport');
    }

    public function test_different_file_at_the_same_private_path_is_not_overwritten(): void
    {
        $this->publicDocument('dokumen/lama.pdf', 'Kandungan awam');
        Storage::disk('local')->put('dokumen/lama.pdf', 'Kandungan lain');

        $this->artisan('documents:move-to-private')
            ->expectsOutputToContain('dokumen/lama.pdf')
            ->assertFailed();

        Storage::disk('public')->assertExists('dokumen/lama.pdf', 'Kandungan awam');
        Storage::disk('local')->assertExists('dokumen/lama.pdf', 'Kandungan lain');
    }

    public function test_public_file_is_kept_when_the_copy_is_incomplete(): void
    {
        $this->publicDocument('dokumen/lama.pdf', 'Kandungan pasport');
        $this->truncateWritesOnThePrivateDisk();

        $this->artisan('documents:move-to-private')
            ->expectsOutputToContain('Dipindahkan: 0. Gagal: 1.')
            ->assertFailed();

        Storage::disk('public')->assertExists('dokumen/lama.pdf', 'Kandungan pasport');
        Storage::disk('local')->assertMissing('dokumen/lama.pdf');
    }

    public function test_one_file_that_cannot_be_copied_does_not_stop_the_others(): void
    {
        $this->publicDocument('dokumen/a/tersekat.pdf', 'Tersekat');
        $this->publicDocument('dokumen/b.pdf', 'Boleh dipindah');
        Storage::disk('local')->put('dokumen/a', 'Fail yang menghalang folder dokumen/a');

        $this->artisan('documents:move-to-private')
            ->expectsOutputToContain('Dipindahkan: 1. Gagal: 1.')
            ->assertFailed();

        Storage::disk('public')->assertExists('dokumen/a/tersekat.pdf', 'Tersekat');
        Storage::disk('public')->assertMissing('dokumen/b.pdf');
        Storage::disk('local')->assertExists('dokumen/b.pdf', 'Boleh dipindah');
    }

    public function test_records_whose_file_is_on_neither_disk_are_listed(): void
    {
        $document = $this->publicDocument('dokumen/hilang.pdf', 'Hilang');
        Storage::disk('public')->delete('dokumen/hilang.pdf');

        $this->artisan('documents:move-to-private')
            ->expectsOutputToContain("#{$document->id} dokumen/hilang.pdf")
            ->assertSuccessful();
    }

    private function publicDocument(string $path, string $contents): NurseDocument
    {
        Storage::disk('public')->put($path, $contents);

        return NurseDocument::query()->create([
            'nurse_id' => Nurse::query()->where('staff_no', 'N001')->value('id'),
            'document_type_id' => DocumentType::query()->where('code', 'PASPORT')->value('id'),
            'title' => 'Salinan Pasport',
            'file_path' => $path,
            'original_name' => 'pasport.pdf',
            'verification_status' => 'verified',
        ]);
    }

    /**
     * Imitates a disk that fills up mid-copy without reporting an error.
     */
    private function truncateWritesOnThePrivateDisk(): void
    {
        $adapter = new class(Storage::disk('local')->path('')) extends LocalFilesystemAdapter
        {
            public function writeStream(string $path, $contents, Config $config): void
            {
                $this->write($path, (string) fread($contents, 4), $config);
            }
        };

        Storage::set('local', new FilesystemAdapter(new Filesystem($adapter), $adapter));
    }
}
