<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jururawat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->nullable()->constrained('users');
            $table->string('no_kad_pengenalan', 20)->unique();
            $table->string('nama');
            $table->date('tarikh_lahir')->nullable();
            $table->string('jantina', 20)->nullable();
            $table->boolean('warganegara')->default(true);
            $table->string('no_pendaftaran', 30)->nullable()->index();
            $table->string('emel')->nullable();
            $table->string('telefon', 20)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jururawat');
    }
};
