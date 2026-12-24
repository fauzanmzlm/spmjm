<?php

use App\Support\NurseProfileLookupCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        NurseProfileLookupCatalog::syncWorkFields();
        NurseProfileLookupCatalog::syncJobTitles();
    }

    public function down(): void
    {
        DB::table('work_fields')
            ->whereIn('id', array_column(NurseProfileLookupCatalog::workFields(), 'id'))
            ->delete();

        DB::table('job_titles')
            ->whereIn('id', array_column(NurseProfileLookupCatalog::jobTitles(), 'id'))
            ->delete();
    }
};
