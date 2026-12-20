<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apc_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();

        DB::table('apc_types')->insert([
            ['code' => 'JB', 'name' => 'Jururawat Berdaftar', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'JM', 'name' => 'Jururawat Masyarakat', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'PJ', 'name' => 'Penolong Jururawat', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'BD', 'name' => 'Bidan', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('apc_types');
    }
};
