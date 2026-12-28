<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tpc_quota_applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no')->nullable()->unique();
            $table->string('type', 2);
            $table->string('form', 5);
            $table->foreignId('facility_id')->constrained()->restrictOnDelete();
            $table->string('status')->default('draf');
            $table->unsignedInteger('requested_count')->nullable();
            $table->unsignedInteger('base_quota_count')->nullable();
            $table->unsignedInteger('approved_count')->nullable();
            $table->json('form_data')->nullable();
            $table->json('attachments')->nullable();
            $table->json('attachment_names')->nullable();
            $table->string('legacy_letter_no')->nullable();
            $table->unsignedInteger('legacy_count')->nullable();
            $table->date('legacy_expires_on')->nullable();
            $table->string('declaration_name')->nullable();
            $table->string('declaration_position')->nullable();
            $table->boolean('declaration_accepted')->default(false);
            $table->string('decision')->nullable();
            $table->text('decision_reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('registrar_name')->nullable();
            $table->string('letter_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('letter_sent_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
            $table->index(['type', 'status']);
        });

        Schema::create('tpc_quota_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tpc_quota_application_id')->constrained()->cascadeOnDelete();
            $table->string('step', 2);
            $table->string('action');
            $table->text('note')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('tpc_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->restrictOnDelete();
            $table->foreignId('tpc_quota_application_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('letter_no');
            $table->unsignedInteger('count');
            $table->date('starts_on')->nullable();
            $table->date('expires_on')->index();
            $table->boolean('is_legacy')->default(false);
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpc_quotas');
        Schema::dropIfExists('tpc_quota_events');
        Schema::dropIfExists('tpc_quota_applications');
    }
};
