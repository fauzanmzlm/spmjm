<?php

namespace App\Support\Tpc;

use App\Models\User;

/**
 * Screens that show how a TPC module could work, for the ministry to comment on before the module is built. They hold
 * fictional data written in code, save nothing, and never open on the production server.
 *
 * A screen names who sees it (role) and the step of the documents it stands for (code). Everything else is optional and
 * is shown only when given.
 *
 * @phpstan-type PrototypeField array{label: string, value: string|bool|null, type?: string, options?: list<string>, isOptional?: bool, helperText?: string}
 * @phpstan-type PrototypeScreen array{
 *     title: string,
 *     role: string,
 *     code: string,
 *     reference?: string,
 *     step?: string|null,
 *     returned?: array{title: string, note: string},
 *     notice?: array{title: string, note: string},
 *     hint?: array{title: string, note: string},
 *     payment?: array{amount: string, facts: array<string, string>},
 *     facts?: array<string, array<string, string>>,
 *     statusColor?: string,
 *     fields?: array<string, list<PrototypeField>>,
 *     attachments?: array<string, string|null>,
 *     listNote?: string,
 *     columns?: array<string, string>,
 *     rows?: list<array<string, string>>,
 *     document?: array{view: string, stamp: string, date: string, rows: array<string, string>},
 *     next?: array{label: string, screen: string, saves?: bool},
 *     return?: array{label: string, heading: string, helperText: string, screen: string},
 *     questions: list<string>
 * }
 */
class Prototype
{
    /**
     * Menu slug => the class that describes the module's screens.
     *
     * @var array<string, class-string<LogsPrototype|LjmPrototype>>
     */
    public const MODULES = [
        'permohonan-logs-tpc' => LogsPrototype::class,
        'pendaftaran-ljm' => LjmPrototype::class,
    ];

    public const DEFAULT_SCREEN = 'senarai';

    /**
     * What the ministry still has to decide, numbered as in the analyst's review file.
     *
     * @var array<string, string>
     */
    public const QUESTIONS = [
        'S-32' => 'Siapa memohon LOGS: jururawat asing sendiri, atau fasiliti bagi pihaknya?',
        'S-33' => 'Bagaimana rekod tatatertib disemak sebelum LOGS dikeluarkan?',
        'S-34' => 'Apakah beza LOGS dalam TPC dengan LOGS/COGS dalam modul Pendaftaran dan APC?',
        'S-35' => 'Betulkah permohonan LOGS tidak dikenakan bayaran?',
        'S-36' => 'Apa berlaku selepas MTO gagal ulangan peperiksaan sebanyak 3 kali?',
        'S-37' => 'Bilakah modul Peperiksaan, Bayaran dan APC boleh disambungkan kepada pendaftaran MTO?',
        'S-38' => 'Perlukah sistem merekod kelulusan mesyuarat JKPP, OSCE dan temuduga bagi MTO?',
        'S-39' => 'Bagaimana MTO memohon: akaun sendiri, atau Unit TPC mengisi borang bagi pihaknya?',
        'S-40' => 'Berapa yuran peperiksaan MTO, dan adakah setiap ulangan dibayar semula?',
        'S-41' => 'Jika permohonan tidak lengkap, adakah pemohon mengemas kini permohonan sama atau memohon semula?',
        'S-42' => 'Patutkah sistem menyekat LOGS jika TPC terakhir dikeluarkan lebih 10 tahun lalu?',
        'S-43' => 'Apakah kandungan dan bahasa surat LOGS, dan adakah ia dihantar kepada pemohon atau terus kepada lembaga di luar negara?',
        'S-44' => 'Jika ada rekod tatatertib, adakah LOGS ditolak, atau surat menyatakan rekod itu?',
        'S-45' => 'Siapa menghantar VOR dan VOT bagi MTO, dan cukupkah sistem merekod tarikh terimanya sahaja?',
        'S-46' => 'Siapa mengesahkan Perakuan Pendaftaran MTO, dan apakah formatnya?',
        'S-47' => 'Bagaimana Perakuan Pengenalan dalam Borang A, yang ditandatangani oleh pengetua kolej, doktor, peguam atau pegawai kerajaan, dibuat dalam sistem?',
        'S-48' => 'Bolehkah Pendaftar mengembalikan surat LOGS kepada Unit TPC untuk dibetulkan?',
    ];

    public static function enabled(): bool
    {
        return config('spmjm.tpc.prototypes') === true && ! app()->isProduction();
    }

    /**
     * Whether this menu item opens a prototype instead of the "not built yet" page.
     */
    public static function covers(?string $module): bool
    {
        return self::enabled() && array_key_exists((string) $module, self::MODULES);
    }

    /**
     * The same people as the finished TPC modules. Facilities take no part in registering nurses trained overseas.
     */
    public static function canOpen(?User $user, string $module): bool
    {
        return self::covers($module)
            && QuotaAccess::canViewModule($user)
            && ($module !== 'pendaftaran-ljm' || ! $user->isRole('fasiliti'));
    }

    /**
     * The screens in the order they are shown, by their key in the address.
     *
     * @return array<string, PrototypeScreen>
     */
    public static function screens(string $module): array
    {
        return self::MODULES[$module]::screens();
    }

    /**
     * The steps of the application, with those before the current one ticked. Without a current step all are finished.
     *
     * @return list<array{code: string, label: string, isCurrent: bool, isComplete: bool}>
     */
    public static function steps(string $module, ?string $current): array
    {
        $steps = self::MODULES[$module]::STEPS;
        $codes = array_keys($steps);
        $position = $current === null ? count($codes) : (int) array_search($current, $codes, true);

        return array_map(fn (string $code, int $index): array => [
            'code' => $code,
            'label' => $steps[$code],
            'isCurrent' => $index === $position,
            'isComplete' => $index < $position,
        ], $codes, array_keys($codes));
    }
}
