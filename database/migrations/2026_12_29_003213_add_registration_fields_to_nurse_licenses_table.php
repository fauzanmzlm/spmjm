<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nurse_licenses', function (Blueprint $table) {
            $table->date('starts_at')->nullable()->after('issued_at');
            $table->foreignId('facility_id')->nullable()->after('practice_place')->constrained()->nullOnDelete();
            $table->string('verification_token', 64)->nullable()->unique();
            $table->string('document_path')->nullable();
            $table->string('registrar_name')->nullable();
            $table->date('cancelled_on')->nullable();
            $table->text('cancelled_reason')->nullable();
        });

        DB::table('license_types')->updateOrInsert(
            ['code' => 'RON'],
            ['name' => 'Pengekalan Nama (RON)', 'requires_tpc' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        );
    }

    /**
     * The RON type stays while licences still use it, because deleting it would delete them too.
     */
    public function down(): void
    {
        DB::table('license_types')
            ->where('code', 'RON')
            ->whereNotExists(fn ($query) => $query->from('nurse_licenses')->whereColumn('license_type_id', 'license_types.id'))
            ->delete();

        Schema::table('nurse_licenses', function (Blueprint $table) {
            $table->dropUnique(['verification_token']);
            $table->dropConstrainedForeignId('facility_id');
            $table->dropColumn([
                'starts_at',
                'verification_token',
                'document_path',
                'registrar_name',
                'cancelled_on',
                'cancelled_reason',
            ]);
        });
    }
};
