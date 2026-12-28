<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no')->nullable()->unique();
            $table->string('kind', 2);
            $table->foreignId('nurse_id')->constrained()->restrictOnDelete();
            $table->foreignId('facility_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('apc_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('draf');
            $table->string('category')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedTinyInteger('years')->default(1);
            $table->string('nurse_name')->nullable();
            $table->string('ic_no', 20)->nullable();
            $table->string('ljm_no')->nullable();
            $table->json('form_data')->nullable();
            $table->json('attachments')->nullable();
            $table->json('attachment_names')->nullable();
            $table->boolean('declaration_accepted')->default(false);
            $table->json('review_data')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('outcome_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->index(['kind', 'status']);
            $table->index(['nurse_id', 'status']);
        });

        Schema::create('registration_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_application_id')->constrained()->cascadeOnDelete();
            $table->string('step', 2);
            $table->string('action');
            $table->text('note')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('nurse_licenses', function (Blueprint $table) {
            $table->foreignId('registration_application_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('nurse_licenses', function (Blueprint $table) {
            $table->dropForeign(['registration_application_id']);
            $table->dropUnique(['registration_application_id']);
            $table->dropColumn('registration_application_id');
        });

        Schema::dropIfExists('registration_events');
        Schema::dropIfExists('registration_applications');
    }
};
