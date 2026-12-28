<?php

namespace App\Support\Tpc;

use App\Models\TpcQuota;
use App\Models\TpcQuotaApplication;

/**
 * The 40% limit of the 2018 Employment Criteria: at most 40 foreign nurses for every 100 local ones. It only warns, it
 * never blocks an application.
 */
readonly class QuotaRatio
{
    private function __construct(
        public int $local,
        public int $limit,
        public int $projected,
    ) {}

    /**
     * The ratio once the given count is approved, or the requested count when none has been proposed.
     */
    public static function for(TpcQuotaApplication $application, ?int $approvedCount = null): self
    {
        $baseQuota = $application->type === 'AK'
            ? $application->base_quota_count
                ?? TpcQuota::currentFor($application->facility_id)?->count
                ?? $application->legacy_count
            : 0;

        return self::of(
            $application->form,
            $application->type,
            $application->form_data ?? [],
            $approvedCount ?? (int) $application->requested_count,
            (int) $baseQuota,
        );
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    public static function of(string $form, string $type, array $formData, int $count, int $baseQuota): self
    {
        $foreign = self::number($formData['asing_sedia_ada'] ?? null);
        $local = $form === 'GLO-2'
            ? max(0, self::namedRows($formData, array_keys(QuotaFormCatalog::TEACHER_LISTS)) - $foreign)
            : self::disciplineTotal($formData, 'sedia_ada_malaysia');

        return new self(
            local: $local,
            limit: intdiv($local * 40, 100),
            projected: match ($type) {
                'RK' => $count,
                'AK' => $baseQuota + $count,
                default => $foreign + $count,
            },
        );
    }

    public function excess(): int
    {
        return max(0, $this->projected - $this->limit);
    }

    public function isWithinLimit(): bool
    {
        return $this->excess() === 0;
    }

    public function summary(): string
    {
        return "Tempatan {$this->local} · Had asing {$this->limit} · Selepas lulus {$this->projected}";
    }

    public function verdict(): string
    {
        return $this->isWithinLimit() ? 'Dalam had' : "Melebihi had sebanyak {$this->excess()} orang";
    }

    /**
     * Foreign nurse figures that disagree with each other within the same form.
     *
     * @return list<string>
     */
    public static function mismatches(TpcQuotaApplication $application): array
    {
        $formData = $application->form_data ?? [];
        $foreign = self::number($formData['asing_sedia_ada'] ?? null);

        if ($application->form === 'GLO-2') {
            $teachers = self::namedRows($formData, array_keys(QuotaFormCatalog::TEACHER_LISTS));

            return $foreign > $teachers
                ? ["Pengajar asing sedia ada ialah {$foreign}, tetapi senarai tenaga pengajar kejururawatan hanya mengandungi {$teachers} orang."]
                : [];
        }

        $byDiscipline = self::disciplineTotal($formData, 'sedia_ada_asing');
        $listed = self::namedRows($formData, ['senarai_asing']);

        return array_values(array_filter([
            $byDiscipline !== $foreign
                ? "Jururawat asing sedia ada ialah {$foreign}, tetapi jumlah dalam taburan disiplin ialah {$byDiscipline}."
                : null,
            $listed !== $foreign
                ? "Jururawat asing sedia ada ialah {$foreign}, tetapi senarai nama mengandungi {$listed} orang."
                : null,
        ]));
    }

    /**
     * @param  array<string, mixed>  $formData
     */
    private static function disciplineTotal(array $formData, string $column): int
    {
        return array_sum(array_map(
            fn (mixed $row): int => self::number($row[$column] ?? null),
            array_values($formData['disiplin'] ?? []),
        ));
    }

    /**
     * Rows of the given lists that name a person; empty rows left in the form are ignored.
     *
     * @param  array<string, mixed>  $formData
     * @param  list<string>  $lists
     */
    private static function namedRows(array $formData, array $lists): int
    {
        $rows = array_merge(...array_map(fn (string $list): array => array_values($formData[$list] ?? []), $lists));

        return count(array_filter($rows, fn (mixed $row): bool => filled($row['nama'] ?? null)));
    }

    private static function number(mixed $value): int
    {
        return is_numeric($value) ? max(0, (int) $value) : 0;
    }
}
