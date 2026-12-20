<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nurse_qualifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('professional_qualification_id');
        });

        Schema::dropIfExists('professional_qualifications');
    }

    public function down(): void
    {
        Schema::create('professional_qualifications', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('nurse_qualifications', function (Blueprint $table) {
            $table->foreignId('professional_qualification_id')
                ->nullable()
                ->after('academic_qualification_id')
                ->constrained('professional_qualifications')
                ->nullOnDelete();
        });
    }
};
