<?php

namespace App\Support;

use App\Models\NurseDocument;
use Filament\Forms\Components\FileUpload;

/**
 * The document upload field, shared by the nurse's own page and the documents tab on the nurse record.
 */
class NurseDocumentUpload
{
    /**
     * Path tampering must stay blocked: a submitted path would let a user attach, and then download, someone else's file.
     */
    public static function make(): FileUpload
    {
        return FileUpload::make('file_path')
            ->label(Labels::titleCase('Fail'))
            ->helperText('PDF, JPG atau PNG, maksimum 10 MB.')
            ->disk(NurseDocument::DISK)
            ->directory(NurseDocument::DIRECTORY)
            ->visibility('private')
            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
            ->maxSize(10240)
            ->preventFilePathTampering()
            ->validationMessages([
                'mimetypes' => 'Fail mesti dalam format PDF, JPG atau PNG.',
                'max' => 'Saiz fail tidak boleh melebihi 10 MB.',
                'tampered' => 'Fail tidak sah. Sila muat naik semula.',
            ])
            ->required();
    }
}
