<?php

namespace App\Support;

use App\Filament\Pages\CutiSakit;
use App\Filament\Pages\DashboardProfiling;
use App\Filament\Pages\Kelengkapan;
use App\Filament\Pages\KualitiData;
use App\Filament\Pages\Laporan;
use App\Filament\Pages\MeninggalDunia;
use App\Filament\Pages\ModulBelumDibina;
use App\Filament\Pages\PemisahanPerkhidmatan;
use App\Filament\Pages\Perjawatan;
use App\Filament\Pages\RetenBulanan;
use App\Filament\Pages\Statistik;
use App\Filament\Resources\AcademicQualifications\AcademicQualificationResource;
use App\Filament\Resources\ApcTypes\ApcTypeResource;
use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\Countries\CountryResource;
use App\Filament\Resources\DocumentChecklists\DocumentChecklistResource;
use App\Filament\Resources\DocumentTypes\DocumentTypeResource;
use App\Filament\Resources\Facilities\FacilityResource;
use App\Filament\Resources\Grades\GradeResource;
use App\Filament\Resources\IptTypes\IptTypeResource;
use App\Filament\Resources\JobTitles\JobTitleResource;
use App\Filament\Resources\LicenseTypes\LicenseTypeResource;
use App\Filament\Resources\MaritalStatuses\MaritalStatusResource;
use App\Filament\Resources\NurseCredentials\NurseCredentialResource;
use App\Filament\Resources\NurseLicenses\NurseLicenseResource;
use App\Filament\Resources\NursePlacements\NursePlacementResource;
use App\Filament\Resources\Nurses\NurseResource;
use App\Filament\Resources\NurseStatuses\NurseStatusResource;
use App\Filament\Resources\QualificationLevels\QualificationLevelResource;
use App\Filament\Resources\Races\RaceResource;
use App\Filament\Resources\RegistrationApplications\RegistrationApplicationResource;
use App\Filament\Resources\Religions\ReligionResource;
use App\Filament\Resources\ServiceSchemes\ServiceSchemeResource;
use App\Filament\Resources\Specializations\SpecializationResource;
use App\Filament\Resources\Sponsorships\SponsorshipResource;
use App\Filament\Resources\States\StateResource;
use App\Filament\Resources\StudyModes\StudyModeResource;
use App\Filament\Resources\TpcCertificateApplications\TpcCertificateApplicationResource;
use App\Filament\Resources\TpcCertificates\TpcCertificateResource;
use App\Filament\Resources\TpcQuotaApplications\TpcQuotaApplicationResource;
use App\Filament\Resources\TrainingInstitutions\TrainingInstitutionResource;
use App\Filament\Resources\TrainingTranscriptItems\TrainingTranscriptItemResource;
use App\Filament\Resources\TrainingTypes\TrainingTypeResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Wards\WardResource;
use App\Filament\Resources\WorkFields\WorkFieldResource;
use App\Models\User;
use App\Support\Registration\RegistrationAccess;
use App\Support\Tpc\QuotaAccess;
use Filament\Navigation\NavigationItem;
use Filament\Support\Icons\Heroicon;

class SpmjmMenu
{
    /**
     * @return list<array{label: string, icon: string, items: list<array{slug: string, label: string, screen?: string}>}>
     */
    public static function groups(): array
    {
        /** @var list<array{label: string, icon: string, items: list<array{slug: string, label: string, screen?: string}>}> $groups */
        $groups = config('spmjm.groups', []);

        return $groups;
    }

    public static function canSeeStaffModules(?User $user): bool
    {
        return $user?->isRole('matron', 'hr', 'auditor', 'admin') ?? false;
    }

