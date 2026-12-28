<?php

namespace App\Filament\Resources\TpcCertificateApplications\Pages;

use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\TpcCertificateApplication;
use App\Models\TpcNurse;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Support\Labels;
use App\Support\Tpc\CertificateEligibility;
use App\Support\Tpc\CertificateSlots;
use App\Support\Tpc\CertificateWorkflow;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ListTpcCertificateApplications extends ListRecords
{
    /**
     * Picked instead of a nurse when the certificate to renew was issued before this system existed.
     */
    private const NOT_ON_RECORD = 'lama';

    protected static string $resource = TpcCertificateApplicationResource::class;

    #[Url(as: 'jenis')]
    public string $type = 'NT';

    /**
     * The address is typed by the user, so an unknown type falls back to new certificates.
     */
    public static function typeFrom(mixed $value): string
    {
        return is_string($value) && array_key_exists($value, TpcCertificateApplication::TYPES) ? $value : 'NT';
    }

    public function getTitle(): string|Htmlable
    {
        return TpcCertificateApplication::TYPES[self::typeFrom($this->type)];
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getSubheading(): string|Htmlable|null
    {
        $user = auth()->user();

        if (! $user->isRole('fasiliti') || ! $user->facility?->quotaForm()) {
            return null;
        }

        return CertificateSlots::for($user->facility)->summary().'. Jururawat asing yang belum dimasukkan ke dalam sistem tidak dikira.';
    }

    protected function getTableQuery(): Builder
    {
        return TpcCertificateApplicationResource::getEloquentQuery()->where('type', self::typeFrom($this->type));
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->quotaAction(),
            $this->startAction(),
        ];
    }

    /**
     * Why this facility cannot start an application of the open type, or null when it can.
     */
    public function blockReason(): ?string
    {
        return CertificateEligibility::facilityBlock(auth()->user()->facility, self::typeFrom($this->type));
    }

    private function startAction(): Action
    {
        return Action::make('mohon')
            ->label('Permohonan baharu')
            ->icon(Heroicon::OutlinedPlus)
            ->color('primary')
            ->visible(fn (): bool => auth()->user()->isRole('fasiliti'))
            ->disabled(fn (): bool => $this->blockReason() !== null)
            ->tooltip(fn (): ?string => $this->blockReason())
            ->modalHidden(fn (): bool => self::typeFrom($this->type) !== 'RT')
            ->modalHeading('Pembaharuan TPC untuk siapa?')
            ->modalSubmitActionLabel('Isi borang')
            ->schema(fn (): array => self::typeFrom($this->type) === 'RT' ? [$this->nurseField()] : [])
            ->action(function (array $data): void {
                $nurse = in_array($data['nurse'] ?? null, [null, self::NOT_ON_RECORD], true) ? null : TpcNurse::query()->findOrFail($data['nurse']);
                $application = CertificateWorkflow::start(auth()->user(), self::typeFrom($this->type), $nurse);

                $this->redirect(TpcCertificateApplicationResource::getUrl('edit', ['record' => $application]));
            });
    }

    private function nurseField(): Select
    {
        return Select::make('nurse')
            ->label(Labels::titleCase('Jururawat'))
            ->options(fn (): array => [
                self::NOT_ON_RECORD => 'Jururawat belum ada dalam sistem',
            ] + CertificateEligibility::renewableNurses(auth()->user()->facility)
                ->mapWithKeys(fn (TpcNurse $nurse): array => [$nurse->id => "{$nurse->tpc_no} · {$nurse->name}"])
                ->all())
            ->helperText('Senarai ini memaparkan jururawat yang sijilnya tamat dalam 4 bulan atau sudah tamat.')
            ->searchable()
            ->required()
            ->validationMessages(['required' => 'Pilih jururawat.', 'in' => 'Pilih jururawat daripada senarai.']);
    }

    /**
     * Without a place in the quota nothing can be applied for here, so lead the facility to the form that helps.
     */
    private function quotaAction(): Action
    {
        return Action::make('mohonKuota')
            ->label(fn (): string => TpcQuotaApplication::TYPES[$this->neededQuotaType()])
            ->icon(Heroicon::OutlinedArrowRight)
            ->color('gray')
            ->visible(fn (): bool => auth()->user()->isRole('fasiliti') && auth()->user()->facility?->quotaForm() && $this->blockReason() !== null)
            ->url(fn (): string => TpcQuotaApplicationResource::listUrl($this->neededQuotaType()));
    }

    /**
     * A full quota needs an addition, an ended one a renewal, and a facility that never had one a new quota.
     */
    private function neededQuotaType(): string
    {
        $facilityId = (int) auth()->user()->facility_id;

        return match (true) {
            TpcQuota::currentFor($facilityId) !== null => 'AK',
            TpcQuota::latestFor($facilityId) !== null => 'RK',
            default => 'NK',
        };
    }
}
