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
            $table->string('kind')->default('pendidikan')->after('specialization_id');
            $table->index(['nurse_id', 'kind']);
        });

        DB::table('nurse_qualifications')
            ->where('name', 'like', 'Pos Basik%')
            ->update(['kind' => 'pos_basik']);

        DB::table('nurse_qualifications')
            ->where('kind', 'pendidikan')
            ->update(['specialization_id' => null]);
    }

    public function down(): void
    {
        Schema::table('nurse_qualifications', function (Blueprint $table) {
            $table->dropIndex(['nurse_id', 'kind']);
            $table->dropColumn('kind');
        });
    }
};
