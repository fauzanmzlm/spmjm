<?php

namespace App\Filament\Resources\RegistrationApplications\Pages;

use App\Filament\Resources\RegistrationApplications\RegistrationApplicationResource;
use App\Models\Nurse;
use App\Models\RegistrationApplication;
use App\Support\Registration\ApplicationKind;
use App\Support\Registration\RegistrationAccess;
use App\Support\Registration\RegistrationWorkflow;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ListRegistrationApplications extends ListRecords
{
    protected static string $resource = RegistrationApplicationResource::class;

    #[Url(as: 'jenis')]
    public string $kind = 'NA';

    public function mount(): void
    {
        parent::mount();

        abort_unless(RegistrationAccess::canViewModule(auth()->user(), self::kindFrom($this->kind)), 403);
    }

    /**
     * The address is typed by the user, so an unknown kind falls back to the APC.
     */
    public static function kindFrom(mixed $value): string
    {
        return is_string($value) && array_key_exists($value, RegistrationApplication::KINDS) ? $value : 'NA';
    }

    public function getTitle(): string|Htmlable
    {
        return RegistrationApplication::KINDS[self::kindFrom($this->kind)];
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getTableQuery(): Builder
    {
        return RegistrationApplicationResource::getEloquentQuery()->where('kind', self::kindFrom($this->kind));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('mohon')
                ->label('Permohonan baharu')
                ->icon(Heroicon::OutlinedPlus)
                ->color('primary')
                ->visible(fn (): bool => auth()->user()->nurse_id !== null)
                ->disabled(fn (): bool => $this->blockReason() !== null)
                ->tooltip(fn (): ?string => $this->blockReason())
                ->action(function (): void {
                    $application = RegistrationWorkflow::start(auth()->user(), self::kindFrom($this->kind));

                    $this->redirect(RegistrationApplicationResource::getUrl('edit', ['record' => $application]));
                }),
        ];
    }

    /**
     * Why this user, as a nurse, cannot start an application of the open kind, or null when they can or are no nurse.
     */
    public function blockReason(): ?string
    {
        $nurse = auth()->user()->nurse;

        return $nurse instanceof Nurse ? once(fn (): ?string => ApplicationKind::for(self::kindFrom($this->kind))->block($nurse)) : null;
    }
}
