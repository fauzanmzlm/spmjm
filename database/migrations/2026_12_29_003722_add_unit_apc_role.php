<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Creating a user syncs their role, which fails when the role row is missing.
     */
    public function up(): void
    {
        Role::findOrCreate('unit_apc');
    }

    public function down(): void
    {
        Role::query()->where('name', 'unit_apc')->delete();
    }
};