    /**
     * @return array{slug: string, label: string, screen?: string, group: string}|null
     */
    public static function findItem(string $slug): ?array
    {
        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                if ($item['slug'] === $slug) {
                    return [
                        ...$item,
                        'group' => $group['label'],
                    ];
                }
            }
        }

        return null;
    }

    /**
     * @param  array{slug?: string, label?: string, screen?: string}  $item
     */
    public static function isPlaceholder(array $item): bool
    {
        return blank($item['screen'] ?? null);
    }

    /**
     * @param  array{slug: string, label?: string, screen?: string}  $item
     */
    public static function urlFor(array $item): string
    {
        $screen = $item['screen'] ?? null;

        if (blank($screen)) {
            return ModulBelumDibina::getUrl(['modul' => $item['slug']]);
        }

        return match ($screen) {
            'users' => UserResource::getUrl(),
            'facilities' => FacilityResource::getUrl(),
            'service-schemes' => ServiceSchemeResource::getUrl(),
            'grades' => GradeResource::getUrl(),
            'wards' => WardResource::getUrl(),
            'license-types' => LicenseTypeResource::getUrl(),
            'apc-types' => ApcTypeResource::getUrl(),
            'specializations' => SpecializationResource::getUrl(),
            'training-types' => TrainingTypeResource::getUrl(),
            'training-transcript-items' => TrainingTranscriptItemResource::getUrl(),
            'audit-logs' => AuditLogResource::getUrl(),
            'nurse-licenses' => NurseLicenseResource::getUrl(),
            'nurse-credentials' => NurseCredentialResource::getUrl(),
            'profiling-dashboard' => DashboardProfiling::getUrl(),
            'nurses' => NurseResource::getUrl(),
            'kelengkapan' => Kelengkapan::getUrl(),
            'kualiti-data' => KualitiData::getUrl(),
            'statistik' => Statistik::getUrl(),
            'perjawatan' => Perjawatan::getUrl(),
            'pemisahan-perkhidmatan' => PemisahanPerkhidmatan::getUrl(),
            'reten-bulanan' => RetenBulanan::getUrl(),
            'document-types' => DocumentTypeResource::getUrl(),
            'document-checklists' => DocumentChecklistResource::getUrl(),
            'qualification-levels' => QualificationLevelResource::getUrl(),
            'academic-qualifications' => AcademicQualificationResource::getUrl(),
            'work-fields' => WorkFieldResource::getUrl(),
            'job-titles' => JobTitleResource::getUrl(),
            'countries' => CountryResource::getUrl(),
            'states' => StateResource::getUrl(),
            'marital-statuses' => MaritalStatusResource::getUrl(),
            'nurse-statuses' => NurseStatusResource::getUrl(),
            'races' => RaceResource::getUrl(),
            'religions' => ReligionResource::getUrl(),
            'training-institutions' => TrainingInstitutionResource::getUrl(),
            'ipt-types' => IptTypeResource::getUrl(),
            'study-modes' => StudyModeResource::getUrl(),
            'sponsorships' => SponsorshipResource::getUrl(),
            'nurse-placements' => NursePlacementResource::getUrl(),
            'meninggal-dunia' => MeninggalDunia::getUrl(),
            'cuti-sakit' => CutiSakit::getUrl(),
            'laporan' => Laporan::getUrl(),
            'daftar-na' => RegistrationApplicationResource::listUrl('NA'),
            'daftar-nr' => RegistrationApplicationResource::listUrl('NR'),
            'kuota-nk' => TpcQuotaApplicationResource::listUrl('NK'),
            'kuota-rk' => TpcQuotaApplicationResource::listUrl('RK'),
            'kuota-ak' => TpcQuotaApplicationResource::listUrl('AK'),
            'sijil-nt' => TpcCertificateApplicationResource::listUrl('NT'),
            'sijil-rt' => TpcCertificateApplicationResource::listUrl('RT'),
            'sijil-et' => TpcCertificateApplicationResource::listUrl('ET'),
            'sijil-tpc' => TpcCertificateResource::getUrl(),
            default => ModulBelumDibina::getUrl(['modul' => $item['slug']]),
        };
    }

    /**
     * @param  array{slug?: string, label?: string, screen?: string}  $item
     */
    public static function canOpenItem(?User $user, array $item): bool
    {
        // The TPC screens follow their own rules: private facilities may open them, most KKM staff may not.
        if (in_array($item['screen'] ?? null, ['kuota-nk', 'kuota-rk', 'kuota-ak', 'sijil-nt', 'sijil-rt', 'sijil-et', 'sijil-tpc'], true)) {
            return QuotaAccess::canViewModule($user);
        }

        // Nurses apply for their own APC and RON, so these two are not for staff alone.
        if (in_array($item['screen'] ?? null, ['daftar-na', 'daftar-nr'], true)) {
            return RegistrationAccess::canViewModule($user, $item['screen'] === 'daftar-na' ? 'NA' : 'NR');
        }

        if (! self::canSeeStaffModules($user)) {
            return false;
        }

        return match ($item['screen'] ?? null) {
            'users' => $user?->isRole('admin') ?? false,
            'facilities', 'service-schemes', 'grades', 'wards', 'license-types', 'apc-types', 'specializations', 'training-types', 'training-transcript-items', 'document-types', 'qualification-levels', 'academic-qualifications', 'work-fields', 'job-titles', 'countries', 'states', 'marital-statuses', 'nurse-statuses', 'races', 'religions', 'training-institutions', 'ipt-types', 'study-modes', 'sponsorships' => AccessScope::canManageSettings($user),
            'audit-logs' => AccessScope::canViewAudit($user),
            'document-checklists' => $user?->isRole('hr', 'auditor', 'admin') ?? false,
            'perjawatan' => EstablishmentStatistics::canView($user),
            'meninggal-dunia' => AccessScope::canViewDeathRecords($user),
            'cuti-sakit' => AccessScope::canViewSickLeaveRecords($user),
            'pemisahan-perkhidmatan' => AccessScope::canViewWorkforceMovements($user),
            'reten-bulanan' => MonthlyReturnWorkflow::canView($user),
            'laporan' => AccessScope::canExport($user),
            default => true,
        };
    }

    /**
     * @return list<array{label: string, items: list<array{label: string, url: string, placeholder: bool}>}>
     */
    public static function dashboardModules(?User $user): array
    {
        $modules = [];

        foreach (self::groups() as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if (! self::canOpenItem($user, $item)) {
                    continue;
                }

                $items[] = [
                    'label' => $item['label'],
                    'url' => self::urlFor($item),
                    'placeholder' => self::isPlaceholder($item),
                ];
            }

            if ($items === []) {
                continue;
            }

            $modules[] = [
                'label' => $group['label'],
                'items' => $items,
            ];
        }

        return $modules;
    }

    /**
     * @return list<NavigationItem>
     */
    public static function placeholderNavigationItems(): array
    {
        $navigationItems = [];

        foreach (self::groups() as $group) {
            foreach ($group['items'] as $index => $item) {
                if (! self::isPlaceholder($item)) {
                    continue;
                }

                $navigationItems[] = self::placeholderNavigationItem(
                    $item,
                    $group['label'],
                    $group['icon'],
                    $index + 1,
                );
            }
        }

        return $navigationItems;
    }

    public static function icon(string $name): Heroicon
    {
        return match ($name) {
            'cog-6-tooth' => Heroicon::OutlinedCog6Tooth,
            'identification' => Heroicon::OutlinedIdentification,
            'clipboard-document-check' => Heroicon::OutlinedClipboardDocumentCheck,
            'academic-cap' => Heroicon::OutlinedAcademicCap,
            'building-office-2' => Heroicon::OutlinedBuildingOffice2,
            'banknotes' => Heroicon::OutlinedBanknotes,
            'document-text' => Heroicon::OutlinedDocumentText,
            'user-group' => Heroicon::OutlinedUserGroup,
            'scale' => Heroicon::OutlinedScale,
            'chart-bar' => Heroicon::OutlinedChartBar,
            default => Heroicon::OutlinedRectangleStack,
        };
    }

    /**
     * @param  array{slug: string, label: string, screen?: string}  $item
     */
    private static function placeholderNavigationItem(
        array $item,
        string $group,
        string $icon,
        int $sort,
    ): NavigationItem {
        $slug = $item['slug'];

        return NavigationItem::make($item['label'])
            ->key('spmjm-placeholder-'.$slug)
            ->group($group)
            ->icon(self::icon($icon))
            ->sort($sort)
            ->url(fn (): string => ModulBelumDibina::getUrl(['modul' => $slug]))
            ->visible(fn (): bool => self::canSeeStaffModules(auth()->user()))
            ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.modul')
                && request()->route('modul') === $slug);
    }
}
