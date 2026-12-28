<?php

namespace App\Support\Tpc;

use App\Models\TpcCertificateApplication;
use Closure;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * What a certificate application must contain before it can be submitted. Drafts may be saved without any of it.
 */
class CertificateSubmission
{
    public const MAX_EXPERIENCE_YEARS = 60;

    /**
     * Making the card takes four bytes of memory for each pixel, so larger photos could stop the server.
     */
    private const MAX_PHOTO_PIXELS = 16_000_000;

    /**
     * @throws ValidationException listing every missing or invalid field, keyed as on the application
     */
    public static function validate(TpcCertificateApplication $application): void
    {
        Validator::make(
            [
                ...$application->only(['legacy_tpc_no', 'declaration_name', 'declaration_position', 'declaration_accepted']),
                'legacy_expires_on' => $application->legacy_expires_on?->toDateString(),
                'legacy_first_certified_on' => $application->legacy_first_certified_on?->toDateString(),
                'form_data' => $application->form_data ?? [],
                'attachments' => $application->attachments ?? [],
            ],
            [
                ...self::fieldRules($application),
                ...self::attachmentRules($application),
                ...($application->usesLegacyCertificate() ? [
                    'legacy_tpc_no' => ['bail', 'required', 'regex:/^T\d{4,6}$/', self::olderNumberRule()],
                    'legacy_expires_on' => ['required', 'date'],
                    'legacy_first_certified_on' => ['required', 'date', 'before:legacy_expires_on'],
                ] : []),
                'declaration_name' => ['required'],
                'declaration_position' => ['required'],
                'declaration_accepted' => ['accepted'],
            ],
            [
                'required' => 'Medan ini wajib diisi.',
                'accepted' => 'Tandakan pengakuan ini.',
                'integer' => 'Isi nombor bulat.',
                'between' => 'Nilai mesti antara :min hingga :max.',
                'date' => 'Tarikh tidak sah.',
                'before' => 'Tarikh ini mesti sebelum tarikh tamat sijil.',
                'before_or_equal' => 'Tarikh tidak boleh pada masa hadapan.',
                'after_or_equal' => 'Tarikh tamat mesti selepas tarikh mula.',
                'email' => 'E-mel tidak sah.',
                'in' => 'Pilihan tidak sah.',
                'form_data.penempatan_mula.before_or_equal' => 'Tarikh mula mesti dalam tempoh satu tahun dari hari ini.',
                'form_data.penempatan_tamat.after_or_equal' => 'Tarikh tamat mesti selepas tarikh mula dan belum berlalu.',
                'max' => 'Isi tidak boleh melebihi :max aksara.',
                'form_data.tarikh_lahir.before' => 'Tarikh lahir tidak sah.',
                'legacy_tpc_no.regex' => 'No. TPC bermula dengan T dan 4 hingga 6 digit, contohnya T1234.',
                'attachments.*.required' => 'Muat naik lampiran ini.',
            ],
        )->validate();
    }

    /**
     * New numbers follow the highest one on record. A mistyped older number above the first one of this system would
     * move the numbers of every facility, for good.
     */
    private static function olderNumberRule(): Closure
    {
        return function (string $attribute, string $value, Closure $fail): void {
            $firstNumber = (int) config('spmjm.tpc.first_number');

            if ($firstNumber > 1 && (int) substr($value, 1) >= $firstNumber) {
                $fail('Sijil sebelum sistem ini bernombor '.TpcNumber::format($firstNumber - 1).' ke bawah. Semak semula nombor pada kad.');
            }
        };
    }

    /**
     * What the TPC unit must have received and recorded before a new application is complete.
     *
     * @throws ValidationException listing every missing check
     */
    public static function validateReview(TpcCertificateApplication $application): void
    {
        $kinds = array_keys(CertificateFormCatalog::reviewAttachmentsFor($application->type));

        Validator::make(
            ['review_data' => $application->review_data ?? [], 'review_attachments' => $application->review_attachments ?? []],
            [
                ...array_fill_keys(array_map(fn (string $kind): string => "review_data.{$kind}_received_on", $kinds), ['required', 'date']),
                ...array_fill_keys(array_map(fn (string $kind): string => "review_attachments.{$kind}", $kinds), ['required', 'array']),
                ...($application->isElective() ? [] : [
                    'review_data.exam_outcome' => ['required', Rule::in(array_keys(CertificateFormCatalog::EXAM_OUTCOMES))],
                    'review_data.exam_passed_on' => ['nullable', 'required_if:review_data.exam_outcome,lulus', 'date'],
                    'review_data.exam_exemption_reason' => ['nullable', 'required_if:review_data.exam_outcome,dikecualikan'],
                ]),
            ],
            [
                'required' => 'Rekodkan dahulu melalui Rekod semakan.',
                'required_if' => 'Rekodkan dahulu melalui Rekod semakan.',
                'date' => 'Tarikh tidak sah.',
                'in' => 'Pilihan tidak sah.',
            ],
        )->after(function (ValidatorContract $validator) use ($application): void {
            if (CertificateIdentity::changesSinceReview($application) !== []) {
                $validator->errors()->add('review_data.identity', 'Butiran jururawat berubah. Simpan semula Rekod semakan.');
            }
        })->validate();
    }

