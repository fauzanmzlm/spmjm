<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semakan_permohonan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_kontrak_id')->constrained('permohonan_kontrak');
            $table->string('lapisan');
            $table->string('keputusan');
            $table->text('catatan')->nullable();
            $table->foreignId('disemak_oleh')->nullable()->constrained('users');
            $table->timestamp('disemak_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semakan_permohonan');
    }
};
