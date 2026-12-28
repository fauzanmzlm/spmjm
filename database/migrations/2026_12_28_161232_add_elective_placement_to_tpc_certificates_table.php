<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tpc_certificates', function (Blueprint $table) {
            $table->boolean('is_elective')->default(false);
            $table->string('workplace')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tpc_certificates', function (Blueprint $table) {
            $table->dropColumn(['is_elective', 'workplace']);
        });
    }
};
