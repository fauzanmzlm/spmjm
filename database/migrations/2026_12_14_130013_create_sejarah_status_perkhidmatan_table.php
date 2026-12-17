<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sejarah_status_perkhidmatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekod_perkhidmatan_id')->constrained('rekod_perkhidmatan');
            $table->foreignId('status_lama_id')->nullable()->constrained('status_perkhidmatan');
            $table->foreignId('status_baharu_id')->constrained('status_perkhidmatan');
            $table->string('sebab')->nullable();
            $table->string('sumber');
            $table->foreignId('direkod_oleh')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sejarah_status_perkhidmatan');
    }
};
