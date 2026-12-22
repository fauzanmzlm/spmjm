<?php

namespace App\Filament\Resources\Nurses\RelationManagers\Concerns;

use App\Filament\Resources\Nurses\Pages\EditNurse;
use App\Support\AccessScope;
use DateTimeInterface;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

trait ManagesNurseProfileRecords
{
    protected function canManageOnEditPage(): bool
    {
        return $this->getPageClass() === EditNurse::class
            && AccessScope::canManageRecords(auth()->user());
    }

    protected function editPageAction(Action $action): Action
    {
        return $action
            ->visible(fn (): bool => $this->canManageOnEditPage())
            ->authorize(fn (): bool => $this->canManageOnEditPage());
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $modelClass
     * @return TModel|null
     */
    protected function resolveActiveLookup(string $modelClass, mixed $id, ?int $currentId = null): ?Model
    {
        if (! is_numeric($id)) {
            return null;
        }

        $record = $modelClass::query()->find((int) $id);

        if (! $record instanceof Model) {
            return null;
        }

        if ($record->getAttribute('is_active') || (int) $record->getKey() === (int) $currentId) {
            /** @var TModel $record */
            return $record;
        }

        return null;
    }

    protected function qualificationYear(mixed $qualifiedAt): ?int
    {
        if ($qualifiedAt instanceof DateTimeInterface) {
            return (int) $qualifiedAt->format('Y');
        }

        if (! filled($qualifiedAt)) {
            return null;
        }

        return (int) substr((string) $qualifiedAt, 0, 4);
    }

    /**
     * @param  class-string<Model>  $lookupClass
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function qualificationPayload(
        string $lookupClass,
        string $kind,
        string $foreignKey,
        array $data,
        ?int $currentId,
        Action $action,
        string $inactiveTitle,
    ): array {
        $lookup = $this->resolveActiveLookup($lookupClass, $data[$foreignKey] ?? null, $currentId);

        if (! $lookup instanceof Model || ! is_string($lookup->getAttribute('name'))) {
            Notification::make()->title($inactiveTitle)->danger()->send();
            $action->halt();

            return $data;
        }

        $data['kind'] = $kind;
        $data['name'] = $lookup->getAttribute('name');
        $data['year'] = $this->qualificationYear($data['qualified_at'] ?? null);

        return $data;
    }
}
