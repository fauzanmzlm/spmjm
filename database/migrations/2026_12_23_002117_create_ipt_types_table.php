<?php

use App\Support\NurseProfileLookupCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ipt_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        NurseProfileLookupCatalog::syncIptTypes();
    }

    public function down(): void
    {
        Schema::dropIfExists('ipt_types');
    }
};
