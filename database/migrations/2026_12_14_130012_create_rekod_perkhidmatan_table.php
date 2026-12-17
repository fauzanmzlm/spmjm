<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekod_perkhidmatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jururawat_id')->constrained('jururawat');
            $table->foreignId('fasiliti_id')->constrained('fasiliti');
            $table->foreignId('gred_jawatan_id')->constrained('gred_jawatan');
            $table->foreignId('permohonan_kontrak_id')->nullable()->constrained('permohonan_kontrak');
            $table->string('jenis_lantikan');
            $table->date('tarikh_mula');
            $table->date('tarikh_tamat')->nullable();
            $table->foreignId('status_perkhidmatan_id')->constrained('status_perkhidmatan');
            $table->foreignId('dikemaskini_oleh')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekod_perkhidmatan');
    }
};