    /**
     * What the TPC unit has still to record, by name.
     *
     * @return list<string>
     */
    public static function reviewGaps(TpcCertificateApplication $application): array
    {
        try {
            self::validateReview($application);
        } catch (ValidationException $exception) {
            return array_map(fn (string $key): string => match (true) {
                $key === 'review_data.identity' => 'Semakan semula butiran jururawat',
                str_starts_with($key, 'review_attachments.') => 'Salinan '.CertificateFormCatalog::REVIEW_ATTACHMENTS[Str::after($key, '.')],
                default => CertificateFormCatalog::REVIEW_FIELDS[Str::after($key, '.')],
            }, array_keys($exception->errors()));
        }

        return [];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function fieldRules(TpcCertificateApplication $application): array
    {
        $rules = [
            'jantina' => [Rule::in(array_keys(CertificateFormCatalog::GENDERS))],
            'tarikh_lahir' => ['date', 'before:today'],
            'emel' => ['email'],
            'kelayakan' => [Rule::in(array_keys(CertificateFormCatalog::QUALIFICATIONS))],
            'latihan_mula' => ['date', 'before_or_equal:today'],
            'latihan_tamat' => ['date', 'after_or_equal:form_data.latihan_mula'],
            'pengalaman_tahun' => ['integer', 'between:0,'.self::MAX_EXPERIENCE_YEARS],
            'tarikh_daftar_asal' => ['date', 'before_or_equal:today'],
            'tempat_penempatan' => ['max:255'],
            'penempatan_mula' => ['date', 'before_or_equal:'.today()->addYearNoOverflow()->toDateString()],
            'penempatan_tamat' => ['bail', 'date', 'after_or_equal:form_data.penempatan_mula', 'after_or_equal:today', self::oneYearRule($application)],
        ];

        $fieldRules = [];

        foreach (CertificateFormCatalog::fieldsFor($application->type) as $field) {
            $isOptional = in_array($field, CertificateFormCatalog::OPTIONAL_FIELDS, true);
            $fieldRules["form_data.{$field}"] = [$isOptional ? 'nullable' : 'required', ...($rules[$field] ?? [])];
        }

        return $fieldRules;
    }

    /**
     * The workshop's limit for an elective placement.
     */
    private static function oneYearRule(TpcCertificateApplication $application): Closure
    {
        return function (string $attribute, string $value, Closure $fail) use ($application): void {
            $startsOn = rescue(fn (): Carbon => Carbon::parse($application->form_data['penempatan_mula'] ?? null), report: false);

            if ($startsOn && Carbon::parse($value)->greaterThanOrEqualTo($startsOn->addYearNoOverflow())) {
                $fail('Tempoh penempatan elektif tidak boleh melebihi satu tahun.');
            }
        };
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function attachmentRules(TpcCertificateApplication $application): array
    {
        $kinds = CertificateFormCatalog::requiredAttachments($application);
        $rules = array_combine(
            array_map(fn (string $kind): string => "attachments.{$kind}", $kinds),
            array_fill(0, count($kinds), ['required', 'array']),
        );

        $rules['attachments.gambar'][] = function (string $attribute, mixed $paths, Closure $fail): void {
            $size = count($paths) === 1 ? self::imageSize((string) head($paths)) : null;

            if ($size === null) {
                $fail('Gambar mesti satu fail JPG atau PNG yang boleh dibuka.');
            } elseif ($size[0] * $size[1] > self::MAX_PHOTO_PIXELS) {
                $fail('Gambar terlalu besar. Had 16 megapiksel.');
            }
        };

        return $rules;
    }

    /**
     * The photo is printed on the card, so what counts is whether the file can be read as a picture, not its name.
     *
     * @return array{0: int, 1: int}|null width and height, or null when it is no JPG or PNG
     */
    private static function imageSize(string $path): ?array
    {
        $content = Storage::disk('local')->get($path);
        $size = filled($content) ? @getimagesizefromstring($content) : false;

        return $size !== false && in_array($size['mime'], ['image/jpeg', 'image/png'], true) ? [$size[0], $size[1]] : null;
    }
}
