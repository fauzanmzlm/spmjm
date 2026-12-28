<?php

namespace App\Support\Workflow;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Letters and cards that are frozen on the private disk once a decision is made.
 */
class StoredPdf
{
    /**
     * A decision never stands without its document, so a failed write stops the step.
     *
     * @throws ValidationException
     */
    public static function put(string $path, string $contents, string $failure): string
    {
        if (! Storage::disk('local')->put($path, $contents)) {
            report(new RuntimeException("PDF could not be written to {$path}."));

            throw ValidationException::withMessages(['status' => $failure]);
        }

        return $path;
    }
}
