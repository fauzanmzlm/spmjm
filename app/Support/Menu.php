<?php

namespace App\Support;

class Menu
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function semua(): array
    {
        return config('menu', []);
    }

    /**
     * @return array{kumpulan: string, label: string, slug: string}|null
     */
    public static function cari(string $slug): ?array
    {
        foreach (self::semua() as $kumpulan) {
            if (($kumpulan['slug'] ?? null) === $slug) {
                return [
                    'kumpulan' => $kumpulan['label'],
                    'label' => $kumpulan['label'],
                    'slug' => $slug,
                ];
            }

            foreach ($kumpulan['anak'] ?? [] as $anak) {
                if ($anak['slug'] === $slug) {
                    return [
                        'kumpulan' => $kumpulan['label'],
                        'label' => $anak['label'],
                        'slug' => $slug,
                    ];
                }
            }
        }

        return null;
    }
}
