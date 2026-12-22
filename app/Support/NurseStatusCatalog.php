<?php

namespace App\Support;

use App\Models\NurseStatus;
use Illuminate\Support\Facades\DB;

class NurseStatusCatalog
{
    public const AKTIF = 'aktif';

    public const TIDAK_AKTIF = 'tidak_aktif';

    public const DIGANTUNG = 'digantung';

    public const MENINGGAL = 'meninggal';

    public const TATATERTIB = 'tatatertib';

    public const BERSARA_WAJIB = 'bersara_wajib';

    public const DISENARAI_HITAM = 'disenarai_hitam';

    /**
     * @var array<string, string>|null
     */
    private static ?array $labelCache = null;

    /**
     * @return list<array{code: string, name: string, sort_order: int}>
     */
    public static function statuses(): array
    {
        return [
            ['code' => self::AKTIF, 'name' => 'Aktif', 'sort_order' => 1],
            ['code' => self::TIDAK_AKTIF, 'name' => 'Tidak aktif', 'sort_order' => 2],
            ['code' => self::DIGANTUNG, 'name' => 'Digantung', 'sort_order' => 3],
            ['code' => self::MENINGGAL, 'name' => 'Meninggal Dunia', 'sort_order' => 4],
            ['code' => self::TATATERTIB, 'name' => 'Tatatertib', 'sort_order' => 5],
            ['code' => self::BERSARA_WAJIB, 'name' => 'Bersara Wajib', 'sort_order' => 6],
            ['code' => self::DISENARAI_HITAM, 'name' => 'Disenarai Hitam', 'sort_order' => 7],
        ];
    }

    /**
     * @return list<string>
     */
    public static function systemCodes(): array
    {
        return array_column(self::statuses(), 'code');
    }

    public static function isSystemCode(?string $code): bool
    {
        return is_string($code) && in_array($code, self::systemCodes(), true);
    }

    /**
     * Statuses that may still be recorded as leaving the service.
     *
     * @return list<string>
     */
    public static function separationEligibleCodes(): array
    {
        return [
            self::AKTIF,
            self::DIGANTUNG,
            self::TATATERTIB,
            self::DISENARAI_HITAM,
        ];
    }

    public static function exists(?string $code): bool
    {
        if ($code === null || $code === '') {
            return false;
        }

        return NurseStatus::query()->where('code', $code)->exists();
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return self::$labelCache ??= NurseStatus::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('name', 'code')
            ->all();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public static function ordered(): array
    {
        return NurseStatus::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['code', 'name'])
            ->map(fn (NurseStatus $status): array => [
                'code' => $status->code,
                'name' => $status->name,
            ])
            ->all();
    }

    public static function forgetCache(): void
    {
        self::$labelCache = null;
    }

    public static function sync(): void
    {
        $now = now();

        foreach (self::statuses() as $row) {
            $existing = DB::table('nurse_statuses')->where('code', $row['code'])->first();
            $values = [
                'name' => $row['name'],
                'sort_order' => $row['sort_order'],
                'is_active' => true,
                'updated_at' => $now,
            ];

            if ($existing) {
                DB::table('nurse_statuses')->where('id', $existing->id)->update($values);

                continue;
            }

            DB::table('nurse_statuses')->insert($values + [
                'code' => $row['code'],
                'created_at' => $now,
            ]);
        }

        self::forgetCache();
    }
}
