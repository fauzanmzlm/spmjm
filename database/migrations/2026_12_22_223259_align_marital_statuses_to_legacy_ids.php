<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropNurseForeignKey();

        $this->remapNurseMaritalStatuses([
            'BUJANG' => 1,
            'BERKAHWIN' => 2,
            'DUDA' => 3,
            'JANDA' => 4,
            'BALU' => 5,
            'BERCERAI' => 4,
        ]);

        $this->replaceStatuses([
            ['id' => 1, 'code' => 'BUJANG', 'name' => 'Bujang'],
            ['id' => 2, 'code' => 'BERKAHWIN', 'name' => 'Berkahwin'],
            ['id' => 3, 'code' => 'DUDA', 'name' => 'Duda'],
            ['id' => 4, 'code' => 'JANDA', 'name' => 'Janda'],
            ['id' => 5, 'code' => 'BALU', 'name' => 'Balu'],
        ]);

        $this->restoreNurseForeignKey();
        $this->resetAutoIncrement(6);
    }

    public function down(): void
    {
        $this->dropNurseForeignKey();

        $this->remapNurseMaritalStatuses([
            'BUJANG' => 1,
            'BERKAHWIN' => 2,
            'BERCERAI' => 3,
            'JANDA' => 3,
            'BALU' => 4,
            'DUDA' => 5,
        ]);

        $this->replaceStatuses([
            ['id' => 1, 'code' => 'BUJANG', 'name' => 'Bujang'],
            ['id' => 2, 'code' => 'BERKAHWIN', 'name' => 'Berkahwin'],
            ['id' => 3, 'code' => 'BERCERAI', 'name' => 'Bercerai'],
            ['id' => 4, 'code' => 'BALU', 'name' => 'Balu'],
            ['id' => 5, 'code' => 'DUDA', 'name' => 'Duda'],
        ]);

        $this->restoreNurseForeignKey();
        $this->resetAutoIncrement(6);
    }

    private function dropNurseForeignKey(): void
    {
        Schema::table('nurses', function (Blueprint $table) {
            $table->dropForeign(['marital_status_id']);
        });
    }

    private function restoreNurseForeignKey(): void
    {
        Schema::table('nurses', function (Blueprint $table) {
            $table->foreign('marital_status_id')->references('id')->on('marital_statuses')->nullOnDelete();
        });
    }

    /**
     * @param  array<string, int>  $codeToId
     */
    private function remapNurseMaritalStatuses(array $codeToId): void
    {
        $statuses = DB::table('marital_statuses')->pluck('code', 'id');

        foreach (DB::table('nurses')->whereNotNull('marital_status_id')->orderBy('id')->get(['id', 'marital_status_id']) as $nurse) {
            $code = $statuses[$nurse->marital_status_id] ?? null;
            $newId = is_string($code) ? ($codeToId[$code] ?? null) : null;

            DB::table('nurses')->where('id', $nurse->id)->update([
                'marital_status_id' => $newId,
            ]);
        }
    }

    /**
     * @param  list<array{id: int, code: string, name: string}>  $rows
     */
    private function replaceStatuses(array $rows): void
    {
        $now = now();

        DB::table('marital_statuses')->delete();

        foreach ($rows as $row) {
            DB::table('marital_statuses')->insert([
                'id' => $row['id'],
                'code' => $row['code'],
                'name' => $row['name'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function resetAutoIncrement(int $nextId): void
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'mysql') {
            $connection->statement('ALTER TABLE marital_statuses AUTO_INCREMENT = '.$nextId);

            return;
        }

        if ($driver === 'sqlite') {
            $connection->table('sqlite_sequence')->updateOrInsert(
                ['name' => 'marital_statuses'],
                ['seq' => $nextId - 1],
            );
        }
    }
};
