<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->foreignId('state_id')->nullable()->after('name')->constrained('states')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->after('state_id')->constrained('facilities')->nullOnDelete();
            $table->string('type')->nullable()->after('parent_id')->index();
            $table->string('sector')->nullable()->after('type')->index();
            $table->string('hospital_category')->nullable()->after('sector');
        });

        $now = now();

        foreach (DB::table('facilities')->whereNotNull('state')->where('state', '!=', '')->get() as $facility) {
            $stateName = trim((string) $facility->state);

            $stateId = DB::table('states')->whereRaw('LOWER(name) = ?', [Str::lower($stateName)])->value('id')
                ?? DB::table('states')->insertGetId([
                    'code' => $this->uniqueStateCode($stateName),
                    'name' => $stateName,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            DB::table('facilities')->where('id', $facility->id)->update(['state_id' => $stateId]);
        }

        Schema::table('facilities', function (Blueprint $table) {
            $table->dropColumn('state');
        });
    }

    public function down(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->string('state')->nullable()->after('name');
        });

        foreach (DB::table('facilities')->whereNotNull('state_id')->get() as $facility) {
            DB::table('facilities')->where('id', $facility->id)->update([
                'state' => DB::table('states')->where('id', $facility->state_id)->value('name'),
            ]);
        }

        Schema::table('facilities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropConstrainedForeignId('state_id');
            $table->dropIndex(['type']);
            $table->dropIndex(['sector']);
            $table->dropColumn(['type', 'sector', 'hospital_category']);
        });
    }

    private function uniqueStateCode(string $stateName): string
    {
        $base = Str::upper(Str::limit(Str::slug($stateName, ''), 20, '')) ?: 'NEGERI';
        $code = $base;
        $suffix = 2;

        while (DB::table('states')->where('code', $code)->exists()) {
            $code = $base.$suffix++;
        }

        return $code;
    }
};
