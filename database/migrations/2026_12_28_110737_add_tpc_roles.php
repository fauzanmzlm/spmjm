<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    private const ROLES = ['fasiliti', 'unit_tpc', 'pendaftar'];

    /**
     * Creating a user syncs their role, which fails when the role row is missing. Only the seeder created roles before.
     */
    public function up(): void
    {
        foreach (self::ROLES as $role) {
            Role::findOrCreate($role);
        }
    }

    public function down(): void
    {
        Role::query()->whereIn('name', self::ROLES)->delete();
    }
};
