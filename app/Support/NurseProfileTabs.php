<?php

namespace App\Support;

use App\Filament\Resources\Nurses\RelationManagers\AcademicQualificationsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\ApcLicensesRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\CpdRecordsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\CredentialsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\EmployersRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\PlacementsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\ProfessionalQualificationsRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\SickLeavesRelationManager;
use App\Filament\Resources\Nurses\RelationManagers\WorkExperiencesRelationManager;
use App\Livewire\Nurses\TrainingTranscriptTable;
use App\Models\Nurse;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;

class NurseProfileTabs
{
    /**
     * @param  array<string, mixed>  $profile
     * @return array<int, Component>
     */
    public static function components(Nurse $nurse, array $profile, string $pageClass): array
    {
        return [
            View::make('filament.nurses.dossier-summary')
                ->viewData(['profile' => $profile]),
            View::make('filament.nurses.dossier-alerts')
                ->viewData(['profile' => $profile]),
            Tabs::make()
                ->contained(false)
                ->vertical()
                ->persistTabInQueryString('tab')
                ->extraAttributes(['class' => 'fi-nurse-profile-tabs'])
                ->tabs(self::tabs($nurse, $profile, $pageClass)),
        ];
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return array<int, Tab>
     */
    private static function tabs(Nurse $nurse, array $profile, string $pageClass): array
    {
        $tabs = [
            Tab::make(Labels::titleCase('Maklumat Peribadi'))
                ->icon(Heroicon::OutlinedIdentification)
                ->schema([
                    View::make('filament.nurses.dossier-info')
                        ->viewData(['profile' => $profile]),
                ]),
            Tab::make(Labels::titleCase('Perkhidmatan dan Pendaftaran'))
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->schema([
                    View::make('filament.nurses.dossier-service')
                        ->viewData(['profile' => $profile]),
                ]),
            Tab::make(Labels::titleCase('Maklumat Latihan'))
                ->icon(Heroicon::OutlinedAcademicCap)
                ->schema([
                    View::make('filament.nurses.dossier-training')
                        ->viewData(['profile' => $profile]),
                ]),
            Tab::make(Labels::titleCase('Kelayakan'))
                ->icon(Heroicon::OutlinedAcademicCap)
                ->schema([
                    self::relationManager($nurse, $pageClass, ProfessionalQualificationsRelationManager::class),
                    self::relationManager($nurse, $pageClass, AcademicQualificationsRelationManager::class),
                ]),
            Tab::make(Labels::titleCase('Pengalaman Bekerja'))
                ->icon(Heroicon::OutlinedBriefcase)
                ->schema([
                    self::relationManager($nurse, $pageClass, WorkExperiencesRelationManager::class),
                ]),
            Tab::make(Labels::titleCase('Latihan Transkrip'))
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->schema([
                    Livewire::make(TrainingTranscriptTable::class, [
                        'nurseId' => $nurse->id,
                    ])->key('training-transcript-table-'.$nurse->id),
                ]),
            Tab::make(Labels::titleCase('Majikan'))
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->schema([
                    self::relationManager($nurse, $pageClass, EmployersRelationManager::class),
                ]),
            Tab::make(Labels::titleCase('Cuti Sakit'))
                ->icon(Heroicon::OutlinedHeart)
                ->schema([
                    self::relationManager($nurse, $pageClass, SickLeavesRelationManager::class),
                ]),
            Tab::make(Labels::titleCase('Maklumat APC & Perkhidmatan'))
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->schema([
                    self::relationManager($nurse, $pageClass, ApcLicensesRelationManager::class),
                ]),
        ];

        $tabs = [
            ...$tabs,
            ...self::relationTabs($nurse, $pageClass, [
                CredentialsRelationManager::class,
                CpdRecordsRelationManager::class,
            ]),
        ];

        if (PlacementsRelationManager::canViewForRecord($nurse, $pageClass)) {
            $tabs[] = Tab::make(Labels::titleCase(PlacementsRelationManager::getTitle($nurse, $pageClass)))
                ->icon(PlacementsRelationManager::getIcon($nurse, $pageClass) ?? Heroicon::OutlinedMapPin)
                ->schema([
                    View::make('filament.nurses.dossier-placement-timeline')
                        ->viewData(['profile' => $profile]),
                    self::relationManager($nurse, $pageClass, PlacementsRelationManager::class),
                ]);
        }

        return [
            ...$tabs,
            ...self::relationTabs($nurse, $pageClass, [
                DocumentsRelationManager::class,
            ]),
        ];
    }

    /**
     * @param  array<int, class-string>  $managers
     * @return array<int, Tab>
     */
    private static function relationTabs(Nurse $nurse, string $pageClass, array $managers): array
    {
        $tabs = [];

        foreach ($managers as $managerClass) {
            if (! $managerClass::canViewForRecord($nurse, $pageClass)) {
                continue;
            }

            $tabs[] = Tab::make(Labels::titleCase($managerClass::getTitle($nurse, $pageClass)))
                ->icon($managerClass::getIcon($nurse, $pageClass))
                ->schema([
                    self::relationManager($nurse, $pageClass, $managerClass),
                ]);
        }

        return $tabs;
    }

    /**
     * @param  class-string  $managerClass
     */
    private static function relationManager(Nurse $nurse, string $pageClass, string $managerClass): Livewire
    {
        return Livewire::make(
            $managerClass,
            [
                'ownerRecord' => $nurse,
                'pageClass' => $pageClass,
                ...$managerClass::getDefaultProperties(),
            ],
        )->key($managerClass);
    }
}
