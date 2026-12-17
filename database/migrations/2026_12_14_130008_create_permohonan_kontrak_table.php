<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permohonan_kontrak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iklan_pengambilan_id')->constrained('iklan_pengambilan');
            $table->foreignId('jururawat_id')->constrained('jururawat');
            $table->foreignId('fasiliti_dipohon_id')->nullable()->constrained('fasiliti');
            $table->timestamp('tarikh_mohon');
            $table->string('status');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['iklan_pengambilan_id', 'jururawat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permohonan_kontrak');
    }
};
