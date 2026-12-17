<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('no_kad_pengenalan', 20)->nullable()->unique();
            $table->string('telefon', 20)->nullable();
            $table->foreignId('fasiliti_id')->nullable()->constrained('fasiliti');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fasiliti_id');
            $table->dropColumn(['no_kad_pengenalan', 'telefon']);
        });
    }
};
