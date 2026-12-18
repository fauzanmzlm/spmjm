<?php

namespace App\Support;

class LaporanStatistik
{
    /**
     * @return array<int, array{kod: string, borang: string, nama: string, kekerapan: string, tempoh: string, fail: string}>
     */
    public static function semua(): array
    {
        return [
            [
                'kod' => 'ahk-1',
                'borang' => 'AHK 1',
                'nama' => 'Jururawat yang bersara, letak jawatan, dibuang kerja dan meninggal dunia',
                'kekerapan' => 'Setiap bulan',
                'tempoh' => 'Oktober 2026',
                'fail' => 'AHK1-tamat-perkhidmatan-oktober-2026.xlsx',
            ],
            [
                'kod' => 'ahk-5',
                'borang' => 'AHK 5',
                'nama' => 'Kedudukan mengikut jantina, bangsa dan umur',
                'kekerapan' => 'Jun dan Disember',
                'tempoh' => 'Disember 2024',
                'fail' => 'AHK5-jantina-bangsa-umur.xlsx',
            ],
            [
                'kod' => 'ahk-6',
                'borang' => 'AHK 6',
                'nama' => 'Senarai sijil pengkhususan, pos basik dan diploma lanjutan',
                'kekerapan' => 'Jun dan Disember',
                'tempoh' => 'Disember 2024',
                'fail' => 'AHK6-senarai-kelayakan.xlsx',
            ],
            [
                'kod' => 'ahk-7',
                'borang' => 'AHK 7',
                'nama' => 'Bilangan jururawat mengikut kursus pengkhususan',
                'kekerapan' => 'Jun dan Disember',
                'tempoh' => 'Disember 2024',
                'fail' => 'AHK7-kursus-pengkhususan.xlsx',
            ],
            [
                'kod' => 'ahk-13',
                'borang' => 'AHK 13',
                'nama' => 'Bilangan jururawat berijazah, sarjana dan PhD',
                'kekerapan' => 'Jun dan Disember',
                'tempoh' => 'Disember 2024',
                'fail' => 'AHK13-ijazah-sarjana-phd.xlsx',
            ],
        ];
    }

    /**
     * @return array{kod: string, borang: string, nama: string, kekerapan: string, tempoh: string, fail: string}|null
     */
    public static function cari(string $kod): ?array
    {
        foreach (self::semua() as $laporan) {
            if ($laporan['kod'] === $kod) {
                return $laporan;
            }
        }

        return null;
    }
}
