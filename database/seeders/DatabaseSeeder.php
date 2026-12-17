<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private array $roles = [
        'Pentadbir Sistem',
        'Unit Pengurusan Sumber',
        'Pengarah',
        'JKN/Fasiliti',
        'Jururawat',
    ];

    public function run(): void
    {
        $password = config('spmjm.admin_password');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('ADMIN_PASSWORD perlu diisi dalam .env sebelum seed.');
        }

        foreach ($this->roles as $role) {
            Role::findOrCreate($role, 'web');
        }

        $admin = User::query()->firstOrCreate(
            ['email' => config('spmjm.admin_email')],
            [
                'name' => 'Pentadbir Sistem',
                'password' => $password,
            ],
        );

        $admin->syncRoles(['Pentadbir Sistem']);

        $this->call([
            RujukanSeeder::class,
            KebenaranSeeder::class,
        ]);
    }
}
