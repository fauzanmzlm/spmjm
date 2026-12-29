<?php

namespace App\Filament\Pages;

use App\Filament\Resources\TpcCertificates\Tables\PhoneLine;
use App\Support\Labels;
use App\Support\SpmjmMenu;
use App\Support\Tpc\Prototype;
use App\Support\Tpc\QuotaAccess;
use App\Support\Tpc\ReasonField;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

/**
 * One screen of a module that is not built yet, shown with fictional data. Nothing here reads or writes records.
 *
 * @phpstan-import-type PrototypeField from Prototype
 * @phpstan-import-type PrototypeScreen from Prototype
 */
class PrototaipTpc extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.tpc.prototype';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'prototaip-tpc/{modul}/{skrin?}';

    #[Locked]
    public string $modul = '';

    #[Locked]
    public string $skrin = '';

    /**
     * What is typed into the form. It is never stored.
     *
     * @var array<string, mixed>
     */
    public array $data = [];

    public static function canAccess(): bool
    {
        return Prototype::enabled() && QuotaAccess::canViewModule(auth()->user());
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'prototaip-tpc';
    }

    public function mount(string $modul, string $skrin = Prototype::DEFAULT_SCREEN): void
    {
        abort_unless(Prototype::covers($modul) && array_key_exists($skrin, Prototype::screens($modul)), 404);
        abort_unless(Prototype::canOpen(auth()->user(), $modul), 403);

        $this->modul = $modul;
        $this->skrin = $skrin;
        $this->form->fill();
    }

    public function getTitle(): string|Htmlable
    {
        return $this->screen()['title'];
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->screen()['reference'] ?? null;
    }

    public function getBreadcrumbs(): array
    {
        $title = $this->screen()['title'];

        return $this->skrin === Prototype::DEFAULT_SCREEN ? [] : [
            $this->screenUrl(Prototype::DEFAULT_SCREEN) => SpmjmMenu::findItem($this->modul)['label'],
            $this->isApplicantForm() ? 'Borang permohonan' : $title,
        ];
    }

    /**
     * @return PrototypeScreen
     */
    public function screen(): array
    {
        return Prototype::screens($this->modul)[$this->skrin];
    }

    public function screenUrl(string $screen): string
    {
        return self::getUrl(['modul' => $this->modul, 'skrin' => $screen]);
    }

    /**
     * An applicant sends a form from its foot, and a bill is paid beside its amount. Every other step is taken from the
     * head of the page, as in the finished modules.
     */
    public function isApplicantForm(): bool
    {
        $screen = $this->screen();

        return isset($screen['fields']) && ! isset($screen['return']);
    }

    public function form(Schema $schema): Schema
    {
        $sections = $this->screen()['fields'] ?? [];

        return $schema->statePath('data')->components(array_map(
            fn (string $title, array $fields): Section => Section::make($title)
                ->columns(2)
                ->schema(array_map(self::field(...), $fields)),
            array_keys($sections),
            $sections,
        ));
    }

    public function table(Table $table): Table
    {
        $columns = $this->screen()['columns'] ?? [];

        return $table
            ->description($this->screen()['listNote'] ?? null)
            ->records(fn (): array => $this->screen()['rows'] ?? [])
            ->columns([
                TextColumn::make('rujukan')->label(Labels::titleCase('No. rujukan'))->weight('bold')
                    ->description(fn (array $record): ?HtmlString => PhoneLine::make($record['nama'])),
                ...array_map(
                    fn (string $name, string $label): TextColumn => TextColumn::make($name)->label(Labels::titleCase($label))->wrap()->visibleFrom('md'),
                    array_keys($columns),
                    $columns,
                ),
                TextColumn::make('status')->label('Status')->badge()->color(fn (array $record): string => $record['warna']),
                TextColumn::make('dihantar')->label('Dihantar')->visibleFrom('md'),
            ])
            ->recordUrl(fn (array $record): string => $this->screenUrl($record['skrin']))
            ->paginated(false);
    }

    public function seterusnyaAction(): Action
    {
        $next = $this->screen()['next'] ?? null;

        return Action::make('seterusnya')
            ->label($next['label'] ?? null)
            ->color('primary')
            ->visible($next !== null)
            ->action(fn () => $this->open($next['screen'], $next['saves'] ?? false));
    }

    public function pulangkanAction(): Action
    {
        $return = $this->screen()['return'] ?? null;

        return Action::make('pulangkan')
            ->label($return['label'] ?? null)
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('warning')
            ->outlined()
            ->visible($return !== null)
            ->modalHeading($return['heading'] ?? null)
            ->modalSubmitActionLabel($return['label'] ?? null)
            ->schema([ReasonField::make('Alasan', $return['helperText'] ?? '')])
            ->action(fn () => $this->open($return['screen'], isSaving: true));
    }

    protected function getHeaderActions(): array
    {
        return $this->isApplicantForm() || isset($this->screen()['payment']) ? [] : [$this->pulangkanAction(), $this->seterusnyaAction()];
    }

    /**
     * Go to the screen a step leads to, and say that a step which would be recorded was not.
     */
    private function open(string $screen, bool $isSaving): void
    {
        if ($isSaving) {
            Notification::make()->title('Prototaip: tiada data disimpan')->info()->send();
        }

        $this->redirect($this->screenUrl($screen));
    }

    /**
     * @param  PrototypeField  $field
     */
    private static function field(array $field): Field
    {
        $name = Str::slug($field['label'], '_');

        $input = match ($field['type'] ?? 'text') {
            'textarea' => Textarea::make($name)->rows(3)->columnSpanFull(),
            'date' => DatePicker::make($name),
            'select' => Select::make($name)->options(array_combine($field['options'], $field['options'])),
            'check' => Checkbox::make($name)->columnSpanFull(),
            default => TextInput::make($name),
        };

        return $input
            ->label(Labels::titleCase($field['label']))
            ->default($field['value'])
            ->markAsRequired(! ($field['isOptional'] ?? false))
            ->helperText($field['helperText'] ?? null);
    }
}
