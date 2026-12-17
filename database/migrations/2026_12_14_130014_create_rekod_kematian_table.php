<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekod_kematian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jururawat_id')->unique()->constrained('jururawat');
            $table->date('tarikh_kematian')->nullable();
            $table->string('no_rujukan_jpn')->nullable();
            $table->timestamp('diterima_pada')->nullable();
            $table->string('padanan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekod_kematian');
    }
};
