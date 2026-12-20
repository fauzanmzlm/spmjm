<?php

namespace App\Filament\Resources\TrainingTranscriptItems;

use App\Filament\Resources\TrainingTranscriptItems\Pages\CreateTrainingTranscriptItem;
use App\Filament\Resources\TrainingTranscriptItems\Pages\EditTrainingTranscriptItem;
use App\Filament\Resources\TrainingTranscriptItems\Pages\ListTrainingTranscriptItems;
use App\Filament\Resources\TrainingTranscriptItems\Schemas\TrainingTranscriptItemForm;
use App\Filament\Resources\TrainingTranscriptItems\Tables\TrainingTranscriptItemsTable;
use App\Models\TrainingTranscriptItem;
use App\Support\AccessScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TrainingTranscriptItemResource extends Resource
{
    protected static ?string $model = TrainingTranscriptItem::class;

    protected static ?string $navigationLabel = 'Latihan Transkrip';

    protected static ?string $modelLabel = 'Latihan Transkrip';

    protected static ?string $pluralModelLabel = 'Latihan Transkrip';

    protected static string|\UnitEnum|null $navigationGroup = 'Penyelenggaraan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return TrainingTranscriptItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TrainingTranscriptItemsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTrainingTranscriptItems::route('/'),
            'create' => CreateTrainingTranscriptItem::route('/create'),
            'edit' => EditTrainingTranscriptItem::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return AccessScope::canManageSettings(auth()->user());
    }

    public static function canViewAny(): bool
    {
        return AccessScope::canManageSettings(auth()->user());
    }
}
