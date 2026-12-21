<?php

use App\Support\EstablishmentLineCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('establishment_lines', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('category');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('establishment_line_grade', function (Blueprint $table) {
            $table->id();
            $table->foreignId('establishment_line_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grade_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('establishments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->foreignId('establishment_line_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('posts')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['facility_id', 'establishment_line_id']);
        });

        EstablishmentLineCatalog::sync();
    }

    public function down(): void
    {
        Schema::dropIfExists('establishments');
        Schema::dropIfExists('establishment_line_grade');
        Schema::dropIfExists('establishment_lines');
    }
};
