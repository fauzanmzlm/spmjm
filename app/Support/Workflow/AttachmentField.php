<?php

namespace App\Support\Workflow;

use Filament\Forms\Components\FileUpload;

/**
 * The upload field of every application form: private documents, named as the user named them.
 */
class AttachmentField
{
    public static function make(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->disk('local')
            ->directory($directory)
            ->visibility('private')
            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
            ->maxSize(10240)
            ->previewable(false)
            ->placeholder('Seret fail ke sini atau <span class="filepond--label-action">pilih fail</span>')
            ->validationMessages([
                'mimetypes' => 'Fail mesti dalam format PDF, JPG atau PNG.',
                'max' => 'Saiz fail tidak boleh melebihi 10 MB.',
            ]);
    }
}
