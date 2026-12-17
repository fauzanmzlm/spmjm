<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_pengambilan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_kontrak_id')->unique()->constrained('permohonan_kontrak');
            $table->string('no_rujukan', 40)->unique();
            $table->string('tajuk');
            $table->timestamp('dijana_pada');
            $table->timestamp('dicetak_pada')->nullable();
            $table->foreignId('dicetak_oleh')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_pengambilan');
    }
};
