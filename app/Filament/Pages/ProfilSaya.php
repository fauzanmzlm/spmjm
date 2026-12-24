<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Nurses\NurseResource;
use App\Filament\Resources\Nurses\Pages\ViewNurse;
use App\Models\Nurse;
use App\Support\ApprovalService;
use App\Support\Labels;
use App\Support\NurseProfile;
use App\Support\NurseProfileTabs;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

class ProfilSaya extends Page
{
    protected string $view = 'filament.pages.profil-saya';

    protected static ?string $navigationLabel = 'Profil Saya';

    protected static ?string $title = 'Profil Saya';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    protected static ?int $navigationSort = 1;

    public ?Nurse $nurse = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isRole('nurse') ?? false;
    }

    public function mount(): void
    {
        $this->nurse = auth()->user()?->nurse()->with([
            'grade',
            'ward',
            'facility',
            'licenses.licenseType',
            'placements.ward',
            'placements.facility',
            'documents.documentType',
            'currentPlacement',
            'professionalQualifications.specialization',
        ])->first();
        abort_unless($this->nurse, 403);
    }

    /**
     * @return array<string, mixed>
     */
    public function getProfile(): array
    {
        return NurseProfile::present($this->nurse, auth()->user());
    }

    public function content(Schema $schema): Schema
    {
        if (! $this->nurse instanceof Nurse) {
            return $schema;
        }

        return $schema->components(NurseProfileTabs::components(
            $this->nurse,
            $this->getProfile(),
            ViewNurse::class,
        ));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihatPenuh')
                ->label(Labels::titleCase('Buka profil penuh'))
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (): string => NurseResource::getUrl('view', ['record' => $this->nurse])),
            Action::make('hantar')
                ->label(Labels::titleCase('Hantar kemaskini'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('primary')
                ->schema([
                    TextInput::make('phone')->label(Labels::titleCase('No. telefon bimbit'))->default(fn () => $this->nurse?->phone)->required(),
                    TextInput::make('email')->label(Labels::titleCase('E-mel'))->email()->default(fn () => $this->nurse?->email),
                    Textarea::make('address')->label(Labels::titleCase('Alamat'))->default(fn () => $this->nurse?->address),
                    TextInput::make('emergency_name')->label(Labels::titleCase('Nama waris'))->default(fn () => $this->nurse?->emergency_name),
                    TextInput::make('emergency_phone')->label(Labels::titleCase('Telefon waris'))->default(fn () => $this->nurse?->emergency_phone),
                ])
                ->action(function (array $data): void {
                    try {
                        ApprovalService::submitProfile($this->nurse, auth()->user(), $data);
                        Notification::make()->title('Permintaan dihantar untuk pengesahan.')->success()->send();
                    } catch (RuntimeException $exception) {
                        Notification::make()->title($exception->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
