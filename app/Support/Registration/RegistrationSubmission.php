<?php

namespace App\Support\Registration;

use App\Models\RegistrationApplication;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * What an application must contain before it can be submitted. Drafts may be saved without any of it.
 */
class RegistrationSubmission
{
    /**
     * @throws ValidationException listing every missing or invalid field, keyed as on the application
     */
    public static function validate(RegistrationApplication $application): void
    {
        $kind = ApplicationKind::for($application->kind);
        $required = array_filter($kind->attachments($application), fn (array $attachment): bool => $attachment['isRequired']);

        Validator::make(
            [
                ...$application->only(['year', 'years', 'apc_type_id', 'declaration_accepted']),
                'form_data' => array_map(fn (mixed $value): mixed => is_string($value) ? trim($value) : $value, $application->form_data ?? []),
                'attachments' => $application->attachments ?? [],
            ],
            [
                ...$kind->rules($application),
                ...array_combine(
                    array_map(fn (string $attachment): string => "attachments.{$attachment}", array_keys($required)),
                    array_fill(0, count($required), ['required', 'array']),
                ),
                'declaration_accepted' => ['accepted'],
            ],
            [
                'required' => 'Medan ini wajib diisi.',
                'required_with' => 'Isi nombor dan tahun APC terakhir.',
                'required_if' => 'Medan ini wajib diisi.',
                'accepted' => 'Tandakan pengakuan ini.',
                'integer' => 'Isi nombor bulat.',
                'between' => 'Nilai mesti antara :min hingga :max.',
                'email' => 'E-mel tidak sah.',
                'in' => 'Pilihan tidak sah.',
                'exists' => 'Pilihan tidak sah.',
                'max' => 'Isi tidak boleh melebihi :max aksara.',
                'attachments.*.required' => 'Muat naik lampiran ini.',
            ],
        )->after(function (ValidatorContract $validator) use ($kind, $application): void {
            foreach ($kind->problems($application) as $field => $message) {
                $validator->errors()->add($field, $message);
            }
        })->validate();
    }
}
