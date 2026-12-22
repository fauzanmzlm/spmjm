<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->mapTypes([
            'kerajaan' => '1',
            'swasta' => '2',
            'luar_negara' => '3',
            '1' => '1',
            '2' => '2',
            '3' => '3',
        ]);

        Schema::table('training_institutions', function (Blueprint $table) {
            $table->unsignedTinyInteger('type')->change();
        });

        Schema::table('nurses', function (Blueprint $table) {
            $table->unsignedTinyInteger('training_institution_type')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('training_institutions', function (Blueprint $table) {
            $table->string('type')->change();
        });

        Schema::table('nurses', function (Blueprint $table) {
            $table->string('training_institution_type')->nullable()->change();
        });

        $this->mapTypes([
            '1' => 'kerajaan',
            '2' => 'swasta',
            '3' => 'luar_negara',
        ]);
    }

    /**
     * @param  array<string, string>  $map
     */
    private function mapTypes(array $map): void
    {
        foreach ($map as $from => $to) {
            DB::table('training_institutions')->where('type', $from)->update(['type' => $to]);
            DB::table('nurses')->where('training_institution_type', $from)->update(['training_institution_type' => $to]);
        }
    }
};
