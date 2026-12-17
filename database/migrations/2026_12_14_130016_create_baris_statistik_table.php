<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baris_statistik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('serahan_statistik_id')->constrained('serahan_statistik');
            $table->foreignId('gred_jawatan_id')->constrained('gred_jawatan');
            $table->string('jenis_lantikan');
            $table->unsignedInteger('bilangan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baris_statistik');
    }
};
