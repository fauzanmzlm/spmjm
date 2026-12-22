<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nurse_cpd_records', function (Blueprint $table) {
            $table->unsignedInteger('points')->nullable()->after('hours');
            $table->string('source')->nullable()->after('status');
            $table->string('external_id')->nullable()->after('source');
            $table->timestamp('synced_at')->nullable()->after('external_id');
            $table->unique(['nurse_id', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('nurse_cpd_records', function (Blueprint $table) {
            $table->dropUnique(['nurse_id', 'external_id']);
            $table->dropColumn(['points', 'source', 'external_id', 'synced_at']);
        });
    }
};
