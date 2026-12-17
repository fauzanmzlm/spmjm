<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iklan_pengambilan', function (Blueprint $table) {
            $table->id();
            $table->string('rujukan', 40)->unique();
            $table->string('tajuk');
            $table->foreignId('fasiliti_id')->nullable()->constrained('fasiliti');
            $table->foreignId('gred_jawatan_id')->constrained('gred_jawatan');
            $table->unsignedInteger('kuota')->default(1);
            $table->date('tarikh_buka');
            $table->date('tarikh_tutup');
            $table->text('pra_syarat')->nullable();
            $table->string('status');
            $table->foreignId('dicipta_oleh')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iklan_pengambilan');
    }
};
