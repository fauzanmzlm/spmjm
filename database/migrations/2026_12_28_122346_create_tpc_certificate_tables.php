<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tpc_nurses', function (Blueprint $table) {
            $table->id();
            $table->string('tpc_no', 20)->nullable()->unique();
            $table->string('name');
            $table->string('passport_no', 30);
            $table->string('nationality', 100);
            $table->string('gender', 20)->nullable();
            $table->date('birth_date')->nullable();
            $table->text('mailing_address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->date('first_certified_on')->nullable();
            $table->timestamps();
            $table->unique(['passport_no', 'nationality']);
        });

        Schema::create('tpc_certificate_applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no')->nullable()->unique();
            $table->string('type', 2);
            $table->string('quota_form', 5);
            $table->foreignId('facility_id')->constrained()->restrictOnDelete();
            $table->foreignId('tpc_nurse_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status')->default('draf');
            $table->string('nurse_name')->nullable();
            $table->string('passport_no', 30)->nullable();
            $table->string('nationality', 100)->nullable();
            $table->string('xpats_ref')->nullable();
            $table->json('form_data')->nullable();
            $table->json('attachments')->nullable();
            $table->json('attachment_names')->nullable();
            $table->json('review_data')->nullable();
            $table->json('review_attachments')->nullable();
            $table->json('review_attachment_names')->nullable();
            $table->string('legacy_tpc_no', 20)->nullable();
            $table->date('legacy_expires_on')->nullable();
            $table->date('legacy_first_certified_on')->nullable();
            $table->string('declaration_name')->nullable();
            $table->string('declaration_position')->nullable();
            $table->boolean('declaration_accepted')->default(false);
            $table->text('outcome_reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('registrar_name')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->index(['type', 'status']);
            $table->index(['passport_no', 'nationality']);
        });

        Schema::create('tpc_certificate_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tpc_certificate_application_id')->constrained()->cascadeOnDelete();
            $table->string('step', 2);
            $table->string('action');
            $table->text('note')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tpc_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tpc_nurse_id')->constrained()->restrictOnDelete();
            $table->foreignId('facility_id')->constrained()->restrictOnDelete();
            $table->foreignId('tpc_certificate_application_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('tpc_no', 20)->index();
            $table->string('position')->default('Registered Nurse');
            $table->date('starts_on');
            $table->date('expires_on')->index();
            $table->date('issued_on')->nullable();
            $table->string('registrar_name')->nullable();
            $table->string('verification_token', 64)->unique();
            $table->string('card_path')->nullable();
            $table->string('letter_path')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->date('cancelled_on')->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpc_certificates');
        Schema::dropIfExists('tpc_certificate_events');
        Schema::dropIfExists('tpc_certificate_applications');
        Schema::dropIfExists('tpc_nurses');
    }
};
