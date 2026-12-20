<?php

use App\Support\NurseProfileLookupCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('races', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('religions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sponsorships', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('training_institutions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('nurses', function (Blueprint $table) {
            $table->string('army_no')->nullable()->after('passport_no');
            $table->foreignId('race_id')->nullable()->after('gender')->constrained('races')->nullOnDelete();
            $table->foreignId('religion_id')->nullable()->after('race_id')->constrained('religions')->nullOnDelete();
            $table->string('home_phone')->nullable()->after('phone');
            $table->string('training_institution_type')->nullable()->after('mailing_state_id');
            $table->foreignId('training_institution_id')->nullable()->after('training_institution_type')->constrained('training_institutions')->nullOnDelete();
            $table->foreignId('sponsorship_id')->nullable()->after('training_institution_id')->constrained('sponsorships')->nullOnDelete();
            $table->unsignedTinyInteger('intake_month')->nullable()->after('sponsorship_id');
            $table->unsignedSmallInteger('intake_year')->nullable()->after('intake_month');
            $table->date('training_started_on')->nullable()->after('intake_year');
            $table->date('training_ended_on')->nullable()->after('training_started_on');
            $table->date('board_exam_on')->nullable()->after('training_ended_on');
        });

        NurseProfileLookupCatalog::sync();
        NurseProfileLookupCatalog::fillDemoNurses();
    }

    public function down(): void
    {
        Schema::table('nurses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('training_institution_id');
            $table->dropConstrainedForeignId('sponsorship_id');
            $table->dropConstrainedForeignId('race_id');
            $table->dropConstrainedForeignId('religion_id');
            $table->dropColumn([
                'army_no',
                'home_phone',
                'training_institution_type',
                'intake_month',
                'intake_year',
                'training_started_on',
                'training_ended_on',
                'board_exam_on',
            ]);
        });

        Schema::dropIfExists('training_institutions');
        Schema::dropIfExists('sponsorships');
        Schema::dropIfExists('religions');
        Schema::dropIfExists('races');
    }
};
