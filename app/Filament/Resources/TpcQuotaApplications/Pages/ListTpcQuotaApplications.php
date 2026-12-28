<?php

namespace App\Filament\Resources\TpcQuotaApplications\Pages;

use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Support\Tpc\QuotaEligibility;
use App\Support\Tpc\QuotaWorkflow;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ListTpcQuotaApplications extends ListRecords
{
    protected static string $resource = TpcQuotaApplicationResource::class;

    #[Url(as: 'jenis')]
    public string $type = 'NK';

    /**
     * The address is typed by the user, so an unknown type falls back to new quotas.
     */
    public static function typeFrom(mixed $value): string
    {
        return is_string($value) && array_key_exists($value, TpcQuotaApplication::TYPES) ? $value : 'NK';
    }

    public function getTitle(): string|Htmlable
    {
        return TpcQuotaApplication::TYPES[self::typeFrom($this->type)];
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getSubheading(): string|Htmlable|null
    {
        $user = auth()->user();

        if (! $user->isRole('fasiliti')) {
            return null;
        }

        if (! $user->facility?->quotaForm()) {
            return null;
        }

        $current = TpcQuota::currentFor($user->facility_id);
        $latest = TpcQuota::latestFor($user->facility_id);

        return implode('. ', array_filter([
            $current
                ? "Kuota semasa: {$current->count} orang · sah hingga {$current->expires_on->format('d/m/Y')}"
                : 'Tiada kuota aktif dalam sistem.',
            $latest?->starts_on?->isAfter(today())
                ? "Tempoh baharu: {$latest->count} orang mulai {$latest->starts_on->format('d/m/Y')}"
                : null,
        ]));
    }

    protected function getTableQuery(): Builder
    {
        return TpcQuotaApplicationResource::getEloquentQuery()->where('type', self::typeFrom($this->type));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('mohon')
                ->label('Permohonan baharu')
                ->icon(Heroicon::OutlinedPlus)
                ->color('primary')
                ->visible(fn (): bool => auth()->user()->isRole('fasiliti'))
                ->disabled(fn (): bool => $this->blockReason() !== null)
                ->tooltip(fn (): ?string => $this->blockReason())
                ->action(function (): void {
                    $application = QuotaWorkflow::start(auth()->user(), self::typeFrom($this->type));

                    $this->redirect(TpcQuotaApplicationResource::getUrl('edit', ['record' => $application]));
                }),
        ];
    }

    /**
     * Why this facility cannot start an application of the open type, or null when it can.
     */
    public function blockReason(): ?string
    {
        $facility = auth()->user()->facility;

        return $facility
            ? QuotaEligibility::blockReason($facility, self::typeFrom($this->type))
            : QuotaEligibility::NOT_ELIGIBLE;
    }
}
