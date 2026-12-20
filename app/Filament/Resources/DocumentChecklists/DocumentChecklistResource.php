<?php

namespace App\Filament\Resources\DocumentChecklists;

use App\Filament\Resources\DocumentChecklists\Pages\CreateDocumentChecklist;
use App\Filament\Resources\DocumentChecklists\Pages\EditDocumentChecklist;
use App\Filament\Resources\DocumentChecklists\Pages\ListDocumentChecklists;
use App\Filament\Resources\DocumentChecklists\Schemas\DocumentChecklistForm;
use App\Filament\Resources\DocumentChecklists\Tables\DocumentChecklistsTable;
use App\Models\DocumentChecklist;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DocumentChecklistResource extends Resource
{
    protected static ?string $model = DocumentChecklist::class;

    protected static ?string $navigationLabel = 'Senarai Semak Dokumen';

    protected static ?string $modelLabel = 'Senarai Semak';

    protected static ?string $pluralModelLabel = 'Senarai Semak Dokumen';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 12;

    public static function form(Schema $schema): Schema
    {
        return DocumentChecklistForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DocumentChecklistsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDocumentChecklists::route('/'),
            'create' => CreateDocumentChecklist::route('/create'),
            'edit' => EditDocumentChecklist::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->isRole('hr', 'auditor', 'admin') ?? false;
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->isRole('hr', 'auditor', 'admin') ?? false;
    }

    public static function canCreate(): bool
    {
        return AccessScope::canManageSettings(auth()->user());
    }

    public static function canEdit(Model $record): bool
    {
        return AccessScope::canManageSettings(auth()->user());
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->isRole('admin') ?? false;
    }
}
