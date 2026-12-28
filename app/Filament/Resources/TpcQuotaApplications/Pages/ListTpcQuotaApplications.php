<?php

namespace App\Filament\Resources\TpcQuotaApplications\Pages;

use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;
use App\Support\Labels;
use App\Support\Tpc\LegacyQuota;
use App\Support\Tpc\QuotaEligibility;
use App\Support\Tpc\QuotaSubmission;
use App\Support\Tpc\QuotaWorkflow;
use App\Support\Workflow\AttachmentField;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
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
            self::correctLegacyQuotaAction(),
            self::registerLegacyQuotaAction(),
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

    private static function registerLegacyQuotaAction(): Action
    {
        return Action::make('daftarKuotaLama')
            ->label('Daftar kuota lama')
            ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
            ->color('gray')
            ->visible(fn (): bool => LegacyQuota::canRegister(auth()->user()))
            ->modalDescription('Untuk kuota yang diluluskan sebelum sistem ini digunakan. Selepas direkod, fasiliti boleh terus memohon TPC.')
            ->modalSubmitActionLabel('Rekod kuota')
            ->schema([
                Select::make('facility_id')
                    ->label('Fasiliti')
                    ->options(fn (): array => LegacyQuota::facilities()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->required(),
                ...self::legacyQuotaFields(),
                AttachmentField::make('letter_path', LegacyQuota::DIRECTORY)
                    ->label(Labels::titleCase('Salinan surat kelulusan'))
                    ->helperText('PDF, JPG atau PNG, maksimum 10 MB.')
                    ->required(),
            ])
            ->action(function (array $data): void {
                $quota = LegacyQuota::register(auth()->user(), $data);

                Notification::make()
                    ->title('Kuota lama direkod')
                    ->body(self::legacyQuotaSummary($quota))
                    ->success()
                    ->send();
            });
    }

    private static function correctLegacyQuotaAction(): Action
    {
        return Action::make('betulkanKuotaLama')
            ->label('Betulkan kuota lama')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->visible(fn (): bool => LegacyQuota::canRegister(auth()->user()) && LegacyQuota::correctable()->exists())
            ->modalDescription('Untuk kuota lama yang tersilap direkod. Kuota yang sudah berubah melalui permohonan yang diluluskan tidak disenaraikan.')
            ->modalSubmitActionLabel('Simpan')
            ->schema([
                Select::make('quota_id')
                    ->label('Kuota yang direkod')
                    ->options(fn (): array => LegacyQuota::correctable()->with('facility')->get()
                        ->mapWithKeys(fn (TpcQuota $quota): array => [$quota->id => "{$quota->facility->name} ({$quota->count} orang hingga {$quota->expires_on->format('d/m/Y')})"])
                        ->sort()
                        ->all())
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (mixed $state, Set $set): void {
                        $quota = LegacyQuota::correctable()->find($state);
                        $set('letter_no', $quota?->letter_no);
                        $set('count', $quota?->count);
                        $set('expires_on', $quota?->expires_on->toDateString());
                    }),
                Radio::make('change')
                    ->label('Tindakan')
                    ->options(['betulkan' => 'Betulkan butiran', 'padam' => 'Padam rekod ini'])
                    ->descriptions(['padam' => 'Jika kuota direkod untuk fasiliti yang salah.'])
                    ->default('betulkan')
                    ->required()
                    ->live(),
                Group::make([
                    ...self::legacyQuotaFields(),
                    AttachmentField::make('letter_path', LegacyQuota::DIRECTORY)
                        ->label(Labels::titleCase('Salinan surat kelulusan'))
                        ->helperText('Muat naik hanya jika salinan yang direkod juga salah.'),
                ])->visible(fn (Get $get): bool => filled($get('quota_id')) && $get('change') !== 'padam'),
            ])
            ->action(function (array $data): void {
                $quota = TpcQuota::query()->findOrFail($data['quota_id']);
                $isRemoval = $data['change'] === 'padam';

                try {
                    $isRemoval ? LegacyQuota::remove(auth()->user(), $quota) : LegacyQuota::correct(auth()->user(), $quota, $data);
                } catch (ValidationException $exception) {
                    Notification::make()->title(Arr::first(Arr::flatten($exception->errors())))->danger()->persistent()->send();

                    return;
                }

                Notification::make()
                    ->title($isRemoval ? 'Rekod kuota lama dipadam' : 'Kuota lama dibetulkan')
                    ->body($isRemoval ? $quota->facility->name : self::legacyQuotaSummary($quota))
                    ->success()
                    ->send();
            });
    }

    /**
     * @return list<Field>
     */
    private static function legacyQuotaFields(): array
    {
        return [
            TextInput::make('letter_no')->label(Labels::titleCase('No. surat kelulusan'))->maxLength(255)->required(),
            TextInput::make('count')->label(Labels::titleCase('Bilangan diluluskan'))->integer()->minValue(1)->maxValue(QuotaSubmission::MAX_COUNT)->required(),
            DatePicker::make('expires_on')->label(Labels::titleCase('Tarikh tamat'))->minDate(today())->maxDate(QuotaSubmission::latestDeclaredExpiry())->required()
                ->validationMessages(['before_or_equal' => QuotaSubmission::EXPIRY_TOO_FAR]),
        ];
    }

    private static function legacyQuotaSummary(TpcQuota $quota): string
    {
        return "{$quota->facility->name}: {$quota->count} orang, sah hingga {$quota->expires_on->format('d/m/Y')}.";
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
