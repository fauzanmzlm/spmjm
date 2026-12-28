<?php

namespace App\Console\Commands;

use App\Models\NurseDocument;
use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;

/**
 * Moves nurse documents uploaded before they became private. Safe to run again: a public file is deleted only once
 * an identical private copy exists, so files that failed are simply picked up by the next run.
 *
 * Run it as the web server's user. New private folders are readable by their owner only.
 */
class MoveNurseDocumentsToPrivate extends Command
{
    protected $signature = 'documents:move-to-private';

    protected $description = 'Pindahkan fail dokumen jururawat dari cakera awam ke cakera peribadi';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk(NurseDocument::DISK);
        $moved = 0;
        $failed = 0;

        foreach ($public->allFiles(NurseDocument::DIRECTORY) as $path) {
            try {
                $failure = $this->move($path, $public, $private);
            } catch (FilesystemException $exception) {
                report($exception);
                $failure = $exception->getMessage();
            }

            if ($failure === null) {
                $moved++;

                continue;
            }

            $failed++;
            $this->error("{$path}: {$failure}");
        }

        $this->info("Dipindahkan: {$moved}. Gagal: {$failed}.");
        $this->listRecordsWithoutFile($public, $private);

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return string|null The reason the public file was kept, or null when it was moved.
     */
    private function move(string $path, FilesystemAdapter $public, FilesystemAdapter $private): ?string
    {
        if (! $private->exists($path) && ! $this->copy($path, $public, $private)) {
            return 'Salinan tidak lengkap. Fail awam dikekalkan.';
        }

        if (! $this->isSameFile($public, $path, $private, $path)) {
            return 'Fail lain sudah wujud di cakera peribadi. Kedua-dua fail dikekalkan.';
        }

        return $public->delete($path) ? null : 'Sudah disalin, tetapi fail awam tidak dapat dipadam.';
    }

    /**
     * Copies under a temporary name and renames once verified, so an interrupted run never leaves a partial document.
     */
    private function copy(string $path, FilesystemAdapter $public, FilesystemAdapter $private): bool
    {
        $temporaryPath = "{$path}.separa";
        $stream = $public->readStream($path);

        if (! is_resource($stream)) {
            return false;
        }

        $isCopied = $private->writeStream($temporaryPath, $stream);

        if (is_resource($stream)) {
            fclose($stream);
        }

        if ($isCopied && $this->isSameFile($public, $path, $private, $temporaryPath)) {
            return $private->move($temporaryPath, $path);
        }

        $private->delete($temporaryPath);

        return false;
    }

    private function isSameFile(FilesystemAdapter $public, string $publicPath, FilesystemAdapter $private, string $privatePath): bool
    {
        $checksum = $public->checksum($publicPath);

        return is_string($checksum) && $checksum === $private->checksum($privatePath);
    }

    private function listRecordsWithoutFile(FilesystemAdapter $public, FilesystemAdapter $private): void
    {
        NurseDocument::query()
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '')
            ->lazyById()
            ->reject(fn (NurseDocument $document): bool => $private->exists($document->file_path) || $public->exists($document->file_path))
            ->each(fn (NurseDocument $document) => $this->warn("Rekod tanpa fail: #{$document->id} {$document->file_path}"));
    }
}
