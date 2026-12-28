<?php

namespace App\Filament\Pages;

use App\Models\DocumentType;
use App\Models\NurseDocument;
use App\Support\AuditLogger;
use App\Support\Labels;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class DokumenSaya extends Page
{
    protected string $view = 'filament.pages.dokumen-saya';

    protected static ?string $navigationLabel = 'Dokumen & Sijil Saya';

    protected static ?string $title = 'Dokumen & Sijil Saya';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->isRole('nurse') && ! $user->nurse?->separation()->exists();
    }

    public function getDocuments()
    {
        return NurseDocument::query()
            ->with('documentType')
            ->where('nurse_id', auth()->user()?->nurse_id)
            ->latest()
            ->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('muatNaik')
                ->label(Labels::titleCase('Muat naik dokumen'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('primary')
                ->modalSubmitActionLabel(Labels::titleCase('Simpan'))
                ->schema([
                    Select::make('document_type_id')->label(Labels::titleCase('Jenis'))->options(DocumentType::query()->pluck('name', 'id'))->required(),
                    TextInput::make('title')->label(Labels::titleCase('Tajuk'))->required(),
                    FileUpload::make('file_path')->label(Labels::titleCase('Fail'))->disk('public')->directory('dokumen')->required(),
                    DatePicker::make('expires_at')->label(Labels::titleCase('Tarikh luput')),
                ])
                ->action(function (array $data): void {
                    $path = is_array($data['file_path']) ? ($data['file_path'][0] ?? null) : $data['file_path'];
                    $document = NurseDocument::query()->create([
                        'nurse_id' => auth()->user()->nurse_id,
                        'document_type_id' => $data['document_type_id'],
                        'title' => $data['title'],
                        'file_path' => $path,
                        'original_name' => $data['title'],
                        'expires_at' => $data['expires_at'] ?? null,
                        'verification_status' => 'verified',
                        'verified_by' => auth()->id(),
                        'verified_at' => now(),
                    ]);
                    $document->nurse?->refreshCompleteness();
                    AuditLogger::log('create', $document);
                    Notification::make()->title('Dokumen disimpan.')->success()->send();
                }),
        ];
    }
}
