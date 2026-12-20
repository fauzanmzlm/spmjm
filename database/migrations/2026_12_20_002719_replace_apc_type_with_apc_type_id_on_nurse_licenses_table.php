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
            $table->foreignId('apc_type_id')->nullable()->after('fax')->constrained('apc_types')->nullOnDelete();
        });

        $typeIdsByName = DB::table('apc_types')->pluck('id', 'name');
        $registeredNurseTypeId = $typeIdsByName['Jururawat Berdaftar'] ?? null;

        foreach (DB::table('nurse_licenses')->whereNotNull('apc_type')->get(['id', 'apc_type']) as $license) {
            $typeName = $license->apc_type === 'Penuh' ? 'Jururawat Berdaftar' : $license->apc_type;
            $typeId = $typeIdsByName[$typeName] ?? ($license->apc_type === 'Penuh' ? $registeredNurseTypeId : null);

            if ($typeId) {
                DB::table('nurse_licenses')->where('id', $license->id)->update([
                    'apc_type_id' => $typeId,
                ]);
            }
        }

        Schema::table('nurse_licenses', function (Blueprint $table) {
            $table->dropColumn('apc_type');
        });
    }

    public function down(): void
    {
        Schema::table('nurse_licenses', function (Blueprint $table) {
            $table->string('apc_type')->nullable()->after('fax');
        });

        $typeNamesById = DB::table('apc_types')->pluck('name', 'id');

        foreach (DB::table('nurse_licenses')->whereNotNull('apc_type_id')->get(['id', 'apc_type_id']) as $license) {
            DB::table('nurse_licenses')->where('id', $license->id)->update([
                'apc_type' => $typeNamesById[$license->apc_type_id] ?? null,
            ]);
        }

        Schema::table('nurse_licenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('apc_type_id');
        });
    }
};
