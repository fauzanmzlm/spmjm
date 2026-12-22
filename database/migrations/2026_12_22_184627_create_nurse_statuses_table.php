<?php

use App\Support\NurseStatusCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nurse_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        NurseStatusCatalog::sync();

        Schema::table('nurses', function (Blueprint $table) {
            $table->foreign('current_status')->references('code')->on('nurse_statuses');
        });
    }

    public function down(): void
    {
        Schema::table('nurses', function (Blueprint $table) {
            $table->dropForeign(['current_status']);
        });

        Schema::dropIfExists('nurse_statuses');
    }
};
