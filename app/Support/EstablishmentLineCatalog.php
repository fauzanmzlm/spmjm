<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Warrant post lines of BKJ-BOR-AHK 2 and the grades that fill each of them.
 *
 * A post line can be filled by several grades: e.g. U41 posts are held by U9 Post-Reg, U9 Pre-Reg and U10 Fleksi,
 * and U5/U6/U7 posts by U5, U6 KUP/TBK1 and U7 TBK2. Each grade fills exactly one line.
 */
class EstablishmentLineCatalog
{
    /**
     * @return list<array{code: string, name: string, category: string, grades: list<string>}>
     */
    public static function lines(): array
    {
        return [
            ['code' => 'PENGARAH', 'name' => 'Pengarah', 'category' => 'jururawat', 'grades' => ['JURURAWAT|PENGARAH', 'JURURAWAT|JUSA-C']],
            ['code' => 'U14-TP', 'name' => 'Timbalan Pengarah U14', 'category' => 'jururawat', 'grades' => ['JURURAWAT|U14-TP']],
            ['code' => 'U14', 'name' => 'Jururawat U14', 'category' => 'jururawat', 'grades' => ['JURURAWAT|U14']],
            ['code' => 'U13', 'name' => 'Jururawat U13', 'category' => 'jururawat', 'grades' => ['JURURAWAT|U13']],
            ['code' => 'U12', 'name' => 'Jururawat U12', 'category' => 'jururawat', 'grades' => ['JURURAWAT|U12']],
            ['code' => 'U10-HAKIKI', 'name' => 'Jururawat U10 (Hakiki)', 'category' => 'jururawat', 'grades' => ['JURURAWAT|U10-HAKIKI']],
            ['code' => 'U42', 'name' => 'Jururawat U9 (U42)', 'category' => 'jururawat', 'grades' => ['JURURAWAT|U9-U42']],
            ['code' => 'U41', 'name' => 'Jururawat U9 (U41)', 'category' => 'jururawat', 'grades' => ['JURURAWAT|U10-FLEKSI', 'JURURAWAT|U9-POST', 'JURURAWAT|U9-PRE', 'JURURAWAT|U9-KONTRAK-INTERIM']],
            ['code' => 'U7', 'name' => 'Jururawat U7', 'category' => 'jururawat', 'grades' => ['JURURAWAT|U7']],
            ['code' => 'U6-U7', 'name' => 'Jururawat U6/U7', 'category' => 'jururawat', 'grades' => ['JURURAWAT|U6']],
            ['code' => 'U5-U6-U7', 'name' => 'Jururawat U5/U6/U7', 'category' => 'jururawat', 'grades' => ['JURURAWAT|U7-TBK2', 'JURURAWAT|U6-TBK1', 'JURURAWAT|U5']],
            ['code' => 'U5-KONTRAK', 'name' => 'Jururawat U5 (Kontrak)', 'category' => 'kontrak', 'grades' => ['JURURAWAT_KONTRAK|U5-KONTRAK', 'JURURAWAT_KONTRAK|U5-KONTRAK-INTERIM', 'JURURAWAT_KONTRAK|U5-KONTRAK-ILKKM', 'JURURAWAT_KONTRAK|U5-KONTRAK-BUKAN-ILKKM']],
            ['code' => 'JM-U12', 'name' => 'Jururawat Masyarakat U12', 'category' => 'jm', 'grades' => ['JURURAWAT_MASYARAKAT|U12']],
            ['code' => 'JM-U4', 'name' => 'Jururawat Masyarakat U4', 'category' => 'jm', 'grades' => ['JURURAWAT_MASYARAKAT|U4']],
            ['code' => 'JM-U3', 'name' => 'Jururawat Masyarakat U3', 'category' => 'jm', 'grades' => ['JURURAWAT_MASYARAKAT|U3']],
            ['code' => 'JM-U2-U3', 'name' => 'Jururawat Masyarakat U2/U3', 'category' => 'jm', 'grades' => ['JURURAWAT_MASYARAKAT|U2']],
            ['code' => 'JM-U1-U2-U3', 'name' => 'Jururawat Masyarakat U1/U2/U3', 'category' => 'jm', 'grades' => ['JURURAWAT_MASYARAKAT|U3-TBK2', 'JURURAWAT_MASYARAKAT|U2-TBK1', 'JURURAWAT_MASYARAKAT|U1']],
            ['code' => 'JSPS', 'name' => 'Jawatan Sementara Perubahan Skim (JSPS)', 'category' => 'lain', 'grades' => ['JSPS|U1']],
            ['code' => 'PJ-U14', 'name' => 'Penolong Jururawat U14', 'category' => 'pj', 'grades' => ['PENOLONG_JURURAWAT|U14']],
            ['code' => 'PJ-U11', 'name' => 'Penolong Jururawat U11', 'category' => 'pj', 'grades' => ['PENOLONG_JURURAWAT|U11']],
            ['code' => 'BT-U14', 'name' => 'Bidan Terlatih U14', 'category' => 'bidan', 'grades' => ['BIDAN_TERLATIH|U14']],
            ['code' => 'BT-U11', 'name' => 'Bidan Terlatih U11', 'category' => 'bidan', 'grades' => ['BIDAN_TERLATIH|U11']],
            ['code' => 'PPP-U7', 'name' => 'PPP U7 (Jawatan Fleksi)', 'category' => 'lain', 'grades' => ['PPP|U7']],
            ['code' => 'PPP-U6', 'name' => 'PPP U6 (Jawatan Fleksi)', 'category' => 'lain', 'grades' => ['PPP|U6']],
        ];
    }

    /**
     * Create or update the lines and attach each catalogued grade that is not already on a line.
     */
    public static function sync(): void
    {
        DB::transaction(function (): void {
            $now = now();
            $gradeIds = DB::table('grades')
                ->join('service_schemes', 'service_schemes.id', '=', 'grades.service_scheme_id')
                ->get(['grades.id', 'grades.code', 'service_schemes.code as scheme_code'])
                ->mapWithKeys(fn (object $grade): array => [$grade->scheme_code.'|'.$grade->code => $grade->id]);

            foreach (self::lines() as $order => $line) {
                DB::table('establishment_lines')->updateOrInsert(
                    ['code' => $line['code']],
                    [
                        'name' => $line['name'],
                        'category' => $line['category'],
                        'sort_order' => $order + 1,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                );

                $lineId = DB::table('establishment_lines')->where('code', $line['code'])->value('id');

                foreach ($line['grades'] as $gradeKey) {
                    $gradeId = $gradeIds[$gradeKey] ?? null;

                    if (! $gradeId || DB::table('establishment_line_grade')->where('grade_id', $gradeId)->exists()) {
                        continue;
                    }

                    DB::table('establishment_line_grade')->insert([
                        'establishment_line_id' => $lineId,
                        'grade_id' => $gradeId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }
}
