<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->morphs('payable');
            $table->string('code', 30);
            $table->string('description');
            $table->unsignedInteger('amount_sen');
            $table->string('bill_no')->nullable()->unique();
            $table->string('receipt_no')->nullable()->unique();
            $table->string('channel')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('failed_attempts')->default(0);
            $table->timestamp('last_failed_at')->nullable();
            $table->timestamps();
            $table->unique(['payable_type', 'payable_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
