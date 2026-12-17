<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_permohonan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_kontrak_id')->constrained('permohonan_kontrak');
            $table->string('jenis_dokumen');
            $table->string('nama_fail');
            $table->string('laluan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_permohonan');
    }
};
