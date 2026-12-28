<?php

namespace App\Support\Workflow;

use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class AttachmentPaths
{
    /**
     * The uploads grouped by kind, provided every file lies in the application's own folder.
     *
     * @param  array<string, mixed>  $attachments
     * @param  list<string>  $kinds
     * @return array<string, list<string>>
     *
     * @throws ValidationException when a kind is unknown or a file belongs to another application
     */
    public static function own(string $directory, array $attachments, array $kinds, string $field = 'attachments'): array
    {
        $attachments = array_filter(array_map(fn (mixed $paths): array => array_values(Arr::wrap($paths)), $attachments));

        foreach ($attachments as $kind => $paths) {
            foreach ($paths as $path) {
                $isOwn = in_array($kind, $kinds, true)
                    && is_string($path)
                    && str_starts_with($path, $directory.'/')
                    && ! str_contains($path, '..');

                if (! $isOwn) {
                    throw ValidationException::withMessages(["{$field}.{$kind}" => 'Fail ini bukan milik permohonan ini. Muat naik semula.']);
                }
            }
        }

        return $attachments;
    }
}
