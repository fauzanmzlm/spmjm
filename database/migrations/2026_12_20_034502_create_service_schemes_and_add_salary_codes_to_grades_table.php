<?php

use App\Support\NursingGradeCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_schemes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('grades', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->foreignId('service_scheme_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('ssm_code')->nullable()->after('name');
            $table->string('sspa_code')->nullable()->after('ssm_code');
        });

        NursingGradeCatalog::sync();

        Schema::table('grades', function (Blueprint $table) {
            $table->dropColumn('category');
            $table->unique(['service_scheme_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropUnique(['service_scheme_id', 'code']);
            $table->dropConstrainedForeignId('service_scheme_id');
            $table->dropColumn(['ssm_code', 'sspa_code']);
            $table->string('category')->nullable();
        });

        Schema::dropIfExists('service_schemes');
    }
};
