<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nurse_qualifications', function (Blueprint $table) {
            $table->foreignId('qualification_level_id')
                ->nullable()
                ->after('academic_qualification_id')
                ->constrained('qualification_levels')
                ->nullOnDelete();
        });

        $now = now();

        foreach ($this->levels() as $level) {
            DB::table('qualification_levels')->updateOrInsert(
                ['code' => $level['code']],
                [
                    'name' => $level['name'],
                    'sort_order' => $level['sort_order'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        $postBasicLevelId = DB::table('qualification_levels')->where('code', 'POS_BASIK')->value('id');

        $rows = DB::table('nurse_qualifications')->where('kind', 'pos_basik')->get();

        foreach ($rows as $row) {
            $specializationName = $row->specialization_id
                ? DB::table('specializations')->where('id', $row->specialization_id)->value('name')
                : null;
            $field = filled($row->field) ? $row->field : ($specializationName ?: $row->name);
            $qualifiedAt = $row->qualified_at ?: ($row->year ? sprintf('%04d-01-01', $row->year) : null);

            DB::table('nurse_qualifications')->where('id', $row->id)->update([
                'kind' => 'ikhtisas',
                'qualification_level_id' => $postBasicLevelId,
                'name' => 'POS BASIK',
                'field' => $field,
                'qualified_at' => $qualifiedAt,
                'year' => $row->year ?: ($qualifiedAt ? (int) substr((string) $qualifiedAt, 0, 4) : null),
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $postBasicLevelId = DB::table('qualification_levels')->where('code', 'POS_BASIK')->value('id');

        if ($postBasicLevelId) {
            $rows = DB::table('nurse_qualifications')
                ->where('kind', 'ikhtisas')
                ->where('qualification_level_id', $postBasicLevelId)
                ->whereNotNull('specialization_id')
                ->get();

            foreach ($rows as $row) {
                DB::table('nurse_qualifications')->where('id', $row->id)->update([
                    'kind' => 'pos_basik',
                    'qualification_level_id' => null,
                    'name' => $row->field ?: $row->name,
                    'field' => null,
                    'qualified_at' => null,
                ]);
            }
        }

        Schema::table('nurse_qualifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('qualification_level_id');
        });
    }

    /**
     * @return list<array{code: string, name: string, sort_order: int}>
     */
    private function levels(): array
    {
        return [
            ['code' => 'SIJIL', 'name' => 'SIJIL', 'sort_order' => 1],
            ['code' => 'DIPLOMA', 'name' => 'DIPLOMA', 'sort_order' => 2],
            ['code' => 'DIPLOMA_LANJUTAN', 'name' => 'DIPLOMA LANJUTAN', 'sort_order' => 3],
            ['code' => 'SARJANA_MUDA', 'name' => 'SARJANA MUDA', 'sort_order' => 4],
            ['code' => 'SARJANA', 'name' => 'SARJANA', 'sort_order' => 5],
            ['code' => 'PHD', 'name' => 'PHD', 'sort_order' => 6],
            ['code' => 'POS_BASIK', 'name' => 'POS BASIK', 'sort_order' => 7],
        ];
    }
};
