<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class KebenaranSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    public const KEBENARAN = [
        'urus-iklan',
        'semak-permohonan',
        'cetak-surat',
        'sahkan-statistik',
        'sahkan-senarai',
        'kemaskini-status',
        'hantar-statistik',
        'lihat-iklan',
        'hantar-permohonan',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::KEBENARAN as $nama) {
            Permission::findOrCreate($nama, 'web');
        }

        Role::findByName('Unit Pengurusan Sumber', 'web')->givePermissionTo([
            'urus-iklan',
            'semak-permohonan',
            'cetak-surat',
            'sahkan-statistik',
        ]);

        Role::findByName('Pengarah', 'web')->givePermissionTo([
            'sahkan-senarai',
        ]);

        Role::findByName('JKN/Fasiliti', 'web')->givePermissionTo([
            'kemaskini-status',
            'hantar-statistik',
        ]);

        Role::findByName('Jururawat', 'web')->givePermissionTo([
            'lihat-iklan',
            'hantar-permohonan',
        ]);

        Role::findByName('Pentadbir Sistem', 'web')->givePermissionTo(self::KEBENARAN);
    }
}
