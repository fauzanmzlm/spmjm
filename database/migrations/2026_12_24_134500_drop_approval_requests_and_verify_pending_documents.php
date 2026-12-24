<?php

use App\Models\Nurse;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('nurse_documents')
            ->where('verification_status', 'pending')
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '')
            ->update([
                'verification_status' => 'verified',
                'verified_at' => now(),
                'updated_at' => now(),
            ]);

        Nurse::query()->each(fn (Nurse $nurse) => $nurse->refreshCompleteness());

        Schema::dropIfExists('approval_requests');
    }

    public function down(): void
    {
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
    }
};
