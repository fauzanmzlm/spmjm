<?php

namespace App\Support;

use App\Models\Grade;
use App\Models\Nurse;
use App\Models\ServiceScheme;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class NursingGradeCatalog
{
    /**
     * @return list<array{code: string, name: string}>
     */
    public static function schemes(): array
    {
        return [
            ['code' => 'JURURAWAT', 'name' => 'Jururawat'],
            ['code' => 'JURURAWAT_KONTRAK', 'name' => 'Jururawat Kontrak'],
            ['code' => 'JURURAWAT_MASYARAKAT', 'name' => 'Jururawat Masyarakat'],
            ['code' => 'PENOLONG_JURURAWAT', 'name' => 'Penolong Jururawat'],
            ['code' => 'BIDAN_TERLATIH', 'name' => 'Bidan Terlatih'],
            ['code' => 'PPP', 'name' => 'PPP'],
            ['code' => 'JSPS', 'name' => 'JSPS'],
        ];
    }

    /**
     * @return list<array{scheme: string, code: string, name: string, ssm_code: ?string, sspa_code: ?string}>
     */
    public static function grades(): array
    {
        return [
            ['scheme' => 'JURURAWAT', 'code' => 'PENGARAH', 'name' => 'Pengarah', 'ssm_code' => null, 'sspa_code' => null],
            ['scheme' => 'JURURAWAT', 'code' => 'JUSA-C', 'name' => 'JUSA C', 'ssm_code' => null, 'sspa_code' => null],
            ['scheme' => 'JURURAWAT', 'code' => 'U14-TP', 'name' => 'Timbalan Pengarah U14 (U54)', 'ssm_code' => 'U54', 'sspa_code' => 'U14'],
            ['scheme' => 'JURURAWAT', 'code' => 'U14', 'name' => 'Jururawat U14 (U54)', 'ssm_code' => 'U54', 'sspa_code' => 'U14'],
            ['scheme' => 'JURURAWAT', 'code' => 'U13', 'name' => 'Jururawat U13 (U52)', 'ssm_code' => 'U52', 'sspa_code' => 'U13'],
            ['scheme' => 'JURURAWAT', 'code' => 'U12', 'name' => 'Jururawat U12 (U48)', 'ssm_code' => 'U48', 'sspa_code' => 'U12'],
            ['scheme' => 'JURURAWAT', 'code' => 'U10-HAKIKI', 'name' => 'Jururawat U10 (U44) Hakiki', 'ssm_code' => 'U44', 'sspa_code' => 'U10'],
            ['scheme' => 'JURURAWAT', 'code' => 'U10-FLEKSI', 'name' => 'Jururawat U10 (U44) Fleksi', 'ssm_code' => 'U44', 'sspa_code' => 'U10'],
            ['scheme' => 'JURURAWAT', 'code' => 'U9-U42', 'name' => 'Jururawat U9 (U42)', 'ssm_code' => 'U42', 'sspa_code' => 'U9'],
            ['scheme' => 'JURURAWAT', 'code' => 'U9-POST', 'name' => 'Jururawat U9 (U41) Post-Reg', 'ssm_code' => 'U41', 'sspa_code' => 'U9'],
            ['scheme' => 'JURURAWAT', 'code' => 'U9-PRE', 'name' => 'Jururawat U9 (U41) Pre-Reg', 'ssm_code' => 'U41', 'sspa_code' => 'U9'],
            ['scheme' => 'JURURAWAT', 'code' => 'U9-KONTRAK-INTERIM', 'name' => 'Jururawat U9 Kontrak Interim', 'ssm_code' => 'U41', 'sspa_code' => 'U9'],
            ['scheme' => 'JURURAWAT', 'code' => 'U7', 'name' => 'Jururawat U7 (U36)', 'ssm_code' => 'U36', 'sspa_code' => 'U7'],
            ['scheme' => 'JURURAWAT', 'code' => 'U7-TBK2', 'name' => 'Jururawat U7 (U36) TBK2', 'ssm_code' => 'U36', 'sspa_code' => 'U7'],
            ['scheme' => 'JURURAWAT', 'code' => 'U6', 'name' => 'Jururawat U6 (U32)', 'ssm_code' => 'U32', 'sspa_code' => 'U6'],
            ['scheme' => 'JURURAWAT', 'code' => 'U6-TBK1', 'name' => 'Jururawat U6 (U32) KUP/TBK1', 'ssm_code' => 'U32', 'sspa_code' => 'U6'],
            ['scheme' => 'JURURAWAT', 'code' => 'U5', 'name' => 'Jururawat U5 (U29)', 'ssm_code' => 'U29', 'sspa_code' => 'U5'],
            ['scheme' => 'JURURAWAT_KONTRAK', 'code' => 'U5-KONTRAK', 'name' => 'Jururawat U5 (U29) Kontrak', 'ssm_code' => 'U29', 'sspa_code' => 'U5'],
            ['scheme' => 'JURURAWAT_KONTRAK', 'code' => 'U5-KONTRAK-INTERIM', 'name' => 'Jururawat U5 Kontrak Interim', 'ssm_code' => 'U29', 'sspa_code' => 'U5'],
            ['scheme' => 'JURURAWAT_KONTRAK', 'code' => 'U5-KONTRAK-ILKKM', 'name' => 'Jururawat U5 Kontrak Tajaan ILKKM', 'ssm_code' => 'U29', 'sspa_code' => 'U5'],
            ['scheme' => 'JURURAWAT_KONTRAK', 'code' => 'U5-KONTRAK-BUKAN-ILKKM', 'name' => 'Jururawat U5 Kontrak Bukan ILKKM', 'ssm_code' => 'U29', 'sspa_code' => 'U5'],
            ['scheme' => 'JURURAWAT_MASYARAKAT', 'code' => 'U12', 'name' => 'Jururawat Masyarakat U12', 'ssm_code' => null, 'sspa_code' => 'U12'],
            ['scheme' => 'JURURAWAT_MASYARAKAT', 'code' => 'U4', 'name' => 'Jururawat Masyarakat U4 (U28)', 'ssm_code' => 'U28', 'sspa_code' => 'U4'],
            ['scheme' => 'JURURAWAT_MASYARAKAT', 'code' => 'U3', 'name' => 'Jururawat Masyarakat U3 (U26)', 'ssm_code' => 'U26', 'sspa_code' => 'U3'],
            ['scheme' => 'JURURAWAT_MASYARAKAT', 'code' => 'U3-TBK2', 'name' => 'Jururawat Masyarakat U3 (U26) TBK2', 'ssm_code' => 'U26', 'sspa_code' => 'U3'],
            ['scheme' => 'JURURAWAT_MASYARAKAT', 'code' => 'U2', 'name' => 'Jururawat Masyarakat U2 (U24)', 'ssm_code' => 'U24', 'sspa_code' => 'U2'],
            ['scheme' => 'JURURAWAT_MASYARAKAT', 'code' => 'U2-TBK1', 'name' => 'Jururawat Masyarakat U2 (U24) KUP/TBK1', 'ssm_code' => 'U24', 'sspa_code' => 'U2'],
            ['scheme' => 'JURURAWAT_MASYARAKAT', 'code' => 'U1', 'name' => 'Jururawat Masyarakat U1 (U19)', 'ssm_code' => 'U19', 'sspa_code' => 'U1'],
            ['scheme' => 'PENOLONG_JURURAWAT', 'code' => 'U14', 'name' => 'Penolong Jururawat U14', 'ssm_code' => 'U14', 'sspa_code' => null],
            ['scheme' => 'PENOLONG_JURURAWAT', 'code' => 'U11', 'name' => 'Penolong Jururawat U11', 'ssm_code' => 'U11', 'sspa_code' => null],
            ['scheme' => 'BIDAN_TERLATIH', 'code' => 'U14', 'name' => 'Bidan Terlatih U14', 'ssm_code' => 'U14', 'sspa_code' => null],
            ['scheme' => 'BIDAN_TERLATIH', 'code' => 'U11', 'name' => 'Bidan Terlatih U11', 'ssm_code' => 'U11', 'sspa_code' => null],
            ['scheme' => 'PPP', 'code' => 'U7', 'name' => 'PPP U7 (U36)', 'ssm_code' => 'U36', 'sspa_code' => 'U7'],
            ['scheme' => 'PPP', 'code' => 'U6', 'name' => 'PPP U6 (U32)', 'ssm_code' => 'U32', 'sspa_code' => 'U6'],
            ['scheme' => 'JSPS', 'code' => 'U1', 'name' => 'JSPS U1 (U19)', 'ssm_code' => 'U19', 'sspa_code' => 'U1'],
        ];
    }

    /**
     * @return array<string, array{scheme: string, code: string}>
     */
    public static function legacyGradeMap(): array
    {
        return [
            'U29' => ['scheme' => 'JURURAWAT', 'code' => 'U5'],
            'U32' => ['scheme' => 'JURURAWAT', 'code' => 'U6'],
            'U36' => ['scheme' => 'JURURAWAT', 'code' => 'U7'],
        ];
    }

    public static function sync(): void
    {
        DB::transaction(function (): void {
            $schemes = [];

            foreach (self::schemes() as $row) {
                $schemes[$row['code']] = ServiceScheme::query()->updateOrCreate(
                    ['code' => $row['code']],
                    ['name' => $row['name'], 'is_active' => true],
                );
            }

            self::convertLegacyGrades($schemes);

            $keptIds = [];

            foreach (self::grades() as $row) {
                $grade = Grade::query()->updateOrCreate(
                    [
                        'service_scheme_id' => $schemes[$row['scheme']]->id,
                        'code' => $row['code'],
                    ],
                    [
                        'name' => $row['name'],
                        'ssm_code' => $row['ssm_code'],
                        'sspa_code' => $row['sspa_code'],
                        'is_active' => true,
                    ],
                );

                $keptIds[] = $grade->id;
            }

            self::remapNursesFromLeftoverGrades($keptIds);

            Grade::query()
                ->whereNotIn('id', $keptIds)
                ->whereDoesntHave('nurses')
                ->delete();
        });
    }

    public static function grade(string $schemeCode, string $gradeCode): Grade
    {
        return Grade::query()
            ->where('code', $gradeCode)
            ->whereHas('serviceScheme', fn (Builder $query) => $query->where('code', $schemeCode))
            ->firstOrFail();
    }

    /**
     * @param  array<string, ServiceScheme>  $schemes
     */
    private static function convertLegacyGrades(array $schemes): void
    {
        foreach (self::legacyGradeMap() as $legacyCode => $target) {
            $legacy = Grade::query()->where('code', $legacyCode)->first();

            if ($legacy === null) {
                continue;
            }

            $definition = collect(self::grades())->first(
                fn (array $row): bool => $row['scheme'] === $target['scheme'] && $row['code'] === $target['code'],
            );

            if ($definition === null) {
                continue;
            }

            $existingTarget = Grade::query()
                ->where('service_scheme_id', $schemes[$target['scheme']]->id)
                ->where('code', $target['code'])
                ->where('id', '!=', $legacy->id)
                ->first();

            if ($existingTarget !== null) {
                Nurse::query()->where('grade_id', $legacy->id)->update(['grade_id' => $existingTarget->id]);
                DB::table('document_checklists')->where('grade_id', $legacy->id)->update(['grade_id' => $existingTarget->id]);
                $legacy->delete();

                continue;
            }

            $legacy->update([
                'service_scheme_id' => $schemes[$target['scheme']]->id,
                'code' => $definition['code'],
                'name' => $definition['name'],
                'ssm_code' => $definition['ssm_code'],
                'sspa_code' => $definition['sspa_code'],
                'is_active' => true,
            ]);
        }
    }

    /**
     * @param  list<int>  $keptIds
     */
    private static function remapNursesFromLeftoverGrades(array $keptIds): void
    {
        $leftovers = Grade::query()->whereNotIn('id', $keptIds)->get();

        foreach ($leftovers as $leftover) {
            $mapped = self::legacyGradeMap()[$leftover->code] ?? null;

            if ($mapped === null && filled($leftover->ssm_code)) {
                $mapped = self::legacyGradeMap()[$leftover->ssm_code] ?? null;
            }

            if ($mapped === null) {
                continue;
            }

            $target = self::grade($mapped['scheme'], $mapped['code']);
            Nurse::query()->where('grade_id', $leftover->id)->update(['grade_id' => $target->id]);
            DB::table('document_checklists')->where('grade_id', $leftover->id)->update(['grade_id' => $target->id]);
        }
    }
}
