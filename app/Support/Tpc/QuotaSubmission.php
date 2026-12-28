<?php

namespace App\Support\Tpc;

use App\Models\TpcQuotaApplication;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * What a quota application must contain before it can be submitted. Drafts may be saved without any of it.
 */
class QuotaSubmission
{
    public const MAX_COUNT = 9999;

    public const EXPIRY_TOO_FAR = 'Semak semula tahun. Kuota diluluskan untuk 3 tahun sahaja.';

    /**
     * @throws ValidationException listing every missing or invalid field, keyed as on the application
     */
    public static function validate(TpcQuotaApplication $application): void
    {
        $usesLegacyQuota = QuotaEligibility::usesLegacyQuota($application->facility, $application->type);

        Validator::make(
            [
                ...$application->only([
                    'requested_count', 'legacy_letter_no', 'legacy_count', 'declaration_name', 'declaration_position', 'declaration_accepted',
                ]),
                'legacy_expires_on' => $application->legacy_expires_on?->toDateString(),
                'form_data' => $application->form_data ?? [],
                'attachments' => $application->attachments ?? [],
            ],
            [
                'requested_count' => ['required', 'integer', 'between:1,'.self::MAX_COUNT],
                ...self::detailRules(),
                ...($application->form === 'GLO-2' ? self::institutionRules($application) : self::employerRules($application)),
                ...self::attachmentRules($application, $usesLegacyQuota),
                ...($usesLegacyQuota ? [
                    'legacy_letter_no' => ['required'],
                    'legacy_count' => ['required', 'integer', 'between:1,'.self::MAX_COUNT],
                    'legacy_expires_on' => ['required', 'date', 'before_or_equal:'.self::latestDeclaredExpiry()],
                ] : []),
                'declaration_name' => ['required'],
                'declaration_position' => ['required'],
                'declaration_accepted' => ['accepted'],
            ],
            [
                'required' => 'Medan ini wajib diisi.',
                'accepted' => 'Tandakan pengakuan ini.',
                'integer' => 'Masukkan nombor bulat.',
                'numeric' => 'Masukkan nombor.',
                'between' => 'Nilai mesti antara :min hingga :max.',
                'min' => 'Nilai minimum ialah :min.',
                'date' => 'Tarikh tidak sah.',
                'in' => 'Pilihan tidak sah.',
                'legacy_expires_on.before_or_equal' => self::EXPIRY_TOO_FAR,
                'attachments.*.required' => 'Muat naik lampiran ini.',
                'form_data.senarai_asing.required' => 'Senaraikan jururawat asing sedia ada.',
            ],
        )->validate();
    }

    /**
     * The last believable end of a quota from before this system: its three years, with room for an early renewal. It
     * catches a mistyped year.
     */
    public static function latestDeclaredExpiry(): string
    {
        return today()->addYears(4)->toDateString();
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function detailRules(): array
    {
        return [
            'form_data.nama' => ['required'],
            'form_data.alamat' => ['required'],
            'form_data.telefon' => ['required'],
            'form_data.asing_sedia_ada' => ['required', 'integer', 'between:0,'.self::MAX_COUNT],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function employerRules(TpcQuotaApplication $application): array
    {
        $rules = [
            'form_data.lesen_no' => ['required'],
            'form_data.lesen_tarikh' => ['required', 'date'],
            'form_data.katil_diluluskan' => ['required', 'integer', 'between:0,'.self::MAX_COUNT],
            'form_data.katil_beroperasi' => ['required', 'integer', 'between:0,'.self::MAX_COUNT],
            'form_data.bor' => ['required', 'numeric', 'between:0,100'],
            'form_data.disiplin' => ['required', self::atLeastOneDiscipline()],
            'form_data.disiplin.*.kod' => ['required', Rule::in(array_keys(QuotaFormCatalog::DISCIPLINES))],
        ];

        foreach (array_keys(QuotaFormCatalog::DISCIPLINE_COLUMNS) as $column) {
            $rules["form_data.disiplin.*.{$column}"] = ['nullable', 'integer', 'between:0,'.self::MAX_COUNT];
        }

        if ((int) ($application->form_data['asing_sedia_ada'] ?? 0) > 0) {
            $rules['form_data.senarai_asing'] = ['required'];
            $rules['form_data.senarai_asing.*.nama'] = ['required'];
            $rules['form_data.senarai_asing.*.pasport'] = ['required'];
            $rules['form_data.senarai_asing.*.warganegara'] = ['required'];
        }

        return $rules;
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function institutionRules(TpcQuotaApplication $application): array
    {
        $rules = [
            'form_data.nama_kolej' => ['required'],
            'form_data.nama_program' => ['required'],
        ];

        foreach (array_keys(QuotaFormCatalog::TEACHER_LISTS) as $list) {
            $rules["form_data.{$list}.*.nama"] = ['required'];
            $rules["form_data.{$list}.*.no_kp"] = ['required'];
        }

        $hasTeacher = collect(array_keys(QuotaFormCatalog::TEACHER_LISTS))
            ->contains(fn (string $list): bool => filled($application->form_data[$list] ?? null));

        if (! $hasTeacher) {
            $rules['form_data.tenaga_tetap'] = ['required'];
        }

        return $rules;
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function attachmentRules(TpcQuotaApplication $application, bool $usesLegacyQuota): array
    {
        $rules = [];

        foreach (QuotaFormCatalog::requiredAttachments($application->form, $application->type, $usesLegacyQuota) as $kind) {
            $rules["attachments.{$kind}"] = ['required'];
        }

        return $rules;
    }

    /**
     * The form always lists all ten disciplines, so an untouched list is ten rows of blanks or zeros.
     */
    private static function atLeastOneDiscipline(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $isFilled = collect($value)->contains(
                fn (mixed $row): bool => collect($row)->except('kod')->contains(fn (mixed $figure): bool => (float) $figure !== 0.0),
            );

            if (! $isFilled) {
                $fail('Isi sekurang-kurangnya satu disiplin.');
            }
        };
    }
}
