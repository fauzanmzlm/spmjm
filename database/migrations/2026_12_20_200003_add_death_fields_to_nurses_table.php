<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nurses', function (Blueprint $table) {
            $table->date('died_on')->nullable()->after('current_status');
            $table->text('death_notes')->nullable()->after('died_on');
        });
    }

    public function down(): void
    {
        Schema::table('nurses', function (Blueprint $table) {
            $table->dropColumn(['died_on', 'death_notes']);
        });
    }
};
