<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nurse_licenses', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->nullable()->after('status');
            $table->string('practice_place')->nullable()->after('year');
            $table->string('fax')->nullable()->after('practice_place');
            $table->string('apc_type')->nullable()->after('fax');
            $table->unsignedInteger('cpd_points')->nullable()->after('apc_type');
        });
    }

    public function down(): void
    {
        Schema::table('nurse_licenses', function (Blueprint $table) {
            $table->dropColumn([
                'year',
                'practice_place',
                'fax',
                'apc_type',
                'cpd_points',
            ]);
        });
    }
};
