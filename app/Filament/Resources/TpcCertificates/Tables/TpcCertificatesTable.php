<?php

namespace App\Filament\Resources\TpcCertificates\Tables;

use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Models\TpcCertificate;
use App\Support\Labels;
use App\Support\Tpc\CertificateAccess;
use App\Support\Tpc\CertificateEligibility;
use App\Support\Tpc\CertificateRegister;
use App\Support\Tpc\CertificateWorkflow;
use App\Support\Workflow\ReasonField;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class TpcCertificatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tpc_no')->label(Labels::titleCase('No. TPC'))->weight('bold')->searchable()
                    ->description(fn (TpcCertificate $record): HtmlString => new HtmlString(PhoneLine::make($record->nurse->name).($record->is_elective ? 'Elektif' : ''))),
                TextColumn::make('nurse.name')->label(Labels::titleCase('Jururawat'))->searchable()->wrap()->visibleFrom('md'),
                TextColumn::make('facility.name')->label(Labels::titleCase('Fasiliti'))->searchable()->wrap()->visibleFrom('md')
                    ->hidden(fn (): bool => auth()->user()?->isRole('fasiliti') ?? true),
                TextColumn::make('starts_on')->label(Labels::titleCase('Sah dari'))->date('d/m/Y')->visibleFrom('md'),
                TextColumn::make('expires_on')->label(Labels::titleCase('Sah hingga'))->date('d/m/Y')->sortable()->visibleFrom('md'),
                TextColumn::make('status')->label(Labels::titleCase('Status'))->badge()
                    ->state(fn (TpcCertificate $record): string => $record->statusLabel())
                    ->color(fn (TpcCertificate $record): string => $record->statusColor()),
            ])
            ->filters([
                Filter::make('sijil_lama')
                    ->schema([Toggle::make('tunjuk')->label('Tunjuk sijil lama')->helperText('Sijil yang sudah diganti dengan sijil baharu.')])
                    ->query(fn (Builder $query, array $data): Builder => ($data['tunjuk'] ?? false) ? $query : $query->notReplaced())
                    ->indicateUsing(fn (array $data): ?string => ($data['tunjuk'] ?? false) ? 'Termasuk sijil lama' : null),
            ])
            ->recordUrl(fn (TpcCertificate $record): ?string => $record->application
                ? TpcCertificateApplicationResource::getUrl('view', ['record' => $record->application])
                : null)
            ->recordActions([self::cardAction(), self::renewAction(), self::cancelAction()])
            ->emptyStateIcon(Heroicon::OutlinedInbox)
            ->emptyStateHeading('Tiada sijil TPC')
            ->emptyStateDescription('Sijil muncul di sini selepas disahkan oleh Pendaftar.')
            ->defaultSort(fn (Builder $query): Builder => $query->soonestFirst());
    }

    private static function cardAction(): Action
    {
        return Action::make('kad')
            ->label('Kad')
            ->icon(Heroicon::OutlinedIdentification)
            ->color('gray')
            // On a phone there is room for one button; the card is also on the page that the row opens.
            ->extraAttributes(['class' => 'max-md:hidden'])
            ->visible(fn (TpcCertificate $record): bool => $record->application !== null && CertificateAccess::canOpenDocuments(auth()->user(), $record->application))
            ->url(fn (TpcCertificate $record): string => route('tpc.certificate.card', $record->application), shouldOpenInNewTab: true);
    }

    private static function renewAction(): Action
    {
        return Action::make('perbaharui')
            ->label('Perbaharui')
            ->extraAttributes(['class' => 'max-md:px-2'])
            ->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (TpcCertificate $record): bool => CertificateEligibility::canRenew(auth()->user(), $record))
            ->action(function (TpcCertificate $record, Component $livewire): void {
                try {
                    $application = CertificateWorkflow::start(auth()->user(), 'RT', $record->nurse);
                } catch (ValidationException $exception) {
                    self::explain($exception);

                    return;
                }

                $livewire->redirect(TpcCertificateApplicationResource::getUrl('edit', ['record' => $application]));
            });
    }

    private static function cancelAction(): Action
    {
        return Action::make('batalkan')
            ->label('Batalkan')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->outlined()
            ->visible(fn (TpcCertificate $record): bool => CertificateRegister::canCancel(auth()->user(), $record))
            ->modalHeading(fn (TpcCertificate $record): string => "Batalkan sijil {$record->tpc_no} {$record->nurse->name}?")
            ->modalDescription(fn (TpcCertificate $record): string => ($record->is_elective
                ? 'Mulai tarikh batal, kod QR pada kad akan menunjukkan "Dibatalkan".'
                : 'Tempat kuota yang diambil dilepaskan, kod QR pada kad akan menunjukkan "Dibatalkan", dan pembaharuan yang sedang berjalan ditutup.')
                .' Tindakan ini tidak boleh dibatalkan semula.')
            ->modalSubmitActionLabel('Batalkan sijil')
            ->schema([
                DatePicker::make('cancelled_on')
                    ->label(Labels::titleCase('Tarikh batal'))
                    ->default(today()->toDateString())
                    ->minDate(fn (TpcCertificate $record) => CertificateRegister::firstCancellationDay($record))
                    ->maxDate(today())
                    ->required()
                    ->validationMessages([
                        'required' => 'Medan ini wajib diisi.',
                        'after_or_equal' => 'Tarikh tidak boleh sebelum sijil dikeluarkan.',
                        'before_or_equal' => 'Tarikh tidak boleh pada masa hadapan.',
                    ]),
                ReasonField::make('Alasan', 'Fasiliti akan membaca alasan ini.'),
            ])
            ->action(function (TpcCertificate $record, array $data): void {
                try {
                    CertificateRegister::cancel(auth()->user(), $record, $data['cancelled_on'], $data['reason']);
                    Notification::make()->title('Sijil TPC dibatalkan')->success()->send();
                } catch (ValidationException $exception) {
                    self::explain($exception);
                }
            });
    }

    private static function explain(ValidationException $exception): void
    {
        Notification::make()->title(Arr::first(Arr::flatten($exception->errors())))->danger()->persistent()->send();
    }
}
