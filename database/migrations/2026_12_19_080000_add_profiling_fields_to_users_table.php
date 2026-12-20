<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('nurse')->after('password');
            $table->foreignId('nurse_id')->nullable()->after('role');
            $table->foreignId('ward_id')->nullable()->after('nurse_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'nurse_id', 'ward_id']);
        });
    }
};
