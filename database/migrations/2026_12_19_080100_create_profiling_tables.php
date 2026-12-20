<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('category')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('state')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('wards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['facility_id', 'code']);
        });

        Schema::create('license_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('requires_tpc')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('specializations', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_sensitive')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('training_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_mandatory')->default(false);
            $table->unsignedSmallInteger('validity_months')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('nurses', function (Blueprint $table) {
            $table->id();
            $table->string('staff_no')->unique();
            $table->string('name');
            $table->string('ic_no')->nullable()->index();
            $table->string('passport_no')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender')->nullable();
            $table->string('nationality')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->text('mailing_address')->nullable();
            $table->string('emergency_name')->nullable();
            $table->string('emergency_relation')->nullable();
            $table->string('emergency_phone')->nullable();
            $table->text('emergency_address')->nullable();
            $table->foreignId('grade_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category')->nullable();
            $table->string('employment_status')->default('tetap');
            $table->string('current_status')->default('aktif');
            $table->string('ljm_no')->nullable()->index();
            $table->date('registration_date')->nullable();
            $table->boolean('requires_tpc')->default(false);
            $table->foreignId('facility_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ward_id')->nullable()->constrained()->nullOnDelete();
            $table->date('appointed_at')->nullable();
            $table->unsignedTinyInteger('completeness_score')->default(0);
            $table->boolean('disciplinary_flag')->default(false);
            $table->text('disciplinary_notes')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('nurse_id')->references('id')->on('nurses')->nullOnDelete();
            $table->foreign('ward_id')->references('id')->on('wards')->nullOnDelete();
        });

        Schema::create('document_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grade_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category')->nullable();
            $table->foreignId('license_type_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_required')->default(true);
            $table->timestamps();
        });

        Schema::create('nurse_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('license_type_id')->constrained()->cascadeOnDelete();
            $table->string('license_no');
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable()->index();
            $table->string('status')->default('aktif');
            $table->json('metadata_json')->nullable();
            $table->timestamps();
        });

        Schema::create('nurse_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('specialization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('institution')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('certificate_no')->nullable();
            $table->timestamps();
        });

        Schema::create('nurse_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('specialization_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ward_id')->nullable()->constrained()->nullOnDelete();
            $table->string('procedure_name');
            $table->string('privilege_level')->default('supervised');
            $table->date('granted_at')->nullable();
            $table->date('reassessment_date')->nullable();
            $table->string('status')->default('aktif');
            $table->timestamps();
        });

        Schema::create('nurse_cpd_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('training_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->decimal('hours', 6, 2)->default(0);
            $table->date('completed_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('status')->default('sah');
            $table->timestamps();
        });

        Schema::create('nurse_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ward_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('nurses')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('reason')->nullable();
            $table->json('skill_mix_tags')->nullable();
            $table->boolean('is_current')->default(false);
            $table->timestamps();
        });

        Schema::create('nurse_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('verification_status')->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('maker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('checker_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('request_type');
            $table->json('payload_diff');
            $table->string('status')->default('pending');
            $table->text('remarks')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('target_type');
            $table->unsignedBigInteger('target_id')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['target_type', 'target_id']);
        });

        Schema::create('license_alert_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nurse_license_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('threshold_days');
            $table->date('alert_date');
            $table->timestamps();
            $table->unique(['nurse_license_id', 'threshold_days', 'alert_date'], 'license_alert_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_alert_logs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('nurse_documents');
        Schema::dropIfExists('nurse_placements');
        Schema::dropIfExists('nurse_cpd_records');
        Schema::dropIfExists('nurse_credentials');
        Schema::dropIfExists('nurse_qualifications');
        Schema::dropIfExists('nurse_licenses');
        Schema::dropIfExists('document_checklists');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['nurse_id']);
            $table->dropForeign(['ward_id']);
        });
        Schema::dropIfExists('nurses');
        Schema::dropIfExists('training_types');
        Schema::dropIfExists('document_types');
        Schema::dropIfExists('specializations');
        Schema::dropIfExists('license_types');
        Schema::dropIfExists('wards');
        Schema::dropIfExists('facilities');
        Schema::dropIfExists('grades');
    }
};
