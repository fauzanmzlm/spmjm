<?php

namespace Database\Seeders;

use App\Models\GredJawatan;
use App\Models\Negeri;
use App\Models\StatusPerkhidmatan;
use Illuminate\Database\Seeder;

class RujukanSeeder extends Seeder
{
    public function run(): void
    {
        $negeri = [
            'JHR' => 'Johor',
            'KDH' => 'Kedah',
            'KTN' => 'Kelantan',
            'MLK' => 'Melaka',
            'NSN' => 'Negeri Sembilan',
            'PHG' => 'Pahang',
            'PRK' => 'Perak',
            'PLS' => 'Perlis',
            'PNG' => 'Pulau Pinang',
            'SBH' => 'Sabah',
            'SWK' => 'Sarawak',
            'SGR' => 'Selangor',
            'TRG' => 'Terengganu',
            'KUL' => 'Wilayah Persekutuan Kuala Lumpur',
            'LBN' => 'Wilayah Persekutuan Labuan',
            'PJY' => 'Wilayah Persekutuan Putrajaya',
        ];

        foreach ($negeri as $kod => $nama) {
            Negeri::query()->updateOrCreate(['kod' => $kod], ['nama' => $nama]);
        }

        foreach ([
            'U29' => 'Jururawat U29',
            'U32' => 'Jururawat U32',
            'U36' => 'Jururawat U36',
            'U41' => 'Jururawat U41',
            'U44' => 'Jururawat U44',
        ] as $kod => $nama) {
            GredJawatan::query()->updateOrCreate(['kod' => $kod], ['nama' => $nama]);
        }

        foreach ([
            'bertugas' => 'Bertugas',
            'cuti' => 'Cuti',
            'tamat_kontrak' => 'Tamat kontrak',
            'bersara' => 'Bersara',
            'meninggal' => 'Meninggal',
            'digantung' => 'Digantung',
        ] as $kod => $nama) {
            StatusPerkhidmatan::query()->updateOrCreate(['kod' => $kod], ['nama' => $nama]);
        }
    }
}
