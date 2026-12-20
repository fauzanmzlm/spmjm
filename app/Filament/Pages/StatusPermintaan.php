<?php

namespace App\Filament\Pages;

use App\Models\ApprovalRequest;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class StatusPermintaan extends Page
{
    protected string $view = 'filament.pages.status-permintaan';

    protected static ?string $navigationLabel = 'Status Permintaan';

    protected static ?string $title = 'Status Permintaan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->isRole('nurse') ?? false;
    }

    public function getRequests()
    {
        return ApprovalRequest::query()
            ->where('maker_id', auth()->id())
            ->latest()
            ->get();
    }
}
