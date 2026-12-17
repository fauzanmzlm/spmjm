<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('serahan_statistik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fasiliti_id')->constrained('fasiliti');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->string('status');
            $table->foreignId('dihantar_oleh')->nullable()->constrained('users');
            $table->foreignId('disahkan_oleh')->nullable()->constrained('users');
            $table->timestamp('disahkan_pada')->nullable();
            $table->timestamps();

            $table->unique(['fasiliti_id', 'tahun', 'bulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serahan_statistik');
    }
};
