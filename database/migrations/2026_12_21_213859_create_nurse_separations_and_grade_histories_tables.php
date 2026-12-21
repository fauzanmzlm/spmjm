<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nurse_separations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('reason')->index();
            $table->date('effective_on')->index();
            $table->foreignId('grade_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('facility_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('previous_status');
            $table->boolean('user_was_active')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('nurse_grade_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_grade_id')->nullable()->constrained('grades')->nullOnDelete();
            $table->foreignId('to_grade_id')->nullable()->constrained('grades')->nullOnDelete();
            $table->date('effective_on')->index();
            $table->foreignId('facility_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nurse_grade_histories');
        Schema::dropIfExists('nurse_separations');
    }
};
